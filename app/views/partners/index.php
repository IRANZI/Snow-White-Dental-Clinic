<?php $v = fn($k, $d = '') => old($k, $p[$k] ?? $d); ?>
<div class="page-head-row"><h3>Partners &amp; Insurances</h3><a href="<?= url() ?>#partners" target="_blank" class="btn btn-light">View on website</a></div>
<p class="text-muted small">Shown at the bottom of every website page under "Our partners". Only <strong>enabled</strong> ones are shown to the public.</p>
<div class="row">
  <div class="col-lg-7 grid-margin"><div class="card"><div class="card-body">
    <?php if (!$rows): ?><p class="text-muted mb-0">No partner yet. Add the first one with the form.</p><?php else: ?>
    <div class="table-responsive"><table class="table table-hover">
      <thead><tr><th>Order</th><th></th><th>Name</th><th>Website</th><th></th></tr></thead>
      <tbody><?php foreach ($rows as $i => $r): ?>
        <tr class="<?= $r['is_active'] ? '' : 'text-muted' ?>">
          <td class="text-nowrap">
            <form method="post" action="<?= url('partners/move/' . $r['partner_id'] . '/up') ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-link btn-sm p-0" <?= $i === 0 ? 'disabled' : '' ?> title="Move up">&uarr;</button></form>
            <form method="post" action="<?= url('partners/move/' . $r['partner_id'] . '/down') ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-link btn-sm p-0 ml-1" <?= $i === count($rows) - 1 ? 'disabled' : '' ?> title="Move down">&darr;</button></form></td>
          <td><?php if ($r['logo']): ?><img src="<?= e(asset($r['logo'])) ?>" alt="" style="width:70px;height:40px;object-fit:contain;background:#fff;border-radius:6px"><?php endif; ?></td>
          <td><strong><?= e($r['partner_name']) ?></strong><br><small><?= e($r['partner_type']) ?></small></td>
          <td class="small"><?= $r['website'] ? '<a href="' . e($r['website']) . '" target="_blank" rel="noopener">link</a>' : '' ?></td>
          <td class="text-nowrap">
            <form method="post" action="<?= url('partners/toggle/' . $r['partner_id']) ?>" class="d-inline"><?= csrf_field() ?>
              <button class="btn btn-sm <?= $r['is_active'] ? 'btn-success' : 'btn-light' ?>" title="Click to <?= $r['is_active'] ? 'disable' : 'enable' ?>"><?= $r['is_active'] ? 'Enabled' : 'Disabled' ?></button></form>
            <a href="<?= url('partners/edit/' . $r['partner_id']) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
            <form method="post" action="<?= url('partners/delete/' . $r['partner_id']) ?>" class="d-inline" data-confirm="Delete <?= e($r['partner_name']) ?>?"><?= csrf_field() ?><button class="btn btn-sm btn-link text-danger">Delete</button></form>
          </td>
        </tr>
      <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
  </div></div></div>
  <div class="col-lg-5 grid-margin"><div class="card"><div class="card-body">
    <h4 class="card-title"><?= $p ? 'Edit ' . e($p['partner_name']) : 'Add a partner or insurance' ?></h4>
    <form method="post" action="<?= url($p ? 'partners/edit/' . $p['partner_id'] : 'partners/create') ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="form-group"><label>Name *</label><input name="partner_name" class="form-control" required maxlength="150" value="<?= e($v('partner_name')) ?>" placeholder="e.g. RSSB, Radiant, MMI, Britam"></div>
      <div class="form-group"><label>Type</label>
        <select name="partner_type" class="form-control">
          <?php foreach (['Insurance', 'Partner', 'Supplier', 'Other'] as $t): ?><option<?= selected($v('partner_type', 'Insurance'), $t) ?>><?= $t ?></option><?php endforeach; ?>
        </select></div>
      <div class="form-group"><label>Logo (optional, JPG, PNG, WebP)</label><input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp" class="form-control-file">
        <?php if (!empty($p['logo'])): ?><img src="<?= e(asset($p['logo'])) ?>" alt="" class="mt-2" style="width:120px;background:#fff;border-radius:6px"><?php endif; ?>
        <small class="d-block text-muted">Without a logo, the name is shown.</small></div>
      <div class="form-group"><label>Website (optional)</label><input type="url" name="website" class="form-control" value="<?= e($v('website')) ?>" placeholder="https://"></div>
      <div class="form-group"><label>Show on the website?</label>
        <select name="is_active" class="form-control"><option value="1"<?= selected($v('is_active', 1), 1) ?>>Enabled (shown)</option><option value="0"<?= selected($v('is_active', 1), 0) ?>>Disabled (hidden)</option></select></div>
      <button class="btn btn-primary">Save</button>
      <?php if ($p): ?><a href="<?= url('partners') ?>" class="btn btn-light">Cancel</a><?php endif; ?>
    </form>
  </div></div></div>
</div>
