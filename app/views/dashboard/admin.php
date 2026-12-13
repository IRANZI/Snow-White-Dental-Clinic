<?php
// Administrator dashboard: same layout and chart types as the CelestialUI template dashboard (index.html),
// filled with the clinic's data. Charts are drawn by js/clinic-dashboard.js.
$me = Auth::user();
$st = $d['status'];
$t = $d['today'];
$cards = [
    ['New requests awaiting review', $stats['pending'], 'requests', 'typcn-th-list', 'text-warning'],
    ["Today's confirmed appointments", $stats['today'], 'appointments?date=' . date('Y-m-d') . '&status=confirmed', 'typcn-calendar', 'text-primary'],
    ['Reschedule requests', $stats['reschedule'], 'requests?status=reschedule_requested', 'typcn-arrow-repeat', 'text-info'],
    ['Unread messages', $stats['messages'], 'messages', 'typcn-messages', 'text-success'],
    ['Appointments this week', $stats['week'], 'appointments', 'typcn-calendar-outline', 'text-primary'],
    ['Follow-ups due (7 days)', $stats['followups'], 'followups', 'typcn-bell', 'text-danger'],
];
$legend = [
    'pending' => ['Awaiting review', '#ff8300'], 'confirmed' => ['Confirmed', '#1b4fc8'], 'reschedule_requested' => ['Reschedule requested', '#2b80ff'],
    'completed' => ['Completed', '#17c964'], 'cancelled' => ['Cancelled', '#9ca3af'], 'no_show' => ['No-show', '#e3342f'],
];
$pct = fn($a, $b) => $b ? round($a / $b * 100) : 0;
$monthTotals = ['requests' => array_sum($d['months']['requests']), 'completed' => array_sum($d['months']['completed']), 'lost' => array_sum($d['months']['lost'])];
$r30 = $d['days30']['requests'];
$v30 = $d['days30']['visits'];
?>
<div class="row">
  <div class="col-sm-6">
    <h3 class="mb-0 font-weight-bold"><?= e($me['user_names']) ?></h3>
    <p>Your last sign-in: <?= $me['last_login'] ? e(fmt_datetime($me['last_login'])) : 'now' ?> · <?= date('l d F Y') ?></p>
  </div>
  <div class="col-sm-6">
    <div class="d-flex align-items-center justify-content-md-end">
      <?php if (Auth::can('appointments')): ?>
        <div class="pr-1 mb-3 mr-2 mb-xl-0"><a href="<?= url('appointments/create') ?>" class="btn btn-sm btn-book-app btn-icon-text"><i class="typcn typcn-plus mr-1"></i>Walk-in / phone</a></div>
        <div class="pr-1 mb-3 mr-2 mb-xl-0"><a href="<?= url('appointments/daily?export=pdf') ?>" target="_blank" class="btn btn-sm bg-white btn-icon-text border"><i class="typcn typcn-printer mr-1"></i>Today's list</a></div>
      <?php endif; ?>
      <?php if (Auth::can('reports')): ?>
        <div class="pr-1 mb-3 mb-xl-0"><a href="<?= url('reports') ?>" class="btn btn-sm bg-white btn-icon-text border"><i class="typcn typcn-chart-pie-outline mr-1"></i>Reports</a></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if ($stats['overdue']): ?>
  <div class="alert alert-warning mt-3 mb-0"><strong><?= $stats['overdue'] ?> request<?= $stats['overdue'] > 1 ? 's have' : ' has' ?> waited more than one working day.</strong>
    <a href="<?= url('requests') ?>">Review now</a></div>
<?php endif; ?>
<?php if ($stats['lowstock'] && Auth::can('stock')): ?>
  <div class="alert alert-info mt-3 mb-0"><?= $stats['lowstock'] ?> medicine<?= $stats['lowstock'] > 1 ? 's are' : ' is' ?> at or below the reorder level. <a href="<?= url('stock') ?>">Open stock</a></div>
<?php endif; ?>

<!-- counters (spec 8.1) -->
<div class="row mt-3">
  <?php foreach ($cards as [$label, $value, $link, $icon, $color]): ?>
    <div class="col-6 col-md-4 col-xl-2 mb-3 stretch-card">
      <div class="card counter-card<?= $label === 'New requests awaiting review' && $value ? ' stat-card highlight' : '' ?>"><a href="<?= url($link) ?>" class="text-reset text-decoration-none">
        <div class="card-body d-flex align-items-center">
          <i class="typcn <?= $icon ?> <?= $color ?> counter-icon"></i>
          <div class="ml-2">
            <div class="counter-value"><?= (int) $value ?></div>
            <div class="counter-label"><?= e($label) ?></div>
          </div>
        </div></a>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- row 1: progress circle / events / today -->
