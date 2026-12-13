<div class="page-head-row"><h3>Patient Feedback</h3><a href="<?= url('testimonials') ?>" target="_blank" class="btn btn-light">View on website</a></div>
<p class="text-muted small">Feedback sent from the website's Testimonials page. Only what you publish is shown to the public (home page and Testimonials page).</p>
<ul class="nav nav-tabs mb-3">
  <?php foreach (FeedbackController::STATUSES as $k => $label): ?>
    <li class="nav-item"><a class="nav-link<?= $status === $k ? ' active' : '' ?>" href="<?= url('feedback?status=' . $k) ?>"><?= e($label) ?>
      <span class="badge badge-<?= $k === 'pending' ? 'warning' : 'light' ?>"><?= (int) ($counts[$k] ?? 0) ?></span></a></li>
  <?php endforeach; ?>
</ul>
<?php if (!$rows): ?><div class="card"><div class="card-body text-muted">Nothing here.</div></div><?php endif; ?>
<?php foreach ($rows as $r): ?>
  <div class="card mb-3<?= $r['status'] === 'pending' ? ' border-warning' : '' ?>"><div class="card-body">
    <div class="d-flex justify-content-between flex-wrap">
      <div><strong><?= e($r['full_name']) ?></strong>
        <?php if ($r['email']): ?> · <a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a><?php endif; ?>
        <?php if ($r['service_name']): ?> · <span class="badge badge-info"><?= e($r['service_name']) ?></span><?php endif; ?>
        <?php if ($r['rating']): ?> · <span class="text-warning" title="<?= (int) $r['rating'] ?> of 5"><?= str_repeat('★', (int) $r['rating']) ?><span class="text-muted"><?= str_repeat('☆', 5 - (int) $r['rating']) ?></span></span><?php endif; ?>
      </div>
      <small class="text-muted"><?= fmt_datetime($r['created_at']) ?></small>
    </div>
    <p class="mt-2 mb-2"><?= nl2br(e($r['message'])) ?></p>
    <div class="d-flex flex-wrap" style="gap:6px">
      <?php if ($r['status'] !== 'published'): ?>
        <form method="post" action="<?= url('feedback/publish/' . $r['feedback_id']) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-success"><i class="typcn typcn-tick"></i> Publish on website</button></form>
      <?php endif; ?>
      <?php if ($r['status'] !== 'hidden'): ?>
        <form method="post" action="<?= url('feedback/hide/' . $r['feedback_id']) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-light"><?= $r['status'] === 'published' ? 'Unpublish' : 'Do not publish' ?></button></form>
      <?php endif; ?>
      <form method="post" action="<?= url('feedback/delete/' . $r['feedback_id']) ?>" data-confirm="Delete this feedback for good?"><?= csrf_field() ?><button class="btn btn-sm btn-link text-danger">Delete</button></form>
    </div>
  </div></div>
<?php endforeach; ?>
