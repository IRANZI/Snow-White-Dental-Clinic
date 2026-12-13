<?php
// Appointment request fields: used by the patient (portal/book) and by the Administrator for walk-ins.
// Expects $services, $chosen; optional $action and $patients (Administrator form).
$forWhom = old('for_whom', 'self');
?>
<form method="post" action="<?= e($action ?? url('portal/book' . ($chosen ? '/' . $chosen : ''))) ?>">
  <?= csrf_field() ?>
  <?php if (isset($patientPicker)): ?><?= $patientPicker ?><?php endif; ?>
  <div class="form-group">
    <label for="r-service">Service *</label>
    <select id="r-service" name="service_id" class="form-control" required>
      <option value="">Choose a service</option>
      <?php foreach ($services as $s): ?>
        <option value="<?= (int) $s['service_id'] ?>"<?= selected($chosen, $s['service_id']) ?>><?= e($s['service_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <?php if (!empty($cases)): ?>
    <?php // cases the clinic treated: the box of the chosen service is shown (see the script below) ?>
    <?php foreach ($services as $s): if (empty($cases[(int) $s['service_id']])) continue; ?>
      <div class="case-box" data-service="<?= (int) $s['service_id'] ?>"<?= (int) $chosen === (int) $s['service_id'] ? '' : ' hidden' ?>>
        <p class="case-box-title"><i class="typcn typcn-star-outline"></i> A <?= e($s['service_name']) ?> case treated at <?= e(clinic_name()) ?></p>
        <div class="case-box-row">
          <?php foreach ($cases[(int) $s['service_id']] as $c): ?><?php require APP . '/views/partials/service_case.php'; ?><?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
    <script>
      document.getElementById('r-service').addEventListener('change', function () {
        var id = this.value;
        document.querySelectorAll('.case-box').forEach(function (box) { box.hidden = box.getAttribute('data-service') !== id; });
      });
    </script>
  <?php endif; ?>
  <div class="form-row">
    <div class="form-group col-md-6">
      <label for="r-date">Preferred date * <small class="text-muted">(any day: we are open 24/7)</small></label>
      <input id="r-date" type="date" name="requested_date" class="form-control" required min="<?= date('Y-m-d') ?>" value="<?= e(old('requested_date')) ?>">
    </div>
    <div class="form-group col-md-6">
      <label for="r-window">Preferred time *</label>
      <select id="r-window" name="preferred_window" class="form-control">
        <?php foreach (['any' => 'No preference', 'morning' => 'Morning (before 12:00)', 'afternoon' => 'Afternoon or evening (after 12:00)'] as $k => $v): ?>
          <option value="<?= $k ?>"<?= selected(old('preferred_window', 'any'), $k) ?>><?= $v ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group col-md-6">
      <label for="r-alt">Alternative date <small class="text-muted">(optional)</small></label>
      <input id="r-alt" type="date" name="alternative_date" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= e(old('alternative_date')) ?>">
    </div>
    <div class="form-group col-md-6">
      <label for="r-for">Who is the visit for?</label>
      <select id="r-for" name="for_whom" class="form-control" onchange="document.getElementById('dependant-fields').style.display = this.value === 'dependant' ? '' : 'none'">
        <option value="self"<?= selected($forWhom, 'self') ?>><?= isset($patientPicker) ? 'The patient' : 'Myself' ?></option>
        <option value="dependant"<?= selected($forWhom, 'dependant') ?>>A child or dependant</option>
      </select>
    </div>
  </div>
  <div class="form-row" id="dependant-fields" style="<?= $forWhom === 'dependant' ? '' : 'display:none' ?>">
    <div class="form-group col-md-8"><label for="r-dname">Child / dependant name</label><input id="r-dname" name="for_dependant_name" class="form-control" value="<?= e(old('for_dependant_name')) ?>"></div>
    <div class="form-group col-md-4"><label for="r-dage">Age</label><input id="r-dage" type="number" min="0" max="120" name="for_dependant_age" class="form-control" value="<?= e(old('for_dependant_age')) ?>"></div>
  </div>
  <div class="form-group">
    <label for="r-reason">Reason or symptoms</label>
    <textarea id="r-reason" name="reason" rows="3" class="form-control" placeholder="e.g. pain on the lower left side for three days"><?= e(old('reason')) ?></textarea>
  </div>
  <p class="text-muted small">You do not choose a dentist: the clinic reviews your request and books you with the dentist best suited to your treatment.</p>
  <button class="btn btn-book-app btn-lg"><?= e($submitLabel ?? 'Send my request') ?></button>
</form>
