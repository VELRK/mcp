<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH.'libraries/Sk_Marketing_rules.php';

/** One scope per operation: never permit a zero tenant or an unowned sending number. */
class Sk_Marketing_hub_model extends CI_Model {
    private $schemaReady=null;
    private const TABLES=['sk_marketing_sources','sk_marketing_leads','sk_marketing_events','sk_marketing_journeys',
        'sk_marketing_runs','sk_marketing_tasks','sk_marketing_conversions','sk_marketing_costs'];

    public function ready(): bool {
        if (!Sk_Marketing_rules::flag('TAP_MARKETING_HUB_ENABLED')) return false;
        if ($this->schemaReady===null) {
            $this->schemaReady=true;
            foreach (self::TABLES as $table) if (!$this->db->table_exists($table)) { $this->schemaReady=false; break; }
        }
        return $this->schemaReady;
    }
    public function accounts(int $vendor): array {
        if ($vendor<1 || !$this->db->table_exists('vendor_whatsapp_accounts')) return [];
        return $this->all("SELECT phone_number_id, display_phone FROM vendor_whatsapp_accounts WHERE vendor_id=? AND status='active' ORDER BY is_default DESC,id",[$vendor]);
    }
    public function owns(int $vendor,string $number): bool {
        if ($vendor<1 || $number==='' || strlen($number)>128 || !$this->db->table_exists('vendor_whatsapp_accounts')) return false;
        return (bool)$this->one("SELECT id FROM vendor_whatsapp_accounts WHERE vendor_id=? AND phone_number_id=? AND status='active'",[$vendor,$number]);
    }
    private function scope(int $v,string $p): void {
        if (!$this->ready() || !$this->owns($v,$p)) throw new InvalidArgumentException('Select an active WhatsApp number in your business workspace.');
    }
    private function query(string $sql,array $params=[]) {
        $debug=$this->db->db_debug;
        $this->db->db_debug=false;
        try { $q=$this->db->query($sql,$params); }
        finally { $this->db->db_debug=$debug; }
        if ($q===false) throw new RuntimeException('Marketing database request failed.');
        return $q;
    }
    private function one(string $sql,array $params=[]): array {
        return $this->query($sql,$params)->row_array() ?: [];
    }
    private function all(string $sql,array $params=[]): array {
        return $this->query($sql,$params)->result_array();
    }
    private function transaction(callable $fn) {
        $debug=$this->db->db_debug;
        $this->db->db_debug=false;
        $started=false;
        try {
            if (method_exists($this->db,'trans_active') && $this->db->trans_active()) throw new RuntimeException('Cannot nest optional marketing transaction.');
            if (!$this->db->trans_begin()) throw new RuntimeException('Unable to start marketing transaction.');
            $started=true;
            $result=$fn();
            if (!$this->db->trans_status() || !$this->db->trans_commit()) throw new RuntimeException('Marketing transaction failed.');
            $started=false;
            return $result;
        } catch (Throwable $e) {
            if ($started) $this->db->trans_rollback();
            throw $e;
        } finally {
            $this->db->db_debug=$debug;
        }
    }
    private function now(): string { return gmdate('Y-m-d H:i:s'); }
    private function clean(string $v,int $max): string {
        $v=trim($v);
        if ($v==='' || strlen($v)>$max || preg_match('/[\x00-\x1F\x7F]/',$v)) throw new InvalidArgumentException('Invalid text length or characters.');
        return $v;
    }

