<div class="container-xxl flex-grow-1 container-p-y">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Call Centre &amp; Supervisor Dashboard</h4>
    <a href="<?= site_url('admin/voice-ai') ?>" class="btn btn-sm btn-outline-primary">AI Voice Agent</a>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-md-2"><div class="card p-3"><div class="text-muted small">Active Calls</div><div class="fs-4 fw-bold text-info"><?= count($activeCalls ?? []) ?></div></div></div>
    <div class="col-md-2"><div class="card p-3"><div class="text-muted small">Total Calls (30d)</div><div class="fs-4 fw-bold"><?= (int)($analytics['total_calls'] ?? 0) ?></div></div></div>
    <div class="col-md-2"><div class="card p-3"><div class="text-muted small">Answered</div><div class="fs-4 fw-bold text-success"><?= (int)($analytics['answered_calls'] ?? 0) ?></div></div></div>
    <div class="col-md-2"><div class="card p-3"><div class="text-muted small">Missed</div><div class="fs-4 fw-bold text-warning"><?= (int)($analytics['missed_calls'] ?? 0) ?></div></div></div>
    <div class="col-md-2"><div class="card p-3"><div class="text-muted small">Transfers</div><div class="fs-4 fw-bold"><?= (int)($analytics['human_transfers'] ?? 0) ?></div></div></div>
    <div class="col-md-2"><div class="card p-3"><div class="text-muted small">Est. Cost</div><div class="fs-4 fw-bold">$<?= number_format((float)($analytics['total_cost'] ?? 0), 2) ?></div></div></div>
  </div>

  <div class="row g-4 mb-4">
    <div class="col-md-6">
      <div class="card p-3">
        <h6 class="fw-bold mb-3">Create Department &amp; Routing</h6>
        <form id="ccDeptForm" class="row g-2">
          <div class="col-md-6"><label class="form-label">Department Name</label><input type="text" name="name" class="form-control" placeholder="Sales / Support" required></div>
          <div class="col-md-6">
            <label class="form-label">Routing Strategy</label>
            <select name="routing_strategy" class="form-select">
              <option value="round_robin">Round Robin</option>
              <option value="least_busy">Least Busy</option>
              <option value="simultaneous">Simultaneous Ring</option>
              <option value="sequential">Sequential Ring</option>
            </select>
          </div>
          <div class="col-md-6"><label class="form-label">Overflow Number</label><input type="text" name="overflow_number" class="form-control" placeholder="+91..."></div>
          <div class="col-md-6"><label class="form-label">Max Wait (sec)</label><input type="number" name="max_wait_seconds" class="form-control" value="60"></div>
          <div class="col-12 mt-2"><button type="submit" class="btn btn-primary btn-sm">Add Department</button></div>
        </form>
        <hr>
        <div class="table-responsive">
          <table class="table table-sm mb-0">
            <thead><tr><th>Name</th><th>Strategy</th><th>Overflow</th><th>Max Wait</th></tr></thead>
            <tbody>
              <?php if (empty($departments)): ?>
                <tr><td colspan="4" class="text-muted text-center">No departments yet.</td></tr>
              <?php else: foreach ($departments as $d): ?>
                <tr>
                  <td><?= html_escape($d['name']) ?></td>
                  <td><span class="badge bg-label-primary"><?= html_escape($d['routing_strategy']) ?></span></td>
                  <td><?= html_escape($d['overflow_number'] ?: '—') ?></td>
                  <td><?= (int)$d['max_wait_seconds'] ?>s</td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-md-6">
      <div class="card p-3">
        <h6 class="fw-bold mb-3">Add Employee / Agent</h6>
        <form id="ccEmpForm" class="row g-2">
          <div class="col-md-6"><label class="form-label">Name</label><input type="text" name="name" class="form-control" required></div>
          <div class="col-md-6"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" placeholder="+91..." required></div>
          <div class="col-md-4">
            <label class="form-label">Department</label>
            <select name="department_id" class="form-select">
              <option value="">Any</option>
              <?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>"><?= html_escape($d['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Role</label>
            <select name="role" class="form-select">
              <option value="agent">Agent</option>
              <option value="supervisor">Supervisor</option>
              <option value="admin">Admin</option>
            </select>
          </div>
          <div class="col-md-4"><label class="form-label">Max Concurrent</label><input type="number" name="max_concurrent_calls" class="form-control" value="2"></div>
          <div class="col-12"><label class="form-label">Skills (comma-separated)</label><input type="text" name="skills" class="form-control" placeholder="tamil, sales, billing"></div>
          <div class="col-12 mt-2"><button type="submit" class="btn btn-outline-primary btn-sm">Add Employee</button></div>
        </form>
        <hr>
        <div class="table-responsive">
          <table class="table table-sm mb-0">
            <thead><tr><th>Name</th><th>Phone</th><th>Role</th><th>Status</th><th>Active/Max</th></tr></thead>
            <tbody>
              <?php if (empty($employees)): ?>
                <tr><td colspan="5" class="text-muted text-center">No employees yet.</td></tr>
              <?php else: foreach ($employees as $e): ?>
                <tr>
                  <td><?= html_escape($e['name']) ?></td>
                  <td><?= html_escape($e['phone']) ?></td>
                  <td><?= html_escape($e['role']) ?></td>
                  <td><span class="badge bg-label-success"><?= html_escape($e['status']) ?></span></td>
                  <td><?= (int)$e['active_calls_count'] ?> / <?= (int)$e['max_concurrent_calls'] ?></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="card p-3 mb-4">
    <h6 class="fw-bold mb-3">Live Active Calls &amp; Supervisor Controls</h6>
    <div class="table-responsive">
      <table class="table table-sm">
        <thead><tr><th>Call SID</th><th>From</th><th>To</th><th>Status</th><th>Supervisor Actions</th></tr></thead>
        <tbody>
          <?php if (empty($activeCalls)): ?>
            <tr><td colspan="5" class="text-muted text-center">No active calls right now.</td></tr>
          <?php else: foreach ($activeCalls as $c): ?>
            <tr>
              <td><?= html_escape($c['exotel_call_sid']) ?></td>
              <td><?= html_escape($c['from_number']) ?></td>
              <td><?= html_escape($c['to_number']) ?></td>
              <td><span class="badge bg-label-info"><?= html_escape($c['status']) ?></span></td>
              <td>
                <button class="btn btn-xs btn-outline-secondary" onclick="supAction(<?= (int)$c['id'] ?>, 'monitor_listen')">Listen</button>
                <button class="btn btn-xs btn-outline-warning" onclick="supAction(<?= (int)$c['id'] ?>, 'monitor_whisper')">Whisper</button>
                <button class="btn btn-xs btn-outline-danger" onclick="supAction(<?= (int)$c['id'] ?>, 'monitor_barge')">Barge</button>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card p-3">
    <h6 class="fw-bold mb-3">Scheduled Callbacks &amp; Missed Call Follow-ups</h6>
    <form id="ccCallbackForm" class="row g-2 mb-3">
      <div class="col-md-3"><input type="text" name="customer_phone" class="form-control form-control-sm" placeholder="Customer Phone" required></div>
      <div class="col-md-3">
        <select name="employee_id" class="form-select form-select-sm">
          <option value="">Assign Employee (Optional)</option>
          <?php foreach ($employees as $e): ?><option value="<?= (int)$e['id'] ?>"><?= html_escape($e['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4"><input type="text" name="notes" class="form-control form-control-sm" placeholder="Callback notes"></div>
      <div class="col-md-2"><button type="submit" class="btn btn-sm btn-primary w-100">Schedule</button></div>
    </form>
    <div class="table-responsive">
      <table class="table table-sm mb-0">
        <thead><tr><th>Customer</th><th>Scheduled At</th><th>Retries</th><th>Status</th><th>Notes</th></tr></thead>
        <tbody>
          <?php if (empty($callbacks)): ?>
            <tr><td colspan="5" class="text-muted text-center">No scheduled callbacks.</td></tr>
          <?php else: foreach ($callbacks as $cb): ?>
            <tr>
              <td><?= html_escape($cb['customer_phone']) ?></td>
              <td><?= html_escape($cb['scheduled_at']) ?></td>
              <td><?= (int)$cb['retry_count'] ?> / <?= (int)$cb['max_retries'] ?></td>
              <td><span class="badge bg-label-warning"><?= html_escape($cb['status']) ?></span></td>
              <td><?= html_escape($cb['notes'] ?? '—') ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
(function () {
  function postForm(formId, url) {
    var f = document.getElementById(formId);
    if (!f) return;
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      fetch(url, { method: 'POST', body: new FormData(f), credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) { if (d && d.success) location.reload(); else alert((d && d.message) || 'Failed'); });
    });
  }
  postForm('ccDeptForm', <?= json_encode(site_url('admin/call-centre/save-department')) ?>);
  postForm('ccEmpForm', <?= json_encode(site_url('admin/call-centre/save-employee')) ?>);
  postForm('ccCallbackForm', <?= json_encode(site_url('admin/call-centre/schedule-callback')) ?>);
  window.supAction = function (callId, action) {
    var phone = prompt('Enter supervisor phone number for ' + action + ':');
    if (!phone) return;
    var fd = new FormData();
    fd.append('action', action);
    fd.append('phone', phone);
    fetch(<?= json_encode(site_url('admin/call-centre/supervisor/')) ?> + callId, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) { alert(d && d.success ? ('Initiated: ' + d.leg_sid) : 'Failed'); });
  };
})();
</script>
