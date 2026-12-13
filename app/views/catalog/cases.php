<div class="page-head-row"><h3><?= e($title) ?></h3><a href="<?= url('catalog') ?>" class="btn btn-light">Back to services</a></div>
<p class="text-muted small">Cases the clinic treated for <strong><?= e($s['service_name']) ?></strong>. Active cases show on the
  <a href="<?= url('services/' . $s['service_id']) ?>" target="_blank">service page</a> and in the booking form when a patient chooses this service.
  Photo consent must be confirmed before a case photo can be published. Text-only cases are allowed.</p>
<div class="row">
  <div class="col-lg-7 grid-margin">
    <?php if (!$rows): ?><div class="card"><div class="card-body text-muted">No case yet for this service.</div></div><?php endif; ?>
    <?php foreach ($rows as $c): ?>
      <div class="card mb-3<?= $c['is_active'] ? '' : ' text-muted' ?>"><div class="card-body">
        <div class="d-flex justify-content-between flex-wrap">
          <strong><?= e($c['title']) ?></strong>
          <span><?= $c['is_active'] ? '<span class="badge badge-success">Shown</span>' : '<span class="badge badge-secondary">Hidden</span>' ?>
            <?php if (($c['before_image'] || $c['after_image']) && !$c['photo_consent']): ?><span class="badge badge-warning">Photos hidden: consent not confirmed</span><?php endif; ?>
          </span>
        </div>
        <div class="d-flex mt-2" style="gap:8px">
          <?php foreach (['before_image' => 'Before', 'after_image' => 'After'] as $f => $label): if (!$c[$f]) continue; ?>
            <figure class="mb-0 text-center"><img src="<?= e(asset($c[$f])) ?>" alt="<?= $label ?>" style="width:140px;height:100px;object-fit:cover;border-radius:8px"><figcaption class="small"><?= $label ?></figcaption></figure>
          <?php endforeach; ?>
        </div>
        <?php if ($c['description']): ?><p class="mt-2 mb-2 small"><?= nl2br(e($c['description'])) ?></p><?php endif; ?>
        <details class="mb-2"><summary>Edit case</summary>
          <form method="post" action="<?= url('catalog/editcase/' . $c['case_id']) ?>" enctype="multipart/form-data" class="mt-2">
            <?= csrf_field() ?>
            <div class="form-group"><label>Title *</label><input name="title" class="form-control" required maxlength="200" value="<?= e($c['title']) ?>"></div>
            <div class="form-group"><label>Treatment and case description</label><textarea name="description" rows="3" class="form-control"><?= e($c['description']) ?></textarea></div>
            <div class="form-row">
              <?php foreach (['before_image' => 'Before', 'after_image' => 'After'] as $f => $label): ?>
                <div class="form-group col-6"><label><?= $label ?> photo</label><input type="file" name="<?= $f ?>" accept=".jpg,.jpeg,.png,.webp" class="form-control-file">
                  <?php if ($c[$f]): ?><label class="small mt-1"><input type="checkbox" name="remove_<?= $f ?>" value="1"> Remove current photo</label><?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="form-check mb-3">
              <input type="checkbox" class="form-check-input" id="consent-<?= (int) $c['case_id'] ?>" name="photo_consent" value="1"<?= checked($c['photo_consent']) ?>>
              <label class="form-check-label" for="consent-<?= (int) $c['case_id'] ?>">Patient has consented to share these photos, and the images contain no identifying information.</label>
            </div>
            <button class="btn btn-sm btn-primary">Save case</button>
          </form>
        </details>
        <form method="post" action="<?= url('catalog/togglecase/' . $c['case_id']) ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-light"><?= $c['is_active'] ? 'Hide' : 'Show' ?></button></form>
        <form method="post" action="<?= url('catalog/removecase/' . $c['case_id']) ?>" class="d-inline" data-confirm="Delete this case and its photos?"><?= csrf_field() ?><button class="btn btn-sm btn-link text-danger">Delete</button></form>
      </div></div>
    <?php endforeach; ?>
  </div>
  <div class="col-lg-5 grid-margin"><div class="card"><div class="card-body">
    <h4 class="card-title">Add a case</h4>
    <form method="post" action="<?= url('catalog/cases/' . $s['service_id']) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="form-group"><label>Title *</label><input name="title" class="form-control" required maxlength="200" value="<?= e(old('title')) ?>" placeholder="e.g. Front tooth restored after a fall"></div>
      <div class="form-group"><label>Treatment and case description</label><textarea name="description" rows="4" class="form-control"><?= e(old('description')) ?></textarea></div>
      <div class="form-row">
        <div class="form-group col-6"><label>Before photo</label><input type="file" name="before_image" accept=".jpg,.jpeg,.png,.webp" class="form-control-file"></div>
        <div class="form-group col-6"><label>After photo</label><input type="file" name="after_image" accept=".jpg,.jpeg,.png,.webp" class="form-control-file"></div>
      </div>
      <div class="form-check mb-3">
        <input type="checkbox" class="form-check-input" id="consent-new" name="photo_consent" value="1"<?= checked(old('photo_consent')) ?>>
        <label class="form-check-label" for="consent-new">If adding photos: patient has consented to share them, and they contain no identifying information.</label>
      </div>
      <button class="btn btn-primary">Add case</button>
    </form>
  </div></div></div>
</div>
