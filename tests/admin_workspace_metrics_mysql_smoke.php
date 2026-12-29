<?php
/** Isolated real MariaDB/MySQL test. Requires PHP mysqli and a disposable local loopback DB.
 * MARKETING_MYSQL_DISPOSABLE=1 MARKETING_TEST_PORT=43329 php tests/admin_workspace_metrics_mysql_smoke.php
 * Creates and drops its own random tap_test_* schema. NEVER use production credentials or server.
 */
if(PHP_SAPI!=='cli'||getenv('MARKETING_MYSQL_DISPOSABLE')!=='1')throw new RuntimeException('Explicit disposable DB opt-in required');
$port=(int)getenv('MARKETING_TEST_PORT');if($port<1024||$port>65535)throw new RuntimeException('Disposable loopback port required');
define('BASEPATH',__DIR__.'/../system/');define('APPPATH',__DIR__.'/../application/');
function log_message($l,$m){fwrite(STDERR,"$l: $m\n");}
class CI_Model{public $db;}
class ResultFixture{function __construct(private mysqli_result $result){}function row_array(){return $this->result->fetch_assoc()?:[];}}
class ReadOnlyDb{
    public $db_debug=true;public int $reads=0;
    function __construct(private mysqli $conn){}
    function query($sql,$params=[]){if(!preg_match('/^SELECT\b/i',trim($sql)))throw new LogicException('Metric attempted a non-read SQL statement');$this->reads++;
        return new ResultFixture($this->conn->execute_query($sql,$params));}
    function table_exists($table){return !!$this->query('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',[$table])->row_array();}
    function field_exists($field,$table){return !!$this->query('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?',[$table,$field])->row_array();}
}
require_once APPPATH.'models/Sk_Admin_workspace_metrics.php';
$checks=0;function ok($v,$m){global $checks;$checks++;if(!$v)throw new RuntimeException($m);}
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$conn=new mysqli('127.0.0.1','root','','',$port);$schema='tap_test_'.bin2hex(random_bytes(6));
$conn->query("CREATE DATABASE `$schema`");
try{
 $conn->select_db($schema);
 $conn->query("CREATE TABLE vendor_whatsapp_accounts (vendor_id INT,status VARCHAR(20))");
 $conn->query("INSERT INTO vendor_whatsapp_accounts VALUES(1,'active'),(1,'pending'),(1,'inactive'),(2,'active'),(2,'active')");
 $conn->query("CREATE TABLE wa_cloud_conversations (vendor_id INT,unread INT)");
 $conn->query("INSERT INTO wa_cloud_conversations VALUES(1,3),(1,1),(2,99)");
 $conn->query("CREATE TABLE wa_cloud_messages (vendor_id INT,direction VARCHAR(8),status VARCHAR(20),created_at DATETIME)");
 $today=date('Y-m-d').' 12:00:00';$old=date('Y-m-d',strtotime('-1 day')).' 12:00:00';
 foreach([[1,'in','received',$today],[1,'out','sent',$today],[1,'out','delivered',$today],[1,'out','failed',$today],[1,'out','queued',$today],[1,'out','read',$old],[2,'out','read',$today]] as $r)$conn->execute_query('INSERT INTO wa_cloud_messages VALUES(?,?,?,?)',$r);
 $conn->query("CREATE TABLE wa_cloud_campaigns (vendor_id INT,created_at DATETIME)");
 $conn->execute_query('INSERT INTO wa_cloud_campaigns VALUES(?,?),(?,?),(?,?)',[1,$today,1,$today,2,$today]);
 $conn->query("CREATE TABLE flow_campaigns (tenant_id INT,created_at DATETIME)");
 $conn->execute_query('INSERT INTO flow_campaigns VALUES(?,?),(?,?)',[1,$today,2,$today]);
 $conn->query("CREATE TABLE flow_submissions (tenant_id INT,submitted_at DATETIME,is_complete INT)");
 $conn->execute_query('INSERT INTO flow_submissions VALUES(?,?,?),(?,?,?),(?,?,?)',[1,$today,1,1,$today,0,2,$today,1]);
 $conn->query("CREATE TABLE sk_marketing_leads (vendor_id INT,first_seen_at DATETIME,stage VARCHAR(20),opted_out INT)");
 $utc=gmdate('Y-m-d H:i:s');
 $conn->execute_query('INSERT INTO sk_marketing_leads VALUES(?,?,?,?),(?,?,?,?),(?,?,?,?)',[1,$utc,'qualified',0,1,$utc,'qualified',1,2,$utc,'qualified',0]);
 $conn->query("CREATE TABLE sk_marketing_tasks (vendor_id INT,status VARCHAR(20))");
 $conn->query("INSERT INTO sk_marketing_tasks VALUES(1,'open'),(1,'complete'),(2,'open')");
 $conn->query("CREATE TABLE vendors(status VARCHAR(20),deleted_at DATETIME NULL)");
 $conn->query("INSERT INTO vendors VALUES('approved',NULL),('pending',NULL),('approved',NOW())");
 $conn->query("CREATE TABLE wa_provision_requests(status VARCHAR(20))");
 $conn->query("INSERT INTO wa_provision_requests VALUES('pending'),('pending'),('approved')");
 $conn->query("CREATE TABLE saas_daily_bills(bill_date DATE,status VARCHAR(20))");
 $conn->execute_query('INSERT INTO saas_daily_bills VALUES(?,?),(?,?)',[substr($today,0,10),'final',substr($today,0,10),'draft']);
 $conn->query("CREATE TABLE saas_ai_requests(created_at DATETIME)");
 $conn->execute_query('INSERT INTO saas_ai_requests VALUES(?),(?)',[$today,$old]);
 $db=new ReadOnlyDb($conn);$m=new Sk_Admin_workspace_metrics();$m->db=$db;
 putenv('TAP_MARKETING_HUB_ENABLED=0');
 $r=$m->snapshot(1,false);
 ok($r['scope']==='business'&&$r['accounts']===3&&$r['active_accounts']===1&&$r['pending_accounts']===1&&$r['other_accounts']===1,'scoped account statuses');
 ok($r['unread']===4,'scoped unread');
 ok($r['outbound_today']===2&&$r['inbound_today']===1,'outbound counts only sent statuses today, inbound scope');
 ok($r['broadcast_month']===2&&$r['flow_campaign_month']===1&&$r['flow_submissions_month']===1,'scoped campaign and Flow data');
 ok($r['leads_month']===null&&$r['open_tasks']===null&&!$r['hub_enabled'],'disabled hub does not fabricate zeros');
 ok($r['vendors_total']===null&&$r['vendor_requests']===null&&$r['billing_days_month']===null,'tenant cannot see platform metrics');
 $p=$m->snapshot(null,true);
 ok($p['scope']==='platform'&&$p['accounts']===5&&$p['active_accounts']===3&&$p['unread']===103,'authorized platform aggregate');
 ok($p['vendors_total']===2&&$p['vendors_approved']===1&&$p['vendors_pending']===1,'platform vendors excluding deleted');
 ok($p['vendor_requests']===2&&$p['billing_days_month']===1&&$p['usage_requests_today']===1,'platform-only operations counts');
 ok(!$p['refunds_available'],'missing refund schema unavailable');
 ok($p['leads_month']===null,'platform does not pull business lead counters');
 $n=$db->reads;$u=$m->snapshot(null,false);ok($u['scope']==='unassigned'&&$db->reads===$n,'unassigned scope performs zero DB reads');
 $forced=$m->snapshot(1,true);ok($forced['unread']===4&&$forced['vendor_requests']===null,'positive tenant scope overrides erroneous platform boolean');
 $zero=$m->snapshot(99,false);ok($zero['accounts']===0&&$zero['unread']===0,'verified empty tenant produces real zero');
 putenv('TAP_MARKETING_HUB_ENABLED=1');
 $r=$m->snapshot(1,false,true);
 ok($r['leads_month']===2&&$r['qualified_leads']===1&&$r['open_tasks']===1,'enabled hub uses scoped facts and excludes opted-out qualified');
 ok($m->snapshot(1,false,false)['leads_month']===null,'staff lacking Marketing Hub access sees no lead data');
 $conn->query('ALTER TABLE wa_cloud_messages DROP COLUMN vendor_id');
 $r=$m->snapshot(1,false);ok($r['outbound_today']===null&&$r['inbound_today']===null,'missing scope column never falls back globally');
 $conn->query('DROP TABLE flow_submissions');
 ok($m->snapshot(1,false)['flow_submissions_month']===null,'missing data table unavailable');
 $conn->query('CREATE TABLE payments(status VARCHAR(20),amount DECIMAL(10,2),created_at DATETIME)');
 ok($m->snapshot(null,true)['refunds_available'],'refund schema readiness distinguished');
 ok($db->db_debug===true,'debug behavior restored after read-only metric calls');
 echo "Admin workspace MariaDB: $checks checks passed\n";
}finally{$conn->query("DROP DATABASE `$schema`");$conn->close();}
