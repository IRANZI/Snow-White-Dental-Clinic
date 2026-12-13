<?php // Shared screen for small lookup tables (categories, units). ?>
<div class="page-head-row"><h3><?= e($title) ?></h3><a href="<?= url('medicines') ?>" class="btn btn-light">Medicines</a></div>
<div class="row">
  <div class="col-lg-4 grid-margin"><div class="card"><div class="card-body">
    <h4 class="card-title"><?= $edit ? 'Edit' : 'Add' ?></h4>
    <form method="post" action="<?= url($route . '/save/' . ($edit['id'] ?? 0)) ?>">
      <?= csrf_field() ?>
      <?php foreach ($columns as $col => $label): ?>
        <div class="form-group"><label><?= e($label) ?></label><input name="<?= $col ?>" class="form-control" value="<?= e(old($col, $edit[$col] ?? '')) ?>"<?= $col === array_key_first($columns) ? ' required' : '' ?>></div>
      <?php endforeach; ?>
      <button class="btn btn-primary">Save</button>
      <?php if ($edit): ?><a href="<?= url($route) ?>" class="btn btn-light">Cancel</a><?php endif; ?>
    </form>
  </div></div></div>
  <div class="col-lg-8 grid-margin"><div class="card"><div class="card-body">
    <div class="table-responsive"><table class="table table-hover">
      <thead><tr><?php foreach ($columns as $label): ?><th><?= e($label) ?></th><?php endforeach; ?><th>Medicines</th><th></th></tr></thead>
      <tbody><?php foreach ($rows as $r): ?>
        <tr><?php foreach ($columns as $col => $label): ?><td><?= e($r[$col]) ?></td><?php endforeach; ?><td><?= (int) $r['used'] ?></td>
          <td class="text-nowrap"><a href="<?= url($route . '/edit/' . $r['id']) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
            <?php if (!$r['used']): ?><form method="post" action="<?= url($route . '/delete/' . $r['id']) ?>" class="d-inline" data-confirm="Delete this entry?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger">Delete</button></form><?php endif; ?></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
  </div></div></div>
</div>
