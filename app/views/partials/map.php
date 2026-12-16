<?php
// Google map of the clinic with the clinic's name on the pin (Contact and Our Clinic pages).
// The query includes the clinic name so Google labels the place, and we also overlay the name
// above the pin. The overlay fades out once the visitor moves the map.
// Optional: $mapClass, $mapStyle.
?>
<div class="map-wrap <?= e($mapClass ?? '') ?>"<?= isset($mapStyle) ? ' style="' . e($mapStyle) . '"' : '' ?>>
  <iframe class="map-frame" loading="lazy" title="Map to <?= e(clinic_name()) ?>"
    src="https://maps.google.com/maps?q=<?= rawurlencode(map_place_query()) ?>&z=17&output=embed"></iframe>
  <a class="map-pin-label" href="<?= e(map_href()) ?>" target="_blank" rel="noopener" title="Open <?= e(clinic_name()) ?> in Google Maps">
    <img src="<?= asset('uploads/avatars/logo.png') ?>" alt=""> <?= e(clinic_name()) ?>
  </a>
</div>
