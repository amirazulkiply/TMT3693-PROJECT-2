<section class="container catalog-section">
  <a href="/products" class="back-link">&larr; Back to Shop Crafts</a>

  <article class="product-detail-card">
    <div>
      <img src="<?= productImage($product) ?>"
           alt="<?= e($product['product_name']) ?>"
           class="product-detail-img">
    </div>

    <div class="product-detail-info">
      <span class="craft-cat"><?= e($product['category_name']) ?></span>
      <h1 class="product-detail-title"><?= e($product['product_name']) ?></h1>
      <p class="product-detail-price">RM <?= number_format((float)$product['price_rm'], 2) ?></p>
      <p class="product-detail-desc"><?= e($product['description']) ?></p>

      <?php if (!empty($product['tags'])): ?>
        <div class="tag-list">
          <?php foreach ($product['tags'] as $tag): ?>
            <a href="/products?tag=<?= e($tag['tag_id']) ?>" class="tag-pill">#<?= e($tag['tag_name']) ?></a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <p class="stock-status<?= (int)$product['stock_qty'] > 0 ? '' : ' out' ?>">
        <?= (int)$product['stock_qty'] > 0 ? 'In Stock: ' . e($product['stock_qty']) . ' units available (Max 10 per order)' : 'Currently Out of Stock' ?>
      </p>

      <?php if ((int)$product['stock_qty'] > 0): ?>
        <form class="add-to-cart-form bag-form" action="/api/cart/update" method="POST">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="product_id" value="<?= e($product['product_id']) ?>">
          <label for="qty">Quantity:</label>
          <input id="qty" type="number" name="quantity" value="1" min="1" max="<?= min(\App\Services\RuleValidator::MAX_QTY_PER_SKU, (int)$product['stock_qty']) ?>" required>
          <button type="submit" class="btn btn-add-cart" data-product-id="<?= e($product['product_id']) ?>">Add to Bag</button>
        </form>
      <?php endif; ?>
    </div>
  </article>
</section>
