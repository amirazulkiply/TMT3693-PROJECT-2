(function () {
  'use strict';

  const toast = document.querySelector('[data-cart-toast]');
  let hideToast;

  function feedback(message) {
    clearTimeout(hideToast);
    toast.textContent = message;
    toast.hidden = false;
    hideToast = setTimeout(() => { toast.hidden = true; }, 4000);
  }

  // Send a normal PHP form as well as the header so hosts that strip custom headers work.
  async function update(data) {
    const token = document.querySelector('meta[name="csrf-token"]').content;
    data.set('csrf_token', token);
    const response = await fetch('/api/cart/update', {
      method: 'POST',
      headers: { Accept: 'application/json', 'X-CSRF-Token': token, 'X-Requested-With': 'XMLHttpRequest' },
      body: data
    });
    if (!response.headers.get('content-type')?.includes('application/json')) {
      throw new Error('Unable to update the bag. Refresh the page and try again.');
    }
    const result = await response.json();
    if (!response.ok || !result.ok) throw new Error(result.message || 'Unable to update the bag.');
    document.querySelector('.bag-count').textContent = result.item_count;
    return result;
  }

  // Catalogue and detail page use the same form, including keyboard submission.
  document.addEventListener('submit', async function (event) {
    const form = event.target.closest('.add-to-cart-form');
    if (!form) return;
    event.preventDefault();
    const button = form.querySelector('.btn-add-cart');
    if (!button || button.disabled) return;
    button.disabled = true;
    try {
      await update(new FormData(form));
      feedback('Added to bag.');
    } catch (error) {
      feedback(error.message);
    } finally {
      button.disabled = false;
    }
  });

  document.addEventListener('click', async function (event) {
    const button = event.target.closest('[data-cart-action]');
    if (!button) return;

    const row = button.closest('[data-cart-row]');
    const area = row.querySelector('[data-cart-feedback]');
    const quantity = row.querySelector('[data-cart-quantity]');
    const action = button.dataset.cartAction;
    const data = new FormData();
    data.set('cart_item_id', button.dataset.cartItemId);
    data.set('action', action === 'remove' ? 'remove' : 'quantity');
    if (action !== 'remove') {
      data.set('quantity', action === 'increase'
        ? Number(quantity.textContent) + 1
        : Math.min(Number(quantity.textContent) - 1, Number(row.dataset.limit)));
    }

    // Avoid overlapping requests from different rows overwriting totals out of order.
    const controls = document.querySelectorAll('[data-cart-action]:enabled');
    controls.forEach(control => { control.disabled = true; });
    area.textContent = 'Updating…';
    let item;
    try {
      const result = await update(data);
      document.querySelector('[data-cart-item-count]').textContent = result.item_count;
      document.querySelector('[data-cart-subtotal]').textContent = 'RM ' + result.subtotal_rm;
      if (action === 'remove') {
        row.remove();
        if (result.items.length === 0) window.location.reload();
        return;
      }
      item = result.items.find(line => String(line.cart_item_id) === button.dataset.cartItemId);
      if (!item) {
        window.location.reload();
        return;
      }
      quantity.textContent = item.quantity;
      row.querySelector('[data-cart-line-total]').textContent = 'RM ' + Number(item.line_total_rm).toFixed(2);
      area.textContent = 'Updated.';
    } catch (error) {
      area.textContent = error.message;
    } finally {
      controls.forEach(control => { control.disabled = false; });
      if (item) {
        row.dataset.limit = item.quantity_limit;
        row.querySelector('[data-cart-action="decrease"]').disabled = item.quantity <= 1;
        row.querySelector('[data-cart-action="increase"]').disabled =
          item.quantity >= item.quantity_limit || !Number(item.is_available);
      }
    }
  });

  // Returning from checkout or login can restore an outdated CSRF token and bag count.
  window.addEventListener('pageshow', event => {
    if (event.persisted) window.location.reload();
  });
})();
