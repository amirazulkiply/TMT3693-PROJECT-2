<h1>Hello, <?= e($user['full_name']) ?></h1>
<section class="card">
  <h2>Your details</h2>
  <dl class="details">
    <dt>Email</dt><dd><?= e($user['email']) ?></dd>
    <dt>Mobile</dt><dd><?= e($user['contact_no']) ?></dd>
    <dt>Delivery address</dt><dd><?= e($user['address']) ?>, <?= e($user['postcode']) ?> <?= e($user['city']) ?>, <?= e($user['state']) ?></dd>
    <dt>Account type</dt><dd><?= e(ucfirst($user['role'])) ?></dd>
    <dt>Last login</dt><dd><?= e($user['last_login_at'] ?? 'First visit') ?></dd>
  </dl>
  <p><a class="btn" href="/profile">Edit profile</a></p>
</section>
<p class="hint">Order history appears here once Member 7's module is merged.</p>
