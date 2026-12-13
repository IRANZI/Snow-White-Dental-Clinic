<?php
// Item rows for Stock In / Stock Out (one row per medicine; "Add a line" clones the first row).
// Expects $medicines, $chosen; $withExpiry = true for Stock In.
?>
<div class="table-responsive">
  <table class="table table-sm">
    <thead><tr><th style="min-width:240px">Medicine *</th><th style="width:130px">Quantity *</th><th>Batch</th><?php if ($withExpiry): ?><th>Expiry date</th><?php endif; ?><th></th></tr></thead>
    <tbody id="stock-lines">
      <tr class="item-row">
        <td><select name="medicine_id[]" class="form-control form-control-sm">
          <option value="">Choose</option>
          <?php foreach ($medicines as $m): ?>
            <option value="<?= (int) $m['medicine_id'] ?>"<?= selected($chosen, $m['medicine_id']) ?>><?= e($m['medicine_name'] . ' ' . $m['strength']) ?> (<?= e($m['unit_abbr']) ?> · in stock <?= e(Stock::qty($m['stock_qty'])) ?>)</option>
          <?php endforeach; ?>
        </select></td>
        <td><input type="number" name="quantity[]" step="0.01" min="0.01" class="form-control form-control-sm"></td>
        <td><input name="batch_no[]" class="form-control form-control-sm"></td>
        <?php if ($withExpiry): ?><td><input type="date" name="expiry_date[]" class="form-control form-control-sm"></td><?php endif; ?>
        <td><button type="button" class="btn btn-link text-danger btn-sm remove-row" title="Remove line">&times;</button></td>
      </tr>
    </tbody>
  </table>
</div>
<button type="button" class="btn btn-light btn-sm mb-3" data-add-row="#stock-lines"><i class="typcn typcn-plus"></i> Add a line</button>
