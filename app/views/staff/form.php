<?php $v = fn($k, $d = '') => old($k, $s[$k] ?? $d); $isDentist = (bool) $v('is_dentist', 0); ?>
<div class="page-head-row"><h3><?= e($title) ?></h3><a href="<?= url('staff') ?>" class="btn btn-light">Back</a></div>
<form method="post" action="<?= url($s ? 'staff/edit/' . $s['staff_id'] : 'staff/create') ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="row">
    <div class="col-lg-6 grid-margin"><div class="card h-100"><div class="card-body">
      <h4 class="card-title">Account</h4>
      <div class="form-group"><label>Full name *</label><input name="user_names" class="form-control" required value="<?= e($v('user_names')) ?>"></div>
      <div class="form-row">
        <div class="form-group col-md-6"><label>Email (sign-in) *</label><input type="email" name="user_email" class="form-control" required value="<?= e($v('user_email')) ?>"></div>
        <div class="form-group col-md-6"><label>Phone</label><input name="user_phone" class="form-control" value="<?= e($v('user_phone')) ?>"></div>
        <div class="form-group col-md-6"><label>Role *</label><select name="role_id" class="form-control" required>
          <?php foreach ($roles as $r): ?><option value="<?= $r['role_id'] ?>"<?= selected($v('role_id', Auth::DENTIST), $r['role_id']) ?>><?= e($r['role_name']) ?></option><?php endforeach; ?></select></div>
        <?php if (!$s): ?>
          <div class="form-group col-md-6"><label>Starting password *</label><input type="password" name="password" class="form-control" minlength="8" required autocomplete="new-password"></div>
          <div class="form-group col-md-6"><label>Site</label><select name="site_id" class="form-control"><?php foreach ($sites as $si): ?><option value="<?= $si['site_id'] ?>"><?= e($si['site_name']) ?></option><?php endforeach; ?></select></div>
        <?php endif; ?>
      </div>
      <div class="form-row">
        <div class="form-group col-md-4"><label>Employee no.</label><input name="employee_no" class="form-control" value="<?= e($v('employee_no')) ?>"></div>
        <div class="form-group col-md-4"><label>Job title</label><input name="job_title" class="form-control" value="<?= e($v('job_title')) ?>"></div>
        <div class="form-group col-md-4"><label>Hire date</label><input type="date" name="hire_date" class="form-control" value="<?= e($v('hire_date')) ?>"></div>
        <div class="form-group col-md-6"><label>Staff status</label><select name="staff_status" class="form-control">
          <?php foreach (['active' => 'Active', 'on_leave' => 'On leave (not allocated)', 'inactive' => 'Inactive'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($v('staff_status', 'active'), $k) ?>><?= $l ?></option><?php endforeach; ?></select></div>
        <div class="form-group col-md-6"><label>Photo (JPG, PNG, WebP)</label><input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" class="form-control-file">
          <?php if (!empty($s['user_photo'])): ?><div class="mt-1"><?= avatar($s['user_photo'], $s['user_names'], 48) ?></div><?php endif; ?></div>
      </div>
    </div></div></div>

    <div class="col-lg-6 grid-margin"><div class="card h-100"><div class="card-body">
      <h4 class="card-title">Dentist profile</h4>
      <div class="d-flex align-items-center mb-3">
        <input type="checkbox" id="is_dentist" name="is_dentist" value="1" style="width:18px;height:18px" <?= checked($isDentist) ?> onchange="document.getElementById('dentist-fields').style.display = this.checked ? '' : 'none'">
        <label for="is_dentist" class="mb-0 ml-2">This person is a dentist (can be allocated to patients)</label>
      </div>
      <div id="dentist-fields" style="<?= $isDentist ? '' : 'display:none' ?>">
        <div class="form-row">
          <div class="form-group col-md-7"><label>Specialisation</label><input name="specialisation" class="form-control" value="<?= e($v('specialisation')) ?>"></div>
          <div class="form-group col-md-5"><label>Licence number</label><input name="licence_no" class="form-control" value="<?= e($v('licence_no')) ?>"></div>
        </div>
        <div class="form-group"><label>Short bio (public)</label><textarea name="bio" rows="3" class="form-control"><?= e($v('bio')) ?></textarea></div>
        <div class="d-flex align-items-center mb-3">
          <input type="checkbox" id="show_public" name="show_public" value="1" style="width:18px;height:18px" <?= checked($v('show_public', 1)) ?>>
          <label for="show_public" class="mb-0 ml-2">Show on the public "Our Dentists" page</label>
        </div>
        <label class="font-weight-bold">Services this dentist can treat</label>
        <p class="small text-muted mb-2">Only linked dentists are offered when allocating a request for that service.</p>
        <?php foreach ($services as $svc): ?>
          <div class="d-flex align-items-center mb-1">
            <input type="checkbox" id="svc<?= $svc['service_id'] ?>" name="services[]" value="<?= $svc['service_id'] ?>" style="width:16px;height:16px" <?= checked(in_array((int) $svc['service_id'], $linked, true)) ?>>
            <label for="svc<?= $svc['service_id'] ?>" class="mb-0 ml-2"><?= (int) $svc['display_order'] ?>. <?= e($svc['service_name']) ?><?= $svc['is_active'] ? '' : ' <small class="text-muted">(inactive)</small>' ?></label>
          </div>
        <?php endforeach; ?>
      </div>
    </div></div></div>
  </div>
  <button class="btn btn-primary btn-lg mb-4">Save</button>
</form>
