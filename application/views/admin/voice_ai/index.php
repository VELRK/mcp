<div class="container-xxl flex-grow-1 container-p-y">
  <h4 class="fw-bold mb-3">Multi-Tenant AI Voice Agent (Exotel)</h4>

  <div class="row g-3 mb-4">
    <div class="col-md-2"><div class="card p-3"><div class="text-muted small">Total Calls</div><div class="fs-4 fw-bold"><?= (int)($analytics['total_calls'] ?? 0) ?></div></div></div>
    <div class="col-md-2"><div class="card p-3"><div class="text-muted small">Answered</div><div class="fs-4 fw-bold text-success"><?= (int)($analytics['answered_calls'] ?? 0) ?></div></div></div>
    <div class="col-md-2"><div class="card p-3"><div class="text-muted small">Missed</div><div class="fs-4 fw-bold text-warning"><?= (int)($analytics['missed_calls'] ?? 0) ?></div></div></div>
    <div class="col-md-2"><div class="card p-3"><div class="text-muted small">Transfers</div><div class="fs-4 fw-bold"><?= (int)($analytics['human_transfers'] ?? 0) ?></div></div></div>
    <div class="col-md-2"><div class="card p-3"><div class="text-muted small">Orders</div><div class="fs-4 fw-bold text-primary"><?= (int)($analytics['orders_generated'] ?? 0) ?></div></div></div>
    <div class="col-md-2"><div class="card p-3"><div class="text-muted small">Est. Cost</div><div class="fs-4 fw-bold">$<?= number_format((float)($analytics['total_cost'] ?? 0), 2) ?></div></div></div>
  </div>

  <div class="row g-4 mb-4">
    <div class="col-md-7">
      <div class="card p-3">
        <h6 class="fw-bold mb-3">Create / Update Voice Agent</h6>
        <form method="post" action="<?= site_url('admin/voice-ai/save-agent') ?>">
          <div class="row g-2">
            <div class="col-md-6"><label class="form-label">Agent Name</label><input type="text" name="name" class="form-control" required></div>
            <div class="col-md-3">
              <label class="form-label">Language</label>
              <select name="language" class="form-select">
                <?php foreach ($languages as $k => $v): ?><option value="<?= html_escape($k) ?>"><?= html_escape($v) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">Voice</label>
              <select name="voice" class="form-select">
                <?php foreach ($voices as $k => $v): ?><option value="<?= html_escape($k) ?>"><?= html_escape($v) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-12"><label class="form-label">Greeting</label><input type="text" name="greeting" class="form-control" placeholder="Vanakkam! How can I help you today?"></div>
            <div class="col-12"><label class="form-label">Instructions</label><textarea name="instructions" class="form-control" rows="2"></textarea></div>
            <div class="col-md-6"><label class="form-label">Human Transfer Number</label><input type="text" name="human_transfer_number" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Monthly Minute Limit</label><input type="number" name="monthly_minute_limit" class="form-control" value="0"></div>
            <div class="col-12 mt-2">
              <label class="form-check-label me-2"><input type="checkbox" name="is_active" value="1" checked> Active</label>
              <button type="submit" class="btn btn-primary btn-sm float-end">Save Agent</button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <div class="col-md-5">
      <div class="card p-3">
        <h6 class="fw-bold mb-3">Map Exotel Number</h6>
        <form method="post" action="<?= site_url('admin/voice-ai/save-number') ?>">
          <div class="mb-2"><label class="form-label">Exotel Number</label><input type="text" name="exotel_number" class="form-control" placeholder="+9180XXXXXXXX" required></div>
          <div class="mb-2">
            <label class="form-label">Voice Agent</label>
            <select name="agent_id" class="form-select" required>
              <?php foreach ($agents as $a): ?><option value="<?= (int)$a['id'] ?>"><?= html_escape($a['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="mb-2"><label class="form-label">Label</label><input type="text" name="label" class="form-control" placeholder="Main Support"></div>
          <button type="submit" class="btn btn-outline-primary btn-sm">Map Number</button>
        </form>
      </div>
    </div>
  </div>

  <div class="card p-3">
    <h6 class="fw-bold mb-3">Call History</h6>
    <div class="table-responsive">
      <table class="table table-sm">
        <thead><tr><th>From</th><th>To</th><th>Direction</th><th>Status</th><th>Duration</th><th>Summary</th><th>Cost</th></tr></thead>
        <tbody>
          <?php if (empty($calls)): ?>
            <tr><td colspan="7" class="text-muted text-center">No calls recorded yet.</td></tr>
          <?php else: foreach ($calls as $c): ?>
            <tr>
              <td><?= html_escape($c['from_number']) ?></td>
              <td><?= html_escape($c['to_number']) ?></td>
              <td><?= html_escape($c['direction']) ?></td>
              <td><?= html_escape($c['status']) ?></td>
              <td><?= (int)$c['duration_sec'] ?>s</td>
              <td><?= html_escape($c['summary'] ?? '—') ?></td>
              <td>$<?= number_format((float)$c['estimated_cost'], 4) ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
