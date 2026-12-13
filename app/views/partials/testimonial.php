<?php // One published feedback card (home and Testimonials pages). Expects $t. ?>
<figure class="testimonial-card">
  <?php if ($t['rating']): ?><div class="stars" aria-label="<?= (int) $t['rating'] ?> out of 5 stars"><?= str_repeat('★', (int) $t['rating']) ?><span><?= str_repeat('★', 5 - (int) $t['rating']) ?></span></div><?php endif; ?>
  <blockquote><?= nl2br(e($t['message'])) ?></blockquote>
  <figcaption>
    <span class="t-avatar"><?= e(mb_strtoupper(mb_substr($t['full_name'], 0, 1))) ?></span>
    <span><strong><?= e($t['full_name']) ?></strong><?php if ($t['service_name']): ?><small><?= e($t['service_name']) ?></small><?php endif; ?></span>
  </figcaption>
</figure>
