<div class="page-head-row"><h3>Book Appointment</h3></div>
<?php if (!$user['email_verified']): ?>
  <div class="alert alert-warning">Your email address is not confirmed, but you can still send an appointment request. The clinic may call you at the phone number on your account. You can ask the clinic to verify your email if you cannot receive the confirmation link.</div>
<?php endif; ?>
<?php if ($open >= MAX_OPEN_REQUESTS): ?>
  <div class="alert alert-warning">You already have <?= (int) $open ?> open requests or appointments, the maximum. Please wait until one is completed.</div>
<?php endif; ?>
<div class="row">
  <div class="col-lg-8 grid-margin">
    <div class="card"><div class="card-body">
      <?php require APP . '/views/partials/request_form.php'; ?>
    </div></div>
  </div>
  <div class="col-lg-4 grid-margin">
    <div class="card"><div class="card-body">
      <h4 class="card-title">How it works</h4>
      <ol class="pl-3">
        <li class="mb-2">Send your request with the service and the day you prefer.</li>
        <li class="mb-2">The clinic reviews it and books you with the dentist best suited to your treatment.</li>
        <li class="mb-2">You are notified with the dentist's name, date and time.</li>
      </ol>
      <p class="mb-0">Urgent problem? Call <a href="<?= e(tel_href(setting('phone'))) ?>"><?= e(setting('phone')) ?></a>.</p>
    </div></div>
  </div>
</div>
