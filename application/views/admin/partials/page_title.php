<?php
$page_title = $page_title ?? '';
$page_subtitle = $page_subtitle ?? '';
$crumbs = $breadcrumb ?? [];
$actions_html = $page_actions ?? '';
?>
<div class="sk-page-head tap-page-head">
  <div class="min-w-0">
    <?php if (!empty($crumbs)): ?>
    <nav aria-label="breadcrumb">
      <ol class="sk-breadcrumb">
        <li>
          <a href="<?= site_url('admin/dashboard') ?>" aria-label="Dashboard">
            <i class="mdi mdi-home-outline"></i>
          </a>
        </li>
        <?php foreach ($crumbs as $i => $crumb):
          $label = is_array($crumb) ? ($crumb['label'] ?? '') : $crumb;
          $url = is_array($crumb) ? ($crumb['url'] ?? '') : '';
          $last = $i === count($crumbs) - 1;
        ?>
        <li class="text-muted opacity-50" aria-hidden="true"><i class="mdi mdi-chevron-right" aria-hidden="true"></i></li>
        <li class="<?= $last ? 'fw-medium text-body' : '' ?>"<?= $last ? ' aria-current="page"' : '' ?>>
          <?php if (!$last && $url !== ''): ?>
            <a href="<?= htmlspecialchars((string)$url,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?>"><?= htmlspecialchars((string)$label) ?></a>
          <?php else: ?>
            <span><?= htmlspecialchars((string)$label) ?></span>
          <?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ol>
    </nav>
    <?php endif; ?>
    <h1 class="sk-page-head-title"><?= htmlspecialchars((string)$page_title) ?></h1>
    <?php if ($page_subtitle !== ''): ?>
    <p class="sk-page-head-sub"><?= htmlspecialchars((string)$page_subtitle) ?></p>
    <?php endif; ?>
  </div>
  <?php if ($actions_html !== ''): ?>
  <div class="sk-page-actions">
    <?= $actions_html ?>
  </div>
  <?php endif; ?>
</div>
