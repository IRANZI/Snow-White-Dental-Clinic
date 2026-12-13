<div class="page-head-row"><h3>Website Enquiries</h3></div>
<?php if (!$rows): ?><div class="card"><div class="card-body text-muted">No website enquiry or appointment request yet.</div></div><?php endif; ?>
<?php foreach ($rows as $r): ?>
  <div class="card mb-3<?= $r['is_read'] ? '' : ' border-primary' ?>"><div class="card-body">
    <div class="d-flex justify-content-between flex-wrap">
      <div><strong><?= e($r['full_name']) ?></strong> · <a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a>
        <?php if ($r['phone']): ?> · <a href="<?= e(tel_href($r['phone'])) ?>"><?= e($r['phone']) ?></a><?php endif; ?></div>
      <small class="text-muted"><?= fmt_datetime($r['created_at']) ?></small>
    </div>
    <p class="mt-2 mb-2"><?= nl2br(e($r['message'])) ?></p>
    <?php if (!$r['is_read']): ?><form method="post" action="<?= url('enquiries/read/' . $r['enquiry_id']) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-primary">Mark as handled</button></form><?php endif; ?>
  </div></div>
<?php endforeach; ?>
