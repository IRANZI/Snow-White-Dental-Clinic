<?php
// Social links from Website Content; only the ones the clinic filled in are shown
$social = [
    'facebook'  => ['Facebook', '<i class="fa fa-facebook"></i>'],
    'instagram' => ['Instagram', '<i class="fa fa-instagram"></i>'],
    'x'         => ['X', '<svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M18.2 2.3h3.4l-7.4 8.4 8.7 11.5h-6.8l-5.3-7-6.1 7H1.3l7.9-9L.9 2.3h7l4.8 6.4 5.5-6.4zm-1.2 17.9h1.9L7.1 4.2H5.1l11.9 16z"/></svg>'],
    'youtube'   => ['YouTube', '<i class="fa fa-youtube-play"></i>'],
    'tiktok'    => ['TikTok', '<svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M16.6 5.8A4.3 4.3 0 0 1 15.5 3h-3.1v12.4a2.6 2.6 0 1 1-2.6-2.6c.3 0 .5 0 .8.1V9.7a5.7 5.7 0 1 0 4.9 5.7V9.1a7.3 7.3 0 0 0 4.3 1.4V7.4a4.3 4.3 0 0 1-3.2-1.6z"/></svg>'],
];
$wa = preg_replace('/\D+/', '', setting('whatsapp') ?: setting('phone') ?: '250792282561');
?>
<div class="social-links">
  <?php foreach ($social as $key => [$label, $icon]): if (setting($key) === '') continue; ?>
    <a href="<?= e(setting($key)) ?>" target="_blank" rel="noopener" aria-label="<?= e($label) ?>" title="<?= e($label) ?>"><?= $icon ?></a>
  <?php endforeach; ?>
  <?php if ($wa): ?>
    <a href="https://wa.me/<?= e($wa) ?>" class="social-whatsapp" target="_blank" rel="noopener" aria-label="WhatsApp" title="WhatsApp"><i class="fa fa-whatsapp"></i></a>
  <?php endif; ?>
</div>
