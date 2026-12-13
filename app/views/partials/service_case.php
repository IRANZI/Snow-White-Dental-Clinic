<?php // One treated case (service page and booking form). Expects $c. ?>
<div class="case-card">
  <div class="case-photos<?= $c['before_image'] && $c['after_image'] ? ' two' : '' ?>">
    <?php foreach (['before_image' => 'Before', 'after_image' => 'After'] as $f => $label): if (!$c[$f]) continue; ?>
      <figure><img src="<?= e(asset($c[$f])) ?>" alt="<?= $label ?>: <?= e($c['title']) ?>" loading="lazy"><figcaption><?= $label ?></figcaption></figure>
    <?php endforeach; ?>
  </div>
  <div class="case-body">
    <strong><?= e($c['title']) ?></strong>
    <?php if ($c['description']): ?><p><?= nl2br(e($c['description'])) ?></p><?php endif; ?>
  </div>
</div>
