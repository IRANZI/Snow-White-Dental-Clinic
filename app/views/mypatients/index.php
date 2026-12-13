<div class="page-head-row">
  <h3>My Patients</h3>
  <form method="get" action="<?= url('mypatients') ?>" class="form-inline"><input name="q" class="form-control mr-2" placeholder="Name or PAT-0001" value="<?= e(input('q')) ?>"><button class="btn btn-primary">Search</button></form>
</div>
<div class="card"><div class="card-body">
  <div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Patient</th><th>Age</th><th>Phone</th><th>Alerts</th><th>Visits with me</th><th>Last visit</th><th></th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted">No patient has been allocated to you yet.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
      <tr><td><?= e($r['user_names']) ?> <small class="text-muted"><?= e($r['patient_no']) ?></small></td><td><?= e(age_from($r['date_of_birth'])) ?></td>
        <td><?= e($r['user_phone']) ?></td>
        <td><?= $r['allergies'] ? '<span class="badge badge-danger">Allergy</span> ' : '' ?><?= $r['medical_conditions'] ? '<span class="badge badge-warning">Condition</span>' : '' ?></td>
        <td><?= (int) $r['visits'] ?></td><td><?= fmt_date($r['last_visit']) ?></td>
        <td><a href="<?= url('mypatients/show/' . $r['patient_id']) ?>" class="btn btn-sm btn-primary">Open file</a></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div></div>
