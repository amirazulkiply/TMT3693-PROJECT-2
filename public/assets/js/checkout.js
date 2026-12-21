document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('checkout-form');
    const btn = document.getElementById('checkout-submit');
    const statusBox = document.getElementById('payment-sim-status');
    const allowedMethods = new Set(['FPX', 'S Pay Global', 'Dummy Card']);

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
