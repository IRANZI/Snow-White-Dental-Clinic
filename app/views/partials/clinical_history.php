<?php // Records, documents and medicines of an assigned patient. Expects $patient, $records, $documents, $medicines; optional $a (appointment). ?>
<div class="card mb-4"><div class="card-body">
  <h4 class="card-title">Dental records</h4>
  <?php if (!$records): ?><p class="text-muted">No record yet.</p><?php endif; ?>
  <?php foreach ($records as $r): ?>
    <div class="border rounded p-3 mb-2">
      <div class="d-flex justify-content-between flex-wrap">
        <strong><?= e($r['title']) ?></strong>
        <span class="small text-muted"><?= fmt_date($r['record_date']) ?> · <?= e(ucfirst($r['record_type'])) ?> · <?= e($r['dentist_name']) ?> · v<?= (int) $r['version'] ?>
          <?= $r['visible_to_patient'] ? '<span class="badge badge-success">Shared</span>' : '<span class="badge badge-secondary">Internal</span>' ?></span>
      </div>
      <dl class="row dl-grid mb-0 mt-2 small">
        <?php foreach (['findings' => 'Findings', 'diagnosis' => 'Diagnosis', 'treatment_plan' => 'Treatment plan', 'prescription' => 'Prescription', 'teeth' => 'Teeth'] as $k => $l): if (!$r[$k]) continue; ?>
          <dt class="col-sm-3"><?= $l ?></dt><dd class="col-sm-9"><?= nl2br(e($r[$k])) ?></dd>
        <?php endforeach; ?>
        <?php if ($r['follow_up_date']): ?><dt class="col-sm-3">Follow-up</dt><dd class="col-sm-9"><?= fmt_date($r['follow_up_date']) ?></dd><?php endif; ?>
      </dl>
      <a href="<?= url('records/edit/' . $r['record_id']) ?>" class="btn btn-sm btn-outline-primary mt-1">Correct (new version)</a>
    </div>
  <?php endforeach; ?>
</div></div>

<div class="row">
  <div class="col-md-6 grid-margin"><div class="card h-100"><div class="card-body">
    <h4 class="card-title">Documents &amp; X-rays</h4>
    <ul class="list-unstyled small"><?php foreach ($documents as $d): ?>
      <li class="mb-1"><a href="<?= url('documents/download/' . $d['document_id']) ?>"><i class="typcn typcn-download"></i> <?= e($d['original_name']) ?></a>
        <span class="text-muted"><?= fmt_date($d['created_at']) ?> · <?= e($d['access_level']) ?></span></li>
    <?php endforeach; ?></ul>
    <form method="post" action="<?= url('documents/upload/' . $patient['patient_id']) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <?php if (!empty($a)): ?><input type="hidden" name="appointment_id" value="<?= (int) $a['appointment_id'] ?>"><?php endif; ?>
      <select name="record_id" class="form-control form-control-sm mb-2">
        <option value="">Not linked to a record</option>
        <?php foreach ($records as $r): ?><option value="<?= (int) $r['record_id'] ?>"><?= fmt_date($r['record_date']) ?> · <?= e($r['title']) ?></option><?php endforeach; ?>
      </select>
      <select name="access_level" class="form-control form-control-sm mb-2">
        <option value="clinic">Clinic staff</option><option value="private">Private (only me)</option><option value="patient">Shared with the patient</option>
      </select>
      <input type="file" name="file" class="form-control-file mb-2" accept=".pdf,.jpg,.jpeg,.png" required>
      <small class="d-block text-muted mb-2">PDF, JPG or PNG (DICOM exported as image), max 10 MB.</small>
      <button class="btn btn-sm btn-primary">Upload</button>
    </form>
  </div></div></div>

  <div class="col-md-6 grid-margin"><div class="card h-100"><div class="card-body">
    <h4 class="card-title">Medicines given</h4>
    <ul class="list-unstyled small"><?php foreach ($medicines as $m): ?>
      <li class="mb-1"><?= fmt_date($m['assigned_at']) ?> · <strong><?= e($m['medicine_name'] . ' ' . $m['strength']) ?></strong> × <?= e(rtrim(rtrim($m['quantity'], '0'), '.') . ' ' . $m['unit_abbr']) ?>
        <span class="text-muted"><?= e(trim($m['dosage'] . ' ' . $m['frequency'])) ?></span></li>
    <?php endforeach; ?></ul>
    <?php if (!empty($catalog)): ?>
    <form method="post" action="<?= url('assignment/give/' . $patient['patient_id']) ?>">
      <?= csrf_field() ?>
      <?php if (!empty($a)): ?><input type="hidden" name="appointment_id" value="<?= (int) $a['appointment_id'] ?>"><?php endif; ?>
      <select name="medicine_id" class="form-control form-control-sm mb-2" required>
        <option value="">Medicine</option>
        <?php foreach ($catalog as $m): ?><option value="<?= (int) $m['medicine_id'] ?>"><?= e($m['medicine_name'] . ' ' . $m['strength']) ?> (stock <?= e(rtrim(rtrim($m['stock_qty'], '0'), '.') . ' ' . $m['unit_abbr']) ?>)</option><?php endforeach; ?>
      </select>
      <div class="form-row">
        <div class="col-4 mb-2"><input name="quantity" type="number" step="0.01" min="0.01" class="form-control form-control-sm" placeholder="Qty" required></div>
        <div class="col-4 mb-2"><input name="dosage" class="form-control form-control-sm" placeholder="Dose e.g. 1 tab"></div>
        <div class="col-4 mb-2"><input name="frequency" class="form-control form-control-sm" placeholder="e.g. 3× daily"></div>
        <div class="col-4 mb-2"><input name="duration_days" type="number" min="1" class="form-control form-control-sm" placeholder="Days"></div>
        <div class="col-8 mb-2"><input name="instructions" class="form-control form-control-sm" placeholder="Instructions (after meals...)"></div>
      </div>
      <button class="btn btn-sm btn-primary">Give medicine</button>
    </form>
    <?php endif; ?>
  </div></div></div>
</div>
