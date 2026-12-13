<?php
$pages = max(1, (int)ceil(($total ?: 0) / max(1, $limit)));
$metaFilters = is_array($meta_filters ?? null) ? $meta_filters : ['granularity' => 'DAY', 'sender_mode' => 'this_number'];
$qs = http_build_query(array_filter([
    'preset'      => $range['preset'] ?? 'month',
    'from'        => ($range['preset'] ?? '') === 'custom' ? ($range['from'] ?? '') : null,
    'to'          => ($range['preset'] ?? '') === 'custom' ? ($range['to'] ?? '') : null,
    'vendor_id'   => !empty($is_super) && !empty($vendor_id) ? $vendor_id : null,
    'granularity' => $metaFilters['granularity'] ?? 'DAY',
    'sender_mode' => $metaFilters['sender_mode'] ?? 'this_number',
], function ($v) { return $v !== null && $v !== ''; }));
$money = function ($amount) use ($currency) {
    return htmlspecialchars($currency) . ' ' . number_format((float)$amount, 4);
};
$meta = is_array($meta_report ?? null) ? $meta_report : [];
$metaTotals = is_array($meta['usage_totals'] ?? null) ? $meta['usage_totals'] : [];
$metaConv = is_array($meta['conversations'] ?? null) ? $meta['conversations'] : [];
$usageRows = is_array($meta['usage'] ?? null) ? $meta['usage'] : [];
$page_title = 'WhatsApp Billing & Usage';
$page_subtitle = 'Meta Business Agent usage insights (messages, tokens, charges) plus the shop’s own message estimate.';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    'Billing & Usage',
];
$page_actions = '<a class="btn btn-sm btn-light" href="' . site_url('admin/whatsapp/billing/export') . ($qs !== '' ? '?' . $qs : '') . '"><i class="mdi mdi-download me-1"></i>Download CSV</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>

