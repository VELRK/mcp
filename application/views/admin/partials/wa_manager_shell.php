<?php
/**
 * Meta WhatsApp Manager chrome wrapper.
 *
 * Expected vars:
 * - $wm_title (string)
 * - $wm_subtitle (string, optional)
 * - $wm_actions (HTML string, optional)
 * - $wm_cfg (array phone_number_id, waba_id, optional)
 * - $wm_ready (bool, optional)
 * - $wm_sync (array ok/count/error, optional)
 * - $wm_vendor_id (int, optional)
 * - $wm_tabs (list of [label, url, active, count?], optional)
 * - $wm_body_class (string, optional)
 */
$wm_title = (string)($wm_title ?? 'WhatsApp Manager');
$wm_subtitle = (string)($wm_subtitle ?? '');
$wm_actions = (string)($wm_actions ?? '');
$wm_cfg = is_array($wm_cfg ?? null) ? $wm_cfg : [];
$wm_ready = !empty($wm_ready);
$wm_sync = is_array($wm_sync ?? null) ? $wm_sync : null;
$wm_vendor_id = (int)($wm_vendor_id ?? 0);
$wm_tabs = is_array($wm_tabs ?? null) ? $wm_tabs : [];
$wm_body_class = trim((string)($wm_body_class ?? ''));
$cssVer = @filemtime(FCPATH . 'assets/admin/css/wa-manager.css') ?: time();
?>
<link rel="stylesheet" href="<?= base_url('assets/admin/css/wa-manager.css?v=' . $cssVer) ?>">
<div class="wa-mgr <?= htmlspecialchars($wm_body_class) ?>">
  <div class="wa-mgr-bar">
    <div class="wa-mgr-bar-title">
      <h1 class="wa-mgr-h1"><?= htmlspecialchars($wm_title) ?></h1>
      <?php if ($wm_subtitle !== ''): ?>
        <p class="wa-mgr-sub"><?= htmlspecialchars($wm_subtitle) ?></p>
      <?php endif; ?>
    </div>
    <?php if ($wm_actions !== ''): ?>
      <div class="wa-mgr-bar-actions"><?= $wm_actions ?></div>
    <?php endif; ?>
  </div>

  <?php if ($wm_cfg || $wm_vendor_id > 0 || $wm_sync !== null): ?>
  <?php
    $wmPhoneId = trim((string)($wm_cfg['phone_number_id'] ?? ''));
    $wmWabaId  = trim((string)($wm_cfg['waba_id'] ?? ''));
  ?>
  <div class="wa-mgr-ctx">
    <?php if ($wm_vendor_id > 0): ?>
      <span>Shop <strong>#<?= $wm_vendor_id ?></strong></span>
    <?php endif; ?>
    <span>Phone ID <code><?= htmlspecialchars($wmPhoneId !== '' ? $wmPhoneId : '—') ?></code></span>
    <span>WABA <code><?= htmlspecialchars($wmWabaId !== '' ? $wmWabaId : '—') ?></code></span>
    <?php if ($wm_ready): ?>
      <span class="is-ok">Connected</span>
    <?php else: ?>
      <span class="is-bad">Not connected — drafts stay local</span>
    <?php endif; ?>
    <?php if ($wm_sync !== null): ?>
      <?php if (!empty($wm_sync['ok'])): ?>
        <span class="is-ok">Synced <?= (int)($wm_sync['count'] ?? 0) ?> from Meta</span>
      <?php elseif (!empty($wm_sync['error'])): ?>
        <span class="is-bad"><?= htmlspecialchars((string)$wm_sync['error']) ?></span>
      <?php endif; ?>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if ($wm_tabs): ?>
  <div class="wa-mgr-tabs">
    <?php foreach ($wm_tabs as $tab):
      $active = !empty($tab['active']);
      $count = array_key_exists('count', $tab) ? $tab['count'] : null;
    ?>
      <a class="wa-mgr-tab <?= $active ? 'active' : '' ?>" href="<?= htmlspecialchars((string)($tab['url'] ?? '#')) ?>">
        <?= htmlspecialchars((string)($tab['label'] ?? '')) ?>
        <?php if ($count !== null): ?><span class="wa-mgr-count"><?= (int)$count ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
