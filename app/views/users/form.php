<?php $v = fn($k, $d = '') => old($k, $u[$k] ?? $d); ?>
<div class="page-head-row"><h3><?= e($title) ?></h3><a href="<?= url('users') ?>" class="btn btn-light">Back</a></div>
<div class="row"><div class="col-lg-8"><div class="card"><div class="card-body">
  <form method="post" action="<?= url($u ? 'users/edit/' . $u['user_id'] : 'users/create') ?>">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group col-md-6"><label>Full name *</label><input name="user_names" class="form-control" required value="<?= e($v('user_names')) ?>"></div>
      <div class="form-group col-md-6"><label>Email *</label><input type="email" name="user_email" class="form-control" required value="<?= e($v('user_email')) ?>"></div>
      <div class="form-group col-md-6"><label>Phone</label><input name="user_phone" class="form-control" value="<?= e($v('user_phone')) ?>"></div>
      <div class="form-group col-md-6"><label>Role *</label><select name="role_id" class="form-control" required>
        <?php foreach ($roles as $r): ?><option value="<?= $r['role_id'] ?>"<?= selected($v('role_id'), $r['role_id']) ?>><?= e($r['role_name']) ?></option><?php endforeach; ?></select></div>
      <div class="form-group col-md-6"><label>Site *</label><select name="site_id" class="form-control" required>
        <?php foreach ($sites as $s): ?><option value="<?= $s['site_id'] ?>"<?= selected($v('site_id'), $s['site_id']) ?>><?= e($s['site_name']) ?></option><?php endforeach; ?></select></div>
      <div class="form-group col-md-6"><label>Status *</label><select name="status" class="form-control">
        <?php foreach (['active' => 'Active', 'inactive' => 'Inactive (cannot sign in)', 'deleted' => 'Deleted (hidden, history kept)'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($v('status', 'active'), $k) ?>><?= $l ?></option><?php endforeach; ?></select></div>
      <?php if (!$u): ?><div class="form-group col-md-6"><label>Starting password *</label><input type="password" name="password" class="form-control" minlength="8" required autocomplete="new-password"></div><?php endif; ?>
    </div>
    <p class="small text-muted">What a user can open is decided by the menus of their role (Roles &amp; Menus).</p>
    <button class="btn btn-primary">Save user</button>
  </form>
</div></div></div></div>
