<?php $v = fn($k, $src) => old($k, $src[$k] ?? ''); ?>
<div class="page-head-row"><h3>My profile</h3></div>
<div class="row">
  <div class="col-lg-8 grid-margin"><div class="card"><div class="card-body">
    <form method="post" action="<?= url('profile') ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="d-flex align-items-center mb-4"><?= avatar($user['user_photo'], $user['user_names'], 72, 'avatar-lg') ?>
        <div class="ml-3"><label class="mb-1">Photo</label><input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" class="form-control-file"></div></div>
      <div class="form-row">
        <div class="form-group col-md-6"><label>Full name</label><input name="user_names" class="form-control" required value="<?= e($v('user_names', $user)) ?>"></div>
        <div class="form-group col-md-6"><label>Email <?= $user['email_verified'] ? '<span class="badge badge-success">confirmed</span>' : '<span class="badge badge-warning">not confirmed</span>' ?></label>
          <input type="email" name="user_email" class="form-control" required value="<?= e($v('user_email', $user)) ?>"></div>
        <div class="form-group col-md-6"><label>Phone</label><input name="user_phone" class="form-control" value="<?= e($v('user_phone', $user)) ?>"></div>
        <div class="form-group col-md-6"><label>Language</label><select name="language" class="form-control">
          <?php foreach (['en' => 'English', 'rw' => 'Kinyarwanda', 'fr' => 'Français'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($v('language', $user), $k) ?>><?= $l ?></option><?php endforeach; ?></select></div>
      </div>
      <?php if ($patient): ?>
        <h4 class="card-title mt-2">Personal and health information</h4>
        <div class="form-row">
          <div class="form-group col-md-4"><label>Date of birth</label><input type="date" name="date_of_birth" class="form-control" max="<?= date('Y-m-d') ?>" value="<?= e($v('date_of_birth', $patient)) ?>"></div>
          <div class="form-group col-md-4"><label>Gender</label><select name="gender" class="form-control"><option value="">-</option>
            <?php foreach (['female' => 'Female', 'male' => 'Male', 'other' => 'Other'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($v('gender', $patient), $k) ?>><?= $l ?></option><?php endforeach; ?></select></div>
          <div class="form-group col-md-4"><label>City</label><input name="city" class="form-control" value="<?= e($v('city', $patient)) ?>"></div>
          <div class="form-group col-md-12"><label>Address</label><input name="address" class="form-control" value="<?= e($v('address', $patient)) ?>"></div>
          <div class="form-group col-md-6"><label>Emergency contact name</label><input name="emergency_name" class="form-control" value="<?= e($v('emergency_name', $patient)) ?>"></div>
          <div class="form-group col-md-6"><label>Emergency contact phone</label><input name="emergency_phone" class="form-control" value="<?= e($v('emergency_phone', $patient)) ?>"></div>
          <div class="form-group col-md-6"><label>Medical conditions</label><textarea name="medical_conditions" rows="3" class="form-control"><?= e($v('medical_conditions', $patient)) ?></textarea></div>
          <div class="form-group col-md-6"><label>Allergies</label><textarea name="allergies" rows="3" class="form-control"><?= e($v('allergies', $patient)) ?></textarea></div>
        </div>
      <?php endif; ?>
      <button class="btn btn-primary">Save my profile</button>
    </form>
  </div></div></div>
  <div class="col-lg-4 grid-margin"><div class="card"><div class="card-body">
    <h4 class="card-title">Change password</h4>
    <form method="post" action="<?= url('profile/password') ?>">
      <?= csrf_field() ?>
      <div class="form-group"><label>Current password</label><input type="password" name="current" class="form-control" required autocomplete="current-password"></div>
      <div class="form-group"><label>New password (8+ characters)</label><input type="password" name="password" class="form-control" required minlength="8" autocomplete="new-password"></div>
      <div class="form-group"><label>Confirm new password</label><input type="password" name="password_confirm" class="form-control" required autocomplete="new-password"></div>
      <button class="btn btn-primary">Change password</button>
    </form>
    <?php if ($patient): ?><p class="small text-muted mt-3 mb-0">Patient number: <?= e($patient['patient_no']) ?>. You may ask the clinic at any time to see or correct the data we hold about you.</p><?php endif; ?>
  </div></div></div>
</div>
