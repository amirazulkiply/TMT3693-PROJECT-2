<?php
$signedIn = \App\Services\Auth::check();
$crafts = ['Textiles', 'Beadwork', 'Woven goods', 'Wood carving', 'Pottery & gifts'];
?>
<section class="hero" aria-labelledby="hero-title">
  <div class="hero-copy">
    <div class="hero-origin"><span class="tiny-line"></span>Sarawak, Malaysian Borneo</div>
    <h1 id="hero-title">Crafted in<br><em>Sarawak.</em></h1>
    <p>Discover the textiles, beadwork and woven goods that carry the craft traditions of Sarawak into everyday life.</p>
    <?php if ($signedIn): ?>
      <a class="btn hero-cta" href="/dashboard">My dashboard <span class="arrow-northeast" aria-hidden="true"></span></a>
    <?php else: ?>
      <a class="btn hero-cta" href="/register">Create an account <span class="arrow-northeast" aria-hidden="true"></span></a>
    <?php endif; ?>
  </div>
  <figure class="hero-photo">
    <img src="/assets/img/hero.webp" width="1080" height="840" alt="A woven basket, patterned red textile and earthenware pot in warm studio light">
  </figure>
</section>

<section class="collection-strip" aria-label="Sarawak craft categories">
  <div class="container collection-strip-inner">
    <h2>Shop by craft</h2>
    <div class="category-list">
      <?php foreach ($crafts as $idx => $label): ?>
        <a href="/#our-story"><span class="craft-icon craft-icon-<?= $idx ?>" aria-hidden="true"></span><?= e($label) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="story-block" id="our-story" aria-labelledby="story-title">
  <div class="container story-inner">
    <div>
      <p class="kicker"><span class="tiny-line"></span>Our story</p>
      <h2 id="story-title">A home for<br><em>Sarawak craft.</em></h2>
    </div>
    <div>
      <p>KrafBorneo brings Sarawak&rsquo;s craft traditions into one curated online store. Create a member account to manage your verified delivery profile and secure sessions &mdash; the live product catalogue plugs into this storefront from Member 2&rsquo;s module.</p>
      <?php if (!$signedIn): ?>
        <a class="text-link" href="/register">Join KrafBorneo <span class="arrow-northeast" aria-hidden="true"></span></a>
      <?php else: ?>
        <a class="text-link" href="/dashboard">Open my dashboard <span class="arrow-northeast" aria-hidden="true"></span></a>
      <?php endif; ?>
    </div>
  </div>
</section>
