<?php $kind = fn($r) => $r['dir'] === 'in' ? (Stock::IN_SOURCES[$r['kind']] ?? $r['kind']) : (Stock::OUT_REASONS[$r['kind']] ?? $r['kind']); ?>
<div class="page-head-row">
  <h3>Stock</h3>
  <div>
    <?php if (Auth::can('stock/receive')): ?><a href="<?= url('stock/receive') ?>" class="btn btn-success"><i class="typcn typcn-download"></i> Stock In</a><?php endif; ?>
    <?php if (Auth::can('stock/issue')): ?><a href="<?= url('stock/issue') ?>" class="btn btn-outline-danger"><i class="typcn typcn-upload"></i> Stock Out</a><?php endif; ?>
    <?php if (Auth::can('stock/count')): ?><a href="<?= url('stock/count') ?>" class="btn btn-light"><i class="typcn typcn-clipboard"></i> Stock Count</a><?php endif; ?>
  </div>
</div>
<div class="alert alert-info small">
  <strong>How stock moves:</strong> medicines come <strong>in</strong> through <em>Stock In</em> (a purchase or delivery from a supplier).
  They go <strong>out</strong> automatically when a dentist or the Administrator gives a medicine to a patient (<em>Medicine Assignment</em>),
  or through <em>Stock Out</em> when they expire, break, get lost or are returned to the supplier. A <em>Stock Count</em> corrects the system to what is really on the shelf.
</div>
<div class="row">
  <?php foreach ([['Medicines in use', count($rows), 'primary', 'stock'], ['Low - reorder', $low, 'warning', 'reports/stock?level=low'],
                  ['Out of stock', $out, 'danger', 'reports/stock?level=out'], ['Batches expiring in 60 days', $expiring, 'info', 'reports/expiry?days=60']] as [$l, $v, $c, $link]): ?>
    <div class="col-6 col-xl-3 grid-margin stretch-card"><div class="card stat-card<?= $c === 'danger' && $v ? ' highlight' : '' ?>"><a class="text-reset" href="<?= url($link) ?>"><div class="card-body">
      <div class="stat-value text-<?= $c ?>"><?= (int) $v ?></div><div class="stat-label"><?= e($l) ?></div>
    </div></a></div></div>
  <?php endforeach; ?>
</div>
<div class="row">
  <div class="col-xl-7 grid-margin"><div class="card"><div class="card-body">
    <h4 class="card-title">Stock levels</h4>
    <div class="table-responsive"><table class="table table-sm table-hover">
      <thead><tr><th>Medicine</th><th>Category</th><th class="text-right">In stock</th><th class="text-right">Reorder at</th><th>Level</th><th></th></tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="6" class="text-muted">No medicine yet. <a href="<?= url('medicines/create') ?>">Register one</a>.</td></tr><?php endif; ?>
      <?php foreach ($rows as $m): $lvl = $m['stock_qty'] <= 0 ? ['Out', 'danger'] : ($m['stock_qty'] <= $m['reorder_level'] ? ['Low', 'warning'] : ['OK', 'success']); ?>
        <tr><td><?= e($m['medicine_name'] . ' ' . $m['strength']) ?></td><td><?= e($m['category_name']) ?></td>
          <td class="text-right font-weight-bold"><?= e(Stock::qty($m['stock_qty'])) ?> <small class="text-muted"><?= e($m['unit_abbr']) ?></small></td>
          <td class="text-right"><?= e(Stock::qty($m['reorder_level'])) ?></td>
          <td><span class="badge badge-<?= $lvl[1] ?>"><?= $lvl[0] ?></span></td>
          <td class="text-nowrap">
            <?php if (Auth::can('stock/receive')): ?><a href="<?= url('stock/receive?medicine=' . $m['medicine_id']) ?>" class="btn btn-link btn-sm p-0 mr-2" title="Stock in">+ in</a><?php endif; ?>
            <?php if (Auth::can('stock/card')): ?><a href="<?= url('stock/card/' . $m['medicine_id']) ?>" class="btn btn-link btn-sm p-0">card</a><?php endif; ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div></div></div>
  <div class="col-xl-5 grid-margin"><div class="card"><div class="card-body">
    <h4 class="card-title">Latest movements</h4>
    <?php if (!$recent): ?><p class="text-muted mb-0">No movement yet.</p><?php endif; ?>
    <ul class="list-unstyled mb-0">
      <?php foreach ($recent as $r): ?>
        <li class="d-flex justify-content-between border-bottom py-2">
          <span><strong class="<?= $r['dir'] === 'in' ? 'text-success' : 'text-danger' ?>"><?= $r['dir'] === 'in' ? '+' : '-' ?><?= e(Stock::qty($r['quantity'])) ?></strong>
            <?= e($r['medicine_name']) ?><br><small class="text-muted"><?= e($kind($r)) ?> · <?= e($r['user_names']) ?></small></span>
          <small class="text-muted text-nowrap"><?= fmt_datetime($r['at']) ?></small>
        </li>
      <?php endforeach; ?>
    </ul>
  </div></div></div>
</div>
