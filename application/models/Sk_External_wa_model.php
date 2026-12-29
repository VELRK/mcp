<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH.'libraries/Sk_External_wa_rules.php';

/** Strict tenant/account/integration boundary. No legacy user lookup or implicit account fallback. */
class Sk_External_wa_model extends CI_Model {
    private ?bool $schemaReady=null;
    private const TABLES=['integrations','credentials','template_grants','contacts','consents','consent_events','media','campaigns','messages','outbox','rate','signing_keys','nonces'];
    public function ready(): bool {
        if($this->schemaReady!==null)return $this->schemaReady;
        $this->schemaReady=false;
        $debug=$this->db->db_debug;$this->db->db_debug=false;
        try{foreach(self::TABLES as $t)if(!$this->db->table_exists('sk_extwa_'.$t))return false;
        // Do not send without strict tenant/sender inbox scope, including opt-out checking.
        foreach([
            'vendors'=>['id','status','deleted_at'],
            'vendor_whatsapp_accounts'=>['id','vendor_id','status','phone_number_id','waba_id','access_token','token_expires'],
            'wa_cloud_templates'=>['id','vendor_id','name','language','status','category','meta_id','meta_payload','body_text'],
            'wa_cloud_conversations'=>['id','vendor_id','phone_number_id','phone','name','unread','created_at','updated_at','last_at','last_direction','last_message'],
            'wa_cloud_messages'=>['id','conversation_id','vendor_id','phone_number_id','wamid','body','direction','type','status','created_at','template_name']
        ] as $table=>$cols){
            if(!$this->db->table_exists($table))return false;
            foreach($cols as $col)if(!$this->db->field_exists($col,$table))return false;
        }
        return $this->schemaReady=true;}catch(Throwable $e){return false;}finally{$this->db->db_debug=$debug;}
    }
    private function require_ready(): void {if(!$this->ready())Sk_External_wa_rules::fail('api_schema_not_ready',503);}
    private function q(string $sql,array $args=[]){
        $debug=$this->db->db_debug;$this->db->db_debug=false;
        try{$r=$this->db->query($sql,$args);}finally{$this->db->db_debug=$debug;}
        if($r===false)throw new RuntimeException('External WhatsApp database operation failed');return $r;
    }
    private function one(string $sql,array $a=[]): array{return $this->q($sql,$a)->row_array()?:[];}
    private function all(string $sql,array $a=[]): array{return $this->q($sql,$a)->result_array();}
    private function tx(callable $fn){
        $debug=$this->db->db_debug;$this->db->db_debug=false;$started=false;
        try{
            if(method_exists($this->db,'trans_active')&&$this->db->trans_active())throw new RuntimeException('Nested external API transaction forbidden');
            if(!$this->db->trans_begin())throw new RuntimeException('Transaction unavailable');$started=true;
            $r=$fn();if(!$this->db->trans_status()||!$this->db->trans_commit())throw new RuntimeException('Transaction failed');$started=false;return $r;
        }catch(Throwable $e){if($started)$this->db->trans_rollback();throw $e;}
        finally{$this->db->db_debug=$debug;}
    }
    private function now(): string{return Sk_External_wa_rules::now();}
    private function id(string $kind): string{return Sk_External_wa_rules::opaque($kind);}
    private function account(int $v,int $id,bool $lock=false): array {
        if($v<1||$id<1)Sk_External_wa_rules::fail('sender_unavailable',403);
        $r=$this->one("SELECT a.id,a.vendor_id,a.phone_number_id,a.waba_id,a.access_token,a.token_expires
            FROM vendor_whatsapp_accounts a JOIN vendors v ON v.id=a.vendor_id
            WHERE a.id=? AND a.vendor_id=? AND a.status='active' AND v.status='approved' AND v.deleted_at IS NULL".($lock?' FOR UPDATE':''),[$id,$v]);
        if(!$r||!preg_match('/^[1-9][0-9]{3,127}$/D',(string)$r['phone_number_id'])||
            !preg_match('/^[1-9][0-9]{3,127}$/D',(string)$r['waba_id'])||!is_string($r['access_token'])||
            trim($r['access_token'])===''||preg_match('/[\r\n]/',$r['access_token'])||
            (!empty($r['token_expires'])&&strtotime($r['token_expires'])<=time()))Sk_External_wa_rules::fail('sender_unavailable',403);
        return $r;
    }
    private function integration(int $v,int $id,bool $lock=false,bool $active=true): array {
        if($v<1||$id<1)Sk_External_wa_rules::fail('integration_not_found',404);
        $r=$this->one('SELECT * FROM sk_extwa_integrations WHERE vendor_id=? AND id=?'.($active?" AND status='active'":'').($lock?' FOR UPDATE':''),[$v,$id]);
        if(!$r)Sk_External_wa_rules::fail('integration_not_found',404);return $r;
    }
    private function exact_sender(array $i,bool $lock=false): array {
        $a=$this->account((int)$i['vendor_id'],(int)$i['account_id'],$lock);
        if(!hash_equals((string)$i['phone_number_id'],(string)$a['phone_number_id'])||
            !hash_equals((string)$i['waba_id'],(string)$a['waba_id']))Sk_External_wa_rules::fail('sender_binding_changed',403);
        return $a;
    }
    private function template(int $v,int $id): array {
        $r=$this->one('SELECT id,vendor_id,name,language,status,category,meta_id,meta_payload,body_text FROM wa_cloud_templates WHERE vendor_id=? AND id=?',[$v,$id]);
        if(!$r)Sk_External_wa_rules::fail('template_not_found',404);
        return ['row'=>$r,'schema'=>Sk_External_wa_rules::local_schema($r)];
    }
    public function admin_accounts(int $v): array {
        $this->require_ready();if($v<1)return [];
        return $this->all("SELECT a.id,a.phone_number_id,a.waba_id FROM vendor_whatsapp_accounts a JOIN vendors v ON v.id=a.vendor_id
            WHERE a.vendor_id=? AND a.status='active' AND v.status='approved' AND v.deleted_at IS NULL ORDER BY a.id",[$v]);
    }
    public function admin_templates(int $v): array {
        $this->require_ready();if($v<1)return [];
        $rows=$this->all("SELECT id,vendor_id,name,language,status,category,meta_id,meta_payload,body_text FROM wa_cloud_templates WHERE vendor_id=? AND status='APPROVED' ORDER BY name,language LIMIT 500",[$v]);$out=[];
        foreach($rows as $row){try{$s=Sk_External_wa_rules::local_schema($row);$out[]=['id'=>(int)$row['id'],'name'=>$s['name'],'language'=>$s['language'],'category'=>$s['category'],'count'=>$s['count'],'header'=>$s['header']];}catch(Sk_External_wa_error $e){}}
        return $out;
    }
    private function grant_row(int $v,int $integration,int $template,string $hash): void {
        $this->q('INSERT INTO sk_extwa_template_grants(vendor_id,integration_id,template_id,schema_hash,enabled,updated_at)
            VALUES(?,?,?,?,1,?) ON DUPLICATE KEY UPDATE schema_hash=VALUES(schema_hash),enabled=1,updated_at=VALUES(updated_at)',[$v,$integration,$template,$hash,$this->now()]);
    }
    private function new_key(int $v,int $i): array {
        $key=Sk_External_wa_rules::token();$expires=gmdate('Y-m-d H:i:s',time()+90*86400);
        $this->q('INSERT INTO sk_extwa_credentials(integration_id,vendor_id,key_prefix,secret_hash,expires_at,created_at) VALUES(?,?,?,?,?,?)',
            [$i,$v,$key['prefix'],$key['hash'],$expires,$this->now()]);
        $credentialId=(int)$this->db->insert_id();$signingSecret=Sk_External_wa_rules::signing_secret();
        $cipher=Sk_External_wa_rules::encrypt($signingSecret,'signing:'.$v.':'.$i.':'.$credentialId);
        $this->q('INSERT INTO sk_extwa_signing_keys(credential_id,vendor_id,integration_id,secret_cipher,created_at) VALUES(?,?,?,?,?)',
            [$credentialId,$v,$i,$cipher,$this->now()]);
        return ['integration_id'=>$i,'credential'=>$key['token'],'signing_secret'=>$signingSecret,'expires_at'=>$expires];
    }
    public function create_integration(int $v,int $account,int $template,string $name,string $actor): array {
        $this->require_ready();Sk_External_wa_rules::data_key();$name=Sk_External_wa_rules::text($name,120,'invalid_name');
        return $this->tx(function()use($v,$account,$template,$name,$actor){
            $a=$this->account($v,$account);$s=$this->template($v,$template)['schema'];$now=$this->now();
            $this->q("INSERT INTO sk_extwa_integrations(vendor_id,account_id,phone_number_id,waba_id,name,status,created_by,created_at,updated_at) VALUES(?,?,?,?,?,'active',?,?,?)",
                [$v,$account,$a['phone_number_id'],$a['waba_id'],$name,$actor,$now,$now]);
            $i=(int)$this->db->insert_id();$this->grant_row($v,$i,$template,$s['hash']);return $this->new_key($v,$i);
        });
    }
    public function rotate(int $v,int $i): array {
        return $this->tx(function()use($v,$i){
            $this->integration($v,$i,true);Sk_External_wa_rules::data_key();
            $this->q('UPDATE sk_extwa_credentials SET revoked_at=? WHERE vendor_id=? AND integration_id=? AND revoked_at IS NULL',[$this->now(),$v,$i]);
            $this->q('DELETE FROM sk_extwa_signing_keys WHERE vendor_id=? AND integration_id=?',[$v,$i]);
            return $this->new_key($v,$i);
        });
    }
    public function disable(int $v,int $i): void {
        $this->tx(function()use($v,$i){
            $this->integration($v,$i,true,false);
            $this->q("UPDATE sk_extwa_integrations SET status='disabled',updated_at=? WHERE vendor_id=? AND id=?",[$this->now(),$v,$i]);
            $this->q('UPDATE sk_extwa_credentials SET revoked_at=? WHERE vendor_id=? AND integration_id=? AND revoked_at IS NULL',[$this->now(),$v,$i]);
            $this->q('DELETE FROM sk_extwa_signing_keys WHERE vendor_id=? AND integration_id=?',[$v,$i]);
        });
    }
    public function set_grant(int $v,int $i,int $tpl,bool $enabled): void {
        $this->tx(function()use($v,$i,$tpl,$enabled){
            $this->integration($v,$i,true);
            if($enabled){$s=$this->template($v,$tpl)['schema'];$this->grant_row($v,$i,$tpl,$s['hash']);}
            else $this->q('UPDATE sk_extwa_template_grants SET enabled=0,updated_at=? WHERE vendor_id=? AND integration_id=? AND template_id=?',[$this->now(),$v,$i,$tpl]);
        });
    }
    private function utc_time(string $v): ?string {
        $d=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$v,new DateTimeZone('UTC'));
        return $d&&$d->format('Y-m-d\TH:i')===$v?$d->format('Y-m-d H:i:s'):null;
    }
    /** Only authenticated business administrators can attest real consent outside the send API. */
    public function attest_consent(int $v,int $account,int $tpl,string $phone,string $ref,string $method,string $grant,string $expiry,string $actor): void {
        $phone=Sk_External_wa_rules::phone($phone);$ref=Sk_External_wa_rules::text($ref,120,'invalid_consent_evidence');
        $from=$this->utc_time($grant);$to=$this->utc_time($expiry);$now=$this->now();
        if(!in_array($method,['opt_in_form','written_agreement','customer_request','verified_import'],true)||!$from||!$to||$from>$now||$to<=$now||
            $to<= $from||strtotime($to.' UTC')>strtotime($from.' UTC')+366*86400)Sk_External_wa_rules::fail('invalid_consent_dates_or_method');
        $this->tx(function()use($v,$account,$tpl,$phone,$ref,$method,$from,$to,$actor,$now){
            $this->account($v,$account);$hash=$this->template($v,$tpl)['schema']['hash'];
            $this->q("INSERT INTO sk_extwa_consents(vendor_id,account_id,phone_e164,template_id,schema_hash,evidence_ref,method,status,granted_at,expires_at,attested_by,updated_at)
                VALUES(?,?,?,?,?,?,?,'granted',?,?,?,?) ON DUPLICATE KEY UPDATE schema_hash=VALUES(schema_hash),evidence_ref=VALUES(evidence_ref),
                method=VALUES(method),status='granted',granted_at=VALUES(granted_at),expires_at=VALUES(expires_at),revoked_at=NULL,attested_by=VALUES(attested_by),updated_at=VALUES(updated_at)",
                [$v,$account,$phone,$tpl,$hash,$ref,$method,$from,$to,$actor,$now]);
            $c=$this->one('SELECT id FROM sk_extwa_consents WHERE vendor_id=? AND account_id=? AND phone_e164=? AND template_id=? FOR UPDATE',[$v,$account,$phone,$tpl]);
            $this->q("INSERT INTO sk_extwa_consent_events(vendor_id,consent_id,action,evidence_ref,actor,created_at) VALUES(?,?,'attested',?,?,?)",[$v,$c['id'],$ref,$actor,$now]);
        });
    }
    public function revoke_consent(int $v,int $id,string $actor): void {
        $this->tx(function()use($v,$id,$actor){
            $c=$this->one('SELECT id,evidence_ref FROM sk_extwa_consents WHERE vendor_id=? AND id=? FOR UPDATE',[$v,$id]);
            if(!$c)Sk_External_wa_rules::fail('consent_not_found',404);$now=$this->now();
            $this->q("UPDATE sk_extwa_consents SET status='revoked',revoked_at=?,updated_at=? WHERE vendor_id=? AND id=?",[$now,$now,$v,$id]);
            $this->q("INSERT INTO sk_extwa_consent_events(vendor_id,consent_id,action,evidence_ref,actor,created_at) VALUES(?,?,'revoked',?,?,?)",[$v,$id,$c['evidence_ref'],$actor,$now]);
        });
    }

    public function authenticate(string $header): array {
        $this->require_ready();$k=Sk_External_wa_rules::bearer($header);
        $c=$this->one("SELECT c.id AS credential_id,c.vendor_id,c.integration_id,c.secret_hash,c.expires_at,c.revoked_at,i.status
            FROM sk_extwa_credentials c JOIN sk_extwa_integrations i ON i.id=c.integration_id AND i.vendor_id=c.vendor_id
            WHERE c.key_prefix=?",[$k['prefix']]);
        if(!$c||!hash_equals((string)$c['secret_hash'],$k['hash'])||$c['revoked_at']!==null||$c['expires_at']<=$this->now()||$c['status']!=='active')Sk_External_wa_rules::fail('unauthorized',401);
        return ['credential_id'=>(int)$c['credential_id'],'vendor_id'=>(int)$c['vendor_id'],'integration_id'=>(int)$c['integration_id']];
    }
    private function bound(array $auth,bool $lock=false): array {
        $i=$this->integration((int)$auth['vendor_id'],(int)$auth['integration_id'],$lock);
        $c=$this->one('SELECT id FROM sk_extwa_credentials WHERE id=? AND vendor_id=? AND integration_id=? AND revoked_at IS NULL AND expires_at>?'.($lock?' FOR UPDATE':''),
            [$auth['credential_id'],$i['vendor_id'],$i['id'],$this->now()]);
        if(!$c)Sk_External_wa_rules::fail('unauthorized',401);
        $this->exact_sender($i,$lock);return $i;
    }
    private function rate(string $scope,string $bucket,int $limit,int $ttl): void {
        $hash=hash('sha256',$scope);
        $this->q('INSERT INTO sk_extwa_rate(scope_hash,bucket,n,expires_at) VALUES(?,?,1,?)
            ON DUPLICATE KEY UPDATE n=n+1',[$hash,$bucket,gmdate('Y-m-d H:i:s',time()+$ttl)]);
        $r=$this->one('SELECT n FROM sk_extwa_rate WHERE scope_hash=? AND bucket=? FOR UPDATE',[$hash,$bucket]);
        if((int)$r['n']>$limit)Sk_External_wa_rules::fail('rate_limit',429);
    }
    /** Bound anonymous abuse to a fixed number of minute buckets, using only trusted peer REMOTE_ADDR. */
    public function preauth_quota(string $peer): void {
        $this->require_ready();$packed=@inet_pton($peer);
        if($packed===false)Sk_External_wa_rules::fail('invalid_network_peer',403);
        $slot=hexdec(substr(hash('sha256',$packed),0,2));$bucket=gmdate('YmdHi');
        $this->tx(function()use($slot,$bucket){
            $this->q('DELETE FROM sk_extwa_rate WHERE expires_at<? LIMIT 512',[$this->now()]);
            $this->rate('preauth:global',$bucket,1800,180);
            $this->rate('preauth:slot:'.$slot,$bucket,120,180);
        });
    }
    /** Validate the exact request and reserve its nonce atomically before any business side effect. */
    public function verify_signed(array $auth,array $h,string $input): void {
        $this->tx(function()use($auth,$h,$input){
            $i=$this->bound($auth,true);
            $k=$this->one('SELECT secret_cipher FROM sk_extwa_signing_keys WHERE credential_id=? AND vendor_id=? AND integration_id=?',
                [$auth['credential_id'],$i['vendor_id'],$i['id']]);
            if(!$k)Sk_External_wa_rules::fail('credential_signing_rotation_required',401);
            $secret=Sk_External_wa_rules::decrypt($k['secret_cipher'],'signing:'.$i['vendor_id'].':'.$i['id'].':'.$auth['credential_id']);
            Sk_External_wa_rules::verify_signature($secret,$input,$h['signature']);
            // Read/insert uses the same exact scoped key. Locking credential serializes concurrent claims.
            if(abs(time()-(int)$h['timestamp'])>300)Sk_External_wa_rules::fail('invalid_signature',401);
            $this->q('DELETE FROM sk_extwa_nonces WHERE expires_at<? LIMIT 512',[$this->now()]);
            $this->q('INSERT IGNORE INTO sk_extwa_nonces(credential_id,nonce_hash,expires_at) VALUES(?,?,?)',
                [$auth['credential_id'],hash('sha256',$h['nonce']),gmdate('Y-m-d H:i:s',time()+601)]);
            if((int)$this->db->affected_rows()!==1)Sk_External_wa_rules::fail('nonce_replay',409);
        });
    }
    /** All authenticated endpoints consume bounded request quota, not only sends. */
    public function request_quota(array $auth): void {
        $this->tx(function()use($auth){
            $i=$this->bound($auth,true);$b=gmdate('YmdHi');
            $this->rate('request:vendor:'.$i['vendor_id'],$b,300,180);
            $this->rate('request:sender:'.$i['account_id'],$b,180,180);
            $this->rate('request:integration:'.$i['id'],$b,90,180);
        });
    }
    private function allowed(array $i): array {
        $rows=$this->all("SELECT t.id,t.vendor_id,t.name,t.language,t.status,t.category,t.meta_id,t.meta_payload,t.body_text,g.schema_hash
            FROM sk_extwa_template_grants g JOIN wa_cloud_templates t ON t.id=g.template_id AND t.vendor_id=g.vendor_id
            WHERE g.vendor_id=? AND g.integration_id=? AND g.enabled=1 AND t.status='APPROVED' ORDER BY t.id LIMIT 1000",[$i['vendor_id'],$i['id']]);
        $out=[];
        foreach($rows as $r){try{$s=Sk_External_wa_rules::local_schema($r);if(hash_equals((string)$r['schema_hash'],$s['hash']))$out[]=['id'=>(int)$r['id'],'schema'=>$s];}catch(Sk_External_wa_error $e){}}
        return $out;
    }
    public function templates(array $auth,?string $name=null,?string $language=null): array {
        $i=$this->bound($auth);$out=[];
        foreach($this->allowed($i) as $t){$s=$t['schema'];if($name!==null&&$s['name']!==$name)continue;if($language!==null&&$s['language']!==$language)continue;
            $out[]=['template_name'=>$s['name'],'language'=>$s['language'],'category'=>$s['category'],'body_parameter_count'=>$s['count'],'header'=>$s['header'],'approval'=>'locally_approved','dispatch_rechecks_meta'=>true];}
        if($name!==null&&!$out)Sk_External_wa_rules::fail('template_not_found',404);
        return $out;
    }
    private function resolve(array $i,string $name,?string $lang): array {
        $match=array_values(array_filter($this->allowed($i),static function($t)use($name,$lang){return $t['schema']['name']===$name&&($lang===null||$t['schema']['language']===$lang);}));
        if(count($match)!==1)Sk_External_wa_rules::fail(count($match)>1?'template_language_required':'template_not_available',422);return $match[0];
    }
    protected function inspect_pdf(string $path): string {return Sk_External_wa_rules::scan_pdf($path);}
    public function upload_pdf(array $auth,string $path,?string $expectedDigest=null): array {
        // Charge and validate before expensive scan; unsuccessful scans also consume upload quota.
        Sk_External_wa_rules::data_key();
        $this->tx(function()use($auth){
            $i=$this->bound($auth,true);$hasDoc=false;
            foreach($this->allowed($i) as $t)if($t['schema']['header']==='DOCUMENT'){$hasDoc=true;break;}
            if(!$hasDoc)Sk_External_wa_rules::fail('document_template_not_allowed',403);
            $b=gmdate('YmdHi');$this->rate('pdf:vendor:'.$i['vendor_id'],$b,20,180);$this->rate('pdf:integration:'.$i['id'],$b,10,180);
            $day=gmdate('Ymd');$this->rate('pdf:daily:vendor:'.$i['vendor_id'],$day,100,172800);$this->rate('pdf:daily:integration:'.$i['id'],$day,50,172800);
        });
        $bytes=$this->inspect_pdf($path);
        if($expectedDigest!==null&&!hash_equals($expectedDigest,hash('sha256',$bytes)))Sk_External_wa_rules::fail('media_changed_after_signature',422);
        return $this->store_pdf($auth,$bytes);
    }
    private function store_pdf(array $auth,string $bytes): array {
        // Only called after successful mandatory upload scan (isolated tests inject a scanner fixture).
        Sk_External_wa_rules::pdf_bytes($bytes);
        return $this->tx(function()use($auth,$bytes){
            $i=$this->bound($auth,true);$hasDoc=false;
            foreach($this->allowed($i) as $t)if($t['schema']['header']==='DOCUMENT'){$hasDoc=true;break;}
            if(!$hasDoc)Sk_External_wa_rules::fail('document_template_not_allowed',403);
            $id=$this->id('med');$sha=hash('sha256',$bytes);$expires=gmdate('Y-m-d H:i:s',time()+86400);
            $sealed=Sk_External_wa_rules::encrypt($bytes,'pdf:'.$i['vendor_id'].':'.$i['id'].':'.$id);
            $this->q("INSERT INTO sk_extwa_media(id,vendor_id,integration_id,size_bytes,sha256,cipher,scan_status,expires_at,created_at)
                VALUES(?,?,?,?,?,?,'clean',?,?)",[$id,$i['vendor_id'],$i['id'],strlen($bytes),$sha,$sealed,$expires,$this->now()]);
            return ['media_id'=>$id,'sha256'=>$sha,'mime'=>'application/pdf','size_bytes'=>strlen($bytes),'expires_at'=>$expires,'single_use'=>true];
        });
    }
    private function media(array $i,string $id,bool $lock=false): array {
        return $this->one('SELECT * FROM sk_extwa_media WHERE vendor_id=? AND integration_id=? AND id=?'.($lock?' FOR UPDATE':''),[$i['vendor_id'],$i['id'],$id]);
    }
    private function consent(array $i,int $tpl,string $hash,string $phone,bool $lock=true): void {
        $now=$this->now();
        $c=$this->one('SELECT status,schema_hash,granted_at,expires_at,revoked_at FROM sk_extwa_consents
            WHERE vendor_id=? AND account_id=? AND phone_e164=? AND template_id=?'.($lock?' FOR UPDATE':''),[$i['vendor_id'],$i['account_id'],$phone,$tpl]);
        if(!$c||$c['status']!=='granted'||$c['revoked_at']!==null||$c['granted_at']>$now||$c['expires_at']<=$now||!hash_equals((string)$c['schema_hash'],$hash))
            Sk_External_wa_rules::fail('consent_required_or_expired',403);
        $digits=substr($phone,1);
        // Fail closed on observed explicit inbound stop; no automatic re-consent from messages or a customer profile.
        $stop=$this->one("SELECT m.id FROM wa_cloud_messages m JOIN wa_cloud_conversations c ON c.id=m.conversation_id
            AND c.vendor_id=m.vendor_id AND c.phone_number_id=m.phone_number_id
            WHERE m.vendor_id=? AND m.phone_number_id=? AND c.phone IN (?,?) AND m.direction='in'
            AND LOWER(TRIM(m.body)) IN ('stop','unsubscribe','opt out','opt-out','remove me','do not contact','do not message','no more messages','நிறுத்து','வேண்டாம்') LIMIT 1",
            [$i['vendor_id'],$i['phone_number_id'],$digits,$phone]);
        if($stop)Sk_External_wa_rules::fail('recipient_suppressed',403);
        if($this->db->table_exists('sk_marketing_leads')){
            foreach(['vendor_id','phone_number_id','peer_phone','opted_out'] as $col)if(!$this->db->field_exists($col,'sk_marketing_leads'))Sk_External_wa_rules::fail('suppression_check_unavailable',503);
            if($this->one('SELECT id FROM sk_marketing_leads WHERE vendor_id=? AND phone_number_id=? AND peer_phone IN (?,?) AND opted_out=1 LIMIT 1',[$i['vendor_id'],$i['phone_number_id'],$digits,$phone]))
                Sk_External_wa_rules::fail('recipient_suppressed',403);
        }
    }
    private function contact(int $v,string $phone): array {
        $uid=null;$name=null;
        // Link only an exact unique existing commerce user WITH a real tenant column; otherwise dedicated contact only.
        if($this->db->table_exists('users')&&$this->db->field_exists('vendor_id','users')&&$this->db->field_exists('phone','users')&&$this->db->field_exists('name','users')){
            $deleted=$this->db->field_exists('deleted_at','users')?' AND deleted_at IS NULL':'';
            $u=$this->all('SELECT id,name FROM users WHERE vendor_id=? AND phone IN (?,?)'.$deleted.' LIMIT 2',[$v,$phone,substr($phone,1)]);
            if(count($u)===1){$uid=(int)$u[0]['id'];$name=is_string($u[0]['name'])&&strlen($u[0]['name'])<=160?$u[0]['name']:null;}
        }
        $id=$this->id('ct');$now=$this->now();
        $this->q('INSERT INTO sk_extwa_contacts(public_id,vendor_id,phone_e164,display_name,user_id,created_at,updated_at)
            VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)',[$id,$v,$phone,$name,$uid,$now,$now]);
        $r=$this->one('SELECT id,public_id FROM sk_extwa_contacts WHERE vendor_id=? AND phone_e164=? FOR UPDATE',[$v,$phone]);
        $r['created']=$r['public_id']===$id;return $r;
    }
    private function campaign(array $i,array $t): array {
        $s=$t['schema'];$month=gmdate('Y-m');$id=$this->id('cmp');
        $this->q('INSERT INTO sk_extwa_campaigns(public_id,vendor_id,integration_id,account_id,template_id,template_name,language,report_month,created_at)
            VALUES(?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)',
            [$id,$i['vendor_id'],$i['id'],$i['account_id'],$t['id'],$s['name'],$s['language'],$month,$this->now()]);
        return $this->one('SELECT id,public_id,report_month FROM sk_extwa_campaigns WHERE vendor_id=? AND integration_id=? AND account_id=? AND template_id=? AND language=? AND report_month=?',
            [$i['vendor_id'],$i['id'],$i['account_id'],$t['id'],$s['language'],$month]);
    }
    public function enqueue(array $auth,array $request,string $idempotencyHash): array {
        Sk_External_wa_rules::data_key();
        return $this->tx(function()use($auth,$request,$idempotencyHash){
            $i=$this->bound($auth,true);$now=$this->now();
            $prior=$this->one('SELECT id,request_hash FROM sk_extwa_messages WHERE vendor_id=? AND integration_id=? AND idempotency_hash=? FOR UPDATE',[$i['vendor_id'],$i['id'],$idempotencyHash]);
            $media=$request['media_id']!==null?$this->media($i,$request['media_id'],true):null;
            $hash=hash('sha256',Sk_External_wa_rules::encode(['request'=>$request,'media_sha256'=>$media['sha256']??null]));
            if($prior){
                if(!hash_equals($prior['request_hash'],$hash))Sk_External_wa_rules::fail('idempotency_conflict',409);
                return $this->message_response($i,(string)$prior['id'],true);
            }
            $t=$this->resolve($i,$request['template_name'],$request['language']);$s=$t['schema'];
            Sk_External_wa_rules::validate_values($s,$request['parameters'],$request['media_id']);
            if($request['media_id']!==null&&(!$media||$media['scan_status']!=='clean'||$media['expires_at']<=$now||$media['claimed_message_id']!==null||!$media['cipher']))
                Sk_External_wa_rules::fail('media_unavailable_or_already_used',422);
            $this->consent($i,$t['id'],$s['hash'],$request['phone_number']);
            $b=gmdate('YmdHi');$day=gmdate('Ymd').'0000';
            $this->rate('send:vendor:'.$i['vendor_id'],$b,120,180);
            $this->rate('send:sender:'.$i['account_id'],$b,60,180);
            $this->rate('send:integration:'.$i['id'],$b,30,180);
            $this->rate('send:daily:vendor:'.$i['vendor_id'],$day,500,172800);
            $contact=$this->contact((int)$i['vendor_id'],$request['phone_number']);$campaign=$this->campaign($i,$t);
            $msg=$this->id('msg');$cipher=Sk_External_wa_rules::encrypt(Sk_External_wa_rules::encode($request['parameters']),'params:'.$i['vendor_id'].':'.$i['id'].':'.$msg);
            $this->q('INSERT INTO sk_extwa_messages(id,vendor_id,integration_id,credential_id,account_id,phone_number_id,waba_id,contact_id,campaign_id,
                template_id,template_name,language,schema_hash,idempotency_hash,request_hash,params_cipher,media_id,contact_created,created_at,updated_at)
                VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [$msg,$i['vendor_id'],$i['id'],$auth['credential_id'],$i['account_id'],$i['phone_number_id'],$i['waba_id'],$contact['id'],$campaign['id'],
                 $t['id'],$s['name'],$s['language'],$s['hash'],$idempotencyHash,$hash,$cipher,$request['media_id'],(int)$contact['created'],$now,$now]);
            if($media)$this->q('UPDATE sk_extwa_media SET claimed_message_id=? WHERE id=? AND vendor_id=? AND integration_id=? AND claimed_message_id IS NULL',
                [$msg,$media['id'],$i['vendor_id'],$i['id']]);
            $this->q("INSERT INTO sk_extwa_outbox(message_id,state,due_at,updated_at) VALUES(?,'queued',?,?)",[$msg,$now,$now]);
            return $this->message_response($i,$msg,false);
        });
    }
    private function message_response(array $i,string $id,bool $duplicate=false): array {
        $r=$this->one('SELECT m.id AS message_id,m.status,m.error_code,m.created_at,m.updated_at,m.accepted_at,m.inbox_synced,m.contact_created,
            m.template_name,m.language,c.public_id AS contact_id,p.public_id AS campaign_id,p.report_month AS campaign_month
            FROM sk_extwa_messages m JOIN sk_extwa_contacts c ON c.id=m.contact_id AND c.vendor_id=m.vendor_id
            JOIN sk_extwa_campaigns p ON p.id=m.campaign_id AND p.vendor_id=m.vendor_id AND p.integration_id=m.integration_id
            WHERE m.vendor_id=? AND m.integration_id=? AND m.id=?',[$i['vendor_id'],$i['id'],$id]);
        if(!$r)Sk_External_wa_rules::fail('message_not_found',404);$r['duplicate']=$duplicate;$r['contact_created']=(bool)$r['contact_created'];$r['inbox_synced']=(bool)$r['inbox_synced'];return $r;
    }
    public function status(array $auth,string $id): array {
        $i=$this->bound($auth);$this->message_response($i,$id);$this->sync_status($id,(int)$i['vendor_id'],(int)$i['id']);return $this->message_response($i,$id);
    }
    public function reports(array $auth,string $month): array {
        $i=$this->bound($auth);return $this->report_rows((int)$i['vendor_id'],(int)$i['id'],$month);
    }
    private function report_rows(int $v,?int $i,string $month): array {
        if(!preg_match('/^20[0-9]{2}-(0[1-9]|1[0-2])$/D',$month))Sk_External_wa_rules::fail('invalid_report_month');
        $scope=$i!==null?' AND p.integration_id=?':'';$args=[$v,$month];if($i!==null)$args[]=$i;
        return $this->all("SELECT p.public_id AS campaign_id,p.template_name,p.language,p.report_month,p.integration_id,
            COUNT(m.id) AS total,COALESCE(SUM(m.status='queued'),0) AS queued,COALESCE(SUM(m.status='processing'),0) AS processing,
            COALESCE(SUM(m.status='accepted'),0) AS accepted,COALESCE(SUM(m.status='delivered'),0) AS delivered,
            COALESCE(SUM(m.status='read'),0) AS read_count,COALESCE(SUM(m.status='failed'),0) AS failed,
            COALESCE(SUM(m.status='unknown'),0) AS unknown_count
            FROM sk_extwa_campaigns p LEFT JOIN sk_extwa_messages m ON m.campaign_id=p.id AND m.vendor_id=p.vendor_id AND m.integration_id=p.integration_id
            WHERE p.vendor_id=? AND p.report_month=?".$scope." GROUP BY p.id,p.public_id,p.template_name,p.language,p.report_month,p.integration_id ORDER BY p.id DESC LIMIT 100",$args);
    }
    public function campaign_messages(array $auth,string $campaign,int $page): array {
        $i=$this->bound($auth);$page=max(1,min(10000,$page));$offset=($page-1)*50;
        $p=$this->one('SELECT id FROM sk_extwa_campaigns WHERE vendor_id=? AND integration_id=? AND public_id=?',[$i['vendor_id'],$i['id'],$campaign]);
        if(!$p)Sk_External_wa_rules::fail('campaign_not_found',404);
        return $this->all("SELECT id AS message_id,status,error_code,template_name,language,created_at,updated_at,inbox_synced
            FROM sk_extwa_messages WHERE vendor_id=? AND integration_id=? AND campaign_id=? ORDER BY created_at DESC,id LIMIT 50 OFFSET $offset",[$i['vendor_id'],$i['id'],$p['id']]);
    }

    /** Read-only vendor reporting. No bearer key, provider calls, reconciliation or message data. */
    public function vendor_report(int $vendor,string $month,int $page,?string $campaign,int $messagePage): array {
        $this->require_ready();
        if($vendor<1)Sk_External_wa_rules::fail('business_scope_required',403);
        if(!preg_match('/^20[0-9]{2}-(0[1-9]|1[0-2])$/D',$month))Sk_External_wa_rules::fail('invalid_report_month');
        if($page<1||$page>10000||$messagePage<1||$messagePage>10000)Sk_External_wa_rules::fail('invalid_page');
        if($campaign!==null)Sk_External_wa_rules::public_id($campaign,'cmp');
        $counts="COUNT(m.id) AS total,COALESCE(SUM(m.status='queued'),0) AS queued,
            COALESCE(SUM(m.status='processing'),0) AS processing,COALESCE(SUM(m.status='accepted'),0) AS accepted,
            COALESCE(SUM(m.status='delivered'),0) AS delivered,COALESCE(SUM(m.status='read'),0) AS read_count,
            COALESCE(SUM(m.status='failed'),0) AS failed,COALESCE(SUM(m.status='unknown'),0) AS unknown_count";
        $join=" FROM sk_extwa_campaigns p LEFT JOIN sk_extwa_messages m ON m.campaign_id=p.id AND m.vendor_id=p.vendor_id AND m.integration_id=p.integration_id WHERE p.vendor_id=? AND p.report_month=?";
        $summary=$this->one("SELECT ".$counts.$join,[$vendor,$month]);
        $offset=($page-1)*25;
        $rows=$this->all("SELECT p.public_id AS campaign_id,p.template_name,p.language,p.integration_id,".$counts.$join.
            " GROUP BY p.id,p.public_id,p.template_name,p.language,p.integration_id ORDER BY p.id DESC LIMIT 26 OFFSET $offset",[$vendor,$month]);
        $more=count($rows)>25;if($more)array_pop($rows);
        $detail=null;$messages=[];$messageMore=false;
        if($campaign!==null){
            $detail=$this->one('SELECT id,public_id AS campaign_id,integration_id,template_name,language FROM sk_extwa_campaigns WHERE vendor_id=? AND report_month=? AND public_id=?',[$vendor,$month,$campaign]);
            if(!$detail)Sk_External_wa_rules::fail('campaign_not_found',404);
            $offset=($messagePage-1)*50;
            $messages=$this->all("SELECT id AS message_id,status,error_code,created_at,updated_at,inbox_synced FROM sk_extwa_messages WHERE vendor_id=? AND integration_id=? AND campaign_id=? ORDER BY created_at DESC,id DESC LIMIT 51 OFFSET $offset",[$vendor,$detail['integration_id'],$detail['id']]);
            $messageMore=count($messages)>50;if($messageMore)array_pop($messages);unset($detail['id']);
        }
        return ['summary'=>$summary,'campaigns'=>$rows,'more'=>$more,'selected'=>$detail,'messages'=>$messages,'message_more'=>$messageMore];
    }

    /** Claim commits before any provider operation. An expired pre-send lease is reclaimable; dispatching is not. */
    public function recover(): void {
        $now=$this->now();
        $this->tx(function()use($now){
            $this->q("UPDATE sk_extwa_outbox o JOIN sk_extwa_messages m ON m.id=o.message_id
                SET o.state='unknown',o.updated_at=?,m.status='unknown',m.error_code='dispatch_lease_expired',m.updated_at=?
                WHERE o.state='dispatching' AND o.lease_until<=?",[$now,$now,$now]);
            $this->q("UPDATE sk_extwa_outbox o JOIN sk_extwa_messages m ON m.id=o.message_id
                SET o.state='failed',o.updated_at=?,m.status='failed',m.error_code='preflight_attempt_limit',m.updated_at=?
                WHERE o.state='leased' AND o.lease_until<=? AND o.attempts>=5",[$now,$now,$now]);
        });
    }
    public function claim(): ?array {
        $now=$this->now();
        $c=$this->one("SELECT message_id FROM sk_extwa_outbox WHERE (state='queued' AND due_at<=?) OR
            (state='leased' AND lease_until<=? AND attempts<5) ORDER BY due_at,message_id LIMIT 1",[$now,$now]);
        if(!$c)return null;
        return $this->tx(function()use($now,$c){
            $r=$this->one('SELECT * FROM sk_extwa_outbox WHERE message_id=? FOR UPDATE',[$c['message_id']]);
            if(!$r||!(($r['state']==='queued'&&$r['due_at']<=$now)||($r['state']==='leased'&&$r['lease_until']<=$now&&(int)$r['attempts']<5)))return null;
            $token=bin2hex(random_bytes(16));$until=gmdate('Y-m-d H:i:s',time()+300);
            $this->q("UPDATE sk_extwa_outbox SET state='leased',attempts=attempts+1,lease_token=?,lease_until=?,updated_at=? WHERE message_id=?",[$token,$until,$now,$r['message_id']]);
            $this->q("UPDATE sk_extwa_messages SET status='processing',updated_at=? WHERE id=?",[$now,$r['message_id']]);
            return ['id'=>$r['message_id'],'lease'=>$token];
        });
    }
    private function job(string $id,string $lease,bool $lock=false): array {
        $o=$this->one('SELECT state,lease_token,lease_until FROM sk_extwa_outbox WHERE message_id=?'.($lock?' FOR UPDATE':''),[$id]);
        if(!$o||$o['state']!=='leased'||!hash_equals((string)$o['lease_token'],$lease)||$o['lease_until']<=$this->now())Sk_External_wa_rules::fail('lease_lost',409);
        $m=$this->one('SELECT * FROM sk_extwa_messages WHERE id=?'.($lock?' FOR UPDATE':''),[$id]);
        if(!$m)Sk_External_wa_rules::fail('message_not_found',404);
        if(strtotime($m['created_at'].' UTC')<time()-86400)Sk_External_wa_rules::fail('queue_expired',422);
        $auth=['vendor_id'=>(int)$m['vendor_id'],'integration_id'=>(int)$m['integration_id'],'credential_id'=>(int)$m['credential_id']];
        $i=$this->bound($auth,$lock);$a=$this->exact_sender($i,$lock);
        if((int)$m['account_id']!==(int)$i['account_id']||$m['phone_number_id']!==$i['phone_number_id']||$m['waba_id']!==$i['waba_id'])
            Sk_External_wa_rules::fail('sender_binding_changed',403);
        $t=$this->resolve($i,$m['template_name'],$m['language']);$s=$t['schema'];
        if((int)$m['template_id']!==$t['id']||!hash_equals($m['schema_hash'],$s['hash']))Sk_External_wa_rules::fail('template_version_changed',422);
        $c=$this->one('SELECT phone_e164 FROM sk_extwa_contacts WHERE id=? AND vendor_id=?',[$m['contact_id'],$m['vendor_id']]);
        if(!$c)Sk_External_wa_rules::fail('contact_missing',422);
        $this->consent($i,(int)$m['template_id'],$s['hash'],$c['phone_e164'],$lock);
        $values=json_decode(Sk_External_wa_rules::decrypt((string)$m['params_cipher'],'params:'.$m['vendor_id'].':'.$m['integration_id'].':'.$m['id']),true,8,JSON_THROW_ON_ERROR);
        if(!is_array($values)||array_values($values)!==$values)Sk_External_wa_rules::fail('invalid_saved_parameters',422);
        Sk_External_wa_rules::validate_values($s,$values,$m['media_id']);
        $pdf=null;
        if($m['media_id']!==null){
            $media=$this->media($i,$m['media_id'],$lock);
            if(!$media||$media['scan_status']!=='clean'||$media['claimed_message_id']!==$m['id']||$media['expires_at']<=$this->now()||!$media['cipher'])Sk_External_wa_rules::fail('media_unavailable_or_already_used',422);
            // Only preflight requires decrypted PDF; final authorization still verifies binding/expiry.
            if(!$lock){
                $pdf=Sk_External_wa_rules::decrypt($media['cipher'],'pdf:'.$i['vendor_id'].':'.$i['id'].':'.$media['id']);
                if(strlen($pdf)!==(int)$media['size_bytes']||!hash_equals($media['sha256'],hash('sha256',$pdf)))Sk_External_wa_rules::fail('media_integrity_failed',422);
                Sk_External_wa_rules::pdf_bytes($pdf);
            }
        }
        return ['account'=>$a,'schema'=>$s,'values'=>$values,'phone'=>$c['phone_e164'],'pdf'=>$pdf];
    }
    public function prepare(string $id,string $lease): array {return $this->job($id,$lease);}
    public function authorize_dispatch(string $id,string $lease,string $expectedTokenHash): array {
        if(!Sk_External_wa_rules::flag('TAP_WA_EXTERNAL_API_ENABLED')||!Sk_External_wa_rules::flag('TAP_WA_EXTERNAL_DISPATCH_ENABLED'))Sk_External_wa_rules::fail('dispatch_disabled',503);
        return $this->tx(function()use($id,$lease,$expectedTokenHash){
            $j=$this->job($id,$lease,true);
            if(!hash_equals($expectedTokenHash,hash('sha256',$j['account']['access_token'])))Sk_External_wa_rules::fail('sender_credential_changed',403);
            // This is the durable authorization point. Revocation before this lock prevents send. After it, the network call may be in flight.
            $this->q("UPDATE sk_extwa_outbox SET state='dispatching',lease_until=?,updated_at=? WHERE message_id=? AND lease_token=? AND state='leased'",
                [gmdate('Y-m-d H:i:s',time()+180),$this->now(),$id,$lease]);
            return $j;
        });
    }
    public function finish(string $id,string $lease,string $status,?string $wamid,string $reason=''): bool {
        if(!in_array($status,['accepted','failed','unknown'],true)||($status==='accepted'&&(!is_string($wamid)||!preg_match('/^wamid\.[A-Za-z0-9_:.+=\/-]{1,180}$/D',$wamid))))
            throw new InvalidArgumentException('Invalid dispatch result');
        if($reason!==''&&!preg_match('/^[a-z0-9_]{1,40}$/D',$reason))$reason='dispatch_error';
        return $this->tx(function()use($id,$lease,$status,$wamid,$reason){
            $o=$this->one('SELECT state,lease_token FROM sk_extwa_outbox WHERE message_id=? FOR UPDATE',[$id]);
            if(!$o||!hash_equals((string)$o['lease_token'],$lease)||!in_array($o['state'],['leased','dispatching'],true))return false;
            if($status==='accepted'&&$o['state']!=='dispatching')return false;
            if($status==='unknown'&&$o['state']!=='dispatching')return false;
            $now=$this->now();$state=$status==='accepted'?'done':$status;
            $this->q('UPDATE sk_extwa_messages SET status=?,wamid=?,error_code=?,accepted_at=?,updated_at=? WHERE id=?',
                [$status,$status==='accepted'?$wamid:null,$reason!==''?$reason:null,$status==='accepted'?$now:null,$now,$id]);
            $this->q('UPDATE sk_extwa_outbox SET state=?,updated_at=? WHERE message_id=?',[$state,$now,$id]);return true;
        });
    }

    /** Metadata-only inbox mirror. No private parameters/PDF IDs/URLs; never rebind legacy or foreign rows. */
    public function mirror(string $id): bool {
        return $this->tx(function()use($id){
            $m=$this->one("SELECT * FROM sk_extwa_messages WHERE id=? AND status IN('accepted','delivered','read','failed') AND wamid IS NOT NULL FOR UPDATE",[$id]);
            if(!$m||$m['inbox_synced'])return false;
            $v=(int)$m['vendor_id'];$p=$m['phone_number_id'];$contact=$this->one('SELECT phone_e164 FROM sk_extwa_contacts WHERE id=? AND vendor_id=? FOR UPDATE',[$m['contact_id'],$v]);
            if(!$contact)return false;$phone=substr($contact['phone_e164'],1);
            $existing=$this->one('SELECT id FROM wa_cloud_messages WHERE vendor_id=? AND phone_number_id=? AND wamid=? LIMIT 1',[$v,$p,$m['wamid']]);
            if(!$existing){
                $conv=$this->one('SELECT id FROM wa_cloud_conversations WHERE vendor_id=? AND phone_number_id=? AND phone=? ORDER BY id LIMIT 1 FOR UPDATE',[$v,$p,$phone]);
                $localNow=date('Y-m-d H:i:s');
                if(!$conv){
                    $this->q("INSERT INTO wa_cloud_conversations(vendor_id,phone_number_id,phone,name,unread,created_at,updated_at) VALUES(?,?,?,'',0,?,?)",[$v,$p,$phone,$localNow,$localNow]);
                    $conv=['id'=>(int)$this->db->insert_id()];
                }
                $body='External API template: '.$m['template_name'];
                $this->q("INSERT INTO wa_cloud_messages(conversation_id,vendor_id,phone_number_id,wamid,direction,type,body,template_name,status,created_at)
                    VALUES(?,?,?,?,'out','template',?,?,'sent',?)",[$conv['id'],$v,$p,$m['wamid'],$body,$m['template_name'],$localNow]);
                $this->q("UPDATE wa_cloud_conversations SET last_message=?,last_direction='out',last_at=?,updated_at=? WHERE id=? AND vendor_id=? AND phone_number_id=? AND (last_at IS NULL OR last_at<=?)",
                    [$body,$localNow,$localNow,$conv['id'],$v,$p,$localNow]);
            }
            $this->q('UPDATE sk_extwa_messages SET inbox_synced=1,updated_at=? WHERE id=? AND vendor_id=? AND integration_id=?',[$this->now(),$id,$v,$m['integration_id']]);return true;
        });
    }
    private function sync_status(string $id,int $v,int $i): void {
        $this->tx(function()use($id,$v,$i){
            $m=$this->one('SELECT id,status,wamid,phone_number_id FROM sk_extwa_messages WHERE id=? AND vendor_id=? AND integration_id=? FOR UPDATE',[$id,$v,$i]);
            if(!$m||!$m['wamid'])return;
            // Existing signed status webhook updates the inbox; correlation is exact WAMID + tenant + sender.
            $row=$this->one('SELECT status FROM wa_cloud_messages WHERE vendor_id=? AND phone_number_id=? AND wamid=? ORDER BY id DESC LIMIT 1',[$v,$m['phone_number_id'],$m['wamid']]);
            $next=$row['status']??'';$cur=$m['status'];$rank=['accepted'=>1,'delivered'=>2,'read'=>3];
            if(($next==='failed'&&$cur==='accepted')||(isset($rank[$next],$rank[$cur])&&$rank[$next]>$rank[$cur]))
                $this->q('UPDATE sk_extwa_messages SET status=?,updated_at=? WHERE id=? AND vendor_id=? AND integration_id=?',[$next,$this->now(),$id,$v,$i]);
        });
    }
    /** Reconcile accepted records from existing signed inbox statuses, without any provider send. */
    public function reconcile(int $limit=50): int {
        $limit=max(1,min(200,$limit));$rows=$this->all("SELECT id,vendor_id,integration_id,inbox_synced FROM sk_extwa_messages WHERE wamid IS NOT NULL AND status IN('accepted','delivered') ORDER BY COALESCE(status_checked_at,created_at) ASC LIMIT $limit");$n=0;
        foreach($rows as $r){try{
            if(!$r['inbox_synced'])$this->mirror($r['id']);
            $this->sync_status($r['id'],(int)$r['vendor_id'],(int)$r['integration_id']);
            // Keep polling fairly without changing stated delivery state.
            $this->q('UPDATE sk_extwa_messages SET status_checked_at=? WHERE id=? AND vendor_id=? AND integration_id=?',[$this->now(),$r['id'],$r['vendor_id'],$r['integration_id']]);$n++;
        }catch(Throwable $e){log_message('error','External API inbox reconciliation failed');}}
        return $n;
    }
    public function cleanup(): void {
        $now=$this->now();
        $this->q('UPDATE sk_extwa_media SET cipher=NULL WHERE expires_at<=? AND cipher IS NOT NULL',[$now]);
        $this->q("UPDATE sk_extwa_messages SET params_cipher=NULL WHERE created_at<=? AND status IN('accepted','delivered','read','failed','unknown') AND params_cipher IS NOT NULL",[gmdate('Y-m-d H:i:s',time()-30*86400)]);
        $this->q('DELETE FROM sk_extwa_rate WHERE expires_at<?',[$now]);
        $this->q('DELETE FROM sk_extwa_nonces WHERE expires_at<?',[$now]);
    }
    public function admin_summary(int $v): array {
        $this->require_ready();if($v<1)Sk_External_wa_rules::fail('business_scope_required',403);
        return ['accounts'=>$this->admin_accounts($v),'templates'=>$this->admin_templates($v),
            'integrations'=>$this->all('SELECT id,name,account_id,phone_number_id,waba_id,status,created_at FROM sk_extwa_integrations WHERE vendor_id=? ORDER BY id DESC LIMIT 100',[$v]),
            'credentials'=>$this->all('SELECT id,integration_id,key_prefix,expires_at,revoked_at FROM sk_extwa_credentials WHERE vendor_id=? ORDER BY id DESC LIMIT 100',[$v]),
            'grants'=>$this->all('SELECT g.integration_id,g.template_id,g.enabled,t.name,t.language FROM sk_extwa_template_grants g LEFT JOIN wa_cloud_templates t ON t.id=g.template_id AND t.vendor_id=g.vendor_id WHERE g.vendor_id=? ORDER BY g.id DESC LIMIT 200',[$v]),
            'consents'=>$this->all('SELECT c.id,c.phone_e164,c.account_id,c.template_id,c.status,c.evidence_ref,c.granted_at,c.expires_at,c.revoked_at FROM sk_extwa_consents c WHERE c.vendor_id=? ORDER BY id DESC LIMIT 100',[$v]),
            'contacts'=>$this->all('SELECT public_id,phone_e164,display_name,user_id,created_at FROM sk_extwa_contacts WHERE vendor_id=? ORDER BY id DESC LIMIT 100',[$v]),
            'messages'=>$this->all('SELECT id,template_name,language,status,error_code,inbox_synced,created_at,updated_at FROM sk_extwa_messages WHERE vendor_id=? ORDER BY created_at DESC LIMIT 100',[$v]),
            'campaigns'=>$this->report_rows($v,null,gmdate('Y-m'))];
    }
}
