(function () {
  'use strict';

  const modal = document.getElementById('productModal');
  const form = modal.querySelector('form');
  const fields = form.elements;
  const preview = document.getElementById('previewImg');
  let product;

  function showPreview(url) {
    preview.hidden = !url;
    if (url) preview.src = url;
    else preview.removeAttribute('src');
  }

  function checkReason() {
    fields.audit_reason.required = Boolean(product.product_id) &&
      (Number(fields.price_rm.value) !== Number(product.price_rm) ||
       Number(fields.stock_qty.value) !== Number(product.stock_qty));
  }

  // Populate the shared dialog from the clicked row without inline JavaScript.
  modal.addEventListener('show.bs.modal', function (event) {
    const button = event.relatedTarget;
    product = JSON.parse(button.dataset.product || '{}');
    form.reset();
    document.getElementById('modalTitle').textContent =
      product.product_id ? 'Edit Product: ' + product.product_name : 'Add New Product';
    for (const name of ['product_id', 'product_name', 'category_id', 'description', 'price_rm', 'stock_qty']) {
      fields[name].value = product[name] ?? '';
    }
    fields.is_available.checked = !product.product_id || Number(product.is_available) === 1;
    document.getElementById('reasonBox').hidden = !product.product_id;
    showPreview(button.closest('tr')?.querySelector('.product-thumb')?.src);
    checkReason();
  });

  fields.stock_qty.addEventListener('input', checkReason);
  fields.price_rm.addEventListener('input', checkReason);
  fields.product_image.addEventListener('change', function () {
    const file = this.files[0];
    this.setCustomValidity('');
    if (!file) return;
    if (file.size > 2 * 1024 * 1024) {
      this.value = '';
      this.setCustomValidity('Image size must not exceed 2 MB.');
      this.reportValidity();
      this.setCustomValidity('');
      return;
    }
    const reader = new FileReader();
    reader.onload = () => {
      if (this.files[0] === file) showPreview(reader.result);
    };
    reader.readAsDataURL(file);
  });
})();
