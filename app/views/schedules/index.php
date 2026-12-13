<div class="page-head-row"><h3>Schedules</h3></div>
<div class="card mb-4"><div class="card-body">
  <h4 class="card-title">Dentists' working hours</h4>
  <div class="table-responsive"><table class="table table-sm table-bordered">
    <thead class="thead-light"><tr><th>Dentist</th><?php for ($d = 1; $d <= 7; $d++): ?><th><?= substr(day_name($d), 0, 3) ?></th><?php endfor; ?><th></th></tr></thead>
    <tbody>
    <?php if (!$dentists): ?><tr><td colspan="9" class="text-muted">No dentist yet. Add one under Dentists &amp; Staff.</td></tr><?php endif; ?>
    <?php foreach ($dentists as $d): ?>
      <tr><td><?= e($d['user_names']) ?><?= $d['staff_status'] !== 'active' ? ' <span class="badge badge-warning">' . e(str_replace('_', ' ', $d['staff_status'])) . '</span>' : '' ?></td>
        <?php for ($day = 1; $day <= 7; $day++): $h = $hours[$d['staff_id']][$day] ?? null; ?>
          <td class="small"><?= $h ? fmt_time($h['start_time']) . '-' . fmt_time($h['end_time']) : '<span class="text-muted">-</span>' ?></td>
        <?php endfor; ?>
        <td><a href="<?= url('schedules/edit/' . $d['staff_id']) ?>" class="btn btn-sm btn-outline-primary">Edit</a></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div></div>
<div class="row">
  <div class="col-lg-6 grid-margin"><div class="card h-100"><div class="card-body">
    <h4 class="card-title">Clinic opening hours</h4>
    <form method="post" action="<?= url('schedules/clinic') ?>">
      <?= csrf_field() ?>
      <table class="table table-sm"><tbody>
      <?php foreach ($clinic as $c): $day = (int) $c['day_of_week']; ?>
        <tr><td><input type="checkbox" name="open[<?= $day ?>]" value="1" style="width:16px;height:16px" <?= checked(!$c['is_closed']) ?>> <?= day_name($day) ?></td>
          <td><input type="time" name="open_time[<?= $day ?>]" class="form-control form-control-sm" value="<?= e(substr((string) $c['open_time'], 0, 5) ?: '00:00') ?>"></td>
          <td><input type="time" name="close_time[<?= $day ?>]" class="form-control form-control-sm" value="<?= e(substr((string) $c['close_time'], 0, 5) ?: '23:59') ?>"></td></tr>
      <?php endforeach; ?>
      </tbody></table>
      <button class="btn btn-primary btn-sm">Save opening hours</button>
    </form>
  </div></div></div>
  <div class="col-lg-6 grid-margin"><div class="card h-100"><div class="card-body">
    <h4 class="card-title">Upcoming blocked days (leave)</h4>
    <?php if (!$blocked): ?><p class="text-muted">None.</p><?php endif; ?>
    <ul class="list-unstyled"><?php foreach ($blocked as $b): ?><li class="mb-1"><?= fmt_date($b['block_date'], 'D d M Y') ?> · <?= e($b['user_names']) ?> <small class="text-muted"><?= e($b['reason']) ?></small></li><?php endforeach; ?></ul>
  </div></div></div>
</div>
