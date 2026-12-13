<?php
// Dental record fields. Expects $action; optional $r (record being corrected), $submit.
$r = $r ?? [];
$v = fn($k, $d = '') => old($k, $r[$k] ?? $d);
?>
<form method="post" action="<?= e($action) ?>">
  <?= csrf_field() ?>
  <div class="form-row">
    <div class="form-group col-md-4"><label>Record type *</label>
      <select name="record_type" class="form-control" required>
        <?php foreach (['examination' => 'Examination', 'treatment' => 'Treatment', 'prescription' => 'Prescription', 'xray' => 'X-ray', 'progress' => 'Progress note'] as $k => $l): ?>
          <option value="<?= $k ?>"<?= selected($v('record_type', 'examination'), $k) ?>><?= $l ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="form-group col-md-5"><label>Title *</label><input name="title" maxlength="200" class="form-control" required value="<?= e($v('title')) ?>"></div>
    <div class="form-group col-md-3"><label>Record date *</label><input type="date" name="record_date" class="form-control" required value="<?= e($v('record_date', date('Y-m-d'))) ?>"></div>
  </div>
  <div class="form-row">
    <div class="form-group col-md-6"><label>Findings</label><textarea name="findings" rows="3" class="form-control"><?= e($v('findings')) ?></textarea></div>
    <div class="form-group col-md-6"><label>Diagnosis</label><textarea name="diagnosis" rows="3" class="form-control"><?= e($v('diagnosis')) ?></textarea></div>
    <div class="form-group col-md-6"><label>Treatment plan</label><textarea name="treatment_plan" rows="3" class="form-control"><?= e($v('treatment_plan')) ?></textarea></div>
    <div class="form-group col-md-6"><label>Prescription</label><textarea name="prescription" rows="3" class="form-control"><?= e($v('prescription')) ?></textarea></div>
  </div>
  <div class="form-row">
    <div class="form-group col-md-4"><label>Teeth involved</label><input name="teeth" class="form-control" placeholder="e.g. 36, 37 or All" value="<?= e($v('teeth')) ?>"></div>
    <div class="form-group col-md-4"><label>Follow-up date</label><input type="date" name="follow_up_date" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" class="form-control" value="<?= e($v('follow_up_date')) ?>"></div>
    <div class="form-group col-md-4"><label>Visible to the patient?</label>
      <select name="visible_to_patient" class="form-control">
        <option value="0"<?= selected($v('visible_to_patient', 0), 0) ?>>No - internal only</option>
        <option value="1"<?= selected($v('visible_to_patient', 0), 1) ?>>Yes - share with the patient</option>
      </select></div>
  </div>
  <p class="small text-muted">Findings stay internal unless shared. Records are never deleted: a correction is saved as a new version.</p>
  <button class="btn btn-primary"><?= e($submit ?? 'Save record') ?></button>
</form>
