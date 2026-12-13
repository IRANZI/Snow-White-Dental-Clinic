<div class="page-head-row">
  <h3><?= e($p['user_names']) ?> <small class="text-muted"><?= e($p['patient_no']) ?></small></h3>
  <div>
    <?php if (Auth::can('appointments')): ?><a href="<?= url('appointments/create?patient=' . $p['patient_id']) ?>" class="btn btn-book-app">New appointment</a><?php endif; ?>
    <?php if (Auth::can('assignment')): ?><a href="<?= url('assignment/create?patient=' . $p['patient_id']) ?>" class="btn btn-outline-primary">Give medicine</a><?php endif; ?>
    <a href="<?= url('patients/edit/' . $p['patient_id']) ?>" class="btn btn-primary">Edit</a>
    <?php if (Auth::can('messages')): ?><a href="<?= url('messages/thread/' . $p['patient_id']) ?>" class="btn btn-light">Message</a><?php endif; ?>
  </div>
</div>
<div class="row">
  <div class="col-lg-4 grid-margin">
    <?php $patient = $p; require APP . '/views/partials/patient_summary.php'; ?>
    <div class="card"><div class="card-body">
      <p class="mb-1"><strong>Email:</strong> <?= e($p['user_email']) ?></p>
      <p class="mb-1"><strong>Address:</strong> <?= e(trim($p['address'] . ', ' . $p['city'], ', ')) ?: '-' ?></p>
      <p class="mb-0"><strong>Registered:</strong> <?= fmt_date($p['created_at']) ?></p>
    </div></div>
  </div>
  <div class="col-lg-8">
    <div class="card mb-4"><div class="card-body">
      <h4 class="card-title">Appointment history</h4>
      <div class="table-responsive"><table class="table table-sm">
        <thead><tr><th>Date</th><th>Service</th><th>Dentist</th><th>Status</th><th></th></tr></thead>
        <tbody><?php if (!$appointments): ?><tr><td colspan="5" class="text-muted">None.</td></tr><?php endif; ?>
        <?php foreach ($appointments as $a): ?>
          <tr><td><?= fmt_date($a['appointment_date'] ?: $a['requested_date']) ?> <?= fmt_time($a['appointment_time']) ?></td><td><?= e($a['service_name']) ?></td>
            <td><?= e($a['dentist_name'] ?: '-') ?></td><td><?= status_badge($a['status']) ?></td>
            <td><a href="<?= url('requests/show/' . $a['appointment_id']) ?>" class="btn btn-sm btn-outline-primary">Open</a></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
    </div></div>
    <div class="card mb-4"><div class="card-body">
      <h4 class="card-title">Dental records (summary only)</h4>
      <?php if (!$records): ?><p class="text-muted mb-0">None.</p><?php endif; ?>
      <ul class="list-unstyled mb-0"><?php foreach ($records as $r): ?><li class="mb-1"><?= fmt_date($r['record_date']) ?> · <?= e($r['title']) ?> · <?= e($r['dentist_name']) ?></li><?php endforeach; ?></ul>
    </div></div>
    <div class="card"><div class="card-body">
      <h4 class="card-title">Administrative documents</h4>
      <ul class="list-unstyled small"><?php foreach ($documents as $d): ?>
        <li class="mb-1"><a href="<?= url('documents/download/' . $d['document_id']) ?>"><i class="typcn typcn-download"></i> <?= e($d['original_name']) ?></a> <span class="text-muted"><?= fmt_date($d['created_at']) ?></span></li>
      <?php endforeach; ?></ul>
      <form method="post" action="<?= url('documents/upload/' . $p['patient_id']) ?>" enctype="multipart/form-data" class="form-inline">
        <?= csrf_field() ?><input type="hidden" name="access_level" value="clinic">
        <input type="file" name="file" class="form-control-file mr-2" accept=".pdf,.jpg,.jpeg,.png" required>
        <button class="btn btn-sm btn-primary">Upload</button>
      </form>
      <small class="text-muted">e.g. referral letter or ID copy. PDF, JPG or PNG, max 10 MB.</small>
    </div></div>
  </div>
</div>
