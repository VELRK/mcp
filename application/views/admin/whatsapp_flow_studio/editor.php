<?php
$row = $row ?? [];
$id = (int)($row['id'] ?? 0);
$builder = $builder ?? [];
$registry = $registry ?? [];
unset($registry['_meta']);
// Form is structural (nested children) — keep in registry, hide from simple palette.
$paletteSkip = ['Form' => true];
$groups = [];
foreach ($registry as $type => $meta) {
    if (isset($paletteSkip[$type])) {
        continue;
    }
    $groups[$meta['group'] ?? 'Other'][$type] = $meta;
}
$builderJson = json_encode($builder, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$customerFields = $customer_fields ?? [];
$customerFieldsJson = json_encode($customerFields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$status = strtoupper((string)($row['meta_status'] ?? 'DRAFT'));
$statusCls = $status === 'PUBLISHED' ? 'fs-pill-live' : ($status === 'DEPRECATED' || $status === 'BLOCKED' ? 'fs-pill-bad' : 'fs-pill-draft');
?>
<link rel="stylesheet" href="<?= base_url('assets/admin/css/whatsapp-cloud.css?v=' . (@filemtime(FCPATH . 'assets/admin/css/whatsapp-cloud.css') ?: '20261211')) ?>">
<link rel="stylesheet" href="<?= base_url('assets/admin/css/wa-manager.css?v=' . (@filemtime(FCPATH . 'assets/admin/css/wa-manager.css') ?: time())) ?>">
<style>
:root{
  --fs-bg:var(--sk-bg, #eff8f3);--fs-panel:var(--sk-surface, #ffffff);--fs-panel-muted:var(--sk-surface-subtle, #e9f6ef);
  --fs-line:var(--sk-border, #d5eadd);--fs-muted:var(--sk-text-muted, #587567);--fs-ink:var(--sk-text, #0d2319);
  --fs-accent:#059669;--fs-accent-dark:#047857;--fs-wa:#059669;--fs-soft:rgba(16,185,129,.12);
  --fs-danger:#e11d48;--fs-warn:#f59e0b;--fs-radius:14px;
}
[data-bs-theme="dark"] .fs-app{
  --fs-bg:#090d16;--fs-panel:#111827;--fs-panel-muted:#1e293b;
  --fs-line:rgba(148,163,184,.18);--fs-muted:#94a3b8;--fs-ink:#f8fafc;--fs-soft:rgba(16,185,129,.16);
}
.fs-app{margin:-4px -4px 0;background:var(--fs-bg);border-radius:14px;border:1px solid var(--fs-line);overflow:hidden}
.fs-top{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:12px 16px;background:var(--fs-panel);border-bottom:1px solid var(--fs-line)}
.fs-top-title{display:flex;align-items:center;gap:10px;min-width:0}
.fs-top-title h1{font-size:1.05rem;margin:0;font-weight:700;color:var(--fs-ink);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.fs-pill{font-size:.72rem;font-weight:600;padding:3px 8px;border-radius:999px;letter-spacing:.02em}
.fs-pill-draft{background:var(--fs-panel-muted);color:var(--fs-muted)}
.fs-pill-live{background:#d1fae5;color:#065f46}
.fs-pill-bad{background:#fee2e2;color:#991b1b}
.fs-top-actions{display:flex;flex-wrap:wrap;gap:8px}
.fs-btn{border:1px solid var(--fs-line);background:var(--fs-panel);color:var(--fs-ink);border-radius:8px;padding:7px 12px;font-size:.82rem;font-weight:600;text-decoration:none;cursor:pointer;display:inline-flex;align-items:center;gap:6px}
.fs-btn:hover{background:var(--fs-panel-muted);color:var(--fs-ink);text-decoration:none}
.fs-btn-primary{background:var(--fs-accent);border-color:var(--fs-accent);color:#fff}
.fs-btn-primary:hover{background:var(--fs-accent-dark);border-color:var(--fs-accent-dark);color:#fff}
.fs-btn-ghost{background:transparent}
.fs-meta-row{display:grid;grid-template-columns:2fr 1fr 1fr 2fr;gap:10px;padding:12px 16px;background:var(--fs-panel-muted);border-bottom:1px solid var(--fs-line)}
.fs-meta-row.fs-meta-row-send{grid-template-columns:1fr;padding-top:0}
.fs-meta-row label{display:block;font-size:.7rem;font-weight:600;color:var(--fs-muted);margin-bottom:4px;text-transform:uppercase;letter-spacing:.04em}
.fs-meta-row .form-control{border-radius:8px;border-color:var(--fs-line);font-size:.85rem}
.fs-steps{display:flex;gap:8px;padding:10px 16px;background:var(--fs-panel);border-bottom:1px solid var(--fs-line);flex-wrap:wrap}
.fs-step-pill{display:inline-flex;align-items:center;gap:8px;padding:6px 12px;border-radius:999px;font-size:.75rem;font-weight:700;border:1px solid var(--fs-line);color:var(--fs-muted);background:var(--fs-panel-muted)}
.fs-step-pill.on{background:var(--fs-soft);border-color:var(--fs-accent);color:var(--fs-accent)}
.fs-step-pill .n{width:20px;height:20px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;background:var(--fs-panel);border:1px solid currentColor;font-size:.68rem}
.fs-card-builder{display:grid;grid-template-columns:minmax(260px,320px) minmax(0,1fr);gap:16px;align-items:start;padding:14px 16px;background:var(--fs-panel-muted);border-bottom:1px solid var(--fs-line)}
.fs-card-preview-wrap{display:flex;flex-direction:column;gap:6px}
.fs-card-preview-label{font-size:.7rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--fs-muted)}
.fs-wa-chat{background:#e5ddd5 url("data:image/svg+xml,%3Csvg width='60' height='60' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M0 0h60v60H0z' fill='none'/%3E%3Cpath d='M30 5c2 4 2 8 0 12s-2 8 0 12' stroke='%23d4ccc4' stroke-width='1' fill='none' opacity='.35'/%3E%3C/svg%3E");border-radius:14px;padding:12px;min-height:0;box-shadow:inset 0 0 0 1px rgba(0,0,0,.04)}
.fs-wa-bubble{max-width:100%;background:#fff;border-radius:8px 8px 8px 2px;box-shadow:0 1px 1.5px rgba(0,0,0,.12);overflow:hidden}
.fs-wa-bubble-head{padding:10px 12px 0;font-size:.9rem;font-weight:700;color:#111;line-height:1.3}
.fs-wa-bubble-head.is-off{display:none!important}
.fs-wa-bubble-media{background:#0b141a;min-height:0;max-height:180px;overflow:hidden;display:none;align-items:center;justify-content:center;position:relative}
.fs-wa-bubble-media.is-on{display:flex}
.fs-wa-bubble-media img,.fs-wa-bubble-media video{display:block;width:100%;max-height:180px;object-fit:cover;background:#111}
.fs-wa-bubble-media .fs-wa-doc{display:none;width:100%;padding:18px 14px;gap:10px;align-items:center;color:#e9edef;font-size:.82rem;font-weight:600}
.fs-wa-bubble-media.is-doc .fs-wa-doc{display:flex}
.fs-wa-bubble-media.is-doc img,.fs-wa-bubble-media.is-doc video{display:none!important}
.fs-wa-bubble-media .fs-wa-doc i{font-size:1.6rem;color:#f87171}
.fs-wa-bubble-body{padding:10px 12px 4px;font-size:.86rem;color:#111;line-height:1.45;white-space:pre-wrap;min-height:0}
.fs-wa-bubble-body.is-empty{color:#9ca3af;font-style:italic}
.fs-wa-bubble-body .fs-var-sample{background:rgba(16,185,129,.14);color:#047857;border-radius:3px;padding:0 3px;font-style:normal;font-weight:600}
.fs-wa-bubble-body code.fs-wa-mono{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:.8em;background:#f0f2f5;border-radius:3px;padding:0 3px}
.fs-wa-bubble-foot{padding:0 12px 4px;font-size:.72rem;color:#667781;line-height:1.3}
.fs-wa-bubble-foot.is-off{display:none!important}
.fs-wa-bubble-meta{padding:2px 12px 8px;display:flex;justify-content:flex-end;align-items:center;gap:3px;font-size:.65rem;color:#667781}
.fs-wa-bubble-cta{border-top:1px solid #e9edef;padding:10px 12px;text-align:center;color:#027eb5;font-weight:700;font-size:.9rem;background:#fff}
.fs-wa-bubble-cta.is-empty{color:#9ca3af;font-weight:600;font-style:italic}
.fs-wa-hint{font-size:.72rem;color:var(--fs-muted);line-height:1.4;margin:0}
.fs-hdr-types{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:8px}
.fs-hdr-type{border:1px solid var(--fs-line);background:var(--fs-panel);border-radius:8px;padding:6px 10px;font-size:.72rem;font-weight:700;color:var(--fs-ink);cursor:pointer;display:inline-flex;align-items:center;gap:6px}
.fs-hdr-type i{font-size:.85rem;opacity:.75}
.fs-hdr-type.is-on{border-color:var(--fs-accent);background:var(--fs-soft);color:var(--fs-accent)}
.fs-hdr-type.is-on i{opacity:1}
.fs-fmt-bar{display:flex;flex-wrap:wrap;gap:4px;margin-bottom:6px}
.fs-fmt-bar button{border:1px solid var(--fs-line);background:var(--fs-panel);border-radius:6px;min-width:30px;height:28px;padding:0 7px;font-size:.75rem;font-weight:700;color:var(--fs-ink);cursor:pointer;line-height:1}
.fs-fmt-bar button:hover{border-color:var(--fs-accent);background:var(--fs-soft);color:var(--fs-accent)}
.fs-fmt-bar .fs-fmt-hint{font-size:.68rem;color:var(--fs-muted);align-self:center;margin-left:4px}
.fs-media-box{border:1px dashed var(--fs-line);border-radius:10px;padding:10px;background:var(--fs-panel);display:flex;flex-direction:column;gap:8px}
.fs-media-actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.fs-media-preview{display:none;border-radius:8px;overflow:hidden;background:#0b141a;max-height:120px}
.fs-media-preview.is-on{display:block}
.fs-media-preview img,.fs-media-preview video{display:block;width:100%;max-height:120px;object-fit:cover}
.fs-media-preview .fs-media-doc{display:flex;align-items:center;gap:8px;padding:12px;color:#e9edef;font-size:.78rem;font-weight:600}
.fs-media-preview .fs-media-doc i{color:#f87171;font-size:1.25rem}
.fs-media-name{font-size:.72rem;color:var(--fs-muted);word-break:break-all}
.fs-card-edit{display:flex;flex-direction:column;gap:8px;min-width:0}
.fs-card-edit h3{margin:0;font-size:.95rem;font-weight:750;color:var(--fs-ink)}
.fs-card-edit .lead{margin:0;font-size:.78rem;color:var(--fs-muted);line-height:1.4}
.fs-toggle{display:inline-flex;align-items:center;gap:8px;font-size:.78rem;font-weight:600;color:var(--fs-ink);cursor:pointer;user-select:none}
.fs-toggle input{accent-color:var(--fs-accent)}
.fs-edit-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.fs-edit-grid .full{grid-column:1/-1}
.fs-lab-row{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:4px}
.fs-card-edit label.fs-lab{display:block;font-size:.7rem;font-weight:700;color:var(--fs-muted);margin-bottom:0;letter-spacing:.04em;text-transform:uppercase}
.fs-char{font-size:.68rem;color:var(--fs-muted);font-weight:600}
.fs-char.is-over{color:var(--fs-danger)}
.fs-card-edit .form-control{border-radius:8px;border-color:var(--fs-line);font-size:.85rem;background:var(--fs-panel);color:var(--fs-ink)}
.fs-card-edit .form-control:disabled{background:var(--fs-panel-muted);color:var(--fs-muted);opacity:.7}
.fs-card-edit .fs-field-off .form-control,
.fs-card-edit .fs-field-off .fs-lab,
.fs-card-edit .fs-field-off .fs-char{display:none}
.fs-card-edit .fs-field-off .fs-lab-row{margin-bottom:0}
.fs-var-insert{display:flex;flex-wrap:wrap;gap:5px;margin-top:6px}
.fs-var-insert button{border:1px solid var(--fs-line);background:var(--fs-panel);border-radius:6px;padding:4px 8px;font-size:.68rem;font-weight:600;color:var(--fs-ink);cursor:pointer}
.fs-var-insert button:hover{border-color:var(--fs-accent);background:var(--fs-soft);color:var(--fs-accent)}
.fs-screens-banner{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 16px;background:var(--fs-panel);border-bottom:1px solid var(--fs-line)}
.fs-screens-banner strong{font-size:.82rem}
.fs-screens-banner span{font-size:.72rem;color:var(--fs-muted)}
.fs-body{display:grid;grid-template-columns:268px minmax(0,1fr) 320px;height:calc(100vh - 320px);min-height:480px}
.fs-side,.fs-props,.fs-canvas-wrap{background:var(--fs-panel);overflow-x:hidden;overflow-y:auto;height:100%;max-height:100%;overscroll-behavior:contain}
.fs-side{border-right:1px solid var(--fs-line);position:sticky;top:0}
.fs-props{border-left:1px solid var(--fs-line);position:sticky;top:0}
.fs-side-sec{padding:14px 12px 8px;border-bottom:1px solid var(--fs-line)}
.fs-side-sec h6{margin:0 0 10px;font-size:.72rem;text-transform:uppercase;letter-spacing:.06em;color:var(--fs-muted);font-weight:700}
.fs-side-sticky-head{position:sticky;top:0;z-index:2;background:var(--fs-panel);padding-top:12px;margin-top:-2px}
.fs-search{width:100%;border:1px solid var(--fs-line);background:var(--fs-panel);color:var(--fs-ink);border-radius:8px;padding:7px 10px;font-size:.78rem;margin-bottom:8px}
.fs-chip-row{display:flex;flex-wrap:wrap;gap:5px}
.fs-chip{border:1px solid var(--fs-line);background:var(--fs-panel);border-radius:999px;padding:4px 9px;font-size:.68rem;font-weight:600;cursor:pointer;color:var(--fs-ink)}
.fs-chip:hover,.fs-chip.active{border-color:var(--fs-accent);background:var(--fs-soft);color:var(--fs-accent)}
.fs-var-hint{font-size:.7rem;color:var(--fs-muted);line-height:1.35;margin:0 0 8px}
.fs-screen-list{display:flex;flex-direction:column;gap:6px}
.fs-screen-item{display:flex;align-items:center;gap:8px;padding:9px 10px;border:1px solid transparent;border-radius:10px;cursor:pointer;background:var(--fs-panel-muted);text-align:left;width:100%}
.fs-screen-item:hover{border-color:var(--fs-line)}
.fs-screen-item.active{background:var(--fs-soft);border-color:var(--fs-accent);box-shadow:0 0 0 1px var(--fs-accent)}
.fs-screen-item .fs-si-id{font-size:.68rem;color:var(--fs-muted);font-family:var(--sk-font-mono, ui-monospace, Menlo, monospace)}
.fs-screen-item .fs-si-title{font-size:.85rem;font-weight:600;color:var(--fs-ink);line-height:1.2}
.fs-screen-item .fs-si-meta{font-size:.68rem;color:var(--fs-muted)}
.fs-comp-group{margin-bottom:10px}
.fs-comp-group-title{font-size:.68rem;font-weight:700;color:var(--fs-muted);margin:8px 2px 6px;text-transform:uppercase;letter-spacing:.05em}
.fs-comp-grid{display:grid;grid-template-columns:1fr 1fr;gap:6px}
.fs-comp-btn{display:flex;flex-direction:column;align-items:flex-start;gap:2px;padding:8px 9px;border:1px solid var(--fs-line);border-radius:10px;background:var(--fs-panel);cursor:pointer;text-align:left;transition:.12s ease}
.fs-comp-btn:hover{border-color:var(--fs-accent);background:var(--fs-soft)}
.fs-comp-btn i{color:var(--fs-accent);font-size:.95rem}
.fs-comp-btn span{font-size:.72rem;font-weight:600;color:var(--fs-ink);line-height:1.2}
.fs-canvas-wrap{padding:18px 16px 28px;display:flex;flex-direction:column;align-items:center;gap:12px;background:var(--fs-bg)}
.fs-canvas-toolbar{width:100%;max-width:380px;display:flex;justify-content:space-between;align-items:center;gap:8px;position:sticky;top:0;z-index:2;padding:8px 0;background:var(--fs-bg)}
.fs-canvas-toolbar .hint{font-size:.75rem;color:var(--fs-muted)}
.fs-phone{width:min(100%,360px);background:#111b21;border-radius:28px;padding:10px;box-shadow:0 18px 50px rgba(15,23,42,.22);flex-shrink:0}
.fs-phone-notch{width:110px;height:8px;background:#0b141a;border-radius:999px;margin:4px auto 10px}
.fs-phone-screen{background:#efeae2;border-radius:20px;overflow:hidden;min-height:520px;display:flex;flex-direction:column}
.fs-fake-chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:6px}
.fs-fake-chip{border:1px solid #d1d5db;border-radius:999px;padding:5px 10px;font-size:.75rem;color:#374151;background:#f9fafb}
.fs-block-rich{font-size:.86rem;color:#374151;white-space:pre-wrap;line-height:1.45}
.fs-carousel{display:flex;gap:6px;overflow:hidden}
.fs-carousel .fs-block-img{min-width:42%;height:72px}
.fs-phone-header{background:var(--fs-wa);color:#fff;padding:12px 14px;display:flex;align-items:center;gap:10px}
.fs-phone-header .back{opacity:.85;font-size:1.1rem}
.fs-phone-header .titles{min-width:0}
.fs-phone-header .titles strong{display:block;font-size:.92rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.fs-phone-header .titles small{opacity:.85;font-size:.7rem}
.fs-phone-body{padding:14px 12px 16px;flex:1;display:flex;flex-direction:column;gap:8px}
.fs-block{background:#fff;border:1px solid transparent;border-radius:12px;padding:10px 12px;cursor:pointer;position:relative;box-shadow:0 1px 1px rgba(0,0,0,.04)}
.fs-block:hover{border-color:#cbd5e1}
.fs-block.selected{border-color:var(--fs-accent);box-shadow:0 0 0 2px rgba(0,168,132,.25)}
.fs-block-type{font-size:.62rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--fs-muted);margin-bottom:4px}
.fs-block-heading{font-size:1.05rem;font-weight:700;color:#111;line-height:1.25}
.fs-block-sub{font-size:.9rem;font-weight:600;color:#1f2937}
.fs-block-body{font-size:.86rem;color:#374151;white-space:pre-wrap}
.fs-block-caption{font-size:.75rem;color:#6b7280}
.fs-block-field label{display:block;font-size:.78rem;font-weight:600;margin-bottom:4px;color:#111}
.fs-fake-input{border:1px solid #d1d5db;border-radius:8px;padding:8px 10px;font-size:.82rem;color:#9ca3af;background:#f9fafb}
.fs-fake-options{display:flex;flex-direction:column;gap:6px;margin-top:4px}
.fs-fake-opt{display:flex;align-items:center;gap:8px;font-size:.8rem;color:#374151}
.fs-fake-opt i{color:#9ca3af}
.fs-block-link{color:#027eb5;font-size:.85rem;font-weight:600;text-decoration:underline}
.fs-block-img{width:100%;height:90px;border-radius:8px;background:linear-gradient(135deg,#d1d5db,#9ca3af);display:flex;align-items:center;justify-content:center;color:#fff;font-size:.75rem}
.fs-footer-btn{margin-top:auto;background:var(--fs-accent);color:#fff;border:none;border-radius:24px;padding:12px 16px;font-weight:700;font-size:.9rem;width:100%;text-align:center}
.fs-block.footer-block{background:transparent;border:0;box-shadow:none;padding:4px 0 0}
.fs-block.footer-block.selected{box-shadow:none;outline:2px solid rgba(0,168,132,.35);outline-offset:2px;border-radius:28px}
.fs-empty{text-align:center;color:var(--fs-muted);padding:40px 12px;font-size:.85rem}
.fs-props-inner{padding:14px 14px 24px}
.fs-props-inner h6{margin:0 0 4px;font-size:.95rem;font-weight:700}
.fs-props-inner .sub{font-size:.75rem;color:var(--fs-muted);margin-bottom:14px}
.fs-field{margin-bottom:12px}
.fs-field label{display:block;font-size:.75rem;font-weight:600;margin-bottom:4px;color:var(--fs-ink)}
.fs-field .form-control,.fs-field .form-select,.fs-field textarea{border-radius:8px;border-color:var(--fs-line);font-size:.85rem}
.fs-field-help{font-size:.7rem;color:var(--fs-muted);margin-top:3px}
.fs-prop-actions{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
.fs-prop-actions .fs-btn{padding:6px 10px;font-size:.75rem}
.fs-alert{margin:0;border-radius:0;border-left:0;border-right:0}
.fs-advanced{margin-top:16px;border-top:1px solid var(--fs-line);padding-top:12px}
.fs-advanced summary{cursor:pointer;font-size:.78rem;font-weight:700;color:var(--fs-muted)}
.fs-advanced textarea{font-family:ui-monospace,Menlo,monospace;font-size:11px;min-height:160px}
.fs-toast{position:fixed;right:18px;bottom:18px;background:#111827;color:#fff;padding:10px 14px;border-radius:10px;font-size:.82rem;z-index:50;opacity:0;transform:translateY(8px);transition:.2s ease;pointer-events:none}
.fs-toast.show{opacity:1;transform:none}
@media(max-width:1100px){
  .fs-body{grid-template-columns:1fr;height:auto;min-height:0}
  .fs-side,.fs-props,.fs-canvas-wrap{border:0;border-bottom:1px solid var(--fs-line);max-height:none;height:auto;position:static}
  .fs-meta-row,.fs-card-builder,.fs-edit-grid{grid-template-columns:1fr}
}
</style>

<?php
$wm_title = 'Flow builder';
$wm_subtitle = empty($row['meta_flow_id'])
    ? 'Local draft — not yet on Meta'
    : ('Meta ID ' . (string)$row['meta_flow_id'] . ' · status ' . (string)($row['meta_status'] ?? 'DRAFT'));
$wm_actions = '<button type="button" class="wa-mgr-btn" id="fsUndo" title="Undo">Undo</button>'
    . '<button type="button" class="wa-mgr-btn" id="fsRedo" title="Redo">Redo</button>'
    . '<button type="button" class="wa-mgr-btn" id="fsJsonBtn">JSON</button>'
    . '<button type="button" class="wa-mgr-btn" id="fsVersionsBtn">Versions</button>'
    . '<button type="button" class="wa-mgr-btn" id="fsValidate"><i class="bi bi-shield-check"></i> Validate</button>'
    . '<button type="submit" form="fsForm" class="wa-mgr-btn" name="action" value="save"><i class="bi bi-floppy"></i> Save draft</button>'
    . '<button type="button" class="wa-mgr-btn wa-mgr-btn-primary" id="fsPublish"><i class="bi bi-cloud-upload"></i> Publish</button>'
    . (!empty($row['meta_flow_id']) && strtoupper((string)($row['meta_status'] ?? '')) === 'PUBLISHED'
        ? '<button type="button" class="wa-mgr-btn wa-mgr-btn-danger" id="fsDeprecate">Deprecate</button>'
        : '');
$wm_cfg = $cfg ?? [];
$wm_ready = !empty($ready);
$wm_vendor_id = (int)($vendor_id ?? 0);
$this->load->view('admin/partials/wa_manager_shell', compact('wm_title', 'wm_subtitle', 'wm_actions', 'wm_cfg', 'wm_ready', 'wm_vendor_id'));
?>
<div class="fs-app">
  <div class="fs-top">
    <div class="fs-top-title">
      <a class="fs-btn fs-btn-ghost" href="<?= site_url('admin/whatsapp/flow-studio') ?>" title="All Flows"><i class="mdi mdi-arrow-left"></i></a>
      <div style="min-width:0">
        <h1 id="fsTitleDisplay"><?= htmlspecialchars($row['name'] ?? 'Flow') ?></h1>
        <div class="small text-muted" style="font-size:.72rem">
          <span class="fs-pill <?= $statusCls ?>"><?= htmlspecialchars($row['meta_status'] ?? 'DRAFT') ?></span>
          <?php if (empty($row['meta_flow_id'])): ?>
            <span class="wa-mgr-pill wa-mgr-pill-local ms-1">Local draft</span>
          <?php else: ?>
            · Meta <code><?= htmlspecialchars($row['meta_flow_id']) ?></code>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div id="fsAjaxBanner" class="d-none"></div>
  <?php if ($this->session->flashdata('success')): ?>
    <div class="alert alert-success fs-alert mb-0"><?= htmlspecialchars($this->session->flashdata('success')) ?></div>
  <?php endif; ?>
  <?php if ($this->session->flashdata('error')): ?>
    <div class="alert alert-danger fs-alert mb-0"><?= htmlspecialchars($this->session->flashdata('error')) ?></div>
  <?php endif; ?>
  <?php if (!empty($row['meta_validation_errors'])): ?>
    <div class="alert alert-warning fs-alert mb-0 small"><pre class="mb-0"><?= htmlspecialchars($row['meta_validation_errors']) ?></pre></div>
  <?php endif; ?>

  <form method="post" action="<?= site_url('admin/whatsapp/flow-studio/save/'.$id) ?>" id="fsForm">
    <div class="fs-meta-row">
      <div>
        <label>Flow name</label>
        <input type="text" name="name" id="fsName" class="form-control form-control-sm" value="<?= htmlspecialchars($row['name'] ?? '') ?>" required>
      </div>
      <div>
        <label>Categories</label>
        <input type="text" name="categories" class="form-control form-control-sm" value="<?= htmlspecialchars($row['categories'] ?? 'OTHER') ?>" placeholder="OTHER,SURVEY">
      </div>
      <div>
        <label>JSON version</label>
        <input type="text" name="flow_json_version" class="form-control form-control-sm" value="<?= htmlspecialchars($row['flow_json_version'] ?? '7.0') ?>">
      </div>
      <div>
        <label>Data endpoint (optional — leave empty for static Flows)</label>
        <div class="d-flex gap-1 align-items-center">
          <input type="url" name="endpoint_uri" id="fsEndpointUri" class="form-control form-control-sm" value="<?= htmlspecialchars($row['endpoint_uri'] ?? '') ?>" placeholder="Leave empty for static multi-screen Flows">
          <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap" id="fsFillEndpoint" title="Attach Flow Studio API endpoint (v3.0)">API</button>
          <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap" id="fsClearEndpoint" title="Use static mode (no endpoint)">Static</button>
        </div>
        <input type="hidden" name="data_api_version" id="fsDataApiVersion" value="<?= htmlspecialchars($row['data_api_version'] ?? '') ?>">
      </div>
    </div>
    <?php
      $flowSendTemplates = is_array($flow_send_templates ?? null) ? $flow_send_templates : [];
      $linkedTplId = (int)($row['reengagement_template_id'] ?? 0);
    ?>
    <div class="fs-meta-row fs-meta-row-send">
      <div>
        <label>Send template (required by Meta for 24h+ delivery)</label>
        <div class="d-flex flex-wrap gap-2 align-items-center">
          <select name="reengagement_template_id" id="fsReengTemplate" class="form-control form-control-sm" style="flex:1 1 260px;min-width:220px">
            <option value="0">— Select APPROVED template with Flow button —</option>
            <?php foreach ($flowSendTemplates as $tpl):
                $tid = (int)($tpl['id'] ?? 0);
                $tstatus = strtoupper((string)($tpl['status'] ?? ''));
                $tname = (string)($tpl['name'] ?? '');
                $tlang = (string)($tpl['language'] ?? 'en');
                $match = !empty($tpl['_flow_match']);
                $label = $tname . ' · ' . $tlang . ' · ' . ($tstatus !== '' ? $tstatus : 'STATUS?');
                if ($match) {
                    $label .= ' · matches this Flow';
                }
            ?>
              <option value="<?= $tid ?>" <?= $linkedTplId === $tid ? 'selected' : '' ?> <?= $tstatus !== 'APPROVED' ? 'data-pending="1"' : '' ?>>
                <?= htmlspecialchars($label) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <select id="fsFlowTplCat" class="form-control form-control-sm" style="width:auto" title="Template category">
            <option value="UTILITY">UTILITY</option>
            <option value="MARKETING">MARKETING</option>
          </select>
          <button type="button" class="wa-mgr-btn wa-mgr-btn-primary" id="fsCreateFlowTpl" <?= empty($row['meta_flow_id']) ? 'disabled title="Publish this Flow to Meta first"' : '' ?>>
            <i class="bi bi-plus-circle"></i> Create &amp; submit Flow template
          </button>
          <button type="button" class="wa-mgr-btn" id="fsSyncFlowTpl" title="Refresh template approval status from Meta">
            <i class="bi bi-arrow-clockwise"></i> Refresh status
          </button>
        </div>
        <div class="form-text" style="font-size:.72rem;margin-top:4px">
          Meta WhatsApp requires an <strong>APPROVED</strong> message template (with a Flow button) to initiate or send a Flow outside the 24-hour customer reply window.
          Click <strong>Create &amp; submit Flow template</strong> once published, then click <strong>Refresh status</strong> until <strong>APPROVED</strong>.
          <?php if (empty($flowSendTemplates)): ?>
            <strong>No FLOW-button templates found for this tenant yet.</strong>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <?php
      $sendMsg = is_array($builder['send_message'] ?? null) ? $builder['send_message'] : [];
      $sendHeader = trim((string)($sendMsg['header'] ?? ''));
      $sendBody = trim((string)($sendMsg['body'] ?? ''));
      $sendFooter = trim((string)($sendMsg['footer'] ?? ''));
      $sendCta = trim((string)($sendMsg['cta'] ?? 'Open'));
      if ($sendCta === '') {
          $sendCta = 'Open';
      }
      $sendHeaderType = strtolower(trim((string)($sendMsg['header_type'] ?? '')));
      $sendMediaUrl = trim((string)($sendMsg['header_media_url'] ?? ''));
      $sendMediaName = trim((string)($sendMsg['header_media_filename'] ?? ''));
      if (!in_array($sendHeaderType, ['none', 'text', 'image', 'video', 'document'], true)) {
          if ($sendMediaUrl !== '') {
              $ext = strtolower(pathinfo(parse_url($sendMediaUrl, PHP_URL_PATH) ?: $sendMediaUrl, PATHINFO_EXTENSION));
              if (in_array($ext, ['mp4', '3gp', 'mov', 'webm'], true)) {
                  $sendHeaderType = 'video';
              } elseif ($ext === 'pdf') {
                  $sendHeaderType = 'document';
              } else {
                  $sendHeaderType = 'image';
              }
          } elseif (!empty($sendMsg['omit_header']) || $sendHeader === '') {
              $sendHeaderType = 'none';
          } else {
              $sendHeaderType = 'text';
          }
      }
      $omitFooter = array_key_exists('omit_footer', $sendMsg) ? !empty($sendMsg['omit_footer']) : ($sendFooter === '');
      $mediaAbs = $sendMediaUrl !== '' && function_exists('sk_wa_flow_studio_entry_media_abs_url')
          ? sk_wa_flow_studio_entry_media_abs_url($sendMediaUrl)
          : $sendMediaUrl;
      if ($mediaAbs === '' && $sendMediaUrl !== '') {
          $mediaAbs = (preg_match('#^https?://#i', $sendMediaUrl)) ? $sendMediaUrl : base_url(ltrim($sendMediaUrl, '/'));
      }
      $entrySamples = [];
      foreach ($customerFields as $ek => $em) {
          $entrySamples[$ek] = (string)($em['example'] ?? $em['label'] ?? $ek);
      }
      if (empty($entrySamples['customer_name'])) {
          $entrySamples['customer_name'] = 'Priya';
      }
      if (empty($entrySamples['shop_name'])) {
          $entrySamples['shop_name'] = 'Your shop';
      }
      if (empty($entrySamples['order_number'])) {
          $entrySamples['order_number'] = 'ORD-1001';
      }
      $resolveEntryPreview = static function (string $text) use ($entrySamples): string {
          return (string)preg_replace_callback('/\$\{data\.([a-zA-Z0-9_]+)\}/', static function ($m) use ($entrySamples) {
              $k = $m[1];
              return $entrySamples[$k] ?? $k;
          }, $text) ?? $text;
      };
      $hdrTypes = [
          'none'     => ['None', 'bi-dash-lg'],
          'text'     => ['Text', 'bi-type'],
          'image'    => ['Image', 'bi-image'],
          'video'    => ['Video', 'bi-camera-video'],
          'document' => ['Document', 'bi-file-earmark-pdf'],
      ];
    ?>
    <div class="fs-steps">
      <div class="fs-step-pill on"><span class="n">1</span> First message</div>
      <div class="fs-step-pill"><span class="n">2</span> Flow screens</div>
      <div class="fs-step-pill"><span class="n">3</span> Publish</div>
    </div>

    <div class="fs-card-builder" id="fsCardBuilder">
      <div class="fs-card-preview-wrap">
        <div class="fs-card-preview-label">WhatsApp first message</div>
        <div class="fs-wa-chat">
          <div class="fs-wa-bubble" id="fsWaBubble">
            <div class="fs-wa-bubble-media <?= in_array($sendHeaderType, ['image', 'video', 'document'], true) && $mediaAbs !== '' ? 'is-on' : '' ?> <?= $sendHeaderType === 'document' ? 'is-doc' : '' ?>" id="fsPrevMedia">
              <img id="fsPrevMediaImg" src="<?= $sendHeaderType === 'image' && $mediaAbs !== '' ? htmlspecialchars($mediaAbs) : '' ?>" alt="" <?= $sendHeaderType === 'image' && $mediaAbs !== '' ? '' : 'hidden' ?>>
              <video id="fsPrevMediaVideo" src="<?= $sendHeaderType === 'video' && $mediaAbs !== '' ? htmlspecialchars($mediaAbs) : '' ?>" muted playsinline <?= $sendHeaderType === 'video' && $mediaAbs !== '' ? '' : 'hidden' ?>></video>
              <div class="fs-wa-doc" id="fsPrevMediaDoc"><i class="bi bi-file-earmark-pdf"></i><span id="fsPrevMediaDocName"><?= htmlspecialchars($sendMediaName !== '' ? $sendMediaName : 'Document.pdf') ?></span></div>
            </div>
            <div class="fs-wa-bubble-head <?= $sendHeaderType !== 'text' || $sendHeader === '' ? 'is-off' : '' ?>" id="fsPrevHeader"><?= htmlspecialchars($resolveEntryPreview($sendHeader)) ?></div>
            <div class="fs-wa-bubble-body <?= $sendBody === '' ? 'is-empty' : '' ?>" id="fsPrevBody"><?= $sendBody === '' ? 'Write the message body…' : htmlspecialchars($resolveEntryPreview($sendBody)) ?></div>
            <div class="fs-wa-bubble-foot <?= $omitFooter || $sendFooter === '' ? 'is-off' : '' ?>" id="fsPrevFooter"><?= htmlspecialchars($resolveEntryPreview($sendFooter)) ?></div>
            <div class="fs-wa-bubble-meta"><span id="fsPrevClock"><?= date('H:i') ?></span> <i class="bi bi-check2-all"></i></div>
            <div class="fs-wa-bubble-cta <?= $sendCta === '' ? 'is-empty' : '' ?>" id="fsPrevCta"><?= htmlspecialchars($sendCta !== '' ? $sendCta : 'Button label') ?></div>
          </div>
        </div>
        <p class="fs-wa-hint">Chat card customers see first. Header can be text, image, video, or PDF. Body uses WhatsApp formatting (*bold*, _italic_, ~strike~, ```mono```) — WhatsApp does not support text alignment.</p>
      </div>
      <div class="fs-card-edit">
        <h3>Design the first message</h3>
        <p class="lead">Pick a header style, write the body with formatting, then set the button that opens your Flow screens.</p>
        <div class="fs-edit-grid">
          <div class="full">
            <label class="fs-lab">Header type</label>
            <div class="fs-hdr-types" id="fsHeaderTypes" role="group" aria-label="Header type">
              <?php foreach ($hdrTypes as $ht => $hm): ?>
                <button type="button" class="fs-hdr-type <?= $sendHeaderType === $ht ? 'is-on' : '' ?>" data-header-type="<?= htmlspecialchars($ht) ?>">
                  <i class="bi <?= htmlspecialchars($hm[1]) ?>"></i><?= htmlspecialchars($hm[0]) ?>
                </button>
              <?php endforeach; ?>
            </div>
            <input type="hidden" id="fsHeaderType" value="<?= htmlspecialchars($sendHeaderType) ?>">
            <input type="hidden" id="fsOmitHeader" value="<?= $sendHeaderType === 'none' ? '1' : '0' ?>">
          </div>
          <div class="full" id="fsHeaderTextWrap" style="<?= $sendHeaderType === 'text' ? '' : 'display:none' ?>">
            <div class="fs-lab-row">
              <label class="fs-lab">Header text</label>
              <span class="fs-char" id="fsHeaderCount"><?= strlen($sendHeader) ?>/60</span>
            </div>
            <input type="text" id="fsEntryHeader" class="form-control form-control-sm" maxlength="60" value="<?= htmlspecialchars($sendHeader) ?>" placeholder="Title above the message">
          </div>
          <div class="full" id="fsHeaderMediaWrap" style="<?= in_array($sendHeaderType, ['image', 'video', 'document'], true) ? '' : 'display:none' ?>">
            <div class="fs-media-box">
              <div class="fs-lab-row">
                <label class="fs-lab mb-0" id="fsMediaKindLabel"><?= $sendHeaderType === 'video' ? 'Video' : ($sendHeaderType === 'document' ? 'Document' : 'Image') ?> header</label>
                <button type="button" class="fs-btn" id="fsClearMedia" style="padding:3px 8px;font-size:.68rem" <?= $mediaAbs === '' ? 'hidden' : '' ?>>Clear</button>
              </div>
              <div class="fs-media-actions">
                <label class="fs-btn fs-btn-primary" style="margin:0;cursor:pointer">
                  <i class="bi bi-upload"></i> Upload
                  <input type="file" id="fsEntryMediaFile" accept="image/jpeg,image/png,image/webp,video/mp4,video/3gpp,application/pdf,.jpg,.jpeg,.png,.webp,.mp4,.3gp,.pdf" hidden>
                </label>
                <span class="form-text mb-0" style="font-size:.7rem" id="fsMediaHint">JPG/PNG/WebP · MP4/3GP · PDF</span>
              </div>
              <input type="url" id="fsEntryMediaUrl" class="form-control form-control-sm" value="<?= htmlspecialchars($mediaAbs) ?>" placeholder="Or paste a public https:// media URL">
              <input type="hidden" id="fsEntryMediaName" value="<?= htmlspecialchars($sendMediaName) ?>">
              <div class="fs-media-preview <?= $mediaAbs !== '' ? 'is-on' : '' ?>" id="fsMediaPreview">
                <img id="fsMediaPreviewImg" src="<?= $sendHeaderType === 'image' && $mediaAbs !== '' ? htmlspecialchars($mediaAbs) : '' ?>" alt="" <?= $sendHeaderType === 'image' && $mediaAbs !== '' ? '' : 'hidden' ?>>
                <video id="fsMediaPreviewVideo" src="<?= $sendHeaderType === 'video' && $mediaAbs !== '' ? htmlspecialchars($mediaAbs) : '' ?>" muted playsinline <?= $sendHeaderType === 'video' && $mediaAbs !== '' ? '' : 'hidden' ?>></video>
                <div class="fs-media-doc" id="fsMediaPreviewDoc" <?= $sendHeaderType === 'document' && $mediaAbs !== '' ? '' : 'hidden' ?>><i class="bi bi-file-earmark-pdf"></i><span id="fsMediaPreviewDocName"><?= htmlspecialchars($sendMediaName !== '' ? $sendMediaName : 'Document.pdf') ?></span></div>
              </div>
              <div class="fs-media-name" id="fsMediaUrlHint"><?= $mediaAbs !== '' ? htmlspecialchars($mediaAbs) : '' ?></div>
            </div>
          </div>
          <div id="fsFooterField" class="<?= $omitFooter ? 'fs-field-off' : '' ?>">
            <div class="fs-lab-row">
              <label class="fs-toggle mb-0"><input type="checkbox" id="fsOmitFooter" <?= $omitFooter ? 'checked' : '' ?>> No footer</label>
              <span class="fs-char" id="fsFooterCount"><?= strlen($sendFooter) ?>/60</span>
            </div>
            <label class="fs-lab mt-1">Footer</label>
            <input type="text" id="fsEntryFooter" class="form-control form-control-sm" maxlength="60" value="<?= htmlspecialchars($sendFooter) ?>" placeholder="Optional small text under the body" <?= $omitFooter ? 'disabled' : '' ?>>
          </div>
          <div class="full">
            <div class="fs-lab-row">
              <label class="fs-lab">Message body</label>
              <span class="fs-char" id="fsBodyCount"><?= strlen($sendBody) ?>/1024</span>
            </div>
            <div class="fs-fmt-bar" id="fsBodyFmt">
              <button type="button" data-fmt="bold" title="Bold *text*"><b>B</b></button>
              <button type="button" data-fmt="italic" title="Italic _text_"><i>I</i></button>
              <button type="button" data-fmt="strike" title="Strikethrough ~text~"><s>S</s></button>
              <button type="button" data-fmt="mono" title="Monospace ```text```" style="font-family:ui-monospace,Menlo,monospace">&lt;/&gt;</button>
              <span class="fs-fmt-hint">WhatsApp markdown · no text align</span>
            </div>
            <textarea id="fsEntryBody" class="form-control form-control-sm" rows="4" maxlength="1024" placeholder="Hi *${data.customer_name}*, tap the button below to continue."><?= htmlspecialchars($sendBody) ?></textarea>
            <div class="fs-var-insert" id="fsEntryVarInsert">
              <?php
              $entryVarBtns = [
                  'customer_name' => 'Name',
                  'shop_name' => 'Shop',
                  'order_number' => 'Order #',
                  'phone' => 'Phone',
              ];
              foreach ($entryVarBtns as $vk => $vl):
                  if (!isset($customerFields[$vk]) && !in_array($vk, ['customer_name', 'shop_name', 'order_number', 'phone'], true)) {
                      continue;
                  }
              ?>
                <button type="button" data-insert-var="<?= htmlspecialchars($vk) ?>">+ <?= htmlspecialchars($vl) ?></button>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="full">
            <div class="fs-lab-row">
              <label class="fs-lab">Button label</label>
              <span class="fs-char" id="fsCtaCount"><?= strlen($sendCta) ?>/30</span>
            </div>
            <input type="text" id="fsEntryCta" class="form-control form-control-sm" maxlength="30" value="<?= htmlspecialchars($sendCta) ?>" placeholder="Open">
            <div class="form-text" style="font-size:.72rem">Short CTA that opens the Flow (max 30 characters).</div>
          </div>
        </div>
      </div>
    </div>

    <div class="fs-screens-banner">
      <div>
        <strong>Step 2 · Design Flow screens</strong>
        <span> — build what opens after the button tap</span>
      </div>
    </div>

    <div class="fs-body">
      <aside class="fs-side">
        <div class="fs-side-sec">
          <div class="d-flex align-items-center justify-content-between mb-2">
            <h6 class="mb-0">Screens</h6>
            <button type="button" class="fs-btn" id="fsAddScreen" style="padding:4px 8px;font-size:.72rem"><i class="bi bi-plus-lg"></i> Add</button>
          </div>
          <div class="fs-screen-list" id="fsScreenList"></div>
        </div>
        <div class="fs-side-sec">
          <div class="fs-side-sticky-head">
            <h6>Customer variables</h6>
            <p class="fs-var-hint">Inserts <code>${data.field}</code> and registers that key on the screen data model so Meta accepts it. Select a text block to append several into the same body.</p>
            <input type="search" class="fs-search" id="fsCustSearch" placeholder="Search customer fields…" autocomplete="off">
          </div>
          <?php
          $custGroups = [];
          foreach ($customerFields as $key => $meta) {
              $custGroups[$meta['group'] ?? 'Customer'][$key] = $meta;
          }
          foreach ($custGroups as $cg => $citems): ?>
            <div class="fs-comp-group" data-cust-group="<?= htmlspecialchars($cg) ?>">
              <div class="fs-comp-group-title"><?= htmlspecialchars($cg) ?></div>
              <div class="fs-chip-row">
                <?php foreach ($citems as $ckey => $cmeta): ?>
                  <button type="button" class="fs-chip fs-cust-field" data-cust-key="<?= htmlspecialchars($ckey) ?>" data-search="<?= htmlspecialchars(strtolower(($cmeta['label'] ?? '') . ' ' . $ckey)) ?>" title="${data.<?= htmlspecialchars($ckey) ?>}">
                    <?= htmlspecialchars($cmeta['label'] ?? $ckey) ?>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="fs-side-sec">
          <div class="fs-side-sticky-head">
            <h6>Components</h6>
            <p class="fs-var-hint">Meta Flow building blocks. Click to add to the selected screen.</p>
            <input type="search" class="fs-search" id="fsCompSearch" placeholder="Search components…" autocomplete="off">
          </div>
          <?php foreach ($groups as $g => $items): ?>
            <div class="fs-comp-group" data-comp-group="<?= htmlspecialchars($g) ?>">
              <div class="fs-comp-group-title"><?= htmlspecialchars($g) ?></div>
              <div class="fs-comp-grid">
                <?php foreach ($items as $type => $meta): ?>
                  <button type="button" class="fs-comp-btn" data-type="<?= htmlspecialchars($type) ?>" data-search="<?= htmlspecialchars(strtolower(($meta['label'] ?? '') . ' ' . $type)) ?>">
                    <i class="bi <?= htmlspecialchars($meta['icon'] ?? 'bi-puzzle') ?>"></i>
                    <span><?= htmlspecialchars($meta['label'] ?? $type) ?></span>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </aside>

      <main class="fs-canvas-wrap">
        <div class="fs-canvas-toolbar">
          <div class="hint" id="fsCanvasHint">Step 2 — edit this screen (opens after chat card button).</div>
          <div class="d-flex gap-2 align-items-center">
            <button type="button" class="fs-btn" id="fsPreviewModeBtn" title="Test Next &amp; Back navigation between screens"><i class="bi bi-play-fill"></i> Test flow</button>
            <button type="button" class="fs-btn" id="fsDupScreen" title="Duplicate screen"><i class="bi bi-copy"></i></button>
            <button type="button" class="fs-btn" id="fsDelScreen" title="Delete screen" style="color:var(--fs-danger)"><i class="bi bi-trash"></i></button>
          </div>
        </div>
        <div class="fs-phone">
          <div class="fs-phone-notch"></div>
          <div class="fs-phone-screen">
            <div class="fs-phone-header">
              <i class="bi bi-arrow-left back" id="fsPhoneBack" role="button" title="Back to previous screen" style="cursor:pointer"></i>
              <div class="titles">
                <strong id="fsPhoneTitle">Start</strong>
                <small id="fsPhoneSub">WhatsApp Flow preview</small>
              </div>
            </div>
            <div class="fs-phone-body" id="fsPhoneBody"></div>
          </div>
        </div>
        <div id="fsErrors" class="small text-center" style="max-width:380px"></div>
      </main>

      <aside class="fs-props">
        <div class="fs-props-inner" id="fsPropsPanel">
          <h6>Properties</h6>
          <div class="sub">Select a content block on the phone to edit it.</div>
          <div id="fsPropsFields"></div>
        </div>
      </aside>
    </div>

    <textarea name="builder_json" id="fsBuilder" class="d-none" aria-hidden="true"><?= htmlspecialchars($builderJson) ?></textarea>
  </form>
</div>
</div>

<div class="modal fade" id="fsJsonModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Flow JSON</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p class="small text-muted mb-2">Export Meta Flow JSON, or paste JSON to import into this local draft (validated before apply).</p>
        <textarea id="fsJsonEditor" class="form-control font-monospace" rows="18" style="font-size:12px"></textarea>
        <div id="fsJsonErr" class="small text-danger mt-2"></div>
      </div>
      <div class="modal-footer">
        <a class="wa-mgr-btn" href="<?= site_url('admin/whatsapp/flow-studio/export/'.$id) ?>">Download</a>
        <button type="button" class="wa-mgr-btn" id="fsJsonRefresh">Refresh from builder</button>
        <button type="button" class="wa-mgr-btn wa-mgr-btn-primary" id="fsJsonImport">Import into draft</button>
      </div>
    </div>
  </div>
</div>
<div class="modal fade" id="fsVersionsModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Version history</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="fsVersionsList" class="list-group list-group-flush"></div>
      </div>
    </div>
  </div>
</div>

<div class="fs-toast" id="fsToast"></div>

<script>
(function () {
  var validateUrl = <?= json_encode(site_url('admin/whatsapp/flow-studio/validate/'.$id)) ?>;
  var releaseUrl = <?= json_encode(site_url('admin/whatsapp/flow-studio/release/'.$id)) ?>;
  var deprecateUrl = <?= json_encode(site_url('admin/whatsapp/flow-studio/deprecate/'.$id)) ?>;
  var createFlowTplUrl = <?= json_encode(site_url('admin/whatsapp/flow-studio/create-template/'.$id)) ?>;
  var syncFlowTplUrl = <?= json_encode(site_url('admin/whatsapp/flow-studio/sync-templates/'.$id)) ?>;
  var importUrl = <?= json_encode(site_url('admin/whatsapp/flow-studio/import/'.$id)) ?>;
  var versionsUrl = <?= json_encode(site_url('admin/whatsapp/flow-studio/versions/'.$id)) ?>;
  var restoreUrlBase = <?= json_encode(site_url('admin/whatsapp/flow-studio/restore/'.$id)) ?>;
  var uploadEntryMediaUrl = <?= json_encode(site_url('admin/whatsapp/flow-studio/upload-entry-media')) ?>;
  var customerFields = <?= $customerFieldsJson ?: '{}' ?>;
  var stubs = {
    TextHeading: { type: 'TextHeading', text: 'Heading' },
    TextSubheading: { type: 'TextSubheading', text: 'Subheading' },
    TextBody: { type: 'TextBody', text: 'Body text goes here.' },
    TextCaption: { type: 'TextCaption', text: 'Caption' },
    Text: { type: 'Text', text: 'Plain text' },
    RichText: { type: 'RichText', text: '**Bold** and _italic_ markdown text.' },
    Image: { type: 'Image', src: '', 'scale-type': 'contain', 'alt-text': 'Image', width: 400, height: 200 },
    ImageCarousel: {
      type: 'ImageCarousel',
      images: [
        { src: '', 'alt-text': 'Slide 1' },
        { src: '', 'alt-text': 'Slide 2' }
      ],
      'aspect-ratio': '4:3',
      'scale-type': 'contain'
    },
    TextInput: { type: 'TextInput', name: 'field_name', label: 'Label', required: true, 'input-type': 'text', 'helper-text': '' },
    TextArea: { type: 'TextArea', name: 'notes', label: 'Notes', required: false, 'helper-text': '' },
    Dropdown: { type: 'Dropdown', name: 'choice', label: 'Choice', required: true, 'data-source': [{ id: 'a', title: 'Option A' }, { id: 'b', title: 'Option B' }] },
    RadioButtonsGroup: { type: 'RadioButtonsGroup', name: 'pick', label: 'Pick one', required: true, 'data-source': [{ id: 'a', title: 'Option A' }, { id: 'b', title: 'Option B' }] },
    CheckboxGroup: { type: 'CheckboxGroup', name: 'multi', label: 'Select', required: false, 'data-source': [{ id: 'a', title: 'Option A' }, { id: 'b', title: 'Option B' }] },
    ChipsSelector: { type: 'ChipsSelector', name: 'tags', label: 'Pick tags', required: false, 'data-source': [{ id: 'a', title: 'Option A' }, { id: 'b', title: 'Option B' }, { id: 'c', title: 'Option C' }], 'max-selected-items': 3 },
    DatePicker: { type: 'DatePicker', name: 'date', label: 'Date', required: false },
    CalendarPicker: { type: 'CalendarPicker', name: 'dates', label: 'Select dates', mode: 'single', required: false },
    OptIn: { type: 'OptIn', name: 'consent', label: 'I agree to the terms', required: true },
    PhotoPicker: { type: 'PhotoPicker', name: 'photos', label: 'Upload photos', description: '', 'photo-source': 'camera_gallery', 'min-uploaded-photos': 1, 'max-uploaded-photos': 3 },
    DocumentPicker: { type: 'DocumentPicker', name: 'docs', label: 'Upload documents', description: '', 'min-uploaded-documents': 1, 'max-uploaded-documents': 3, 'allowed-mime-types': ['application/pdf'] },
    NavigationList: { type: 'NavigationList', name: 'nav_list', 'list-items': [{ 'main-content': { title: 'Option A', metadata: 'Go' }, 'on-click-action': { name: 'navigate', next: { type: 'screen', name: 'START' }, payload: {} } }] },
    If: { type: 'If', condition: '`${data.field}` == \'yes\'', then: [{ type: 'TextBody', text: 'Condition matched' }], else: [{ type: 'TextBody', text: 'Otherwise' }] },
    Switch: { type: 'Switch', value: '`${data.choice}`', cases: { a: [{ type: 'TextBody', text: 'Case A' }], b: [{ type: 'TextBody', text: 'Case B' }] } },
    Footer: { type: 'Footer', label: 'Continue', 'on-click-action': { name: 'complete', payload: {} } },
    EmbeddedLink: { type: 'EmbeddedLink', text: 'Open link', 'on-click-action': { name: 'open_url', url: 'https://example.com' } }
  };
  // Meta requires payload to be a JSON object {}. Keep empty objects as {} in JSON.stringify.

  var state = {
    builder: null,
    screenIdx: 0,
    compIdx: -1,
    previewRun: false,
    navHistory: [],
    previewInputs: {}
  };
  var historyStack = [];
  var historyIdx = -1;
  var historyLock = false;
  var dragFromIdx = -1;

  function pushHistory() {
    if (historyLock || !state.builder) return;
    var snap = JSON.stringify(state.builder);
    if (historyIdx >= 0 && historyStack[historyIdx] === snap) return;
    historyStack = historyStack.slice(0, historyIdx + 1);
    historyStack.push(snap);
    if (historyStack.length > 40) historyStack.shift();
    historyIdx = historyStack.length - 1;
  }
  function restoreHistory(dir) {
    var next = historyIdx + dir;
    if (next < 0 || next >= historyStack.length) return;
    historyLock = true;
    historyIdx = next;
    try {
      state.builder = JSON.parse(historyStack[historyIdx]);
      elBuilder.value = historyStack[historyIdx];
      renderScreenList();
      renderPhone();
      renderProps();
      toast(dir < 0 ? 'Undo' : 'Redo');
    } catch (e) {}
    historyLock = false;
  }

  var elBuilder = document.getElementById('fsBuilder');
  var elScreenList = document.getElementById('fsScreenList');
  var elPhoneBody = document.getElementById('fsPhoneBody');
  var elPhoneTitle = document.getElementById('fsPhoneTitle');
  var elProps = document.getElementById('fsPropsFields');
  var elErrors = document.getElementById('fsErrors');
  var elHint = document.getElementById('fsCanvasHint');
  var elToast = document.getElementById('fsToast');
  var elName = document.getElementById('fsName');

  function toast(msg) {
    elToast.textContent = msg;
    elToast.classList.add('show');
    clearTimeout(toast._t);
    toast._t = setTimeout(function () { elToast.classList.remove('show'); }, 2200);
  }

  function clone(o) { return JSON.parse(JSON.stringify(o)); }

  function ensureBuilder() {
    var b;
    try { b = JSON.parse(elBuilder.value || '{}'); } catch (e) { b = null; }
    if (!b || !Array.isArray(b.screens) || !b.screens.length) {
      b = {
        version: '7.0',
        routing_model: { START: [] },
        screens: [{
          id: 'START', title: 'Start', terminal: true, success: true, data: {},
          layout: { type: 'SingleColumnLayout', children: [
            { type: 'TextHeading', text: 'New screen' },
            { type: 'TextBody', text: 'Add content from the left panel.' },
            { type: 'Footer', label: 'Done', 'on-click-action': { name: 'complete', payload: {} } }
          ]}
        }]
      };
    }
    if (!b.routing_model) b.routing_model = {};
    /** Meta: screen id = alphabets + underscores only (no digits). */
    function sanitizeScreenIdLocal(id) {
      var digitMap = { '0': 'ZERO', '1': 'A', '2': 'B', '3': 'C', '4': 'D', '5': 'E', '6': 'F', '7': 'G', '8': 'H', '9': 'I' };
      id = String(id || '').toUpperCase().replace(/[0-9]/g, function (d) { return digitMap[d] || 'X'; });
      id = id.replace(/[^A-Z_]/g, '_').replace(/_+/g, '_').replace(/^_|_$/g, '');
      return id || 'SCREEN';
    }
    var idMap = {};
    var used = {};
    b.screens.forEach(function (s, idx) {
      if (!s.layout) s.layout = { type: 'SingleColumnLayout', children: [] };
      if (!Array.isArray(s.layout.children)) s.layout.children = [];
      var old = s.id || '';
      var base = sanitizeScreenIdLocal(old || ('SCREEN_' + String.fromCharCode(65 + (idx % 26))));
      var next = base; var n = 0;
      while (used[next]) {
        next = sanitizeScreenIdLocal(base + '_' + String.fromCharCode(65 + (n % 26)));
        n++;
      }
      used[next] = true;
      if (old) idMap[old] = next;
      s.id = next;
      if (s.title == null) s.title = s.id;
    });
    function rewriteNav(nodes) {
      (nodes || []).forEach(function (c) {
        if (!c || typeof c !== 'object') return;
        var act = c['on-click-action'];
        if (act && act.next && act.next.name && idMap[act.next.name]) {
          act.next.name = idMap[act.next.name];
        }
        if (Array.isArray(c.children)) rewriteNav(c.children);
      });
    }
    b.screens.forEach(function (s) { rewriteNav((s.layout && s.layout.children) || []); });
    var rm = {};
    b.screens.forEach(function (s) {
      var oldList = (b.routing_model && (b.routing_model[s.id] || b.routing_model[Object.keys(idMap).find(function (k) { return idMap[k] === s.id; }) || ''])) || [];
      rm[s.id] = (oldList || []).map(function (t) { return idMap[t] || sanitizeScreenIdLocal(t); });
    });
    b.routing_model = rm;
    state.builder = b;
    if (state.screenIdx >= b.screens.length) state.screenIdx = 0;
  }

  /** Meta: screen id = alphabets + underscores only (no digits). */
  function sanitizeScreenId(id) {
    var digitMap = { '0': 'ZERO', '1': 'A', '2': 'B', '3': 'C', '4': 'D', '5': 'E', '6': 'F', '7': 'G', '8': 'H', '9': 'I' };
    id = String(id || '').toUpperCase().replace(/[0-9]/g, function (d) { return digitMap[d] || 'X'; });
    id = id.replace(/[^A-Z_]/g, '_').replace(/_+/g, '_').replace(/^_|_$/g, '');
    return id || 'SCREEN';
  }
  function nextScreenId(prefix) {
    var letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    var i = 0;
    var id = sanitizeScreenId((prefix || 'SCREEN') + '_' + letters[i]);
    while (state.builder.screens.some(function (s) { return s.id === id; })) {
      i++;
      id = sanitizeScreenId((prefix || 'SCREEN') + '_' + (letters[i] || ('X' + i)));
    }
    return id;
  }

  var entrySamples = {};
  Object.keys(customerFields || {}).forEach(function (k) {
    var m = customerFields[k] || {};
    entrySamples[k] = m.example || m.label || k;
  });
  if (!entrySamples.customer_name) entrySamples.customer_name = 'Priya';
  if (!entrySamples.shop_name) entrySamples.shop_name = 'Your shop';
  if (!entrySamples.order_number) entrySamples.order_number = 'ORD-1001';
  if (!entrySamples.phone) entrySamples.phone = '9876543210';

  function resolveEntryPreview(text, asHtml) {
    var raw = String(text || '');
    if (!asHtml) {
      return raw.replace(/\$\{data\.([a-zA-Z0-9_]+)\}/g, function (_m, key) {
        return entrySamples[key] || key;
      });
    }
    var html = esc(raw).replace(/\$\{data\.([a-zA-Z0-9_]+)\}/g, function (_m, key) {
      var sample = entrySamples[key] || key;
      return '<span class="fs-var-sample">' + esc(sample) + '</span>';
    });
    // WhatsApp markdown preview (order: mono → bold → italic → strike)
    html = html.replace(/```([\s\S]*?)```/g, '<code class="fs-wa-mono">$1</code>');
    html = html.replace(/\*([^*\n]+)\*/g, '<strong>$1</strong>');
    html = html.replace(/_([^_\n]+)_/g, '<em>$1</em>');
    html = html.replace(/~([^~\n]+)~/g, '<s>$1</s>');
    return html;
  }

  function setCharCount(id, len, max) {
    var n = document.getElementById(id);
    if (!n) return;
    n.textContent = len + '/' + max;
    n.classList.toggle('is-over', len > max);
  }

  function getHeaderType() {
    var el = document.getElementById('fsHeaderType');
    var t = el ? String(el.value || 'none').toLowerCase() : 'none';
    return ['none', 'text', 'image', 'video', 'document'].indexOf(t) >= 0 ? t : 'none';
  }

  function setHeaderType(type) {
    var t = String(type || 'none').toLowerCase();
    if (['none', 'text', 'image', 'video', 'document'].indexOf(t) < 0) t = 'none';
    var hidden = document.getElementById('fsHeaderType');
    var omit = document.getElementById('fsOmitHeader');
    if (hidden) hidden.value = t;
    if (omit) omit.value = t === 'none' ? '1' : '0';
    document.querySelectorAll('#fsHeaderTypes [data-header-type]').forEach(function (btn) {
      btn.classList.toggle('is-on', btn.getAttribute('data-header-type') === t);
    });
    var textWrap = document.getElementById('fsHeaderTextWrap');
    var mediaWrap = document.getElementById('fsHeaderMediaWrap');
    if (textWrap) textWrap.style.display = t === 'text' ? '' : 'none';
    if (mediaWrap) mediaWrap.style.display = (t === 'image' || t === 'video' || t === 'document') ? '' : 'none';
    var kindLabel = document.getElementById('fsMediaKindLabel');
    if (kindLabel) {
      kindLabel.textContent = (t === 'video' ? 'Video' : (t === 'document' ? 'Document' : 'Image')) + ' header';
    }
    var file = document.getElementById('fsEntryMediaFile');
    if (file) {
      if (t === 'image') file.setAttribute('accept', 'image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp');
      else if (t === 'video') file.setAttribute('accept', 'video/mp4,video/3gpp,.mp4,.3gp,.mov');
      else if (t === 'document') file.setAttribute('accept', 'application/pdf,.pdf');
      else file.setAttribute('accept', 'image/jpeg,image/png,image/webp,video/mp4,application/pdf,.jpg,.jpeg,.png,.webp,.mp4,.pdf');
    }
    syncEntryMessage();
  }

  function updateMediaPreview(type, url, filename) {
    var box = document.getElementById('fsMediaPreview');
    var img = document.getElementById('fsMediaPreviewImg');
    var vid = document.getElementById('fsMediaPreviewVideo');
    var doc = document.getElementById('fsMediaPreviewDoc');
    var docName = document.getElementById('fsMediaPreviewDocName');
    var hint = document.getElementById('fsMediaUrlHint');
    var clearBtn = document.getElementById('fsClearMedia');
    var has = !!url;
    if (box) box.classList.toggle('is-on', has);
    if (clearBtn) clearBtn.hidden = !has;
    if (hint) hint.textContent = url || '';
    if (img) {
      img.hidden = !(has && type === 'image');
      if (has && type === 'image') img.src = url; else img.removeAttribute('src');
    }
    if (vid) {
      vid.hidden = !(has && type === 'video');
      if (has && type === 'video') vid.src = url; else { vid.removeAttribute('src'); try { vid.load(); } catch (e) {} }
    }
    if (doc) doc.hidden = !(has && type === 'document');
    if (docName) docName.textContent = filename || 'Document.pdf';

    var pMedia = document.getElementById('fsPrevMedia');
    var pImg = document.getElementById('fsPrevMediaImg');
    var pVid = document.getElementById('fsPrevMediaVideo');
    var pDocName = document.getElementById('fsPrevMediaDocName');
    if (pMedia) {
      pMedia.classList.toggle('is-on', has && (type === 'image' || type === 'video' || type === 'document'));
      pMedia.classList.toggle('is-doc', type === 'document');
    }
    if (pImg) {
      pImg.hidden = !(has && type === 'image');
      if (has && type === 'image') pImg.src = url; else pImg.removeAttribute('src');
    }
    if (pVid) {
      pVid.hidden = !(has && type === 'video');
      if (has && type === 'video') pVid.src = url; else { pVid.removeAttribute('src'); try { pVid.load(); } catch (e) {} }
    }
    if (pDocName) pDocName.textContent = filename || 'Document.pdf';
  }

  function wrapBodyFmt(kind) {
    var ta = document.getElementById('fsEntryBody');
    if (!ta) return;
    var start = ta.selectionStart != null ? ta.selectionStart : ta.value.length;
    var end = ta.selectionEnd != null ? ta.selectionEnd : start;
    var val = String(ta.value || '');
    var selected = val.slice(start, end);
    var wrapL = '*';
    var wrapR = '*';
    if (kind === 'italic') { wrapL = '_'; wrapR = '_'; }
    else if (kind === 'strike') { wrapL = '~'; wrapR = '~'; }
    else if (kind === 'mono') { wrapL = '```'; wrapR = '```'; }
    var placeholder = kind === 'mono' ? 'code' : 'text';
    var inner = selected || placeholder;
    var insert = wrapL + inner + wrapR;
    ta.value = val.slice(0, start) + insert + val.slice(end);
    ta.focus();
    var selStart = start + wrapL.length;
    var selEnd = selStart + inner.length;
    try { ta.setSelectionRange(selStart, selEnd); } catch (e) {}
    syncEntryMessage();
    syncHidden();
  }

  function syncEntryMessage() {
    var h = document.getElementById('fsEntryHeader');
    var b = document.getElementById('fsEntryBody');
    var f = document.getElementById('fsEntryFooter');
    var c = document.getElementById('fsEntryCta');
    var of = document.getElementById('fsOmitFooter');
    var mediaUrlEl = document.getElementById('fsEntryMediaUrl');
    var mediaNameEl = document.getElementById('fsEntryMediaName');
    var footerWrap = document.getElementById('fsFooterField');
    if (!state.builder) return;
    var headerType = getHeaderType();
    var omitH = headerType === 'none';
    var omitF = of ? !!of.checked : true;
    if (f) f.disabled = omitF;
    if (footerWrap) footerWrap.classList.toggle('fs-field-off', omitF);
    var headerVal = headerType === 'text' ? (h ? String(h.value || '').trim() : '') : '';
    var mediaUrl = (headerType === 'image' || headerType === 'video' || headerType === 'document')
      ? (mediaUrlEl ? String(mediaUrlEl.value || '').trim() : '')
      : '';
    var mediaName = mediaNameEl ? String(mediaNameEl.value || '').trim() : '';
    var bodyVal = b ? String(b.value || '').trim() : '';
    var footerVal = omitF ? '' : (f ? String(f.value || '').trim() : '');
    var ctaVal = c ? String(c.value || '').trim() : '';
    state.builder.send_message = {
      header_type: headerType,
      header: headerVal,
      header_media_url: mediaUrl,
      header_media_filename: mediaName,
      body: bodyVal,
      footer: footerVal,
      cta: ctaVal || 'Open',
      omit_header: omitH,
      omit_footer: omitF
    };
    setCharCount('fsHeaderCount', headerVal.length, 60);
    setCharCount('fsFooterCount', footerVal.length, 60);
    setCharCount('fsBodyCount', bodyVal.length, 1024);
    setCharCount('fsCtaCount', (ctaVal || 'Open').length, 30);
    updateMediaPreview(headerType, mediaUrl, mediaName);

    var ph = document.getElementById('fsPrevHeader');
    var pb = document.getElementById('fsPrevBody');
    var pf = document.getElementById('fsPrevFooter');
    var pc = document.getElementById('fsPrevCta');
    if (ph) {
      ph.textContent = resolveEntryPreview(headerVal, false);
      ph.classList.toggle('is-off', headerType !== 'text' || headerVal === '');
    }
    if (pb) {
      if (bodyVal === '') {
        pb.textContent = 'Write the message body…';
        pb.classList.add('is-empty');
      } else {
        pb.innerHTML = resolveEntryPreview(bodyVal, true);
        pb.classList.remove('is-empty');
      }
    }
    if (pf) {
      pf.textContent = resolveEntryPreview(footerVal, false);
      pf.classList.toggle('is-off', omitF || footerVal === '');
    }
    if (pc) {
      pc.textContent = ctaVal || 'Open';
      pc.classList.toggle('is-empty', ctaVal === '');
    }
  }

  function syncHidden() {
    syncEntryMessage();
    rebuildRouting();
    elBuilder.value = JSON.stringify(state.builder);
    pushHistory();
  }

  function rebuildRouting() {
    var ids = state.builder.screens.map(function (s) { return s.id; });
    var rm = {};
    ids.forEach(function (id) { rm[id] = []; });
    state.builder.screens.forEach(function (s) {
      var kids = (s.layout && s.layout.children) || [];
      kids.forEach(function (c) {
        var act = c && c['on-click-action'];
        if (act && act.name === 'navigate' && act.next && act.next.name && rm[s.id] && rm[s.id].indexOf(act.next.name) < 0) {
          rm[s.id].push(act.next.name);
        }
      });
    });
    state.builder.routing_model = rm;
  }

  function currentScreen() {
    return state.builder.screens[state.screenIdx] || null;
  }

  function childrenOf(screen) {
    return (screen && screen.layout && screen.layout.children) ? screen.layout.children : [];
  }

  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function renderScreenList() {
    elScreenList.innerHTML = '';
    state.builder.screens.forEach(function (s, i) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'fs-screen-item' + (i === state.screenIdx ? ' active' : '');
      var n = childrenOf(s).length;
      btn.innerHTML = '<div style="flex:1;min-width:0">'
        + '<div class="fs-si-title">' + esc(s.title || s.id) + '</div>'
        + '<div class="fs-si-id">' + esc(s.id) + '</div>'
        + '<div class="fs-si-meta">' + n + ' block' + (n === 1 ? '' : 's')
        + (s.terminal ? ' · terminal' : '') + '</div></div>';
      btn.addEventListener('click', function () {
        state.screenIdx = i;
        state.compIdx = -1;
        renderAll();
      });
      elScreenList.appendChild(btn);
    });
  }

  function previewHtml(c) {
    var t = c.type;
    if (t === 'TextHeading') return '<div class="fs-block-type">Heading</div><div class="fs-block-heading">' + esc(c.text || '') + '</div>';
    if (t === 'TextSubheading') return '<div class="fs-block-type">Subheading</div><div class="fs-block-sub">' + esc(c.text || '') + '</div>';
    if (t === 'TextBody' || t === 'Text') return '<div class="fs-block-type">' + (t === 'Text' ? 'Text' : 'Body') + '</div><div class="fs-block-body">' + esc(c.text || '') + '</div>';
    if (t === 'TextCaption') return '<div class="fs-block-type">Caption</div><div class="fs-block-caption">' + esc(c.text || '') + '</div>';
    if (t === 'RichText') return '<div class="fs-block-type">Rich text</div><div class="fs-block-rich">' + esc(c.text || '') + '</div>';
    if (t === 'Image') return '<div class="fs-block-type">Image</div><div class="fs-block-img">' + esc(c['alt-text'] || 'Image') + '</div>';
    if (t === 'PhotoPicker' || t === 'DocumentPicker') {
      return '<div class="fs-block-field"><label>' + esc(c.label || t) + '</label><div class="fs-fake-input">' + esc(t === 'PhotoPicker' ? 'Choose photos…' : 'Choose documents…') + '</div></div>';
    }
    if (t === 'NavigationList') {
      var items = Array.isArray(c['list-items']) ? c['list-items'] : [];
      var rows = items.slice(0, 4).map(function (it) {
        var title = (it && it['main-content'] && it['main-content'].title) || 'Item';
        return '<div class="fs-fake-opt"><i class="bi bi-chevron-right"></i><span>' + esc(title) + '</span></div>';
      }).join('');
      return '<div class="fs-block-type">Navigation list</div><div class="fs-fake-options">' + rows + '</div>';
    }
    if (t === 'If') {
      return '<div class="fs-block-type">If</div><div class="fs-block-caption">' + esc(c.condition || 'condition') + '</div>';
    }
    if (t === 'Switch') {
      return '<div class="fs-block-type">Switch</div><div class="fs-block-caption">' + esc(c.value || 'value') + '</div>';
    }
    if (t === 'ImageCarousel') {
      var imgs = Array.isArray(c.images) ? c.images : [];
      var slides = (imgs.length ? imgs : [{}, {}]).slice(0, 3).map(function (im, i) {
        return '<div class="fs-block-img">' + esc((im && im['alt-text']) || ('Slide ' + (i + 1))) + '</div>';
      }).join('');
      return '<div class="fs-block-type">Carousel</div><div class="fs-carousel">' + slides + '</div>';
    }
    if (t === 'EmbeddedLink') return '<div class="fs-block-type">Link</div><div class="fs-block-link">' + esc(c.text || 'Link') + '</div>';
    if (t === 'TextInput' || t === 'TextArea' || t === 'DatePicker' || t === 'CalendarPicker') {
      var ph = t === 'DatePicker' || t === 'CalendarPicker' ? 'Select date' : (c['helper-text'] || 'Enter text');
      return '<div class="fs-block-field"><label>' + esc(c.label || t) + (c.required ? ' *' : '') + '</label>'
        + '<div class="fs-fake-input">' + esc(ph) + '</div></div>';
    }
    if (t === 'ChipsSelector') {
      var chips = Array.isArray(c['data-source']) ? c['data-source'] : [];
      var chipHtml = chips.slice(0, 6).map(function (o) {
        return '<span class="fs-fake-chip">' + esc(o.title || o.id) + '</span>';
      }).join('');
      return '<div class="fs-block-field"><label>' + esc(c.label || 'Chips') + (c.required ? ' *' : '') + '</label>'
        + '<div class="fs-fake-chips">' + chipHtml + '</div></div>';
    }
    if (t === 'Dropdown' || t === 'RadioButtonsGroup' || t === 'CheckboxGroup') {
      var opts = Array.isArray(c['data-source']) ? c['data-source'] : [];
      var rows = opts.slice(0, 4).map(function (o) {
        var icon = t === 'CheckboxGroup' ? 'bi-square' : (t === 'Dropdown' ? 'bi-chevron-down' : 'bi-circle');
        return '<div class="fs-fake-opt"><i class="bi ' + icon + '"></i><span>' + esc(o.title || o.id) + '</span></div>';
      }).join('');
      return '<div class="fs-block-field"><label>' + esc(c.label || t) + (c.required ? ' *' : '') + '</label>'
        + (t === 'Dropdown' ? '<div class="fs-fake-input">Select…</div>' : '<div class="fs-fake-options">' + rows + '</div>') + '</div>';
    }
    if (t === 'OptIn') {
      return '<div class="fs-fake-opt"><i class="bi bi-square"></i><span>' + esc(c.label || 'Opt-in') + '</span></div>';
    }
    if (t === 'Footer') {
      return '<div class="fs-footer-btn">' + esc(c.label || 'Continue') + '</div>';
    }
    return '<div class="fs-block-type">' + esc(t) + '</div>';
  }

    var studioEndpointUrl = <?= json_encode(site_url('shopkart-api/whatsapp/flow/studio')) ?>;
    var elEp = document.getElementById('fsEndpointUri');
    var elDav = document.getElementById('fsDataApiVersion');
    function syncEndpointDav() {
      if (!elEp || !elDav) return;
      var hasEp = elEp.value.trim() !== '';
      elDav.value = hasEp ? '3.0' : '';
      if (state.builder) {
        if (hasEp) state.builder.data_api_version = '3.0';
        else delete state.builder.data_api_version;
      }
    }
    if (elEp) elEp.addEventListener('change', syncEndpointDav);
    var btnFillEp = document.getElementById('fsFillEndpoint');
    if (btnFillEp && elEp) btnFillEp.addEventListener('click', function () {
      elEp.value = studioEndpointUrl;
      syncEndpointDav();
      syncHidden();
      toast('API endpoint enabled (v3.0)');
    });
    var btnClearEp = document.getElementById('fsClearEndpoint');
    if (btnClearEp && elEp) btnClearEp.addEventListener('click', function () {
      elEp.value = '';
      syncEndpointDav();
      syncHidden();
      toast('Switched to static mode (no API endpoint)');
    });

    function navigateByScreenId(targetId, pushCurrent) {
      var idx = state.builder.screens.findIndex(function (s) { return s.id === targetId; });
      if (idx < 0) {
        toast('Target screen "' + targetId + '" not found');
        return;
      }
      if (pushCurrent) state.navHistory.push(state.screenIdx);
      state.screenIdx = idx;
      state.compIdx = -1;
      renderAll();
    }

    var elPhoneBack = document.getElementById('fsPhoneBack');
    if (elPhoneBack) elPhoneBack.addEventListener('click', function () {
      if (state.navHistory.length > 0) {
        state.screenIdx = state.navHistory.pop();
        state.compIdx = -1;
        renderAll();
        toast('Back');
      } else if (state.screenIdx > 0) {
        state.screenIdx--;
        state.compIdx = -1;
        renderAll();
        toast('Previous screen');
      } else {
        toast('Already on first screen');
      }
    });

    var previewBtn = document.getElementById('fsPreviewModeBtn');
    if (previewBtn) previewBtn.addEventListener('click', function () {
      state.previewRun = !state.previewRun;
      state.navHistory = [];
      previewBtn.classList.toggle('fs-btn-primary', state.previewRun);
      previewBtn.innerHTML = state.previewRun
        ? '<i class="bi bi-stop-fill"></i> Exit test'
        : '<i class="bi bi-play-fill"></i> Test flow';
      renderAll();
    });

    function renderPhone() {
    var screen = currentScreen();
    elPhoneBody.innerHTML = '';
    var elPhoneSub = document.getElementById('fsPhoneSub');
    if (elPhoneSub) {
      elPhoneSub.textContent = state.previewRun
        ? ('Interactive test (' + (state.screenIdx + 1) + '/' + (state.builder.screens.length || 1) + ')')
        : 'WhatsApp Flow preview';
    }
    if (!screen) {
      elPhoneTitle.textContent = '—';
      elPhoneBody.innerHTML = '<div class="fs-empty">No screens yet.</div>';
      return;
    }
    elPhoneTitle.textContent = screen.title || screen.id;
    elHint.textContent = state.previewRun
      ? 'Interactive Test Mode — fill inputs, click Next/Complete, or tap ← Back'
      : ('Editing “' + (screen.title || screen.id) + '” · click a block to edit');
    var kids = childrenOf(screen);
    if (!kids.length) {
      elPhoneBody.innerHTML = '<div class="fs-empty">Empty screen.<br>Pick a content type on the left.</div>';
      return;
    }
    kids.forEach(function (c, i) {
      var div = document.createElement('div');
      div.className = 'fs-block' + (c.type === 'Footer' ? ' footer-block' : '') + (!state.previewRun && i === state.compIdx ? ' selected' : '');
      div.draggable = !state.previewRun;
      div.dataset.idx = String(i);
      if (state.previewRun && (c.type === 'TextInput' || c.type === 'TextArea') && c.name) {
        var curVal = state.previewInputs[c.name] || '';
        div.innerHTML = '<div class="fs-block-field"><label>' + esc(c.label || c.name) + (c.required ? ' *' : '') + '</label>'
          + '<input type="text" class="form-control form-control-sm fs-run-inp" data-name="' + esc(c.name) + '" value="' + esc(curVal) + '" placeholder="' + esc(c['helper-text'] || 'Enter ' + (c.label || c.name)) + '"></div>';
        var runInp = div.querySelector('.fs-run-inp');
        if (runInp) runInp.addEventListener('input', function () {
          state.previewInputs[c.name] = runInp.value;
        });
      } else {
        div.innerHTML = (state.previewRun ? '' : '<span class="wa-mgr-drag-handle" title="Drag to reorder">⋮⋮</span>') + previewHtml(c);
      }
      div.addEventListener('click', function (e) {
        e.stopPropagation();
        if (state.previewRun && c.type === 'Footer') {
          var act = c['on-click-action'] || {};
          if (act.name === 'navigate' && act.next && act.next.name) {
            navigateByScreenId(act.next.name, true);
          } else if (act.name === 'data_exchange') {
            var target = (act.payload && act.payload.next_screen) || '';
            if (target) {
              navigateByScreenId(target, true);
              toast('API data_exchange -> ' + target);
            } else if (state.screenIdx + 1 < state.builder.screens.length) {
              navigateByScreenId(state.builder.screens[state.screenIdx + 1].id, true);
              toast('API data_exchange -> next screen');
            } else {
              toast('Flow complete: ' + JSON.stringify(state.previewInputs));
            }
          } else if (act.name === 'complete') {
            toast('Flow completed! Inputs: ' + JSON.stringify(state.previewInputs));
          }
          return;
        }
        if (state.previewRun) return;
        state.compIdx = i;
        renderAll();
      });
      div.addEventListener('dragstart', function (e) {
        dragFromIdx = i;
        e.dataTransfer.effectAllowed = 'move';
        try { e.dataTransfer.setData('text/plain', String(i)); } catch (err) {}
      });
      div.addEventListener('dragover', function (e) {
        e.preventDefault();
        div.classList.add('wa-mgr-drag-over');
      });
      div.addEventListener('dragleave', function () { div.classList.remove('wa-mgr-drag-over'); });
      div.addEventListener('drop', function (e) {
        e.preventDefault();
        div.classList.remove('wa-mgr-drag-over');
        var to = i;
        var from = dragFromIdx;
        if (from < 0 || from === to) return;
        var list = childrenOf(currentScreen());
        var moved = list.splice(from, 1)[0];
        list.splice(to, 0, moved);
        state.compIdx = to;
        syncHidden(); renderAll();
        toast('Reordered');
      });
      elPhoneBody.appendChild(div);
    });
  }

  function optionsToText(arr) {
    if (!Array.isArray(arr)) return '';
    return arr.map(function (o) { return (o.id || '') + '|' + (o.title || ''); }).join('\n');
  }

  function textToOptions(txt) {
    return String(txt || '').split(/\r?\n/).map(function (line) {
      line = line.trim();
      if (!line) return null;
      var parts = line.split('|');
      var id = (parts[0] || '').trim();
      var title = (parts.slice(1).join('|') || id).trim();
      if (!id) id = title.toLowerCase().replace(/\s+/g, '_').slice(0, 24) || 'opt';
      return { id: id, title: title || id };
    }).filter(Boolean);
  }

  function field(label, html, help) {
    return '<div class="fs-field"><label>' + esc(label) + '</label>' + html
      + (help ? '<div class="fs-field-help">' + help + '</div>' : '') + '</div>';
  }

  function renderProps() {
    var screen = currentScreen();
    var kids = childrenOf(screen);
    var html = '';

    html += '<div class="fs-field"><label>Screen title</label>'
      + '<input type="text" class="form-control form-control-sm" id="propScreenTitle" value="' + esc(screen ? screen.title : '') + '"></div>';
    html += '<div class="fs-field"><label>Screen ID</label>'
      + '<input type="text" class="form-control form-control-sm" id="propScreenId" value="' + esc(screen ? screen.id : '') + '">'
      + '<div class="form-text">Letters and underscores only (Meta rejects digits — use SCREEN_B not SCREEN_2).</div></div>';
    html += '<div class="fs-field"><label class="d-flex align-items-center gap-2" style="font-weight:600">'
      + '<input type="checkbox" id="propTerminal" ' + (screen && screen.terminal ? 'checked' : '') + '> Terminal screen</label>'
      + '<div class="fs-field-help">Last screen in the Flow (required for complete).</div></div>';

    if (state.compIdx < 0 || !kids[state.compIdx]) {
      html += '<hr class="my-3"><div class="sub mb-0">Select a content block on the phone preview to edit its text, fields, and button.</div>';
      var dataKeys = Object.keys((screen && screen.data) || {});
      if (dataKeys.length) {
        html += '<div class="fs-field mt-3"><label>Bound screen data keys</label>'
          + '<div class="fs-chip-row mt-1">' + dataKeys.map(function (k) {
            return '<span class="fs-chip" title="${data.' + esc(k) + '}">' + esc(k) + '</span>';
          }).join('') + '</div>'
          + '<div class="fs-field-help">These keys are registered so Meta accepts ${data.*} in this screen.</div></div>';
      }
      elProps.innerHTML = html;
      bindScreenProps();
      return;
    }

    var c = kids[state.compIdx];
    var t = c.type;
    html += '<hr class="my-3"><h6 style="font-size:.9rem;font-weight:700;margin-bottom:2px">' + esc(t) + '</h6>'
      + '<div class="sub">Block ' + (state.compIdx + 1) + ' of ' + kids.length + '</div>';

    if (['TextHeading','TextSubheading','TextBody','TextCaption','RichText','Text'].indexOf(t) >= 0) {
      html += field('Text', '<textarea class="form-control form-control-sm" id="propText" rows="4">' + esc(c.text || '') + '</textarea>',
        t === 'RichText'
          ? 'Supports markdown (**bold**, _italic_). Include ${data.field} tokens as needed.'
          : 'You can include many ${data.field} tokens in this same block.');
      html += customerInsertChipsHtml();
    }
    if (t === 'PhotoPicker' || t === 'DocumentPicker') {
      html += field('Name', '<input type="text" class="form-control form-control-sm" id="propName" value="' + esc(c.name || '') + '">');
      html += field('Label', '<input type="text" class="form-control form-control-sm" id="propLabel" value="' + esc(c.label || '') + '">');
      html += field('Description', '<input type="text" class="form-control form-control-sm" id="propDesc" value="' + esc(c.description || '') + '">');
    }
    if (t === 'If') {
      html += field('Condition', '<input type="text" class="form-control form-control-sm" id="propCondition" value="' + esc(c.condition || '') + '">', 'Meta dynamic expression, e.g. `${data.field}` == \'yes\'');
      html += field('Then JSON', '<textarea class="form-control form-control-sm" id="propThenJson" rows="5">' + esc(JSON.stringify(c.then || [], null, 2)) + '</textarea>');
      html += field('Else JSON', '<textarea class="form-control form-control-sm" id="propElseJson" rows="5">' + esc(JSON.stringify(c.else || [], null, 2)) + '</textarea>');
    }
    if (t === 'Switch') {
      html += field('Value', '<input type="text" class="form-control form-control-sm" id="propSwitchValue" value="' + esc(c.value || '') + '">');
      html += field('Cases JSON', '<textarea class="form-control form-control-sm" id="propCasesJson" rows="7">' + esc(JSON.stringify(c.cases || {}, null, 2)) + '</textarea>');
    }
    if (t === 'NavigationList') {
      html += field('Name', '<input type="text" class="form-control form-control-sm" id="propName" value="' + esc(c.name || '') + '">');
      html += field('List items JSON', '<textarea class="form-control form-control-sm" id="propListItemsJson" rows="8">' + esc(JSON.stringify(c['list-items'] || [], null, 2)) + '</textarea>');
    }
    if (t === 'Image') {
      html += field('Image source (Base64 or URL for draft)', '<textarea class="form-control form-control-sm" id="propSrc" rows="3">' + esc(c.src || '') + '</textarea>',
        'Meta publish expects Base64 image data. Draft URLs are fine while designing.');
      html += field('Alt text', '<input type="text" class="form-control form-control-sm" id="propAlt" value="' + esc(c['alt-text'] || '') + '">');
      html += field('Scale', '<select class="form-select form-select-sm" id="propScale">'
        + ['contain','cover'].map(function (v) {
          return '<option value="' + v + '"' + ((c['scale-type'] || 'contain') === v ? ' selected' : '') + '>' + v + '</option>';
        }).join('') + '</select>');
      html += field('Width', '<input type="number" class="form-control form-control-sm" id="propWidth" value="' + esc(c.width || 400) + '">');
      html += field('Height', '<input type="number" class="form-control form-control-sm" id="propHeight" value="' + esc(c.height || 200) + '">');
    }
    if (t === 'ImageCarousel') {
      html += field('Images JSON', '<textarea class="form-control form-control-sm" id="propImagesJson" rows="7">' + esc(JSON.stringify(c.images || [], null, 2)) + '</textarea>',
        'Array of { "src": "...", "alt-text": "..." }. Meta expects Base64 src.');
      html += field('Aspect ratio', '<select class="form-select form-select-sm" id="propAspect">'
        + ['4:3','16:9'].map(function (v) {
          return '<option value="' + v + '"' + ((c['aspect-ratio'] || '4:3') === v ? ' selected' : '') + '>' + v + '</option>';
        }).join('') + '</select>');
      html += field('Scale', '<select class="form-select form-select-sm" id="propScale">'
        + ['contain','cover'].map(function (v) {
          return '<option value="' + v + '"' + ((c['scale-type'] || 'contain') === v ? ' selected' : '') + '>' + v + '</option>';
        }).join('') + '</select>');
    }
    if (['TextInput','TextArea','Dropdown','RadioButtonsGroup','CheckboxGroup','ChipsSelector','DatePicker','CalendarPicker','OptIn'].indexOf(t) >= 0) {
      html += field('Field name', '<input type="text" class="form-control form-control-sm" id="propName" value="' + esc(c.name || '') + '">', 'Used in Flow response payload');
      html += field('Label', '<input type="text" class="form-control form-control-sm" id="propLabel" value="' + esc(c.label || '') + '">');
      html += '<div class="fs-field"><label class="d-flex align-items-center gap-2"><input type="checkbox" id="propRequired" ' + (c.required ? 'checked' : '') + '> Required</label></div>';
    }
    if (t === 'TextInput') {
      html += field('Input type', '<select class="form-select form-select-sm" id="propInputType">'
        + ['text','number','email','password','passcode','phone'].map(function (v) {
          return '<option value="' + v + '"' + ((c['input-type'] || 'text') === v ? ' selected' : '') + '>' + v + '</option>';
        }).join('') + '</select>');
      html += field('Helper text', '<input type="text" class="form-control form-control-sm" id="propHelper" value="' + esc(c['helper-text'] || '') + '">');
    }
    if (t === 'TextArea') {
      html += field('Helper text', '<input type="text" class="form-control form-control-sm" id="propHelper" value="' + esc(c['helper-text'] || '') + '">');
    }
    if (t === 'CalendarPicker') {
      html += field('Mode', '<select class="form-select form-select-sm" id="propMode">'
        + ['single','range'].map(function (v) {
          return '<option value="' + v + '"' + ((c.mode || 'single') === v ? ' selected' : '') + '>' + v + '</option>';
        }).join('') + '</select>');
    }
    if (['Dropdown','RadioButtonsGroup','CheckboxGroup','ChipsSelector'].indexOf(t) >= 0) {
      html += field('Options', '<textarea class="form-control form-control-sm" id="propOptions" rows="5">' + esc(optionsToText(c['data-source'])) + '</textarea>',
        'One per line: id|Title');
    }
    if (t === 'ChipsSelector') {
      html += field('Max selected', '<input type="number" class="form-control form-control-sm" id="propMaxSelected" value="' + esc(c['max-selected-items'] != null ? c['max-selected-items'] : 3) + '">');
    }
    if (t === 'Footer') {
      html += field('Button label', '<input type="text" class="form-control form-control-sm" id="propLabel" value="' + esc(c.label || '') + '">');
      var act = c['on-click-action'] || { name: 'complete', payload: {} };
      var actName = act.name || 'complete';
      html += field('When tapped', '<select class="form-select form-select-sm" id="propAction">'
        + '<option value="complete"' + (actName === 'complete' ? ' selected' : '') + '>Complete flow</option>'
        + '<option value="navigate"' + (actName === 'navigate' ? ' selected' : '') + '>Go to another screen</option>'
        + '<option value="data_exchange"' + (actName === 'data_exchange' ? ' selected' : '') + '>API data exchange</option>'
        + '<option value="open_url"' + (actName === 'open_url' ? ' selected' : '') + '>Open URL</option>'
        + '</select>');
      var nextId = (act.next && act.next.name) ? act.next.name : ((act.payload && act.payload.next_screen) ? act.payload.next_screen : '');
      var screenOpts = state.builder.screens.map(function (s) {
        return '<option value="' + esc(s.id) + '"' + (s.id === nextId ? ' selected' : '') + '>' + esc(s.title || s.id) + '</option>';
      }).join('');
      html += '<div class="fs-field" id="propNavWrap" style="' + ((actName === 'navigate' || actName === 'data_exchange') ? '' : 'display:none') + '"><label>Next screen</label>'
        + '<select class="form-select form-select-sm" id="propNext">' + screenOpts + '</select></div>';
      html += '<div class="fs-field" id="propUrlWrap" style="' + (actName === 'open_url' ? '' : 'display:none') + '"><label>URL</label>'
        + '<input type="text" class="form-control form-control-sm" id="propUrl" value="' + esc(act.url || '') + '">'
        + '<div class="fs-field-help">Use ${data.pdf_url} for dynamic links from the send payload.</div></div>';
    }
    if (t === 'EmbeddedLink') {
      html += field('Link text', '<input type="text" class="form-control form-control-sm" id="propText" value="' + esc(c.text || '') + '">');
      var lact = c['on-click-action'] || { name: 'open_url', url: '' };
      html += field('URL', '<input type="text" class="form-control form-control-sm" id="propUrl" value="' + esc(lact.url || '') + '">',
        'Supports ${data.field_name} placeholders');
    }

    html += '<div class="fs-prop-actions">'
      + '<button type="button" class="fs-btn" id="propUp"><i class="bi bi-arrow-up"></i> Up</button>'
      + '<button type="button" class="fs-btn" id="propDown"><i class="bi bi-arrow-down"></i> Down</button>'
      + '<button type="button" class="fs-btn" id="propDel" style="color:var(--fs-danger)"><i class="bi bi-trash"></i> Remove</button>'
      + '</div>';

    html += '<details class="fs-advanced"><summary>Advanced JSON (optional)</summary>'
      + '<textarea class="form-control mt-2" id="propRawJson" rows="8">' + esc(JSON.stringify(c, null, 2)) + '</textarea>'
      + '<button type="button" class="fs-btn mt-2" id="propApplyRaw">Apply JSON</button></details>';

    elProps.innerHTML = html;
    bindScreenProps();
    bindCompProps();
  }

  function bindScreenProps() {
    var title = document.getElementById('propScreenTitle');
    var sid = document.getElementById('propScreenId');
    var term = document.getElementById('propTerminal');
    if (title) title.addEventListener('input', function () {
      var s = currentScreen(); if (!s) return;
      s.title = title.value;
      syncHidden(); renderScreenList(); elPhoneTitle.textContent = s.title || s.id;
    });
    if (sid) sid.addEventListener('change', function () {
      var s = currentScreen(); if (!s) return;
      var next = sanitizeScreenId(sid.value.trim() || s.id);
      var old = s.id;
      if (next !== old) {
        var clash = state.builder.screens.some(function (x, i) { return i !== state.screenIdx && x.id === next; });
        if (clash) { toast('Screen ID already used'); sid.value = old; return; }
        if (/[0-9]/.test(sid.value)) toast('Digits removed from screen id (Meta allows letters and _ only)');
        s.id = next;
        Object.keys(state.builder.routing_model || {}).forEach(function (k) {
          state.builder.routing_model[k] = (state.builder.routing_model[k] || []).map(function (x) { return x === old ? next : x; });
        });
      }
      syncHidden(); renderAll();
    });
    if (term) term.addEventListener('change', function () {
      var s = currentScreen(); if (!s) return;
      s.terminal = !!term.checked;
      if (s.terminal) s.success = true;
      else delete s.success;
      syncHidden(); renderScreenList();
    });
  }

  /** Before save/publish: connect screens + terminal/complete rules (matches PHP normalize). */
  function normalizeConnectivityClient() {
    var screens = state.builder.screens || [];
    if (screens.length < 1) return;
    var ids = screens.map(function (s) { return s.id; });
    function walk(nodes, fn) {
      (nodes || []).forEach(function (c) {
        if (!c || typeof c !== 'object') return;
        fn(c);
        if (Array.isArray(c.children)) walk(c.children, fn);
      });
    }
    screens.forEach(function (s, si) {
      var isLast = si === screens.length - 1;
      var nextId = isLast ? null : ids[si + 1];
      walk((s.layout && s.layout.children) || [], function (c) {
        var act = c['on-click-action'];
        if (!act) return;
        if (!isLast && act.name === 'complete' && nextId) {
          c['on-click-action'] = { name: 'navigate', next: { type: 'screen', name: nextId }, payload: {} };
        }
      });
      if (isLast) {
        var hasComplete = false;
        walk((s.layout && s.layout.children) || [], function (c) {
          if (c['on-click-action'] && c['on-click-action'].name === 'complete') hasComplete = true;
        });
        if (hasComplete || s.terminal) {
          s.terminal = true;
          s.success = true;
        }
      } else {
        s.terminal = false;
        delete s.success;
      }
    });
    rebuildRouting();
    // Ensure linear chain in routing_model
    var rm = state.builder.routing_model || {};
    for (var i = 0; i < ids.length - 1; i++) {
      if (!rm[ids[i]]) rm[ids[i]] = [];
      if (rm[ids[i]].indexOf(ids[i + 1]) < 0) rm[ids[i]].push(ids[i + 1]);
    }
    if (ids.length) {
      if (!rm[ids[ids.length - 1]]) rm[ids[ids.length - 1]] = [];
    }
    state.builder.routing_model = rm;
  }

  function applyCompFromForm() {
    var screen = currentScreen();
    if (!screen || state.compIdx < 0) return;
    var c = childrenOf(screen)[state.compIdx];
    if (!c) return;
    var t = c.type;
    var get = function (id) { var n = document.getElementById(id); return n ? n.value : null; };
    var chk = function (id) { var n = document.getElementById(id); return n ? !!n.checked : false; };

    if (['TextHeading','TextSubheading','TextBody','TextCaption','RichText','Text'].indexOf(t) >= 0) c.text = get('propText') || '';
    if (t === 'PhotoPicker' || t === 'DocumentPicker') {
      if (get('propName') != null) c.name = get('propName');
      if (get('propLabel') != null) c.label = get('propLabel');
      c.description = get('propDesc') || '';
    }
    if (t === 'If') {
      c.condition = get('propCondition') || '';
      try { c.then = JSON.parse(get('propThenJson') || '[]'); } catch (e) {}
      try { c.else = JSON.parse(get('propElseJson') || '[]'); } catch (e) {}
    }
    if (t === 'Switch') {
      c.value = get('propSwitchValue') || '';
      try { c.cases = JSON.parse(get('propCasesJson') || '{}'); } catch (e) {}
    }
    if (t === 'NavigationList') {
      if (get('propName') != null) c.name = get('propName');
      try { c['list-items'] = JSON.parse(get('propListItemsJson') || '[]'); } catch (e) {}
    }
    if (t === 'Image') {
      c.src = get('propSrc') || '';
      c['alt-text'] = get('propAlt') || '';
      c['scale-type'] = get('propScale') || 'contain';
      c.width = parseInt(get('propWidth'), 10) || 400;
      c.height = parseInt(get('propHeight'), 10) || 200;
    }
    if (t === 'ImageCarousel') {
      try {
        var imgs = JSON.parse(get('propImagesJson') || '[]');
        c.images = Array.isArray(imgs) ? imgs : [];
      } catch (e) { /* keep existing */ }
      c['aspect-ratio'] = get('propAspect') || '4:3';
      c['scale-type'] = get('propScale') || 'contain';
    }
    if (['TextInput','TextArea','Dropdown','RadioButtonsGroup','CheckboxGroup','ChipsSelector','DatePicker','CalendarPicker','OptIn'].indexOf(t) >= 0) {
      if (get('propName') != null) c.name = get('propName');
      if (get('propLabel') != null) c.label = get('propLabel');
      c.required = chk('propRequired');
    }
    if (t === 'TextInput') {
      c['input-type'] = get('propInputType') || 'text';
      var h = (get('propHelper') || '').trim();
      if (h !== '') c['helper-text'] = h;
      else delete c['helper-text'];
    }
    if (t === 'TextArea') {
      var ha = (get('propHelper') || '').trim();
      if (ha !== '') c['helper-text'] = ha;
      else delete c['helper-text'];
    }
    if (t === 'CalendarPicker') c.mode = get('propMode') || 'single';
    if (['Dropdown','RadioButtonsGroup','CheckboxGroup','ChipsSelector'].indexOf(t) >= 0) {
      c['data-source'] = textToOptions(get('propOptions'));
    }
    if (t === 'ChipsSelector') {
      var maxSel = parseInt(get('propMaxSelected'), 10);
      if (!isNaN(maxSel) && maxSel > 0) c['max-selected-items'] = maxSel;
    }
    if (t === 'Footer') {
      c.label = get('propLabel') || 'Continue';
      var actName = get('propAction') || 'complete';
      if (actName === 'complete') {
        c['on-click-action'] = { name: 'complete', payload: {} };
      } else if (actName === 'navigate') {
        c['on-click-action'] = { name: 'navigate', next: { type: 'screen', name: get('propNext') || 'START' }, payload: {} };
      } else if (actName === 'data_exchange') {
        var dxNext = get('propNext') || '';
        c['on-click-action'] = { name: 'data_exchange', payload: dxNext ? { next_screen: dxNext } : {} };
      } else {
        c['on-click-action'] = { name: 'open_url', url: get('propUrl') || 'https://example.com' };
      }
    }
    if (t === 'EmbeddedLink') {
      c.text = get('propText') || 'Link';
      c['on-click-action'] = { name: 'open_url', url: get('propUrl') || 'https://example.com' };
    }
    syncHidden();
  }

  function bindCompProps() {
    elProps.querySelectorAll('input, textarea, select').forEach(function (node) {
      if (['propScreenTitle','propScreenId','propTerminal'].indexOf(node.id) >= 0) return;
      node.addEventListener('input', function () {
        if (node.id === 'propAction') {
          document.getElementById('propNavWrap').style.display = (node.value === 'navigate' || node.value === 'data_exchange') ? '' : 'none';
          document.getElementById('propUrlWrap').style.display = node.value === 'open_url' ? '' : 'none';
        }
        applyCompFromForm();
        renderPhone();
        renderScreenList();
      });
      node.addEventListener('change', function () {
        applyCompFromForm();
        renderPhone();
        renderScreenList();
      });
    });

    var up = document.getElementById('propUp');
    var down = document.getElementById('propDown');
    var del = document.getElementById('propDel');
    var rawBtn = document.getElementById('propApplyRaw');

    if (up) up.addEventListener('click', function () {
      var kids = childrenOf(currentScreen());
      if (state.compIdx <= 0) return;
      var tmp = kids[state.compIdx - 1];
      kids[state.compIdx - 1] = kids[state.compIdx];
      kids[state.compIdx] = tmp;
      state.compIdx--;
      syncHidden(); renderAll();
    });
    if (down) down.addEventListener('click', function () {
      var kids = childrenOf(currentScreen());
      if (state.compIdx < 0 || state.compIdx >= kids.length - 1) return;
      var tmp = kids[state.compIdx + 1];
      kids[state.compIdx + 1] = kids[state.compIdx];
      kids[state.compIdx] = tmp;
      state.compIdx++;
      syncHidden(); renderAll();
    });
    if (del) del.addEventListener('click', function () {
      var kids = childrenOf(currentScreen());
      if (state.compIdx < 0) return;
      kids.splice(state.compIdx, 1);
      state.compIdx = -1;
      syncHidden(); renderAll();
      toast('Block removed');
    });
    if (rawBtn) rawBtn.addEventListener('click', function () {
      try {
        var obj = JSON.parse(document.getElementById('propRawJson').value);
        childrenOf(currentScreen())[state.compIdx] = obj;
        syncHidden(); renderAll();
        toast('Block JSON applied');
      } catch (e) {
        elErrors.className = 'small text-danger text-center';
        elErrors.textContent = e.message;
      }
    });

    elProps.querySelectorAll('.fs-insert-cust').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        insertCustomerField(btn.getAttribute('data-cust-key'));
      });
    });
  }

  function renderAll() {
    ensureBuilder();
    syncHidden();
    renderScreenList();
    renderPhone();
    renderProps();
  }

  function insertComponent(type) {
    var stub = stubs[type];
    if (!stub) return;
    var screen = currentScreen();
    if (!screen) return;
    var kids = childrenOf(screen);
    if (type === 'Footer') {
      var hasFooter = kids.some(function (c) { return c.type === 'Footer'; });
      if (hasFooter) { toast('This screen already has a Footer'); return; }
      kids.push(clone(stub));
      state.compIdx = kids.length - 1;
    } else {
      var idx = kids.length;
      for (var i = 0; i < kids.length; i++) {
        if (kids[i] && kids[i].type === 'Footer') { idx = i; break; }
      }
      kids.splice(idx, 0, clone(stub));
      state.compIdx = idx;
    }
    syncHidden(); renderAll();
    toast('Added ' + type);
  }

  function ensureScreenData(screen) {
    if (!screen.data || typeof screen.data !== 'object' || Array.isArray(screen.data)) {
      screen.data = {};
    }
    return screen.data;
  }

  function registerCustomerDataKey(screen, key, meta) {
    var data = ensureScreenData(screen);
    data[key] = {
      type: 'string',
      __example__: (meta && meta.example) || (meta && meta.label) || key
    };
    if (!state.builder.customer_field_map || typeof state.builder.customer_field_map !== 'object' || Array.isArray(state.builder.customer_field_map)) {
      state.builder.customer_field_map = {};
    }
    state.builder.customer_field_map[key] = {
      source: (meta && meta.source) || 'users',
      column: (meta && meta.column) || key,
      label: (meta && meta.label) || key
    };
  }

  function customerToken(key, meta, asLine) {
    var label = (meta && meta.label) || key;
    if (key === 'customer_name' && !asLine) {
      return 'Hi ${data.' + key + '},';
    }
    return label + ': ${data.' + key + '}';
  }

  function isTextBlock(c) {
    return c && ['TextHeading', 'TextSubheading', 'TextBody', 'TextCaption', 'RichText', 'Text'].indexOf(c.type) >= 0;
  }

  /** Mirror common name aliases into the same screen data model when one is inserted. */
  function registerCustomerAliases(screen, key, meta) {
    registerCustomerDataKey(screen, key, meta);
    var aliases = {
      customer_name: ['client_name', 'name'],
      client_name: ['customer_name', 'name'],
      name: ['customer_name', 'client_name'],
      customer_phone: ['phone'],
      phone: ['customer_phone'],
      customer_email: ['email'],
      email: ['customer_email'],
      shop_name: ['site_name'],
      site_name: ['shop_name'],
      order_number: ['last_order_number'],
      order_total: ['last_order_total'],
      order_status: ['last_order_status']
    };
    (aliases[key] || []).forEach(function (alias) {
      if (customerFields[alias]) {
        registerCustomerDataKey(screen, alias, customerFields[alias]);
      } else {
        registerCustomerDataKey(screen, alias, meta);
      }
    });
  }

  /**
   * Add customer field to screen data model.
   * If a text block is selected → append into that same TextBody (multiple items OK).
   * Otherwise create a new TextBody.
   */
  function insertCustomerField(key, opts) {
    opts = opts || {};
    var meta = customerFields[key];
    if (!meta) return;
    var screen = currentScreen();
    if (!screen) return;
    registerCustomerAliases(screen, key, meta);

    var kids = childrenOf(screen);
    var selected = (state.compIdx >= 0 && kids[state.compIdx]) ? kids[state.compIdx] : null;
    var token = customerToken(key, meta, !!(selected && isTextBlock(selected)));

    if (selected && isTextBlock(selected) && !opts.forceNew) {
      var cur = String(selected.text || '');
      // Avoid duplicate same token in one body
      if (cur.indexOf('${data.' + key + '}') >= 0) {
        toast((meta.label || key) + ' already in this text');
        syncHidden(); renderAll();
        return;
      }
      selected.text = cur.trim() === '' ? token : (cur.replace(/\s+$/, '') + '\n' + token);
      syncHidden(); renderAll();
      toast('Bound ${data.' + key + '} on screen data');
      return;
    }

    // Also allow appending into Footer open_url / EmbeddedLink URL when selected
    if (selected && selected.type === 'EmbeddedLink' && !opts.forceNew) {
      var act = selected['on-click-action'] || { name: 'open_url', url: '' };
      act.url = String(act.url || '') + '${data.' + key + '}';
      selected['on-click-action'] = act;
      syncHidden(); renderAll();
      toast('Bound ${data.' + key + '} into link URL');
      return;
    }

    var stub = { type: 'TextBody', text: token };
    var idx = kids.length;
    for (var i = 0; i < kids.length; i++) {
      if (kids[i] && kids[i].type === 'Footer') { idx = i; break; }
    }
    kids.splice(idx, 0, stub);
    state.compIdx = idx;
    syncHidden(); renderAll();
    toast('Added ' + (meta.label || key) + ' + registered data.' + key);
  }

  function customerInsertChipsHtml() {
    var keys = Object.keys(customerFields || {});
    if (!keys.length) return '';
    var chips = keys.map(function (k) {
      var m = customerFields[k] || {};
      return '<button type="button" class="fs-btn fs-insert-cust" data-cust-key="' + esc(k) + '" style="padding:4px 8px;font-size:.7rem">'
        + esc(m.label || k) + '</button>';
    }).join('');
    return '<div class="fs-field mt-2"><label>Insert customer fields into this text</label>'
      + '<div class="d-flex flex-wrap gap-1 mt-1">' + chips + '</div>'
      + '<div class="fs-field-help">Click several times to add multiple fields in the same TextBody.</div></div>';
  }

  document.querySelectorAll('.fs-comp-btn[data-type]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      insertComponent(btn.getAttribute('data-type'));
    });
  });
  document.querySelectorAll('.fs-cust-field').forEach(function (btn) {
    btn.addEventListener('click', function () {
      insertCustomerField(btn.getAttribute('data-cust-key'));
    });
  });

  function bindPaletteSearch(inputId, itemSel, groupSel) {
    var input = document.getElementById(inputId);
    if (!input) return;
    input.addEventListener('input', function () {
      var q = String(input.value || '').toLowerCase().trim();
      document.querySelectorAll(itemSel).forEach(function (el) {
        var hay = (el.getAttribute('data-search') || el.textContent || '').toLowerCase();
        el.style.display = (!q || hay.indexOf(q) >= 0) ? '' : 'none';
      });
      document.querySelectorAll(groupSel).forEach(function (g) {
        var any = false;
        g.querySelectorAll(itemSel).forEach(function (el) {
          if (el.style.display !== 'none') any = true;
        });
        g.style.display = any ? '' : 'none';
      });
    });
  }
  bindPaletteSearch('fsCustSearch', '.fs-cust-field', '[data-cust-group]');
  bindPaletteSearch('fsCompSearch', '.fs-comp-btn[data-type]', '[data-comp-group]');

  document.getElementById('fsAddScreen').addEventListener('click', function () {
    var n = state.builder.screens.length + 1;
    var id = nextScreenId('SCREEN');
    // Previous screen must navigate here (Meta: all screens connected; complete only on terminal).
    var prev = state.builder.screens[state.builder.screens.length - 1];
    if (prev && prev.layout && Array.isArray(prev.layout.children)) {
      prev.terminal = false;
      delete prev.success;
      prev.layout.children.forEach(function (c) {
        if (!c || c.type !== 'Footer') return;
        c.label = c.label || 'Continue';
        c['on-click-action'] = { name: 'navigate', next: { type: 'screen', name: id }, payload: {} };
      });
    }
    state.builder.screens.push({
      id: id,
      title: 'Screen ' + n,
      terminal: true,
      success: true,
      data: {},
      layout: {
        type: 'SingleColumnLayout',
        children: [
          { type: 'TextHeading', text: 'Screen ' + n },
          { type: 'TextBody', text: 'Add your content here.' },
          { type: 'Footer', label: 'Done', 'on-click-action': { name: 'complete', payload: {} } }
        ]
      }
    });
    state.screenIdx = state.builder.screens.length - 1;
    state.compIdx = -1;
    syncHidden(); renderAll();
    toast('Screen added — previous screen now navigates here');
  });

  document.getElementById('fsDupScreen').addEventListener('click', function () {
    var s = currentScreen();
    if (!s) return;
    var copy = clone(s);
    var id = nextScreenId(sanitizeScreenId((copy.id || 'SCREEN') + '_COPY'));
    copy.id = id;
    copy.title = (copy.title || 'Screen') + ' copy';
    state.builder.screens.splice(state.screenIdx + 1, 0, copy);
    state.screenIdx++;
    state.compIdx = -1;
    syncHidden(); renderAll();
    toast('Screen duplicated');
  });

  document.getElementById('fsDelScreen').addEventListener('click', function () {
    if (state.builder.screens.length <= 1) { toast('Keep at least one screen'); return; }
    if (!confirm('Delete this screen?')) return;
    state.builder.screens.splice(state.screenIdx, 1);
    if (state.screenIdx >= state.builder.screens.length) state.screenIdx = state.builder.screens.length - 1;
    state.compIdx = -1;
    syncHidden(); renderAll();
    toast('Screen deleted');
  });

  elName.addEventListener('input', function () {
    document.getElementById('fsTitleDisplay').textContent = elName.value || 'Flow';
  });

  ['fsEntryHeader', 'fsEntryBody', 'fsEntryFooter', 'fsEntryCta', 'fsOmitFooter', 'fsEntryMediaUrl'].forEach(function (id) {
    var node = document.getElementById(id);
    if (!node) return;
    var ev = (node.type === 'checkbox') ? 'change' : 'input';
    node.addEventListener(ev, function () { syncEntryMessage(); syncHidden(); });
  });
  document.querySelectorAll('#fsHeaderTypes [data-header-type]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      setHeaderType(btn.getAttribute('data-header-type') || 'none');
      syncHidden();
    });
  });
  document.querySelectorAll('#fsBodyFmt [data-fmt]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      wrapBodyFmt(btn.getAttribute('data-fmt') || 'bold');
    });
  });
  document.querySelectorAll('#fsEntryVarInsert [data-insert-var]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var key = btn.getAttribute('data-insert-var');
      var ta = document.getElementById('fsEntryBody');
      if (!ta || !key) return;
      var token = '${data.' + key + '}';
      var start = ta.selectionStart || ta.value.length;
      var end = ta.selectionEnd || start;
      var val = String(ta.value || '');
      ta.value = val.slice(0, start) + token + val.slice(end);
      ta.focus();
      var pos = start + token.length;
      try { ta.setSelectionRange(pos, pos); } catch (e) {}
      syncEntryMessage(); syncHidden();
    });
  });
  var mediaFile = document.getElementById('fsEntryMediaFile');
  if (mediaFile) {
    mediaFile.addEventListener('change', function () {
      var file = mediaFile.files && mediaFile.files[0];
      if (!file) return;
      var kind = getHeaderType();
      if (kind !== 'image' && kind !== 'video' && kind !== 'document') {
        toast('Pick Image, Video, or Document header first');
        mediaFile.value = '';
        return;
      }
      var fd = new FormData();
      fd.append('media', file);
      fd.append('kind', kind);
      fd.append('ajax', '1');
      toast('Uploading…');
      fetch(uploadEntryMediaUrl, {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
      })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          if (!j || !j.ok) {
            toast((j && j.error) || 'Upload failed');
            return;
          }
          var urlEl = document.getElementById('fsEntryMediaUrl');
          var nameEl = document.getElementById('fsEntryMediaName');
          if (urlEl) urlEl.value = j.url || '';
          if (nameEl) nameEl.value = j.filename || file.name || '';
          syncEntryMessage();
          syncHidden();
          toast(j.message || 'Uploaded');
        })
        .catch(function (e) { toast(e.message || 'Upload failed'); })
        .finally(function () { mediaFile.value = ''; });
    });
  }
  var clearMedia = document.getElementById('fsClearMedia');
  if (clearMedia) {
    clearMedia.addEventListener('click', function () {
      var urlEl = document.getElementById('fsEntryMediaUrl');
      var nameEl = document.getElementById('fsEntryMediaName');
      if (urlEl) urlEl.value = '';
      if (nameEl) nameEl.value = '';
      syncEntryMessage();
      syncHidden();
    });
  }
  setHeaderType(getHeaderType());
  syncEntryMessage();

  document.getElementById('fsForm').addEventListener('submit', function () {
    applyCompFromForm();
    normalizeConnectivityClient();
    syncHidden();
  });

  function showBanner(ok, title, lines) {
    var box = document.getElementById('fsAjaxBanner');
    if (!box) return;
    var list = (lines || []).filter(Boolean);
    box.className = 'alert fs-alert mb-0 ' + (ok ? 'alert-success' : 'alert-danger');
    box.innerHTML = '<strong>' + esc(title || (ok ? 'OK' : 'Error')) + '</strong>'
      + (list.length ? '<ul class="mb-0 mt-2 small">' + list.map(function (l) {
          return '<li style="white-space:pre-wrap">' + esc(l) + '</li>';
        }).join('') + '</ul>' : '');
    box.classList.remove('d-none');
    box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function updateMetaChrome(j) {
    var pill = document.querySelector('.fs-top-title .fs-pill');
    if (pill && j.meta_status) {
      pill.textContent = j.meta_status;
      pill.className = 'fs-pill ' + (String(j.meta_status).toUpperCase() === 'PUBLISHED' ? 'fs-pill-live' : 'fs-pill-draft');
    }
    if (j.meta_flow_id) {
      var createTplBtn = document.getElementById('fsCreateFlowTpl');
      if (createTplBtn) {
        createTplBtn.disabled = false;
        createTplBtn.removeAttribute('title');
      }
      var metaLine = document.querySelector('.fs-top-title .small.text-muted');
      if (metaLine && metaLine.innerHTML.indexOf('Meta') < 0) {
        metaLine.insertAdjacentHTML('beforeend', ' · Meta <code>' + esc(j.meta_flow_id) + '</code>');
      } else if (metaLine) {
        var code = metaLine.querySelector('code');
        if (code) code.textContent = j.meta_flow_id;
      }
    }
  }

  document.getElementById('fsValidate').addEventListener('click', function () {
    normalizeConnectivityClient();
    syncHidden();
    applyCompFromForm();
    syncHidden();
    var fd = new FormData();
    fd.append('builder_json', elBuilder.value);
    fetch(validateUrl, {
      method: 'POST',
      body: fd,
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.ok) {
          elErrors.className = 'small text-success text-center';
          elErrors.textContent = 'Looks good — ready to publish.';
          toast('Validated');
        } else {
          elErrors.className = 'small text-danger text-center';
          elErrors.textContent = (j.errors || ['Validation failed']).join(' · ');
        }
      })
      .catch(function (e) {
        elErrors.className = 'small text-danger text-center';
        elErrors.textContent = e.message;
      });
  });

  document.getElementById('fsPublish').addEventListener('click', function (ev) {
    ev.preventDefault();
    ev.stopPropagation();
    applyCompFromForm();
    normalizeConnectivityClient();
    syncHidden();
    var btn = document.getElementById('fsPublish');
    if (btn.disabled) return;
    btn.disabled = true;
    var oldHtml = btn.innerHTML;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span> Publishing…';
    showBanner(true, 'Publishing to Meta…', ['Please wait — page will not reload.']);

    var fd = new FormData(document.getElementById('fsForm'));
    fd.set('builder_json', elBuilder.value);
    fd.set('ajax', '1');

    fetch(releaseUrl, {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
      redirect: 'follow',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json'
      }
    })
      .then(function (r) {
        return r.text().then(function (t) {
          var j = null;
          try { j = JSON.parse(t); } catch (e) { j = null; }
          if (!j) {
            throw new Error(t && t.length < 500 ? t.replace(/<[^>]+>/g, ' ').trim() : ('Server returned HTTP ' + r.status + ' (not JSON).'));
          }
          return j;
        });
      })
      .then(function (j) {
        updateMetaChrome(j);
        var lines = [];
        (j.errors || []).forEach(function (e) { lines.push(e); });
        (j.meta_errors || []).forEach(function (e) { if (lines.indexOf(e) < 0) lines.push(e); });
        if (!j.ok && j.error && lines.indexOf(j.error) < 0) lines.unshift(j.error);
        if (j.ok) {
          showBanner(true, j.message || 'Published to Meta', lines.length ? lines : null);
          toast('Published');
        } else {
          showBanner(false, 'Meta publish failed', lines.length ? lines : [j.error || j.message || 'Unknown error']);
          elErrors.className = 'small text-danger text-center';
          elErrors.textContent = lines.join(' · ');
        }
      })
      .catch(function (e) {
        showBanner(false, 'Publish request failed', [e.message || String(e)]);
      })
      .finally(function () {
        btn.disabled = false;
        btn.innerHTML = oldHtml;
      });
  });

  var undoBtn = document.getElementById('fsUndo');
  var redoBtn = document.getElementById('fsRedo');
  if (undoBtn) undoBtn.addEventListener('click', function () { restoreHistory(-1); });
  if (redoBtn) redoBtn.addEventListener('click', function () { restoreHistory(1); });
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && String(e.key).toLowerCase() === 'z') {
      e.preventDefault();
      restoreHistory(e.shiftKey ? 1 : -1);
    }
  });

  function openModal(id) {
    var el = document.getElementById(id);
    if (!el || typeof bootstrap === 'undefined') return;
    bootstrap.Modal.getOrCreateInstance(el).show();
  }

  var jsonBtn = document.getElementById('fsJsonBtn');
  if (jsonBtn) jsonBtn.addEventListener('click', function () {
    syncHidden();
    document.getElementById('fsJsonErr').textContent = '';
    fetch(validateUrl, {
      method: 'POST',
      body: (function () { var fd = new FormData(); fd.append('builder_json', elBuilder.value); return fd; })(),
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    }).then(function (r) { return r.json(); }).then(function (j) {
      document.getElementById('fsJsonEditor').value = JSON.stringify(j.json || state.builder, null, 2);
      openModal('fsJsonModal');
    }).catch(function () {
      document.getElementById('fsJsonEditor').value = JSON.stringify(state.builder, null, 2);
      openModal('fsJsonModal');
    });
  });
  var jsonRefresh = document.getElementById('fsJsonRefresh');
  if (jsonRefresh) jsonRefresh.addEventListener('click', function () {
    syncHidden();
    document.getElementById('fsJsonEditor').value = JSON.stringify(state.builder, null, 2);
  });
  var jsonImport = document.getElementById('fsJsonImport');
  if (jsonImport) jsonImport.addEventListener('click', function () {
    var raw = document.getElementById('fsJsonEditor').value;
    var fd = new FormData();
    fd.append('flow_json', raw);
    fetch(importUrl, {
      method: 'POST',
      body: fd,
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    }).then(function (r) { return r.json(); }).then(function (j) {
      if (!j.ok) {
        document.getElementById('fsJsonErr').textContent = (j.errors || [j.error || 'Import failed']).join(' · ');
        return;
      }
      state.builder = j.builder;
      state.screenIdx = 0;
      state.compIdx = -1;
      syncHidden(); renderAll();
      toast('JSON imported');
      var modalEl = document.getElementById('fsJsonModal');
      if (modalEl && bootstrap) bootstrap.Modal.getOrCreateInstance(modalEl).hide();
    }).catch(function (e) {
      document.getElementById('fsJsonErr').textContent = e.message || String(e);
    });
  });

  var versionsBtn = document.getElementById('fsVersionsBtn');
  if (versionsBtn) versionsBtn.addEventListener('click', function () {
    var list = document.getElementById('fsVersionsList');
    list.innerHTML = '<div class="text-muted small p-2">Loading…</div>';
    openModal('fsVersionsModal');
    fetch(versionsUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        var rows = j.versions || [];
        if (!rows.length) {
          list.innerHTML = '<div class="text-muted small p-2">No snapshots yet. Save the Flow to create versions.</div>';
          return;
        }
        list.innerHTML = rows.map(function (v) {
          return '<div class="list-group-item d-flex justify-content-between align-items-center">'
            + '<div><strong>v' + esc(v.version_no) + '</strong><div class="small text-muted">' + esc(v.created_at || '') + ' · ' + esc(v.meta_status || '') + '</div></div>'
            + '<button type="button" class="wa-mgr-btn fs-restore-ver" data-id="' + esc(v.id) + '">Restore</button></div>';
        }).join('');
        list.querySelectorAll('.fs-restore-ver').forEach(function (btn) {
          btn.addEventListener('click', function () {
            if (!confirm('Restore this version into the local draft?')) return;
            fetch(restoreUrlBase + '/' + btn.getAttribute('data-id'), {
              method: 'POST',
              headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (r) { return r.json(); }).then(function (jr) {
              if (!jr.ok) { toast(jr.error || 'Restore failed'); return; }
              state.builder = jr.builder;
              state.screenIdx = 0;
              state.compIdx = -1;
              syncHidden(); renderAll();
              toast(jr.message || 'Restored');
              var modalEl = document.getElementById('fsVersionsModal');
              if (modalEl && bootstrap) bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            });
          });
        });
      });
  });

  var depBtn = document.getElementById('fsDeprecate');
  if (depBtn) depBtn.addEventListener('click', function () {
    if (!confirm('Deprecate this Flow on Meta? Customers will no longer open it.')) return;
    var fd = new FormData();
    fd.append('ajax', '1');
    depBtn.disabled = true;
    fetch(deprecateUrl, {
      method: 'POST',
      body: fd,
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    }).then(function (r) { return r.json(); }).then(function (j) {
      updateMetaChrome(j);
      if (j.ok) {
        showBanner(true, j.message || 'Deprecated on Meta', j.errors || []);
        toast('Deprecated');
      } else {
        showBanner(false, 'Meta deprecate failed', j.meta_errors || j.errors || [j.error || 'Failed']);
      }
    }).catch(function (e) {
      showBanner(false, 'Deprecate request failed', [e.message || String(e)]);
    }).finally(function () { depBtn.disabled = false; });
  });

  function populateFlowTemplates(list, selectedId) {
    var sel = document.getElementById('fsReengTemplate');
    if (!sel || !Array.isArray(list)) return;
    var keep = selectedId ? String(selectedId) : sel.value;
    sel.innerHTML = '<option value="0">— Select APPROVED template with Flow button —</option>';
    list.forEach(function (t) {
      var opt = document.createElement('option');
      opt.value = String(t.id);
      opt.textContent = t.label || (t.name + ' · ' + (t.status || ''));
      if (t.status !== 'APPROVED') opt.setAttribute('data-pending', '1');
      if (String(t.id) === keep) opt.selected = true;
      sel.appendChild(opt);
    });
  }

  var createFlowTplBtn = document.getElementById('fsCreateFlowTpl');
  if (createFlowTplBtn) createFlowTplBtn.addEventListener('click', function () {
    var catEl = document.getElementById('fsFlowTplCat');
    var fd = new FormData();
    fd.append('category', catEl ? catEl.value : 'UTILITY');
    createFlowTplBtn.disabled = true;
    var oldHtml = createFlowTplBtn.innerHTML;
    createFlowTplBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Submitting…';
    fetch(createFlowTplUrl, {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    }).then(function (r) { return r.json(); }).then(function (j) {
      if (j.templates) populateFlowTemplates(j.templates, j.template_id);
      if (j.ok) {
        showBanner(true, 'Flow template submitted (' + (j.status || 'PENDING') + ')', [j.message || ('Created template ' + (j.template_name || ''))]);
        toast('Template submitted');
      } else {
        showBanner(false, 'Create Flow template failed', [j.error || j.message || 'Unknown error']);
      }
    }).catch(function (e) {
      showBanner(false, 'Create Flow template failed', [e.message || String(e)]);
    }).finally(function () {
      createFlowTplBtn.disabled = false;
      createFlowTplBtn.innerHTML = oldHtml;
    });
  });

  var syncFlowTplBtn = document.getElementById('fsSyncFlowTpl');
  if (syncFlowTplBtn) syncFlowTplBtn.addEventListener('click', function () {
    syncFlowTplBtn.disabled = true;
    fetch(syncFlowTplUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    }).then(function (r) { return r.json(); }).then(function (j) {
      if (j.templates) populateFlowTemplates(j.templates, j.reengagement_template_id || 0);
      if (j.ok) {
        toast(j.message || 'Templates refreshed');
      } else {
        showBanner(false, 'Refresh failed', [j.error || 'Could not refresh templates']);
      }
    }).catch(function (e) {
      showBanner(false, 'Refresh failed', [e.message || String(e)]);
    }).finally(function () {
      syncFlowTplBtn.disabled = false;
    });
  });

  ensureBuilder();
  pushHistory();
  renderAll();
})();
</script>
