<?php
$v = fn($k) => old($k, $s[$k] ?? '');
$field = function ($k, $label, $type = 'text', $help = '') use ($v) {
    $html = '<div class="form-group"><label>' . e($label) . '</label>';
    $html .= $type === 'textarea'
        ? '<textarea name="' . $k . '" rows="4" class="form-control">' . e($v($k)) . '</textarea>'
        : '<input type="' . $type . '" name="' . $k . '" class="form-control" value="' . e($v($k)) . '">';
    return $html . ($help ? '<small class="text-muted">' . e($help) . '</small>' : '') . '</div>';
};
?>
<div class="page-head-row"><h3>Website Content</h3><a href="<?= url() ?>" target="_blank" class="btn btn-light">View website</a></div>
<form method="post" action="<?= url('content/save') ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="row">
    <div class="col-lg-6 grid-margin"><div class="card h-100"><div class="card-body">
      <h4 class="card-title">Clinic details</h4>
      <?= $field('clinic_name', 'Clinic name (always shown in capitals)') ?>
      <?= $field('tagline', 'Tagline (hero, bold)') ?>
      <?= $field('address', 'Address') ?>
      <div class="form-row">
        <div class="col-md-6"><?= $field('phone', 'Telephone', 'text', 'Shown as a tap-to-call link') ?></div>
        <div class="col-md-6"><?= $field('email', 'Email', 'email', 'Shown as a mailto: link') ?></div>
        <div class="col-md-6"><?= $field('latitude', 'Map latitude') ?></div>
        <div class="col-md-6"><?= $field('longitude', 'Map longitude') ?></div>
      </div>
      <?= $field('map_link', 'Google Maps link of the clinic (optional)', 'url', 'Once the clinic is listed on Google Maps: open it there, tap Share, copy the place link and paste it here so the clinic name appears. Empty = the map pin labelled with the clinic name at the latitude/longitude above.') ?>
      <?= $field('hours_text', 'Opening hours (one line each)', 'textarea') ?>
      <div class="form-group"><label>Contact page photo (shown next to the map)</label>
        <input type="file" name="location_image" accept=".jpg,.jpeg,.png,.webp" class="form-control-file">
        <img src="<?= e(asset(clinic_image('location_image', clinic_image('about_image', 'uploads/site/clinic-about.jpg')))) ?>" alt="" class="mt-2" style="width:200px;border-radius:8px"></div>
    </div></div></div>
    <div class="col-lg-6 grid-margin"><div class="card h-100"><div class="card-body">
      <h4 class="card-title">Home page</h4>
      <?= $field('hero_text', 'Hero text (under the tagline)', 'textarea') ?>
      <div class="form-group"><label>Hero / header picture</label><input type="file" name="hero_image" accept=".jpg,.jpeg,.png,.webp" class="form-control-file">
        <img src="<?= e(asset(clinic_image('hero_image', 'uploads/site/clinic-hero.jpg'))) ?>" alt="" class="mt-2" style="width:220px;border-radius:8px"></div>
      <?= $field('about_title', 'About title') ?>
      <?= $field('about_text', 'About text', 'textarea') ?>
      <div class="form-group"><label>About picture</label><input type="file" name="about_image" accept=".jpg,.jpeg,.png,.webp" class="form-control-file">
        <img src="<?= e(asset(clinic_image('about_image', 'uploads/site/clinic-about.jpg'))) ?>" alt="" class="mt-2" style="width:160px;border-radius:8px"></div>
    </div></div></div>
    <div class="col-lg-6 grid-margin"><div class="card h-100"><div class="card-body">
      <h4 class="card-title">Mission, vision and values</h4>
      <?= $field('mission', 'Mission', 'textarea') ?>
      <?= $field('vision', 'Vision', 'textarea') ?>
      <?= $field('values', 'Values (one per line, written as  Name: what it means)', 'textarea') ?>
      <?= $field('why_choose_us', '"Why patients choose us" points', 'textarea', 'One per line, written as: Heading|Short text') ?>
    </div></div></div>
    <div class="col-lg-6 grid-margin"><div class="card h-100"><div class="card-body">
      <h4 class="card-title">Social media</h4>
      <p class="small text-muted">Leave empty to hide an icon. Links open in a new tab.</p>
      <?= $field('facebook', 'Facebook URL', 'url') ?>
      <?= $field('instagram', 'Instagram URL', 'url') ?>
      <?= $field('x', 'X (Twitter) URL', 'url') ?>
      <?= $field('youtube', 'YouTube URL', 'url') ?>
      <?= $field('tiktok', 'TikTok URL', 'url') ?>
      <?= $field('whatsapp', 'WhatsApp number (international, e.g. 250792282561)') ?>
    </div></div></div>
  </div>
  <button class="btn btn-primary btn-lg mb-4">Save website content</button>
