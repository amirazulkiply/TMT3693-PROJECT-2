<?php
use App\Core\Csrf;
use App\Services\Auth;
use App\Services\UserValidator;

$user = Auth::user();
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
  <title><?= e($title) ?></title>
  <link rel="stylesheet" href="/assets/css/style.css">
  <script src="/assets/js/auth.js" defer></script>
</head>
<body>
<a class="skip" href="#main">Skip to main content</a>
<header class="site-header">
  <div class="wrap bar">
    <a class="brand" href="/">Kraf<span>Borneo</span></a>
    <nav aria-label="Main">
      <a href="/">Home</a>
      <?php if ($user): ?>
        <a href="/dashboard">Dashboard</a>
        <a href="/profile">Profile</a>
        <?php if ($user['role'] === 'admin'): ?><a href="/admin">Admin</a><?php endif; ?>
        <form method="post" action="/logout" class="inline">
          <?= Csrf::field() ?>
          <button type="submit" class="link">Log out</button>
        </form>
      <?php else: ?>
        <button type="button" class="link" data-open="login-dialog">Log in</button>
        <a class="btn small" href="/register">Register</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<main id="main" class="wrap">
  <?php foreach ($flash as $f): ?>
    <div class="flash <?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
  <?php endforeach; ?>
  <?= $content ?>
</main>

<footer class="site-footer"><div class="wrap">KrafBorneo | TMT3693 / TMN3223 Web Application Development | Mock store for coursework</div></footer>

<?php if (!$user): ?>
<dialog id="login-dialog" aria-labelledby="login-dialog-title">
  <form method="post" action="/login" id="login-dialog-form" data-validate="login" data-ajax-login novalidate>
    <h2 id="login-dialog-title">Log in</h2>
    <?= Csrf::field() ?>
    <?= field('dlg', 'email', 'Email', 'email', 'email', [], [], ['autocomplete' => 'email', 'maxlength' => '100']) ?>
    <?= field('dlg', 'password', 'Password', 'password', 'required', [], [], ['autocomplete' => 'current-password']) ?>
    <p class="error form-error" data-form-error role="alert"></p>
    <div class="row">
      <button type="submit" class="btn">Log in</button>
      <button type="button" class="btn ghost" data-close="login-dialog">Cancel</button>
    </div>
    <p class="hint">New here? <a href="/register">Create an account</a></p>
  </form>
</dialog>
<?php endif; ?>
</body>
</html>
