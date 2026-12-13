<div class="page-head-row no-print">
  <h3>Stock Count</h3>
  <div><a href="<?= url('stock/count?export=pdf') ?>" target="_blank" class="btn btn-primary"><i class="typcn typcn-document-text"></i> Count sheet (PDF)</a>
    <a href="<?= url('stock') ?>" class="btn btn-light">Stock</a></div>
</div>
<div class="print-only report-print-head"><strong><?= e(clinic_name()) ?></strong> · Stock count sheet · <?= date('d M Y') ?> · Counted by: ______________</div>
<p class="text-muted no-print">Count what is really on the shelf and type it in. Leave a box empty if that medicine was not counted.
  When a count differs from the system, the system is corrected and the difference is recorded on the stock card as a count correction.</p>
<form method="post" action="<?= url('stock/count') ?>" data-confirm="Save the count? Differences will be corrected in the stock.">
  <?= csrf_field() ?>
  <div class="card mb-3"><div class="card-body">
    <div class="table-responsive"><table class="table table-sm table-bordered report-table">
      <thead class="thead-light"><tr><th>Medicine</th><th>Unit</th><th class="text-right">System quantity</th><th style="width:160px">Counted</th><th class="no-print">Difference</th></tr></thead>
      <tbody><?php if (!$medicines): ?><tr><td colspan="5" class="text-muted">No active medicine.</td></tr><?php endif; ?>
      <?php foreach ($medicines as $m): ?>
        <tr><td><?= e($m['medicine_name'] . ' ' . $m['strength']) ?></td><td><?= e($m['unit_name']) ?></td>
          <td class="text-right"><?= e(Stock::qty($m['stock_qty'])) ?></td>
          <td><input type="number" step="0.01" min="0" name="counted[<?= (int) $m['medicine_id'] ?>]" class="form-control form-control-sm count-input" data-system="<?= e((float) $m['stock_qty']) ?>"></td>
          <td class="no-print count-diff text-muted">-</td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
  </div></div>
  <div class="form-group no-print"><label>Note <small class="text-muted">(who counted, why it differs; required when there is a difference)</small></label><input name="note" class="form-control"></div>
  <button class="btn btn-primary btn-lg no-print">Save count</button>
</form>
<script>
  document.addEventListener('input', function (e) {
    if (!e.target.classList.contains('count-input')) return;
    var cell = e.target.closest('tr').querySelector('.count-diff'), v = e.target.value;
    if (v === '') { cell.textContent = '-'; cell.className = 'no-print count-diff text-muted'; return; }
    var d = Math.round((parseFloat(v) - parseFloat(e.target.dataset.system)) * 100) / 100;
    cell.textContent = d === 0 ? 'matches' : (d > 0 ? '+' + d : d);
    cell.className = 'no-print count-diff ' + (d === 0 ? 'text-success' : 'text-danger font-weight-bold');
  });
</script>
