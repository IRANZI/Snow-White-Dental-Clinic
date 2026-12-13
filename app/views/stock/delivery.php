<div class="page-head-row no-print">
  <h3>Delivery #<?= (int) $p['purchase_id'] ?></h3>
  <div><a href="<?= url('stock/delivery/' . $p['purchase_id'] . '?export=pdf') ?>" target="_blank" class="btn btn-primary"><i class="typcn typcn-document-text"></i> PDF</a>
    <button type="button" class="btn btn-outline-primary" onclick="window.print()"><i class="typcn typcn-printer"></i> Print</button>
    <a href="<?= url('stock/receive') ?>" class="btn btn-light">Back to Stock In</a></div>
</div>
<div class="print-only report-print-head"><strong><?= e(clinic_name()) ?></strong> · Goods received note #<?= (int) $p['purchase_id'] ?></div>
<div class="card"><div class="card-body">
  <div class="row mb-3">
    <div class="col-md-3"><small class="text-muted d-block">Date</small><strong><?= fmt_date($p['purchase_date'], 'd M Y') ?></strong></div>
    <div class="col-md-3"><small class="text-muted d-block">Supplier</small><strong><?= e($p['supplier_name'] ?: 'Not recorded') ?></strong> <?= e($p['supplier_phone']) ?></div>
    <div class="col-md-3"><small class="text-muted d-block">Delivery note / order</small><strong><?= e($p['reference'] ?: '-') ?></strong></div>
    <div class="col-md-3"><small class="text-muted d-block">Received by</small><strong><?= e($p['user_names']) ?></strong></div>
  </div>
  <?php if ($p['note']): ?><p><?= e($p['note']) ?></p><?php endif; ?>
  <table class="table table-bordered table-sm report-table">
    <thead class="thead-light"><tr><th>#</th><th>Medicine</th><th class="text-right">Quantity</th><th>Unit</th><th>Batch</th><th>Expiry</th></tr></thead>
    <tbody><?php foreach ($lines as $i => $l): ?>
      <tr><td><?= $i + 1 ?></td><td><?= e($l['medicine_name'] . ' ' . $l['strength']) ?></td><td class="text-right"><?= e(Stock::qty($l['quantity'])) ?></td>
        <td><?= e($l['unit_abbr']) ?></td><td><?= e($l['batch_no']) ?></td><td><?= fmt_date($l['expiry_date']) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table>
  <div class="print-only mt-5"><div class="row"><div class="col">Received by: ____________________</div><div class="col">Delivered by: ____________________</div></div></div>
</div></div>
