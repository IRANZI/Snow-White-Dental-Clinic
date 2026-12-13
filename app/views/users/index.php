<div class="page-head-row">
  <h3>Users</h3>
  <div class="d-flex flex-wrap">
    <form method="get" action="<?= url('users') ?>" class="form-inline mr-2">
      <select name="role" class="form-control mr-2"><option value="">All roles</option>
        <?php foreach ($roles as $r): ?><option value="<?= $r['role_id'] ?>"<?= selected(input('role'), $r['role_id']) ?>><?= e($r['role_name']) ?></option><?php endforeach; ?></select>
      <select name="status" class="form-control mr-2"><option value="">Active &amp; inactive</option><option value="deleted"<?= selected(input('status'), 'deleted') ?>>Deleted</option></select>
      <input name="q" class="form-control mr-2" placeholder="Name, email, phone" value="<?= e(input('q')) ?>">
      <button class="btn btn-light">Filter</button>
    </form>
    <a href="<?= url('users/create') ?>" class="btn btn-primary"><i class="typcn typcn-plus"></i> New user</a>
  </div>
</div>
<div class="card"><div class="card-body">
  <div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Site</th><th>Registered</th><th>Last sign-in</th><th>Status</th><th></th></tr></thead>
    <tbody><?php foreach ($rows as $u): ?>
      <tr><td><?= avatar($u['user_photo'], $u['user_names'], 28) ?> <?= e($u['user_names']) ?></td><td><?= e($u['user_email']) ?></td>
        <td><?= e($u['role_name']) ?></td><td><?= e($u['site_name']) ?></td><td><?= fmt_date($u['regdate']) ?></td><td><?= fmt_datetime($u['last_login']) ?: '-' ?></td>
        <td><span class="badge badge-<?= ['active' => 'success', 'inactive' => 'warning', 'deleted' => 'secondary'][$u['status']] ?>"><?= e($u['status']) ?></span></td>
        <td class="text-nowrap"><a href="<?= url('users/edit/' . $u['user_id']) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
          <form method="post" action="<?= url('users/reset/' . $u['user_id']) ?>" class="d-inline" data-confirm="Send a password reset link to <?= e($u['user_email']) ?>?"><?= csrf_field() ?><button class="btn btn-sm btn-light">Reset password</button></form></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
</div></div>
