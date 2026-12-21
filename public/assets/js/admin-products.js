(function () {
  'use strict';

  // Bootstrap provides the button that opened the modal, for both Add and Edit.
  const modal = document.getElementById('productModal');
  modal.addEventListener('show.bs.modal', function (event) {
    const product = JSON.parse(event.relatedTarget?.dataset.product || '{}');
    const form = modal.querySelector('form');
    form.reset();
    document.getElementById('productModalLabel').textContent =
      product.product_id ? 'Edit Product #' + product.product_id : 'Add New Product';
    form.elements.id.value = product.product_id ?? '';
    form.elements.name.value = product.product_name ?? '';
    form.elements.category_id.value = product.category_id ?? '';
    form.elements.description.value = product.description ?? '';
    form.elements.price.value = product.price_rm ?? '';
    form.elements.stock.value = product.stock_qty ?? '';
  });
})();
