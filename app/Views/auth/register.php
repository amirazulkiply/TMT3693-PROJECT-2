<?php use App\Core\Csrf; use App\Services\UserValidator; ?>
<section class="card narrow">
  <h1>Create your account</h1>
  <p class="hint">All fields are required. We check them in your browser and again on the server.</p>
  <form method="post" action="/register" data-validate="register" novalidate>
    <?= Csrf::field() ?>
    <?= field('reg', 'full_name', 'Full name', 'text', 'name', $old, $errors, ['autocomplete' => 'name', 'maxlength' => '100']) ?>
    <?= field('reg', 'email', 'Email', 'email', 'email', $old, $errors, ['autocomplete' => 'email', 'maxlength' => '100']) ?>
    <?= field('reg', 'contact_no', 'Mobile number', 'tel', 'phone', $old, $errors, ['autocomplete' => 'tel', 'placeholder' => '0128765432', 'maxlength' => '15']) ?>
    <?= field('reg', 'address', 'Delivery address', 'text', 'address', $old, $errors, ['autocomplete' => 'street-address', 'maxlength' => '200']) ?>
    <div class="grid3">
      <?= field('reg', 'postcode', 'Postcode', 'text', 'postcode', $old, $errors, ['inputmode' => 'numeric', 'maxlength' => '5', 'autocomplete' => 'postal-code']) ?>
      <?= field('reg', 'city', 'City', 'text', 'city', $old, $errors, ['autocomplete' => 'address-level2', 'maxlength' => '60']) ?>
      <div class="field">
        <label for="reg-state">State</label>
        <select id="reg-state" name="state" data-rule="state" aria-describedby="reg-state-err">
          <option value="">Choose a state</option>
          <?php foreach (UserValidator::STATES as $s): ?>
            <option value="<?= e($s) ?>"<?= (($old['state'] ?? '') === $s) ? ' selected' : '' ?>><?= e($s) ?></option>
          <?php endforeach; ?>
        </select>
        <p class="error" id="reg-state-err" role="alert"><?= e($errors['state'] ?? '') ?></p>
      </div>
    </div>
    <?= field('reg', 'password', 'Password', 'password', 'password', $old, $errors, ['autocomplete' => 'new-password', 'maxlength' => '64']) ?>
    <div class="meter" data-meter data-level="0" aria-live="polite"><span></span><small>Password strength</small></div>
    <?= field('reg', 'password_confirm', 'Confirm password', 'password', 'confirm', $old, $errors, ['autocomplete' => 'new-password', 'maxlength' => '64']) ?>
    <p class="hint">10 to 64 characters with an upper case letter, a lower case letter, a number and a special character.</p>
    <button type="submit" class="btn">Register</button>
  </form>
  <p class="hint">Already registered? <a href="/login">Log in</a></p>
</section>
