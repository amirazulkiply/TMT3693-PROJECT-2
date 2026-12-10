<section class="container account-page">
  <div class="account-card">
    <p class="kicker"><span class="tiny-line"></span>Member account</p>
    <h1>Hello, <?= e($user['full_name']) ?></h1>
    <p class="muted">Your verified contact and delivery details for KrafBorneo orders.</p>
    <dl class="details-list">
      <dt>Email</dt><dd><?= e($user['email']) ?></dd>
      <dt>Mobile</dt><dd><?= e($user['contact_no']) ?></dd>
      <dt>Delivery address</dt><dd><?= e($user['address']) ?>, <?= e($user['postcode']) ?> <?= e($user['city']) ?>, <?= e($user['state']) ?></dd>
      <dt>Account type</dt><dd><?= e(ucfirst($user['role'])) ?></dd>
      <dt>Last sign-in</dt><dd><?= e($user['last_login_at'] ?? 'First visit') ?></dd>
    </dl>
    <div class="row-actions">
      <a class="btn" href="/profile">Edit profile</a>
      <a class="btn btn-secondary" href="/#craft-edit">Explore crafts</a>
    </div>
    <p class="catalog-note">Order history appears here once Member 7&rsquo;s module is merged.</p>
  </div>
</section>
