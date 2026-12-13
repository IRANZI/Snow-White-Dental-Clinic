<div class="page-head-row">
  <h3>Appointments</h3>
  <div>
    <a href="<?= url('appointments/daily?date=' . e(input('date') ?: date('Y-m-d'))) ?>" class="btn btn-outline-primary"><i class="typcn typcn-printer"></i> Daily list</a>
    <a href="<?= url('appointments/create') ?>" class="btn btn-book-app"><i class="typcn typcn-plus"></i> Walk-in / phone</a>
  </div>
</div>
<div class="card mb-4"><div class="card-body">
  <form class="form-row align-items-end" method="get" action="<?= url('appointments') ?>">
    <div class="col-md-2 mb-2"><label class="small">Exact date</label><input type="date" name="date" class="form-control" value="<?= e(input('date')) ?>"></div>
    <div class="col-md-2 mb-2"><label class="small">or from</label><input type="date" name="from" class="form-control" value="<?= e(input('from')) ?>"></div>
    <div class="col-md-2 mb-2"><label class="small">Status</label>
      <select name="status" class="form-control"><option value="">All</option>
        <?php foreach (array_keys(Appointment::TRANSITIONS) as $s): ?><option value="<?= $s ?>"<?= selected(input('status'), $s) ?>><?= e(status_label($s)) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2 mb-2"><label class="small">Dentist</label>
      <select name="dentist" class="form-control"><option value="">All</option>
        <?php foreach ($dentists as $d): ?><option value="<?= $d['staff_id'] ?>"<?= selected(input('dentist'), $d['staff_id']) ?>><?= e($d['user_names']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2 mb-2"><label class="small">Service</label>
      <select name="service" class="form-control"><option value="">All</option>
        <?php foreach ($services as $s): ?><option value="<?= $s['service_id'] ?>"<?= selected(input('service'), $s['service_id']) ?>><?= e($s['service_name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2 mb-2"><button class="btn btn-primary btn-block">Filter</button></div>
  </form>
</div></div>
<div class="card"><div class="card-body">
  <div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Date</th><th>Time</th><th>Patient</th><th>Service</th><th>Dentist</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted">No appointment.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= fmt_date($r['appointment_date'] ?: $r['requested_date'], 'D d M Y') ?></td>
        <td><?= $r['appointment_time'] ? fmt_time($r['appointment_time']) . '-' . fmt_time($r['end_time']) : '<small class="text-muted">' . e(window_label($r['preferred_window'])) . '</small>' ?></td>
        <td><?= e($r['patient_name']) ?> <small class="text-muted"><?= e($r['patient_no']) ?></small></td>
        <td><?= e($r['service_name']) ?></td>
        <td><?= e($r['dentist_name'] ?: '-') ?></td>
        <td><?= status_badge($r['status']) ?></td>
        <td><a href="<?= url('requests/show/' . $r['appointment_id']) ?>" class="btn btn-sm btn-outline-primary">Open</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div></div>
