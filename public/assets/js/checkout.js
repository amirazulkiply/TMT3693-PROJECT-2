document.addEventListener('DOMContentLoaded', function () {
    'use strict';
    const form = document.getElementById('checkout-form');
    const btn = document.getElementById('checkout-submit');
    const statusBox = document.getElementById('payment-sim-status');
    const allowedMethods = new Set(['FPX', 'S Pay Global', 'Dummy Card']);

    // Only preview the rate here. The server recalculates the final amount at checkout.
    const estimate = document.getElementById('shipping-estimate');
    if (estimate) {
        const postcode = form.elements.postcode;
        const zones = JSON.parse(estimate.dataset.zones);
        const subtotal = Number(estimate.dataset.subtotal);
        const money = new Intl.NumberFormat('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        function updateShipping() {
            const valid = /^\d{5}$/.test(postcode.value);
            estimate.querySelector('[data-shipping-hint]').hidden = valid;
            estimate.querySelector('[data-shipping-values]').hidden = !valid;
            if (!valid) return;
            const prefix = Number(postcode.value.slice(0, 2));
            const zone = zones.find(item => prefix >= item.from && prefix <= item.to);
            const rate = subtotal > Number(estimate.dataset.freeAbove) ? 0 : zone.rate;
            estimate.querySelector('[data-zone]').textContent = zone.zone;
            estimate.querySelector('[data-rate]').textContent = rate ? 'RM ' + money.format(rate) : 'FREE';
            estimate.querySelector('[data-total]').textContent = 'RM ' + money.format(subtotal + rate);
        }
        postcode.addEventListener('input', updateShipping);
        updateShipping();
    }

    function getSelectedMethod() {
        const checked = document.querySelector('input[name="payment_method"]:checked');
        const val = checked ? checked.value : 'FPX';
        return allowedMethods.has(val) ? val : 'FPX';
    }

    function renderStatus(prefix, suffix) {
        if (!statusBox) return;
        const method = getSelectedMethod();
        const strong = document.createElement('strong');
        strong.id = 'payment-sim-method';
        strong.textContent = method;

        statusBox.textContent = prefix;
        statusBox.appendChild(strong);
        statusBox.appendChild(document.createTextNode(suffix));
    }

    document.addEventListener('change', function (e) {
        if (e.target && e.target.matches('input[name="payment_method"]')) {
            renderStatus('Simulated Gateway Status: Ready for ', ' sandbox confirmation.');
        }
    });

    renderStatus('Simulated Gateway Status: Ready for ', ' sandbox confirmation.');
    window.addEventListener('pageshow', function () {
        renderStatus('Simulated Gateway Status: Ready for ', ' sandbox confirmation.');
    });

    if (form && btn) {
        form.addEventListener('submit', function () {
            btn.disabled = true;
            renderStatus('Processing simulated ', ' transaction...');
        });
    }
});
