<?php $coords = setting('latitude', '-1.9539167') . ',' . setting('longitude', '30.1133056'); ?>
<section class="page-hero"><div class="container"><h1>Contact Us</h1></div></section>

<section class="section pb-0" id="location">
  <div class="container">
    <h2 class="section-title">Find us</h2>
    <p class="section-sub">Find our Remera location on the map, then call or message us if you need help getting here.</p>
    <div class="row">
      <div class="col-lg-7 mb-4">
        <figure class="location-photo mb-0">
          <a href="<?= e(map_href()) ?>" target="_blank" rel="noopener" title="Open our location in Google Maps"><img src="<?= e(asset(clinic_image('location_image', clinic_image('about_image', 'uploads/site/clinic-about.jpg')))) ?>" alt="Example of modern dental care" loading="lazy" decoding="async"></a>
          <figcaption><i class="typcn typcn-location"></i> Our Remera location - <?= address_link() ?></figcaption>
        </figure>
      </div>
      <div class="col-lg-5 mb-4 d-flex flex-column">
        <?php $mapClass = 'flex-grow-1'; $mapStyle = 'min-height:300px'; require APP . '/views/partials/map.php'; ?>
        <a class="btn btn-primary btn-lg mt-3" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination=<?= e($coords) ?>">
          <i class="typcn typcn-directions"></i> Get Directions</a>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row">
      <div class="col-lg-5 mb-4 info-list">
        <h2 class="section-title text-lg-left">Get in touch</h2>
        <p><i class="typcn typcn-location-outline"></i><?= address_link() ?></p>
        <p><i class="typcn typcn-phone-outline"></i><a href="<?= e(tel_href(setting('phone'))) ?>"><?= e(setting('phone')) ?></a></p>
        <p><i class="typcn typcn-mail"></i><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></p>
        <?php foreach (lines(setting('hours_text')) as $l): ?><p class="mb-1"><i class="typcn typcn-time"></i><?= e($l) ?></p><?php endforeach; ?>
        <h3 class="mt-4">Follow us</h3>
        <?php require APP . '/views/partials/social.php'; ?>
        <div class="mt-4"><a href="<?= url('book') ?>" class="btn-book"><i class="typcn typcn-calendar-outline"></i> Book Appointment</a></div>
      </div>
      <div class="col-lg-7 mb-4">
        <div class="auth-card mt-0">
          <h1>Send us a message</h1>
          <p class="text-center text-muted">For urgent dental problems, please call <a href="<?= e(tel_href(setting('phone'))) ?>"><?= e(setting('phone')) ?></a>.</p>
          <form method="post" action="<?= url('contact') ?>">
            <?= csrf_field() ?>
            <input type="text" name="website" value="" style="display:none" tabindex="-1" autocomplete="off">
            <div class="form-group"><label for="c-name">Full name</label><input id="c-name" name="full_name" class="form-control" required value="<?= e(old('full_name')) ?>"></div>
            <div class="form-row">
              <div class="form-group col-md-6"><label for="c-email">Email</label><input id="c-email" type="email" name="email" class="form-control" required value="<?= e(old('email')) ?>"></div>
              <div class="form-group col-md-6"><label for="c-phone">Phone (optional)</label><input id="c-phone" name="phone" class="form-control" value="<?= e(old('phone')) ?>"></div>
            </div>
            <div class="form-group"><label for="c-msg">Message</label><textarea id="c-msg" name="message" rows="5" class="form-control" required><?= e(old('message')) ?></textarea></div>
            <button class="btn btn-primary btn-lg btn-block">Send message</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>