<div class="row">
  <div class="col-xl-5 d-flex grid-margin stretch-card">
    <div class="card"><div class="card-body">
      <div class="d-flex flex-wrap justify-content-between"><h4 class="card-title mb-3">Requests handled (last 30 days)</h4></div>
      <div class="row">
        <div class="col-lg-6"><div id="circleProgress6" class="progressbar-js-circle rounded p-3"></div></div>
        <div class="col-lg-6">
          <ul class="session-by-channel-legend">
            <?php foreach ($legend as $k => [$label, $color]): $n = (int) ($st[$k] ?? 0); ?>
              <li><div><span class="legend-dot" style="background:<?= $color ?>"></span><?= e($label) ?></div><div><?= $n ?> (<?= $pct($n, $d['total30']) ?>%)</div></li>
            <?php endforeach; ?>
          </ul>
          <p class="small text-muted mb-0"><?= (int) $d['total30'] ?> request<?= $d['total30'] == 1 ? '' : 's' ?> received; the circle shows the share already reviewed.</p>
        </div>
      </div>
    </div></div>
  </div>
  <div class="col-xl-3 d-flex grid-margin stretch-card">
    <div class="card"><div class="card-body">
      <div class="d-flex flex-wrap justify-content-between"><h4 class="card-title mb-3">Requests (14 days)</h4></div>
      <div class="d-flex justify-content-between mb-3 mt-2">
        <div class="small font-weight-bold" style="color:#1b4fc8">Received <?= array_sum($d['events']['received']) ?></div>
        <div class="small font-weight-bold text-success">Confirmed <?= array_sum($d['events']['confirmed']) ?></div>
        <div class="small font-weight-bold text-danger">Cancelled <?= array_sum($d['events']['cancelled']) ?></div>
      </div>
      <div style="position:relative;height:200px"><canvas id="eventChart"></canvas></div>
    </div></div>
  </div>
  <div class="col-xl-4 d-flex grid-margin stretch-card">
    <div class="card"><div class="card-body">
      <div class="d-flex flex-wrap justify-content-between"><h4 class="card-title mb-3">Clinic today</h4><span class="text-muted small"><?= date('D d M') ?></span></div>
      <div class="d-flex justify-content-between mb-3"><div>Visits booked</div><div class="font-weight-bold"><?= (int) ($t['booked'] ?? 0) ?></div></div>
      <div class="d-flex justify-content-between mb-3"><div>Completed</div><div class="font-weight-bold text-success"><?= (int) ($t['completed'] ?? 0) ?></div></div>
      <div class="d-flex justify-content-between mb-3"><div>Still to come</div><div class="font-weight-bold text-primary"><?= (int) ($t['waiting'] ?? 0) ?></div></div>
      <div class="d-flex justify-content-between mb-3"><div>No-shows</div><div class="font-weight-bold text-danger"><?= (int) ($t['no_show'] ?? 0) ?></div></div>
      <div class="d-flex justify-content-between mb-3"><div>Dentists working today</div><div class="font-weight-bold"><?= (int) $t['working'] ?></div></div>
      <?php if ($idle): ?><div class="small text-muted mb-2">No booking yet: <?= e(implode(', ', array_column($idle, 'user_names'))) ?></div><?php endif; ?>
      <div class="d-flex justify-content-between small"><span>Day progress</span><span><?= $pct((int) ($t['completed'] ?? 0) + (int) ($t['no_show'] ?? 0), (int) ($t['booked'] ?? 0)) ?>% done</span></div>
      <div class="progress progress-md mt-2">
        <div class="progress-bar bg-success" role="progressbar" style="width: <?= $pct((int) ($t['completed'] ?? 0) + (int) ($t['no_show'] ?? 0), (int) ($t['booked'] ?? 0)) ?>%"></div>
      </div>
    </div></div>
  </div>
</div>

