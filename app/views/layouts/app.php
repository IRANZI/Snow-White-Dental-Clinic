<?php
$me = Auth::user();
$menus = Auth::menus();
$current = trim((string) ($_GET['url'] ?? ''), '/');
$unread = (int) DB::value('SELECT COUNT(*) FROM tbl_notifications WHERE user_id = ? AND is_read = 0', [$me['user_id']]);
$latest = DB::all('SELECT * FROM tbl_notifications WHERE user_id = ? ORDER BY notification_id DESC LIMIT 5', [$me['user_id']]);

// a menu "parent/child" whose parent this role also holds becomes a sub-menu of that parent
$links = array_column($menus, 'menu_link');
$children = [];
foreach ($menus as $m) {
    $parent = strstr($m['menu_link'], '/', true);
    if ($parent !== false && in_array($parent, $links, true)) {
        $children[$parent][] = $m;
    }
}
// group the rest of the sidebar by menu_group, keeping the order of the first menu of each group
$groups = [];
foreach ($menus as $m) {
    $parent = strstr($m['menu_link'], '/', true);
    if ($parent === false || !isset($children[$parent])) {
        $groups[$m['menu_group']][] = $m;
    }
}
$isActive = function (string $link) use ($current) {
    return $current === $link || strpos($current . '/', $link . '/') === 0;
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title><?= e(($title ?? 'Dashboard') . ' | ' . clinic_name()) ?></title>
  <link rel="stylesheet" href="<?= asset('vendors/typicons.font/font/typicons.css') ?>">
  <link rel="stylesheet" href="<?= asset('vendors/font-awesome/css/font-awesome.min.css') ?>">
  <link rel="stylesheet" href="<?= asset('vendors/css/vendor.bundle.base.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/snowwhite/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
  <link rel="icon" href="<?= asset('uploads/avatars/logo.png') ?>">
</head>
<body>
<div class="container-scroller">
  <nav class="navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row">
    <div class="text-center navbar-brand-wrapper d-flex align-items-center justify-content-center">
      <a class="navbar-brand brand-logo" href="<?= url('dashboard') ?>"><img src="<?= asset('uploads/avatars/logo.png') ?>" alt="<?= e(clinic_name()) ?>" class="app-logo"></a>
      <a class="navbar-brand brand-logo-mini" href="<?= url('dashboard') ?>"><img src="<?= asset('uploads/avatars/logo.png') ?>" alt="logo" class="app-logo-mini"></a>
      <button class="navbar-toggler navbar-toggler align-self-center d-none d-lg-flex" type="button" data-toggle="minimize">
        <span class="typcn typcn-th-menu"></span>
      </button>
    </div>
    <div class="navbar-menu-wrapper d-flex align-items-center justify-content-end">
      <ul class="navbar-nav mr-lg-2">
        <li class="nav-item d-none d-lg-flex"><span class="nav-link font-weight-bold text-primary"><?= e(clinic_name()) ?></span></li>
      </ul>
      <ul class="navbar-nav navbar-nav-right">
        <li class="nav-item d-none d-lg-flex mr-2"><a class="nav-link" href="<?= url() ?>" target="_blank">Website</a></li>
        <?php if (Auth::can('messages')): ?>
          <?php $unreadMsg = Auth::is(Auth::PATIENT)
              ? (int) DB::value('SELECT COUNT(*) FROM tbl_messages m JOIN tbl_patients p ON p.patient_id = m.patient_id WHERE p.user_id = ? AND m.from_clinic = 1 AND m.is_read = 0', [$me['user_id']])
              : (int) DB::value('SELECT COUNT(*) FROM tbl_messages WHERE from_clinic = 0 AND is_read = 0'); ?>
          <li class="nav-item d-flex">
            <a class="nav-link count-indicator d-flex justify-content-center align-items-center" href="<?= url('messages') ?>" title="Messages">
              <i class="typcn typcn-message-typing"></i>
              <?php if ($unreadMsg): ?><span class="count bg-success"><?= $unreadMsg ?></span><?php endif; ?>
            </a>
          </li>
        <?php endif; ?>
        <li class="nav-item dropdown d-flex">
          <a class="nav-link count-indicator dropdown-toggle d-flex align-items-center justify-content-center" id="notificationDropdown" href="#" data-toggle="dropdown" title="Notifications">
            <i class="typcn typcn-bell mr-0"></i>
            <?php if ($unread): ?><span class="count bg-danger"><?= $unread ?></span><?php endif; ?>
          </a>
          <div class="dropdown-menu dropdown-menu-right navbar-dropdown preview-list" aria-labelledby="notificationDropdown">
            <p class="mb-0 font-weight-normal float-left dropdown-header">Notifications</p>
            <?php foreach ($latest as $n): ?>
              <a class="dropdown-item preview-item" href="<?= url('notifications/open/' . $n['notification_id']) ?>">
                <div class="preview-thumbnail"><div class="preview-icon <?= $n['is_read'] ? 'bg-secondary' : 'bg-primary' ?>"><i class="typcn typcn-info-large mx-0"></i></div></div>
                <div class="preview-item-content">
                  <h6 class="preview-subject font-weight-normal"><?= e($n['title']) ?></h6>
                  <p class="font-weight-light small-text mb-0"><?= e(time_ago($n['created_at'])) ?></p>
                </div>
              </a>
            <?php endforeach; ?>
            <a class="dropdown-item text-center small" href="<?= url('notifications') ?>">See all notifications</a>
          </div>
        </li>
        <li class="nav-item nav-profile dropdown">
          <a class="nav-link dropdown-toggle pl-0 pr-0" href="#" data-toggle="dropdown" id="profileDropdown">
            <?= avatar($me['user_photo'], $me['user_names'], 32) ?>
            <span class="nav-profile-name"><?= e($me['user_names']) ?></span>
          </a>
          <div class="dropdown-menu dropdown-menu-right navbar-dropdown" aria-labelledby="profileDropdown">
            <a class="dropdown-item" href="<?= url('profile') ?>"><i class="typcn typcn-cog text-primary"></i> My profile</a>
            <form method="post" action="<?= url('auth/logout') ?>" class="m-0"><?= csrf_field() ?>
              <button class="dropdown-item"><i class="typcn typcn-power text-primary"></i> Sign out</button>
            </form>
          </div>
        </li>
      </ul>
      <button class="navbar-toggler navbar-toggler-right d-lg-none align-self-center" type="button" data-toggle="offcanvas">
        <span class="typcn typcn-th-menu"></span>
      </button>
    </div>
  </nav>

  <div class="container-fluid page-body-wrapper">
    <nav class="sidebar sidebar-offcanvas" id="sidebar">
      <ul class="nav">
        <li class="nav-item">
          <div class="d-flex sidebar-profile">
            <div class="sidebar-profile-image"><?= avatar($me['user_photo'], $me['user_names'], 40) ?><span class="sidebar-status-indicator"></span></div>
            <div class="sidebar-profile-name">
              <p class="sidebar-name"><?= e($me['user_names']) ?></p>
              <p class="sidebar-designation"><?= e($me['role_name']) ?></p>
            </div>
          </div>
        </li>
        <?php foreach ($groups as $group => $items): ?>
          <li class="nav-item"><p class="sidebar-menu-title"><?= e($group) ?></p></li>
          <?php foreach ($items as $m): $subs = $children[$m['menu_link']] ?? []; $open = $isActive($m['menu_link']); ?>
            <?php if ($subs): $cid = 'sub-' . preg_replace('/[^a-z0-9]/', '', $m['menu_link']); ?>
              <li class="nav-item<?= $open ? ' active' : '' ?>">
                <a class="nav-link" data-toggle="collapse" href="#<?= $cid ?>" aria-expanded="<?= $open ? 'true' : 'false' ?>" aria-controls="<?= $cid ?>">
                  <i class="<?= e($m['menu_icon']) ?> menu-icon"></i>
                  <span class="menu-title"><?= e($m['menu_name']) ?></span>
                  <i class="typcn typcn-chevron-right menu-arrow"></i>
                </a>
                <div class="collapse<?= $open ? ' show' : '' ?>" id="<?= $cid ?>">
                  <ul class="nav flex-column sub-menu">
                    <li class="nav-item"><a class="nav-link<?= $current === $m['menu_link'] ? ' active' : '' ?>" href="<?= url($m['menu_link']) ?>">All <?= e(strtolower($m['menu_name'])) ?></a></li>
                    <?php foreach ($subs as $s): ?>
                      <li class="nav-item"><a class="nav-link<?= $isActive($s['menu_link']) ? ' active' : '' ?>" href="<?= url($s['menu_link']) ?>"><?= e($s['menu_name']) ?></a></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              </li>
            <?php else: ?>
              <li class="nav-item<?= $open ? ' active' : '' ?>">
                <a class="nav-link" href="<?= url($m['menu_link']) ?>">
                  <i class="<?= e($m['menu_icon']) ?> menu-icon"></i>
                  <span class="menu-title"><?= e($m['menu_name']) ?></span>
                </a>
              </li>
            <?php endif; ?>
          <?php endforeach; ?>
        <?php endforeach; ?>
      </ul>
    </nav>

    <div class="main-panel">
      <div class="content-wrapper">
        <?php foreach (flashes() as $f): ?>
          <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($f['message']) ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
          </div>
        <?php endforeach; ?>
        <?= $content ?>
      </div>
      <footer class="footer">
        <div class="d-sm-flex justify-content-center justify-content-sm-between">
          <span class="text-center text-sm-left d-block d-sm-inline-block">&copy; <?= date('Y') ?> <?= e(clinic_name()) ?></span>
          <span class="float-none float-sm-right d-block mt-1 mt-sm-0 text-center">Urgent? Call <a href="<?= e(tel_href(setting('phone'))) ?>"><?= e(setting('phone')) ?></a></span>
        </div>
      </footer>
    </div>
  </div>
</div>

<div class="modal fade" id="app-modal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <div><h5 class="modal-title"></h5><small class="modal-subtitle text-muted"></small></div>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body"></div>
    </div>
  </div>
</div>

<script src="<?= asset('vendors/js/vendor.bundle.base.js') ?>"></script>
<script src="<?= asset('js/off-canvas.js') ?>"></script>
<script src="<?= asset('js/hoverable-collapse.js') ?>"></script>
<script src="<?= asset('js/template.js') ?>"></script>
<script src="<?= asset('js/app.js') ?>"></script>
<?php foreach ($scripts ?? [] as $s): ?><script src="<?= asset($s) ?>"></script><?php endforeach; ?>
</body>
</html>
