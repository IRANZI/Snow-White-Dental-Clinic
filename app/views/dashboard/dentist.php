<div class="page-head-row">
  <h3>Good day, <?= e(Auth::user()['user_names']) ?></h3>
  <a href="<?= url('schedule') ?>" class="btn btn-primary"><i class="typcn typcn-calendar-outline"></i> My schedule</a>
</div>
<div class="row">
  <?php foreach ([["Today's visits", count($today)], ['Confirmed this week', $week], ['Completed this month', $month], ['Sent back for rescheduling', $sentBack]] as [$l, $v]): ?>
    <div class="col-sm-6 col-xl-3 grid-margin stretch-card"><div class="card stat-card"><div class="card-body">
      <div class="stat-value"><?= (int) $v ?></div><div class="stat-label"><?= e($l) ?></div>
    </div></div></div>
  <?php endforeach; ?>
</div>
<div class="card"><div class="card-body">
  <h4 class="card-title">Today, <?= date('l d M Y') ?></h4>
  <?php if (!$today): ?><p class="text-muted mb-0">No visit allocated to you today.</p><?php else: ?>
  <div class="table-responsive"><table class="table">
    <thead><tr><th>Time</th><th>Patient</th><th>Service</th><th>Alerts</th><th>Status</th><th></th></tr></thead>
    <tbody><?php foreach ($today as $a): ?>
      <tr>
        <td><?= fmt_time($a['appointment_time']) ?>-<?= fmt_time($a['end_time']) ?></td>
        <td><?= e($a['patient_name']) ?></td><td><?= e($a['service_name']) ?></td>
        <td><?php if ($a['allergies']): ?><span class="badge badge-danger">Allergy</span><?php endif; ?>
            <?php if ($a['medical_conditions']): ?><span class="badge badge-warning">Condition</span><?php endif; ?></td>
        <td><?= status_badge($a['status']) ?></td>
        <td><a href="<?= url('schedule/visit/' . $a['appointment_id']) ?>" class="btn btn-sm btn-primary">Open</a></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</div></div>
