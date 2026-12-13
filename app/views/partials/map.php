<?php
// Google map of the clinic with the clinic's name over the red pin (Contact and Our Clinic pages).
// Google prints only the coordinates for a plain map pin, so the name is laid on top of the map,
// above the pin (which sits at the centre). It fades out once the visitor moves the map.
// Optional: $mapClass, $mapStyle.
$coords = setting('latitude', '-1.9539167') . ',' . setting('longitude', '30.1133056');
?>
<div class="map-wrap <?= e($mapClass ?? '') ?>"<?= isset($mapStyle) ? ' style="' . e($mapStyle) . '"' : '' ?>>
  <iframe class="map-frame" loading="lazy" title="Map to <?= e(clinic_name()) ?>"
    src="https://maps.google.com/maps?q=<?= e($coords) ?>&z=17&output=embed"></iframe>
  <a class="map-pin-label" href="<?= e(map_href()) ?>" target="_blank" rel="noopener" title="Open in Google Maps">
    <img src="<?= asset('uploads/avatars/logo.png') ?>" alt=""> <?= e(clinic_name()) ?>
  </a>
</div>
