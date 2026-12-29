<?php
/** Disposable local MariaDB/MySQL integration smoke. No CI boot or network connection.
 * MARKETING_MYSQL_DISPOSABLE=1 MARKETING_TEST_SOCKET=/path/to/test.sock php tests/marketing_hub_mysql_smoke.php
 * Alternatively use MARKETING_TEST_PORT with a disposable 127.0.0.1-only instance.
 * Creates and drops its own random tap_test_* database. NEVER point at a production server.
 */
if(PHP_SAPI!=='cli'||getenv('MARKETING_MYSQL_DISPOSABLE')!=='1') throw new RuntimeException('Explicit disposable database opt-in required.');
$socket=getenv('MARKETING_TEST_SOCKET');
$port=(int)getenv('MARKETING_TEST_PORT');
if($socket){if(!file_exists($socket)||filetype($socket)!=='socket') throw new RuntimeException('Local disposable socket required.');}
elseif($port<1024||$port>65535) throw new RuntimeException('A local disposable socket or non-privileged loopback port is required.');
if(!extension_loaded('mysqli')) throw new RuntimeException('mysqli extension is required.');
define('BASEPATH',__DIR__.'/../system/');define('APPPATH',__DIR__.'/../application/');
function log_message($level,$message){fwrite(STDERR,"[$level] $message\n");}
class CI_Model {public $db;}
class TestResult {
    public function __construct(private mysqli_result $r){}
    function row_array(){return $this->r->fetch_assoc()?:[];}
    function result_array(){return $this->r->fetch_all(MYSQLI_ASSOC);}
}
class TestDb {
    public $db_debug=false;private $status=true;private $active=false;
    public function __construct(public mysqli $conn){}
    function query($sql,$params=[]){
        try{$r=$this->conn->execute_query($sql,$params);return $r instanceof mysqli_result?new TestResult($r):$r;}
        catch(mysqli_sql_exception $e){$this->status=false;throw $e;}
    }
    function table_exists($t){return !!$this->query('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',[$t])->row_array();}
    function insert_id(){return $this->conn->insert_id;}
    function trans_begin(){$this->status=true;$this->active=$this->conn->begin_transaction();return $this->active;}
    function trans_status(){return $this->status;}
    function trans_active(){return $this->active;}
    function trans_commit(){$r=$this->conn->commit();$this->active=false;return $r;}
    function trans_rollback(){$r=$this->conn->rollback();$this->active=false;return $r;}
}
require_once APPPATH.'models/Sk_Marketing_hub_model.php';
$checks=0;
function ok($c,$m){global $checks;$checks++;if(!$c)throw new RuntimeException($m);}
function rejected(callable $f,$m){try{$f();}catch(InvalidArgumentException $e){ok(true,$m);return;}ok(false,$m);}
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$conn=$socket?new mysqli('localhost','root','','',0,$socket):new mysqli('127.0.0.1','root','','',$port);
$dbname='tap_test_'.bin2hex(random_bytes(6));
$conn->query("CREATE DATABASE `$dbname` CHARACTER SET utf8mb4");
try{
 $conn->select_db($dbname);$conn->set_charset('utf8mb4');
 $sql=file_get_contents(__DIR__.'/../database/migrations/2026_12_29_000001_marketing_hub.sql');
 for($i=0;$i<2;$i++){ $conn->multi_query($sql);do{if($r=$conn->store_result())$r->free();}while($conn->more_results()&&$conn->next_result()); }
 $conn->query("CREATE TABLE vendor_whatsapp_accounts(id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,vendor_id INT NOT NULL,phone_number_id VARCHAR(128) NOT NULL UNIQUE,display_phone VARCHAR(64),status VARCHAR(24),is_default INT)");
 $conn->query("INSERT INTO vendor_whatsapp_accounts(vendor_id,phone_number_id,display_phone,status,is_default) VALUES(1,'numA','+91 99999 11111','active',1),(2,'numB','+91 99999 22222','active',1)");
 $db=new TestDb($conn);$m=new Sk_Marketing_hub_model();$m->db=$db;
 putenv('TAP_MARKETING_HUB_ENABLED=0');ok(!$m->ready(),'disabled feature does not use tables');
 putenv('TAP_MARKETING_HUB_ENABLED=1');ok($m->ready(),'schema ready after idempotent migration');
 putenv('TAP_MARKETING_WORKER_ENABLED=0');
 $a=$m->create_source(1,'numA','Instagram bio','instagram');$b=$m->create_source(2,'numB','Website','website');
 $ref=$m->source_list(1,'numA')[0]['ref_code'];$foreign=$m->source_list(2,'numB')[0]['ref_code'];
 rejected(fn()=>$m->source_list(1,'numB'),'cross-number read denied');
 $g=Sk_Marketing_rules::default_graph();
 $draft=$m->save_journey(1,'numA',0,'Follow-up draft',$g,false);
 rejected(fn()=>$m->save_journey(1,'numA',$draft,'Follow-up',$g,true),'worker-disabled publication denied');
 $peer='919123456789';$msg=['type'=>'text','text'=>['body'=>'Hello [TAP:'.$foreign.']']];
 ok($m->record_inbound(1,'numA',$peer,'m1',$msg),'first inbound captured');
 $lead=$m->leads(1,'numA')[0];$id=(int)$lead['id'];ok($lead['first_label']==='Direct / unknown','foreign tracking tag cannot cross tenant');
 ok(!$m->record_inbound(1,'numA',$peer,'m1',$msg),'duplicate inbound ignored');
 ok((int)$db->query('SELECT COUNT(*) AS n FROM sk_marketing_events')->row_array()['n']===1,'one event only');
 ok((int)$db->query('SELECT COUNT(*) AS n FROM sk_marketing_runs')->row_array()['n']===0,'draft did not enroll');
 putenv('TAP_MARKETING_WORKER_ENABLED=1');
 // Change trigger to any new inbound, publish a fresh version.
 $g['nodes'][0]['trigger']='inbound';
 $m->save_journey(1,'numA',$draft,'Follow-up',$g,true);
 $msg=['type'=>'text','text'=>['body'=>'Price? Book demo and buy [TAP:'.$ref.']']];
 ok($m->record_inbound(1,'numA',$peer,'m2',$msg),'second inbound captured');
 $lead=$m->leads(1,'numA')[0];ok($lead['first_label']==='Direct / unknown'&&$lead['last_label']==='Instagram bio','first touch immutable; last touch recognized');
 ok((int)$lead['score']>=65,'intent score updated with reasons');
 ok(!$m->record_inbound(1,'numA',$peer,'m2',$msg),'duplicate inbound ignored after publish');
 ok($m->run_due()['processed']===1,'hot journey worker executed');
 ok(count($m->tasks(1,'numA'))===1,'exactly one internal task');
 ok($m->run_due()['processed']===0,'re-running worker does not duplicate task');
 $task=$m->tasks(1,'numA')[0];
 $m->complete_task(2,'numB',(int)$task['id']);ok($m->tasks(1,'numA')[0]['status']==='open','cross-tenant task mutation ignored');
 $m->pause(2,'numB',$draft);ok($m->journey(1,'numA',$draft)['status']==='published','cross-tenant pause ignored');
 rejected(fn()=>$m->change_stage(2,'numB',$id,'lost'),'foreign lead mutation denied');
 rejected(fn()=>$m->save_journey(2,'numB',$draft,'Bad',$g,false),'foreign journey mutation denied');
 rejected(fn()=>$m->record_cost(2,'numB',$a,gmdate('Y-m-d'),'INR','100','fake'),'foreign source costs denied');
 rejected(fn()=>$m->record_conversion(2,'numB',$id,'bad','paid_sale','100','INR',gmdate('Y-m-d')),'foreign conversion denied');
 ok(!$m->leads(2,'numB')&&!$m->tasks(2,'numB')&&!$m->journey(2,'numB',$draft),'foreign records absent from reads');
 // Cold lead follows the delay branch and resumes only after due time.
 $peer2='919123456788';$m->record_inbound(1,'numA',$peer2,'m3',['type'=>'text','text'=>['body'=>'Hello']]);
 ok($m->run_due()['processed']===1,'delay step scheduled');
 $row=$db->query("SELECT * FROM sk_marketing_runs WHERE status='queued'")->row_array();
 ok($row&&strtotime($row['due_at'].' UTC')>time()+3500,'durable due timestamp');
 ok($m->run_due()['processed']===0,'not due yet');
 $db->query("UPDATE sk_marketing_runs SET due_at=? WHERE id=?",[gmdate('Y-m-d H:i:s',time()-1),$row['id']]);
 ok($m->run_due()['processed']===1&&count($m->tasks(1,'numA'))===2,'due run resumes exactly once');
 // Opt-out permanently suppresses, including task already generated.
 $m->record_inbound(1,'numA',$peer2,'m4',['type'=>'text','text'=>['body'=>'STOP']]);
 $leads=$m->leads(1,'numA');$cold=array_values(array_filter($leads,fn($x)=>$x['peer_phone']===$peer2))[0];
 ok((int)$cold['opted_out']===1&&(int)$cold['score']===0,'opt out suppresses score');
 ok(count(array_filter($m->tasks(1,'numA'),fn($x)=>$x['status']==='cancelled'))===1,'outstanding task cancelled');
 $m->record_inbound(1,'numA',$peer2,'m5',['type'=>'text','text'=>['body'=>'book demo']]);
 ok((int)$m->leads(1,'numA')[1]['opted_out']===1,'other messages do not restore consent');
 // Conversion uses event-time attribution and unique evidence ref.
 $today=gmdate('Y-m-d');
 $m->record_conversion(1,'numA',$id,'invoice-1','paid_sale','1200','INR',$today);
 rejected(fn()=>$m->record_conversion(1,'numA',$id,'invoice-1','paid_sale','1200','INR',$today),'duplicate conversion evidence denied');
 $d=$m->dashboard(1,'numA',$today,$today,'INR','last');
 $r=array_values(array_filter($d['rows'],fn($x)=>(int)$x['id']===$a))[0];
 ok($r['revenue']===1200.0&&$r['return_pct']===null,'known revenue, unknown cost');
 $m->record_cost(1,'numA',$a,$today,'INR','0','zero confirmed');
 $d=$m->dashboard(1,'numA',$today,$today,'INR','last');$r=array_values(array_filter($d['rows'],fn($x)=>(int)$x['id']===$a))[0];
 ok($r['cost_complete']&&$r['return_pct']===null,'explicit zero still no return denominator');
 $m->record_cost(1,'numA',$a,$today,'INR','400','actual spend');
 $d=$m->dashboard(1,'numA',$today,$today,'INR','last');$r=array_values(array_filter($d['rows'],fn($x)=>(int)$x['id']===$a))[0];
 ok($r['return_pct']===200.0&&$r['sales']===1,'verified revenue return and single sale');
 $first=$m->dashboard(1,'numA',$today,$today,'INR','first');
 ok(count(array_filter($first['rows'],fn($x)=>$x['label']==='Direct / unknown'&&$x['revenue']===1200.0))===1,'first touch conversion report');
 $m->pause(1,'numA',$draft);
 $m->record_inbound(1,'numA','919123456787','m6',['type'=>'text','text'=>['body'=>'book demo']]);
 ok($m->run_due()['processed']===0,'paused journey no new enrollment');
 rejected(fn()=>$m->record_manual(1,'numA','919123456786',$b,'manual-foreign','hello'),'manual cross-tenant source rejected');
 ok($m->record_manual(1,'numA','919123456786',$a,'receipt-123','Price? book appointment'),'manual observed enquiry captured');
 ok(!$m->record_manual(1,'numA','919123456786',$a,'receipt-123','Price? book appointment'),'manual evidence deduplicated');
 $manual=array_values(array_filter($m->leads(1,'numA'),fn($x)=>$x['peer_phone']==='919123456786'))[0];
 ok($manual['first_origin']==='manual'&&$manual['first_label']==='Instagram bio'&&(int)$manual['score']>=35,'manual source and score evidence separate');
 ok(!$m->record_manual(1,'numA','919123456785',$a,'receipt-123','hello'),'same manual evidence cannot create another lead');
 echo "Marketing MySQL: $checks checks passed\n";
} finally {
 $conn->query("DROP DATABASE `$dbname`");$conn->close();
}
