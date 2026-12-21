(function () {
  'use strict';

  function showMessage(button, message) {
    var area = button.parentElement.querySelector('[data-cart-feedback]');

    if (!area) {
      area = document.createElement('span');
      area.setAttribute('data-cart-feedback', '');
      area.setAttribute('aria-live', 'polite');
      button.parentElement.appendChild(area);
    }

    area.textContent = message;
  }

  async function addToCart(button) {
    var productId = Number(button.dataset.productId);
    var tokenElement = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = tokenElement ? tokenElement.content : '';

    if (!Number.isInteger(productId) || productId < 1) {
      showMessage(button, 'Invalid product.');
      return;
    }

    var form = button.closest('.add-to-cart-form');
    var quantityField = form ? form.querySelector('[name=quantity]') : null;
    var quantity = quantityField ? Number(quantityField.value) : 1;

    if (!Number.isInteger(quantity) || quantity < 1) {
      showMessage(button, 'Choose a valid quantity.');
      return;
    }

    button.disabled = true;
    showMessage(button, 'Adding…');

    try {
      var response = await fetch('/api/cart/update', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-Token': csrfToken
        },
        body: JSON.stringify({
          action: 'add',
          product_id: productId,
          quantity: quantity
        })
      });

      var result = await response.json();

      if (!response.ok || !result.ok) {
        throw new Error(result.message || 'Could not add this item.');
      }

      var count = document.querySelector('.bag-count');
      if (count) {
        count.textContent = String(result.item_count);
      }

      showMessage(button, 'Added to bag.');
    } catch (error) {
      showMessage(button, error.message || 'Could not reach the server.');
    } finally {
      button.disabled = false;
    }
  }

  document.addEventListener('click', function (event) {
    var button = event.target.closest('.btn-add-cart');

    if (button && !button.closest('.add-to-cart-form')) {
      addToCart(button);
    }
  });

  document.addEventListener('submit', function (event) {
    var form = event.target.closest('.add-to-cart-form');
    if (!form) return;

    event.preventDefault();
    var button = event.submitter || form.querySelector('.btn-add-cart');
    if (button) addToCart(button);
  });
    async function changeCart(button) {
    var row = button.closest('[data-cart-row]');
    var itemId = Number(button.dataset.cartItemId);
    var action = button.dataset.cartAction;
    var tokenElement = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = tokenElement ? tokenElement.content : '';

    if (!row || !Number.isInteger(itemId) || itemId < 1) {
      return;
    }

    var payload = {
      action: action,
      cart_item_id: itemId
    };

    if (action === 'increase' || action === 'decrease') {
      var quantityElement = row.querySelector('[data-cart-quantity]');
      var quantity = Number(quantityElement.textContent);
      payload.action = 'quantity';
      payload.quantity = action === 'increase' ? quantity + 1 : quantity - 1;
    }

    var keepDisabled = false;

    button.disabled = true;
    showMessage(button, 'Updating…');

    try {
      var response = await fetch('/api/cart/update', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-Token': csrfToken
        },
        body: JSON.stringify(payload)
      });

      var result = await response.json();

      if (!response.ok || !result.ok) {
        throw new Error(result.message || 'Could not update the cart.');
      }

      var bagCount = document.querySelector('.bag-count');
      if (bagCount) bagCount.textContent = String(result.item_count);

      var itemCount = document.querySelector('[data-cart-item-count]');
      if (itemCount) itemCount.textContent = String(result.item_count);

      var subtotal = document.querySelector('[data-cart-subtotal]');
      if (subtotal) subtotal.textContent = 'RM ' + result.subtotal_rm;

      if (action === 'remove') {
        row.remove();

        if (result.items.length === 0) {
          var layout = document.querySelector('.cart-layout');
          var emptyMessage = document.createElement('p');
          emptyMessage.textContent = 'Your bag is empty.';

          var shopLink = document.createElement('a');
          shopLink.href = '/products';
          shopLink.className = 'btn';
          shopLink.textContent = 'Explore the collection';

          if (layout) layout.replaceWith(emptyMessage, shopLink);
        }
      } else {
        var updatedItem = result.items.find(function (item) {
          return Number(item.cart_item_id) === itemId;
        });

        if (updatedItem) {
          row.querySelector('[data-cart-quantity]').textContent = String(updatedItem.quantity);
          row.querySelector('[data-cart-line-total]').textContent =
            'RM ' + Number(updatedItem.line_total_rm).toFixed(2);

          var decreaseButton = row.querySelector('[data-cart-action="decrease"]');
          if (decreaseButton) decreaseButton.disabled = Number(updatedItem.quantity) <= 1;

          var increaseButton = row.querySelector('[data-cart-action="increase"]');
          if (increaseButton) {
            increaseButton.disabled =
              Number(updatedItem.quantity) >= Number(updatedItem.stock_qty) ||
              !Boolean(Number(updatedItem.is_available));
          }

          keepDisabled = action === 'increase'
            ? increaseButton.disabled
            : (action === 'decrease' && decreaseButton ? decreaseButton.disabled : false);
          
        }
      }

      showMessage(button, 'Updated.');
    } catch (error) {
      showMessage(button, error.message || 'Could not reach the server.');
    } finally {
      button.disabled = keepDisabled;
    }
  }

  document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-cart-action]');
    if (button) changeCart(button);
  });
})();