<?php
$total = max(0, (int)($total ?? 0));
$limit = max(1, (int)($limit ?? 15));
$page  = max(1, (int)($page ?? 1));
$pages = max(1, (int)ceil($total / $limit));
if ($page > $pages) {
    $page = $pages;
}
$from = $total > 0 ? (($page - 1) * $limit) + 1 : 0;
$to   = $total > 0 ? min($page * $limit, $total) : 0;

$base_url     = (string)($base_url ?? '');
$query_params = is_array($query_params ?? null) ? $query_params : [];
unset($query_params['page']);
$per_page_options = is_array($per_page_options ?? null) ? $per_page_options : [];
$ajax_link_class  = trim((string)($ajax_link_class ?? ''));
$entity_label     = trim((string)($entity_label ?? 'records'));

$buildUrl = static function (int $targetPage, ?int $overrideLimit = null) use ($base_url, $query_params) {
    $params = $query_params;
    $params['page'] = $targetPage;
    if ($overrideLimit !== null) {
        $params['per_page'] = $overrideLimit;
    }
    $clean = array_filter($params, static function ($v) {
        return $v !== null && $v !== '';
    });
    $qs = http_build_query($clean);
    if ($base_url !== '') {
        $sep = strpos($base_url, '?') !== false ? '&' : '?';
        return $base_url . ($qs !== '' ? $sep . $qs : '');
    }
    return $qs !== '' ? ('?' . $qs) : '?page=' . $targetPage;
};

if ($total === 0 && $pages <= 1) {
    return;
}
?>
<div class="card-footer sk-pagination-bar">
  <div class="d-flex flex-wrap align-items-center gap-3">
    <span class="text-muted small">
      Showing <strong><?= number_format($from) ?>–<?= number_format($to) ?></strong> of <strong><?= number_format($total) ?></strong> <?= htmlspecialchars($entity_label) ?>
    </span>
    <?php if (!empty($per_page_options)): ?>
    <div class="d-inline-flex align-items-center gap-2">
      <label class="text-muted small mb-0">Rows:</label>
      <select class="form-select form-select-sm sk-per-page-select" style="width:auto;"
              onchange="if (this.dataset.ajax === '1') { return; } window.location.href = this.value;">
        <?php foreach ($per_page_options as $opt): $opt = (int)$opt; ?>
        <option value="<?= $ajax_link_class !== '' ? $opt : htmlspecialchars($buildUrl(1, $opt)) ?>"
                <?= $limit === $opt ? 'selected' : '' ?>><?= $opt ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php endif; ?>
  </div>

  <?php if ($pages > 1): ?>
  <nav aria-label="Page navigation">
    <ul class="pagination pagination-sm mb-0 flex-wrap" <?= $ajax_link_class !== '' ? 'id="productListPagination"' : '' ?>>
      <?php if ($pages > 5): ?>
      <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
        <a class="page-link <?= htmlspecialchars($ajax_link_class) ?>"
           href="<?= $page <= 1 ? '#' : htmlspecialchars($buildUrl(1)) ?>"
           data-page="1" title="First page" aria-label="First">
          <i class="mdi mdi-page-first"></i>
        </a>
      </li>
      <?php endif; ?>

      <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
        <a class="page-link <?= htmlspecialchars($ajax_link_class) ?>"
           href="<?= $page <= 1 ? '#' : htmlspecialchars($buildUrl($page - 1)) ?>"
           data-page="<?= max(1, $page - 1) ?>" aria-label="Previous">
          <i class="mdi mdi-chevron-left"></i><span class="d-none d-sm-inline ms-1">Prev</span>
        </a>
      </li>

      <?php
        $winStart = max(1, $page - 2);
        $winEnd   = min($pages, $page + 2);
        if ($winStart > 1):
      ?>
        <li class="page-item"><a class="page-link <?= htmlspecialchars($ajax_link_class) ?>" href="<?= htmlspecialchars($buildUrl(1)) ?>" data-page="1">1</a></li>
        <?php if ($winStart > 2): ?>
        <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
        <?php endif; ?>
      <?php endif; ?>

      <?php for ($i = $winStart; $i <= $winEnd; $i++): ?>
      <li class="page-item <?= $i === $page ? 'active' : '' ?>">
        <a class="page-link <?= htmlspecialchars($ajax_link_class) ?>"
           href="<?= htmlspecialchars($buildUrl($i)) ?>"
           data-page="<?= $i ?>"><?= $i ?></a>
      </li>
      <?php endfor; ?>

      <?php if ($winEnd < $pages): ?>
        <?php if ($winEnd < $pages - 1): ?>
        <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
        <?php endif; ?>
        <li class="page-item"><a class="page-link <?= htmlspecialchars($ajax_link_class) ?>" href="<?= htmlspecialchars($buildUrl($pages)) ?>" data-page="<?= $pages ?>"><?= $pages ?></a></li>
      <?php endif; ?>

      <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>">
        <a class="page-link <?= htmlspecialchars($ajax_link_class) ?>"
           href="<?= $page >= $pages ? '#' : htmlspecialchars($buildUrl($page + 1)) ?>"
           data-page="<?= min($pages, $page + 1) ?>" aria-label="Next">
          <span class="d-none d-sm-inline me-1">Next</span><i class="mdi mdi-chevron-right"></i>
        </a>
      </li>

      <?php if ($pages > 5): ?>
      <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>">
        <a class="page-link <?= htmlspecialchars($ajax_link_class) ?>"
           href="<?= $page >= $pages ? '#' : htmlspecialchars($buildUrl($pages)) ?>"
           data-page="<?= $pages ?>" title="Last page" aria-label="Last">
          <i class="mdi mdi-page-last"></i>
        </a>
      </li>
      <?php endif; ?>
    </ul>
  </nav>
  <?php endif; ?>
</div>
