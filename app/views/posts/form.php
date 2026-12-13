<?php
$v = fn($k, $d = '') => old($k, $p[$k] ?? $d);
$publishDefault = $p && !empty($p['published_at'])
    ? date('Y-m-d\TH:i', strtotime($p['published_at']))
    : date('Y-m-d\TH:i');
$publishValue = old('published_at', $publishDefault);
?>
<div class="page-head-row"><h3><?= e($title) ?></h3><a href="<?= url('posts') ?>" class="btn btn-light">Back</a></div>
<div class="row"><div class="col-lg-8"><div class="card"><div class="card-body">
  <form method="post" action="<?= url($p ? 'posts/edit/' . $p['post_id'] : 'posts/create') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="form-group"><label>Title *</label><input name="title" class="form-control" required maxlength="200" value="<?= e($v('title')) ?>"></div>
    <div class="form-group"><label>Text *</label><textarea name="body" rows="8" class="form-control" required><?= e($v('body')) ?></textarea>
      <small class="text-muted">Leave an empty line between paragraphs.</small></div>
    <div class="form-row">
      <div class="form-group col-md-6"><label>Picture (optional, JPG, PNG, WebP, max 5 MB)</label><input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="form-control-file">
        <?php if (!empty($p['image'])): ?><img src="<?= e(asset($p['image'])) ?>" alt="" class="mt-2" style="width:180px;border-radius:8px"><?php endif; ?></div>
      <div class="form-group col-md-6"><label>Status</label><select name="is_published" class="form-control">
        <option value="1"<?= selected($v('is_published', 1), 1) ?>>Published (shown on the website)</option>
        <option value="0"<?= selected($v('is_published', 1), 0) ?>>Draft (hidden)</option></select></div>
      <div class="form-group col-md-6"><label>Publish date and time</label>
        <input type="datetime-local" name="published_at" class="form-control" value="<?= e($publishValue) ?>">
        <small class="text-muted">A future date schedules publication. Subscribers are emailed when it becomes public.</small></div>
    </div>
    <button class="btn btn-primary">Save announcement</button>
  </form>
</div></div></div></div>