<div class="card sk-table-card mb-3">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5 class="card-title mb-0"><i class="mdi mdi-chart-box-outline me-2 text-primary"></i>Meta Business Agent Usage</h5>
    <?php if (!empty($meta['ba_account_id'])): ?>
      <small class="text-muted">Billable account <code><?= htmlspecialchars((string)$meta['ba_account_id']) ?></code></small>
    <?php endif; ?>
  </div>
  <div class="card-body">
    <form method="get" class="row g-2 align-items-end mb-3">
      <div class="col-md-2">
        <label class="form-label small mb-1">Period</label>
        <select name="preset" class="form-select form-select-sm">
          <?php foreach (['today' => 'Today', 'yesterday' => 'Yesterday', '7d' => 'Last 7 days', '30d' => 'Last 30 days', 'month' => 'This month', 'prev_month' => 'Previous month', 'custom' => 'Custom'] as $key => $label): ?>
          <option value="<?= $key ?>" <?= ($range['preset'] ?? '') === $key ? 'selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small mb-1">From</label>
        <input type="date" name="from" class="form-control form-control-sm" value="<?= htmlspecialchars($range['from'] ?? '') ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label small mb-1">To</label>
        <input type="date" name="to" class="form-control form-control-sm" value="<?= htmlspecialchars($range['to'] ?? '') ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label small mb-1">Bucket</label>
        <select name="granularity" class="form-select form-select-sm">
          <?php foreach (['HOUR' => 'Hour', 'DAY' => 'Day', 'MONTH' => 'Month'] as $key => $label): ?>
          <option value="<?= $key ?>" <?= ($metaFilters['granularity'] ?? 'DAY') === $key ? 'selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small mb-1">Sender</label>
        <select name="sender_mode" class="form-select form-select-sm">
          <option value="this_number" <?= ($metaFilters['sender_mode'] ?? '') === 'this_number' ? 'selected' : '' ?>>This WhatsApp number</option>
          <option value="all" <?= ($metaFilters['sender_mode'] ?? '') === 'all' ? 'selected' : '' ?>>All senders on account</option>
        </select>
      </div>
      <?php if (!empty($is_super)): ?>
      <div class="col-md-2">
        <label class="form-label small mb-1">Vendor</label>
        <select name="vendor_id" class="form-select form-select-sm">
          <option value="0">Choose vendor</option>
          <?php foreach ($vendors as $vendor): ?>
          <option value="<?= (int)$vendor['id'] ?>" <?= (int)$vendor_id === (int)$vendor['id'] ? 'selected' : '' ?>><?= htmlspecialchars($vendor['business_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
      <div class="col-md-2">
        <button class="btn btn-sm btn-primary w-100">Apply filters</button>
      </div>
    </form>

    <?php if (!empty($meta['error'])): ?>
      <div class="alert alert-warning py-2 mb-3"><?= htmlspecialchars((string)$meta['error']) ?></div>
    <?php endif; ?>
    <?php foreach (($meta['notes'] ?? []) as $note): ?>
      <div class="alert alert-light border py-2 mb-2"><?= htmlspecialchars((string)$note) ?></div>
    <?php endforeach; ?>

    <?php if ((int)($vendor_id ?? 0) > 0): ?>
    <form method="post" action="<?= site_url('admin/whatsapp/billing/account') ?>" class="row g-2 align-items-end mb-3">
      <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
      <input type="hidden" name="vendor_id" value="<?= (int)$vendor_id ?>">
      <div class="col-md-5">
        <label class="form-label small mb-1">Meta Business Agent billable account ID</label>
        <input type="text" name="ba_account_id" class="form-control form-control-sm" inputmode="numeric"
               value="<?= htmlspecialchars((string)($meta['ba_account_id'] ?? '')) ?>"
               placeholder="Billing Hub → Accounts → Meta Business Agent (asset_id)">
      </div>
      <div class="col-md-2">
        <button class="btn btn-sm btn-primary w-100" name="auto_detect" value="0">Save</button>
      </div>
      <div class="col-md-3">
        <button class="btn btn-sm btn-outline-primary w-100" name="auto_detect" value="1"
                formaction="<?= site_url('admin/whatsapp/billing/sync-account') ?>">Auto-detect &amp; save</button>
      </div>
      <?php if (!empty($meta['phone_number_id'])): ?>
      <div class="col-12"><div class="text-muted small">WhatsApp phone <?= htmlspecialchars((string)$meta['phone_number_id']) ?> · uses this shop’s Meta token</div></div>
      <?php endif; ?>
    </form>
    <?php endif; ?>

    <div class="row g-3 mb-3">
      <?php
      $metaCards = [
          'Billable messages' => (int)($metaTotals['billable_messages'] ?? 0),
          'Billable tokens' => (int)($metaTotals['billable_tokens'] ?? 0),
          'Meta charge' => number_format((float)($metaTotals['cost'] ?? 0), 4),
          'AI conversations' => $metaConv['ai_threads'],
      ];
      foreach ($metaCards as $label => $value): ?>
      <div class="col-md-3">
        <div class="border rounded p-3 h-100">
          <div class="text-muted small"><?= htmlspecialchars($label) ?></div>
          <div class="fs-4 fw-bold"><?= $value === null ? '—' : (is_string($value) ? htmlspecialchars($value) : number_format((int)$value)) ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="table-responsive mb-3">
      <table class="table table-sm table-hover mb-0 align-middle">
        <thead>
          <tr>
            <th>Start</th>
            <th>End</th>
            <th>Channel</th>
            <th>Sender ID</th>
            <th class="text-end">Billable messages</th>
            <th class="text-end">Billable tokens</th>
            <th class="text-end">Charge</th>
          </tr>
        </thead>
        <tbody>
        <?php if (!$usageRows): ?>
          <tr><td colspan="7" class="text-muted">No usage for this filter. Choose a vendor, save the billable account ID, and ensure the shop token has <code>business_management</code>.</td></tr>
        <?php else: foreach ($usageRows as $row): ?>
          <tr>
            <td><?= !empty($row['start']) ? htmlspecialchars(date('Y-m-d H:i', (int)$row['start'])) : '—' ?></td>
            <td><?= !empty($row['end']) ? htmlspecialchars(date('Y-m-d H:i', (int)$row['end'])) : '—' ?></td>
            <td><?= htmlspecialchars((string)(($row['channel'] ?? '') !== '' ? $row['channel'] : 'whatsapp')) ?></td>
            <td><code class="small"><?= htmlspecialchars((string)(($row['sender_id'] ?? '') !== '' ? $row['sender_id'] : '—')) ?></code></td>
            <td class="text-end"><?= number_format((int)($row['billable_messages'] ?? 0)) ?></td>
            <td class="text-end"><?= number_format((int)($row['billable_tokens'] ?? 0)) ?></td>
            <td class="text-end"><?= number_format((float)($row['cost'] ?? 0), 4) ?></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
        <?php if ($usageRows): ?>
        <tfoot>
          <tr class="fw-semibold">
            <td colspan="4">Total</td>
            <td class="text-end"><?= number_format((int)($metaTotals['billable_messages'] ?? 0)) ?></td>
            <td class="text-end"><?= number_format((int)($metaTotals['billable_tokens'] ?? 0)) ?></td>
            <td class="text-end"><?= number_format((float)($metaTotals['cost'] ?? 0), 4) ?></td>
          </tr>
        </tfoot>
        <?php endif; ?>
      </table>
    </div>
    <div class="text-muted small mb-3">Charges are in the Business Agent account currency from Meta. Empty rows mean no billable usage in the selected range.</div>

    <div class="table-responsive">
      <table class="table table-sm table-hover align-middle mb-0">
        <thead><tr><th>Tool</th><th>Conversations</th><th>Avg response ms</th><th>Success</th><th>Errors</th><th>Timeouts</th></tr></thead>
        <tbody>
        <?php if (empty($meta['tools'])): ?>
          <tr><td colspan="6" class="text-muted">No tool calls in this period.</td></tr>
        <?php else: foreach ($meta['tools'] as $tool): ?>
          <tr>
            <td><?= htmlspecialchars((string)($tool['tool_name'] ?? '')) ?></td>
            <td><?= (int)($tool['thread_count'] ?? 0) ?></td>
            <td><?= isset($tool['avg_latency_ms']) && $tool['avg_latency_ms'] !== null ? number_format((float)$tool['avg_latency_ms'], 0) : '—' ?></td>
            <td><?= isset($tool['success_rate']) && $tool['success_rate'] !== null ? number_format((float)$tool['success_rate'] * 100, 1) . '%' : '—' ?></td>
            <td><?= isset($tool['error_rate']) && $tool['error_rate'] !== null ? number_format((float)$tool['error_rate'] * 100, 1) . '%' : '—' ?></td>
            <td><?= isset($tool['timeout_rate']) && $tool['timeout_rate'] !== null ? number_format((float)$tool['timeout_rate'] * 100, 1) . '%' : '—' ?></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="alert alert-warning">
  The estimate below uses the WhatsApp AI rate in SaaS Billing (<?= $money($unit_amount) ?> per outbound message that did not fail).
  It is the shop’s own count. Meta’s charges are in the report above.
</div>

<div class="card sk-filter-card mb-3">
  <div class="card-body">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label small mb-1">Period</label>
        <select name="preset" class="form-select form-select-sm">
          <?php foreach (['today' => 'Today', 'yesterday' => 'Yesterday', '7d' => 'Last 7 days', '30d' => 'Last 30 days', 'month' => 'This month', 'prev_month' => 'Previous month', 'custom' => 'Custom'] as $key => $label): ?>
          <option value="<?= $key ?>" <?= ($range['preset'] ?? '') === $key ? 'selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small mb-1">From</label>
        <input type="date" name="from" class="form-control form-control-sm" value="<?= htmlspecialchars($range['from'] ?? '') ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label small mb-1">To</label>
        <input type="date" name="to" class="form-control form-control-sm" value="<?= htmlspecialchars($range['to'] ?? '') ?>">
      </div>
      <?php if (!empty($is_super)): ?>
      <div class="col-md-3">
        <label class="form-label small mb-1">Vendor</label>
        <select name="vendor_id" class="form-select form-select-sm">
          <option value="0">All vendors</option>
          <?php foreach ($vendors as $vendor): ?>
          <option value="<?= (int)$vendor['id'] ?>" <?= (int)$vendor_id === (int)$vendor['id'] ? 'selected' : '' ?>><?= htmlspecialchars($vendor['business_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
      <div class="col-md-2">
        <button class="btn btn-sm btn-primary w-100">Apply</button>
      </div>
    </form>
  </div>
</div>

<div class="row g-3 mb-3">
  <?php
  $cards = [
      'Messages stored' => (int)$summary['submitted'],
      'Outbound' => (int)$summary['outbound'],
      'Delivered' => (int)$summary['delivered'],
      'Read' => (int)$summary['read'],
      'Failed' => (int)$summary['failed'],
  ];
  foreach ($cards as $label => $value): ?>
  <div class="col-6 col-md-2">
    <div class="card sk-stat-card h-100 mb-0"><div class="card-body py-3">
      <div class="text-muted small"><?= htmlspecialchars($label) ?></div>
      <div class="fs-4 fw-bold"><?= (int)$value ?></div>
    </div></div>
  </div>
  <?php endforeach; ?>
  <div class="col-6 col-md-2">
    <div class="card sk-stat-card h-100 mb-0"><div class="card-body py-3">
      <div class="text-muted small">Estimated service cost</div>
      <div class="fs-5 fw-bold"><?= $money($summary['estimated']) ?></div>
    </div></div>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-6">
    <div class="card sk-table-card h-100 mb-0">
      <div class="card-header d-flex justify-content-between align-items-center" style="cursor:pointer" onclick="var el=this.nextElementSibling;if(el)el.classList.toggle('d-none');"><h5 class="card-title mb-0">Monthly Usage</h5><span class="small text-muted">Click to expand</span></div>
      <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
          <thead><tr><th>Month</th><th>Outbound</th><th>Failed</th><th>Estimate</th><th>Meta invoice</th><th>Ad spend</th></tr></thead>
          <tbody>
          <?php if (!$monthly): ?>
            <tr><td colspan="6" class="text-muted p-3">No outbound messages in this period.</td></tr>
          <?php else: foreach ($monthly as $row): ?>
            <tr>
              <td><?= htmlspecialchars($row['month']) ?></td>
              <td><?= (int)$row['outbound'] ?></td>
              <td><?= (int)$row['failed'] ?></td>
              <td><?= $money($row['estimated']) ?></td>
              <td>Unavailable</td>
              <td>Not connected</td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
        </div>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card sk-table-card h-100 mb-0">
      <div class="card-header d-flex justify-content-between align-items-center" style="cursor:pointer" onclick="var el=this.nextElementSibling;if(el)el.classList.toggle('d-none');"><h5 class="card-title mb-0">Templates</h5><span class="small text-muted">Click to expand</span></div>
      <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
          <thead><tr><th>Template</th><th>Submitted</th><th>Failed</th><th>Estimate</th></tr></thead>
          <tbody>
          <?php if (!$templates): ?>
            <tr><td colspan="4" class="text-muted p-3">No template messages in this period.</td></tr>
          <?php else: foreach ($templates as $row): ?>
            <tr>
              <td><?= htmlspecialchars($row['name']) ?></td>
              <td><?= (int)$row['submitted'] ?></td>
              <td><?= (int)$row['failed'] ?></td>
              <td><?= $money($row['estimated']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="card sk-table-card mb-3">
  <div class="card-header d-flex justify-content-between align-items-center" style="cursor:pointer" onclick="var el=this.nextElementSibling;if(el)el.classList.toggle('d-none');"><h5 class="card-title mb-0">WhatsApp Campaigns</h5><span class="small text-muted">Click to expand</span></div>
  <div class="card-body p-0">
    <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0">
      <thead><tr><th>Campaign</th><th>Template</th><th>Sent</th><th>Delivered</th><th>Read</th><th>Failed</th><th>Message estimate</th><th>Ad spend</th><th>Orders</th></tr></thead>
      <tbody>
      <?php if (!$campaigns): ?>
        <tr><td colspan="9" class="text-muted p-3">No campaigns in this period.</td></tr>
      <?php else: foreach ($campaigns as $row): ?>
        <tr>
          <td><?= htmlspecialchars($row['name']) ?></td>
          <td><?= htmlspecialchars((string)($row['template_name'] ?? '')) ?></td>
          <td><?= (int)$row['sent'] ?></td>
          <td><?= (int)$row['delivered'] ?></td>
          <td><?= (int)$row['read_count'] ?></td>
          <td><?= (int)$row['failed'] ?></td>
          <td><?= $money($row['estimated']) ?></td>
          <td>Not connected</td>
          <td>No attribution</td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>

<div class="card sk-table-card">
  <div class="card-header d-flex justify-content-between align-items-center" style="cursor:pointer" onclick="var el=this.nextElementSibling;if(el)el.classList.toggle('d-none');"><h5 class="card-title mb-0">Messages</h5><span class="small text-muted">Click to expand</span></div>
  <div class="card-body p-0">
    <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0">
      <thead><tr><th>Time</th><th>Vendor</th><th>Phone</th><th>Direction</th><th>Template</th><th>Status</th><th>Billing</th></tr></thead>
      <tbody>
      <?php if (!$messages): ?>
        <tr><td colspan="7" class="text-muted p-3">No messages in this period.</td></tr>
      <?php else: foreach ($messages as $row): ?>
        <tr>
          <td><?= htmlspecialchars((string)$row['created_at']) ?></td>
          <td><?= (int)$row['vendor_id'] ?></td>
          <td><?= htmlspecialchars((string)$row['phone_masked']) ?></td>
          <td><?= htmlspecialchars((string)$row['direction']) ?></td>
          <td><?= htmlspecialchars((string)($row['template_name'] ?? '')) ?></td>
          <td><?= htmlspecialchars((string)$row['status']) ?></td>
          <td><?= $row['billable_label'] === 'estimated' ? 'Estimate' : 'Not billed here' ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
    </div>
  </div>
  <?php
    $this->load->view('admin/partials/pagination', [
        'total'        => (int)($total ?? 0),
        'page'         => (int)($page ?? 1),
        'limit'        => (int)($limit ?? 25),
        'base_url'     => site_url('admin/whatsapp/billing'),
        'query_params' => array_filter([
            'preset'      => $range['preset'] ?? 'month',
            'from'        => ($range['preset'] ?? '') === 'custom' ? ($range['from'] ?? '') : null,
            'to'          => ($range['preset'] ?? '') === 'custom' ? ($range['to'] ?? '') : null,
            'vendor_id'   => !empty($is_super) && !empty($vendor_id) ? $vendor_id : null,
            'granularity' => $metaFilters['granularity'] ?? 'DAY',
            'sender_mode' => $metaFilters['sender_mode'] ?? 'this_number',
        ]),
        'entity_label' => 'messages',
    ]);
  ?>
</div>

<?php if (isset($number_wise_rows)): ?>
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <strong>WhatsApp &amp; AI Usage Billing — Phone Number Wise</strong>
        <a href="<?= site_url('admin/whatsapp/billing/sync-meta?vendor_id=' . (int)$vendor_id . '&from=' . urlencode($range['from']) . '&to=' . urlencode($range['to'])) ?>" class="btn btn-outline-primary btn-sm">Sync Meta Pricing Analytics</a>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead>
                <tr>
                    <th>WhatsApp Number</th>
                    <th>WABA ID</th>
                    <th>In / Out WA</th>
                    <th>Meta Delivery (Mkt / Util / Auth / Svc / Free)</th>
                    <th>AI Responses (Reqs)</th>
                    <th>AI Tokens (In / Out)</th>
                    <th>Meta WA Cost</th>
                    <th>OpenAI (INR)</th>
                    <th>Gemini (INR)</th>
                    <th>Meta BA (INR)</th>
                    <th>Total Operating (INR)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($number_wise_rows)): ?>
                    <tr><td colspan="11" class="text-center text-muted py-3">No connected WhatsApp numbers found for the selected filter.</td></tr>
                <?php else: foreach ($number_wise_rows as $nr): ?>
                    <tr>
                        <td>
                            <a href="<?= site_url('admin/whatsapp/billing/number/' . urlencode($nr['phone_number_id']) . '?from=' . urlencode($range['from']) . '&to=' . urlencode($range['to'])) ?>">
                                <strong><?= html_escape($nr['display_phone']) ?></strong>
                            </a>
                            <div class="small text-muted"><code><?= html_escape($nr['phone_number_id']) ?></code></div>
                        </td>
                        <td><code><?= html_escape($nr['waba_id'] ?: '-') ?></code></td>
                        <td><?= (int)$nr['incoming_messages'] ?> / <?= (int)$nr['outgoing_messages'] ?></td>
                        <td class="small">
                            Mkt: <?= (int)($nr['meta_marketing_vol'] ?? 0) ?> &middot;
                            Util: <?= (int)($nr['meta_utility_vol'] ?? 0) ?> &middot;
                            Auth: <?= (int)($nr['meta_auth_vol'] ?? 0) ?> &middot;
                            Svc: <?= (int)($nr['meta_service_vol'] ?? 0) ?> &middot;
                            Free: <?= (int)($nr['meta_free_vol'] ?? 0) ?>
                        </td>
                        <td><?= (int)$nr['ai_responses'] ?> (<?= (int)$nr['ai_requests'] ?>)</td>
                        <td><?= number_format((int)$nr['ai_input_tokens']) ?> / <?= number_format((int)$nr['ai_output_tokens']) ?></td>
                        <td><?= html_escape($nr['meta_currency']) ?> <?= number_format((float)$nr['meta_whatsapp_cost'], 4) ?></td>
                        <td>&#8377;<?= number_format((float)$nr['openai_cost_inr'], 4) ?></td>
                        <td>&#8377;<?= number_format((float)$nr['gemini_cost_inr'], 4) ?></td>
                        <td>&#8377;<?= number_format((float)$nr['meta_ba_cost_inr'], 4) ?></td>
                        <td><strong>&#8377;<?= number_format((float)$nr['total_operating_cost_inr'], 4) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                <?php
                    $tIn = array_sum(array_column($number_wise_rows, 'incoming_messages'));
                    $tOut = array_sum(array_column($number_wise_rows, 'outgoing_messages'));
                    $tMeta = array_sum(array_column($number_wise_rows, 'meta_whatsapp_cost'));
                    $tOpenai = array_sum(array_column($number_wise_rows, 'openai_cost_inr'));
                    $tGemini = array_sum(array_column($number_wise_rows, 'gemini_cost_inr'));
                    $tMetaBa = array_sum(array_column($number_wise_rows, 'meta_ba_cost_inr'));
                    $tTotal = array_sum(array_column($number_wise_rows, 'total_operating_cost_inr'));
                ?>
                <tr class="table-light fw-bold">
                    <td colspan="2">Tenant Total (<?= count($number_wise_rows) ?> numbers)</td>
                    <td><?= (int)$tIn ?> / <?= (int)$tOut ?></td>
                    <td colspan="3"></td>
                    <td>&#8377;<?= number_format((float)$tMeta, 4) ?></td>
                    <td>&#8377;<?= number_format((float)$tOpenai, 4) ?></td>
                    <td>&#8377;<?= number_format((float)$tGemini, 4) ?></td>
                    <td>&#8377;<?= number_format((float)$tMetaBa, 4) ?></td>
                    <td>&#8377;<?= number_format((float)$tTotal, 4) ?></td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<script>
(function () {
  function initBillingSections() {
    ['Monthly Usage', 'Templates', 'WhatsApp Campaigns', 'Messages'].forEach(function (title) {
      document.querySelectorAll('.card-header h5').forEach(function (h5) {
        if (h5.textContent.trim() === title) {
          var body = h5.closest('.card-header').nextElementSibling;
          if (body && !body.classList.contains('d-none')) body.classList.add('d-none');
        }
      });
    });
  }
  function bindAjaxBilling() {
    initBillingSections();
    document.querySelectorAll('form[method="get"]').forEach(function (form) {
      if (form.dataset.ajaxBound) return;
      form.dataset.ajaxBound = '1';
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var qs = new URLSearchParams(new FormData(form)).toString();
        loadBillingUrl((form.action || window.location.pathname) + (qs ? '?' + qs : ''));
      });
    });
    document.querySelectorAll('a[href*="admin/whatsapp/billing"]').forEach(function (a) {
      if (a.dataset.ajaxBound || a.href.indexOf('/export') !== -1 || a.href.indexOf('/number/') !== -1) return;
      a.dataset.ajaxBound = '1';
      a.addEventListener('click', function (e) {
        e.preventDefault();
        loadBillingUrl(a.href);
      });
    });
  }
  function loadBillingUrl(url) {
    document.body.style.cursor = 'progress';
    fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.text(); })
      .then(function (html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var nextMain = doc.querySelector('.page-content, main, .container-fluid');
        var curMain = document.querySelector('.page-content, main, .container-fluid');
        if (nextMain && curMain) {
          curMain.innerHTML = nextMain.innerHTML;
          window.history.pushState({}, '', url);
          bindAjaxBilling();
        } else {
          window.location.href = url;
        }
      })
      .catch(function () { window.location.href = url; })
      .finally(function () { document.body.style.cursor = ''; });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bindAjaxBilling);
  else bindAjaxBilling();
})();
</script>

<?php if (!empty($module_summary)): ?>
<div class="card mb-4">
    <div class="card-header"><strong>Product Module Analytics (<?= html_escape(substr((string)$range['from'], 0, 7)) ?>)</strong></div>
    <div class="table-responsive">
        <table class="table table-sm table-striped mb-0">
            <thead>
                <tr>
                    <th>Product Module</th>
                    <th class="text-end">Usage Count</th>
                    <th class="text-end">Estimated Allocated Cost (INR)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($module_summary as $ms): ?>
                    <tr>
                        <td><?= html_escape($ms['label']) ?></td>
                        <td class="text-end"><?= number_format((int)$ms['total_usage']) ?></td>
                        <td class="text-end">&#8377;<?= number_format((float)$ms['estimated_cost'], 4) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
