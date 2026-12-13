<div class="page-head-row">
  <h3>Messages</h3>
  <div class="btn-group">
    <a href="<?= url('messages') ?>" class="btn btn-<?= $unreadOnly ? 'light' : 'primary' ?>">All</a>
    <a href="<?= url('messages?unread=1') ?>" class="btn btn-<?= $unreadOnly ? 'primary' : 'light' ?>">Unread</a>
  </div>
</div>
<div class="card"><div class="card-body">
  <?php if (!$threads): ?><p class="text-muted mb-0">No conversation<?= $unreadOnly ? ' with unread messages' : '' ?>. To write to a patient, open the patient and choose "Message".</p><?php endif; ?>
  <div class="list-group">
    <?php foreach ($threads as $t): ?>
      <a href="<?= url('messages/thread/' . $t['patient_id']) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-start">
        <div><strong><?= e($t['user_names']) ?></strong> <small class="text-muted"><?= e($t['patient_no']) ?></small>
          <div class="small text-muted"><?= e(mb_strimwidth((string) $t['last_body'], 0, 110, '...')) ?></div></div>
        <div class="text-right text-nowrap"><small class="text-muted"><?= e(time_ago($t['last_at'])) ?></small><br>
          <?php if ($t['unread']): ?><span class="badge badge-danger"><?= (int) $t['unread'] ?> new</span><?php endif; ?></div>
      </a>
    <?php endforeach; ?>
  </div>
</div></div>
