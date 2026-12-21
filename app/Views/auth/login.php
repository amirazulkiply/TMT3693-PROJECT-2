<?php use App\Core\Csrf; ?>
<section class="container account-page">
  <div class="account-card compact">
    <h1>Sign in</h1>
    <p class="muted">Access your account and follow your Sarawak craft orders.</p>
    <?php if (!empty($errors['form'])): ?>
      <p class="account-error" role="alert"><?= e($errors['form']) ?></p>
    <?php endif; ?>
    <form method="post" action="/login" class="account-form" data-validate="login" novalidate>
      <?= Csrf::field() ?>
      <?= field('login', 'email', 'Email address', 'email', 'email', $old, [], ['autocomplete' => 'email', 'maxlength' => '100']) ?>
      <?= field('login', 'password', 'Password', 'password', 'required', $old, [], ['autocomplete' => 'current-password', 'maxlength' => '64']) ?>
      <button type="submit" class="btn">Sign in</button>
    </form>
    <p class="account-foot">New to KrafBorneo? <a href="/register">Create an account</a></p>
  </div>
</section>
