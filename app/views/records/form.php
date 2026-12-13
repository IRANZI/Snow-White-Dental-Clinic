<div class="page-head-row">
  <h3><?= e($title) ?> · <?= e($patient['user_names']) ?> <small class="text-muted"><?= e($patient['patient_no']) ?></small></h3>
  <a href="<?= url('mypatients/show/' . $patient['patient_id']) ?>" class="btn btn-light">Back to the patient</a>
</div>
<div class="row">
  <div class="col-lg-8"><div class="card"><div class="card-body">
    <?php require APP . '/views/partials/record_form.php'; ?>
  </div></div></div>
  <div class="col-lg-4">
    <?php require APP . '/views/partials/patient_summary.php'; ?>
    <?php if (!empty($versions)): ?>
      <div class="card"><div class="card-body">
        <h4 class="card-title">Version history</h4>
        <ul class="list-unstyled small mb-0"><?php foreach ($versions as $v): ?>
          <li>v<?= (int) $v['version'] ?> · <?= fmt_datetime($v['created_at']) ?> · <?= e($v['user_names']) ?></li>
        <?php endforeach; ?></ul>
      </div></div>
    <?php endif; ?>
  </div>
</div>
