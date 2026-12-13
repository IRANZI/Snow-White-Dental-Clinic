<?php // Patient summary for the dentist: allergies and conditions first. Expects $patient. ?>
<div class="alert <?= ($patient['allergies'] || $patient['medical_conditions']) ? 'alert-medical' : 'alert-success' ?>">
  <strong>Allergies:</strong> <?= e($patient['allergies'] ?: 'None recorded') ?><br>
  <strong>Medical conditions:</strong> <?= e($patient['medical_conditions'] ?: 'None recorded') ?>
</div>
<div class="card mb-4"><div class="card-body">
  <div class="d-flex align-items-center mb-3">
    <?= avatar($patient['user_photo'], $patient['user_names'], 56) ?>
    <div class="ml-3"><h4 class="mb-0"><?= e($patient['user_names']) ?></h4><small class="text-muted"><?= e($patient['patient_no']) ?></small></div>
  </div>
  <dl class="row dl-grid mb-0">
    <dt class="col-5">Age</dt><dd class="col-7"><?= ($age = age_from($patient['date_of_birth'])) !== '' ? $age . ' years' : '-' ?></dd>
    <dt class="col-5">Gender</dt><dd class="col-7"><?= e(ucfirst((string) $patient['gender']) ?: '-') ?></dd>
    <dt class="col-5">Phone</dt><dd class="col-7"><a href="<?= e(tel_href((string) $patient['user_phone'])) ?>"><?= e($patient['user_phone']) ?></a></dd>
    <dt class="col-5">Emergency contact</dt><dd class="col-7"><?= e(trim($patient['emergency_name'] . ' ' . $patient['emergency_phone']) ?: '-') ?></dd>
  </dl>
</div></div>
