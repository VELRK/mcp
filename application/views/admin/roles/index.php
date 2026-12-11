<?php
$page_title = 'Roles & Permissions';
$page_subtitle = 'Manage role hierarchies, module access policies, and staff role assignments.';
$breadcrumb = [
    ['label' => 'Admin', 'url' => site_url('admin/dashboard')],
    'Roles & Permissions',
];
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb'));
?>

<div class="row g-3">
  <div class="col-lg-5">
    <div class="card sk-table-card">
      <div class="card-header"><h5 class="card-title mb-0">Roles</h5></div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Role</th><th>Slug</th><th class="text-end">Action</th></tr></thead>
            <tbody>
              <?php foreach ($roles as $r): ?>
              <tr>
                <td class="fw-medium"><?= htmlspecialchars($r['name']) ?><?= $r['is_system'] ? ' <span class="badge badge-label-secondary ms-1">System</span>' : '' ?></td>
                <td><code><?= htmlspecialchars($r['slug']) ?></code></td>
                <td class="text-end"><a href="<?= site_url('admin/roles/permissions/'.$r['id']) ?>" class="btn btn-sm btn-label-primary">Permissions</a></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card sk-table-card">
      <div class="card-header"><h5 class="card-title mb-0">Admin Users — Assign Role</h5></div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Name</th><th>Email</th><th>Current Role</th><th>Assign</th></tr></thead>
            <tbody>
              <?php foreach ($admins as $a): ?>
              <tr>
                <td class="fw-medium"><?= htmlspecialchars($a['name']) ?></td>
                <td class="small text-muted"><?= htmlspecialchars($a['email']) ?></td>
                <td><span class="badge badge-label-info"><?= htmlspecialchars($a['role_name'] ?? $a['role']) ?></span></td>
                <td>
                  <form method="post" action="<?= site_url('admin/roles/assign_admin') ?>" class="d-flex gap-1">
                    <input type="hidden" name="admin_id" value="<?= $a['id'] ?>">
                    <select name="role_id" class="form-select form-select-sm" style="max-width:150px">
                      <option value="">— Legacy role —</option>
                      <?php foreach ($roles as $r): ?>
                      <option value="<?= $r['id'] ?>" <?= (int)($a['role_id'] ?? 0) === (int)$r['id'] ? 'selected' : '' ?>><?= htmlspecialchars($r['name']) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary">Save</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card sk-table-card mt-3">
      <div class="card-header"><h5 class="card-title mb-0">Permission Modules</h5></div>
      <div class="card-body">
        <?php foreach ($permissions as $module => $perms): ?>
        <div class="mb-2"><strong class="text-capitalize"><?= htmlspecialchars($module) ?></strong>:
          <?php foreach ($perms as $p): ?><span class="badge badge-label-secondary me-1"><?= htmlspecialchars($p['action']) ?></span><?php endforeach; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
