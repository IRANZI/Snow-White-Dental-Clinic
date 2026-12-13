<div class="page-head-row"><h3>Give a medicine</h3><a href="<?= url('assignment') ?>" class="btn btn-light">Back</a></div>
<div class="row"><div class="col-lg-7"><div class="card"><div class="card-body">
  <form method="post" action="<?= url('assignment/give') ?>">
    <?= csrf_field() ?>
    <div class="form-group"><label>Patient *</label><select name="patient_id" class="form-control" required><option value="">Choose</option>
      <?php foreach ($patients as $p): ?><option value="<?= $p['patient_id'] ?>"<?= selected(input('patient'), $p['patient_id']) ?>><?= e($p['user_names'] . ' - ' . $p['patient_no']) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Medicine *</label><select name="medicine_id" class="form-control" required><option value="">Choose</option>
      <?php foreach ($catalog as $m): ?><option value="<?= $m['medicine_id'] ?>"><?= e($m['medicine_name'] . ' ' . $m['strength']) ?> (stock <?= e(rtrim(rtrim($m['stock_qty'], '0'), '.') ?: '0') ?> <?= e($m['unit_abbr']) ?>)</option><?php endforeach; ?></select></div>
    <div class="form-row">
      <div class="form-group col-md-3"><label>Quantity *</label><input type="number" step="0.01" min="0.01" name="quantity" class="form-control" required></div>
      <div class="form-group col-md-3"><label>Dose</label><input name="dosage" class="form-control" placeholder="1 tab"></div>
      <div class="form-group col-md-3"><label>Frequency</label><input name="frequency" class="form-control" placeholder="3× daily"></div>
      <div class="form-group col-md-3"><label>Days</label><input type="number" min="1" name="duration_days" class="form-control"></div>
    </div>
    <div class="form-group"><label>Instructions</label><input name="instructions" class="form-control" placeholder="After meals"></div>
    <button class="btn btn-primary">Give medicine</button>
  </form>
</div></div></div></div>
