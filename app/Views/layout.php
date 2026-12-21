<?php
use App\Core\Csrf;
use App\Core\Request;
use App\Services\Auth;

$user = Auth::user();
$path = Request::path();
?><!doctype html>
<html lang="en-MY">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
  <meta name="theme-color" content="#1c3f34">
  <title><?= e($title) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= asset('/assets/img/favicon.svg') ?>">
  <?php if ($path === '/admin/products'): ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= asset('/assets/css/admin-products.css') ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="<?= asset('/assets/fonts/fonts.css') ?>">
  <link rel="stylesheet" href="<?= asset('/assets/css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('/assets/css/catalog.css') ?>">
  <link rel="stylesheet" href="<?= asset('/assets/css/cart.css') ?>">
  <?php if ($path === '/checkout'): ?>
    <link rel="stylesheet" href="<?= asset('/assets/css/checkout.css') ?>">
  <?php endif; ?>
  <?php if ($path === '/admin/analytics'): ?>
    <link rel="stylesheet" href="<?= asset('/assets/css/analytics.css') ?>">
  <?php endif; ?>
  <script src="<?= asset('/assets/js/auth.js') ?>" defer></script>
  <script src="<?= asset('/assets/js/cart.js') ?>" defer></script>
</head>
<body>
<a href="#main" class="skip-link">Skip to content</a>

<header class="site-header">
  <div class="container masthead">
    <a href="/" class="wordmark" aria-label="KrafBorneo home"><span class="brand-tile" aria-hidden="true"></span>KrafBorneo</a>
    <nav class="primary-nav" aria-label="Main navigation" id="shop-nav">
      <a href="/"<?= $path === '/' ? ' aria-current="page"' : '' ?>>Home</a>
      <a href="/products"<?= str_starts_with($path, '/products') || str_starts_with($path, '/product') ? ' aria-current="page"' : '' ?>>Shop crafts</a>
      <a href="/#our-story">Our story</a>
      <?php if ($user): ?>
        <a href="/member/orders"<?= str_starts_with($path, '/member/orders') ? ' aria-current="page"' : '' ?>>My Orders</a>
      <?php endif; ?>
      <?php if ($user && $user['role'] === 'admin'): ?>
        <a href="/admin"<?= str_starts_with($path, '/admin') ? ' aria-current="page"' : '' ?>>Admin</a>
      <?php endif; ?>
    </nav>
    <div class="header-actions">
      <a href="/products" class="header-control search-link" aria-label="Search and filter crafts"><span class="icon-search" aria-hidden="true"></span></a>
      <?php if ($user): ?>
        <details class="account-menu">
          <summary class="header-control" aria-label="Account menu"><i class="icon-person" aria-hidden="true"></i><span class="control-label">Account</span></summary>
          <div class="account-drop">
            <a href="/dashboard">My dashboard</a>
            <a href="/member/orders">My orders</a>
            <a href="/profile">My profile</a>
            <?php if ($user['role'] === 'admin'): ?>
              <a href="/admin">Admin area</a>
              <a href="/admin/orders">Manage orders</a>
              <a href="/admin/audit-logs">Audit trail</a>
            <?php endif; ?>
            <form method="post" action="/logout">
              <?= Csrf::field() ?>
              <button type="submit">Sign out</button>
            </form>
          </div>
        </details>
      <?php else: ?>
        <button type="button" class="header-control link-reset" data-open="login-dialog" aria-label="Sign in"><i class="icon-person" aria-hidden="true"></i><span class="control-label">Sign in</span></button>
        <a href="/register" class="header-control"<?= $path === '/register' ? ' aria-current="page"' : '' ?>><span class="control-label">Register</span></a>
      <?php endif; ?>
      <a class="header-control bag-link" href="/cart" aria-label="Shopping bag"><i class="icon-bag" aria-hidden="true"></i><span class="bag-count"><?= e((int) ($_SESSION['cart_count'] ?? 0)) ?></span></a>
      <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="shop-nav" aria-label="Open navigation"><span></span></button>
    </div>
  </div>
</header>

<?php if (!empty($flash)): ?>
  <div class="container flashes" role="status">
    <?php foreach ($flash as $f): ?>
      <p class="flash <?= e($f['type']) ?>"><?= e($f['message']) ?></p>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<main id="main" tabindex="-1">
  <?= $content ?>
</main>

<div class="cart-toast" data-cart-toast role="status" hidden></div>

<footer class="site-footer">
  <div class="container footer-inner">
    <a href="/" class="wordmark" aria-label="KrafBorneo home"><span class="brand-tile" aria-hidden="true"></span>KrafBorneo</a>
    <span>Sarawak, Malaysia</span>
    <nav aria-label="Footer navigation">
      <a href="/products">Shop crafts</a>
      <a href="/cart">Shopping bag</a>
      <?php if ($user): ?>
        <a href="/member/orders">My orders</a>
        <a href="/profile">My account</a>
      <?php else: ?>
        <a href="/login">My account</a>
      <?php endif; ?>
    </nav>
  </div>
</footer>

<?php if (!$user): ?>
<dialog id="login-dialog" class="login-modal" aria-labelledby="login-dialog-title">
  <form method="post" action="/login" id="login-dialog-form" class="account-form" data-validate="login" data-ajax-login novalidate>
    <h2 id="login-dialog-title">Sign in</h2>
    <p class="muted">Access your KrafBorneo account and orders.</p>
    <?= Csrf::field() ?>
    <?= field('dlg', 'email', 'Email address', 'email', 'email', [], [], ['autocomplete' => 'email', 'maxlength' => '100']) ?>
    <?= field('dlg', 'password', 'Password', 'password', 'required', [], [], ['autocomplete' => 'current-password', 'maxlength' => '64']) ?>
    <p class="error form-error" data-form-error role="alert"></p>
    <div class="row-actions">
      <button type="submit" class="btn">Sign in</button>
      <button type="button" class="btn btn-secondary" data-close="login-dialog">Cancel</button>
    </div>
    <p class="account-foot">New to KrafBorneo? <a href="/register">Create an account</a></p>
  </form>
</dialog>
<?php endif; ?>
</body>
</html>