<!-- row 2: dentist list / analytics / patients -->
<div class="row">
  <div class="col-xl-3 d-flex grid-margin stretch-card">
    <div class="card"><div class="card-body">
      <div class="d-flex flex-wrap justify-content-between"><h4 class="card-title mb-3">Dentists this month</h4></div>
      <div class="d-flex justify-content-between mb-4"><div class="font-weight-medium">Dentist</div><div class="font-weight-medium">Done / booked</div></div>
      <?php if (!$d['workload']): ?><p class="text-muted small">No dentist yet.</p><?php endif; ?>
      <?php foreach ($d['workload'] as $w): ?>
        <div class="d-flex justify-content-between mb-4">
          <div class="text-secondary font-weight-medium"><?= e($w['dentist']) ?></div>
          <div class="small font-weight-bold"><?= (int) $w['completed'] ?> / <?= (int) $w['booked'] ?></div>
        </div>
      <?php endforeach; ?>
    </div></div>
  </div>
  <div class="col-xl-6 d-flex grid-margin stretch-card">
    <div class="card"><div class="card-body">
      <div class="d-flex flex-wrap justify-content-between">
        <h4 class="card-title mb-3">Appointment analytics</h4>
        <span class="btn btn-sm btn-light">Last 6 months</span>
      </div>
      <div class="d-md-flex mb-4">
        <div class="mr-md-5 mb-4"><h5 class="mb-1"><i class="typcn typcn-th-list mr-1"></i>Requests</h5><h2 class="text-primary mb-1 font-weight-bold"><?= $monthTotals['requests'] ?></h2></div>
        <div class="mr-md-5 mb-4"><h5 class="mb-1"><i class="typcn typcn-tick mr-1"></i>Completed</h5><h2 class="text-success mb-1 font-weight-bold"><?= $monthTotals['completed'] ?></h2></div>
        <div class="mr-md-5 mb-4"><h5 class="mb-1"><i class="typcn typcn-times mr-1"></i>Cancelled / no-show</h5><h2 class="text-warning mb-1 font-weight-bold"><?= $monthTotals['lost'] ?></h2></div>
      </div>
      <div style="position:relative;height:240px"><canvas id="salesanalyticChart"></canvas></div>
    </div></div>
  </div>
  <div class="col-xl-3 d-flex grid-margin stretch-card">
    <div class="card"><div class="card-body">
      <div class="d-flex flex-wrap justify-content-between"><h4 class="card-title mb-3">Patients</h4></div>
      <div class="mb-4">
        <div class="text-info mb-1">Registered patients</div>
        <h2 class="mb-2 mt-2 font-weight-bold"><?= $d['patients'] ?></h2>
        <hr>
        <div class="text-info mb-1">New this month</div>
        <h2 class="mb-2 mt-2 font-weight-bold"><?= $d['newMonth'] ?></h2>
      </div>
      <div class="small text-muted mb-2">New patients per month:
        <span class="legend-dot" style="background:#1b4fc8"></span>Female <span class="legend-dot ml-2" style="background:#bfccda"></span>Male</div>
      <div style="position:relative;height:150px"><canvas id="barChartStacked"></canvas></div>
    </div></div>
  </div>
</div>

<!-- row 3: wide analytics -->
<div class="row">
  <div class="col-lg-12 d-flex grid-margin stretch-card">
    <div class="card"><div class="card-body">
      <div class="d-flex flex-wrap justify-content-between"><h4 class="card-title mb-3">Requests and visits (last 30 days)</h4></div>
      <div class="row">
        <div class="col-lg-9">
          <div class="d-flex mb-2">
            <div class="small font-weight-bold mr-4" style="color:#1b4fc8"><span class="legend-dot" style="background:#1b4fc8"></span>Requests received</div>
            <div class="small font-weight-bold text-success"><span class="legend-dot" style="background:#17c964"></span>Visits completed</div>
          </div>
          <div class="chart-container mt-2" style="position:relative;height:280px"><canvas id="ecommerceAnalytic"></canvas></div>
        </div>
        <div class="col-lg-3">
          <div class="d-flex justify-content-between mb-3"><div class="font-weight-bold" style="color:#1b4fc8">Requests</div></div>
          <div class="d-flex justify-content-between mb-3"><div class="font-weight-medium">Today</div><div class="text-muted"><?= (int) end($r30) ?></div></div>
          <div class="d-flex justify-content-between mb-3"><div class="font-weight-medium">Total (30 days)</div><div class="text-muted"><?= array_sum($r30) ?></div></div>
          <div class="d-flex justify-content-between mb-3"><div class="font-weight-medium">Average per day</div><div class="text-muted"><?= round(array_sum($r30) / 30, 1) ?></div></div>
          <div class="d-flex justify-content-between mb-3"><div class="font-weight-medium">Busiest day</div><div class="text-muted"><?= max($r30) ?></div></div>
          <hr>
          <div class="d-flex justify-content-between mb-3 mt-4"><div class="text-success font-weight-bold">Visits completed</div></div>
          <div class="d-flex justify-content-between mb-3"><div class="font-weight-medium">Today</div><div class="text-muted"><?= (int) end($v30) ?></div></div>
          <div class="d-flex justify-content-between mb-3"><div class="font-weight-medium">Total (30 days)</div><div class="text-muted"><?= array_sum($v30) ?></div></div>
          <div class="d-flex justify-content-between mb-3"><div class="font-weight-medium">Average per day</div><div class="text-muted"><?= round(array_sum($v30) / 30, 1) ?></div></div>
          <div class="d-flex justify-content-between"><div class="font-weight-medium">Busiest day</div><div class="text-muted"><?= max($v30) ?></div></div>
        </div>
      </div>
    </div></div>
  </div>
