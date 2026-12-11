<?php
$page_title = 'Product Reviews';
$page_subtitle = 'Moderate customer product ratings, written feedback, and media uploads.';
$breadcrumb = [
    ['label' => 'Store', 'url' => site_url('admin/products')],
    'Reviews',
];
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb'));
?>

<div id="alertBox" class="mt-2"></div>

<ul class="nav nav-tabs mb-3" id="reviewTabs">
  <?php foreach (['pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected'] as $s=>$label): ?>
  <li class="nav-item">
    <a class="nav-link <?= $status===$s?'active':'' ?>" href="<?= site_url('admin/reviews?status='.$s) ?>">
      <?= $label ?>
      <span class="badge <?= $s==='pending'?'badge-label-warning':($s==='approved'?'badge-label-success':'badge-label-secondary') ?> ms-1">
        <?= $counts[$s] ?>
      </span>
    </a>
  </li>
  <?php endforeach; ?>
</ul>

<div class="card sk-table-card">
  <div class="card-header">
    <h5 class="card-title mb-0"><?= ucfirst($status) ?> Reviews</h5>
    <span class="badge badge-label-secondary"><?= count($reviews ?? []) ?> reviews</span>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th style="width:40px">#</th>
            <th>Product</th>
            <th>Customer</th>
            <th style="width:120px">Rating</th>
            <th>Review</th>
            <th style="width:120px">Date</th>
            <th class="text-end" style="width:140px">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($reviews as $i => $r): ?>
          <tr id="row-<?= $r['id'] ?>">
            <td class="text-muted small"><?= $i+1 ?></td>
            <td class="fw-semibold small"><?= htmlspecialchars($r['product_name'] ?? 'N/A') ?></td>
            <td>
              <div class="fw-medium small"><?= htmlspecialchars($r['user_name'] ?? 'Guest') ?></div>
              <div class="text-muted" style="font-size:.75rem"><?= htmlspecialchars($r['user_email'] ?? '') ?></div>
            </td>
            <td class="text-nowrap">
              <?php for ($s=1;$s<=5;$s++): ?>
                <i class="mdi mdi-star<?= $s<=$r['rating']?' text-warning':'-outline text-muted' ?>" style="font-size:.9rem"></i>
              <?php endfor; ?>
              <span class="small ms-1 fw-medium"><?= $r['rating'] ?>/5</span>
            </td>
            <td class="small text-muted" style="max-width:280px">
              <?php if ($r['title']): ?><div class="fw-semibold text-body"><?= htmlspecialchars($r['title']) ?></div><?php endif; ?>
              <span title="<?= htmlspecialchars($r['body'] ?? '') ?>">
                <?= htmlspecialchars(mb_substr($r['body'] ?? '', 0, 100)) ?><?= mb_strlen($r['body'] ?? '') > 100 ? '…' : '' ?>
              </span>
              <?php if (!empty($r['media'])): ?>
              <div class="d-flex flex-wrap gap-1 mt-2">
                <?php foreach ($r['media'] as $m): ?>
                  <?php if (($m['media_type'] ?? '') === 'image'): ?>
                    <a href="<?= base_url($m['file_path']) ?>" target="_blank" rel="noopener">
                      <img src="<?= base_url($m['file_path']) ?>" alt="" style="width:40px;height:40px;object-fit:cover;border-radius:6px;border:1px solid var(--sk-border);">
                    </a>
                  <?php else: ?>
                    <a href="<?= base_url($m['file_path']) ?>" target="_blank" rel="noopener" class="badge badge-label-secondary text-decoration-none">Video</a>
                  <?php endif; ?>
                <?php endforeach; ?>
              </div>
              <?php endif; ?>
            </td>
            <td class="small text-muted"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
            <td class="text-end">
              <div class="sk-actions">
                <?php if ($r['status'] !== 'approved'): ?>
                <button class="btn btn-label-success btn-sm btn-icon" title="Approve" onclick="setStatus(<?= $r['id'] ?>,'approve')">
                  <i class="mdi mdi-check"></i>
                </button>
                <?php endif; ?>
                <?php if ($r['status'] !== 'rejected'): ?>
                <button class="btn btn-label-warning btn-sm btn-icon" title="Reject" onclick="setStatus(<?= $r['id'] ?>,'reject')">
                  <i class="mdi mdi-close"></i>
                </button>
                <?php endif; ?>
                <button class="btn btn-label-danger btn-sm btn-icon" title="Delete" onclick="deleteReview(<?= $r['id'] ?>)">
                  <i class="mdi mdi-trash-can-outline"></i>
                </button>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($reviews)): ?>
          <tr><td colspan="7" class="sk-empty-state"><i class="mdi mdi-star-outline"></i>No <?= htmlspecialchars($status) ?> reviews.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
function showAlert(msg, type='success') {
  document.getElementById('alertBox').innerHTML =
    `<div class="alert alert-${type} alert-dismissible fade show">${msg}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`;
}
function setStatus(id, action) {
  fetch(`<?= base_url('admin/reviews/') ?>${action}/${id}`, {method:'POST'})
    .then(r=>r.json()).then(res=>{
      if (res.success) { showAlert(`Review ${action}d.`); setTimeout(()=>location.reload(),700); }
    });
}
function deleteReview(id) {
  if (!confirm('Delete this review permanently?')) return;
  fetch(`<?= base_url('admin/reviews/delete/') ?>${id}`, {method:'POST'})
    .then(r=>r.json()).then(res=>{
      if (res.success) { document.getElementById('row-'+id)?.remove(); showAlert('Review deleted.'); }
    });
}
</script>
