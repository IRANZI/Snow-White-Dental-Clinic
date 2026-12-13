<div class="page-head-row">
  <h3>Follow-ups</h3>
  <div class="btn-group">
    <a href="<?= url('followups') ?>" class="btn btn-<?= $status === 'open' ? 'primary' : 'light' ?>">To do</a>
    <a href="<?= url('followups?status=done') ?>" class="btn btn-<?= $status === 'done' ? 'primary' : 'light' ?>">Handled</a>
  </div>
</div>
<div class="card"><div class="card-body">
  <div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Due</th><th>Patient</th><th>Phone</th><th>From record</th><th>Dentist</th><th><?= $status === 'open' ? '' : 'Note' ?></th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted">Nothing here.</td></tr><?php endif; ?>
    <?php foreach ($rows as $f): $late = $status === 'open' && $f['due_date'] < date('Y-m-d'); ?>
      <tr class="<?= $late ? 'request-old' : '' ?>">
        <td><?= fmt_date($f['due_date'], 'D d M Y') ?><?= $late ? ' <span class="badge badge-danger">overdue</span>' : '' ?></td>
        <td><a href="<?= url('patients/show/' . $f['patient_id']) ?>"><?= e($f['user_names']) ?></a> <small class="text-muted"><?= e($f['patient_no']) ?></small></td>
        <td><a href="<?= e(tel_href((string) $f['user_phone'])) ?>"><?= e($f['user_phone']) ?></a></td>
        <td><?= e($f['title']) ?> <small class="text-muted">(<?= fmt_date($f['record_date']) ?>)</small></td>
        <td><?= e($f['dentist_name']) ?></td>
        <td><?php if ($status === 'open'): ?>
          <a href="<?= url('appointments/create?patient=' . $f['patient_id']) ?>" class="btn btn-sm btn-book-app">Offer appointment</a>
          <form method="post" action="<?= url('followups/done/' . $f['followup_id']) ?>" class="d-inline-flex mt-1"><?= csrf_field() ?>
            <input name="note" class="form-control form-control-sm mr-1" placeholder="Note (called, booked...)"><button class="btn btn-sm btn-outline-success">Done</button></form>
        <?php else: ?><?= e($f['note']) ?> <small class="text-muted"><?= fmt_date($f['done_at']) ?></small><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div></div>
