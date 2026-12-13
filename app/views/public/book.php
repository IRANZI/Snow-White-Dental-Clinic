<?php
$service = $service ?? null;
$bookPath = 'book' . ($service ? '/' . (int) $service['service_id'] : '');
?>
<section class="page-hero">
  <div class="container">
    <h1>Request an Appointment</h1>
    <p class="text-muted">No account is needed. Leave your contact details and the clinic will get in touch.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="auth-card mt-0">
      <h2 class="text-center">Request a call from the clinic</h2>
      <?php if ($service): ?>
        <p class="text-center">Your request is about <strong><?= e($service['service_name']) ?></strong>.</p>
      <?php endif; ?>
      <p class="text-center text-muted">The clinic will contact you to discuss your needs and arrange a date and time. Submitting this form does not confirm an appointment.</p>
      <form method="post" action="<?= url($bookPath) ?>">
        <?= csrf_field() ?>
        <input type="text" name="website" value="" style="display:none" tabindex="-1" autocomplete="off">
        <div class="form-group">
          <label for="book-name">Full name</label>
          <input id="book-name" name="full_name" class="form-control" maxlength="150" autocomplete="name" required value="<?= e(old('full_name')) ?>">
        </div>
        <div class="form-group">
          <label for="book-email">Email address</label>
          <input id="book-email" type="email" name="email" class="form-control" maxlength="150" autocomplete="email" required value="<?= e(old('email')) ?>">
        </div>
        <div class="form-group">
          <label for="book-phone">Telephone</label>
          <input id="book-phone" type="tel" name="phone" class="form-control" maxlength="30" autocomplete="tel" required value="<?= e(old('phone')) ?>">
        </div>
        <button type="submit" class="btn btn-primary btn-lg btn-block">Send appointment request</button>
      </form>
      <p class="text-center mt-3 mb-0">Already have an account? <a href="<?= url('auth/signin') ?>">Sign in</a> to use the full patient booking form.</p>
      <p class="text-center mt-3 mb-0">Need urgent help? Call <a href="<?= e(tel_href(setting('phone'))) ?>"><?= e(setting('phone')) ?></a>.</p>
    </div>
  </div>
</section>
