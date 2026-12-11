<?php
$page_title = 'Import Customers';
$page_subtitle = 'Bulk upload customer records from an Excel or CSV export.';
$breadcrumb = [
    ['label' => 'Customers', 'url' => site_url('admin/customers')],
    'Import CSV',
];
$page_actions = '<a href="' . site_url('admin/customers') . '" class="btn btn-sm btn-light"><i class="mdi mdi-arrow-left me-1"></i>Back</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>

<div class="row g-3">
  <div class="col-lg-7">
    <form method="post" action="<?= site_url('admin/customers/import') ?>" enctype="multipart/form-data"
          class="card sk-table-card">
      <div class="card-header"><h5 class="card-title mb-0">Upload Customer CSV</h5></div>
      <div class="card-body">
        <p class="text-muted small mb-3">
          Upload a CSV exported from Excel. Required column: <code>name</code>.
          Also need <code>phone</code> and/or <code>email</code> (email is optional).
          Optional: <code>status</code> (1/0 or Active/Blocked). Password is not required.
        </p>
        <div class="mb-3">
          <label class="form-label">CSV file <span class="text-danger">*</span></label>
          <input type="file" name="import_file" class="form-control" accept=".csv,text/csv" required>
        </div>
        <div class="alert alert-light border small mb-0">
          Duplicate emails/phones are skipped automatically. Passwords are auto-generated.
        </div>
      </div>
      <div class="card-footer d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-primary fw-semibold">
          <i class="mdi mdi-upload me-1"></i>Import Customers
        </button>
        <a href="<?= site_url('admin/customers/import_template') ?>" class="btn btn-light">
          <i class="mdi mdi-file-delimited-outline me-1"></i>Download template
        </a>
      </div>
    </form>
  </div>
  <div class="col-lg-5">
    <div class="card sk-table-card">
      <div class="card-header"><h5 class="card-title mb-0">How to Import from Excel</h5></div>
      <div class="card-body small text-muted">
        <ol class="mb-0 ps-3">
          <li class="mb-2">Download the template or export the current customer list.</li>
          <li class="mb-2">Open the file in Excel, edit rows, then <strong>Save As &rarr; CSV UTF-8</strong>.</li>
          <li class="mb-2">Upload that CSV here.</li>
          <li>Status values: <code>1</code> / Active, or <code>0</code> / Blocked.</li>
        </ol>
      </div>
    </div>
  </div>
</div>
