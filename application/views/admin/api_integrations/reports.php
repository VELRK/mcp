<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$h=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$url=static fn(array $q)=>site_url('admin/api-reports').'?'.http_build_query($q,'','&',PHP_QUERY_RFC3986);
$columns=['total'=>'Total','queued'=>'Queued','processing'=>'Processing','accepted'=>'Accepted','delivered'=>'Delivered','read_count'=>'Read','failed'=>'Failed','unknown_count'=>'Unknown'];
$selected=$data['selected']??null;
?>
<div class="container-fluid">
 <div class="d-flex justify-content-between align-items-start flex-wrap mb-3"><div><h2>External API Reports</h2><p class="text-muted">WhatsApp template activity for your business, grouped by UTC month. Read-only.</p></div><a href="<?=$h(site_url('admin/api-integrations'))?>" class="btn btn-outline-primary">Manage API integration</a></div>
 <div class="alert <?= $api_enabled&&$worker_enabled?'alert-info':'alert-warning' ?>">API intake: <?=$api_enabled?'enabled':'disabled'?> · Dispatch: <?=$worker_enabled?'enabled':'disabled'?>. Reports show recorded activity only. This screen does not enable or send messages.</div>
 <section class="card mb-3"><div class="card-body">
 <form method="get" action="<?=$h(site_url('admin/api-reports'))?>" class="d-flex flex-wrap align-items-end">
 <div class="mr-2 mb-2"><label for="report-month">Report month (UTC)</label><input id="report-month" name="month" type="month" class="form-control" value="<?=$h($month)?>" required></div>
 <button class="btn btn-primary mb-2" type="submit">View report</button></form></div></section>
 <?php if($error):?><div class="alert alert-danger" role="alert"><?=$h(str_replace('_',' ',$error))?>. <a href="<?=$h($url(['month'=>gmdate('Y-m')]))?>">Reset report</a></div>
 <?php elseif(!$ready):?><div class="alert alert-warning">Reporting schema is not ready. No figures are available. The server operator must complete the external WhatsApp API migrations.</div>
 <?php else:?>
 <div class="row mb-3"><?php foreach($columns as $key=>$label):?><div class="col-6 col-md-3 mb-2"><div class="card h-100"><div class="card-body"><p class="text-muted mb-1"><?=$h($label)?></p><h3 class="mb-0"><?=$h($data['summary'][$key]??'—')?></h3></div></div></div><?php endforeach;?></div>
 <p class="text-muted">These counts are current message states, not cumulative events. Accepted is not delivered. Unknown requires reconciliation; do not blindly resend.</p>
 <section class="card mb-3"><div class="card-body"><h4>Campaigns · <?=$h($month)?></h4><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Template</th><th>Language</th><th>Integration</th><?php foreach($columns as $label):?><th scope="col"><?=$h($label)?></th><?php endforeach;?><th>Details</th></tr></thead><tbody>
 <?php if(!$data['campaigns']):?><tr><td colspan="12">No API campaigns on this page for the selected month.</td></tr><?php endif;?>
 <?php foreach($data['campaigns'] as $r):?><tr><td><?=$h($r['template_name'])?></td><td><?=$h($r['language'])?></td><td><?=$h($r['integration_id'])?></td><?php foreach($columns as $key=>$label):?><td><?=$h($r[$key])?></td><?php endforeach;?><td><a href="<?=$h($url(['month'=>$month,'page'=>$page,'campaign'=>$r['campaign_id']]))?>#message-status">Messages</a></td></tr><?php endforeach;?>
 </tbody></table></div><nav aria-label="Campaign pages">Page <?=$h($page)?> <?php if($page>1):?><a class="btn btn-sm btn-outline-primary" href="<?=$h($url(['month'=>$month,'page'=>$page-1]))?>">Previous</a><?php endif;?> <?php if($data['more']&&$page<10000):?><a class="btn btn-sm btn-outline-primary" href="<?=$h($url(['month'=>$month,'page'=>$page+1]))?>">Next</a><?php endif;?></nav></div></section>
 <?php if($selected):?><section class="card mb-3" id="message-status"><div class="card-body"><h4>Message status · <?=$h($selected['template_name'])?> / <?=$h($selected['language'])?></h4><p>Campaign <?=$h($selected['campaign_id'])?></p><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Message ID</th><th>Status</th><th>Result</th><th>Created UTC</th><th>Updated UTC</th><th>Inbox linked</th></tr></thead><tbody>
 <?php if(!$data['messages']):?><tr><td colspan="6">No message records on this page.</td></tr><?php endif;?>
 <?php foreach($data['messages'] as $r):?><tr><td><?=$h($r['message_id'])?></td><td><?=$h($r['status'])?></td><td><?=$h($r['error_code']??'—')?></td><td><?=$h($r['created_at'])?></td><td><?=$h($r['updated_at'])?></td><td><?=$r['inbox_synced']?'Yes':'No'?></td></tr><?php endforeach;?>
 </tbody></table></div><nav aria-label="Message pages">Page <?=$h($message_page)?> <?php if($message_page>1):?><a class="btn btn-sm btn-outline-primary" href="<?=$h($url(['month'=>$month,'page'=>$page,'campaign'=>$selected['campaign_id'],'message_page'=>$message_page-1]))?>#message-status">Previous</a><?php endif;?> <?php if($data['message_more']&&$message_page<10000):?><a class="btn btn-sm btn-outline-primary" href="<?=$h($url(['month'=>$month,'page'=>$page,'campaign'=>$selected['campaign_id'],'message_page'=>$message_page+1]))?>#message-status">Next</a><?php endif;?></nav></div></section><?php endif;?>
 <?php endif;?>
 <section class="card mb-3"><div class="card-body"><h4>Test request (syntax only)</h4><p class="text-muted">Example shape, not a live approved template. To send from a backend, use credentials and request signatures from API Settings, a locally approved template and previously verified recipient consent. No message is sent here.</p><?=form_open('admin/api-reports/validate')?>
 <label for="request-json">Synthetic JSON request (do not enter real customer information)</label>
 <textarea id="request-json" name="request_json" rows="7" maxlength="16384" class="form-control mb-2" required>{
  "template_name": "approved_template_name",
  "phone_number": "+919000000001",
  "parameters": ["Value 1"]
}</textarea><button class="btn btn-outline-primary" type="submit">Validate syntax only</button><?=form_close()?></div></section>
</div>
