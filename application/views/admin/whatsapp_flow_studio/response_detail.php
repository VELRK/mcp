<?php
$s = $submission ?? [];
$screens = $screens ?? [];
$answers = $answers ?? [];
$messages = $messages ?? [];
$page_title = 'Submission ' . (string)($s['submission_uid'] ?? ('#' . (int)($s['id'] ?? 0)));
$page_subtitle = 'Submitted ' . (string)($s['submitted_at'] ?? '') . ' · Status: ' . ucfirst((string)($s['status'] ?? 'completed'));
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    ['label' => 'Flow Responses', 'url' => site_url('admin/whatsapp/flow-responses')],
    'Details',
];
$page_actions = '<a href="' . site_url('admin/whatsapp/flow-responses') . '" class="btn btn-sm btn-light"><i class="mdi mdi-arrow-left me-1"></i>Back to Responses</a>';
if (!empty($s['campaign_id'])) {
    $ccode = (string)($s['campaign_code'] ?? '');
    if (strpos($ccode, 'WA-CMP-') === 0) {
        $campReportUrl = site_url('admin/whatsapp/campaigns/view/' . (int)substr($ccode, 7));
    } else {
        $campViewId = (int)(!empty($s['legacy_campaign_id']) ? $s['legacy_campaign_id'] : $s['campaign_id']);
        $campReportUrl = site_url('admin/whatsapp/flow-campaigns/view/' . $campViewId);
    }
    $page_actions .= '<a href="' . $campReportUrl . '" class="btn btn-sm btn-outline-primary"><i class="mdi mdi-chart-bar me-1"></i>Campaign Report</a>';
}
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>
<link rel="stylesheet" href="<?= base_url('assets/admin/css/whatsapp-cloud.css?v=' . (@filemtime(FCPATH . 'assets/admin/css/whatsapp-cloud.css') ?: '20261211')) ?>">

