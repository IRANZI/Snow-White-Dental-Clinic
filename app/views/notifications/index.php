<div class="page-head-row">
  <h3>Notifications</h3>
  <form method="post" action="<?= url('notifications/readall') ?>"><?= csrf_field() ?><button class="btn btn-light">Mark all as read</button></form>
</div>
<div class="card"><div class="card-body">
  <?php if (!$rows): ?><p class="text-muted mb-0">No notification yet.</p><?php endif; ?>
  <div class="list-group">
    <?php foreach ($rows as $n): ?>
      <a href="<?= url('notifications/open/' . $n['notification_id']) ?>" class="list-group-item list-group-item-action<?= $n['is_read'] ? '' : ' font-weight-bold' ?>">
        <div class="d-flex justify-content-between"><span><?= e($n['title']) ?></span><small class="text-muted text-nowrap ml-2"><?= fmt_datetime($n['created_at']) ?></small></div>
        <?php if ($n['body']): ?><div class="small text-muted font-weight-normal"><?= nl2br(e($n['body'])) ?></div><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </div>
</div></div>
