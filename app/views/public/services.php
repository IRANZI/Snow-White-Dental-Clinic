<section class="section services-section">
  <div class="container">
    <span class="eyebrow">What we do</span>
    <h2 class="section-title">Our Services</h2>
    <p class="section-sub">Eight areas of dental care, delivered by our dentists in Remera, Kigali. Choose a service to request your visit.</p>
    <div class="row services-grid">
      <?php foreach ($services as $i => $s): ?>
        <div class="col-sm-6 col-lg-3 mb-4"><?php $n = $i + 1; require APP . '/views/partials/service_card.php'; ?></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
