<div class="page-head-row">
  <h3>My Workload</h3>
  <form method="get" action="<?= url('workload') ?>" class="form-inline">
    <input type="date" name="from" class="form-control mr-2" value="<?= e($from) ?>"><input type="date" name="to" class="form-control mr-2" value="<?= e($to) ?>">
    <button class="btn btn-primary">Show</button>
  </form>
</div>
<div class="row">
  <?php foreach (['completed' => 'Completed visits', 'confirmed' => 'Still confirmed', 'no_show' => 'No-shows', 'cancelled' => 'Cancelled'] as $k => $l): ?>
    <div class="col-sm-6 col-xl-3 grid-margin stretch-card"><div class="card stat-card"><div class="card-body"><div class="stat-value"><?= (int) $totals[$k] ?></div><div class="stat-label"><?= $l ?></div></div></div></div>
  <?php endforeach; ?>
</div>
<div class="card"><div class="card-body">
  <h4 class="card-title">Completed visits by service, <?= fmt_date($from) ?> - <?= fmt_date($to) ?></h4>
  <?php if (!$byService): ?><p class="text-muted mb-0">Nothing in this period.</p><?php endif; ?>
  <table class="table table-sm"><tbody><?php foreach ($byService as $svc => $n): ?><tr><td><?= e($svc) ?></td><td class="text-right"><?= (int) $n ?></td></tr><?php endforeach; ?></tbody></table>
</div></div>
