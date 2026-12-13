<?php $rating = (int) old('rating', 0); ?>
<section class="page-hero"><div class="container"><h1>Testimonials</h1></div></section>
<section class="section pt-4">
  <div class="container">
    <p class="section-sub">What our patients say about their care at <?= e(clinic_name()) ?>.</p>
    <?php if ($testimonials): ?>
      <div class="row">
        <?php foreach ($testimonials as $t): ?>
          <div class="col-md-6 col-lg-4 mb-4"><?php require APP . '/views/partials/testimonial.php'; ?></div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="text-center text-muted">Be the first to share your experience.</p>
    <?php endif; ?>

    <div class="auth-card" id="feedback">
      <h1>Share your feedback</h1>
      <p class="text-center text-muted">Tell us about your visit or any of our services. The clinic reads every message; some are published on this page with your name.</p>
      <form method="post" action="<?= url('testimonials') ?>">
        <?= csrf_field() ?>
        <input type="text" name="website" value="" style="display:none" tabindex="-1" autocomplete="off">
        <div class="form-row">
          <div class="form-group col-md-6"><label for="f-name">Your name *</label><input id="f-name" name="full_name" class="form-control" required maxlength="150" value="<?= e(old('full_name', $me['user_names'] ?? '')) ?>"></div>
          <div class="form-group col-md-6"><label for="f-email">Email (optional, never shown)</label><input id="f-email" type="email" name="email" class="form-control" value="<?= e(old('email', $me['user_email'] ?? '')) ?>"></div>
        </div>
        <div class="form-row">
          <div class="form-group col-md-6"><label for="f-service">Service (optional)</label>
            <select id="f-service" name="service_id" class="form-control"><option value="">General feedback</option>
              <?php foreach ($services as $s): ?><option value="<?= (int) $s['service_id'] ?>"<?= selected(old('service_id'), $s['service_id']) ?>><?= e($s['service_name']) ?></option><?php endforeach; ?>
            </select></div>
          <div class="form-group col-md-6"><span class="d-block mb-2" style="font-size:15px;font-weight:500">Your rating</span>
            <div class="star-input" role="radiogroup" aria-label="Rating">
              <?php for ($i = 5; $i >= 1; $i--): ?>
                <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>"<?= $rating === $i ? ' checked' : '' ?>><label for="star<?= $i ?>" title="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>">★</label>
              <?php endfor; ?>
            </div></div>
        </div>
        <div class="form-group"><label for="f-msg">Your feedback *</label><textarea id="f-msg" name="message" rows="5" class="form-control" required><?= e(old('message')) ?></textarea></div>
        <button class="btn btn-primary btn-lg btn-block">Send feedback</button>
      </form>
    </div>
  </div>
</section>
