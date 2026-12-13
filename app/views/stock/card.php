<div class="page-head-row no-print"><h3>Stock Card</h3><a href="<?= url('stock') ?>" class="btn btn-light">Stock</a></div>
<div class="card mb-4 no-print"><div class="card-body">
  <form method="get" action="<?= url('stock/card') ?>" class="form-row align-items-end">
    <div class="col-md-5 mb-2"><label class="small">Medicine</label><select name="medicine" class="form-control" required><option value="">Choose</option>
      <?php foreach ($medicines as $x): ?><option value="<?= $x['medicine_id'] ?>"<?= selected($m['medicine_id'] ?? '', $x['medicine_id']) ?>><?= e($x['medicine_name'] . ' ' . $x['strength']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2 mb-2"><label class="small">From</label><input type="date" name="from" class="form-control" value="<?= e($from) ?>"></div>
    <div class="col-md-2 mb-2"><label class="small">To</label><input type="date" name="to" class="form-control" value="<?= e($to) ?>"></div>
    <div class="col-md-3 mb-2"><button class="btn btn-primary btn-block">Show</button></div>
  </form>
</div></div>
<?php if (!$m): ?>
  <div class="card"><div class="card-body text-muted">Choose a medicine to see every movement in and out, with the balance after each one.</div></div>
<?php else: ?>
  <div class="print-only report-print-head"><strong><?= e(clinic_name()) ?></strong> · Stock card · <?= e($m['medicine_name'] . ' ' . $m['strength']) ?> · <?= fmt_date($from) ?> - <?= fmt_date($to) ?></div>
  <div class="row">
    <?php foreach ([['Opening balance', $opening, 'dark'], ['Received (in)', $in, 'success'], ['Issued (out)', $out, 'danger'], ['Closing balance', $closing, 'primary']] as [$l, $v, $c]): ?>
      <div class="col-6 col-xl-3 grid-margin stretch-card"><div class="card stat-card"><div class="card-body py-3">
        <div class="stat-value text-<?= $c ?>" style="font-size:1.6rem"><?= e(Stock::qty($v)) ?> <small style="font-size:.9rem"><?= e($m['unit_abbr']) ?></small></div><div class="stat-label"><?= e($l) ?></div>
      </div></div></div>
    <?php endforeach; ?>
  </div>
  <div class="card"><div class="card-body">
    <div class="d-flex justify-content-between flex-wrap mb-2">
      <h4 class="card-title mb-0"><?= e($m['medicine_name'] . ' ' . $m['strength']) ?> <small class="text-muted"><?= e($m['category_name']) ?> · <?= e($m['unit_name']) ?> · now <?= e(Stock::qty($m['stock_qty'])) ?></small></h4>
      <div class="no-print">
        <a href="<?= url('stock/card/' . $m['medicine_id'] . '?from=' . e($from) . '&to=' . e($to) . '&export=pdf') ?>" target="_blank" class="btn btn-sm btn-primary"><i class="typcn typcn-document-text"></i> PDF</a>
        <button type="button" class="btn btn-sm btn-outline-primary" onclick="window.print()"><i class="typcn typcn-printer"></i> Print</button>
      </div>
    </div>
    <div class="table-responsive"><table class="table table-sm table-bordered report-table">
      <thead class="thead-light"><tr><th>Date</th><th>Movement</th><th>Detail</th><th>Batch</th><th class="text-right">In</th><th class="text-right">Out</th><th class="text-right">Balance</th><th>By</th></tr></thead>
      <tbody>
        <tr class="table-light"><td><?= fmt_date($from) ?></td><td colspan="5"><em>Opening balance</em></td><td class="text-right font-weight-bold"><?= e(Stock::qty($opening)) ?></td><td></td></tr>
        <?php foreach ($moves as $r): ?>
          <tr><td class="text-nowrap"><?= fmt_datetime($r['at']) ?></td><td><?= e($r['label']) ?></td><td><small><?= e($r['detail']) ?></small></td>
            <td><small><?= e($r['batch_no']) ?><?= $r['expiry_date'] ? ' · exp ' . fmt_date($r['expiry_date']) : '' ?></small></td>
            <td class="text-right text-success"><?= $r['dir'] === 'in' ? e(Stock::qty($r['quantity'])) : '' ?></td>
            <td class="text-right text-danger"><?= $r['dir'] === 'out' ? e(Stock::qty($r['quantity'])) : '' ?></td>
            <td class="text-right font-weight-bold"><?= e(Stock::qty($r['balance'])) ?></td><td><small><?= e($r['by_user']) ?></small></td></tr>
        <?php endforeach; ?>
        <?php if (!$moves): ?><tr><td colspan="8" class="text-muted text-center">No movement in this period.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div></div>
<?php endif; ?>
