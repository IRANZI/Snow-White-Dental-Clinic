<?php // One service card (home page and Services page). Expects $s (service row) and $n (1-based position). ?>
<div class="service-card">
  <a href="<?= url('services/' . $s['service_id']) ?>" class="sc-media" aria-label="<?= e($s['service_name']) ?>">
    <img src="<?= e(asset($s['image'] ?: 'uploads/site/about.svg')) ?>" alt="<?= e($s['service_name']) ?>" loading="lazy">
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
