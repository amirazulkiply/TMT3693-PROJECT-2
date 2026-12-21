<section class="container catalog-section">
  <div class="kb-hero">
    <div class="kb-hero-inner">
      <p class="kb-hero-eyebrow">Authentic Borneo Artisanship</p>
      <h1 class="kb-hero-title">Handcrafted Sarawak Heritage, Delivered to Your Door</h1>
      <p class="kb-hero-sub">
        Discover woven Iban Pua Kumbu, Bidayuh &amp; Orang Ulu beadwork, Penan rattan baskets, and Belian wood carvings from Kuching, Kota Samarahan, Sibu, and Kapit.
      </p>
      <form action="/products" method="GET" class="kb-hero-search">
        <input type="text" name="q" placeholder="Search Pua Kumbu, Sape, rattan, beadwork..." aria-label="Search Sarawak crafts">
        <button type="submit" class="btn kb-hero-btn">Explore</button>
      </form>
    </div>
  </div>

  <div class="kb-home-block">
    <div class="kb-section-head">
      <h2>Browse by Sarawak Craft Category</h2>
      <a href="/products" class="back-link">View All <?= e(array_sum(array_column($categories, 'product_count'))) ?> Crafts &rarr;</a>
    </div>
    <div class="kb-category-grid">
      <?php foreach ($categories as $cat): ?>
        <a href="/products?cat=<?= e($cat['category_id']) ?>" class="kb-cat-card">
          <h3><?= e($cat['category_name']) ?></h3>
          <p><?= e($cat['description']) ?></p>
          <span class="kb-cat-count"><?= e($cat['product_count']) ?> crafts available</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <div id="our-story" class="kb-home-block">
    <div class="kb-section-head">
      <h2>Featured Artisan Pieces</h2>
    </div>
    <div class="catalog-grid">
      <?php foreach ($featured as $item): ?>
        <article class="craft-card">
          <a href="/product?id=<?= e($item['product_id']) ?>">
            <img src="<?= productImage($item) ?>" alt="<?= e($item['product_name']) ?>">
          </a>
          <div class="craft-card-body">
            <span class="craft-cat"><?= e($item['category_name']) ?></span>
            <h3 class="craft-card-title">
              <a href="/product?id=<?= e($item['product_id']) ?>"><?= e($item['product_name']) ?></a>
            </h3>
            <p class="craft-price">RM <?= number_format((float)$item['price_rm'], 2) ?></p>
            <div class="craft-actions">
              <a href="/product?id=<?= e($item['product_id']) ?>" class="btn">View Details</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>