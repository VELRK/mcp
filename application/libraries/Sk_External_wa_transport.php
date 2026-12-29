<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH.'libraries/Sk_External_wa_rules.php';

/**
 * Exact-account Meta transport. The legacy library can fall back to shared credentials,
 * retry registration and mirror unscoped conversations: those behaviors are not used here.
 * No redirect, arbitrary URL, arbitrary payload or automated retry.
 */
final class Sk_External_wa_transport {
    private array $a;
    private string $base;
    public function __construct(array $account) {
        $version=Sk_External_wa_rules::env('TAP_WA_API_GRAPH_VERSION',Sk_External_wa_rules::env('WA_CLOUD_API_VERSION'));
        if(!preg_match('/^v[1-9][0-9]{0,2}\.[0-9]{1,2}$/D',$version)||!function_exists('curl_init'))
            Sk_External_wa_rules::fail('provider_transport_unavailable',503);
        foreach(['phone_number_id','waba_id'] as $key)if(!preg_match('/^[1-9][0-9]{3,127}$/D',(string)($account[$key]??'')))Sk_External_wa_rules::fail('sender_unavailable',403);
        if(!is_string($account['access_token']??null)||trim($account['access_token'])===''||preg_match('/[\r\n]/',$account['access_token']))
            Sk_External_wa_rules::fail('sender_unavailable',403);
        $this->a=$account;$this->base='https://graph.facebook.com/'.$version.'/';
    }
    private function request(string $method,string $path,$body=null,bool $multipart=false): array {
        $ch=curl_init($this->base.$path);$raw='';
        if($ch===false)throw new RuntimeException('Provider transport unavailable');
        $headers=['Authorization: Bearer '.$this->a['access_token'],'Accept: application/json'];
        if(!$multipart)$headers[]='Content-Type: application/json';
        $opts=[
            CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>$headers,
            CURLOPT_CONNECTTIMEOUT=>7,CURLOPT_TIMEOUT=>$multipart?60:35,
            CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
            CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_RETURNTRANSFER=>false,
            CURLOPT_WRITEFUNCTION=>static function($curl,$chunk)use(&$raw){
                if(strlen($raw)+strlen($chunk)>524288)return 0;
                $raw.=$chunk;return strlen($chunk);
            },
        ];
        if($body!==null)$opts[CURLOPT_POSTFIELDS]=$multipart?$body:Sk_External_wa_rules::encode($body);
        try{
            if(!curl_setopt_array($ch,$opts))throw new RuntimeException('Provider transport unavailable');
            $ok=curl_exec($ch);$errno=curl_errno($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
        }finally{curl_close($ch);}
        $json=json_decode($raw,true);
        return ['transport_ok'=>$ok!==false&&$errno===0,'http'=>$http,'json'=>is_array($json)?$json:[]];
    }
    public function verify_template(array $s): void {
        $qs=http_build_query(['name'=>$s['name'],'fields'=>'id,name,language,status,category,components,parameter_format','limit'=>100],'','&',PHP_QUERY_RFC3986);
        $r=$this->request('GET',$this->a['waba_id'].'/message_templates?'.$qs);
        if(!$r['transport_ok']||$r['http']<200||$r['http']>=300||!is_array($r['json']['data']??null))Sk_External_wa_rules::fail('meta_template_check_failed',503);
        $matches=[];
        foreach($r['json']['data'] as $row){if(is_array($row)&&(string)($row['id']??'')===$s['meta_id']&&($row['name']??'')===$s['name']&&($row['language']??'')===$s['language'])$matches[]=$row;}
        if(count($matches)!==1)Sk_External_wa_rules::fail('meta_template_not_in_sender_waba',422);
        $current=Sk_External_wa_rules::remote_schema($matches[0]);
        if(!hash_equals($s['hash'],$current['hash']))Sk_External_wa_rules::fail('meta_template_version_changed',422);
    }
    public function upload_pdf(string $bytes): string {
        Sk_External_wa_rules::pdf_bytes($bytes);
        $dir=realpath(Sk_External_wa_rules::env('TAP_WA_API_PRIVATE_TMP',sys_get_temp_dir()));
        $web=defined('FCPATH')?realpath(FCPATH):null;
        if(!$dir||!is_dir($dir)||!is_writable($dir)||!$web||$dir===$web||strpos($dir,$web.DIRECTORY_SEPARATOR)===0)
            Sk_External_wa_rules::fail('private_temp_unavailable',503);
        $path=tempnam($dir,'tap-wa-');
        if(!$path||dirname($path)!==$dir){if($path)@unlink($path);Sk_External_wa_rules::fail('private_temp_unavailable',503);}
        try{
            if(!chmod($path,0600)||file_put_contents($path,$bytes,LOCK_EX)!==strlen($bytes))Sk_External_wa_rules::fail('private_temp_unavailable',503);
            $r=$this->request('POST',$this->a['phone_number_id'].'/media',['messaging_product'=>'whatsapp','type'=>'application/pdf',
                'file'=>new CURLFile($path,'application/pdf','report.pdf')],true);
            $id=$r['json']['id']??null;
            // A successful upload alone is not a customer send.
            if(!$r['transport_ok']||$r['http']<200||$r['http']>=300||!is_string($id)||!preg_match('/^[A-Za-z0-9_-]{1,190}$/D',$id))
                Sk_External_wa_rules::fail('meta_document_upload_failed',503);
            return $id;
        }finally{@unlink($path);}
    }
    public function send(string $phone,array $s,array $values,?string $providerMedia): array {
        $phone=Sk_External_wa_rules::phone($phone);
        Sk_External_wa_rules::validate_values($s,$values,$providerMedia);
        $components=Sk_External_wa_rules::components($s,$values,$providerMedia);
        $tpl=['name'=>$s['name'],'language'=>['code'=>$s['language']]];
        if($components)$tpl['components']=$components;
        // Exactly one provider POST. Do not retry HTTP 5xx, timeouts, redirects, 429 or missing WAMID.
        $r=$this->request('POST',$this->a['phone_number_id'].'/messages',[
            'messaging_product'=>'whatsapp','recipient_type'=>'individual','to'=>substr($phone,1),'type'=>'template','template'=>$tpl
        ]);
        $wamid=$r['json']['messages'][0]['id']??null;
        if($r['transport_ok']&&$r['http']>=200&&$r['http']<300&&is_string($wamid)&&preg_match('/^wamid\.[A-Za-z0-9_:.+=\/-]{1,180}$/D',$wamid))
            return ['status'=>'accepted','wamid'=>$wamid,'reason'=>''];
        if($r['transport_ok']&&$r['http']>=400&&$r['http']<500&&!in_array($r['http'],[408,429],true)&&is_array($r['json']['error']??null))
            return ['status'=>'failed','wamid'=>null,'reason'=>'meta_rejected'];
        return ['status'=>'unknown','wamid'=>null,'reason'=>'provider_result_uncertain'];
    }
}
