<div class="page-head-row">
  <h3><?= e($a['service_name']) ?> · <?= fmt_date($a['appointment_date'], 'l d M Y') ?> <?= fmt_time($a['appointment_time']) ?>-<?= fmt_time($a['end_time']) ?> <?= status_badge($a['status']) ?></h3>
  <a href="<?= url('schedule') ?>" class="btn btn-light">Back to my schedule</a>
</div>
<div class="row">
  <div class="col-lg-4">
    <?php require APP . '/views/partials/patient_summary.php'; ?>
    <div class="card mb-4"><div class="card-body">
      <h4 class="card-title">This visit</h4>
      <?php if ($a['for_dependant_name']): ?><p class="mb-1"><strong>For:</strong> <?= e($a['for_dependant_name']) ?>, <?= (int) $a['for_dependant_age'] ?> years</p><?php endif; ?>
      <p class="mb-1"><strong>Reason:</strong> <?= nl2br(e($a['reason'] ?: '-')) ?></p>
      <?php if ($a['admin_note']): ?><p class="mb-1"><strong>Clinic note:</strong> <?= e($a['admin_note']) ?></p><?php endif; ?>
      <?php if ($a['started_at']): ?><p class="mb-1 text-success">Started at <?= fmt_time($a['started_at']) ?></p><?php endif; ?>
      <?php if ($a['status'] === 'confirmed'): ?>
        <div class="mt-3">
          <?php if (!$a['started_at']): ?>
            <form method="post" action="<?= url('schedule/start/' . $a['appointment_id']) ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-primary btn-sm">Start visit</button></form>
          <?php endif; ?>
          <form method="post" action="<?= url('schedule/complete/' . $a['appointment_id']) ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-success btn-sm">Complete</button></form>
          <form method="post" action="<?= url('schedule/noshow/' . $a['appointment_id']) ?>" class="d-inline" data-confirm="Mark the patient as a no-show?"><?= csrf_field() ?><button class="btn btn-outline-danger btn-sm">No-show</button></form>
        </div>
        <hr>
        <form method="post" action="<?= url('schedule/sendback/' . $a['appointment_id']) ?>" data-confirm="Send this visit back to the Administrator for rescheduling?">
          <?= csrf_field() ?>
          <label class="small font-weight-bold">Cannot attend? Send back to the Administrator</label>
          <textarea name="reason" class="form-control form-control-sm mb-2" rows="2" required placeholder="Reason"></textarea>
          <button class="btn btn-outline-warning btn-sm">Ask to reschedule</button>
        </form>
      <?php endif; ?>
    </div></div>
  </div>
  <div class="col-lg-8">
    <?php if (in_array($a['status'], ['confirmed', 'completed'], true)): ?>
    <div class="card mb-4"><div class="card-body">
      <h4 class="card-title">New dental record for this visit</h4>
      <?php $action = url('records/create/' . $a['appointment_id']); require APP . '/views/partials/record_form.php'; ?>
    </div></div>
    <?php endif; ?>
    <?php require APP . '/views/partials/clinical_history.php'; ?>
  </div>
</div>
