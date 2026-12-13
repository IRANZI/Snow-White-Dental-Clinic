<div class="page-head-row"><h3>Dental Records I wrote</h3><a href="<?= url('mypatients') ?>" class="btn btn-primary">My patients</a></div>
<div class="card"><div class="card-body">
  <div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Date</th><th>Patient</th><th>Type</th><th>Title</th><th>Version</th><th>Patient sees</th><th>Follow-up</th><th></th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted">No record yet.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
      <tr><td><?= fmt_date($r['record_date']) ?></td>
        <td><a href="<?= url('mypatients/show/' . $r['patient_id']) ?>"><?= e($r['patient_name']) ?></a> <small class="text-muted"><?= e($r['patient_no']) ?></small></td>
        <td><?= e(ucfirst($r['record_type'])) ?></td><td><?= e($r['title']) ?></td><td>v<?= (int) $r['version'] ?></td>
        <td><?= $r['visible_to_patient'] ? 'Yes' : 'No' ?></td><td><?= fmt_date($r['follow_up_date']) ?></td>
        <td><a href="<?= url('records/edit/' . $r['record_id']) ?>" class="btn btn-sm btn-outline-primary">Correct</a></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div></div>
