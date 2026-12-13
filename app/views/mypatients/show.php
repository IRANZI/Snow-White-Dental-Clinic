<div class="page-head-row">
  <h3><?= e($patient['user_names']) ?> <small class="text-muted"><?= e($patient['patient_no']) ?></small></h3>
  <div><a href="<?= url('records/add/' . $patient['patient_id']) ?>" class="btn btn-primary"><i class="typcn typcn-plus"></i> New record</a>
    <a href="<?= url('mypatients') ?>" class="btn btn-light">Back</a></div>
</div>
<div class="row">
  <div class="col-lg-4">
    <?php require APP . '/views/partials/patient_summary.php'; ?>
    <div class="card mb-4"><div class="card-body">
      <h4 class="card-title">Visits with me</h4>
      <ul class="list-unstyled small mb-0"><?php foreach ($appointments as $ap): ?>
        <li class="mb-1"><a href="<?= url('schedule/visit/' . $ap['appointment_id']) ?>"><?= fmt_date($ap['appointment_date']) ?> <?= fmt_time($ap['appointment_time']) ?></a> · <?= e($ap['service_name']) ?> <?= status_badge($ap['status']) ?></li>
      <?php endforeach; ?></ul>
    </div></div>
  </div>
  <div class="col-lg-8"><?php require APP . '/views/partials/clinical_history.php'; ?></div>
</div>
