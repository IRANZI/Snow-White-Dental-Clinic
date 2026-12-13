<section class="page-hero"><div class="container"><h1>Our Dentists</h1></div></section>
<section class="section">
  <div class="container">
    <p class="section-sub">Licensed dentists who care for adults and children. When you request a visit, the clinic books you with the dentist best suited to your treatment.</p>
    <div class="row justify-content-center">
      <?php if (!$dentists): ?>
        <div class="col-12 text-center text-muted">Our dentist profiles will be published here soon.</div>
      <?php endif; ?>
      <?php foreach ($dentists as $d): ?>
        <div class="col-sm-6 col-lg-4 mb-4">
          <div class="dentist-card">
            <?= avatar($d['user_photo'], $d['user_names'], 120) ?>
            <h3 class="mb-1"><?= e($d['user_names']) ?></h3>
            <p class="text-primary font-weight-bold mb-2"><?= e($d['specialisation']) ?></p>
            <?php if ($d['bio']): ?><p class="text-muted"><?= nl2br(e($d['bio'])) ?></p><?php endif; ?>
            <?php if ($d['services']): ?><p class="small mb-0"><strong>Treats:</strong> <?= e($d['services']) ?></p><?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
