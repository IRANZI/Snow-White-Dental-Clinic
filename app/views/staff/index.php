<div class="page-head-row"><h3>Dentists &amp; Staff</h3><a href="<?= url('staff/create') ?>" class="btn btn-primary"><i class="typcn typcn-plus"></i> New staff member</a></div>
<div class="card"><div class="card-body">
  <div class="table-responsive"><table class="table table-hover">
    <thead><tr><th></th><th>Name</th><th>Role / job</th><th>Contact</th><th>Treats</th><th>Status</th><th></th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr>
        <td><?= avatar($r['user_photo'], $r['user_names'], 36) ?></td>
        <td><strong><?= e($r['user_names']) ?></strong><br><small class="text-muted"><?= e($r['employee_no']) ?><?= $r['licence_no'] ? ' · Lic. ' . e($r['licence_no']) : '' ?></small></td>
        <td><?= e($r['role_name']) ?><br><small class="text-muted"><?= e($r['job_title']) ?><?= $r['is_dentist'] && $r['specialisation'] ? ' · ' . e($r['specialisation']) : '' ?></small></td>
        <td><small><?= e($r['user_email']) ?><br><?= e($r['user_phone']) ?></small></td>
        <td style="max-width:260px;white-space:normal"><small><?= $r['is_dentist'] ? e($r['services'] ?: 'No service linked: cannot be allocated') : '-' ?></small></td>
        <td><?php $c = ['active' => 'success', 'on_leave' => 'warning', 'inactive' => 'secondary'][$r['staff_status']]; ?>
          <span class="badge badge-<?= $c ?>"><?= e(str_replace('_', ' ', $r['staff_status'])) ?></span>
          <?= $r['status'] !== 'active' ? '<br><span class="badge badge-dark">login ' . e($r['status']) . '</span>' : '' ?></td>
        <td class="text-nowrap"><a href="<?= url('staff/edit/' . $r['staff_id']) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
          <?php if ($r['is_dentist']): ?><a href="<?= url('schedules/edit/' . $r['staff_id']) ?>" class="btn btn-sm btn-light">Schedule</a><?php endif; ?></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table></div>
</div></div>