</div>

<!-- row 4: services trend / oldest requests -->
<div class="row">
  <div class="col-lg-4 d-flex grid-margin stretch-card">
    <div class="card"><div class="card-body">
      <div class="d-flex flex-wrap justify-content-between"><h4 class="card-title mb-3">Services requested (90 days)</h4></div>
      <?php $bars = ['bg-primary', 'bg-success', 'bg-warning', 'bg-info', 'bg-danger', 'bg-secondary', 'bg-dark', 'bg-primary']; ?>
      <?php foreach ($d['services'] as $i => $s): $p = $pct((int) $s['n'], $d['servicesTotal']); ?>
        <div class="<?= $i ? 'mt-3' : 'mt-2' ?>">
          <div class="d-flex justify-content-between"><small><?= e($s['service_name']) ?></small><small><?= (int) $s['n'] ?> (<?= $p ?>%)</small></div>
          <div class="progress progress-md mt-2"><div class="progress-bar <?= $bars[$i % count($bars)] ?>" role="progressbar" style="width: <?= $p ?>%"></div></div>
        </div>
      <?php endforeach; ?>
      <div class="small text-muted mt-4 mb-2">New patient sign-ups, last 30 days: <strong><?= array_sum($d['signups']) ?></strong></div>
      <div style="position:relative;height:120px"><canvas id="salesTopChart"></canvas></div>
    </div></div>
  </div>
  <div class="col-lg-8 d-flex grid-margin stretch-card">
    <div class="card"><div class="card-body">
      <div class="d-flex flex-wrap justify-content-between">
        <h4 class="card-title mb-3">Oldest requests waiting</h4>
        <a href="<?= url('requests') ?>" class="btn btn-sm btn-light">All requests</a>
      </div>
      <?php if (!$queue): ?><p class="text-muted mb-0">No request is waiting. Well done!</p><?php else: ?>
      <div class="table-responsive"><table class="table">
        <tbody>
        <?php foreach ($queue as $q): ?>
          <tr class="<?= $q['created_at'] < $overdueSince ? 'request-old' : '' ?>">
            <td><div class="d-flex align-items-center"><?= avatar(null, $q['patient_name'], 34) ?>
              <div class="ml-2"><div class="font-weight-bold"><?= e($q['patient_name']) ?></div><small class="text-muted"><?= e($q['service_name']) ?></small></div></div></td>
            <td><small class="text-muted d-block">Preferred</small><?= fmt_date($q['requested_date']) ?> · <?= e(window_label($q['preferred_window'])) ?></td>
            <td><small class="text-muted d-block">Waiting</small><?= e(time_ago($q['created_at'])) ?></td>
            <td class="text-right"><a href="<?= url('requests/show/' . $q['appointment_id']) ?>" class="btn btn-sm btn-primary">Review</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php endif; ?>
    </div></div>
  </div>
</div>

<script>
  window.clinicDashboard = <?= json_encode([
      'handled' => $d['handled'],
      'events' => $d['events'],
      'months' => $d['months'],
      'days30' => $d['days30'],
      'signups' => ['labels' => $d['days30']['labels'], 'data' => $d['signups']],
  ]) ?>;
</script>
