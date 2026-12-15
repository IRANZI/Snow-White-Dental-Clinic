<?php
$why = array_map(fn($l) => array_pad(explode('|', $l, 2), 2, ''), lines(setting('why_choose_us')));
$whyIcons = ['typcn-user-outline', 'typcn-heart-outline', 'typcn-lightbulb', 'typcn-messages', 'typcn-star-outline', 'typcn-tick-outline'];
$hours = lines(setting('hours_text'));
$heroImage = clinic_image('about_image', 'uploads/site/clinic-about.jpg');
$aboutImage = clinic_image('hero_image', 'uploads/site/clinic-hero.jpg');
$locationImage = clinic_image('location_image', clinic_image('about_image', 'uploads/site/clinic-about.jpg'));
?>
<section class="hero" style="background-image:url('<?= e(asset($heroImage)) ?>')">
  <div class="container">
    <p class="hero-name"><?= e(clinic_name()) ?></p>
    <div class="hero-marquee">
      <h1 class="hero-tagline" aria-label="<?= e(setting('tagline')) ?>">
        <?php foreach (preg_split('/\s+/', trim(setting('tagline'))) as $i => $word): ?><span class="w" style="--i:<?= $i ?>" aria-hidden="true"><?= e($word) ?></span> <?php endforeach; ?>
      </h1>
      <p class="hero-text"><?= e(setting('hero_text')) ?></p>
    </div>
    <div class="d-flex flex-wrap align-items-center" style="gap:14px">
      <a href="<?= url('book') ?>" class="btn-book btn-book-light btn-book-lg"><i class="typcn typcn-calendar-outline"></i> Book Appointment</a>
      <a href="<?= e(tel_href(setting('phone'))) ?>" class="btn-ghost-light"><i class="typcn typcn-phone-outline"></i> <?= e(setting('phone')) ?></a>
    </div>
  </div>
</section>

<?php if ($posts): ?>
<section class="updates-wrap" id="updates">
  <div class="container">
    <div class="updates-box">
      <div class="updates-head">
        <span class="updates-badge"><i class="typcn typcn-bell"></i> Latest updates</span>
        <a href="<?= url('news') ?>" class="updates-all">All announcements <i class="typcn typcn-arrow-right"></i></a>
      </div>
      <div class="row">
        <?php foreach ($posts as $p): ?>
          <div class="col-md-<?= 12 / count($posts) ?> mb-3 mb-md-0">
            <a href="<?= url('news/' . $p['post_id']) ?>" class="update-item">
              <?php if ($p['image']): ?><img src="<?= e(asset($p['image'])) ?>" alt="" loading="lazy"><?php endif; ?>
              <span class="update-date"><?= fmt_date($p['created_at']) ?></span>
              <strong><?= e($p['title']) ?></strong>
              <span class="update-text"><?= e(mb_strimwidth(preg_replace('/\s+/', ' ', $p['body']), 0, 140, '…')) ?></span>
            </a>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section" id="about">
  <div class="container">
    <span class="eyebrow">About us</span>
    <h2 class="section-title"><?= e(setting('about_title', 'About our clinic')) ?></h2>
    <p class="section-sub">Complete dental care for adults and children, in the heart of Remera, Kigali.</p>
    <div class="about-panel">
      <div class="row align-items-stretch">
        <div class="col-lg-5">
          <div class="about-photo">
            <img src="<?= e(asset($aboutImage)) ?>" alt="Modern dental care and smiling patients" loading="lazy" decoding="async">
            <div class="about-badge"><?= e(setting('tagline')) ?><small><?= e($hours[0] ?? '') ?></small></div>
          </div>
        </div>
        <div class="col-lg-7">
          <div class="about-body">
            <h3>Gentle, modern care for the whole family</h3>
            <p class="lead"><?= nl2br(e(setting('about_text'))) ?></p>
            <ul class="check-list">
              <li><i class="typcn typcn-tick"></i> Licensed, experienced dentists</li>
              <li><i class="typcn typcn-tick"></i> Children welcome (pediatric care)</li>
              <li><i class="typcn typcn-tick"></i> Strict hygiene and sterile equipment</li>
              <li><i class="typcn typcn-tick"></i> Online requests, confirmed by the clinic</li>
            </ul>
            <div class="fact-row">
              <div class="fact"><strong><?= count($services) ?></strong><span>dental services</span></div>
              <div class="fact"><strong>24/7</strong><span>open every day and night</span></div>
              <a class="fact fact-link" href="<?= e(map_href()) ?>" target="_blank" rel="noopener" title="Open in Google Maps"><strong>Remera</strong><span><i class="typcn typcn-location"></i> KG 17 Ave, Kigali - map</span></a>
            </div>
            <div class="d-flex flex-wrap" style="gap:12px">
              <a href="<?= url('book') ?>" class="btn-book"><i class="typcn typcn-calendar-outline"></i> Book Appointment</a>
              <a href="<?= url('clinic') ?>" class="btn btn-outline-primary btn-lg" style="border-radius:40px;font-size:16px">Visit our clinic page</a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section section-alt" id="services">
  <div class="container">
    <span class="eyebrow">What we do</span>
    <h2 class="section-title">Our Services</h2>
    <p class="section-sub">Complete dental care for the whole family, from children's first visits to crowns and implants.</p>
    <figure class="services-overview">
      <img src="<?= e(asset('uploads/site/treatments-overview.jpg')) ?>" alt="An illustrated overview of restorative, conservative, pediatric, cosmetic, orthodontic, endodontic, prosthodontic and periodontal dentistry" loading="lazy" decoding="async" width="1536" height="1024">
      <figcaption>Explore the range of care available for every stage of life.</figcaption>
    </figure>
    <div class="row services-grid">
      <?php foreach ($services as $i => $s): ?>
        <div class="col-sm-6 col-lg-3 mb-4"><?php $n = $i + 1; require APP . '/views/partials/service_card.php'; ?></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section-navy" id="why">
  <div class="container">
    <span class="eyebrow">Why us</span>
    <h2 class="section-title">Why patients choose us</h2>
    <p class="section-sub">Your comfort and safety guide everything we do.</p>
    <div class="row">
      <?php foreach ($why as $i => [$head, $text]): ?>
        <div class="col-sm-6 col-lg-3 mb-4">
          <div class="why-card">
            <span class="num"><?= sprintf('%02d', $i + 1) ?></span>
            <div class="icon"><i class="typcn <?= $whyIcons[$i % count($whyIcons)] ?>"></i></div>
            <h3><?= e($head) ?></h3>
            <p><?= e($text) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section" id="mission">
  <div class="container">
    <span class="eyebrow">Who we are</span>
    <h2 class="section-title">Our Mission, Vision and Values</h2>
    <div class="row mt-4">
      <div class="col-md-4 mb-4"><div class="mvv-card"><div class="icon"><i class="typcn typcn-flag-outline"></i></div><h3>Our Mission</h3><p class="mvv-statement mb-0"><?= e(setting('mission')) ?></p></div></div>
      <div class="col-md-4 mb-4"><div class="mvv-card"><div class="icon"><i class="typcn typcn-eye-outline"></i></div><h3>Our Vision</h3><p class="mvv-statement mb-0"><?= e(setting('vision')) ?></p></div></div>
      <div class="col-md-4 mb-4"><div class="mvv-card"><div class="icon"><i class="typcn typcn-heart-outline"></i></div><h3>Our Values</h3>
        <ul class="mvv-values">
          <?php foreach (lines(setting('values')) as $v): $parts = explode(':', $v, 2); ?>
            <li><?php if (count($parts) === 2): ?><strong><?= e(trim($parts[0])) ?></strong>: <?= e(trim($parts[1])) ?><?php else: ?><?= e($v) ?><?php endif; ?></li>
          <?php endforeach; ?>
        </ul>
      </div></div>
    </div>
  </div>
