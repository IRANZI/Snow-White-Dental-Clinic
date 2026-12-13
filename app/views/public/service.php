<section class="page-hero"><div class="container"><h1><?= e($service['service_name']) ?></h1></div></section>
<section class="section">
  <div class="container">
    <div class="row align-items-center">
      <div class="col-lg-6 mb-4">
        <img src="<?= e(asset($service['image'] ?: 'uploads/site/about.svg')) ?>" alt="<?= e($service['service_name']) ?>" class="service-photo">
      </div>
      <div class="col-lg-6 mb-4">
        <h2 class="section-title text-lg-left"><?= e($service['service_name']) ?></h2>
        <p class="lead"><?= nl2br(e($service['description'])) ?></p>
        <p class="text-muted"><i class="typcn typcn-time"></i> A typical visit takes about <?= (int) $service['duration_min'] ?> minutes.</p>
        <?php if ($dentists): ?>
          <h3 class="mt-4">Dentists for this service</h3>
          <ul class="pl-3"><?php foreach ($dentists as $d): ?><li><?= e($d['user_names']) ?><?= $d['specialisation'] ? ' - ' . e($d['specialisation']) : '' ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
        <a href="<?= url('book/' . $service['service_id']) ?>" class="btn-book btn-book-lg mt-3"><i class="typcn typcn-calendar-outline"></i> Book this service</a>
        <p class="small text-muted mt-3">You do not choose a dentist: the clinic reviews your request and books you with the dentist best suited to your treatment.</p>
      </div>
    </div>
    <?php if ($cases): ?>
      <div class="mt-4">
        <span class="eyebrow">Our work</span>
        <h2 class="section-title">Cases we treated: <?= e($service['service_name']) ?></h2>
        <p class="section-sub">Real results from <?= e(clinic_name()) ?>, shared with our patients' permission.</p>
        <div class="row justify-content-center">
          <?php foreach ($cases as $c): ?>
            <div class="col-md-6 col-lg-4 mb-4"><?php require APP . '/views/partials/service_case.php'; ?></div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
