<?php
$row = is_array($row ?? null) ? $row : [];
$id = (int)($row['id'] ?? 0);
$vq = !empty($vendor_id) ? '?vendor_id=' . (int)$vendor_id : '';
$insights = is_array($insights ?? null) ? $insights : [];
$totals = is_array($insights['totals'] ?? null) ? $insights['totals'] : [];
$range = in_array((int)($range ?? 30), [7, 30, 90], true) ? (int)$range : 30;
$st = strtoupper((string)($row['status'] ?? 'DRAFT'));
$pill = 'wa-mgr-pill-draft';
if ($st === 'APPROVED') {
    $pill = 'wa-mgr-pill-approved';
} elseif ($st === 'PENDING') {
    $pill = 'wa-mgr-pill-pending';
} elseif ($st === 'REJECTED' || $st === 'FAILED') {
    $pill = 'wa-mgr-pill-rejected';
}

$payload = $row['meta_payload'] ?? '';
$meta = is_array($payload) ? $payload : json_decode((string)$payload, true);
if (!is_array($meta)) {
    $meta = [];
}
$prevCat = strtoupper(trim((string)($meta['previous_category'] ?? '')));
$curCat = strtoupper(trim((string)($row['category'] ?? ($meta['category'] ?? ''))));
$quality = strtoupper(trim((string)($meta['quality_score']['score'] ?? '')));
$buttons = sk_wa_cloud_decode_buttons($row['buttons_json'] ?? ($row['meta_payload'] ?? ''));
$reject = (string)($rejection_reason ?? '');

$mediaUrl = trim((string)($row['media_url'] ?? ''));
if ($mediaUrl !== '' && !preg_match('#^(https?:)?//#i', $mediaUrl) && strpos($mediaUrl, '/') === 0) {
    $mediaUrlAbs = rtrim(base_url(), '/') . $mediaUrl;
} elseif ($mediaUrl !== '' && !preg_match('#^(https?:)?//#i', $mediaUrl)) {
    $mediaUrlAbs = base_url(ltrim($mediaUrl, '/'));
} else {
    $mediaUrlAbs = $mediaUrl;
}

$viewUrl = site_url('admin/whatsapp/templates/view/' . $id);
$rangeUrl = static function (int $days) use ($viewUrl, $vendor_id) {
    $params = ['range' => $days];
    if (!empty($vendor_id)) {
        $params['vendor_id'] = (int)$vendor_id;
    }
    return $viewUrl . '?' . http_build_query($params);
};

$page_title = 'Template details';
$page_subtitle = 'Message content, Meta status, and delivery insights.';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    ['label' => 'Templates', 'url' => site_url('admin/whatsapp/templates' . $vq)],
    (string)($row['name'] ?? 'Template'),
];
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb'));

$wm_title = (string)($row['name'] ?? 'Template');
$wm_subtitle = 'Click a range to reload Meta insights for this template.';
$wm_actions = '<a class="wa-mgr-btn" href="' . site_url('admin/whatsapp/templates' . $vq) . '">Back</a>'
    . '<a class="wa-mgr-btn" href="' . site_url('admin/whatsapp/templates/edit/' . $id . $vq) . '">Edit</a>';
if ($st === 'APPROVED') {
    $wm_actions .= '<a class="wa-mgr-btn wa-mgr-btn-primary" href="' . site_url('admin/whatsapp/campaigns/add?template_id=' . $id . (!empty($vendor_id) ? '&vendor_id=' . (int)$vendor_id : '')) . '">Campaign</a>';
} elseif (in_array($st, ['DRAFT', 'REJECTED', 'FAILED', ''], true)) {
    $wm_actions .= '<a class="wa-mgr-btn wa-mgr-btn-primary" href="' . site_url('admin/whatsapp/templates/push/' . $id . $vq) . '">Submit to Meta</a>';
}
$wm_cfg = $cfg ?? [];
$wm_ready = !empty($ready);
$wm_vendor_id = (int)($vendor_id ?? 0);
$this->load->view('admin/partials/wa_manager_shell', compact('wm_title', 'wm_subtitle', 'wm_actions', 'wm_cfg', 'wm_ready', 'wm_vendor_id'));
?>

