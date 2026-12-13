<?php $v = fn($k, $d = '') => old($k, $p[$k] ?? $d); ?>
<div class="page-head-row"><h3><?= e($title) ?></h3><a href="<?= url($p ? 'patients/show/' . $p['patient_id'] : 'patients') ?>" class="btn btn-light">Back</a></div>
<div class="card"><div class="card-body">
  <form method="post" action="<?= url($p ? 'patients/edit/' . $p['patient_id'] : 'patients/create') ?>">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group col-md-4"><label>Full name *</label><input name="user_names" class="form-control" required value="<?= e($v('user_names')) ?>"></div>
      <div class="form-group col-md-4"><label>Phone *</label><input name="user_phone" class="form-control" required value="<?= e($v('user_phone')) ?>"></div>
      <div class="form-group col-md-4"><label>Email <small class="text-muted">(optional for walk-ins)</small></label><input type="email" name="user_email" class="form-control" value="<?= e(strpos((string) $v('user_email'), '@patients.local') ? '' : $v('user_email')) ?>"></div>
      <div class="form-group col-md-3"><label>Date of birth</label><input type="date" name="date_of_birth" class="form-control" max="<?= date('Y-m-d') ?>" value="<?= e($v('date_of_birth')) ?>"></div>
      <div class="form-group col-md-3"><label>Gender</label><select name="gender" class="form-control"><option value="">-</option>
        <?php foreach (['female' => 'Female', 'male' => 'Male', 'other' => 'Other'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($v('gender'), $k) ?>><?= $l ?></option><?php endforeach; ?></select></div>
      <div class="form-group col-md-4"><label>Address</label><input name="address" class="form-control" value="<?= e($v('address')) ?>"></div>
      <div class="form-group col-md-2"><label>City</label><input name="city" class="form-control" value="<?= e($v('city', 'Kigali')) ?>"></div>
      <div class="form-group col-md-6"><label>Emergency contact name</label><input name="emergency_name" class="form-control" value="<?= e($v('emergency_name')) ?>"></div>
      <div class="form-group col-md-6"><label>Emergency contact phone</label><input name="emergency_phone" class="form-control" value="<?= e($v('emergency_phone')) ?>"></div>
      <div class="form-group col-md-6"><label>Medical conditions</label><textarea name="medical_conditions" rows="2" class="form-control"><?= e($v('medical_conditions')) ?></textarea></div>
      <div class="form-group col-md-6"><label>Allergies</label><textarea name="allergies" rows="2" class="form-control"><?= e($v('allergies')) ?></textarea></div>
    </div>
    <?php if (!$p): ?><p class="small text-muted">The patient can later sign in with "Forgot password" using this email to set their own password.</p><?php endif; ?>
    <button class="btn btn-primary">Save patient</button>
  </form>
</div></div>
