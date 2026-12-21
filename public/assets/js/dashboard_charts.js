(() => {
    'use strict';
    const periodFilter = document.getElementById('period-filter');
    const categoryFilter = document.getElementById('category-filter');
    const filterStatus = document.getElementById('filter-status');
    const errorMessage = document.getElementById('dashboard-error');
    const currency = new Intl.NumberFormat('en-MY', {
        style: 'currency',
        currency: 'MYR',
        maximumFractionDigits: 2,
    });
    const number = new Intl.NumberFormat();
    const charts = {};
    let activeRequest;
    let categoriesLoaded = false;

    function createChart(canvasId, type, options = {}) {
        return new Chart(document.getElementById(canvasId), {
            type,
            data: { labels: [], datasets: [] },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: type === 'doughnut', position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label(context) {
                                const value = type === 'doughnut'
                                    ? context.parsed
                                    : context.raw;
                                const label = type === 'doughnut' ? context.label : context.dataset.label;
                                return `${label}: ${type === 'doughnut' ? number.format(value) : currency.format(value)}`;
                            },
                        },
                    },
                },
                scales: type === 'doughnut' ? {} : {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, ticks: { callback: value => currency.format(value) } },
                },
                ...options,
            },
        });
    }

    function initializeCharts() {
        charts.salesByCategory = createChart('sales-by-category', 'bar', {
            indexAxis: 'y',
            scales: {
                x: { beginAtZero: true, ticks: { callback: value => currency.format(value) } },
                y: { grid: { display: false } },
            },
        });
        charts.salesOverTime = createChart('sales-over-time', 'line', {
            elements: { line: { tension: 0.3 }, point: { radius: 2, hoverRadius: 5 } },
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true, ticks: { callback: value => currency.format(value) } },
            },
        });
        charts.orderStatus = createChart('order-status', 'doughnut');
    }

    function updateChart(chart, data, series) {
        // Tables remain available when the chart library cannot be loaded.
        const body = document.querySelector('[data-series="' + series + '"]');
        body.replaceChildren();
        data.labels.forEach((label, index) => {
            const row = body.insertRow();
            row.insertCell().textContent = label;
            const value = data.datasets[0].data[index];
            row.insertCell().textContent = series === "by_status" ? number.format(value) : currency.format(value);
        });
        const plot = document.querySelector('[data-chart="' + series + '"]');
        plot.hidden = !chart || data.labels.length === 0;
        if (!data.labels.length) body.insertRow().insertCell().textContent = "No matching orders.";
        if (!chart || !data.labels.length) {
            body.closest("details").open = true;
            return;
        }
        chart.data.labels = data.labels;
        chart.data.datasets = data.datasets;
        chart.update();
    }

    function populateCategories(categories) {
        if (categoriesLoaded) return;

        categories.forEach(category => {
            const option = document.createElement('option');
            option.value = category.category_id;
            option.textContent = category.category_name;
            categoryFilter.append(option);
        });
        categoriesLoaded = true;
    }

    function updateSummary(summary, threshold) {
        document.getElementById('kpi-sales').textContent = currency.format(summary.sales);
        document.getElementById('kpi-orders').textContent = number.format(summary.orders);
        document.getElementById('kpi-average').textContent = currency.format(summary.average_order_value);
        document.getElementById('kpi-customers').textContent = number.format(summary.customers);
        document.getElementById('kpi-low-stock').textContent = number.format(summary.low_stock);
        document.getElementById('low-stock-caption').textContent = `At or below ${threshold} units`;
    }

    async function refreshDashboard() {
        if (activeRequest) activeRequest.abort();
        const requestController = new AbortController();
        activeRequest = requestController;
        const query = new URLSearchParams({ period: periodFilter.value });
        if (categoryFilter.value) query.set('category_id', categoryFilter.value);

        errorMessage.hidden = true;
        filterStatus.textContent = 'Updating…';
        periodFilter.disabled = true;
        categoryFilter.disabled = true;

        try {
            const response = await fetch(`/api/analytics?${query}`, {
                headers: { Accept: 'application/json' },
                signal: requestController.signal,
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.error || 'Analytics data could not be loaded.');

            populateCategories(result.categories);
            updateSummary(result.dashboard.summary, result.dashboard.low_stock_threshold);
            updateChart(charts.salesByCategory, result.dashboard.charts.sales_by_category, 'by_category');
            updateChart(charts.salesOverTime, result.dashboard.charts.sales_over_time, 'by_date');
            updateChart(charts.orderStatus, result.dashboard.charts.order_status, 'by_status');
            const list = document.createElement('ul');
            result.dashboard.stock.forEach(product => {
                const li = document.createElement('li');
                li.textContent = product.product_name + ' — ' + product.stock_qty + ' left';
                list.append(li);
            });
            if (!list.children.length) list.textContent = 'No low-stock products.';
            document.getElementById('low-list').replaceChildren(list);
            filterStatus.textContent = `Updated ${new Intl.DateTimeFormat(undefined, {
                hour: 'numeric',
                minute: '2-digit',
                second: '2-digit',
            }).format(new Date())}`;
        } catch (error) {
            if (error.name === 'AbortError') return;
            errorMessage.textContent = error.message;
            errorMessage.hidden = false;
            filterStatus.textContent = 'Update failed';
        } finally {
            if (activeRequest === requestController && !requestController.signal.aborted) {
                periodFilter.disabled = false;
                categoryFilter.disabled = false;
            }
        }
    }

    if (window.Chart) initializeCharts();
    document.getElementById('analytics-filters').addEventListener('reset', () => setTimeout(refreshDashboard, 0));
    periodFilter.addEventListener('change', refreshDashboard);
    categoryFilter.addEventListener('change', refreshDashboard);
    refreshDashboard();
    window.setInterval(refreshDashboard, 60000);
})();
