<?php // One service card (home page and Services page). Expects $s (service row) and $n (1-based position). ?>
<div class="service-card">
  <?php $scTone = $n % 2 === 0 ? 'green' : 'cyan'; ?>
  <div class="sc-banner sc-banner-<?= $scTone ?>">
    <span class="sc-icon" aria-hidden="true">
      <svg viewBox="0 0 48 48" focusable="false">
        <path d="M24 7c-3.7 0-5.5 1.7-8.3 1.7C12.8 8.7 9 11.5 9 16.2c0 7.1 4.1 9.8 5.9 15 .9 2.7 1.6 5.3 3.4 5.3 2.4 0 2.7-8.7 5.7-8.7s3.3 8.7 5.7 8.7c1.8 0 2.5-2.6 3.4-5.3 1.8-5.2 5.9-7.9 5.9-15 0-4.7-3.8-7.5-6.7-7.5C29.5 8.7 27.7 7 24 7Z" />
        <path d="M24 11v12" />
      </svg>
    </span>
    <a class="sc-banner-title" href="<?= url('services/' . $s['service_id']) ?>"><?= e($s['service_name']) ?></a>
  </div>
  <a href="<?= url('services/' . $s['service_id']) ?>" class="sc-media" aria-label="View <?= e($s['service_name']) ?>">
    <img src="<?= e(asset(service_photo($s))) ?>" alt="<?= e($s['service_name']) ?>" loading="lazy" decoding="async">
    <span class="sc-num"><?= sprintf('%02d', $n) ?></span>
  </a>
  <div class="body">
    <h3><a href="<?= url('services/' . $s['service_id']) ?>" class="text-reset"><?= e($s['service_name']) ?></a></h3>
    <p><?= e($s['description']) ?></p>
    <div class="sc-actions">
      <a href="<?= url('book/' . $s['service_id']) ?>" class="btn-book"><i class="typcn typcn-calendar-outline"></i> Book</a>
      <a href="<?= url('services/' . $s['service_id']) ?>" class="sc-more">Details <i class="typcn typcn-arrow-right"></i></a>
    </div>
  </div>
</div>
