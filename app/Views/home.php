<?php
$picks = [
    ['img' => '/assets/img/product-01.webp', 'cat' => 'Textiles',     'name' => 'Iban Pua Kumbu Table Runner',               'price' => 'RM 189.90'],
    ['img' => '/assets/img/product-05.webp', 'cat' => 'Beadwork',     'name' => 'Bidayuh Pangiah Ceremonial Bead Necklace',   'price' => 'RM 165.00'],
    ['img' => '/assets/img/product-09.webp', 'cat' => 'Woven goods',  'name' => 'Penan Ajat Rattan Tote Basket',              'price' => 'RM 135.00'],
    ['img' => '/assets/img/product-13.webp', 'cat' => 'Wood carving', 'name' => 'Carved Rhinoceros Hornbill Figurine',        'price' => 'RM 245.00'],
];
$crafts = ['Textiles', 'Beadwork', 'Woven goods', 'Wood carving', 'Pottery & gifts'];
?>
<section class="hero" aria-labelledby="hero-title">
  <div class="hero-copy">
    <div class="hero-origin"><span class="tiny-line"></span>Sarawak, Malaysian Borneo</div>
    <h1 id="hero-title">Crafted in<br><em>Sarawak.</em></h1>
    <p>Discover the textiles, beadwork and woven goods that carry the craft traditions of Sarawak into everyday life.</p>
    <a class="btn hero-cta" href="/#craft-edit">Explore the collection <span class="arrow-northeast" aria-hidden="true"></span></a>
  </div>
  <figure class="hero-photo">
    <img src="/assets/img/hero.webp" width="1080" height="840" alt="A woven basket, patterned red textile and earthenware pot in warm studio light">
  </figure>
</section>

<section class="collection-strip" aria-label="Shop by craft">
  <div class="container collection-strip-inner">
    <h2>Shop by craft</h2>
    <div class="category-list">
      <?php foreach ($crafts as $idx => $label): ?>
        <a href="/#craft-edit"><span class="craft-icon craft-icon-<?= $idx ?>" aria-hidden="true"></span><?= e($label) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="container curated" id="craft-edit" aria-labelledby="edit-title">
  <div class="section-heading">
    <div>
      <p class="kicker"><span class="tiny-line"></span>From the collection</p>
      <h2 id="edit-title">The craft edit</h2>
    </div>
    <a href="<?= \App\Services\Auth::check() ? '/dashboard' : '/register' ?>" class="text-link">
      <?= \App\Services\Auth::check() ? 'My dashboard' : 'Create an account' ?>
      <span class="arrow-northeast" aria-hidden="true"></span>
    </a>
  </div>

  <div class="product-grid">
    <?php foreach ($picks as $item): ?>
      <article class="product-card">
        <a class="card-picture" href="<?= \App\Services\Auth::check() ? '/checkout' : '/login' ?>" aria-label="View <?= e($item['name']) ?>">
          <img src="<?= e($item['img']) ?>" alt="<?= e($item['name']) ?>" width="540" height="475" loading="lazy">
        </a>
        <div class="product-card-body">
          <a class="card-category" href="/#craft-edit"><?= e($item['cat']) ?></a>
          <h3><a href="<?= \App\Services\Auth::check() ? '/checkout' : '/login' ?>"><?= e($item['name']) ?></a></h3>
          <p class="card-price"><?= e($item['price']) ?></p>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <p class="catalog-note">Full 20-piece searchable catalogue plugs in from Member 2&rsquo;s module; all 20 studio craft photos are already staged in the shared asset library.</p>
</section>

<section class="story-block" id="our-story" aria-labelledby="story-title">
  <div class="container story-inner">
    <div>
      <p class="kicker"><span class="tiny-line"></span>Our story</p>
      <h2 id="story-title">A home for<br><em>Sarawak craft.</em></h2>
    </div>
    <div>
      <p>KrafBorneo brings Sarawak&rsquo;s craft traditions into one curated collection. Explore the textures of Pua Kumbu weaving, the colour of beadwork and the forms of wood, rattan and clay from verified artisans across Kuching, Kota Samarahan, Sibu and Kapit.</p>
      <?php if (!\App\Services\Auth::check()): ?>
        <a class="text-link" href="/register">Join KrafBorneo <span class="arrow-northeast" aria-hidden="true"></span></a>
      <?php else: ?>
        <a class="text-link" href="/dashboard">Go to my account <span class="arrow-northeast" aria-hidden="true"></span></a>
      <?php endif; ?>
    </div>
  </div>
</section>
