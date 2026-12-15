<?php
$user = Auth::user();
$page = $page ?? null;     // null on pages without a menu item (sign up, sign in...)
$bookUrl = url('book' . (isset($bookService) ? '/' . (int) $bookService : ''));
$nav = ['' => 'Home', 'services' => 'Services', 'clinic' => 'Our Clinic', 'dentists' => 'Our Dentists', 'testimonials' => 'Testimonials', 'contact' => 'Contact'];
$wa = preg_replace('/\D+/', '', setting('whatsapp') ?: setting('phone') ?: '250792282561');
try {
    $partnerRows = DB::all('SELECT * FROM tbl_partners ORDER BY display_order, partner_id');
    $partners = array_values(array_filter($partnerRows, fn($partner) => (int) $partner['is_active'] === 1));
} catch (Throwable $e) {
    $partnerRows = [];
    $partners = [];      // tables not created yet (database update not run)
}
// Use the supplied insurance logos as a starter display until partners are configured.
// If the clinic has records but disables them all, keep the strip empty as requested.
if (!$partnerRows) {
    $partners = [
        ['partner_name' => 'RSSB', 'partner_type' => 'Insurance', 'logo' => 'uploads/partners/rssb.jpg', 'website' => ''],
        ['partner_name' => 'Britam', 'partner_type' => 'Insurance', 'logo' => 'uploads/partners/britam.jpg', 'website' => ''],
        ['partner_name' => 'Eden Care', 'partner_type' => 'Insurance', 'logo' => 'uploads/partners/eden.jpg', 'website' => ''],
    ];
}
// details search engines and Google Maps read about the clinic (schema.org Dentist)
$business = [
    '@context' => 'https://schema.org', '@type' => 'Dentist', 'name' => clinic_name(), 'slogan' => setting('tagline'),
    'url' => Notifier::absolute(''), 'logo' => Notifier::absolute('uploads/avatars/logo.png'), 'image' => Notifier::absolute(clinic_image('about_image', 'uploads/site/clinic-about.jpg')),
    'telephone' => substr(tel_href(setting('phone')), 4), 'email' => setting('email'), 'hasMap' => map_href(),
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => setting('address'), 'addressLocality' => 'Kigali', 'addressCountry' => 'RW'],
    'geo' => ['@type' => 'GeoCoordinates', 'latitude' => (float) setting('latitude', '-1.9539167'), 'longitude' => (float) setting('longitude', '30.1133056')],
    'openingHoursSpecification' => [['@type' => 'OpeningHoursSpecification',
        'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'], 'opens' => '00:00', 'closes' => '23:59']],
    'sameAs' => array_values(array_filter([setting('facebook'), setting('instagram'), setting('x'), setting('youtube'), setting('tiktok')])),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title><?= e(isset($title) ? $title . ' | ' . clinic_name() : clinic_name() . ' | ' . setting('tagline')) ?></title>
  <meta name="description" content="<?= e(clinic_name() . ' - ' . setting('address')) ?>">
  <link rel="stylesheet" href="<?= asset('vendors/typicons.font/font/typicons.css') ?>">
  <link rel="stylesheet" href="<?= asset('vendors/font-awesome/css/font-awesome.min.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/snowwhite/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/public.css') ?>">
  <link rel="icon" href="<?= asset('uploads/avatars/logo.png') ?>">
  <!-- the page hides content until it scrolls into view only when JavaScript runs -->
  <script>document.documentElement.classList.add('js');</script>
  <script src="<?= asset('js/public.js') ?>" defer></script>
  <script type="application/ld+json"><?= json_encode($business, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
</head>
<body class="public">
  <header class="site-header">
    <div class="topbar d-none d-md-block">
      <div class="container d-flex justify-content-between align-items-center">
        <span><i class="typcn typcn-location-outline"></i> <?= address_link() ?></span>
        <span>
          <a href="<?= e(tel_href(setting('phone'))) ?>"><i class="typcn typcn-phone-outline"></i> <?= e(setting('phone')) ?></a>
          <a href="mailto:<?= e(setting('email')) ?>" class="ml-3"><i class="typcn typcn-mail"></i> <?= e(setting('email')) ?></a>
        </span>
      </div>
    </div>
    <nav class="container main-nav">
      <a class="brand" href="<?= url() ?>" aria-label="<?= e(clinic_name()) ?> home">
        <img src="<?= asset('uploads/avatars/logo.png') ?>" alt="<?= e(clinic_name()) ?>">
      </a>
      <button class="nav-toggle d-lg-none" type="button" aria-label="Menu" onclick="document.body.classList.toggle('nav-open')">
        <i class="typcn typcn-th-menu"></i>
      </button>
      <ul class="nav-links">
        <?php foreach ($nav as $link => $label): ?>
          <li><a href="<?= url($link) ?>" class="<?= $page === $link ? 'active' : '' ?>"><?= e($label) ?></a></li>
        <?php endforeach; ?>
        <?php if ($user): ?>
          <li><a href="<?= url('dashboard') ?>" class="btn-outline-brand">My account</a></li>
        <?php else: ?>
          <li><a href="<?= url('auth/signin') ?>" class="btn-outline-brand<?= $page === 'signin' ? ' active' : '' ?>"><i class="typcn typcn-user-outline"></i> Login</a></li>
          <li><a href="<?= url('auth/signup') ?>" class="btn-brand">Sign Up</a></li>
        <?php endif; ?>
      </ul>
      <a href="<?= e($bookUrl) ?>" class="btn-book btn-book-header"><i class="typcn typcn-calendar-outline"></i> Book Appointment</a>
    </nav>
  </header>

  <main>
    <?php foreach (flashes() as $f): ?>
      <div class="container mt-3"><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div></div>
    <?php endforeach; ?>
    <?= $content ?>
  </main>

  <?php if ($partners): ?>
  <section class="partners-strip" id="partners" aria-label="Our partners">
    <div class="container">
      <span class="eyebrow">Trusted by</span>
      <h2 class="section-title">Our partners &amp; insurances</h2>
      <div class="partners-row">
        <?php foreach ($partners as $pt): $tag = $pt['website'] ? 'a' : 'div'; ?>
          <<?= $tag ?> class="partner"<?= $pt['website'] ? ' href="' . e($pt['website']) . '" target="_blank" rel="noopener"' : '' ?> title="<?= e($pt['partner_name'] . ' (' . $pt['partner_type'] . ')') ?>">
            <?php if ($pt['logo']): ?><img src="<?= e(asset($pt['logo'])) ?>" alt="<?= e($pt['partner_name']) ?>" loading="lazy"><?php else: ?><span><?= e($pt['partner_name']) ?></span><?php endif; ?>
          </<?= $tag ?>>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <footer class="site-footer">
    <div class="container">
      <div class="subscribe-box" id="subscribe">
        <div>
          <h3 class="mb-1"><i class="typcn typcn-bell"></i> Get our news and announcements</h3>
          <p class="mb-0">Subscribe and we will email you whenever the clinic posts an update.</p>
        </div>
        <form method="post" action="<?= url('subscribe') ?>" class="subscribe-form">
          <?= csrf_field() ?>
          <input type="hidden" name="back" value="<?= e(trim((string) ($_GET['url'] ?? ''), '/')) ?>">
          <input type="text" name="website" value="" style="display:none" tabindex="-1" autocomplete="off">
          <label for="sub-email" class="sr-only">Your email</label>
          <input id="sub-email" type="email" name="email" required placeholder="Your email address" autocomplete="email">
          <button type="submit">Subscribe</button>
        </form>
      </div>
      <div class="row">
        <div class="col-md-4 mb-4">
          <img src="<?= asset('uploads/avatars/logo.png') ?>" alt="<?= e(clinic_name()) ?>" class="footer-logo">
          <p class="mt-3 mb-2 font-weight-bold"><?= e(clinic_name()) ?></p>
          <p class="tagline-small"><?= e(setting('tagline')) ?></p>
          <?php require APP . '/views/partials/social.php'; ?>
        </div>
        <div class="col-md-4 mb-4">
          <h3>Contact</h3>
          <p><i class="typcn typcn-location-outline"></i> <?= address_link() ?></p>
          <p><a href="<?= e(map_href()) ?>" target="_blank" rel="noopener"><i class="typcn typcn-directions"></i> Open in Google Maps</a></p>
          <p><i class="typcn typcn-phone-outline"></i> <a href="<?= e(tel_href(setting('phone'))) ?>"><?= e(setting('phone')) ?></a></p>
          <p><i class="typcn typcn-mail"></i> <a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></p>
        </div>
        <div class="col-md-4 mb-4">
          <h3>Opening hours</h3>
          <?php foreach (lines(setting('hours_text')) as $l): ?><p class="mb-1"><?= e($l) ?></p><?php endforeach; ?>
          <a href="<?= e($bookUrl) ?>" class="btn-book btn-book-light mt-3"><i class="typcn typcn-calendar-outline"></i> Book Appointment</a>
        </div>
      </div>
      <div class="footer-bottom">
        <a href="<?= url('news') ?>">News &amp; announcements</a> · <a href="<?= url('testimonials') ?>">Testimonials</a> · <a href="<?= url('clinic') ?>">Gallery</a><br>
        &copy; <?= date('Y') ?> <?= e(clinic_name()) ?>. All rights reserved.</div>
    </div>
  </footer>

  <a href="<?= e($bookUrl) ?>" class="btn-book btn-book-float d-md-none" aria-label="Book Appointment"><i class="typcn typcn-calendar-outline"></i> Book</a>
  <?php if ($wa): ?>
    <a href="https://wa.me/<?= e($wa) ?>" class="whatsapp-float" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp" title="Chat with us on WhatsApp"><i class="fa fa-whatsapp"></i></a>
  <?php endif; ?>
</body>
</html>
