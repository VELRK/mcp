<?php
$e=static function($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');};
$ctx=['vendor'=>$vendor_id,'number'=>$number];
$base=site_url('admin/marketing-hub');
$url=static function($tab,$extra=[])use($base,$ctx){return $base.'?'.http_build_query(array_merge($ctx,['tab'=>$tab],$extra));};
$open=static function($action,$class='')use($ctx){return form_open('admin/marketing-hub/action',['class'=>$class],$ctx+['action'=>$action]);};
$money=static function($n){return number_format((float)$n,2);};
$metric=static function($n,$suffix=''){return $n===null?'—':number_format((float)$n,2).$suffix;};
$page_title='Marketing Hub';
$page_subtitle='Attract, qualify and convert WhatsApp leads. Turn actual campaign outcomes into measurable results.';
$breadcrumb=[['label'=>'WhatsApp','url'=>site_url('admin/whatsapp')],'Marketing Hub'];
$this->load->view('admin/partials/page_title',compact('page_title','page_subtitle','breadcrumb'));
?>
<link rel="stylesheet" href="<?= $e(base_url('assets/marketing/marketing-hub.css')) ?>">
<div class="tap-marketing">
<?php if($msg=$this->session->flashdata('marketing_success')): ?><div class="alert alert-success"><?= $e($msg) ?></div><?php endif; ?>
<?php if($msg=$this->session->flashdata('marketing_error')): ?><div class="alert alert-danger"><?= $e($msg) ?></div><?php endif; ?>
<?php if(!empty($error)): ?><div class="alert alert-danger"><?= $e($error) ?></div><?php endif; ?>
<?php if(!$ready): ?>
<div class="card"><div class="card-body py-5 text-center"><i class="mdi mdi-chart-timeline-variant fs-2"></i><h4 class="mt-3">Marketing Hub is not activated</h4><p class="text-muted">Complete the additive migration and enable the Marketing Hub feature flag in your staging environment first. Existing WhatsApp features are unchanged.</p></div></div>
<?php else: ?>
<div class="card tap-workspace"><div class="card-body">
  <form method="get" action="<?= $e($base) ?>" class="row g-3 align-items-end">
    <input type="hidden" name="tab" value="<?= $e($tab) ?>">
    <?php if($vendors): ?><div class="col-lg-4"><label class="form-label small">Business workspace</label><select name="vendor" class="form-select"><option value="">Select business</option><?php foreach($vendors as $v): ?><option value="<?= (int)$v['id'] ?>" <?= (int)$v['id']===$vendor_id?'selected':'' ?>><?= $e($v['business_name']?:$v['owner_name']?:'Business #'.$v['id']) ?></option><?php endforeach; ?></select></div><?php else: ?><input type="hidden" name="vendor" value="<?= (int)$vendor_id ?>"><?php endif; ?>
    <div class="col-lg-4"><label class="form-label small">WhatsApp number</label><select name="number" class="form-select"><option value="">Select number</option><?php foreach($accounts as $a): ?><option value="<?= $e($a['phone_number_id']) ?>" <?= $a['phone_number_id']===$number?'selected':'' ?>><?= $e($a['display_phone']?:$a['phone_number_id']) ?></option><?php endforeach; ?></select></div>
    <div class="col-auto"><button class="btn btn-primary">Open workspace</button></div>
    <div class="col-auto ms-auto"><span class="badge bg-<?= $worker_enabled?'success':'secondary' ?>"><?= $worker_enabled?'Internal worker enabled':'Worker disabled · drafts only' ?></span></div>
  </form>
</div></div>
<?php if(!$vendor_id||$number===''): ?>
<div class="alert alert-info">Select an explicit business and active WhatsApp number. If no number appears, select a business first or connect a WhatsApp number in the existing Meta configuration.</div>
<?php else: ?>
<?php if(!Sk_Marketing_rules::flag('TAP_MARKETING_CAPTURE_ENABLED')): ?>
<div class="alert alert-warning">Inbound capture is not activated. The separate reviewed webhook adapter call site must be installed and tested before enabling capture or sharing tracked links. You can prepare sources and internal journeys in staging.</div>
<?php endif; ?>
<nav class="tap-tabs mb-3" aria-label="Marketing Hub">
<?php foreach(['overview'=>'ROI dashboard','sources'=>'Lead sources','leads'=>'Lead scoring','journeys'=>'Journey builder','tasks'=>'Follow-up tasks'] as $key=>$label): ?>
  <a class="tap-tab <?= $tab===$key?'active':'' ?>" href="<?= $e($url($key)) ?>"><?= $e($label) ?></a>
<?php endforeach; ?>
</nav>
<?php if($tab==='overview'&&!empty($report)): $t=$report['totals']; ?>
  <div class="card"><div class="card-body">
    <form method="get" action="<?= $e($base) ?>" class="row g-3 align-items-end">
      <input type="hidden" name="vendor" value="<?= (int)$vendor_id ?>"><input type="hidden" name="number" value="<?= $e($number) ?>"><input type="hidden" name="tab" value="overview">
      <div class="col-sm-3"><label class="form-label small">From (UTC)</label><input class="form-control" type="date" required name="from" value="<?= $e($from) ?>"></div>
      <div class="col-sm-3"><label class="form-label small">To (UTC)</label><input class="form-control" type="date" required name="to" value="<?= $e($to) ?>"></div>
      <div class="col-sm-2"><label class="form-label small">Currency</label><select class="form-select" name="currency"><?php foreach(['INR','USD','EUR','GBP','MYR','SGD','AED','AUD','CAD'] as $c): ?><option <?= $c===$currency?'selected':'' ?>><?= $c ?></option><?php endforeach; ?></select></div>
      <div class="col-sm-3"><label class="form-label small">Revenue attribution</label><select class="form-select" name="attribution"><option value="first" <?= $attribution==='first'?'selected':'' ?>>First touch</option><option value="last" <?= $attribution==='last'?'selected':'' ?>>Last known touch</option></select></div>
      <div class="col-auto"><button class="btn btn-primary">Apply</button></div>
    </form>
  </div></div>
  <div class="tap-metrics">
    <?php foreach([['New leads',$t['leads'],'Acquired in selected dates'],['Hot leads',$t['hot'],'Current intent score ≥ 65'],['Logged conversions',$t['conversions'],'Qualified, booking and paid-sale events'],['Paid-sale revenue',$currency.' '.$money($t['revenue']),'Recorded by business, not estimated'],['Reported cost',$currency.' '.$money($t['reported_cost']),$t['cost_complete']?'Full daily coverage':'Incomplete cost coverage'],['Revenue return',$metric($t['return_pct'],'%'),'Revenue less campaign cost ÷ cost; not profit']] as $m): ?>
    <div class="card tap-metric"><div class="card-body"><div class="small text-muted"><?= $e($m[0]) ?></div><div class="tap-metric-value"><?= $e($m[1]) ?></div><small class="text-muted"><?= $e($m[2]) ?></small></div></div>
    <?php endforeach; ?>
  </div>
  <div class="card"><div class="card-header"><h5 class="mb-0">Channel attribution</h5></div><div class="card-body p-0">
    <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Source</th><th>New leads (first touch)</th><th>Hot now</th><th>Bookings</th><th>Paid sales</th><th>Revenue</th><th>Reported cost</th><th>Cost coverage</th><th>Return</th><th>Cost / conversion</th></tr></thead><tbody>
    <?php if(!$report['rows']):?><tr><td colspan="10" class="text-center py-4 text-muted">No tracked activity in this period. Create a lead-source link to start.</td></tr><?php endif; ?>
    <?php foreach($report['rows'] as $r): ?><tr><td><?= $e($r['label']) ?><small class="d-block text-muted"><?= $e($r['channel']) ?></small></td><td><?= $r['leads'] ?><div class="tap-bar"><div style="width:<?= $t['leads']?min(100,100*$r['leads']/$t['leads']):0 ?>%"></div></div></td><td><?= $r['hot'] ?></td><td><?= $r['bookings'] ?></td><td><?= $r['sales'] ?></td><td><?= $money($r['revenue']) ?></td><td><?= $money($r['reported_cost']) ?></td><td><?= $r['covered_days'].'/'.$report['days'] ?> days</td><td><?= $e($metric($r['return_pct'],'%')) ?></td><td><?= $e($metric($r['cost_per_conversion'])) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <p class="small text-muted px-3 py-2 mb-0">All new leads are grouped by first-touch source. Revenue uses the selected source snapshot at the recorded conversion date. Conversions may come from earlier leads, so this is an activity-period report, not cohort conversion rate. Costs require a record for every source/day (explicit zero where appropriate) before return is calculated.</p>
  </div></div>
  <div class="row g-3"><div class="col-xl-5"><div class="card h-100"><div class="card-header"><h5 class="mb-0">Record actual campaign cost</h5></div><div class="card-body">
    <?= $open('cost') ?><label class="form-label">Source</label><select name="source" class="form-select mb-2" required><option value="">Select source</option><?php foreach($sources as $s): ?><option value="<?= (int)$s['id'] ?>"><?= $e($s['label']) ?></option><?php endforeach; ?></select>
    <div class="row g-2"><div class="col-6"><label class="form-label">Date (UTC)</label><input name="date" class="form-control" type="date" required max="<?= gmdate('Y-m-d') ?>" value="<?= gmdate('Y-m-d') ?>"></div><div class="col-6"><label class="form-label">Currency</label><select name="currency" class="form-select"><?php foreach(['INR','USD','EUR','GBP','MYR','SGD','AED','AUD','CAD'] as $c): ?><option><?= $c ?></option><?php endforeach; ?></select></div>
    <div class="col-6"><label class="form-label">Actual daily total</label><input type="number" min="0" step=".01" name="amount" class="form-control" required></div><div class="col-6"><label class="form-label">Evidence/reference</label><input name="reference" maxlength="120" class="form-control" required placeholder="Invoice or spend report"></div></div>
    <p class="small text-muted mt-2">One record per source, date and currency. Saving replaces that daily total. Enter 0 only when known.</p><button class="btn btn-primary">Save cost</button></form>
  </div></div></div><div class="col-xl-7"><div class="card h-100"><div class="card-header"><h5 class="mb-0">Recent conversion records</h5></div><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Reference</th><th>Event</th><th>Revenue</th><th>Recorded for (UTC)</th></tr></thead><tbody><?php foreach($conversions as $c): ?><tr><td><?= $e($c['conversion_ref']) ?></td><td><?= $e($c['kind']) ?></td><td><?= $e($c['currency']) ?> <?= $money($c['amount']) ?></td><td><?= $e($c['happened_at']) ?></td></tr><?php endforeach; ?><?php if(!$conversions): ?><tr><td colspan="4" class="text-center text-muted py-4">Record verified outcomes from Lead scoring.</td></tr><?php endif; ?></tbody></table></div></div></div></div>
  <div class="card mt-3"><div class="card-header"><h5 class="mb-0">Recent cost records</h5></div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Source</th><th>Date</th><th>Amount</th><th>Reference</th></tr></thead><tbody><?php foreach($costs as $c):?><tr><td><?= $e($c['label']) ?></td><td><?= $e($c['cost_date']) ?></td><td><?= $e($c['currency']) ?> <?= $money($c['amount']) ?></td><td><?= $e($c['evidence_ref']) ?></td></tr><?php endforeach; ?><?php if(!$costs):?><tr><td colspan="4" class="text-center text-muted py-4">No actual costs recorded.</td></tr><?php endif; ?></tbody></table></div></div>
<?php elseif($tab==='sources'&&isset($sources)): ?>
<div class="row g-3"><div class="col-lg-4"><div class="card"><div class="card-header"><h5 class="mb-0">Create tracking link</h5></div><div class="card-body">
  <?= $open('source') ?><label class="form-label">Campaign / placement name</label><input name="label" required maxlength="160" class="form-control mb-3" placeholder="Instagram bio, December offer">
  <label class="form-label">Source channel</label><select name="channel" class="form-select mb-3"><?php foreach(Sk_Marketing_rules::CHANNELS as $c): ?><option value="<?= $e($c) ?>"><?= $e(ucfirst($c)) ?></option><?php endforeach; ?></select>
  <button class="btn btn-primary w-100"><i class="mdi mdi-link-variant me-1"></i>Create tracked link</button></form>
  <p class="small text-muted mt-3 mb-0">Share links on ads, social profiles, websites or QR codes. The lead is attributed when their WhatsApp message contains its reference. Link clicks alone are not tracked; a signed Meta ad/post referral takes priority.</p>
</div></div></div><div class="col-lg-8"><div class="card"><div class="card-header"><h5 class="mb-0">Lead sources</h5></div><div class="card-body">
<?php $display='';foreach($accounts as $a)if($a['phone_number_id']===$number)$display=Sk_Marketing_rules::digits((string)$a['display_phone']); ?>
<?php foreach($sources as $s): $link=$s['ref_code']&&$display?'https://wa.me/'.$display.'?text='.rawurlencode('Hello, I am interested. [TAP:'.$s['ref_code'].']'):''; ?>
  <div class="tap-source"><div><strong><?= $e($s['label']) ?></strong> <span class="badge bg-secondary"><?= $e($s['channel']) ?></span><small class="d-block text-muted"><?= $e($s['created_at']) ?> UTC</small></div>
  <?php if($link): ?><div class="input-group mt-2"><input class="form-control form-control-sm tap-copy-target" readonly value="<?= $e($link) ?>" aria-label="Tracked WhatsApp link"><button type="button" class="btn btn-sm btn-outline-primary tap-copy">Copy link</button><a href="<?= $e($link) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary">Open chat</a></div><?php elseif($s['ref_code']): ?><small class="text-muted">Display phone number unavailable; reconnect number to generate link.</small><?php endif; ?></div>
<?php endforeach; ?><?php if(!$sources): ?><p class="text-muted text-center py-4 mb-0">No sources created yet.</p><?php endif; ?>
</div></div></div></div>
<?php elseif($tab==='leads'&&isset($leads)): ?>
<div class="alert alert-info"><strong>Explainable intent scoring (heuristic v1)</strong> — no external AI model or fees. English/Tamil/Tanglish intent signals and submitted Flows contribute to a capped score. Hot ≥ 65, warm ≥ 35, cold &lt; 35. Scores are recommendations, not verified purchase intent. Opted-out leads are suppressed.</div>
<div class="card"><div class="card-header"><h5 class="mb-0">Record an existing customer enquiry</h5></div><div class="card-body">
<?= $open('manual_lead','row g-2 align-items-end') ?>
<div class="col-md-3"><label class="form-label">Customer phone (international)</label><input name="peer" required maxlength="32" class="form-control" placeholder="+91…"></div>
<div class="col-md-3"><label class="form-label">Observed source</label><select class="form-select" name="source"><option value="0">Direct / unknown</option><?php foreach($sources as $s): ?><option value="<?= (int)$s['id'] ?>"><?= $e($s['label']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-4"><label class="form-label">Unique enquiry evidence reference</label><input name="reference" required maxlength="120" class="form-control" placeholder="Existing enquiry ID"></div>
<div class="col-12"><label class="form-label">Actual enquiry text (optional; transient score input only)</label><textarea name="body" maxlength="3000" class="form-control" rows="2" placeholder="Only include relevant enquiry text, no sensitive information"></textarea></div>
<div class="col-12 form-check ms-2"><input type="checkbox" class="form-check-input" id="tap-attest" required name="attest" value="1"><label for="tap-attest" class="form-check-label">This enquiry was received by my business and the selected source is observed, not guessed.</label></div>
<div class="col-auto"><button class="btn btn-primary">Record enquiry</button></div></form>
<small class="text-muted">Manual evidence is labeled separately from provider referrals. This does not opt a customer into marketing or send any message.</small>
</div></div>
<div class="card"><div class="card-header"><h5 class="mb-0">Qualified lead workspace</h5><form method="get" action="<?= $e($base) ?>"><input type="hidden" name="vendor" value="<?= (int)$vendor_id ?>"><input type="hidden" name="number" value="<?= $e($number) ?>"><input type="hidden" name="tab" value="leads"><select name="stage" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">All stages</option><?php foreach(Sk_Marketing_rules::STAGES as $stage): ?><option <?= $stage_filter===$stage?'selected':'' ?> value="<?= $e($stage) ?>"><?= $e(ucfirst($stage)) ?></option><?php endforeach; ?></select></form></div><div class="card-body p-0">
<?php foreach($leads as $l): $score=Sk_Marketing_rules::score((int)$l['signal_mask'],(bool)$l['opted_out']); ?>
  <div class="tap-lead"><div class="tap-lead-top"><div><strong><?= $e($l['peer_phone']) ?></strong><div class="text-muted small">First: <?= $e($l['first_label']??'Unknown') ?> (<?= $e($l['first_origin']??'provider') ?>) · Last known: <?= $e($l['last_label']??'Unknown') ?> (<?= $e($l['last_origin']??'provider') ?>) · Last inbound: <?= $e($l['last_seen_at']) ?> UTC</div></div><div class="tap-score <?= $e($score['band']) ?>"><b><?= $score['score'] ?>/100</b><small><?= $e(ucfirst($score['band'])) ?></small></div></div>
  <p class="small mt-2 mb-2"><?= $e(implode(' · ',$score['reasons'])) ?></p>
  <div class="d-flex flex-wrap gap-2 align-items-center">
    <?= $open('stage','d-flex gap-2') ?><input type="hidden" name="lead" value="<?= (int)$l['id'] ?>"><select class="form-select form-select-sm" name="stage"><?php foreach(Sk_Marketing_rules::STAGES as $s): ?><option <?= $l['stage']===$s?'selected':'' ?> value="<?= $e($s) ?>"><?= $e(ucfirst($s)) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-outline-primary">Save stage</button></form>
    <?php if(!$l['opted_out']): ?><?= $open('suppress') ?><input type="hidden" name="lead" value="<?= (int)$l['id'] ?>"><button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Suppress this lead from future marketing journeys?')">Suppress</button></form><?php endif; ?>
    <button type="button" class="btn btn-sm btn-outline-success tap-toggle" aria-controls="conversion-<?= (int)$l['id'] ?>" aria-expanded="false">Record outcome</button>
  </div>
  <div id="conversion-<?= (int)$l['id'] ?>" class="tap-conversion mt-3" hidden>
    <?= $open('conversion','row g-2 align-items-end') ?><input type="hidden" name="lead" value="<?= (int)$l['id'] ?>">
    <div class="col-lg-2"><label class="form-label small">Outcome</label><select name="kind" class="form-select" required><option value="qualified">Qualified</option><option value="booking">Booking</option><option value="paid_sale">Paid sale</option></select></div>
    <div class="col-lg-3"><label class="form-label small">Unique evidence reference</label><input name="reference" maxlength="120" class="form-control" required placeholder="Invoice / booking ID"></div>
    <div class="col-lg-2"><label class="form-label small">Actual paid revenue</label><input name="amount" class="form-control" type="number" min="0" step=".01" value="0" required></div>
    <div class="col-lg-2"><label class="form-label small">Currency</label><select name="currency" class="form-select"><?php foreach(['INR','USD','EUR','GBP','MYR','SGD','AED','AUD','CAD'] as $c): ?><option><?= $c ?></option><?php endforeach; ?></select></div>
    <div class="col-lg-2"><label class="form-label small">Date (UTC)</label><input name="date" type="date" max="<?= gmdate('Y-m-d') ?>" value="<?= gmdate('Y-m-d') ?>" required class="form-control"></div>
    <div class="col-auto"><button class="btn btn-success">Record</button></div></form>
    <small class="text-muted">Only log verified results. For qualified/booking events, enter zero revenue. Paid sales are manually attested, not automatically imported from Orders.</small>
  </div>
  </div>
<?php endforeach; ?><?php if(!$leads): ?><div class="py-5 text-center text-muted">No tracked leads. New signed inbound messages create leads after the reviewed webhook call site is installed, tested and enabled.</div><?php endif; ?>
<div class="p-3 d-flex justify-content-between"><a class="btn btn-sm btn-light <?= $page<=1?'disabled':'' ?>" href="<?= $e($url('leads',['page'=>max(1,$page-1),'stage'=>$stage_filter])) ?>">Previous</a><span>Page <?= (int)$page ?></span><a class="btn btn-sm btn-light <?= count($leads)<50?'disabled':'' ?>" href="<?= $e($url('leads',['page'=>$page+1,'stage'=>$stage_filter])) ?>">Next</a></div>
</div></div>
<?php elseif($tab==='journeys'&&isset($journey)): $published=$journey['status']==='published'; ?>
<div class="alert alert-info"><strong>Internal follow-up automation.</strong> The worker creates staff tasks and stage changes only. No automated WhatsApp messages, no provider calls. Publish only after staging verification and worker setup. Pausing or publishing a new version stops old active runs; each lead enters a journey once.</div>
<div class="row g-3"><div class="col-xl-3"><div class="card"><div class="card-header"><h5 class="mb-0">Journeys</h5><a class="btn btn-sm btn-primary" href="<?= $e($url('journeys')) ?>">New</a></div><div class="card-body p-2">
<?php foreach($journeys as $j): ?><a href="<?= $e($url('journeys',['journey'=>$j['id']])) ?>" class="tap-journey-list <?= (int)$j['id']===(int)$journey['id']?'selected':'' ?>"><strong><?= $e($j['name']) ?></strong><small class="d-block text-muted"><?= $e($j['status']) ?> · v<?= (int)$j['version'] ?> · <?= (int)$j['run_count'] ?> runs<?= !empty($j['failed_count'])?' · '.(int)$j['failed_count'].' failed':'' ?></small></a><?php endforeach; ?>
<?php if(!$journeys): ?><p class="small text-muted m-2">Start with the new lead follow-up example.</p><?php endif; ?>
</div></div></div><div class="col-xl-9">
<div class="card"><div class="card-body">
<?= form_open('admin/marketing-hub/action',['id'=>'tap-journey-form'],$ctx+['journey'=>$journey['id']]) ?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3"><input aria-label="Journey name" name="name" class="form-control flex-grow-1" style="max-width:480px" value="<?= $e($journey['name']) ?>" required maxlength="120" <?= $published?'readonly':'' ?>><span class="badge bg-secondary"><?= $e($journey['status']) ?></span></div>
<input type="hidden" name="graph" id="tap-graph-value">
<div class="tap-builder-bar" <?= $published?'hidden':'' ?>><button type="button" class="btn btn-sm btn-outline-primary" data-add-node="condition">+ Score condition</button><button type="button" class="btn btn-sm btn-outline-primary" data-add-node="delay">+ Wait</button><button type="button" class="btn btn-sm btn-outline-primary" data-add-node="task">+ Staff task</button><button type="button" class="btn btn-sm btn-outline-primary" data-add-node="stage">+ Stage</button><button type="button" class="btn btn-sm btn-outline-primary" data-add-node="end">+ End</button></div>
<p class="small text-muted mb-2">Drag nodes to arrange. Select a node to configure its path in the panel below. All paths must reach an End.</p>
<div class="tap-canvas" tabindex="0" aria-label="Visual journey canvas"><div id="tap-canvas-inner"><svg id="tap-edges" aria-hidden="true"></svg><div id="tap-nodes"></div></div></div>
<div id="tap-node-editor" class="tap-node-editor mt-3" aria-live="polite"></div>
<div class="d-flex flex-wrap gap-2 mt-3">
<?php if(!$published): ?><button name="action" value="journey_save" class="btn btn-primary">Save draft</button><?php if($worker_enabled):?><button name="action" value="journey_publish" class="btn btn-outline-success" onclick="return confirm('Publish for future inbound leads? This creates internal tasks only.')">Publish internal journey</button><?php endif; ?><?php else: ?><button name="action" value="journey_pause" class="btn btn-warning" onclick="return confirm('Pause future enrollment and stop active runs on their next worker step?')">Pause</button><?php endif; ?>
</div></form>
<hr><h6>Simulation (no writes or sends)</h6><div class="d-flex flex-wrap gap-2 align-items-end"><div><label class="form-label small" for="tap-test-score">Test lead score</label><input id="tap-test-score" class="form-control" type="number" min="0" max="100" value="45"></div><label class="form-check mb-2"><input id="tap-test-suppressed" type="checkbox" class="form-check-input"> Opted out / closed</label><button id="tap-run-test" type="button" class="btn btn-outline-primary">Run simulation</button></div><ol id="tap-simulation" class="mt-3 small" aria-live="polite"></ol>
<script type="application/json" id="tap-builder-data"><?= json_encode(['graph'=>json_decode($journey['graph_json'],true),'readonly'=>$published,'simulate'=>site_url('admin/marketing-hub/simulate')],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
</div></div></div></div>
<?php elseif($tab==='tasks'&&isset($tasks)): ?>
<div class="card"><div class="card-header"><h5 class="mb-0">Internal follow-up tasks</h5></div><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Task</th><th>Lead</th><th>Current stage</th><th>Score</th><th>Status</th><th>Created (UTC)</th><th></th></tr></thead><tbody>
<?php foreach($tasks as $t):?><tr><td><?= $e($t['title']) ?></td><td><?= $e($t['peer_phone']) ?></td><td><?= $e($t['stage']) ?><?= $t['opted_out']?' · Suppressed':'' ?></td><td><?= (int)$t['score'] ?></td><td><?= $e($t['status']) ?></td><td><?= $e($t['created_at']) ?></td><td><?php if($t['status']==='open'&&!$t['opted_out']): ?><?= $open('task_complete') ?><input type="hidden" name="task" value="<?= (int)$t['id'] ?>"><button class="btn btn-sm btn-outline-primary">Mark complete</button></form><?php endif; ?></td></tr><?php endforeach; ?><?php if(!$tasks): ?><tr><td colspan="7" class="py-5 text-center text-muted">No tasks yet. Publish a tested internal journey when the worker is ready.</td></tr><?php endif; ?>
</tbody></table></div><div class="card-body small text-muted">Before contacting a customer, a staff member must check valid permission and the appropriate messaging window. These tasks do not authorize sending a promotional message.</div></div>
<?php endif; ?>
<?php endif; endif; ?>
</div>
<script src="<?= $e(base_url('assets/marketing/marketing-hub.js')) ?>" defer></script>
