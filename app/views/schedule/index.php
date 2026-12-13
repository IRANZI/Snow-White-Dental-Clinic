<?php
$step = $view === 'day' ? '1 day' : '1 week';
$prev = date('Y-m-d', strtotime($date . ' -' . $step));
$next = date('Y-m-d', strtotime($date . ' +' . $step));
?>
<div class="page-head-row">
  <h3>My Schedule</h3>
  <div class="btn-group">
    <a class="btn btn-light" href="<?= url('schedule?view=' . $view . '&date=' . $prev) ?>">&larr;</a>
    <a class="btn btn-<?= $view === 'day' ? 'primary' : 'light' ?>" href="<?= url('schedule?view=day&date=' . e($date)) ?>">Day</a>
    <a class="btn btn-<?= $view === 'week' ? 'primary' : 'light' ?>" href="<?= url('schedule?view=week&date=' . e($date)) ?>">Week</a>
    <a class="btn btn-light" href="<?= url('schedule?view=' . $view) ?>">Today</a>
    <a class="btn btn-light" href="<?= url('schedule?view=' . $view . '&date=' . $next) ?>">&rarr;</a>
  </div>
</div>
<p class="text-muted small">My working hours:
  <?php foreach ($hours as $h): ?><span class="mr-2"><?= substr(day_name((int) $h['day_of_week']), 0, 3) ?> <?= fmt_time($h['start_time']) ?>-<?= fmt_time($h['end_time']) ?></span><?php endforeach; ?>
  <?= $hours ? '' : 'not set yet (ask the Administrator).' ?></p>
<div class="row">
  <?php foreach ($days as $day => $items): ?>
    <div class="<?= $view === 'day' ? 'col-12' : 'col-md-6 col-xl-4' ?> grid-margin">
      <div class="card h-100<?= $day === date('Y-m-d') ? ' border-primary' : '' ?>"><div class="card-body">
        <h4 class="card-title"><?= fmt_date($day, 'l d M') ?> <?= $day === date('Y-m-d') ? '<span class="badge badge-primary">Today</span>' : '' ?></h4>
        <?php if (!$items): ?><p class="text-muted small mb-0">No visit.</p><?php endif; ?>
        <?php foreach ($items as $a): ?>
          <a href="<?= url('schedule/visit/' . $a['appointment_id']) ?>" class="d-block border rounded p-2 mb-2 text-reset text-decoration-none">
            <div class="d-flex justify-content-between"><strong><?= fmt_time($a['appointment_time']) ?>-<?= fmt_time($a['end_time']) ?></strong><?= status_badge($a['status']) ?></div>
            <div><?= e($a['patient_name']) ?><?= $a['for_dependant_name'] ? ' <small>(for ' . e($a['for_dependant_name']) . ')</small>' : '' ?></div>
            <div class="small text-muted"><?= e($a['service_name']) ?><?= $a['reason'] ? ' · ' . e(mb_strimwidth($a['reason'], 0, 60, '...')) : '' ?></div>
            <?php if ($a['allergies']): ?><span class="badge badge-danger">Allergy</span><?php endif; ?>
            <?php if ($a['medical_conditions']): ?><span class="badge badge-warning">Condition</span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div></div>
    </div>
  <?php endforeach; ?>
</div>
