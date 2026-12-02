<?php
$wf = is_array($workflow ?? null) ? $workflow : [];
$steps = is_array($wf['steps'] ?? null) ? $wf['steps'] : [];
$meta = is_array($wf['workflow'] ?? null) ? $wf['workflow'] : [];
$templates = is_array($templates ?? null) ? $templates : [];
$canonical = is_array($canonical ?? null) ? $canonical : [];
if (!$steps && $canonical) {
    $i = 0;
    foreach ($canonical as $key => $c) {
        $steps[] = [
            'step_key' => $key,
            'title' => $c['title'],
            'enabled' => 1,
            'mandatory' => (int)$c['mandatory'],
            'prompt_text' => $c['prompt'],
            'sort_order' => $i++,
            'tool_hint' => $c['tool_hint'],
        ];
    }
}
$page_title = 'AI Sales Steps';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    'AI Sales Steps',
];
$this->load->view('admin/partials/page_title', compact('page_title', 'breadcrumb'));
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <small class="text-muted">Database-driven WhatsApp sales workflow per shop. Configure the product label and step prompts without hardcoding industry logic.</small>
  <a class="btn btn-light border btn-sm" href="<?= site_url('admin/whatsapp/payment-connect' . (!empty($is_super) && (int)($vendor_id ?? 0) > 0 ? '?vendor_id='.(int)$vendor_id : '')) ?>"><i class="mdi mdi-credit-card-outline me-1"></i>Payment connect</a>
</div>

<?php if (empty($wf['ok']) && (int)($vendor_id ?? 0) > 0): ?>
<div class="alert alert-warning">Workflow invalid or missing: <?= htmlspecialchars((string)($wf['error'] ?? 'unknown')) ?>. Fix steps below (confirm_order must come before payment).</div>
<?php endif; ?>

<div class="card sk-table-card">
  <div class="card-header">
    <h5 class="card-title mb-0">Sales Conversation Pipeline</h5>
  </div>
  <div class="card-body">
    <form method="post" action="<?= site_url('admin/whatsapp/ai-sales-steps') ?>">
      <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
      <?php if (!empty($is_super)): ?>
      <div class="mb-3">
        <label class="form-label">Shop</label>
        <select name="vendor_id" class="form-select" onchange="location.href='<?= site_url('admin/whatsapp/ai-sales-steps') ?>?vendor_id='+this.value">
          <option value="0">Choose a shop</option>
          <?php foreach (($vendors ?? []) as $vendor): ?>
          <option value="<?= (int)$vendor['id'] ?>" <?= (int)($vendor_id ?? 0) === (int)$vendor['id'] ? 'selected' : '' ?>><?= htmlspecialchars($vendor['store_name'] ?: ($vendor['business_name'] ?? ('Shop '.$vendor['id']))) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php else: ?>
      <input type="hidden" name="vendor_id" value="<?= (int)($vendor_id ?? 0) ?>">
      <?php endif; ?>

      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <label class="form-label">Flow name</label>
          <input type="text" name="name" class="form-control" value="<?= htmlspecialchars((string)($meta['name'] ?? 'Default sales flow')) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Industry template</label>
          <select name="industry_template" class="form-select">
            <?php foreach ($templates as $key => $tpl): ?>
            <option value="<?= htmlspecialchars($key) ?>" <?= (($meta['industry_template'] ?? 'generic') === $key) ? 'selected' : '' ?>><?= htmlspecialchars($tpl['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">What this shop sells (label)</label>
          <input type="text" name="product_label" class="form-control" maxlength="40" value="<?= htmlspecialchars((string)($wf['product_label'] ?? $meta['product_label'] ?? 'products')) ?>" placeholder="products / sarees / jewellery / items">
        </div>
        <div class="col-12">
          <label class="form-label">Welcome message</label>
          <textarea name="welcome_text" class="form-control" rows="2" maxlength="500"><?= htmlspecialchars((string)($wf['welcome_text'] ?? $meta['welcome_text'] ?? '')) ?></textarea>
        </div>
        <div class="col-12">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="require_confirm_before_pay" value="1" id="req_confirm" <?= !isset($meta['require_confirm_before_pay']) || !empty($meta['require_confirm_before_pay']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="req_confirm">Require tenant order confirmation code before payment (recommended for multi-vendor)</label>
          </div>
        </div>
      </div>

      <label class="form-label">Steps (order matters)</label>
      <?php foreach ($steps as $idx => $step):
          $key = (string)($step['step_key'] ?? '');
          if ($key === '') continue;
          $locked = in_array($key, ['greeting', 'confirm_order', 'payment'], true);
      ?>
      <div class="border rounded p-3 mb-2">
        <input type="hidden" name="step_key[]" value="<?= htmlspecialchars($key) ?>">
        <div class="d-flex flex-wrap gap-3 align-items-center mb-2">
          <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" name="step_enabled[]" value="<?= htmlspecialchars($key) ?>" id="en_<?= htmlspecialchars($key) ?>" <?= !empty($step['enabled']) || $locked ? 'checked' : '' ?> <?= $locked ? 'onclick="return false;"' : '' ?>>
            <label class="form-check-label" for="en_<?= htmlspecialchars($key) ?>"><code><?= htmlspecialchars($key) ?></code></label>
          </div>
          <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" name="step_mandatory[]" value="<?= htmlspecialchars($key) ?>" id="mand_<?= htmlspecialchars($key) ?>" <?= !empty($step['mandatory']) || $locked ? 'checked' : '' ?> <?= $locked ? 'onclick="return false;"' : '' ?>>
            <label class="form-check-label" for="mand_<?= htmlspecialchars($key) ?>">Mandatory</label>
          </div>
          <div style="width:90px">
            <input type="number" name="step_sort[]" class="form-control form-control-sm" value="<?= (int)($step['sort_order'] ?? $idx) ?>" title="Sort order">
          </div>
          <div class="flex-grow-1">
            <input type="text" name="step_title[]" class="form-control form-control-sm" maxlength="80" value="<?= htmlspecialchars((string)($step['title'] ?? $key)) ?>">
          </div>
        </div>
        <textarea name="step_prompt[]" class="form-control form-control-sm" rows="2" placeholder="AI instructions for this step"><?= htmlspecialchars((string)($step['prompt_text'] ?? '')) ?></textarea>
        <?php if (!empty($step['tool_hint'])): ?>
        <div class="form-text">Tools: <?= htmlspecialchars((string)$step['tool_hint']) ?></div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>

      <button class="btn btn-primary mt-2" <?= (int)($vendor_id ?? 0) < 1 ? 'disabled' : '' ?>><i class="mdi mdi-content-save-outline me-1"></i>Save AI sales workflow</button>
    </form>
  </div>
</div>
