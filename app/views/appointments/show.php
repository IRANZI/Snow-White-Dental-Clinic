<?php
$open = in_array($a['status'], ['pending', 'reschedule_requested'], true);
$final = in_array($a['status'], ['completed', 'cancelled', 'no_show'], true);
$age = age_from($a['date_of_birth']);
$defaultTime = $a['proposed_time'] ?: ($a['appointment_time'] ?: ($a['preferred_window'] === 'afternoon' ? '14:00' : '09:00'));
?>
<div class="page-head-row">
  <h3>Appointment #<?= (int) $a['appointment_id'] ?> · <?= e($a['service_name']) ?> <?= status_badge($a['status']) ?></h3>
  <a href="<?= url('requests') ?>" class="btn btn-light">Back to the queue</a>
</div>

<?php if ($a['allergies'] || $a['medical_conditions']): ?>
  <div class="alert alert-medical">
    <?php if ($a['allergies']): ?><strong>Allergies:</strong> <?= e($a['allergies']) ?><br><?php endif; ?>
    <?php if ($a['medical_conditions']): ?><strong>Medical conditions:</strong> <?= e($a['medical_conditions']) ?><?php endif; ?>
  </div>
<?php endif; ?>

<div class="row">
  <!-- request and patient -->
  <div class="col-lg-4 grid-margin">
    <div class="card mb-4"><div class="card-body">
      <h4 class="card-title">The request</h4>
      <dl class="dl-grid mb-0">
        <dt>Patient</dt><dd><?= e($a['patient_name']) ?> (<?= e($a['patient_no']) ?>)<br>
          <a href="<?= e(tel_href($a['patient_phone'] ?? '')) ?>"><?= e($a['patient_phone']) ?></a> · <a href="mailto:<?= e($a['patient_email']) ?>"><?= e($a['patient_email']) ?></a></dd>
        <?php if ($a['for_dependant_name']): ?><dt>Visit for</dt><dd><strong><?= e($a['for_dependant_name']) ?></strong>, <?= (int) $a['for_dependant_age'] ?> years</dd><?php endif; ?>
        <dt>Age / gender</dt><dd><?= $age !== '' ? $age . ' years' : '-' ?> · <?= e(ucfirst((string) $a['gender']) ?: '-') ?></dd>
        <dt>Service</dt><dd><?= e($a['service_name']) ?> (<?= (int) $a['duration_min'] ?> min)<?= $a['is_pediatric'] ? ' <span class="badge badge-info">Pediatric</span>' : '' ?></dd>
        <dt>Originally asked for</dt><dd><?= fmt_date($a['requested_date'], 'l d M Y') ?> · <?= e(window_label($a['preferred_window'])) ?>
          <?= $a['alternative_date'] ? '<br>Alternative: ' . fmt_date($a['alternative_date'], 'l d M Y') : '' ?></dd>
        <dt>Reason / symptoms</dt><dd><?= nl2br(e($a['reason'] ?: '-')) ?></dd>
        <dt>Received</dt><dd><?= fmt_datetime($a['created_at']) ?> (<?= e(time_ago($a['created_at'])) ?>)</dd>
        <?php if ($a['dentist_name']): ?><dt>Dentist</dt><dd><?= e($a['dentist_name']) ?></dd><?php endif; ?>
        <?php if ($a['appointment_date']): ?><dt>Allocated time</dt><dd><?= fmt_date($a['appointment_date'], 'l d M Y') ?> <?= fmt_time($a['appointment_time']) ?>-<?= fmt_time($a['end_time']) ?></dd><?php endif; ?>
        <?php if ($a['status'] === 'reschedule_requested'): ?>
          <dt>Reschedule</dt><dd>Asked by <?= e($a['reschedule_by']) ?><?= $a['reschedule_reason'] ? ': ' . e($a['reschedule_reason']) : '' ?>
            <?= $a['proposed_date'] ? '<br>Proposed: ' . fmt_date($a['proposed_date']) . ' ' . fmt_time($a['proposed_time']) . ' (waiting for the patient)' : '' ?></dd>
        <?php endif; ?>
        <?php if ($a['admin_note']): ?><dt>Note</dt><dd><?= e($a['admin_note']) ?></dd><?php endif; ?>
        <?php if ($a['override_reason']): ?><dt>Override reason</dt><dd><?= e($a['override_reason']) ?></dd><?php endif; ?>
        <?php if ($a['cancel_reason']): ?><dt>Cancel reason</dt><dd><?= e($a['cancel_reason']) ?></dd><?php endif; ?>
      </dl>
    </div></div>
    <div class="card"><div class="card-body">
      <h4 class="card-title">Previous visits</h4>
      <?php if (!$history): ?><p class="text-muted small">No other visit.</p><?php endif; ?>
      <ul class="list-unstyled small"><?php foreach ($history as $h): ?>
        <li class="mb-1"><a href="<?= url('requests/show/' . $h['appointment_id']) ?>"><?= fmt_date($h['appointment_date'] ?: $h['requested_date']) ?></a> · <?= e($h['service_name']) ?> · <?= e($h['dentist_name'] ?: '-') ?> <?= status_badge($h['status']) ?></li>
      <?php endforeach; ?></ul>
      <h4 class="card-title mt-3">Dental records (summary)</h4>
      <?php if (!$records): ?><p class="text-muted small mb-0">None.</p><?php endif; ?>
      <ul class="list-unstyled small mb-0"><?php foreach ($records as $r): ?>
        <li class="mb-1"><?= fmt_date($r['record_date']) ?> · <?= e($r['title']) ?> · <?= e($r['dentist_name']) ?></li>
      <?php endforeach; ?></ul>
    </div></div>
  </div>

  <!-- allocation -->
  <div class="col-lg-8 grid-margin">
    <?php if ($canAllocate && !$final): ?>
    <div class="card mb-4"><div class="card-body">
      <h4 class="card-title"><?= $a['status'] === 'confirmed' ? 'Reassign or reschedule' : 'Confirm and allocate a dentist' ?></h4>
      <form method="get" action="<?= url('requests/show/' . $a['appointment_id']) ?>" class="form-inline mb-3">
        <label class="mr-2">Day to plan</label>
        <input type="date" name="date" value="<?= e($date) ?>" min="<?= date('Y-m-d') ?>" class="form-control mr-2" onchange="this.form.submit()">
        <span class="text-muted small">Clinic open 24/24, every day</span>
      </form>

      <?php if (!$dentists): ?>
        <div class="alert alert-danger">No active dentist is linked to <?= e($a['service_name']) ?>. Link one under <a href="<?= url('staff') ?>">Dentists &amp; Staff</a>.</div>
      <?php else: ?>
        <div class="table-responsive mb-3"><table class="table table-sm table-bordered">
          <thead class="thead-light"><tr><th>Dentist (linked to this service)</th><th>Works</th><th>Bookings on <?= fmt_date($date, 'D d M') ?></th></tr></thead>
          <tbody><?php foreach ($dentists as $d): ?>
            <tr>
              <td><strong><?= e($d['user_names']) ?></strong><br><small class="text-muted"><?= e($d['specialisation']) ?></small></td>
              <td><?php if ($d['blocked']): ?><span class="badge badge-danger">Day blocked</span>
                  <?php elseif ($d['start_time']): ?><?= fmt_time($d['start_time']) ?>-<?= fmt_time($d['end_time']) ?>
                  <?php else: ?><span class="badge badge-secondary">Not working</span><?php endif; ?></td>
              <td><span class="badge badge-<?= $d['bookings'] ? 'primary' : 'success' ?>"><?= (int) $d['bookings'] ?></span>
                <?php foreach ($d['day'] as $b): ?><small class="d-inline-block mr-2"><?= fmt_time($b['appointment_time']) ?>-<?= fmt_time($b['end_time']) ?></small><?php endforeach; ?></td>
            </tr>
          <?php endforeach; ?></tbody>
        </table></div>
      <?php endif; ?>

      <?php if ($slots): ?>
        <p class="mb-1 small font-weight-bold">Next free slots <?= $a['preferred_window'] !== 'any' ? '(' . strtolower(window_label($a['preferred_window'])) . ')' : '' ?> - click to fill the form:</p>
        <div class="mb-3"><?php foreach ($slots as $s): ?>
          <button type="button" class="btn btn-outline-primary btn-sm slot-pill" data-slot='<?= e(json_encode($s)) ?>'><?= fmt_date($s['date'], 'D d M') ?> <?= e($s['time']) ?> · <?= e($s['dentist']) ?></button>
        <?php endforeach; ?></div>
      <?php elseif ($dentists): ?>
        <div class="alert alert-warning small">No free slot found in the next three weeks for this service. Check the dentists' schedules or propose another date.</div>
      <?php endif; ?>

      <form method="post" action="<?= url('requests/allocate/' . $a['appointment_id']) ?>" id="allocate-form">
        <?= csrf_field() ?>
        <div class="form-row">
          <div class="form-group col-md-5"><label>Dentist *</label>
            <select name="dentist_id" class="form-control" required>
              <option value="">Choose</option>
              <?php foreach ($dentists as $d): ?><option value="<?= (int) $d['staff_id'] ?>"<?= selected(old('dentist_id', $a['dentist_id']), $d['staff_id']) ?>><?= e($d['user_names']) ?> (<?= (int) $d['bookings'] ?> booked)</option><?php endforeach; ?>
            </select></div>
          <div class="form-group col-md-4"><label>Date *</label><input type="date" name="appointment_date" class="form-control" required min="<?= date('Y-m-d') ?>" value="<?= e(old('appointment_date', $date)) ?>"></div>
          <div class="form-group col-md-3"><label>Time *</label><input type="time" name="appointment_time" class="form-control" required step="300" value="<?= e(substr(old('appointment_time', $defaultTime), 0, 5)) ?>"></div>
        </div>
        <div class="form-group"><label>Note for the patient (optional)</label><input name="admin_note" class="form-control" value="<?= e(old('admin_note')) ?>" placeholder="e.g. please arrive 10 minutes early"></div>
        <div class="form-group"><label>Override reason <small class="text-muted">(only needed if the system warns about the dentist's schedule; it is logged)</small></label>
          <input name="override_reason" class="form-control" value="<?= e(old('override_reason')) ?>"></div>
        <button class="btn btn-primary btn-lg"><i class="typcn typcn-tick"></i> <?= $a['status'] === 'confirmed' ? 'Save change' : 'Confirm and allocate' ?></button>
      </form>
    </div></div>
    <?php endif; ?>

    <div class="row">
      <?php if ($canAllocate && !$final): ?>
      <div class="col-md-6 grid-margin">
        <div class="card h-100"><div class="card-body">
          <h4 class="card-title">Propose another time</h4>
          <form method="post" action="<?= url('requests/propose/' . $a['appointment_id']) ?>">
            <?= csrf_field() ?>
            <select name="dentist_id" class="form-control mb-2" required>
              <option value="">Dentist</option>
              <?php foreach ($dentists as $d): ?><option value="<?= (int) $d['staff_id'] ?>"<?= selected($a['dentist_id'], $d['staff_id']) ?>><?= e($d['user_names']) ?></option><?php endforeach; ?>
            </select>
            <div class="form-row"><div class="col-7 mb-2"><input type="date" name="proposed_date" class="form-control" min="<?= date('Y-m-d') ?>" required value="<?= e($date) ?>"></div>
              <div class="col-5 mb-2"><input type="time" name="proposed_time" class="form-control" step="300" required value="<?= e(substr($defaultTime, 0, 5)) ?>"></div></div>
            <textarea name="message" rows="2" class="form-control mb-2" placeholder="Message to the patient"></textarea>
            <button class="btn btn-info btn-sm">Propose to the patient</button>
          </form>
        </div></div>
      </div>
      <div class="col-md-6 grid-margin">
        <div class="card h-100"><div class="card-body">
          <h4 class="card-title">Ask the patient for information</h4>
          <form method="post" action="<?= url('requests/ask/' . $a['appointment_id']) ?>">
            <?= csrf_field() ?>
            <textarea name="message" rows="3" class="form-control mb-2" required placeholder="Your question (status does not change)"></textarea>
            <button class="btn btn-outline-primary btn-sm">Send message</button>
          </form>
        </div></div>
      </div>
      <?php endif; ?>

      <?php if ($a['status'] === 'confirmed' && $canManage): ?>
      <div class="col-md-6 grid-margin">
        <div class="card h-100"><div class="card-body">
          <h4 class="card-title">After the visit</h4>
          <form method="post" action="<?= url('appointments/complete/' . $a['appointment_id']) ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-success btn-sm">Mark completed</button></form>
          <form method="post" action="<?= url('appointments/noshow/' . $a['appointment_id']) ?>" class="d-inline" data-confirm="Mark this patient as a no-show?"><?= csrf_field() ?><button class="btn btn-outline-danger btn-sm">Mark no-show</button></form>
        </div></div>
      </div>
      <?php endif; ?>

      <?php if (!$final): ?>
      <div class="col-md-6 grid-margin">
        <div class="card h-100"><div class="card-body">
          <h4 class="card-title text-danger"><?= $a['status'] === 'pending' ? 'Decline the request' : 'Cancel the appointment' ?></h4>
          <form method="post" action="<?= url('requests/decline/' . $a['appointment_id']) ?>" data-confirm="Cancel and notify the patient?">
            <?= csrf_field() ?>
            <textarea name="reason" rows="2" class="form-control mb-2" required placeholder="Reason (shown to the patient) *"></textarea>
            <button class="btn btn-danger btn-sm"><?= $a['status'] === 'pending' ? 'Decline' : 'Cancel appointment' ?></button>
          </form>
        </div></div>
      </div>
      <?php endif; ?>

      <?php if ($final && Auth::is(Auth::ADMIN)): ?>
      <div class="col-md-12 grid-margin">
        <div class="card"><div class="card-body">
          <h4 class="card-title">Correct the final status</h4>
          <p class="text-muted small">Completed, cancelled and no-show are final. Correct them only for a mistake; your reason is written to the audit log.</p>
          <form method="post" action="<?= url('appointments/correct/' . $a['appointment_id']) ?>" class="form-row">
            <?= csrf_field() ?>
            <div class="col-md-3 mb-2"><select name="status" class="form-control">
              <?php foreach (['confirmed', 'completed', 'cancelled', 'no_show'] as $s): if ($s === $a['status']) continue; ?><option value="<?= $s ?>"><?= e(status_label($s)) ?></option><?php endforeach; ?>
            </select></div>
            <div class="col-md-7 mb-2"><input name="reason" class="form-control" required placeholder="Reason for the correction *"></div>
            <div class="col-md-2 mb-2"><button class="btn btn-warning btn-block">Correct</button></div>
          </form>
        </div></div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<script>
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-slot]');
    if (!b) return;
    var s = JSON.parse(b.getAttribute('data-slot')), f = document.getElementById('allocate-form');
    f.dentist_id.value = s.staff_id; f.appointment_date.value = s.date; f.appointment_time.value = s.time;
    f.scrollIntoView({ behavior: 'smooth', block: 'center' });
  });
</script>
