<?php
$filters = $def[3];
$has = fn($name) => in_array($name, $filters, true);
$query = $_GET;
unset($query['url'], $query['export']);
$csvUrl = url('reports/' . $key . '?' . http_build_query($query + ['export' => 'csv']));
$pdfUrl = url('reports/' . $key . '?' . http_build_query($query + ['export' => 'pdf']));
?>
<div class="page-head-row no-print">
  <h3><?= e($def[0]) ?></h3>
  <a href="<?= url('reports') ?>" class="btn btn-light">All reports</a>
</div>
<p class="text-muted no-print"><?= e($def[2]) ?></p>

<?php if ($filters): ?>
<div class="card mb-4 no-print"><div class="card-body">
  <form method="get" action="<?= url('reports/' . $key) ?>" class="form-row align-items-end">
    <?php if ($has('dates')): ?>
      <div class="col-6 col-md-2 mb-2"><label class="small">From</label><input type="date" name="from" class="form-control" value="<?= e($f['from']) ?>"></div>
      <div class="col-6 col-md-2 mb-2"><label class="small">To</label><input type="date" name="to" class="form-control" value="<?= e($f['to']) ?>"></div>
    <?php endif; ?>
    <?php if ($has('gender')): ?>
      <div class="col-6 col-md-2 mb-2"><label class="small">Gender</label><select name="gender" class="form-control">
        <?php foreach (['' => 'All', 'female' => 'Female', 'male' => 'Male', 'other' => 'Other', 'unknown' => 'Not given'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($f['gender'], $k) ?>><?= $l ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <?php if ($has('age')): ?>
      <div class="col-6 col-md-2 mb-2"><label class="small">Age group</label><select name="age" class="form-control"><option value="">All</option>
        <?php foreach (array_keys(ReportsController::AGE_GROUPS) as $k): ?><option value="<?= $k ?>"<?= selected($f['age'], $k) ?>><?= $k === 'unknown' ? 'Not given' : $k . ' years' ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <?php if ($has('visit')): ?>
      <div class="col-6 col-md-2 mb-2"><label class="small">Visits</label><select name="visit" class="form-control">
        <?php foreach (['completed' => 'Completed (came)', 'booked' => 'Booked incl. no-shows', 'all' => 'All allocated'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($f['visit'], $k) ?>><?= $l ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <?php if ($has('status')): ?>
      <div class="col-6 col-md-2 mb-2"><label class="small">Status</label><select name="status" class="form-control"><option value="">All</option>
        <?php foreach (array_keys(Appointment::TRANSITIONS) as $s): ?><option value="<?= $s ?>"<?= selected($f['status'], $s) ?>><?= e(status_label($s)) ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <?php if ($has('cancel')): ?>
      <div class="col-6 col-md-2 mb-2"><label class="small">Type</label><select name="cancel" class="form-control">
        <?php foreach (['' => 'Cancelled and no-shows', 'cancelled' => 'Cancelled only', 'no_show' => 'No-shows only'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($f['cancel'], $k) ?>><?= $l ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <?php if ($has('service')): ?>
      <div class="col-6 col-md-2 mb-2"><label class="small">Service</label><select name="service" class="form-control"><option value="">All</option>
        <?php foreach ($services as $s): ?><option value="<?= $s['service_id'] ?>"<?= selected($f['service'], $s['service_id']) ?>><?= e($s['service_name']) ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <?php if ($has('dentist')): ?>
      <div class="col-6 col-md-2 mb-2"><label class="small"><?= $key === 'dispensing' ? 'Given by' : 'Dentist' ?></label><select name="dentist" class="form-control"><option value="">All</option>
        <?php foreach ($dentists as $d): ?><option value="<?= $d['staff_id'] ?>"<?= selected($f['dentist'], $d['staff_id']) ?>><?= e($d['user_names']) ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <?php if ($has('category')): ?>
      <div class="col-6 col-md-2 mb-2"><label class="small">Category</label><select name="category" class="form-control"><option value="">All</option>
        <?php foreach ($categories as $c): ?><option value="<?= $c['category_id'] ?>"<?= selected($f['category'], $c['category_id']) ?>><?= e($c['category_name']) ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <?php if ($has('level')): ?>
      <div class="col-6 col-md-2 mb-2"><label class="small">Stock level</label><select name="level" class="form-control">
        <?php foreach (['' => 'All', 'low' => 'Low - reorder', 'out' => 'Out of stock', 'ok' => 'OK'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($f['level'], $k) ?>><?= $l ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <?php if ($has('reason')): ?>
      <div class="col-6 col-md-2 mb-2"><label class="small">Reason</label><select name="reason" class="form-control"><option value="">All reasons</option>
        <?php foreach (Stock::OUT_REASONS as $k => $l): ?><option value="<?= $k ?>"<?= selected($f['reason'], $k) ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <?php if ($has('days')): ?>
      <div class="col-6 col-md-2 mb-2"><label class="small">Expiring within</label><select name="days" class="form-control">
        <?php foreach ([30, 60, 90, 180, 365] as $d): ?><option value="<?= $d ?>"<?= selected($f['days'], $d) ?>><?= $d ?> days</option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <?php if ($has('group')): ?>
      <div class="col-6 col-md-2 mb-2"><label class="small">Group by</label><select name="group" class="form-control">
        <?php foreach (['day' => 'Day', 'week' => 'Week', 'month' => 'Month'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($f['group'], $k) ?>><?= $l ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <div class="col-6 col-md-2 mb-2"><button class="btn btn-primary btn-block">Show</button></div>
  </form>
</div></div>
<?php endif; ?>

<div class="print-only report-print-head">
  <strong><?= e(clinic_name()) ?></strong> · <?= e($def[0]) ?> · <?= e($filterText) ?> · printed <?= date('d M Y H:i') ?> by <?= e(Auth::user()['user_names']) ?>
</div>

<?php if ($summary): ?>
<div class="row">
  <?php foreach ($summary as $label => $value): ?>
    <div class="col-6 col-md-4 col-xl grid-margin stretch-card"><div class="card stat-card"><div class="card-body py-3">
      <div class="stat-value" style="font-size:1.6rem"><?= e($value) ?></div><div class="stat-label"><?= e($label) ?></div>
    </div></div></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card"><div class="card-body">
  <div class="d-flex justify-content-between flex-wrap mb-3">
    <h4 class="card-title mb-0"><?= e($def[0]) ?> <small class="text-muted d-block d-md-inline"><?= e($filterText) ?></small></h4>
    <div class="no-print">
      <a href="<?= e($pdfUrl) ?>" target="_blank" class="btn btn-sm btn-primary"><i class="typcn typcn-document-text"></i> PDF</a>
      <a href="<?= e($csvUrl) ?>" class="btn btn-sm btn-outline-primary"><i class="typcn typcn-download"></i> Excel (CSV)</a>
      <button type="button" class="btn btn-sm btn-outline-primary" onclick="window.print()"><i class="typcn typcn-printer"></i> Print</button>
    </div>
  </div>
  <div class="table-responsive"><table class="table table-sm table-bordered table-hover report-table">
    <thead class="thead-light"><tr><?php foreach ($columns as $l): ?><th><?= e($l) ?></th><?php endforeach; ?></tr></thead>
    <tbody>
      <?php if (!$rows): ?><tr><td colspan="<?= count($columns) ?>" class="text-center text-muted">No data for these filters.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr class="<?= in_array($r['level'] ?? $r['state'] ?? '', ['Out of stock', 'Expired', 'Overdue'], true) ? 'table-danger' : (($r['level'] ?? '') === 'Low - reorder' || ($r['state'] ?? '') === 'Expiring' ? 'table-warning' : '') ?>">
          <?php foreach (array_keys($columns) as $k): ?><td><?= e($r[$k] ?? '') ?></td><?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="small text-muted mb-0 no-print"><?= count($rows) ?> row<?= count($rows) === 1 ? '' : 's' ?>. PDF opens with the clinic letterhead and logo; Excel (CSV) opens in Excel.</p>
</div></div>
