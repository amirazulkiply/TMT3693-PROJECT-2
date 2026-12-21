<section class="container page-shell cart-page">
  <a href="/products">← Continue shopping</a>
  <h1>Your bag</h1>

  <?php if (empty($items)): ?>
    <p>Your bag is empty.</p>
    <a class="btn" href="/products">Explore the collection</a>
  <?php else: ?>
    <div class="cart-layout">
      <div class="cart-items">
        <?php foreach ($items as $item): ?>
          <article class="cart-item" data-cart-row data-limit="<?= e($item['quantity_limit']) ?>">
            <img
              src="<?= productImage($item) ?>"
              alt="<?= e($item['product_name']) ?>"
            >

            <div class="cart-item-info">
              <h2><?= e($item['product_name']) ?></h2>
              <p>RM <?= number_format((float) $item['price_rm'], 2) ?> each</p>
              <p><?= e($item['stock_qty']) ?> in stock</p>

              <button
                type="button"
                data-cart-action="decrease"
                data-cart-item-id="<?= e($item['cart_item_id']) ?>"
                <?= (int) $item['quantity'] <= 1 || !$item['is_available'] || $item['quantity_limit'] === 0 ? 'disabled' : '' ?>
              >−</button>

              <span data-cart-quantity><?= e($item['quantity']) ?></span>

              <button
                type="button"
                data-cart-action="increase"
                data-cart-item-id="<?= e($item['cart_item_id']) ?>"
                <?= ((int) $item['quantity'] >= $item['quantity_limit'] || !(bool) $item['is_available']) ? 'disabled' : '' ?>
              >+</button>

              <button
                type="button"
                data-cart-action="remove"
                data-cart-item-id="<?= e($item['cart_item_id']) ?>"
              >Remove</button>

              <p data-cart-line-total>
                RM <?= number_format((float) $item['line_total_rm'], 2) ?>
              </p>
              <p data-cart-feedback aria-live="polite"></p>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <aside class="cart-summary">
        <h2>Order summary</h2>
        <p>Items <span data-cart-item-count><?= e($itemCount) ?></span></p>
        <p>Subtotal <span data-cart-subtotal>RM <?= e($subtotal) ?></span></p>
        <p>Delivery is calculated during checkout.</p>
        <a class="btn" href="/checkout">Continue to checkout →</a>
      </aside>
    </div>
  <?php endif; ?>
</section>
