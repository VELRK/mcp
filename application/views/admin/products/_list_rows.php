<?php
$currency = sk_currency_symbol($settings);
$show_vendor_col = !empty($show_vendor_col);
$colspan = $show_vendor_col ? 11 : 10;
$statusBadge = static function (string $status): string {
    if ($status === 'active') return 'badge-label-success';
    if ($status === 'draft') return 'badge-label-warning';
    return 'badge-label-secondary';
};
?>
<?php foreach ($products as $p):
  $price = (float) ($p['price'] ?? 0);
  $sale = (float) ($p['sale_price'] ?? 0);
  $discount = ($sale > 0 && $price > $sale) ? (int) round((1 - ($sale / $price)) * 100) : 0;
  $stock = (int) ($p['stock'] ?? 0);
?>
<tr id="row-<?= (int)$p['id'] ?>">
  <td>
    <input type="checkbox" class="form-check-input product-row-check" value="<?= (int)$p['id'] ?>" aria-label="Select product <?= (int)$p['id'] ?>">
  </td>
  <td><code class="small">#PRD-<?= str_pad((string) $p['id'], 4, '0', STR_PAD_LEFT) ?></code></td>
  <td>
    <a href="<?= site_url('shopkart/products/edit/'.$p['id']) ?>" class="d-flex align-items-center gap-2 text-body text-decoration-none">
      <?php if (!empty($p['thumbnail'])): ?>
        <img src="<?= base_url($p['thumbnail']) ?>?v=<?= (int) @filemtime(FCPATH . $p['thumbnail']) ?>" alt="" class="rounded border" style="width:38px;height:38px;object-fit:cover;flex-shrink:0;">
      <?php else: ?>
        <span class="bg-body-tertiary border rounded d-flex align-items-center justify-content-center text-muted" style="width:38px;height:38px;flex-shrink:0;"><i class="mdi mdi-image-outline"></i></span>
      <?php endif; ?>
      <span class="min-w-0">
        <span class="fw-semibold d-block text-truncate" style="max-width:220px;"><?= htmlspecialchars($p['name']) ?></span>
        <?php if (!empty($p['brand_name'])): ?>
          <small class="text-muted">by <?= htmlspecialchars($p['brand_name']) ?></small>
        <?php endif; ?>
      </span>
    </a>
  </td>
  <?php if ($show_vendor_col): ?>
  <td><small class="text-muted"><?= htmlspecialchars($p['vendor_name'] ?? '—') ?></small></td>
  <?php endif; ?>
  <td>
    <span class="badge badge-label-secondary"><?= htmlspecialchars($p['category_name'] ?? '-') ?></span>
    <?php if (!empty($p['subcategory_name'])): ?>
      <small class="d-block text-muted mt-1"><?= htmlspecialchars($p['subcategory_name']) ?></small>
    <?php endif; ?>
  </td>
  <td><code class="small"><?= htmlspecialchars($p['sku'] ?: '—') ?></code></td>
  <td>
    <?php if (!empty($p['variants'])): ?>
      <?php
        $vr = $p['variants'][0];
        $variantPrice = (float)($vr['price'] ?? 0);
        $variantSale = (float)($vr['sale_price'] ?? 0);
        $shown = $variantSale > 0 ? $variantSale : ($variantPrice > 0 ? $variantPrice : ($sale > 0 ? $sale : $price));
      ?>
      <span class="fw-semibold"><?= $currency . number_format($shown, 2) ?></span>
      <?php if (count($p['variants']) > 1): ?><small class="text-muted d-block">+<?= count($p['variants']) - 1 ?> variants</small><?php endif; ?>
    <?php elseif ($sale > 0): ?>
      <span class="fw-semibold"><?= $currency . number_format($sale, 2) ?></span>
      <del class="text-muted small d-block"><?= $currency . number_format($price, 2) ?></del>
    <?php else: ?>
      <span class="fw-semibold"><?= $currency . number_format($price, 2) ?></span>
    <?php endif; ?>
  </td>
  <td><?= $discount > 0 ? '<span class="badge badge-label-danger">-'.$discount.'%</span>' : '<span class="text-muted">—</span>' ?></td>
  <td>
    <?php if ($stock <= 5): ?>
      <span class="badge badge-label-danger"><?= $stock ?> Low</span>
    <?php else: ?>
      <span class="fw-medium"><?= number_format($stock) ?></span>
    <?php endif; ?>
  </td>
  <td>
    <button onclick="skToggleStatus('<?= site_url('shopkart/products/toggle/'.$p['id']) ?>', this)"
            class="btn btn-sm <?= $statusBadge((string) $p['status']) ?>">
      <?= ucfirst($p['status']) ?>
    </button>
  </td>
  <td class="text-end">
    <div class="sk-actions">
      <a href="<?= site_url('shopkart/products/edit/'.$p['id']) ?>" class="btn btn-sm btn-label-primary btn-icon" aria-label="Edit" title="Edit">
        <i class="mdi mdi-pencil-outline"></i>
      </a>
      <button type="button"
              onclick="skConfirmDelete('<?= site_url('shopkart/products/delete/'.$p['id']) ?>','row-<?= (int)$p['id'] ?>')"
              class="btn btn-sm btn-label-danger btn-icon" aria-label="Delete" title="Delete">
        <i class="mdi mdi-trash-can-outline"></i>
      </button>
    </div>
  </td>
</tr>
<?php endforeach; ?>
<?php if (empty($products)): ?>
<tr><td colspan="<?= $colspan ?>" class="sk-empty-state"><i class="mdi mdi-package-variant"></i>No products match your filters.</td></tr>
<?php endif; ?>
