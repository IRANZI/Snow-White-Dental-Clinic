<?php $v = fn($k, $d = '') => old($k, $edit[$k] ?? $d); ?>
<div class="page-head-row"><h3>Suppliers</h3><a href="<?= url('stock/receive') ?>" class="btn btn-success">Stock In</a></div>
<div class="row">
  <div class="col-lg-4 grid-margin"><div class="card"><div class="card-body">
    <h4 class="card-title"><?= $edit ? 'Edit supplier' : 'Add a supplier' ?></h4>
    <form method="post" action="<?= url('stock/suppliers') ?>">
      <?= csrf_field() ?><input type="hidden" name="supplier_id" value="<?= (int) ($edit['supplier_id'] ?? 0) ?>">
      <div class="form-group"><label>Supplier name *</label><input name="supplier_name" class="form-control" required value="<?= e($v('supplier_name')) ?>"></div>
      <div class="form-group"><label>Contact person</label><input name="contact_person" class="form-control" value="<?= e($v('contact_person')) ?>"></div>
      <div class="form-group"><label>Phone</label><input name="phone" class="form-control" value="<?= e($v('phone')) ?>"></div>
      <div class="form-group"><label>Email</label><input type="email" name="email" class="form-control" value="<?= e($v('email')) ?>"></div>
      <div class="form-group"><label>Address</label><input name="address" class="form-control" value="<?= e($v('address')) ?>"></div>
      <div class="form-group"><label>Status</label><select name="is_active" class="form-control">
        <option value="1"<?= selected($v('is_active', 1), 1) ?>>Active</option><option value="0"<?= selected($v('is_active', 1), 0) ?>>Inactive</option></select></div>
      <button class="btn btn-primary">Save</button>
      <?php if ($edit): ?><a href="<?= url('stock/suppliers') ?>" class="btn btn-light">Cancel</a><?php endif; ?>
    </form>
  </div></div></div>
  <div class="col-lg-8 grid-margin"><div class="card"><div class="card-body">
    <div class="table-responsive"><table class="table table-hover">
      <thead><tr><th>Supplier</th><th>Contact</th><th class="text-right">Deliveries</th><th>Last delivery</th><th>Status</th><th></th></tr></thead>
      <tbody><?php if (!$rows): ?><tr><td colspan="6" class="text-muted">No supplier yet.</td></tr><?php endif; ?>
      <?php foreach ($rows as $s): ?>
        <tr><td><strong><?= e($s['supplier_name']) ?></strong><br><small class="text-muted"><?= e($s['address']) ?></small></td>
          <td><small><?= e($s['contact_person']) ?><br><?= e($s['phone']) ?> <?= e($s['email']) ?></small></td>
          <td class="text-right"><?= (int) $s['deliveries'] ?></td><td><?= fmt_date($s['last_delivery']) ?: '-' ?></td>
          <td><?= $s['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-secondary">Inactive</span>' ?></td>
          <td><a href="<?= url('stock/suppliers?edit=' . $s['supplier_id']) ?>" class="btn btn-sm btn-outline-primary">Edit</a></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
  </div></div></div>
</div>
