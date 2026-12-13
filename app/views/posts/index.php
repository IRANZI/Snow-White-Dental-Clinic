<div class="page-head-row"><h3>Announcements</h3><a href="<?= url('posts/create') ?>" class="btn btn-primary"><i class="typcn typcn-plus"></i> New announcement</a></div>
<p class="text-muted small">Published announcements show in the "Latest updates" box on the home page and on the News page. Subscribers are emailed automatically when an announcement is published (<?= (int) $active ?> active).</p>
<div class="card mb-4"><div class="card-body">
  <?php if (!$rows): ?><p class="text-muted mb-0">No announcement yet.</p><?php else: ?>
  <div class="table-responsive"><table class="table table-hover">
    <thead><tr><th></th><th>Announcement</th><th>Publication</th><th>Emailed</th><th></th></tr></thead>
    <tbody><?php foreach ($rows as $p): ?>
      <?php $publishAt = $p['published_at'] ?: $p['created_at']; $scheduled = $p['is_published'] && strtotime($publishAt) > time(); ?>
      <tr class="<?= $p['is_published'] && !$scheduled ? '' : 'text-muted' ?>">
        <td><?php if ($p['image']): ?><img src="<?= e(asset($p['image'])) ?>" alt="" style="width:64px;height:44px;object-fit:cover;border-radius:6px"><?php endif; ?></td>
        <td><strong><?= e($p['title']) ?></strong></td>
        <td><small><?= fmt_datetime($publishAt) ?></small><br>
          <?php if (!$p['is_published']): ?><span class="badge badge-secondary">Draft</span>
          <?php elseif ($scheduled): ?><span class="badge badge-info">Scheduled</span>
          <?php else: ?><span class="badge badge-success">Published</span><?php endif; ?>
        </td>
        <td><?= $p['emailed_at'] ? fmt_datetime($p['emailed_at']) . '<br><small>' . (int) $p['emailed_count'] . ' sent</small>' : '<span class="text-muted">not yet</span>' ?></td>
        <td class="text-nowrap">
          <a href="<?= url('posts/edit/' . $p['post_id']) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
          <?php if ($p['is_published'] && !$scheduled): ?>
            <form method="post" action="<?= url('posts/send/' . $p['post_id']) ?>" class="d-inline" data-confirm="Email this announcement to <?= (int) $active ?> subscriber(s)?"><?= csrf_field() ?><button class="btn btn-sm btn-light"><i class="typcn typcn-mail"></i> Email subscribers</button></form>
          <?php endif; ?>
          <form method="post" action="<?= url('posts/delete/' . $p['post_id']) ?>" class="d-inline" data-confirm="Delete this announcement?"><?= csrf_field() ?><button class="btn btn-sm btn-link text-danger">Delete</button></form>
        </td>
      </tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</div></div>

<div class="card" id="subscribers"><div class="card-body">
  <h4 class="card-title">Subscribers <span class="badge badge-primary"><?= (int) $active ?> active</span></h4>
  <p class="text-muted small">People who subscribed with the form at the bottom of the website. Each email they receive has an unsubscribe link.</p>
  <?php if (!$subscribers): ?><p class="text-muted mb-0">Nobody has subscribed yet.</p><?php else: ?>
  <div class="table-responsive"><table class="table table-sm">
    <thead><tr><th>Email</th><th>Since</th><th>Status</th><th></th></tr></thead>
    <tbody><?php foreach ($subscribers as $s): ?>
      <tr class="<?= $s['status'] === 'active' ? '' : 'text-muted' ?>">
        <td><a href="mailto:<?= e($s['email']) ?>"><?= e($s['email']) ?></a></td>
        <td><?= fmt_date($s['created_at']) ?></td>
        <td><?= $s['status'] === 'active' ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-secondary">Unsubscribed</span>' ?></td>
        <td><form method="post" action="<?= url('posts/removesubscriber/' . $s['subscriber_id']) ?>" data-confirm="Remove this subscriber?"><?= csrf_field() ?><button class="btn btn-sm btn-link text-danger p-0">remove</button></form></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</div></div>
