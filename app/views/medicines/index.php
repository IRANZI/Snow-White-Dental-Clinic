<div class="page-head-row">
  <h3>Medicines</h3>
  <div>
    <a href="<?= url('categories') ?>" class="btn btn-light">Categories</a>
    <a href="<?= url('units') ?>" class="btn btn-light">Units</a>
    <a href="<?= url('assignment') ?>" class="btn btn-outline-primary">Assignments</a>
    <a href="<?= url('medicines/create') ?>" class="btn btn-primary"><i class="typcn typcn-plus"></i> Register medicine</a>
  </div>
</div>
<div class="card mb-4"><div class="card-body">
  <form class="form-row align-items-end" method="get" action="<?= url('medicines') ?>">
    <div class="col-md-4 mb-2"><label class="small">Name</label><input name="q" class="form-control" value="<?= e(input('q')) ?>"></div>
    <div class="col-md-3 mb-2"><label class="small">Category</label><select name="category" class="form-control"><option value="">All</option>
      <?php foreach ($categories as $c): ?><option value="<?= $c['category_id'] ?>"<?= selected(input('category'), $c['category_id']) ?>><?= e($c['category_name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3 mb-2"><label class="small">Stock</label><select name="low" class="form-control"><option value="">All</option><option value="1"<?= selected(input('low'), '1') ?>>At or below reorder level</option></select></div>
    <div class="col-md-2 mb-2"><button class="btn btn-primary btn-block">Filter</button></div>
  </form>
</div></div>
<div class="card"><div class="card-body">
  <div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Medicine</th><th>Category</th><th>Unit</th><th class="text-right">In stock</th><th class="text-right">Reorder at</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted">No medicine registered yet.</td></tr><?php endif; ?>
    <?php foreach ($rows as $m): $low = $m['stock_qty'] <= $m['reorder_level']; ?>
      <tr><td><strong><?= e($m['medicine_name']) ?></strong> <?= e($m['strength']) ?><br><small class="text-muted"><?= e($m['description']) ?></small></td>
        <td><?= e($m['category_name']) ?></td><td><?= e($m['unit_name']) ?></td>
        <td class="text-right <?= $low ? 'text-danger font-weight-bold' : '' ?>"><?= e(rtrim(rtrim($m['stock_qty'], '0'), '.') ?: '0') ?> <?= e($m['unit_abbr']) ?></td>
        <td class="text-right"><?= e(rtrim(rtrim($m['reorder_level'], '0'), '.') ?: '0') ?></td>
        <td><?= $m['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-secondary">Inactive</span>' ?></td>
        <td><a href="<?= url('medicines/edit/' . $m['medicine_id']) ?>" class="btn btn-sm btn-outline-primary">Edit / stock</a></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div></div>
