<?php
$page_title = 'Permissions — ' . ($role['name'] ?? '');
$page_subtitle = 'Configure module-level capabilities for this role.';
$breadcrumb = [
    ['label' => 'Roles', 'url' => site_url('admin/roles')],
    $role['name'] ?? 'Permissions',
];
$page_actions = '<a href="' . site_url('admin/roles') . '" class="btn btn-sm btn-light"><i class="mdi mdi-arrow-left me-1"></i>Back to Roles</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>

<form method="post" class="card sk-table-card">
  <div class="card-header"><h5 class="card-title mb-0">Module Capabilities</h5></div>
  <div class="card-body">
    <?php foreach ($permissions as $module => $perms): ?>
    <div class="mb-4">
      <h6 class="text-uppercase text-muted small fw-bold"><?= htmlspecialchars($module) ?></h6>
      <div class="row g-2">
        <?php foreach ($perms as $p): ?>
        <div class="col-md-4">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="permissions[]" value="<?= $p['id'] ?>" id="perm<?= $p['id'] ?>"
              <?= in_array((int)$p['id'], $assigned, true) ? 'checked' : '' ?>>
            <label class="form-check-label" for="perm<?= $p['id'] ?>"><?= htmlspecialchars($p['description']) ?></label>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <div class="card-footer"><button type="submit" class="btn btn-primary"><i class="mdi mdi-content-save-outline me-1"></i>Save Permissions</button></div>
</form>
