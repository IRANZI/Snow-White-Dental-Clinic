<?php $v = fn($k, $d = '') => old($k, $m[$k] ?? $d); ?>
<div class="page-head-row"><h3><?= e($title) ?></h3><a href="<?= url('medicines') ?>" class="btn btn-light">Back</a></div>
<div class="row">
  <div class="col-lg-7 grid-margin"><div class="card"><div class="card-body">
    <form method="post" action="<?= url($m ? 'medicines/edit/' . $m['medicine_id'] : 'medicines/create') ?>">
      <?= csrf_field() ?>
      <div class="form-row">
        <div class="form-group col-md-8"><label>Medicine name *</label><input name="medicine_name" class="form-control" required value="<?= e($v('medicine_name')) ?>" placeholder="e.g. Amoxicillin"></div>
        <div class="form-group col-md-4"><label>Strength</label><input name="strength" class="form-control" value="<?= e($v('strength')) ?>" placeholder="e.g. 500 mg"></div>
        <div class="form-group col-md-6"><label>Category *</label><select name="category_id" class="form-control" required><option value="">Choose</option>
          <?php foreach ($categories as $c): ?><option value="<?= $c['category_id'] ?>"<?= selected($v('category_id'), $c['category_id']) ?>><?= e($c['category_name']) ?></option><?php endforeach; ?></select>
          <small><a href="<?= url('categories') ?>">Manage categories</a></small></div>
        <div class="form-group col-md-6"><label>Unit *</label><select name="unit_id" class="form-control" required><option value="">Choose</option>
          <?php foreach ($units as $u): ?><option value="<?= $u['unit_id'] ?>"<?= selected($v('unit_id'), $u['unit_id']) ?>><?= e($u['unit_name']) ?><?= $u['unit_abbr'] ? ' (' . e($u['unit_abbr']) . ')' : '' ?></option><?php endforeach; ?></select>
          <small><a href="<?= url('units') ?>">Manage units</a></small></div>
        <div class="form-group col-md-12"><label>Description</label><input name="description" class="form-control" value="<?= e($v('description')) ?>"></div>
        <div class="form-group col-md-4"><label>Reorder level</label><input type="number" step="0.01" min="0" name="reorder_level" class="form-control" value="<?= e($v('reorder_level', '0')) ?>"></div>
        <?php if (!$m): ?>
          <div class="form-group col-md-4"><label>Opening stock (already on the shelf)</label><input type="number" step="0.01" min="0" name="opening_stock" class="form-control" value="0"></div>
          <div class="form-group col-md-4"><label>Batch (opening stock)</label><input name="batch_no" class="form-control"></div>
          <div class="form-group col-md-4"><label>Expiry (opening stock)</label><input type="date" name="expiry_date" class="form-control"></div>
        <?php endif; ?>
        <div class="form-group col-md-4"><label>Status</label><select name="is_active" class="form-control">
          <option value="1"<?= selected($v('is_active', 1), 1) ?>>Active</option><option value="0"<?= selected($v('is_active', 1), 0) ?>>Inactive</option></select></div>
      </div>
      <button class="btn btn-primary">Save</button>
    </form>
  </div></div></div>
  <?php if ($m): ?>
  <div class="col-lg-5 grid-margin"><div class="card"><div class="card-body">
    <h4 class="card-title">In stock: <?= e(Stock::qty($m['stock_qty'])) ?></h4>
    <div class="mb-3">
      <?php if (Auth::can('stock/receive')): ?><a href="<?= url('stock/receive?medicine=' . $m['medicine_id']) ?>" class="btn btn-success btn-sm">Stock in</a><?php endif; ?>
      <?php if (Auth::can('stock/issue')): ?><a href="<?= url('stock/issue?medicine=' . $m['medicine_id']) ?>" class="btn btn-outline-danger btn-sm">Stock out</a><?php endif; ?>
      <?php if (Auth::can('stock/card')): ?><a href="<?= url('stock/card/' . $m['medicine_id']) ?>" class="btn btn-light btn-sm">Stock card</a><?php endif; ?>
    </div>
    <h6 class="text-muted">Last movements</h6>
    <table class="table table-sm"><thead><tr><th>Date</th><th>Movement</th><th class="text-right">Qty</th><th class="text-right">Balance</th></tr></thead>
      <tbody><?php if (!$moves): ?><tr><td colspan="4" class="text-muted">No movement yet.</td></tr><?php endif; ?>
      <?php foreach ($moves as $mv): ?>
        <tr><td><?= fmt_date($mv['at']) ?></td><td><?= e($mv['label']) ?></td>
          <td class="text-right <?= $mv['dir'] === 'in' ? 'text-success' : 'text-danger' ?>"><?= $mv['dir'] === 'in' ? '+' : '-' ?><?= e(Stock::qty($mv['quantity'])) ?></td>
          <td class="text-right"><?= e(Stock::qty($mv['balance'])) ?></td></tr>
      <?php endforeach; ?></tbody></table>
  </div></div></div>
  <?php endif; ?>
</div>
