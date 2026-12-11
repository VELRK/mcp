<?php
$account = $account ?? [];
$report = $report ?? ['summary'=>[], 'breakdown'=>[], 'details'=>[]];
$from = $from ?? null;
$to = $to ?? null;
$page_title = 'Vendor WhatsApp Report';
$page_subtitle = 'Account: ' . ($account['display_phone'] ?: $account['phone_number_id']);
$breadcrumb = [
    ['label' => 'Vendors', 'url' => site_url('admin/vendors')],
    ['label' => 'Vendor #' . (int)($account['vendor_id'] ?? 0), 'url' => site_url('admin/vendors/view/'.intval($account['vendor_id'] ?? 0))],
    'WhatsApp Report',
];
$page_actions = '<a href="' . site_url('admin/vendors/view/' . intval($account['vendor_id'])) . '" class="btn btn-light btn-sm"><i class="mdi mdi-arrow-left me-1"></i>Back to vendor</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>

<div class="card sk-filter-card mb-3">
  <div class="card-body">
    <form class="row g-2 align-items-end" method="get">
      <div class="col-auto">
        <label class="form-label small">From</label>
        <input type="date" name="from" class="form-control form-control-sm" value="<?= htmlspecialchars($from) ?>">
      </div>
      <div class="col-auto">
        <label class="form-label small">To</label>
        <input type="date" name="to" class="form-control form-control-sm" value="<?= htmlspecialchars($to) ?>">
      </div>
      <div class="col-auto">
        <button class="btn btn-primary btn-sm">Filter</button>
      </div>
      <div class="col-auto">
        <a class="btn btn-outline-secondary btn-sm" href="<?= site_url('admin/vendors/whatsapp_report/'.intval($account['id']).'?from='.urlencode($from).'&to='.urlencode($to).'&export=csv') ?>">Export CSV</a>
      </div>
    </form>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card sk-table-card mb-3">
      <div class="card-header"><h5 class="card-title mb-0">Summary</h5></div>
      <div class="card-body small">
        <div class="mb-1">Messages sent: <strong><?= (int)($report['summary']['messages_sent'] ?? 0) ?></strong></div>
        <div>Total spent: <strong><?= number_format((float)($report['summary']['total_spent'] ?? 0),4) .' '.htmlspecialchars($report['summary']['currency'] ?? '') ?></strong></div>
      </div>
    </div>

    <div class="card sk-table-card">
      <div class="card-header"><h5 class="card-title mb-0">Breakdown</h5></div>
      <div class="card-body small">
        <?php if (!empty($report['breakdown'])): ?>
          <ul class="list-unstyled mb-0">
            <?php foreach ($report['breakdown'] as $b): ?>
              <li><?= htmlspecialchars($b['message_type'] ?: 'unknown') ?> — <?= (int)$b['count'] ?> messages — spent <?= number_format((float)$b['spent'],4) ?></li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <div class="text-muted">No data</div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card sk-table-card">
      <div class="card-header"><h5 class="card-title mb-0">Recent Messages</h5></div>
      <div class="card-body p-0">
        <?php if (!empty($report['details'])): ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th>Sent At</th>
                <th>Recipient</th>
                <th>Type</th>
                <th>Cost</th>
                <th>Status</th>
                <th>Message ID</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($report['details'] as $d): ?>
                <tr>
                  <td><?= htmlspecialchars($d['sent_at']) ?></td>
                  <td><?= htmlspecialchars($d['recipient'] ?: '') ?></td>
                  <td><?= htmlspecialchars($d['message_type'] ?: '') ?></td>
                  <td><?= number_format((float)$d['cost'],4) .' '.htmlspecialchars($d['currency'] ?? '') ?></td>
                  <td><?= htmlspecialchars($d['status'] ?: '') ?></td>
                  <td class="font-monospace small text-break"><?= htmlspecialchars($d['message_id'] ?: '') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php else: ?>
          <div class="p-3 text-muted">No recent messages found.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
