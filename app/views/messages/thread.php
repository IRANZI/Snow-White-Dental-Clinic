<div class="page-head-row">
  <h3><?= e($title) ?></h3>
  <?php if ($mineIsClinic): ?><a href="<?= url('messages') ?>" class="btn btn-light">All conversations</a><?php endif; ?>
</div>
<div class="alert alert-info small">Messages are not for emergencies. For urgent dental problems call <a href="<?= e(tel_href(setting('phone'))) ?>"><strong><?= e(setting('phone')) ?></strong></a>.</div>
<div class="card"><div class="card-body">
  <div class="thread mb-3" id="thread">
    <?php if (!$messages): ?><p class="text-muted text-center my-4">No message yet. Write below.</p><?php endif; ?>
    <?php foreach ($messages as $m): $mine = (bool) $m['from_clinic'] === $mineIsClinic; ?>
      <div class="msg <?= $mine ? 'mine' : 'theirs' ?>">
        <?= nl2br(e($m['body'])) ?>
        <small><?= $m['from_clinic'] ? e($mineIsClinic ? $m['user_names'] : clinic_name()) : e($m['user_names']) ?> · <?= fmt_datetime($m['created_at']) ?></small>
      </div>
    <?php endforeach; ?>
  </div>
  <form method="post" action="<?= url('messages/send/' . $patient['patient_id']) ?>">
    <?= csrf_field() ?>
    <div class="input-group">
      <textarea name="body" class="form-control" rows="2" required placeholder="Write your message..."></textarea>
      <div class="input-group-append"><button class="btn btn-primary">Send</button></div>
    </div>
  </form>
</div></div>
<script>var t = document.getElementById('thread'); t.scrollTop = t.scrollHeight;</script>
