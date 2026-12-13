<div class="page-head-row no-print">
  <h3>Daily list</h3>
  <form method="get" action="<?= url('appointments/daily') ?>" class="form-inline">
    <input type="date" name="date" class="form-control mr-2" value="<?= e($date) ?>" onchange="this.form.submit()">
    <a href="<?= url('appointments/daily?date=' . e($date) . '&export=pdf') ?>" target="_blank" class="btn btn-primary mr-1"><i class="typcn typcn-document-text"></i> PDF</a>
    <button type="button" class="btn btn-outline-primary" onclick="window.print()"><i class="typcn typcn-printer"></i> Print</button>
  </form>
</div>
<div class="print-only report-print-head">
  <strong><?= e(clinic_name()) ?></strong> · Daily appointment list · <?= fmt_date($date, 'l d M Y') ?>
</div>
<?php if (!$byDentist): ?><div class="card"><div class="card-body text-muted">No appointment on <?= fmt_date($date, 'l d M Y') ?>.</div></div><?php endif; ?>
<?php foreach ($byDentist as $dentist => $rows): ?>
  <div class="card mb-4"><div class="card-body">
    <h4 class="card-title"><?= e($dentist) ?> · <?= fmt_date($date, 'l d M Y') ?> · <?= count($rows) ?> visit<?= count($rows) > 1 ? 's' : '' ?></h4>
    <div class="table-responsive"><table class="table table-sm table-bordered report-table">
      <thead><tr><th>Time</th><th>Patient</th><th>No.</th><th>Phone</th><th>Service</th><th>Allergies</th><th>Status</th></tr></thead>
      <tbody><?php foreach ($rows as $r): ?>
        <tr><td><?= fmt_time($r['appointment_time']) ?>-<?= fmt_time($r['end_time']) ?></td><td><?= e($r['patient_name']) ?><?= $r['for_dependant_name'] ? ' (for ' . e($r['for_dependant_name']) . ')' : '' ?></td>
          <td><?= e($r['patient_no']) ?></td><td><?= e($r['user_phone']) ?></td><td><?= e($r['service_name']) ?></td>
          <td><?= e($r['allergies'] ?: '-') ?></td><td><?= e(status_label($r['status'])) ?></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
  </div></div>
<?php endforeach; ?>
