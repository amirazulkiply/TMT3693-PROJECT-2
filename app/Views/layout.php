<?php
use App\Core\Csrf;
use App\Services\Auth;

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
        <?php /* TODO (Member 1 - Part 2): Show /admin link when PlaceholderController / admin routes are added */ ?>
        <form method="post" action="/logout" class="inline">
          <?= Csrf::field() ?>
          <button type="submit" class="link">Log out</button>
        </form>
      <?php else: ?>
        <a href="/login">Log in</a>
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

<?php /* TODO (Member 1 - Part 2): Add <dialog id="login-dialog"> for fetch() AJAX login */ ?>
</body>
</html>