    public function source_list(int $v,string $p): array {
        $this->scope($v,$p);
        return $this->all('SELECT * FROM sk_marketing_sources WHERE vendor_id=? AND phone_number_id=? ORDER BY id DESC LIMIT 500',[$v,$p]);
    }
    public function create_source(int $v,string $p,string $label,string $channel): int {
        $this->scope($v,$p);
        $label=$this->clean($label,160);
        if (!in_array($channel,Sk_Marketing_rules::CHANNELS,true)) throw new InvalidArgumentException('Unknown channel.');
        $code=bin2hex(random_bytes(12));
        $this->query('INSERT INTO sk_marketing_sources(vendor_id,phone_number_id,source_key,label,channel,ref_code,created_at) VALUES(?,?,?,?,?,?,?)',
            [$v,$p,'link_'.$code,$label,$channel,$code,$this->now()]);
        return (int)$this->db->insert_id();
    }
    private function system_source(int $v,string $p,array $s): int {
        $this->query('INSERT INTO sk_marketing_sources(vendor_id,phone_number_id,source_key,label,channel,provider_ref,created_at)
            VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)',
            [$v,$p,$s['key'],substr($s['label'],0,160),$s['channel'],$s['provider_ref']??null,$this->now()]);
        return (int)$this->db->insert_id();
    }
    private function attribution(int $v,string $p,string $body,array $msg): array {
        // Provider-signed referral takes precedence over customer-supplied reference text.
        $ref=Sk_Marketing_rules::referral($msg);
        if ($ref) return [$this->system_source($v,$p,$ref),true];
        $code=Sk_Marketing_rules::reference($body);
        if ($code) {
            $row=$this->one('SELECT id FROM sk_marketing_sources WHERE vendor_id=? AND phone_number_id=? AND ref_code=?',[$v,$p,$code]);
            if ($row) return [(int)$row['id'],true];
        }
        return [$this->system_source($v,$p,['key'=>'direct','label'=>'Direct / unknown','channel'=>'direct']),false];
    }

    /** Called only inside signature-verified inbound webhook; safe on retries and duplicate echoes. */
    public function record_inbound(int $v,string $p,string $peer,string $wamid,array $msg): bool {
        $phone=Sk_Marketing_rules::digits($peer);
        if (!$phone || $wamid==='' || strlen($wamid)>512 || !$this->ready() || !$this->owns($v,$p)) return false;
        $body=$msg['text']['body']??'';
        if (!is_string($body)) $body='';
        $flowRaw=$msg['interactive']['nfm_reply']['response_json']??null;
        $flow=is_string($flowRaw) && is_array(json_decode($flowRaw,true)) && json_decode($flowRaw,true)!==[];
        $order=($msg['type']??'')==='order' && !empty($msg['order']['product_items']);
        return $this->record_event($v,$p,$phone,'provider',$wamid,$body,$msg,$flow,$order,null);
    }
    /** Explicit staff-attested inbound enquiry only. No provider metadata or raw message is stored. */
    public function record_manual(int $v,string $p,string $peer,int $source,string $reference,string $body): bool {
        $this->scope($v,$p);
        $phone=Sk_Marketing_rules::digits($peer);$reference=$this->clean($reference,120);
        if (!$phone || strlen($body)>3000) throw new InvalidArgumentException('Enter a real international phone number and at most 3,000 bytes of enquiry text.');
        if ($source>0) {
            $observed=$this->one('SELECT id,channel FROM sk_marketing_sources WHERE id=? AND vendor_id=? AND phone_number_id=?',[$source,$v,$p]);
            if (!$observed) throw new InvalidArgumentException('Source not in this workspace.');
            if ($observed['channel']==='direct') $source=0;
        }
        return $this->record_event($v,$p,$phone,'manual',$reference,$body,[],false,false,max(0,$source));
    }
    private function record_event(int $v,string $p,string $phone,string $origin,string $evidence,string $body,array $msg,
                                  bool $flow,bool $order,?int $manualSource): bool {
        $bits=Sk_Marketing_rules::signals($body,$flow,$order);
        $key=hash('sha256',$origin.':'.$evidence);
        return $this->transaction(function() use($v,$p,$phone,$body,$msg,$flow,$bits,$key,$origin,$manualSource) {
            $now=$this->now();
            if ($this->one('SELECT id FROM sk_marketing_events WHERE vendor_id=? AND phone_number_id=? AND event_key=?',[$v,$p,$key])) return false;
            if ($origin==='manual') {
                $attributed=$manualSource>0;
                $source=$attributed?$manualSource:$this->system_source($v,$p,['key'=>'direct','label'=>'Direct / unknown','channel'=>'direct']);
            } else {
                [$source,$attributed]=$this->attribution($v,$p,$body,$msg);
            }
            $this->query('INSERT INTO sk_marketing_leads(vendor_id,phone_number_id,peer_phone,first_source_id,last_source_id,
                first_origin,last_origin,first_seen_at,last_seen_at,last_attributed_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)',[$v,$p,$phone,$source,$source,$origin,$origin,$now,$now,$attributed?$now:null,$now]);
            $lead=$this->one('SELECT * FROM sk_marketing_leads WHERE vendor_id=? AND phone_number_id=? AND peer_phone=? FOR UPDATE',[$v,$p,$phone]);
            $id=(int)$lead['id'];
            // Lead lock serializes score and enrollment; event key additionally enforces evidence dedupe.
            if ($this->one('SELECT id FROM sk_marketing_events WHERE vendor_id=? AND phone_number_id=? AND event_key=?',[$v,$p,$key])) return false;
            $prior=$this->one('SELECT id FROM sk_marketing_events WHERE vendor_id=? AND phone_number_id=? AND lead_id=? LIMIT 1',[$v,$p,$id]);
            $mask=((int)$lead['signal_mask'])|$bits|($prior?Sk_Marketing_rules::REPEAT:0);
            $opted=(bool)$lead['opted_out']||($bits & Sk_Marketing_rules::OPT_OUT)!==0;
            $score=Sk_Marketing_rules::score($mask,$opted)['score'];
            $this->query('INSERT INTO sk_marketing_events(vendor_id,phone_number_id,lead_id,source_id,event_key,signal_mask,event_origin,happened_at)
                VALUES(?,?,?,?,?,?,?,?)',[$v,$p,$id,$source,$key,$bits,$origin,$now]);
            $this->query('UPDATE sk_marketing_leads SET last_source_id=?,last_origin=?,last_attributed_at=?,last_seen_at=?,updated_at=?,
                score=?,signal_mask=?,opted_out=? WHERE id=? AND vendor_id=? AND phone_number_id=?',
                [$attributed?$source:(int)$lead['last_source_id'],$attributed?$origin:$lead['last_origin'],
                 $attributed?$now:$lead['last_attributed_at'],$now,$now,$score,$mask,(int)$opted,$id,$v,$p]);
            if ($opted) {
                $this->stop_lead($v,$p,$id,$now);
            } elseif (!in_array($lead['stage'],['converted','lost'],true)) {
                $this->enroll($v,$p,$id,!$prior,$flow,$now);
            }
            return true;
        });
    }
    private function stop_lead(int $v,string $p,int $id,string $now): void {
        $this->query("UPDATE sk_marketing_runs SET status='stopped',updated_at=? WHERE vendor_id=? AND phone_number_id=? AND lead_id=? AND status='queued'",[$now,$v,$p,$id]);
        $this->query("UPDATE sk_marketing_tasks SET status='cancelled' WHERE vendor_id=? AND phone_number_id=? AND lead_id=? AND status='open'",[$v,$p,$id]);
    }
    private function enroll(int $v,string $p,int $lead,bool $new,bool $flow,string $now): void {
        if (!Sk_Marketing_rules::flag('TAP_MARKETING_WORKER_ENABLED')) return;
        $rows=$this->all("SELECT id,version,graph_json FROM sk_marketing_journeys WHERE vendor_id=? AND phone_number_id=? AND status='published' ORDER BY id LIMIT 20",[$v,$p]);
        foreach($rows as $r) {
            $graph=Sk_Marketing_rules::validate_graph(json_decode($r['graph_json'],true));
            $trigger=Sk_Marketing_rules::node($graph,$graph['start'])['trigger'];
            if (($trigger==='new_lead'&&!$new)||($trigger==='flow_submitted'&&!$flow)) continue;
            $this->query("INSERT INTO sk_marketing_runs(vendor_id,phone_number_id,journey_id,journey_version,lead_id,graph_json,current_node,due_at,created_at,updated_at)
                VALUES(?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id",
                [$v,$p,$r['id'],$r['version'],$lead,$r['graph_json'],$graph['start'],$now,$now,$now]);
        }
    }

    public function leads(int $v,string $p,?string $stage=null,int $page=1): array {
        $this->scope($v,$p); $page=max(1,min(10000,$page)); $offset=($page-1)*50;
        $where='l.vendor_id=? AND l.phone_number_id=?'; $params=[$v,$p];
        if ($stage && in_array($stage,Sk_Marketing_rules::STAGES,true)) { $where.=' AND l.stage=?';$params[]=$stage; }
        return $this->all("SELECT l.*, f.label AS first_label, s.label AS last_label FROM sk_marketing_leads l
          LEFT JOIN sk_marketing_sources f ON f.id=l.first_source_id AND f.vendor_id=l.vendor_id AND f.phone_number_id=l.phone_number_id
          LEFT JOIN sk_marketing_sources s ON s.id=l.last_source_id AND s.vendor_id=l.vendor_id AND s.phone_number_id=l.phone_number_id
          WHERE $where ORDER BY l.opted_out ASC,l.score DESC,l.last_seen_at DESC LIMIT 50 OFFSET $offset",$params);
    }
    private function lock_lead(int $v,string $p,int $id): array {
        $r=$this->one('SELECT * FROM sk_marketing_leads WHERE id=? AND vendor_id=? AND phone_number_id=? FOR UPDATE',[$id,$v,$p]);
        if (!$r) throw new InvalidArgumentException('Lead not found in this workspace.');
        return $r;
    }
    public function change_stage(int $v,string $p,int $id,string $stage): void {
        $this->scope($v,$p);
        if (!in_array($stage,Sk_Marketing_rules::STAGES,true)) throw new InvalidArgumentException('Invalid stage.');
        $this->transaction(function() use($v,$p,$id,$stage) {
            $lead=$this->lock_lead($v,$p,$id);
            if ($lead['opted_out'] && !in_array($stage,['lost','converted'],true)) throw new InvalidArgumentException('Opted-out lead cannot be reactivated.');
            $this->query('UPDATE sk_marketing_leads SET stage=?,updated_at=? WHERE id=? AND vendor_id=? AND phone_number_id=?',[$stage,$this->now(),$id,$v,$p]);
            if (in_array($stage,['converted','lost'],true)) $this->stop_lead($v,$p,$id,$this->now());
        });
    }
    public function suppress(int $v,string $p,int $id): void {
        $this->scope($v,$p);
        $this->transaction(function() use($v,$p,$id) {
            $this->lock_lead($v,$p,$id);
            $now=$this->now();
            $this->query('UPDATE sk_marketing_leads SET opted_out=1,score=0,updated_at=? WHERE id=? AND vendor_id=? AND phone_number_id=?',[$now,$id,$v,$p]);
            $this->stop_lead($v,$p,$id,$now);
        });
    }
    public function tasks(int $v,string $p): array {
        $this->scope($v,$p);
        return $this->all("SELECT t.*,l.peer_phone,l.score,l.opted_out,l.stage FROM sk_marketing_tasks t
            JOIN sk_marketing_leads l ON l.id=t.lead_id AND l.vendor_id=t.vendor_id AND l.phone_number_id=t.phone_number_id
            WHERE t.vendor_id=? AND t.phone_number_id=? ORDER BY FIELD(t.status,'open','complete','cancelled'),t.id DESC LIMIT 100",[$v,$p]);
    }
    public function complete_task(int $v,string $p,int $id): void {
        $this->scope($v,$p);
        $this->query("UPDATE sk_marketing_tasks SET status='complete',completed_at=? WHERE id=? AND vendor_id=? AND phone_number_id=? AND status='open'",[$this->now(),$id,$v,$p]);
    }
    public function journey_list(int $v,string $p): array {
        $this->scope($v,$p);
        return $this->all("SELECT j.*, (SELECT COUNT(*) FROM sk_marketing_runs r WHERE r.vendor_id=j.vendor_id AND r.phone_number_id=j.phone_number_id AND r.journey_id=j.id) AS run_count,
            (SELECT COUNT(*) FROM sk_marketing_runs r WHERE r.vendor_id=j.vendor_id AND r.phone_number_id=j.phone_number_id AND r.journey_id=j.id AND r.status='failed') AS failed_count
            FROM sk_marketing_journeys j WHERE j.vendor_id=? AND j.phone_number_id=? ORDER BY j.id DESC LIMIT 100",[$v,$p]);
    }
    public function journey(int $v,string $p,int $id): array {
        $this->scope($v,$p);
        if ($id===0) return ['id'=>0,'name'=>'New lead follow-up','status'=>'draft','graph_json'=>json_encode(Sk_Marketing_rules::default_graph())];
        return $this->one('SELECT * FROM sk_marketing_journeys WHERE id=? AND vendor_id=? AND phone_number_id=?',[$id,$v,$p]);
    }
    public function save_journey(int $v,string $p,int $id,string $name,array $raw,bool $publish): int {
        $this->scope($v,$p);
        $name=$this->clean($name,120);
        $graph=Sk_Marketing_rules::validate_graph($raw);
        if ($publish&&!Sk_Marketing_rules::flag('TAP_MARKETING_WORKER_ENABLED')) throw new InvalidArgumentException('Worker is disabled; save a draft first.');
        $json=json_encode($graph,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        return $this->transaction(function() use($v,$p,$id,$name,$json,$publish) {
            // Serialize publish capacity checks per account.
            $this->one("SELECT id FROM vendor_whatsapp_accounts WHERE vendor_id=? AND phone_number_id=? AND status='active' FOR UPDATE",[$v,$p]);
            if ($publish) {
                $n=$this->one("SELECT COUNT(*) AS n FROM sk_marketing_journeys WHERE vendor_id=? AND phone_number_id=? AND status='published'",[$v,$p]);
                if ((int)$n['n']>=20) throw new InvalidArgumentException('Maximum 20 published journeys per number.');
            }
            $now=$this->now();$status=$publish?'published':'draft';
            if ($id>0) {
                $current=$this->one('SELECT status FROM sk_marketing_journeys WHERE id=? AND vendor_id=? AND phone_number_id=? FOR UPDATE',[$id,$v,$p]);
                if (!$current || $current['status']==='published') throw new InvalidArgumentException('Pause a published journey before editing.');
                $this->query('UPDATE sk_marketing_journeys SET name=?,graph_json=?,version=version+1,status=?,updated_at=? WHERE id=? AND vendor_id=? AND phone_number_id=?',[$name,$json,$status,$now,$id,$v,$p]);
                return $id;
            }
            $this->query('INSERT INTO sk_marketing_journeys(vendor_id,phone_number_id,name,graph_json,status,created_at,updated_at) VALUES(?,?,?,?,?,?,?)',[$v,$p,$name,$json,$status,$now,$now]);
            return (int)$this->db->insert_id();
        });
    }
    public function pause(int $v,string $p,int $id): void {
        $this->scope($v,$p);
        // Worker rechecks journey status in the run transaction before every action.
        $this->query("UPDATE sk_marketing_journeys SET status='paused',updated_at=? WHERE id=? AND vendor_id=? AND phone_number_id=? AND status='published'",[$this->now(),$id,$v,$p]);
    }

    /** Worker is CLI-only and opt-in. Locks one lead then one run, same order as inbound/opt-out. */
    public function run_due(int $limit=50): array {
        if (!$this->ready() || !Sk_Marketing_rules::flag('TAP_MARKETING_WORKER_ENABLED')) return ['enabled'=>false,'processed'=>0,'errors'=>0];
        $limit=max(1,min(200,$limit));
        $candidates=$this->all("SELECT id,vendor_id,phone_number_id,lead_id FROM sk_marketing_runs WHERE status='queued' AND due_at<=? ORDER BY due_at,id LIMIT $limit",[$this->now()]);
        $processed=0;$errors=0;
        foreach($candidates as $c) {
            try {
                $done=$this->transaction(function() use($c) {
                    $v=(int)$c['vendor_id'];$p=$c['phone_number_id'];$id=(int)$c['id'];
                    $lead=$this->lock_lead($v,$p,(int)$c['lead_id']);
                    $run=$this->one("SELECT * FROM sk_marketing_runs WHERE id=? AND vendor_id=? AND phone_number_id=? AND status='queued' AND due_at<=? FOR UPDATE",[$id,$v,$p,$this->now()]);
                    if (!$run) return false;
                    $journey=$this->one('SELECT status,version FROM sk_marketing_journeys WHERE id=? AND vendor_id=? AND phone_number_id=? FOR UPDATE',[$run['journey_id'],$v,$p]);
                    $now=$this->now();
                    if (!$this->owns($v,$p)||$lead['opted_out']||in_array($lead['stage'],['converted','lost'],true)||
                        !$journey||$journey['status']!=='published'||(int)$journey['version']!==(int)$run['journey_version']) {
                        $this->query("UPDATE sk_marketing_runs SET status='stopped',updated_at=? WHERE id=? AND vendor_id=? AND phone_number_id=?",[$now,$id,$v,$p]);
                        return true;
                    }
                    $graph=Sk_Marketing_rules::validate_graph(json_decode($run['graph_json'],true));
                    // Traverse immediate steps in one transaction; wait nodes schedule the next durable step.
                    $nodeId=$run['current_node']; $due=$now; $status='queued';
                    for($i=0;$i<count($graph['nodes']);$i++) {
                        $node=Sk_Marketing_rules::node($graph,$nodeId);
                        $step=Sk_Marketing_rules::plan($node,(int)$lead['score']);
                        if ($step['action']==='task') {
                            $this->query("INSERT INTO sk_marketing_tasks(vendor_id,phone_number_id,lead_id,run_id,node_key,title,created_at)
                                VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id",[$v,$p,$lead['id'],$id,$nodeId,$step['title'],$now]);
                        } elseif ($step['action']==='stage') {
                            $this->query('UPDATE sk_marketing_leads SET stage=?,updated_at=? WHERE id=? AND vendor_id=? AND phone_number_id=?',[$step['stage'],$now,$lead['id'],$v,$p]);
                        } elseif ($step['action']==='end') {
                            $status='complete'; break;
                        }
                        $nodeId=$step['next'];
                        if ($step['delay']>0) { $due=gmdate('Y-m-d H:i:s',time()+60*$step['delay']); break; }
                    }
                    $this->query('UPDATE sk_marketing_runs SET current_node=?,due_at=?,status=?,updated_at=?,attempts=0 WHERE id=? AND vendor_id=? AND phone_number_id=?',
                        [$nodeId,$due,$status,$now,$id,$v,$p]);
                    return true;
                });
                if($done) $processed++;
            } catch(Throwable $e) {
                $errors++;
                log_message('error','Marketing worker transaction failed for run #'.(int)$c['id']);
                // A failed transaction never sends a message or partly advances a run.
                // Back off poison runs so they cannot permanently starve the queue.
                try {
                    $this->query("UPDATE sk_marketing_runs SET status=CASE WHEN attempts>=4 THEN 'failed' ELSE 'queued' END,attempts=attempts+1,due_at=? WHERE id=? AND vendor_id=? AND phone_number_id=? AND status='queued' AND due_at<=?",
                        [gmdate('Y-m-d H:i:s',time()+300),$c['id'],$c['vendor_id'],$c['phone_number_id'],$this->now()]);
                } catch(Throwable $ignored) {}
            }
        }
        return ['enabled'=>true,'processed'=>$processed,'errors'=>$errors];
    }

    public function record_conversion(int $v,string $p,int $id,string $ref,string $kind,string $amount,string $currency,string $date): void {
        $this->scope($v,$p);$ref=$this->clean($ref,120);
        if (!in_array($kind,['qualified','booking','paid_sale'],true)||!Sk_Marketing_rules::currency($currency)||
            Sk_Marketing_rules::amount($amount)===null||!Sk_Marketing_rules::date_value($date)||$date>gmdate('Y-m-d')||
            ($kind!=='paid_sale'&&(float)$amount!==0.0)) throw new InvalidArgumentException('Enter a valid event, actual amount, currency and date. Non-sale events have zero revenue.');
        $this->transaction(function() use($v,$p,$id,$ref,$kind,$amount,$currency,$date) {
            $lead=$this->lock_lead($v,$p,$id);
            if ($date<substr($lead['first_seen_at'],0,10)) throw new InvalidArgumentException('Conversion cannot predate tracked lead.');
            $when=$date.' '.($date===gmdate('Y-m-d')?gmdate('H:i:s'):'23:59:59');
            // Last attributed source on or before the conversion date; never retroactively assign a future touch.
            $touch=$this->one("SELECT e.source_id FROM sk_marketing_events e JOIN sk_marketing_sources s
                ON s.id=e.source_id AND s.vendor_id=e.vendor_id AND s.phone_number_id=e.phone_number_id
                WHERE e.vendor_id=? AND e.phone_number_id=? AND e.lead_id=? AND e.happened_at<=? AND s.channel<>'direct'
                ORDER BY e.happened_at DESC,e.id DESC LIMIT 1",[$v,$p,$id,$when]);
            $last=(int)($touch['source_id']??$lead['first_source_id']);
            if ($this->one('SELECT id FROM sk_marketing_conversions WHERE vendor_id=? AND conversion_ref=?',[$v,$ref]))
                throw new InvalidArgumentException('This conversion reference has already been recorded.');
            $this->query('INSERT INTO sk_marketing_conversions(vendor_id,phone_number_id,lead_id,first_source_id,last_source_id,
                conversion_ref,kind,amount,currency,happened_at,recorded_at) VALUES(?,?,?,?,?,?,?,?,?,?,?)',
                [$v,$p,$id,$lead['first_source_id'],$last,$ref,$kind,$amount,Sk_Marketing_rules::currency($currency),$when,$this->now()]);
            if ($kind==='paid_sale') {
                $this->query("UPDATE sk_marketing_leads SET stage='converted',updated_at=? WHERE id=? AND vendor_id=? AND phone_number_id=?",[$this->now(),$id,$v,$p]);
                $this->stop_lead($v,$p,$id,$this->now());
            }
        });
    }
    public function record_cost(int $v,string $p,int $source,string $date,string $currency,string $amount,string $ref): void {
        $this->scope($v,$p);$ref=$this->clean($ref,120);
        if (!Sk_Marketing_rules::date_value($date)||$date>gmdate('Y-m-d')||!Sk_Marketing_rules::currency($currency)||Sk_Marketing_rules::amount($amount)===null)
            throw new InvalidArgumentException('Enter actual daily campaign cost and supporting reference.');
        if (!$this->one('SELECT id FROM sk_marketing_sources WHERE id=? AND vendor_id=? AND phone_number_id=?',[$source,$v,$p]))
            throw new InvalidArgumentException('Source is not in this workspace.');
        $this->query('INSERT INTO sk_marketing_costs(vendor_id,phone_number_id,source_id,cost_date,currency,amount,evidence_ref,updated_at)
            VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE amount=VALUES(amount),evidence_ref=VALUES(evidence_ref),updated_at=VALUES(updated_at)',
            [$v,$p,$source,$date,Sk_Marketing_rules::currency($currency),$amount,$ref,$this->now()]);
    }
    public function conversions(int $v,string $p): array {
        $this->scope($v,$p);
        return $this->all('SELECT c.*,l.peer_phone FROM sk_marketing_conversions c JOIN sk_marketing_leads l
            ON l.id=c.lead_id AND l.vendor_id=c.vendor_id AND l.phone_number_id=c.phone_number_id
            WHERE c.vendor_id=? AND c.phone_number_id=? ORDER BY c.id DESC LIMIT 100',[$v,$p]);
    }
    public function costs(int $v,string $p): array {
        $this->scope($v,$p);
        return $this->all('SELECT c.*,s.label FROM sk_marketing_costs c JOIN sk_marketing_sources s
            ON s.id=c.source_id AND s.vendor_id=c.vendor_id AND s.phone_number_id=c.phone_number_id
            WHERE c.vendor_id=? AND c.phone_number_id=? ORDER BY c.cost_date DESC,c.id DESC LIMIT 100',[$v,$p]);
    }
    public function dashboard(int $v,string $p,string $from,string $to,string $currency,string $attribution): array {
        $this->scope($v,$p);
        $start=Sk_Marketing_rules::date_value($from);$end=Sk_Marketing_rules::date_value($to);
        $currency=Sk_Marketing_rules::currency($currency);
        if (!$start||!$end||$end<$start||$end>gmdate('Y-m-d')||!$currency) throw new InvalidArgumentException('Invalid reporting period or currency.');
        $days=(int)((strtotime($end.' UTC')-strtotime($start.' UTC'))/86400)+1;
        if($days>366) throw new InvalidArgumentException('Maximum report period is 366 days.');
        // Acquisition counts use stable first-touch cohorts; conversion rows use the selected event-time attribution.
        // Sales attribution is immutable at event capture; later messages cannot reassign past revenue.
        $col=$attribution==='last'?'last_source_id':'first_source_id';
        $fromTime=$start.' 00:00:00';$toTime=$end.' 23:59:59';
        $sources=$this->all('SELECT id,label,channel FROM sk_marketing_sources WHERE vendor_id=? AND phone_number_id=?',[$v,$p]);
        $leadRows=$this->all("SELECT first_source_id AS source_id,COUNT(*) AS leads,SUM(score>=65 AND opted_out=0) AS hot
            FROM sk_marketing_leads WHERE vendor_id=? AND phone_number_id=? AND first_seen_at BETWEEN ? AND ? GROUP BY first_source_id",[$v,$p,$fromTime,$toTime]);
        $sales=$this->all("SELECT $col AS source_id,COUNT(*) AS conversions,SUM(kind='booking') AS bookings,
            SUM(kind='paid_sale') AS sales,SUM(CASE WHEN kind='paid_sale' THEN amount ELSE 0 END) AS revenue
            FROM sk_marketing_conversions WHERE vendor_id=? AND phone_number_id=? AND currency=? AND happened_at BETWEEN ? AND ? GROUP BY $col",
            [$v,$p,$currency,$fromTime,$toTime]);
        $costs=$this->all('SELECT source_id,SUM(amount) AS total,COUNT(*) AS covered_days FROM sk_marketing_costs
            WHERE vendor_id=? AND phone_number_id=? AND currency=? AND cost_date BETWEEN ? AND ? GROUP BY source_id',[$v,$p,$currency,$start,$end]);
        $index=static function($rows){$out=[];foreach($rows as $r)$out[$r['source_id']]=$r;return $out;};
        $L=$index($leadRows);$S=$index($sales);$C=$index($costs);
        $rows=[];$tot=['leads'=>0,'hot'=>0,'conversions'=>0,'bookings'=>0,'sales'=>0,'revenue'=>0.0,'reported_cost'=>0.0];
        $complete=true;
        foreach($sources as $s) {
            $id=$s['id'];if(!isset($L[$id])&&!isset($S[$id])&&!isset($C[$id])) continue;
            $row=$s+['leads'=>(int)($L[$id]['leads']??0),'hot'=>(int)($L[$id]['hot']??0),
                'conversions'=>(int)($S[$id]['conversions']??0),'bookings'=>(int)($S[$id]['bookings']??0),
                'sales'=>(int)($S[$id]['sales']??0),'revenue'=>(float)($S[$id]['revenue']??0),
                'reported_cost'=>(float)($C[$id]['total']??0),'covered_days'=>(int)($C[$id]['covered_days']??0)];
            $covered=$row['covered_days']===$days;
            $row['cost_complete']=$covered;
            $row+=Sk_Marketing_rules::roi($row['revenue'],$covered?$row['reported_cost']:null,$row['leads'],$row['conversions']);
            $complete=$complete&&$covered;
            foreach($tot as $k=>$val)$tot[$k]+=$row[$k];
            $rows[]=$row;
        }
        $tot['cost_complete']=$complete&&count($rows)>0;
        $tot+=Sk_Marketing_rules::roi($tot['revenue'],$tot['cost_complete']?$tot['reported_cost']:null,$tot['leads'],$tot['conversions']);
        return ['rows'=>$rows,'totals'=>$tot,'days'=>$days];
    }
}
