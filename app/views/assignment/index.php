<div class="page-head-row">
  <h3>Medicine Assignment</h3>
  <?php if ($canCreate): ?><a href="<?= url('assignment/create') ?>" class="btn btn-primary"><i class="typcn typcn-plus"></i> Give a medicine</a>
  <?php elseif ($isDentist): ?><a href="<?= url('mypatients') ?>" class="btn btn-primary">Give from a patient's file</a><?php endif; ?>
</div>
<div class="card mb-4"><div class="card-body">
  <form class="form-row align-items-end" method="get" action="<?= url('assignment') ?>">
    <div class="col-md-4 mb-2"><label class="small">Patient or medicine</label><input name="q" class="form-control" value="<?= e(input('q')) ?>"></div>
    <div class="col-md-3 mb-2"><label class="small">From</label><input type="date" name="from" class="form-control" value="<?= e(input('from')) ?>"></div>
    <div class="col-md-3 mb-2"><label class="small">To</label><input type="date" name="to" class="form-control" value="<?= e(input('to')) ?>"></div>
    <div class="col-md-2 mb-2"><button class="btn btn-primary btn-block">Filter</button></div>
  </form>
</div></div>
<div class="card"><div class="card-body">
  <div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Date</th><th>Patient</th><th>Medicine</th><th class="text-right">Qty</th><th>Dose</th><th>Given by</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted">No medicine given yet.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
      <tr><td><?= fmt_datetime($r['assigned_at']) ?></td><td><?= e($r['patient_name']) ?> <small class="text-muted"><?= e($r['patient_no']) ?></small></td>
        <td><?= e($r['medicine_name'] . ' ' . $r['strength']) ?></td><td class="text-right"><?= e(rtrim(rtrim($r['quantity'], '0'), '.') . ' ' . $r['unit_abbr']) ?></td>
        <td><?= e(trim($r['dosage'] . ' ' . $r['frequency'])) ?><?= $r['duration_days'] ? ', ' . (int) $r['duration_days'] . ' days' : '' ?><br><small class="text-muted"><?= e($r['instructions']) ?></small></td>
        <td><?= e($r['given_by']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div></div>
