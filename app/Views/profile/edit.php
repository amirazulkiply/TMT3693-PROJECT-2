<?php use App\Services\UserValidator; ?>
<h1>My profile</h1>

<div class="flash info" role="status">
  Work in Progress (Member 1 - Part 2): Profile update POST handler and Password Change form are next in queue.
</div>

<section class="card">
  <h2>Current account summary</h2>
  <dl class="details">
    <dt>Full name</dt><dd><?= e($user['full_name']) ?></dd>
    <dt>Email</dt><dd><?= e($user['email']) ?></dd>
    <dt>Mobile</dt><dd><?= e($user['contact_no']) ?></dd>
    <dt>Delivery address</dt><dd><?= e($user['address']) ?>, <?= e($user['postcode']) ?> <?= e($user['city']) ?>, <?= e($user['state']) ?></dd>
  </dl>
</section>

<section class="card">
  <h2>Contact and delivery details (Draft Preview)</h2>
  <p class="hint">Signed in as <strong><?= e($user['email']) ?></strong> (email cannot be changed).</p>
  <form method="post" action="/profile" novalidate>
    <?= field('prof', 'full_name', 'Full name', 'text', 'name', $old, $errors, ['maxlength' => '100', 'disabled' => 'disabled']) ?>
    <?= field('prof', 'contact_no', 'Mobile number', 'tel', 'phone', $old, $errors, ['maxlength' => '15', 'disabled' => 'disabled']) ?>
    <?= field('prof', 'address', 'Delivery address', 'text', 'address', $old, $errors, ['maxlength' => '200', 'disabled' => 'disabled']) ?>
    <div class="grid3">
      <?= field('prof', 'postcode', 'Postcode', 'text', 'postcode', $old, $errors, ['inputmode' => 'numeric', 'maxlength' => '5', 'disabled' => 'disabled']) ?>
      <?= field('prof', 'city', 'City', 'text', 'city', $old, $errors, ['maxlength' => '60', 'disabled' => 'disabled']) ?>
      <div class="field">
        <label for="prof-state">State</label>
        <select id="prof-state" name="state" disabled>
          <option value="">Choose a state</option>
          <?php foreach (UserValidator::STATES as $s): ?>
            <option value="<?= e($s) ?>"<?= (($old['state'] ?? '') === $s) ? ' selected' : '' ?>><?= e($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <button type="submit" class="btn ghost" disabled>Save changes (Coming in Part 2)</button>
  </form>
</section>

<?php /* TODO (Member 1 - Part 2): Add Change Password form posting to /profile/password with CSRF + password strength meter */ ?>