</section>

<section class="section" id="testimonials">
  <div class="container">
    <span class="eyebrow">Testimonials</span>
    <h2 class="section-title">What our patients say</h2>
    <p class="section-sub">Real feedback from people we have treated. Visited us? We would love to hear from you.</p>
    <?php if ($testimonials): ?>
      <div class="row">
        <?php foreach ($testimonials as $t): ?>
          <div class="col-md-6 col-lg-4 mb-4"><?php require APP . '/views/partials/testimonial.php'; ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <div class="text-center">
      <a href="<?= url('testimonials#feedback') ?>" class="btn-book"><i class="typcn typcn-messages"></i> Share your feedback</a>
    </div>
  </div>
</section>

<section class="cta-wrap">
  <div class="container">
    <div class="cta-banner" style="background-image:url('<?= e(asset($locationImage)) ?>')">
      <div class="row align-items-center">
        <div class="col-lg-7 mb-4 mb-lg-0">
          <h2>Ready for a healthier smile?</h2>
          <p>Send your request in two minutes. The clinic reviews it and confirms your dentist, date and time by email.</p>
          <div class="cta-actions">
            <a href="<?= url('book') ?>" class="btn-book btn-book-light btn-book-lg"><i class="typcn typcn-calendar-outline"></i> Book Appointment</a>
            <a href="<?= e(tel_href(setting('phone'))) ?>" class="btn-ghost-light"><i class="typcn typcn-phone-outline"></i> Call <?= e(setting('phone')) ?></a>
          </div>
        </div>
        <div class="col-lg-5">
          <ul class="cta-points">
            <li><i class="typcn typcn-location-outline"></i> <?= address_link() ?></li>
            <?php foreach ($hours as $h): ?><li><i class="typcn typcn-time"></i> <?= e($h) ?></li><?php endforeach; ?>
            <li><i class="typcn typcn-mail"></i> <?= e(setting('email')) ?></li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>
