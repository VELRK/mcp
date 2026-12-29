<?php
// Standalone PHP 8+ smoke test: php tests/marketing_hub_rules_smoke.php
define('BASEPATH',__DIR__.'/../system/');
require_once __DIR__.'/../application/libraries/Sk_Marketing_rules.php';
$checks=0;
function expect($condition,string $message):void {
    global $checks;$checks++;if(!$condition)throw new RuntimeException($message);
}
function rejects(callable $fn,string $message):void {
    try{$fn();}catch(InvalidArgumentException $e){expect(true,$message);return;}
    expect(false,$message);
}
$rules=Sk_Marketing_rules::class;
expect($rules::reference('Hello [TAP:ABCDEF123456789012345678]')==='abcdef123456789012345678','reference normalized');
expect($rules::reference('[TAP:invalid]')===null,'reject arbitrary token');
expect($rules::digits('+91 98765 43210')==='919876543210','phone normalized');
expect($rules::digits('javascript:foo')===null,'reject invalid phone');
expect($rules::referral(['referral'=>['source_type'=>'ad','source_id'=>'12999']])['channel']==='meta_ad','signed referral data parsed');
expect($rules::referral(['referral'=>['source_type'=>'evil','source_id'=>'1']])===null,'reject unsupported referral');
$mask=$rules::signals('Price please? I want to book a demo and buy',true,false);
expect($rules::score($mask,false)['score']===100,'score capped');
expect($rules::score($rules::signals('விலை விவரம் வேண்டும்',false,false),false)['band']==='warm','Tamil intent detected');
expect($rules::score($rules::signals('evlo venum?',false,false),false)['band']==='warm','Tanglish intent detected');
expect($rules::score($rules::signals('hello',false,false),false)['band']==='cold','plain greeting cold');
expect($rules::score($rules::signals('STOP',false,false),false)['band']==='suppressed','explicit opt out suppressed');
expect($rules::score($mask,true)['score']===0,'persistent suppression supersedes score');
$g=$rules::default_graph();$valid=$rules::validate_graph($g);
expect($valid['start']==='start'&&count($valid['nodes'])===5,'default graph valid');
$hot=$rules::simulate($g,85);
expect(count($hot)===4&&$hot[2]['node']==='task'&&$hot[2]['minute']===0,'condition true path');
$cold=$rules::simulate($g,10);
expect(count($cold)===5&&$cold[3]['node']==='task'&&$cold[3]['minute']===60,'condition false wait path');
expect(count($rules::simulate($g,85,true))===1,'suppressed simulation stops');
$bad=$g;$bad['nodes'][1]['no']='missing';rejects(fn()=>$rules::validate_graph($bad),'dangling target rejected');
$bad=$g;$bad['nodes'][3]['next']='gate';rejects(fn()=>$rules::validate_graph($bad),'cycle rejected');
$bad=$g;$bad['nodes'][]=['id'=>'unreachable','type'=>'end'];rejects(fn()=>$rules::validate_graph($bad),'unreachable rejected');
$bad=$g;$bad['nodes'][2]['minutes']=0;rejects(fn()=>$rules::validate_graph($bad),'invalid delay rejected');
$bad=$g;$bad['nodes'][3]['type']='send';rejects(fn()=>$rules::validate_graph($bad),'outbound unsupported action rejected');
$bad=$g;$bad['nodes'][3]['id']='start';rejects(fn()=>$rules::validate_graph($bad),'duplicate id rejected');
expect($rules::date_value('2026-02-30')===null,'invalid calendar date rejected');
expect($rules::amount('-1')===null&&$rules::amount('2.123')===null,'invalid amount rejected');
expect($rules::roi(1200,null,10,3)['return_pct']===null,'missing cost unknown');
expect($rules::roi(1200,0,10,3)['return_pct']===null,'zero cost denominator unavailable');
expect($rules::roi(1200,400,10,3)['return_pct']===200.0,'actual revenue return');
expect($rules::roi(0,20,0,0)['cost_per_lead']===null,'zero leads safe');
echo "Marketing rules: $checks checks passed\n";
