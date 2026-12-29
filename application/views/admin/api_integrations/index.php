<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$h=static function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};
$open=static function($action,$extra=[])use($nonce){echo form_open('admin/api-integrations/action',['class'=>'mb-3'],['nonce'=>$nonce,'action'=>$action]+$extra);};
$options=static function($rows,$label)use($h){foreach($rows as $r)echo '<option value="'.$h($r['id']).'">'.$h($label($r)).'</option>';};
$accounts=$data['accounts']??[];$templates=$data['templates']??[];$integrations=$data['integrations']??[];
$accountLabel=static fn($r)=>'Sender '.$r['phone_number_id'];
$templateLabel=static fn($r)=>$r['name'].' / '.$r['language'].' ('.$r['count'].' parameters; '.$r['header'].')';
$integrationLabel=static fn($r)=>$r['name'].' (#'.$r['id'].')';
?>
<div class="container-fluid">
 <div class="d-flex justify-content-between flex-wrap align-items-center mb-3"><div><h2>External WhatsApp API</h2><p class="text-muted">Tenant-scoped approved templates, verified recipient consent and delivery reporting.</p></div></div>
 <div class="alert <?= $api_enabled?'alert-info':'alert-warning' ?>">API: <?= $api_enabled?'enabled':'disabled' ?> · Dispatch worker: <?= $worker_enabled?'enabled':'disabled' ?>. Configuration is managed by the server operator.</div>
 <?php if($notice):?><div class="alert alert-success"><?=$h($notice)?></div><?php endif;?>
 <?php if($error):?><div role="alert" class="alert alert-danger"><?=$h(str_replace('_',' ',$error))?></div><?php endif;?>
 <?php if(!$ready):?><div class="alert alert-warning">Schema not ready. No integration actions or sends are available. Apply both external API migrations; rotate old keys before use.</div><?php else:?>
 <?php if(!empty($key['credential'])):?><section class="card mb-3"><div class="card-body"><h4>Copy both API credentials now</h4><p>Both secrets are shown once. The bearer key identifies the integration; the separate HMAC secret signs each request. Keep it in your server secret storage, not a browser app or shared document. Rotation revokes the old key and may cancel pending requests.</p><label for="api-credential">API key</label><input class="form-control" id="api-credential" readonly autocomplete="off" spellcheck="false" value="<?=$h($key['credential'])?>"><label for="api-signing-secret">Request signing secret</label><input class="form-control" id="api-signing-secret" readonly autocomplete="off" spellcheck="false" value="<?=$h($key['signing_secret']??'')?>"><p>Expires: <?=$h($key['expires_at'])?> UTC</p></div></section><?php endif;?>
 <div class="row"><div class="col-lg-6">
 <section class="card mb-3"><div class="card-body"><h4>Create integration</h4><p>One sender, one initial approved template. Add grants only after review.</p>
 <?php $open('create');?>
 <label>Integration name<input class="form-control" name="name" maxlength="120" required></label>
 <label class="d-block">WhatsApp sender<select required class="form-control" name="account"><option value="">Select sender</option><?php $options($accounts,$accountLabel);?></select></label>
 <label class="d-block">Approved template<select required class="form-control" name="template"><option value="">Select template</option><?php $options($templates,$templateLabel);?></select></label>
 <button class="btn btn-primary" type="submit">Create key</button><?=form_close()?>
 <hr><h5>Template grant</h5>
 <?php $open('grant');?>
 <label class="d-block">Integration<select class="form-control" name="integration" required><?php $options(array_filter($integrations,static fn($r)=>$r['status']==='active'),$integrationLabel);?></select></label>
 <label class="d-block">Template<select required class="form-control" name="template"><?php $options($templates,$templateLabel);?></select></label>
 <button type="submit" class="btn btn-outline-primary">Grant current version</button><?=form_close()?>
 </div></section>
 </div><div class="col-lg-6">
 <section class="card mb-3"><div class="card-body"><h4>Record recipient consent</h4><p>Only record actual, verifiable consent for the selected sender and exact template. This does not generate consent or send messages. Never enter private document content in the evidence reference.</p>
 <?php $open('attest');?>
 <label class="d-block">Sender<select required class="form-control" name="account"><?php $options($accounts,$accountLabel);?></select></label>
 <label class="d-block">Template<select required class="form-control" name="template"><?php $options($templates,$templateLabel);?></select></label>
 <label class="d-block">Phone number (E.164)<input class="form-control" name="phone" required placeholder="+919000000000" maxlength="16"></label>
 <label class="d-block">Evidence reference<input class="form-control" name="reference" required maxlength="120" placeholder="Internal consent record ID"></label>
 <label class="d-block">Method<select class="form-control" name="method" required><option value="opt_in_form">Opt-in form</option><option value="written_agreement">Written agreement</option><option value="customer_request">Customer request</option><option value="verified_import">Verified import</option></select></label>
 <label class="d-block">Consent time (UTC)<input type="datetime-local" class="form-control" name="granted" required></label>
 <label class="d-block">Expiry (UTC)<input type="datetime-local" class="form-control" name="expires" required></label>
 <label><input type="checkbox" required name="attestation" value="yes"> I verified the actual evidence and permission for this sender/template.</label>
 <br><button class="btn btn-primary" type="submit">Record consent</button><?=form_close()?>
 </div></section></div></div>
 <?php
 $table=static function($title,$rows,$columns,$actions=null)use($h){
   echo '<section class="card mb-3"><div class="card-body"><h4>'.$h($title).'</h4><div class="table-responsive"><table class="table table-sm"><thead><tr>';
   foreach($columns as $label)echo '<th scope="col">'.$h($label).'</th>';
   if($actions)echo '<th scope="col">Actions</th>';
   echo '</tr></thead><tbody>';
   if(!$rows)echo '<tr><td colspan="'.(count($columns)+($actions?1:0)).'">No records</td></tr>';
   foreach($rows as $r){echo '<tr>';foreach($columns as $field=>$label)echo '<td>'.$h($r[$field]??'—').'</td>';
     if($actions){echo '<td>';$actions($r);echo '</td>';}echo '</tr>';}
   echo '</tbody></table></div></div></section>';
 };
 $table('Integrations',$integrations,['id'=>'ID','name'=>'Integration','phone_number_id'=>'Sender','status'=>'Status','created_at'=>'Created (UTC)'],static function($r)use($open){
   if($r['status']!=='active')return;
   foreach(['rotate'=>'Rotate key','disable'=>'Disable integration'] as $a=>$label){$open($a,['integration'=>$r['id']]);echo '<button class="btn btn-sm btn-outline-danger" type="submit">'.$label.'</button>'.form_close();}
 });
 $table('Credentials (no raw secret stored)',$data['credentials'],['integration_id'=>'Integration','key_prefix'=>'Key prefix','expires_at'=>'Expires UTC','revoked_at'=>'Revoked UTC']);
 $table('Template grants',$data['grants'],['integration_id'=>'Integration','name'=>'Template','language'=>'Language','enabled'=>'Enabled'],static function($r)use($open){if(!$r['enabled'])return;$open('revoke_grant',['integration'=>$r['integration_id'],'template'=>$r['template_id']]);echo '<button class="btn btn-sm btn-outline-danger" type="submit">Revoke</button>'.form_close();});
 $table('Recipient consent',$data['consents'],['phone_e164'=>'Phone','account_id'=>'Sender account','template_id'=>'Template ID','status'=>'Status','evidence_ref'=>'Evidence ref','granted_at'=>'Granted UTC','expires_at'=>'Expires UTC'],static function($r)use($open){if($r['status']!=='granted')return;$open('revoke_consent',['consent'=>$r['id']]);echo '<button class="btn btn-sm btn-outline-danger" type="submit">Revoke</button>'.form_close();});
 $table('WhatsApp-only contacts',$data['contacts'],['phone_e164'=>'Phone','display_name'=>'Name','user_id'=>'Linked customer ID','created_at'=>'Created UTC']);
 $table('Monthly API campaigns (UTC)',$data['campaigns'],['template_name'=>'Template','language'=>'Language','total'=>'Total','queued'=>'Queued','processing'=>'Processing','accepted'=>'Accepted','delivered'=>'Delivered','read_count'=>'Read','failed'=>'Failed','unknown_count'=>'Unknown']);
 $table('Recent API messages',$data['messages'],['id'=>'Message ID','template_name'=>'Template','language'=>'Language','status'=>'Status','error_code'=>'Result','inbox_synced'=>'Inbox linked','created_at'=>'Created (UTC)']);
 ?>
 <p class="text-muted">Accepted means the provider accepted the request, not delivery. Unknown means the provider outcome requires reconciliation; do not blindly resend.</p>
 <?php endif;?>
</div>
