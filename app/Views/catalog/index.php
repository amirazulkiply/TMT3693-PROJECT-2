<section class="container catalog-section">
  <div class="catalog-header">
    <div>
      <p class="catalog-eyebrow">Sarawak Heritage Collection</p>
      <h1 class="catalog-title">Shop Sarawak Crafts</h1>
    </div>
    <p class="muted">
      Showing <?= count($products) ?> of <?= e($pagination['totalItems']) ?> crafts
      (Page <?= e($pagination['currentPage']) ?> of <?= e($pagination['totalPages']) ?>)
    </p>
  </div>

  <div class="catalog-layout">
    <aside class="catalog-sidebar">
      <h2>Search &amp; Filter</h2>
      <form action="/products" method="GET" class="filter-form">
        <div>
          <label for="f-q">Keyword</label>
          <input id="f-q" type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="e.g. Pua Kumbu, Sape...">
        </div>

        <div>
          <label for="f-cat">Category</label>
          <select id="f-cat" name="cat">
            <option value="">All Categories</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= e($c['category_id']) ?>" <?= (string)$filters['cat'] === (string)$c['category_id'] ? 'selected' : '' ?>>
                <?= e($c['category_name']) ?> (<?= e($c['product_count']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label for="f-tag">Heritage / Material Tag</label>
          <select id="f-tag" name="tag">
            <option value="">All Tags</option>
            <?php foreach ($tags as $t): ?>
              <option value="<?= e($t['tag_id']) ?>" <?= (string)$filters['tag'] === (string)$t['tag_id'] ? 'selected' : '' ?>>
                <?= e($t['tag_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="price-row">
          <div>
            <label for="f-min">Min (RM)</label>
            <input id="f-min" type="number" step="0.01" min="0" name="min" value="<?= e($filters['min']) ?>" placeholder="0.00">
          </div>
          <div>
            <label for="f-max">Max (RM)</label>
            <input id="f-max" type="number" step="0.01" min="0" name="max" value="<?= e($filters['max']) ?>" placeholder="500.00">
          </div>
        </div>

        <div>
          <label for="f-sort">Sort By</label>
          <select id="f-sort" name="sort">
            <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
            <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
            <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
            <option value="name_asc" <?= $filters['sort'] === 'name_asc' ? 'selected' : '' ?>>Name: A to Z</option>
          </select>
        </div>

        <div class="filter-actions">
          <button type="submit" class="btn">Apply Filters</button>
          <a href="/products" class="btn btn-secondary">Reset</a>
        </div>
      </form>
    </aside>

    <div>
      <?php if (empty($products)): ?>
        <div class="catalog-empty">
          <p>No Sarawak crafts matched your selected filters.</p>
          <a href="/products" class="btn">Clear All Filters</a>
        </div>
      <?php else: ?>
        <div class="catalog-grid">
          <?php foreach ($products as $p): ?>
            <article class="craft-card">
              <a href="/product?id=<?= e($p['product_id']) ?>">
                <img src="<?= productImage($p) ?>" alt="<?= e($p['product_name']) ?>">
              </a>
              <div class="craft-card-body">
                <span class="craft-cat"><?= e($p['category_name']) ?></span>
                <h3 class="craft-card-title">
                  <a href="/product?id=<?= e($p['product_id']) ?>"><?= e($p['product_name']) ?></a>
                </h3>
                <p class="craft-stock">
                  <?= (int)$p['stock_qty'] > 0 ? 'In stock (' . e($p['stock_qty']) . ' available)' : 'Out of stock' ?>
                </p>
                <p class="craft-price">RM <?= number_format((float)$p['price_rm'], 2) ?></p>
                <form class="craft-actions add-to-cart-form" action="/api/cart/update" method="post">
                  <a href="/product?id=<?= e($p['product_id']) ?>" class="btn btn-secondary">Details</a>
                  <?php if ((int)$p['stock_qty'] > 0): ?>
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= e($p['product_id']) ?>">
                    <button type="submit" class="btn btn-add-cart" data-product-id="<?= e($p['product_id']) ?>">+ Bag</button>
                  <?php endif; ?>
                </form>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <?php if ($pagination['totalPages'] > 1): ?>
          <nav aria-label="Catalog pagination" class="catalog-pagination">
            <?php for ($i = 1; $i <= $pagination['totalPages']; $i++): ?>
              <?php $query = http_build_query(array_merge($filters, ['page' => $i])); ?>
              <a href="/products?<?= e($query) ?>" class="page-link<?= $i === $pagination['currentPage'] ? ' is-active' : '' ?>">
                <?= $i ?>
              </a>
            <?php endfor; ?>
          </nav>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</section>
