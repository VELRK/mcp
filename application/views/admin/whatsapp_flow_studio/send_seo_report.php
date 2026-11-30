<div class="sk-page-header d-flex flex-wrap align-items-center justify-content-between gap-2">
  <div>
    <h5 class="sk-page-title mb-0">Send Weekly SEO Report Flow</h5>
    <div class="small text-muted">
      Meta WhatsApp <strong>Flow</strong> with dynamic client data. PDF opens via secure HTTPS link inside the Flow (Flows cannot attach a binary PDF like templates).
    </div>
  </div>
  <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('admin/whatsapp/flow-studio') ?>">Back</a>
</div>

<?php if ($this->session->flashdata('error')): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($this->session->flashdata('error')) ?></div>
<?php endif; ?>

<div class="card sk-table-card shadow-sm">
  <div class="card-body">
    <ol class="small text-muted mb-3">
      <li>Create / publish the Flow: <a href="<?= site_url('admin/whatsapp/flow-studio/seed-seo-report') ?>">Weekly SEO Report Flow</a></li>
      <li>Upload CSV — each row = one client + their report PDF URL</li>
      <li>Customer opens the Flow and taps <em>Open PDF report</em></li>
    </ol>
    <form method="post" enctype="multipart/form-data" action="<?= site_url('admin/whatsapp/flow-studio/send-seo-report') ?>">
      <label class="form-label">CSV file</label>
      <input type="file" name="audience_csv" class="form-control" accept=".csv,text/csv" required>
      <div class="form-text mb-3">
        Columns: <code>phone,client_name,start_date,end_date,pdf_url,shop_name,website</code><br>
        Example: <code>6012…,ABC Technologies,2026-11-23,2026-11-29,https://cdn…/ABC_Weekly_SEO_Report.pdf,Webpulls,https://webpulls.com</code>
      </div>
      <button class="btn btn-success" type="submit">Send Flows</button>
    </form>
  </div>
</div>
