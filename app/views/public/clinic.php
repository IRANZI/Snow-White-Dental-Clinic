<?php
$lat = setting('latitude', '-1.9539167');
$lng = setting('longitude', '30.1133056');
?>
<section class="page-hero"><div class="container"><h1><?= e(clinic_name()) ?></h1></div></section>
<section class="section">
  <div class="container">
    <h2 class="section-title">Find us</h2>
    <p class="section-sub">One clinic, in the heart of Remera.</p>
    <div class="row">
      <div class="col-lg-7 mb-4">
        <?php require APP . '/views/partials/map.php'; ?>
      </div>
      <div class="col-lg-5 mb-4 info-list">
        <h3>Address</h3>
        <p><i class="typcn typcn-location-outline"></i><?= address_link() ?></p>
        <a class="btn btn-primary mb-4" target="_blank" rel="noopener"
           href="https://www.google.com/maps/dir/?api=1&destination=<?= e($lat . ',' . $lng) ?>"><i class="typcn typcn-directions"></i> Get Directions</a>
        <a class="btn btn-outline-primary mb-4" target="_blank" rel="noopener" href="<?= e(map_href()) ?>"><i class="typcn typcn-location"></i> Open in Google Maps</a>
        <h3>Opening hours</h3>
        <?php foreach (lines(setting('hours_text')) as $l): ?><p class="mb-1"><i class="typcn typcn-time"></i><?= e($l) ?></p><?php endforeach; ?>
        <h3 class="mt-4">Contact</h3>
        <p><i class="typcn typcn-phone-outline"></i><a href="<?= e(tel_href(setting('phone'))) ?>"><?= e(setting('phone')) ?></a></p>
        <p><i class="typcn typcn-mail"></i><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></p>
        <a href="<?= url('book') ?>" class="btn-book mt-2"><i class="typcn typcn-calendar-outline"></i> Book Appointment</a>
      </div>
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <h2 class="section-title">Our clinic</h2>
    <p class="section-sub">See Snow White Dental Clinic in Remera, Kigali, and the care available at our clinic.</p>
    <div class="row gallery">
      <div class="col-sm-6 col-lg-4 mb-4"><figure>
        <img class="clinic-exterior" src="<?= e(asset('uploads/site/clinic-exterior.jpg')) ?>" alt="Exterior of Snow White Dental Clinic in Remera, Kigali" loading="lazy" decoding="async" width="1152" height="1536">
        <figcaption>Snow White Dental Clinic, Remera</figcaption>
      </figure></div>
      <?php if (!$gallery): ?>
        <div class="col-md-6 mb-4"><figure><img src="<?= e(asset(clinic_image('about_image', 'uploads/site/clinic-about.jpg'))) ?>" alt="Illustrated modern dental care and smiling patients" loading="lazy" decoding="async"><figcaption>Modern dental care</figcaption></figure></div>
        <div class="col-md-6 mb-4"><figure><img src="<?= e(asset(clinic_image('hero_image', 'uploads/site/clinic-hero.jpg'))) ?>" alt="A patient receiving a dental checkup" loading="lazy" decoding="async"><figcaption>Gentle dental checkups</figcaption></figure></div>
      <?php endif; ?>
      <?php foreach ($gallery as $g): $type = $g['media_type'] ?? 'image'; ?>
        <div class="col-sm-6 col-lg-4 mb-4"><figure>
          <?php if ($type === 'video'): ?>
            <video src="<?= e(asset($g['file_path'])) ?>" controls playsinline preload="metadata"></video>
          <?php elseif ($type === 'youtube'): ?>
            <div class="video-embed"><iframe src="https://www.youtube-nocookie.com/embed/<?= e($g['file_path']) ?>" title="<?= e($g['caption'] ?: clinic_name()) ?>" loading="lazy"
              allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div>
          <?php else: ?>
            <a href="<?= e(asset($g['file_path'])) ?>" target="_blank" rel="noopener"><img src="<?= e(asset($g['file_path'])) ?>" alt="<?= e($g['caption'] ?: clinic_name()) ?>" loading="lazy"></a>
          <?php endif; ?>
          <?php if ($g['caption']): ?><figcaption><?= e($g['caption']) ?></figcaption><?php endif; ?>
        </figure></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
