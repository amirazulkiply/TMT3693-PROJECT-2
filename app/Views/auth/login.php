<?php use App\Core\Csrf; ?>
<section class="card narrow">
  <h1>Log in</h1>
  <form method="post" action="/login" data-validate="login" novalidate>
    <?= Csrf::field() ?>
    <?php if (!empty($errors['form'])): ?><p class="error form-error" role="alert"><?= e($errors['form']) ?></p><?php endif; ?>
    <?= field('login', 'email', 'Email', 'email', 'email', $old, [], ['autocomplete' => 'email', 'maxlength' => '100']) ?>
    <?= field('login', 'password', 'Password', 'password', 'required', $old, [], ['autocomplete' => 'current-password']) ?>
    <button type="submit" class="btn">Log in</button>
  </form>
  <p class="hint">No account yet? <a href="/register">Register</a></p>
</section>
