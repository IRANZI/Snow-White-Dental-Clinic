<?php $v = fn($k, $d = '') => old($k, $s[$k] ?? $d); ?>
<div class="page-head-row"><h3><?= e($title) ?></h3><a href="<?= url('catalog') ?>" class="btn btn-light">Back</a></div>
<div class="row"><div class="col-lg-8"><div class="card"><div class="card-body">
  <form method="post" action="<?= url($s ? 'catalog/edit/' . $s['service_id'] : 'catalog/create') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group col-md-6"><label>Service name *</label><input name="service_name" class="form-control" required value="<?= e($v('service_name')) ?>"></div>
      <div class="form-group col-md-4"><label>Category</label><input name="category" class="form-control" value="<?= e($v('category')) ?>"></div>
      <div class="form-group col-md-2"><label>Duration (min) *</label><input type="number" min="5" max="480" step="5" name="duration_min" class="form-control" required value="<?= e($v('duration_min', 45)) ?>"></div>
    </div>
    <div class="form-group"><label>Description (public)</label><textarea name="description" rows="3" class="form-control"><?= e($v('description')) ?></textarea></div>
    <div class="form-row">
      <div class="form-group col-md-6"><label>Picture (JPG, PNG, WebP, max 5 MB)</label><input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="form-control-file">
        <?php if (!empty($s['image'])): ?><img src="<?= e(asset($s['image'])) ?>" alt="" class="mt-2" style="width:180px;border-radius:8px"><?php endif; ?></div>
      <div class="form-group col-md-3"><label>Status</label><select name="is_active" class="form-control"><option value="1"<?= selected($v('is_active', 1), 1) ?>>Active</option><option value="0"<?= selected($v('is_active', 1), 0) ?>>Inactive</option></select></div>
      <div class="form-group col-md-3"><label>Pediatric service?</label><select name="is_pediatric" class="form-control"><option value="0"<?= selected($v('is_pediatric', 0), 0) ?>>No</option><option value="1"<?= selected($v('is_pediatric', 0), 1) ?>>Yes</option></select></div>
    </div>
    <button class="btn btn-primary">Save service</button>
  </form>
</div></div></div></div>
