<div class="page-head-row">
  <h3>Roles &amp; Menus</h3>
  <form method="post" action="<?= url('roles/create') ?>" class="form-inline"><?= csrf_field() ?>
    <input name="role_name" class="form-control mr-2" placeholder="New role name" required><button class="btn btn-primary">Add role</button></form>
</div>
<div class="card"><div class="card-body">
  <p class="text-muted small">A user can open a page only if their role holds its menu. The Administrator holds every staff menu by default.</p>
  <div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>#</th><th>Role</th><th>Menus</th><th>Users</th><th></th></tr></thead>
    <tbody><?php foreach ($roles as $r): ?>
      <tr><td><?= (int) $r['role_id'] ?></td><td><strong><?= e($r['role_name']) ?></strong></td><td><?= (int) $r['menus'] ?></td><td><?= (int) $r['users'] ?></td>
        <td><a href="<?= url('roles/edit/' . $r['role_id']) ?>" class="btn btn-sm btn-outline-primary">Menus</a></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
</div></div>
