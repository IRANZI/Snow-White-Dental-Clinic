<div class="page-head-row"><h3>Services</h3><a href="<?= url('catalog/create') ?>" class="btn btn-primary"><i class="typcn typcn-plus"></i> New service</a></div>
<div class="card"><div class="card-body">
  <p class="text-muted small">This order is used everywhere: home page, services page and the request form. Inactive services disappear from the website but stay on past appointments.</p>
  <div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Order</th><th></th><th>Service</th><th>Duration</th><th>Dentists</th><th>Status</th><th></th></tr></thead>
    <tbody><?php foreach ($rows as $i => $s): ?>
      <tr class="<?= $s['is_active'] ? '' : 'text-muted' ?>">
        <td class="text-nowrap"><strong><?= (int) $s['display_order'] ?></strong>
          <form method="post" action="<?= url('catalog/move/' . $s['service_id'] . '/up') ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-link btn-sm p-0 ml-2" <?= $i === 0 ? 'disabled' : '' ?> title="Move up">&uarr;</button></form>
          <form method="post" action="<?= url('catalog/move/' . $s['service_id'] . '/down') ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-link btn-sm p-0 ml-1" <?= $i === count($rows) - 1 ? 'disabled' : '' ?> title="Move down">&darr;</button></form></td>
        <td><img src="<?= e(asset($s['image'] ?: 'uploads/site/about.svg')) ?>" alt="" style="width:64px;height:44px;object-fit:cover;border-radius:6px"></td>
        <td><strong><?= e($s['service_name']) ?></strong><?= $s['is_pediatric'] ? ' <span class="badge badge-info">Pediatric</span>' : '' ?><br><small><?= e($s['description']) ?></small></td>
        <td><?= (int) $s['duration_min'] ?> min</td>
        <td><?= (int) $s['dentists'] ?: '<span class="badge badge-danger">none</span>' ?></td>
        <td><?= $s['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-secondary">Inactive</span>' ?></td>
        <td class="text-nowrap"><a href="<?= url('catalog/edit/' . $s['service_id']) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
          <a href="<?= url('catalog/cases/' . $s['service_id']) ?>" class="btn btn-sm btn-outline-info" title="Cases shown to patients booking this service">Cases (<?= (int) $s['cases'] ?>)</a>
          <form method="post" action="<?= url('catalog/toggle/' . $s['service_id']) ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-light"><?= $s['is_active'] ? 'Deactivate' : 'Activate' ?></button></form></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table></div>
</div></div>
