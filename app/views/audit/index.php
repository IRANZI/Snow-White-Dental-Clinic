<div class="page-head-row"><h3>Audit Log</h3></div>
<div class="card mb-4"><div class="card-body">
  <form method="get" action="<?= url('audit') ?>" class="form-row align-items-end">
    <div class="col-md-2 mb-2"><label class="small">From</label><input type="date" name="from" class="form-control" value="<?= e($from) ?>"></div>
    <div class="col-md-2 mb-2"><label class="small">To</label><input type="date" name="to" class="form-control" value="<?= e($to) ?>"></div>
    <div class="col-md-2 mb-2"><label class="small">Action</label><select name="action" class="form-control"><option value="">All</option>
      <?php foreach ($actions as $a): ?><option<?= selected(input('action'), $a) ?>><?= e($a) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2 mb-2"><label class="small">Resource</label><select name="resource" class="form-control"><option value="">All</option>
      <?php foreach ($resources as $r): ?><option<?= selected(input('resource'), $r) ?>><?= e($r) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2 mb-2"><label class="small">Staff user</label><select name="user" class="form-control"><option value="">All</option>
      <?php foreach ($users as $u): ?><option value="<?= $u['user_id'] ?>"<?= selected(input('user'), $u['user_id']) ?>><?= e($u['user_names']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2 mb-2"><label class="small">Details contain</label><input name="q" class="form-control" value="<?= e(input('q')) ?>"></div>
    <div class="col-md-2 mb-2"><button class="btn btn-primary btn-block">Filter</button></div>
  </form>
</div></div>
<div class="card"><div class="card-body">
  <p class="small text-muted">Entries cannot be edited or deleted. Showing up to 1,000 most recent.</p>
  <div class="table-responsive"><table class="table table-sm table-hover">
    <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Resource</th><th>Details</th><th>IP / browser</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted">No entry.</td></tr><?php endif; ?>
    <?php foreach ($rows as $l): ?>
      <tr><td class="text-nowrap"><?= fmt_datetime($l['created_at']) ?></td><td><?= e($l['user_names'] ?: '-') ?></td>
        <td><code><?= e($l['action']) ?></code></td><td><?= e($l['resource_type']) ?><?= $l['resource_id'] ? ' #' . (int) $l['resource_id'] : '' ?></td>
        <td style="max-width:360px;white-space:normal"><small><?= e($l['details']) ?></small></td>
        <td><small><?= e($l['ip_address']) ?><br><span class="text-muted" title="<?= e($l['user_agent']) ?>"><?= e(mb_strimwidth((string) $l['user_agent'], 0, 30, '...')) ?></span></small></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div></div>