</form>

<div class="card" id="gallery"><div class="card-body">
  <h4 class="card-title">Our Clinic gallery: photos and videos</h4>
  <p class="small text-muted">Shown on the Our Clinic page. Add as many clinic photos as you like (several at once), video files (MP4, WebM or MOV, max <?= Upload::VIDEO_MAX_MB ?> MB), or YouTube links for longer videos.</p>
  <div class="row">
    <?php foreach ($gallery as $g): $type = $g['media_type'] ?? 'image'; ?>
      <div class="col-6 col-md-3 mb-3">
        <?php if ($type === 'video'): ?>
          <video src="<?= e(asset($g['file_path'])) ?>" muted preload="metadata" style="width:100%;height:120px;object-fit:cover;border-radius:8px;background:#000"></video>
        <?php elseif ($type === 'youtube'): ?>
          <img src="https://img.youtube.com/vi/<?= e($g['file_path']) ?>/hqdefault.jpg" alt="" style="width:100%;height:120px;object-fit:cover;border-radius:8px">
        <?php else: ?>
          <img src="<?= e(asset($g['file_path'])) ?>" alt="" style="width:100%;height:120px;object-fit:cover;border-radius:8px">
        <?php endif; ?>
        <form method="post" action="<?= url('content/editgallery/' . $g['gallery_id']) ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <label class="small mb-1">Caption</label>
          <input name="caption" class="form-control form-control-sm mb-2" maxlength="200" value="<?= e($g['caption']) ?>">
          <details class="small mb-2"><summary>Replace media (optional)</summary>
            <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" class="form-control-file mt-2">
            <input type="file" name="video" accept=".mp4,.webm,.mov,video/mp4,video/webm,video/quicktime" class="form-control-file mt-2">
            <input type="url" name="youtube" class="form-control form-control-sm mt-2" placeholder="YouTube share link">
          </details>
          <button class="btn btn-sm btn-outline-primary">Save changes</button>
        </form>
        <form method="post" action="<?= url('content/removephoto/' . $g['gallery_id']) ?>" data-confirm="Remove this item from the gallery?">
          <?= csrf_field() ?><button class="btn btn-link btn-sm p-0 text-danger">Remove</button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
  <form method="post" action="<?= url('content/gallery') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group col-md-4"><label>Photos (you can select several)</label><input type="file" name="photos[]" multiple accept=".jpg,.jpeg,.png,.webp" class="form-control-file"></div>
      <div class="form-group col-md-4"><label>or a video file</label><input type="file" name="video" accept=".mp4,.webm,.mov,video/mp4,video/webm,video/quicktime" class="form-control-file"></div>
      <div class="form-group col-md-4"><label>or a YouTube link</label><input type="url" name="youtube" class="form-control" placeholder="https://youtu.be/..."></div>
    </div>
    <div class="form-row align-items-end">
      <div class="form-group col-md-8"><label>Caption (optional)</label><input name="caption" class="form-control" maxlength="200" placeholder="e.g. Our treatment room"></div>
      <div class="form-group col-md-4"><button class="btn btn-primary btn-block">Add to gallery</button></div>
    </div>
  </form>
</div></div>
