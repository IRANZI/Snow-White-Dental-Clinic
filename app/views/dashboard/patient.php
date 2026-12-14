<div class="page-head-row">
  <h3>Hello, <?= e($user['user_names']) ?></h3>
  <a href="<?= url('portal/book') ?>" class="btn btn-book-app btn-lg"><i class="typcn typcn-calendar-outline"></i> Book Appointment</a>
</div>

<?php if (!$user['email_verified']): ?>
  <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between">
    <span>Your email address (<?= e($user['user_email']) ?>) is not confirmed. You can still request appointments; the clinic may call you at the phone number on your account.</span>
    <form method="post" action="<?= url('auth/resend') ?>" class="m-0"><?= csrf_field() ?><button class="btn btn-sm btn-warning">Resend confirmation link</button></form>
  </div>
<?php endif; ?>

<div class="row">
  <div class="col-lg-8 grid-margin stretch-card">
    <div class="card"><div class="card-body">
      <h4 class="card-title">My upcoming visits and requests</h4>
      <?php if (!$upcoming): ?>
        <p class="text-muted">You have no open request. Use <strong>Book Appointment</strong> to ask for a visit.</p>
      <?php endif; ?>
      <?php foreach ($upcoming as $a): ?>
        <div class="border rounded p-3 mb-3">
          <div class="d-flex justify-content-between flex-wrap">
            <strong><?= e($a['service_name']) ?></strong> <?= status_badge($a['status'], 'patient') ?>
          </div>
          <?php if ($a['status'] === 'confirmed'): ?>
            <div class="mt-2">With <strong><?= e($a['dentist_name']) ?></strong> on <strong><?= fmt_date($a['appointment_date'], 'l d M Y') ?></strong> at <strong><?= fmt_time($a['appointment_time']) ?></strong>
              <?php $days = (int) floor((strtotime($a['appointment_date']) - strtotime('today')) / 86400); ?>
              <span class="badge badge-light ml-1"><?= $days === 0 ? 'Today' : ($days === 1 ? 'Tomorrow' : "in $days days") ?></span></div>
          <?php elseif ($a['status'] === 'reschedule_requested' && $a['proposed_date']): ?>
            <div class="mt-2">The clinic proposes <strong><?= fmt_date($a['proposed_date'], 'l d M Y') ?> at <?= fmt_time($a['proposed_time']) ?></strong>.
              <a href="<?= url('portal/appointments') ?>">Answer</a></div>
          <?php else: ?>
            <div class="mt-2 text-muted">Preferred: <?= fmt_date($a['requested_date']) ?> (<?= e(window_label($a['preferred_window'])) ?>). The clinic will review and notify you.</div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      <a href="<?= url('portal/appointments') ?>">See all my appointments</a>
    </div></div>
  </div>
  <div class="col-lg-4 grid-margin stretch-card">
    <div class="card"><div class="card-body">
      <h4 class="card-title">My details</h4>
      <p class="mb-1"><strong>Patient number:</strong> <?= e($patient['patient_no']) ?></p>
      <p class="mb-1"><strong>Allergies:</strong> <?= e($patient['allergies'] ?: 'None recorded') ?></p>
      <p class="mb-3"><strong>Conditions:</strong> <?= e($patient['medical_conditions'] ?: 'None recorded') ?></p>
      <a href="<?= url('profile') ?>" class="btn btn-outline-primary btn-sm">Update my profile</a>
      <hr>
      <p class="mb-1"><strong>Urgent problem?</strong></p>
      <p>Call the clinic: <a href="<?= e(tel_href(setting('phone'))) ?>"><?= e(setting('phone')) ?></a></p>
    </div></div>
  </div>
</div>
