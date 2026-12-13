<?php $statuses = ['open' => 'Open (awaiting review + reschedule)', 'pending' => 'Awaiting review', 'reschedule_requested' => 'Reschedule requested',
    'confirmed' => 'Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'no_show' => 'No-show', 'all' => 'All']; ?>
<div class="page-head-row">
  <h3>Appointment Requests</h3>
  <?php if (Auth::can('appointments')): ?><a href="<?= url('appointments/create') ?>" class="btn btn-book-app"><i class="typcn typcn-plus"></i> Request for a patient</a><?php endif; ?>
</div>
<div class="card mb-4"><div class="card-body">
  <form class="form-row align-items-end" method="get" action="<?= url('requests') ?>">
    <div class="col-md-3 mb-2"><label class="small">Status</label>
      <select name="status" class="form-control"><?php foreach ($statuses as $k => $v): ?><option value="<?= $k ?>"<?= selected($status, $k) ?>><?= $v ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2 mb-2"><label class="small">Service</label>
      <select name="service" class="form-control"><option value="">All</option><?php foreach ($services as $s): ?><option value="<?= $s['service_id'] ?>"<?= selected(input('service'), $s['service_id']) ?>><?= e($s['service_name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2 mb-2"><label class="small">Preferred from</label><input type="date" name="from" class="form-control" value="<?= e(input('from')) ?>"></div>
    <div class="col-md-2 mb-2"><label class="small">to</label><input type="date" name="to" class="form-control" value="<?= e(input('to')) ?>"></div>
    <div class="col-md-2 mb-2"><label class="small">Patient name / number</label><input name="q" class="form-control" value="<?= e(input('q')) ?>" placeholder="PAT-0001"></div>
    <div class="col-md-1 mb-2"><button class="btn btn-primary btn-block">Filter</button></div>
  </form>
</div></div>

<div class="card"><div class="card-body">
  <p class="text-muted small mb-2"><?= count($rows) ?> request<?= count($rows) === 1 ? '' : 's' ?>, oldest first. Rows in yellow have waited more than one working day.</p>
  <div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>#</th><th>Patient</th><th>Service</th><th>Preferred date &amp; time</th><th>Requested</th><th>Age</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted">No request matches.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): $old = $r['status'] === 'pending' && strtotime($r['created_at']) < strtotime('-1 day'); ?>
      <tr class="<?= $old ? 'request-old' : '' ?>">
        <td><?= (int) $r['appointment_id'] ?></td>
        <td><?= e($r['patient_name']) ?><br><small class="text-muted"><?= e($r['patient_no']) ?><?= $r['for_dependant_name'] ? ' · for ' . e($r['for_dependant_name']) . ' (' . (int) $r['for_dependant_age'] . ')' : '' ?></small></td>
        <td><?= e($r['service_name']) ?></td>
        <td><?= fmt_date($r['requested_date']) ?><br><small class="text-muted"><?= e(window_label($r['preferred_window'])) ?></small></td>
        <td><?= fmt_datetime($r['created_at']) ?></td>
        <td><?= e(time_ago($r['created_at'])) ?></td>
        <td><?= status_badge($r['status']) ?></td>
        <td><a href="<?= url('requests/show/' . $r['appointment_id']) ?>" class="btn btn-sm btn-primary"><?= in_array($r['status'], ['pending', 'reschedule_requested'], true) ? 'Review' : 'Open' ?></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div></div>
