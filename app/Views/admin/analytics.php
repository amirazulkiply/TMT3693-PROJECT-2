<section class="kb-admin">
    <span class="adm-label">Shop administration</span>
    <h1>Analytics</h1>

    <nav class="adm-nav" aria-label="Administration sections">
      <a href="/admin/analytics" aria-current="page">Analytics</a>
      <a href="/admin">Shop administration</a>
    </nav>

    <form id="analytics-filters" class="adm-filters">
      <label>Category
        <select id="category-filter"><option value="">All categories</option></select>
      </label>
      <label>Period
        <select id="period-filter">
          <option value="7">Last 7 days</option>
          <option value="30" selected>Last 30 days</option>
          <option value="90">Last 90 days</option>
          <option value="all">All time</option>
        </select>
      </label>
      <button type="reset" class="adm-quiet">Reset filters</button>
      <span id="filter-status" role="status"></span>
    </form>
    <p class="flash error" id="dashboard-error" role="alert" hidden></p>

    <p class="adm-detail">Sales exclude shipping and unpaid, cancelled or failed orders. Stock is current for the selected category.</p>

    <section class="adm-kpis" aria-label="Key indicators">
      <article><h2>Merchandise sales</h2><strong id="kpi-sales">—</strong></article>
      <article><h2>Transactions</h2><strong id="kpi-orders">—</strong></article>
      <article><h2>Average order</h2><strong id="kpi-average">—</strong></article>
      <article><h2>Customers</h2><strong id="kpi-customers">—</strong></article>
      <article><h2>Low-stock products</h2><strong id="kpi-low-stock">—</strong></article>
    </section>

    <section class="adm-charts" aria-label="Sales reports">
      <article class="adm-card">
        <h2>Sales by category</h2>
        <div data-chart="by_category"><canvas id="sales-by-category"></canvas></div>
        <details class="adm-data"><summary>View sales by category data</summary>
          <table><thead><tr><th>Category</th><th>Sales (RM)</th></tr></thead><tbody data-series="by_category"></tbody></table>
        </details>
      </article>
      <article class="adm-card">
        <h2>Sales over time</h2>
        <div data-chart="by_date"><canvas id="sales-over-time"></canvas></div>
        <details class="adm-data"><summary>View sales over time data</summary>
          <table><thead><tr><th>Date</th><th>Sales (RM)</th></tr></thead><tbody data-series="by_date"></tbody></table>
        </details>
      </article>
      <article class="adm-card">
        <h2>Orders by status</h2>
        <div data-chart="by_status"><canvas id="order-status"></canvas></div>
        <details class="adm-data"><summary>View orders by status data</summary>
          <table><thead><tr><th>Status</th><th>Orders</th></tr></thead><tbody data-series="by_status"></tbody></table>
        </details>
      </article>
    </section>

    <section class="adm-card">
      <h2>Stock to review</h2>
      <p class="adm-detail"><span id="low-stock-caption"></span>. Up to ten products, lowest stock first.</p>
      <div id="low-list"></div>
    </section>
  </section>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>
<script src="<?= asset('/assets/js/dashboard_charts.js') ?>" defer></script>
