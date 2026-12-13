<div class="page-head-row">
  <h3><?= e($title) ?></h3>
  <div>
    <form method="post" action="<?= url('roles/defaults/' . $role['role_id']) ?>" class="d-inline" data-confirm="Replace this role's menus with the defaults?"><?= csrf_field() ?><button class="btn btn-light">Restore defaults</button></form>
    <a href="<?= url('roles') ?>" class="btn btn-light">Back</a>
  </div>
</div>
<form method="post" action="<?= url('roles/edit/' . $role['role_id']) ?>">
  <?= csrf_field() ?>
  <div class="card mb-4"><div class="card-body">
    <div class="form-group mb-0"><label>Role name</label><input name="role_name" class="form-control" value="<?= e($role['role_name']) ?>" style="max-width:360px"></div>
  </div></div>
  <div class="row">
    <?php foreach ($groups as $group => $items): ?>
      <div class="col-md-6 col-xl-4 grid-margin"><div class="card h-100"><div class="card-body">
        <h4 class="card-title"><?= e($group) ?></h4>
        <?php foreach ($items as $link => $m): ?>
          <div class="d-flex align-items-center mb-2">
            <input type="checkbox" id="m-<?= e(str_replace('/', '-', $link)) ?>" name="menus[]" value="<?= e($link) ?>" style="width:18px;height:18px" <?= checked(in_array($link, $held, true)) ?>>
            <label for="m-<?= e(str_replace('/', '-', $link)) ?>" class="mb-0 ml-2"><i class="<?= e($m[1]) ?> text-primary"></i> <?= e($m[0]) ?> <small class="text-muted">/<?= e($link) ?></small></label>
          </div>
        <?php endforeach; ?>
      </div></div></div>
    <?php endforeach; ?>
  </div>
  <button class="btn btn-primary btn-lg mb-4">Save menus</button>
  <button name="all" value="1" class="btn btn-outline-primary btn-lg mb-4" data-confirm="Give this role every menu?">Give all menus</button>
</form>
