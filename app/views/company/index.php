<div class="page-head-row"><h3>Company &amp; Sites</h3></div>
<div class="row">
  <div class="col-lg-5 grid-margin"><div class="card h-100"><div class="card-body">
    <h4 class="card-title">Company</h4>
    <?php foreach ($companies as $c): ?>
      <form method="post" action="<?= url('company/company/' . $c['comp_id']) ?>" class="d-flex mb-2"><?= csrf_field() ?>
        <input name="comp_name" class="form-control mr-2" value="<?= e($c['comp_name']) ?>" required><button class="btn btn-primary">Save</button></form>
    <?php endforeach; ?>
    <p class="small text-muted mt-3 mb-0">The clinic name shown on the website is edited under Website Content.</p>
  </div></div></div>
  <div class="col-lg-7 grid-margin"><div class="card h-100"><div class="card-body">
    <h4 class="card-title">Sites</h4>
    <table class="table table-sm"><thead><tr><th>Site</th><th>Company</th><th>Map</th><th>Users</th><th></th></tr></thead>
      <tbody><?php foreach ($sites as $s): ?>
        <tr><td><?= e($s['site_name']) ?></td><td><?= e($s['comp_name']) ?></td><td><small><?= e($s['latitude'] . ', ' . $s['longitude']) ?></small></td><td><?= (int) $s['users'] ?></td>
          <td><a href="<?= url('company?site=' . $s['site_id']) ?>" class="btn btn-sm btn-outline-primary">Edit</a></td></tr>
      <?php endforeach; ?></tbody></table>
    <h5 class="mt-3"><?= $editSite ? 'Edit site' : 'Add a site' ?></h5>
    <form method="post" action="<?= url('company/site/' . ($editSite['site_id'] ?? 0)) ?>" class="form-row"><?= csrf_field() ?>
      <div class="col-md-6 mb-2"><input name="site_name" class="form-control" placeholder="Site name" required value="<?= e($editSite['site_name'] ?? '') ?>"></div>
      <div class="col-md-6 mb-2"><select name="comp_id" class="form-control"><?php foreach ($companies as $c): ?><option value="<?= $c['comp_id'] ?>"<?= selected($editSite['comp_id'] ?? '', $c['comp_id']) ?>><?= e($c['comp_name']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-4 mb-2"><input name="latitude" class="form-control" placeholder="Latitude" value="<?= e($editSite['latitude'] ?? '') ?>"></div>
      <div class="col-md-4 mb-2"><input name="longitude" class="form-control" placeholder="Longitude" value="<?= e($editSite['longitude'] ?? '') ?>"></div>
      <div class="col-md-4 mb-2"><button class="btn btn-primary btn-block">Save site</button></div>
    </form>
  </div></div></div>
</div>
