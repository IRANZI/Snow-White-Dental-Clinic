<div class="page-head-row"><h3>My Dental History</h3></div>
<?php if (!$records): ?>
  <div class="card mb-4"><div class="card-body text-muted">No record has been shared with you yet. After your visit, your dentist may share a summary here.</div></div>
<?php endif; ?>
<?php foreach ($records as $r): ?>
  <div class="card mb-3"><div class="card-body">
    <div class="d-flex justify-content-between flex-wrap">
      <h4 class="card-title mb-1"><?= e($r['title']) ?></h4>
      <span class="text-muted"><?= fmt_date($r['record_date']) ?> · <?= e($r['dentist_name']) ?></span>
    </div>
    <dl class="row dl-grid mt-3 mb-0">
      <?php foreach (['diagnosis' => 'Diagnosis', 'treatment_plan' => 'Treatment plan', 'prescription' => 'Prescription', 'teeth' => 'Teeth'] as $k => $l): if (!$r[$k]) continue; ?>
        <dt class="col-sm-3"><?= $l ?></dt><dd class="col-sm-9"><?= nl2br(e($r[$k])) ?></dd>
      <?php endforeach; ?>
      <?php if ($r['follow_up_date']): ?><dt class="col-sm-3">Follow-up</dt><dd class="col-sm-9"><?= fmt_date($r['follow_up_date'], 'l d M Y') ?></dd><?php endif; ?>
    </dl>
  </div></div>
<?php endforeach; ?>

<div class="row">
  <div class="col-lg-6 grid-margin"><div class="card"><div class="card-body">
    <h4 class="card-title">Medicines given to me</h4>
    <?php if (!$medicines): ?><p class="text-muted mb-0">None.</p><?php else: ?>
    <div class="table-responsive"><table class="table table-sm">
      <thead><tr><th>Date</th><th>Medicine</th><th>How to take</th></tr></thead>
      <tbody><?php foreach ($medicines as $m): ?>
        <tr><td><?= fmt_date($m['assigned_at']) ?></td>
          <td><?= e($m['medicine_name'] . ' ' . $m['strength']) ?><br><small><?= e(rtrim(rtrim($m['quantity'], '0'), '.') . ' ' . $m['unit_abbr']) ?></small></td>
          <td><?= e(trim($m['dosage'] . ' ' . $m['frequency'])) ?><?= $m['duration_days'] ? ' for ' . (int) $m['duration_days'] . ' days' : '' ?><br><small><?= e($m['instructions']) ?></small></td></tr>
      <?php endforeach; ?></tbody>
    </table></div><?php endif; ?>
  </div></div></div>
  <div class="col-lg-6 grid-margin"><div class="card"><div class="card-body">
    <h4 class="card-title">My documents</h4>
    <?php if (!$documents): ?><p class="text-muted mb-0">None shared.</p><?php endif; ?>
    <ul class="list-unstyled mb-0"><?php foreach ($documents as $d): ?>
      <li class="py-1"><a href="<?= url('documents/download/' . $d['document_id']) ?>"><i class="typcn typcn-download"></i> <?= e($d['original_name']) ?></a> <small class="text-muted"><?= fmt_date($d['created_at']) ?></small></li>
    <?php endforeach; ?></ul>
  </div></div></div>
</div>