<?php if ($prevCat !== '' && $curCat !== '' && $prevCat !== $curCat): ?>
  <div class="wa-mgr-note mx-3 mt-3">
    Meta changed this template from <strong><?= htmlspecialchars($prevCat) ?></strong> to <strong><?= htmlspecialchars($curCat) ?></strong>.
  </div>
<?php endif; ?>
<?php if ($reject !== '' && in_array($st, ['REJECTED', 'FAILED'], true)): ?>
  <div class="wa-mgr-note mx-3 mt-3" style="border-color:#f0b4bd;color:#a71d2a">
    <strong>Meta rejection reason:</strong> <?= htmlspecialchars($reject) ?>
  </div>
<?php endif; ?>
<?php if (!empty($refresh_error)): ?>
  <div class="wa-mgr-note mx-3 mt-3">Could not refresh live Meta status: <?= htmlspecialchars((string)$refresh_error) ?></div>
<?php endif; ?>

<div class="wa-tpl-view">
  <div class="d-flex flex-column gap-3">
    <div class="wa-tpl-view-card">
      <h2>Template details</h2>
      <dl class="wa-tpl-meta">
        <div>
          <dt>Name</dt>
          <dd><code><?= htmlspecialchars((string)($row['name'] ?? '')) ?></code></dd>
        </div>
        <div>
          <dt>Language</dt>
          <dd><?= htmlspecialchars((string)($row['language'] ?? '')) ?></dd>
        </div>
        <div>
          <dt>Category</dt>
          <dd><?= htmlspecialchars($curCat !== '' ? $curCat : '—') ?></dd>
        </div>
        <div>
          <dt>Status</dt>
          <dd><span class="wa-mgr-pill <?= $pill ?>"><?= htmlspecialchars($st !== '' ? $st : 'DRAFT') ?></span></dd>
        </div>
        <div>
          <dt>Header type</dt>
          <dd><?= htmlspecialchars(strtoupper((string)($row['kind'] ?? 'text'))) ?></dd>
        </div>
        <div>
          <dt>Quality</dt>
          <dd><?= htmlspecialchars($quality !== '' ? $quality : '—') ?></dd>
        </div>
        <div>
          <dt>Meta template ID</dt>
          <dd><?= !empty($row['meta_id']) ? htmlspecialchars((string)$row['meta_id']) : 'Not submitted' ?></dd>
        </div>
        <div>
          <dt>Updated</dt>
          <dd><?= htmlspecialchars((string)($row['updated_at'] ?? '—')) ?></dd>
        </div>
      </dl>
    </div>

    <div class="wa-tpl-view-card">
      <h2>Insights</h2>
      <div class="wa-tpl-range">
        <?php foreach ([7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days'] as $days => $label): ?>
          <a class="<?= $range === $days ? 'active' : '' ?>" href="<?= htmlspecialchars($rangeUrl($days)) ?>"><?= htmlspecialchars($label) ?></a>
        <?php endforeach; ?>
      </div>
      <?php if (empty($insights['ok'])): ?>
        <div class="wa-mgr-note mb-0"><?= htmlspecialchars((string)($insights['error'] ?? 'Insights are not available yet.')) ?></div>
      <?php else: ?>
        <div class="wa-tpl-kpis">
          <div class="wa-tpl-kpi"><span class="lbl">Sent</span><span class="val"><?= (int)($totals['sent'] ?? 0) ?></span></div>
          <div class="wa-tpl-kpi"><span class="lbl">Delivered</span><span class="val"><?= (int)($totals['delivered'] ?? 0) ?></span></div>
          <div class="wa-tpl-kpi"><span class="lbl">Read</span><span class="val"><?= (int)($totals['read'] ?? 0) ?></span></div>
          <div class="wa-tpl-kpi"><span class="lbl">Clicked</span><span class="val"><?= (int)($totals['clicked'] ?? 0) ?></span></div>
          <div class="wa-tpl-kpi"><span class="lbl">Amount spent</span><span class="val"><?= number_format((float)($totals['amount_spent'] ?? 0), 2) ?></span></div>
        </div>
        <p class="small text-muted mb-2">
          <?= htmlspecialchars((string)($insights['from'] ?? '')) ?> to <?= htmlspecialchars((string)($insights['to'] ?? '')) ?>
          <?php if (!empty($insights['timezone'])): ?> · <?= htmlspecialchars((string)$insights['timezone']) ?><?php endif; ?>
          · Read and click counts update for 7 days after each send. Meta keeps template insights for 90 days.
          Opening this page turns on Meta template insights for this WhatsApp account if they were off.
        </p>
        <?php if (!empty($totals['clicks'])): ?>
          <div class="table-responsive mb-3">
            <table class="wa-mgr-table">
              <thead><tr><th>Button</th><th>Type</th><th class="text-end">Clicks</th></tr></thead>
              <tbody>
                <?php foreach ($totals['clicks'] as $click): ?>
                  <tr>
                    <td><?= htmlspecialchars((string)(($click['button_content'] ?? '') !== '' ? $click['button_content'] : '—')) ?></td>
                    <td><?= htmlspecialchars((string)($click['type'] ?? '')) ?></td>
                    <td class="text-end"><?= (int)($click['count'] ?? 0) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
        <div class="table-responsive">
          <table class="wa-mgr-table">
            <thead>
              <tr>
                <th>Date</th>
                <th class="text-end">Sent</th>
                <th class="text-end">Delivered</th>
                <th class="text-end">Read</th>
                <th class="text-end">Clicked</th>
                <th class="text-end">Spent</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($totals['days'])): ?>
                <tr><td colspan="6" class="text-muted">No sends in this date range.</td></tr>
              <?php endif; ?>
              <?php foreach (($totals['days'] ?? []) as $day): ?>
                <tr>
                  <td><?= htmlspecialchars((string)($day['date'] ?? '')) ?></td>
                  <td class="text-end"><?= (int)($day['sent'] ?? 0) ?></td>
                  <td class="text-end"><?= (int)($day['delivered'] ?? 0) ?></td>
                  <td class="text-end"><?= (int)($day['read'] ?? 0) ?></td>
                  <td class="text-end"><?= (int)($day['clicked'] ?? 0) ?></td>
                  <td class="text-end"><?= number_format((float)($day['amount_spent'] ?? 0), 2) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="wa-tpl-view-card">
    <h2>Preview</h2>
    <div class="wa-tpl-preview">
      <div class="wa-tpl-bubble">
        <?php if (!empty($row['header_text'])): ?>
          <div class="wa-tpl-header"><?= htmlspecialchars((string)$row['header_text']) ?></div>
        <?php elseif (in_array(strtolower((string)($row['kind'] ?? '')), ['image', 'video', 'document'], true)): ?>
          <div class="wa-tpl-header"><?= htmlspecialchars(strtoupper((string)$row['kind'])) ?> header</div>
          <?php if ($mediaUrlAbs !== '' && strtolower((string)$row['kind']) === 'image'): ?>
            <div class="mb-2"><img src="<?= htmlspecialchars($mediaUrlAbs) ?>" alt="" style="max-width:100%;border-radius:6px"></div>
          <?php elseif ($mediaUrlAbs !== ''): ?>
            <div class="small mb-2"><a href="<?= htmlspecialchars($mediaUrlAbs) ?>" target="_blank" rel="noopener">Open media</a></div>
          <?php endif; ?>
        <?php endif; ?>
        <div><?= nl2br(htmlspecialchars((string)($row['body_text'] ?? ''))) ?></div>
        <?php if (!empty($row['footer_text'])): ?>
          <div class="wa-tpl-footer"><?= htmlspecialchars((string)$row['footer_text']) ?></div>
        <?php endif; ?>
      </div>
      <?php if ($buttons): ?>
        <div class="wa-tpl-btns">
          <?php foreach ($buttons as $btn): ?>
            <span><?= htmlspecialchars((string)($btn['text'] ?? ($btn['type'] ?? 'Button'))) ?></span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
</div>
