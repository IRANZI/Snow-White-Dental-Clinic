<div class="page-head-row">
  <h3>Patients</h3>
  <div class="d-flex">
    <form method="get" action="<?= url('patients') ?>" class="form-inline mr-2"><input name="q" class="form-control mr-2" placeholder="Name, phone, email or PAT-0001" value="<?= e(input('q')) ?>"><button class="btn btn-light">Search</button></form>
    <a href="<?= url('patients/create') ?>" class="btn btn-primary"><i class="typcn typcn-plus"></i> Register patient</a>
  </div>
</div>
<div class="card"><div class="card-body">
  <div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>No.</th><th>Name</th><th>Phone</th><th>Email</th><th>Age</th><th>Visits</th><th>Account</th><th></th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted">No patient found.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
      <tr><td><?= e($r['patient_no']) ?></td><td><?= e($r['user_names']) ?></td><td><?= e($r['user_phone']) ?></td>
        <td><?= e($r['user_email']) ?><?= $r['email_verified'] ? '' : ' <span class="badge badge-warning">unverified</span>' ?></td>
        <td><?= e(age_from($r['date_of_birth'])) ?></td><td><?= (int) $r['visits'] ?></td>
        <td><?= $r['status'] === 'active' ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-secondary">' . e($r['status']) . '</span>' ?></td>
        <td class="text-nowrap"><a href="<?= url('patients/show/' . $r['patient_id']) ?>" class="btn btn-sm btn-outline-primary">Open</a></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div></div>
