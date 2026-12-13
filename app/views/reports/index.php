<?php $icons = ['Patients' => 'typcn-group-outline', 'Appointments' => 'typcn-calendar-outline', 'Clinical' => 'typcn-document-text', 'Medicines' => 'typcn-flask']; ?>
<div class="page-head-row"><h3>Reports</h3></div>
<p class="text-muted">Choose a report. Each one can be filtered, printed or saved as PDF, and exported to Excel (CSV). No financial reports.</p>
<?php if (!$groups): ?><div class="card"><div class="card-body text-muted">Your role has no report menus. Ask the Administrator.</div></div><?php endif; ?>
<?php foreach ($groups as $group => $items): ?>
  <h4 class="mt-4 mb-3"><i class="typcn <?= $icons[$group] ?? 'typcn-document' ?> text-primary"></i> <?= e($group) ?></h4>
  <div class="row">
    <?php foreach ($items as $key => [$name, $g, $desc]): ?>
      <div class="col-md-6 col-xl-4 grid-margin stretch-card">
        <a href="<?= url('reports/' . $key) ?>" class="card text-reset text-decoration-none report-card">
          <div class="card-body">
            <h5 class="text-primary mb-2"><?= e($name) ?></h5>
            <p class="text-muted small mb-0"><?= e($desc) ?></p>
          </div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
<?php endforeach; ?>