<div class="row g-3 mb-3">
  <div class="col-md-4">
    <div class="card sk-table-card h-100">
      <div class="card-header"><h6 class="card-title mb-0">Campaign Information</h6></div>
      <div class="card-body small">
        <div class="mb-1"><strong>Campaign:</strong> <?= htmlspecialchars((string)($s['campaign_name'] ?: 'Direct / Standalone Send')) ?></div>
        <div class="mb-1"><strong>Campaign Code:</strong> <code><?= htmlspecialchars((string)($s['campaign_code'] ?: '—')) ?></code></div>
        <div class="mb-1"><strong>Source:</strong> <?= htmlspecialchars((string)($s['campaign_source'] ?? 'flow_campaign')) ?></div>
        <div class="mb-1"><strong>Delivery Mode:</strong> <?= strtoupper((string)($s['delivery_mode'] ?? 'template')) ?></div>
        <div><strong>Template:</strong> <?= htmlspecialchars((string)($s['camp_template_name'] ?: '—')) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card sk-table-card h-100">
      <div class="card-header"><h6 class="card-title mb-0">Customer Information</h6></div>
      <div class="card-body small">
        <div class="mb-1"><strong>Customer Name:</strong> <?= htmlspecialchars((string)($s['customer_name'] ?: '—')) ?></div>
        <div class="mb-1"><strong>WhatsApp Number:</strong> <code><?= htmlspecialchars((string)($s['customer_phone'] ?? '')) ?></code></div>
        <div class="mb-1"><strong>Tenant:</strong> <?= htmlspecialchars((string)($s['tenant_name'] ?: ('Tenant #' . (int)($s['tenant_id'] ?? 0)))) ?></div>
        <div class="mb-1"><strong>Inbound WAMID:</strong> <code class="text-break"><?= htmlspecialchars((string)($s['inbound_wamid'] ?: '—')) ?></code></div>
        <div><strong>Outbound WAMID:</strong> <code class="text-break"><?= htmlspecialchars((string)($s['outbound_wamid'] ?: '—')) ?></code></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card sk-table-card h-100">
      <div class="card-header"><h6 class="card-title mb-0">Flow Information</h6></div>
      <div class="card-body small">
        <div class="mb-1"><strong>Flow Name:</strong> <?= htmlspecialchars((string)($s['flow_name'] ?: $s['current_flow_name'] ?: '—')) ?></div>
        <div class="mb-1"><strong>Meta Flow ID:</strong> <code><?= htmlspecialchars((string)($s['meta_flow_id'] ?: '—')) ?></code></div>
        <div class="mb-1"><strong>Submission ID:</strong> <code><?= htmlspecialchars((string)($s['submission_uid'] ?? '')) ?></code></div>
        <div class="mb-1"><strong>Submitted At:</strong> <?= htmlspecialchars((string)($s['submitted_at'] ?? '')) ?></div>
        <div><strong>Correlation Token:</strong> <code class="text-break"><?= htmlspecialchars((string)($s['flow_token'] ?: '—')) ?></code></div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-7">
    <div class="card sk-table-card mb-3">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Screen-Wise Submitted Answers</h5>
        <span class="badge badge-label-success"><?= count($answers) ?> answer<?= count($answers) === 1 ? '' : 's' ?></span>
      </div>
      <div class="card-body">
        <?php if (empty($screens) && empty($answers)): ?>
          <p class="text-muted mb-0">No form fields found in the submitted payload.</p>
        <?php else: ?>
          <?php foreach ($screens as $scr): ?>
            <div class="border rounded p-3 mb-3">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <strong><?= htmlspecialchars((string)($scr['screen_title'] ?: $scr['screen_id'])) ?></strong>
                <code class="small"><?= htmlspecialchars((string)$scr['screen_id']) ?></code>
              </div>
              <div class="row g-2">
                <?php foreach ((array)($scr['items'] ?? []) as $item): ?>
                  <div class="col-md-6">
                    <div class="bg-light rounded p-2 h-100">
                      <div class="small text-muted"><?= htmlspecialchars((string)$item['field_label']) ?> <code class="small">(<?= htmlspecialchars((string)$item['field_key']) ?>)</code></div>
                      <div class="fw-semibold mt-1"><?= nl2br(htmlspecialchars((string)($item['answer_display'] !== '' ? $item['answer_display'] : $item['answer_value']))) ?></div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>

        <details class="mt-3">
          <summary class="small fw-semibold" style="cursor:pointer">Original Meta Response JSON</summary>
          <pre class="bg-light p-3 rounded mt-2 small mb-0" style="white-space:pre-wrap;max-height:320px;overflow:auto"><?= htmlspecialchars(json_encode(json_decode((string)($s['raw_response_json'] ?? '{}'), true) ?: ($s['raw_response_json'] ?? ''), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre>
        </details>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card sk-table-card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Related WhatsApp Conversation</h5>
        <a href="<?= site_url('admin/whatsapp') ?>" class="btn btn-sm btn-light border">Open Inbox</a>
      </div>
      <div class="card-body" style="max-height:480px;overflow:auto">
        <?php if (empty($messages)): ?>
          <div class="text-muted small">No conversation messages recorded for this phone number yet.</div>
        <?php else: ?>
          <?php foreach ($messages as $m):
              $isOut = (($m['direction'] ?? '') === 'out');
          ?>
            <div class="d-flex flex-column <?= $isOut ? 'align-items-end' : 'align-items-start' ?> mb-2">
              <div class="rounded px-3 py-2 small <?= $isOut ? 'bg-success bg-opacity-10 border border-success border-opacity-25' : 'bg-light border' ?>" style="max-width:88%">
                <div class="fw-semibold text-muted" style="font-size:.7rem"><?= $isOut ? 'Business' : 'Customer' ?> · <?= htmlspecialchars((string)($m['type'] ?? 'text')) ?> · <?= htmlspecialchars((string)($m['status'] ?? '')) ?></div>
                <div style="white-space:pre-wrap"><?= htmlspecialchars((string)($m['body'] ?? '')) ?></div>
                <div class="text-muted mt-1" style="font-size:.65rem"><?= htmlspecialchars((string)($m['created_at'] ?? '')) ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
