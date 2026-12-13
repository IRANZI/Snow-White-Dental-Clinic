<?php if ($post): ?>
<section class="page-hero"><div class="container"><h1><?= e($post['title']) ?></h1></div></section>
<section class="section pt-4">
  <div class="container" style="max-width:820px">
    <p class="text-center text-muted"><i class="typcn typcn-calendar-outline"></i> <?= fmt_date($post['published_at'] ?: $post['created_at']) ?></p>
    <article class="news-article">
      <?php if ($post['image']): ?><img src="<?= e(asset($post['image'])) ?>" alt="" class="news-image"><?php endif; ?>
      <?php foreach (preg_split('/\n\s*\n/', trim($post['body'])) as $para): ?><p><?= nl2br(e($para)) ?></p><?php endforeach; ?>
    </article>
    <p class="text-center mt-4"><a href="<?= url('news') ?>" class="btn btn-outline-primary">&larr; All announcements</a></p>
  </div>
</section>
<?php else: ?>
<section class="page-hero"><div class="container"><h1>News &amp; Announcements</h1></div></section>
<section class="section pt-4">
  <div class="container">
    <p class="section-sub">Updates from <?= e(clinic_name()) ?>. <a href="#subscribe">Subscribe</a> to get them by email.</p>
    <?php if (!$posts): ?><p class="text-center text-muted">No announcement yet.</p><?php endif; ?>
    <div class="row">
      <?php foreach ($posts as $p): ?>
        <div class="col-md-6 col-lg-4 mb-4">
          <a href="<?= url('news/' . $p['post_id']) ?>" class="update-item update-card">
            <?php if ($p['image']): ?><img src="<?= e(asset($p['image'])) ?>" alt="" loading="lazy"><?php endif; ?>
            <span class="update-date"><?= fmt_date($p['published_at'] ?: $p['created_at']) ?></span>
            <strong><?= e($p['title']) ?></strong>
            <span class="update-text"><?= e(mb_strimwidth(preg_replace('/\s+/', ' ', $p['body']), 0, 180, '…')) ?></span>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
