<div class="page-head-row"><h3><?= e($title) ?></h3><a href="<?= url('schedules') ?>" class="btn btn-light">Back</a></div>
<div class="row">
  <div class="col-lg-7 grid-margin"><div class="card"><div class="card-body">
    <h4 class="card-title">Working days and hours</h4>
    <form method="post" action="<?= url('schedules/edit/' . $d['staff_id']) ?>">
      <?= csrf_field() ?>
      <table class="table table-sm">
        <thead><tr><th>Day</th><th>Start</th><th>End</th><th>Slot (min)</th></tr></thead>
        <tbody><?php for ($day = 1; $day <= 7; $day++): $h = $hours[$day] ?? null; ?>
          <tr><td><input type="checkbox" name="works[<?= $day ?>]" value="1" style="width:16px;height:16px" <?= checked($h) ?>> <?= day_name($day) ?></td>
            <td><input type="time" name="start[<?= $day ?>]" class="form-control form-control-sm" value="<?= e($h ? substr($h['start_time'], 0, 5) : '08:00') ?>"></td>
            <td><input type="time" name="end[<?= $day ?>]" class="form-control form-control-sm" value="<?= e($h ? substr($h['end_time'], 0, 5) : '17:00') ?>"></td>
            <td><input type="number" min="5" step="5" name="slot[<?= $day ?>]" class="form-control form-control-sm" value="<?= (int) ($h['slot_interval'] ?? 15) ?>"></td></tr>
        <?php endfor; ?></tbody>
      </table>
      <button class="btn btn-primary">Save schedule</button>
    </form>
  </div></div></div>
  <div class="col-lg-5 grid-margin"><div class="card"><div class="card-body">
    <h4 class="card-title">Leave and blocked days</h4>
    <form method="post" action="<?= url('schedules/block/' . $d['staff_id']) ?>" class="mb-3">
      <?= csrf_field() ?>
      <div class="form-row">
        <div class="col-6 mb-2"><label class="small">From</label><input type="date" name="from" class="form-control" required min="<?= date('Y-m-d') ?>"></div>
        <div class="col-6 mb-2"><label class="small">To</label><input type="date" name="to" class="form-control" min="<?= date('Y-m-d') ?>"></div>
      </div>
      <input name="reason" class="form-control mb-2" placeholder="Reason (leave, training...)">
      <button class="btn btn-warning btn-sm">Block these days</button>
    </form>
    <ul class="list-unstyled mb-0"><?php foreach ($blocked as $b): ?>
      <li class="d-flex justify-content-between align-items-center mb-1"><span><?= fmt_date($b['block_date'], 'D d M Y') ?> <small class="text-muted"><?= e($b['reason']) ?></small></span>
        <form method="post" action="<?= url('schedules/unblock/' . $b['block_id']) ?>"><?= csrf_field() ?><button class="btn btn-link btn-sm text-danger p-0">remove</button></form></li>
    <?php endforeach; ?></ul>
  </div></div></div>
</div>
