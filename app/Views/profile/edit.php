<?php use App\Core\Csrf; use App\Services\UserValidator; ?>
<section class="container account-page">
  <div class="account-card">
    <h1>My profile</h1>
    <p class="muted">Signed in as <strong><?= e($user['email']) ?></strong> (email cannot be changed).</p>

    <form method="post" action="/profile" class="account-form" data-validate="profile" novalidate>
      <?= Csrf::field() ?>
      <?= field('prof', 'full_name', 'Full name', 'text', 'name', $old, $errors, ['maxlength' => '100']) ?>
      <?= field('prof', 'contact_no', 'Mobile number', 'tel', 'phone', $old, $errors, ['autocomplete' => 'tel', 'placeholder' => '012-876 5432', 'maxlength' => '20']) ?>
      <?= field('prof', 'address', 'Delivery address', 'text', 'address', $old, $errors, ['maxlength' => '200']) ?>
      <div class="grid3">
        <?= field('prof', 'postcode', 'Postcode', 'text', 'postcode', $old, $errors, ['inputmode' => 'numeric', 'maxlength' => '5']) ?>
        <?= field('prof', 'city', 'City', 'text', 'city', $old, $errors, ['maxlength' => '60']) ?>
        <div class="field">
          <label for="prof-state">State</label>
          <select id="prof-state" name="state" data-rule="state" aria-describedby="prof-state-err">
            <option value="">Select your state</option>
            <?php foreach (UserValidator::STATES as $s): ?>
              <option value="<?= e($s) ?>"<?= (($old['state'] ?? '') === $s) ? ' selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
          </select>
          <p class="error" id="prof-state-err" role="alert"><?= e($errors['state'] ?? '') ?></p>
        </div>
      </div>
      <button type="submit" class="btn">Save changes</button>
    </form>

    <div class="section-divider">
      <h2>Change password</h2>
      <p class="muted">Updating your password immediately rotates your session ID.</p>
      <form method="post" action="/profile/password" class="account-form" data-validate="password" novalidate>
        <?= Csrf::field() ?>
        <?= field('pw', 'current_password', 'Current password', 'password', 'required', [], $pwErrors, ['autocomplete' => 'current-password']) ?>
        <?= field('pw', 'new_password', 'New password', 'password', 'password', [], $pwErrors, ['autocomplete' => 'new-password', 'maxlength' => '64']) ?>
        <div class="meter" data-meter data-level="0" aria-live="polite"><span></span><small>Password strength</small></div>
        <?= field('pw', 'new_password_confirm', 'Confirm new password', 'password', 'confirm', [], $pwErrors, ['autocomplete' => 'new-password', 'maxlength' => '64']) ?>
        <button type="submit" class="btn">Change password</button>
      </form>
    </div>

    <div class="account-foot">
      <a href="/dashboard">Back to dashboard</a>
      <form method="post" action="/logout">
        <?= Csrf::field() ?>
        <button type="submit" class="account-link">Sign out</button>
      </form>
    </div>
  </div>
</section>
