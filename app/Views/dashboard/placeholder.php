<section class="container account-page">
  <div class="account-card compact">
    <p class="kicker"><span class="tiny-line"></span>Protected route</p>
    <h1><?= e($heading) ?></h1>
    <p>Signed in as <strong><?= e($user['full_name']) ?></strong> (<?= e($user['role']) ?>).</p>
    <p class="muted">This page is a placeholder that proves server-side RBAC access control works. The module owner replaces its body while keeping the middleware guard at the top.</p>
    <div class="row-actions">
      <a class="btn btn-secondary" href="/dashboard">Back to dashboard</a>
    </div>
  </div>
</section>
