<?php
define('BASEPATH',__DIR__);require __DIR__.'/../application/libraries/Sk_External_wa_rules.php';
$n=0;function check($v,$label){global $n;if(!$v)throw new RuntimeException("FAIL: $label");echo "PASS: $label\n";$n++;}
function rejects($fn,$reason){try{$fn();throw new RuntimeException("Expected $reason");}catch(Sk_External_wa_error $e){check($e->reason===$reason,$reason.' ('.$e->reason.')');}}
$r='Sk_External_wa_rules';
putenv('TAP_WA_API_DATA_KEY='.base64_encode(str_repeat('x',32)));
putenv('TAP_WA_EXTERNAL_API_ENABLED');putenv('TAP_WA_EXTERNAL_DISPATCH_ENABLED');
check(!$r::flag('TAP_WA_EXTERNAL_API_ENABLED')&&!$r::flag('TAP_WA_EXTERNAL_DISPATCH_ENABLED'),'flags default off');
$base=['id'=>'12345','name'=>'invoice_notice','language'=>'en','category'=>'UTILITY','status'=>'APPROVED','parameter_format'=>'POSITIONAL','components'=>[['type'=>'BODY','text'=>'Hello {{1}}, invoice {{2}} is ready.']]];
$s=$r::remote_schema($base);check($s['count']===2&&$s['header']==='NONE','schema positional fields');
$object=$r::json_object('{"template_name":"invoice_notice","phone_number":"+919000000001","parameters":["First","INV-1"]}');
$q=$r::request($object);check($q['parameters']===['First','INV-1'],'minimal body');
check($r::request($r::json_object('{"template_name":"invoice_notice","phone_number":"+919000000001","parameters":{"2":"INV-1","1":"First"}}'))['parameters']===$q['parameters'],'numeric object ordering');
rejects(fn()=>$r::json_object('{"x":1,"\\u0078":2}'),'duplicate_json_key');
rejects(fn()=>$r::request((object)(get_object_vars($object)+['vendor_id'=>5])),'unknown_field');
rejects(fn()=>$r::request((object)['template_name'=>'invoice_notice','phone_number'=>'+919000000001']),'required_field');
rejects(fn()=>$r::request((object)['template_name'=>'invoice_notice','phone_number'=>'+919000000001','parameters'=>(object)['2'=>'x']]),'invalid_parameter_positions');
rejects(fn()=>$r::validate_values($s,['x'],null),'parameter_count_mismatch');
rejects(fn()=>$r::validate_values($s,['','x'],null),'invalid_parameter_value');
rejects(fn()=>$r::validate_values($s,['x','y'],'med_'.str_repeat('a',32)),'unexpected_document');
$doc=$base;$doc['components'][]=['type'=>'HEADER','format'=>'DOCUMENT'];$d=$r::remote_schema($doc);
rejects(fn()=>$r::validate_values($d,['x','y'],null),'document_required');
check($r::components($d,['x','y'],'1234567')[0]['parameters'][0]['document']['id']==='1234567','document component uses provider media ID');
$tmp=$base;$tmp['parameter_format']='NAMED';rejects(fn()=>$r::remote_schema($tmp),'named_parameters_not_supported');
$tmp=$base;$tmp['components'][0]['text']='Hello {{2}}';rejects(fn()=>$r::remote_schema($tmp),'unsupported_template_placeholders');
$tmp=$base;$tmp['components'][]=['type'=>'HEADER','format'=>'TEXT','text'=>'Hello {{1}}'];rejects(fn()=>$r::remote_schema($tmp),'dynamic_header_unsupported');
$tmp=$base;$tmp['components'][]=['type'=>'BUTTONS','buttons'=>[['type'=>'URL','url'=>'https://example.com/{{1}}']]];rejects(fn()=>$r::remote_schema($tmp),'dynamic_or_unsafe_button_unsupported');
$tmp=$base;$tmp['status']='PENDING';rejects(fn()=>$r::remote_schema($tmp),'template_not_approved_or_supported');
$local=['status'=>'APPROVED','meta_payload'=>json_encode($base),'meta_id'=>'12345','name'=>'invoice_notice','language'=>'en','category'=>'UTILITY','body_text'=>'Hello {{1}}, invoice {{2}} is ready.'];
check($r::local_schema($local)['hash']===$s['hash'],'local and provider hash match');
$local['body_text']='Changed';rejects(fn()=>$r::local_schema($local),'template_metadata_mismatch');
$key=$r::token();check($r::bearer('Bearer '.$key['token'])['hash']===$key['hash'],'bearer hash');
rejects(fn()=>$r::bearer('Basic '.$key['token']),'unauthorized');
$c=$r::encrypt('secret fixture','tenant:1');check(strpos($c,'secret fixture')===false&&$r::decrypt($c,'tenant:1')==='secret fixture','encrypted storage round trip');
try{$r::decrypt($c,'tenant:2');throw new RuntimeException('cross scope accepted');}catch(Sk_External_wa_error $e){check(true,'wrong AAD rejected');}
try{$r::phone('00000');throw new RuntimeException('invalid phone accepted');}catch(Sk_External_wa_error $e){check(true,'invalid phone rejected');}
try{$r::idempotency('short');throw new RuntimeException('weak idempotency accepted');}catch(Sk_External_wa_error $e){check(true,'short idempotency rejected');}
try{$r::pdf_bytes("<html>no</html>");throw new RuntimeException('non PDF accepted');}catch(Sk_External_wa_error $e){check(true,'non PDF rejected');}
try{$r::pdf_bytes("%PDF-1.4\n/JavaScript\n%%EOF\n");throw new RuntimeException('active PDF accepted');}catch(Sk_External_wa_error $e){check(true,'active PDF rejected');}
echo "$n rule checks passed\n";
