<div class="page-head-row">
  <h3>My Appointments</h3>
  <a href="<?= url('portal/book') ?>" class="btn btn-book-app"><i class="typcn typcn-plus"></i> Book Appointment</a>
</div>
<?php if (!$rows): ?>
  <div class="card"><div class="card-body text-muted">You have not requested any appointment yet.</div></div>
<?php endif; ?>
<?php foreach ($rows as $a): ?>
  <div class="card mb-3" id="a<?= (int) $a['appointment_id'] ?>"><div class="card-body">
    <div class="d-flex justify-content-between flex-wrap mb-2">
      <h4 class="card-title mb-0"><?= e($a['service_name']) ?><?= $a['for_dependant_name'] ? ' <small class="text-muted">for ' . e($a['for_dependant_name']) . '</small>' : '' ?></h4>
      <?= status_badge($a['status'], 'patient') ?>
    </div>
    <div class="row">
      <div class="col-md-6">
        <?php if ($a['appointment_date'] && in_array($a['status'], ['confirmed', 'completed', 'no_show', 'reschedule_requested'], true)): ?>
          <p class="mb-1"><strong>Dentist:</strong> <?= e($a['dentist_name']) ?></p>
          <p class="mb-1"><strong>Date and time:</strong> <?= fmt_date($a['appointment_date'], 'l d M Y') ?> at <?= fmt_time($a['appointment_time']) ?></p>
        <?php endif; ?>
        <p class="mb-1 text-muted"><strong>You asked for:</strong> <?= fmt_date($a['requested_date']) ?>, <?= e(window_label($a['preferred_window'])) ?><?= $a['alternative_date'] ? ' (or ' . fmt_date($a['alternative_date']) . ')' : '' ?></p>
        <?php if ($a['status'] === 'cancelled' && $a['cancel_reason']): ?><p class="mb-1"><strong>Reason:</strong> <?= e($a['cancel_reason']) ?></p><?php endif; ?>
        <?php if ($a['status'] === 'pending'): ?><p class="mb-1 text-muted">The clinic will review your request and notify you.</p><?php endif; ?>
      </div>
      <div class="col-md-6">
        <?php if ($a['status'] === 'reschedule_requested'): ?>
          <?php if ($a['proposed_date']): ?>
            <div class="alert alert-info mb-2">The clinic proposes <strong><?= fmt_date($a['proposed_date'], 'l d M Y') ?> at <?= fmt_time($a['proposed_time']) ?></strong>
              <?= $a['reschedule_reason'] ? '<br><small>' . e($a['reschedule_reason']) . '</small>' : '' ?></div>
            <form method="post" action="<?= url('portal/accept/' . $a['appointment_id']) ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-success btn-sm">Accept this time</button></form>
            <a href="<?= url('messages') ?>" class="btn btn-outline-primary btn-sm">Suggest another time</a>
          <?php else: ?>
            <p class="text-muted">Your visit needs a new time. The clinic will propose one shortly.</p>
          <?php endif; ?>
        <?php endif; ?>
        <?php if ($a['status'] === 'confirmed'): ?>
          <form method="post" action="<?= url('portal/reschedule/' . $a['appointment_id']) ?>" class="mb-2">
            <?= csrf_field() ?>
            <div class="input-group input-group-sm">
              <input name="reason" class="form-control" placeholder="Why, and when would suit you better?" required>
              <div class="input-group-append"><button class="btn btn-outline-primary">Ask to reschedule</button></div>
            </div>
          </form>
        <?php endif; ?>
        <?php if (Appointment::patientCanCancel($a)): ?>
          <form method="post" action="<?= url('portal/cancel/' . $a['appointment_id']) ?>" data-confirm="Cancel this <?= $a['status'] === 'pending' ? 'request' : 'appointment' ?>?">
            <?= csrf_field() ?><button class="btn btn-outline-danger btn-sm">Cancel</button>
          </form>
        <?php elseif ($a['status'] === 'confirmed'): ?>
          <p class="small text-muted">Less than <?= CANCEL_WINDOW_HOURS ?> hours before your visit: to cancel, please call <a href="<?= e(tel_href(setting('phone'))) ?>"><?= e(setting('phone')) ?></a>.</p>
        <?php endif; ?>
      </div>
    </div>
  </div></div>
<?php endforeach; ?>
