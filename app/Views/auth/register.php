<?php use App\Core\Csrf; use App\Services\UserValidator; ?>
<section class="container account-page">
  <div class="account-card">
    <h1>Create an account</h1>
    <p class="muted">Save your delivery details and follow your Sarawak craft orders. All fields are checked in your browser and enforced again on the server.</p>
    <form method="post" action="/register" class="account-form" data-validate="register" novalidate>
      <?= Csrf::field() ?>
      <?= field('reg', 'full_name', 'Full name', 'text', 'name', $old, $errors, ['autocomplete' => 'name', 'maxlength' => '100']) ?>
      <div class="account-row">
        <?= field('reg', 'email', 'Email address', 'email', 'email', $old, $errors, ['autocomplete' => 'email', 'maxlength' => '100']) ?>
        <?= field('reg', 'contact_no', 'Mobile number', 'tel', 'phone', $old, $errors, ['autocomplete' => 'tel', 'placeholder' => '012-876 5432', 'maxlength' => '20']) ?>
      </div>
      <?= field('reg', 'address', 'Delivery address', 'text', 'address', $old, $errors, ['autocomplete' => 'street-address', 'maxlength' => '200']) ?>
      <div class="grid3">
        <?= field('reg', 'postcode', 'Postcode', 'text', 'postcode', $old, $errors, ['inputmode' => 'numeric', 'maxlength' => '5', 'autocomplete' => 'postal-code']) ?>
        <?= field('reg', 'city', 'City', 'text', 'city', $old, $errors, ['autocomplete' => 'address-level2', 'maxlength' => '60']) ?>
        <div class="field">
          <label for="reg-state">State</label>
          <select id="reg-state" name="state" data-rule="state" aria-describedby="reg-state-err">
            <option value="">Select your state</option>
            <?php foreach (UserValidator::STATES as $s): ?>
              <option value="<?= e($s) ?>"<?= (($old['state'] ?? '') === $s) ? ' selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
          </select>
          <p class="error" id="reg-state-err" role="alert"><?= e($errors['state'] ?? '') ?></p>
        </div>
      </div>
      <?= field('reg', 'password', 'Password', 'password', 'password', $old, $errors, ['autocomplete' => 'new-password', 'maxlength' => '64']) ?>
      <div class="meter" data-meter data-level="0" aria-live="polite"><span></span><small>10–64 characters with uppercase, lowercase, a number and a special character.</small></div>
      <?= field('reg', 'password_confirm', 'Confirm password', 'password', 'confirm', $old, $errors, ['autocomplete' => 'new-password', 'maxlength' => '64']) ?>
      <button type="submit" class="btn">Create account</button>
    </form>
    <p class="account-foot">Already a member? <a href="/login">Sign in</a></p>
  </div>
</section>
