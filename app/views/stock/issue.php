<div class="page-head-row">
  <h3>Stock Out</h3>
  <a href="<?= url('stock') ?>" class="btn btn-light">Stock</a>
</div>
<div class="alert alert-info small">Medicine given to a patient goes out of stock <strong>automatically</strong> when it is recorded under
  <a href="<?= url('assignment') ?>">Medicine Assignment</a> or from the patient's visit. Use this screen only for stock that leaves for another reason.</div>
<div class="card mb-4"><div class="card-body">
  <form method="post" action="<?= url('stock/issue') ?>" data-confirm="Take these quantities out of stock?">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group col-md-4"><label>Reason *</label>
        <select name="reason" class="form-control" required><option value="">Choose</option>
          <?php foreach ($reasons as $k => $l): ?><option value="<?= $k ?>"<?= selected(old('reason'), $k) ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="form-group col-md-8"><label>Note <small class="text-muted">(required except for expired stock)</small></label><input name="note" class="form-control" value="<?= e(old('note')) ?>" placeholder="e.g. bottle broken in the treatment room"></div>
    </div>
    <?php $withExpiry = false; require APP . '/views/partials/stock_lines.php'; ?>
    <div><button class="btn btn-danger btn-lg"><i class="typcn typcn-upload"></i> Take out of stock</button></div>
  </form>
</div></div>

<div class="card"><div class="card-body">
  <h4 class="card-title">Recent stock out (all reasons)</h4>
  <div class="table-responsive"><table class="table table-sm table-hover">
    <thead><tr><th>Date</th><th>Medicine</th><th class="text-right">Qty</th><th>Reason</th><th>Detail</th><th>By</th></tr></thead>
    <tbody><?php if (!$recent): ?><tr><td colspan="6" class="text-muted">Nothing yet.</td></tr><?php endif; ?>
    <?php foreach ($recent as $r): ?>
      <tr><td class="text-nowrap"><?= fmt_datetime($r['recorded_at']) ?></td><td><?= e($r['medicine_name'] . ' ' . $r['strength']) ?></td>
        <td class="text-right text-danger">-<?= e(Stock::qty($r['quantity'])) ?> <?= e($r['unit_abbr']) ?></td>
        <td><span class="badge badge-<?= $r['reason'] === 'dispensed' ? 'primary' : 'secondary' ?>"><?= e(Stock::OUT_REASONS[$r['reason']]) ?></span></td>
        <td><small><?= e(trim(($r['patient'] ? $r['patient'] . ' · ' : '') . ($r['batch_no'] ? 'batch ' . $r['batch_no'] . ' · ' : '') . $r['note'], ' ·')) ?></small></td>
        <td><?= e($r['user_names']) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
</div></div>
