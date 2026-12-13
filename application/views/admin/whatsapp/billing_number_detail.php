<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">WhatsApp &amp; AI Number Report: <?= html_escape($account['display_phone'] ?: $account['phone_number_id']) ?></h4>
            <div class="text-muted small">
                Phone Number ID: <code><?= html_escape($account['phone_number_id']) ?></code> &middot;
                WABA ID: <code><?= html_escape($account['waba_id'] ?? '-') ?></code> &middot;
                Business: <strong><?= html_escape($account['vendor_name'] ?? ('Vendor #' . $account['vendor_id'])) ?></strong>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= site_url('admin/whatsapp/billing?vendor_id=' . (int)$account['vendor_id'] . '&from=' . urlencode($range['from']) . '&to=' . urlencode($range['to'])) ?>" class="btn btn-outline-secondary btn-sm">Back to Billing</a>
            <a href="<?= site_url('admin/whatsapp/billing/number-export/' . urlencode($account['phone_number_id']) . '?type=wa&from=' . urlencode($range['from']) . '&to=' . urlencode($range['to'])) ?>" class="btn btn-outline-primary btn-sm">Export WA CSV</a>
            <a href="<?= site_url('admin/whatsapp/billing/number-export/' . urlencode($account['phone_number_id']) . '?type=ai&from=' . urlencode($range['from']) . '&to=' . urlencode($range['to'])) ?>" class="btn btn-outline-success btn-sm">Export AI CSV</a>
        </div>
    </div>

    <form method="get" class="row g-2 mb-4">
        <div class="col-auto">
            <input type="date" name="from" value="<?= html_escape($range['from']) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-auto">
            <input type="date" name="to" value="<?= html_escape($range['to']) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        </div>
    </form>

    <?php if (!empty($category_usage)): ?>
    <div class="card mb-4">
        <div class="card-header"><strong>Category Wise Monthly Usage (Meta Analytics)</strong></div>
        <div class="table-responsive">
            <table class="table table-sm table-striped mb-0">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Free</th>
                        <th class="text-end">Paid</th>
                        <th class="text-end">Meta Cost</th>
                        <th>Source</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($category_usage as $cu): ?>
                        <tr>
                            <td class="text-capitalize"><strong><?= html_escape($cu['pricing_category']) ?></strong></td>
                            <td class="text-end"><?= number_format((int)$cu['total_qty']) ?></td>
                            <td class="text-end"><?= number_format((int)$cu['free_qty']) ?></td>
                            <td class="text-end"><?= number_format((int)$cu['paid_qty']) ?></td>
                            <td class="text-end"><?= html_escape($cu['currency']) ?> <?= number_format((float)$cu['amount'], 4) ?></td>
                            <td><code><?= html_escape($cu['source']) ?></code></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <strong>WhatsApp Message Report (<?= (int)$wa_events['total'] ?>)</strong>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-striped mb-0">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>Direction</th>
                        <th>Customer WA ID</th>
                        <th>Type</th>
                        <th>Pricing Category</th>
                        <th>Delivery Status</th>
                        <th>Meta Message ID</th>
                        <th>Billable</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($wa_events['rows'])): ?>
                        <tr><td colspan="8" class="text-center text-muted py-3">No WhatsApp usage events recorded in this period.</td></tr>
                    <?php else: foreach ($wa_events['rows'] as $r): ?>
                        <tr>
                            <td><?= html_escape($r['event_timestamp']) ?></td>
                            <td><span class="badge bg-<?= $r['direction'] === 'inbound' ? 'info' : 'primary' ?>"><?= html_escape($r['direction']) ?></span></td>
                            <td><?= html_escape($r['customer_wa_id'] ?? '-') ?></td>
                            <td><?= html_escape($r['message_type']) ?></td>
                            <td><?= html_escape($r['pricing_category']) ?></td>
                            <td><?= html_escape($r['delivery_status']) ?></td>
                            <td><code><?= html_escape($r['meta_message_id']) ?></code></td>
                            <td><?= !empty($r['is_billable']) ? '<span class="badge bg-warning text-dark">Billable</span>' : '<span class="badge bg-secondary">Free</span>' ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <strong>AI Agent Execution Report (<?= (int)$ai_execs['total'] ?>)</strong>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-striped mb-0">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>Customer Msg Ref</th>
                        <th>Provider / Model</th>
                        <th>Requests</th>
                        <th>Input / Output Tokens</th>
                        <th>Tool Calls</th>
                        <th>Duration</th>
                        <th>Provider Cost</th>
                        <th>INR Cost</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($ai_execs['rows'])): ?>
                        <tr><td colspan="10" class="text-center text-muted py-3">No AI agent executions recorded in this period.</td></tr>
                    <?php else: foreach ($ai_execs['rows'] as $r): ?>
                        <tr>
                            <td><?= html_escape($r['created_at']) ?></td>
                            <td><code><?= html_escape($r['customer_message_ref'] ?? '-') ?></code></td>
                            <td><?= html_escape($r['provider'] . ' / ' . $r['model']) ?></td>
                            <td><?= (int)$r['ai_request_count'] ?></td>
                            <td><?= number_format((int)$r['input_tokens']) ?> / <?= number_format((int)$r['output_tokens']) ?></td>
                            <td><?= (int)$r['tool_call_count'] ?></td>
                            <td><?= (int)$r['processing_duration_ms'] ?> ms</td>
                            <td><?= html_escape($r['currency']) ?> <?= number_format((float)$r['provider_cost'], 6) ?></td>
                            <td>&#8377;<?= number_format((float)$r['inr_cost'], 4) ?></td>
                            <td><span class="badge bg-<?= $r['execution_status'] === 'success' ? 'success' : 'danger' ?>"><?= html_escape($r['execution_status']) ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
