<div class="page-head-row">
  <h3>Stock In <small class="text-muted">· purchase / delivery received</small></h3>
  <div><a href="<?= url('stock/suppliers') ?>" class="btn btn-light">Suppliers</a> <a href="<?= url('stock') ?>" class="btn btn-light">Stock</a></div>
</div>
<div class="card mb-4"><div class="card-body">
  <form method="post" action="<?= url('stock/receive') ?>">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group col-md-4"><label>Supplier</label>
        <select name="supplier_id" class="form-control"><option value="">Not recorded</option>
          <?php foreach ($suppliers as $s): ?><option value="<?= $s['supplier_id'] ?>"<?= selected(old('supplier_id'), $s['supplier_id']) ?>><?= e($s['supplier_name']) ?></option><?php endforeach; ?></select>
        <small><a href="<?= url('stock/suppliers') ?>">Add a supplier</a></small></div>
      <div class="form-group col-md-3"><label>Delivery date *</label><input type="date" name="purchase_date" class="form-control" max="<?= date('Y-m-d') ?>" value="<?= e(old('purchase_date', date('Y-m-d'))) ?>" required></div>
      <div class="form-group col-md-2"><label>Delivery note / order no.</label><input name="reference" class="form-control" value="<?= e(old('reference')) ?>"></div>
      <div class="form-group col-md-3"><label>Note</label><input name="note" class="form-control" value="<?= e(old('note')) ?>"></div>
    </div>
    <?php $withExpiry = true; require APP . '/views/partials/stock_lines.php'; ?>
    <div><button class="btn btn-success btn-lg"><i class="typcn typcn-download"></i> Receive into stock</button></div>
    <small class="text-muted">Quantities only, in each medicine's unit. Write the batch and expiry from the box so the Expiring Batches report can warn you.</small>
  </form>
</div></div>

<div class="card"><div class="card-body">
  <h4 class="card-title">Recent deliveries</h4>
  <div class="table-responsive"><table class="table table-sm table-hover">
    <thead><tr><th>#</th><th>Date</th><th>Supplier</th><th>Reference</th><th class="text-right">Lines</th><th class="text-right">Units</th><th>Received by</th><th></th></tr></thead>
    <tbody><?php if (!$deliveries): ?><tr><td colspan="8" class="text-muted">No delivery yet.</td></tr><?php endif; ?>
    <?php foreach ($deliveries as $d): ?>
      <tr><td><?= (int) $d['purchase_id'] ?></td><td><?= fmt_date($d['purchase_date']) ?></td><td><?= e($d['supplier_name'] ?: '-') ?></td><td><?= e($d['reference']) ?></td>
        <td class="text-right"><?= (int) $d['line_count'] ?></td><td class="text-right"><?= e(Stock::qty($d['units'])) ?></td><td><?= e($d['user_names']) ?></td>
        <td><a href="<?= url('stock/delivery/' . $d['purchase_id']) ?>" class="btn btn-sm btn-outline-primary">Open</a></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
</div></div>
