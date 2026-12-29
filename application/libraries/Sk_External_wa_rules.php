<?php
defined('BASEPATH') OR exit('No direct script access allowed');

final class Sk_External_wa_error extends RuntimeException {
    public int $http;
    public string $reason;
    public function __construct(string $reason,int $http=400) {
        $this->reason=$reason;$this->http=$http;parent::__construct($reason);
    }
}

/** Strict request/template validation, cryptography and secure PDF preflight. No network calls. */
final class Sk_External_wa_rules {
    public const MAX_JSON=16384, MAX_PDF=5242880, MAX_PARAMS=20;
    public static function env(string $key,string $default=''): string {
        if(function_exists('sk_env')) return sk_env($key,$default);
        $v=getenv($key);return $v===false?$default:(string)$v;
    }
    public static function flag(string $key): bool {return filter_var(self::env($key),FILTER_VALIDATE_BOOLEAN);}
    public static function now(): string {return gmdate('Y-m-d H:i:s');}
    public static function opaque(string $kind): string {return $kind.'_'.bin2hex(random_bytes(16));}
    public static function fail(string $reason,int $http=400): void {throw new Sk_External_wa_error($reason,$http);}
    public static function encode($value): string {return json_encode($value,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);}

    private static function ws(string $s,int &$i): void {
        while($i<strlen($s)&&strpos(" \r\n\t",$s[$i])!==false)$i++;
    }
    private static function readString(string $s,int &$i): string {
        $start=$i++;
        while($i<strlen($s)){
            $ch=$s[$i++];
            if($ch==='\\'){$i++;continue;}
            if($ch==='"')return substr($s,$start,$i-$start);
        }
        self::fail('invalid_json');return '';
    }
    /** Called only after json_decode validates grammar; detects duplicate object keys including escaped forms. */
    private static function scanValue(string $s,int &$i,int $depth): void {
        if($depth>8)self::fail('invalid_json_depth');
        self::ws($s,$i);$ch=$s[$i]??'';
        if($ch==='{'){
            $i++;self::ws($s,$i);$seen=[];
            if(($s[$i]??'')==='}'){$i++;return;}
            while(true){
                self::ws($s,$i);
                $key=json_decode(self::readString($s,$i),true,4,JSON_THROW_ON_ERROR);
                $encoded=base64_encode((string)$key);
                if(isset($seen[$encoded]))self::fail('duplicate_json_key');
                $seen[$encoded]=true;self::ws($s,$i);$i++;self::scanValue($s,$i,$depth+1);self::ws($s,$i);
                if(($s[$i++]??'')==='}')return;
            }
        }
        if($ch==='['){
            $i++;self::ws($s,$i);
            if(($s[$i]??'')===']'){$i++;return;}
            while(true){self::scanValue($s,$i,$depth+1);self::ws($s,$i);if(($s[$i++]??'')===']')return;}
        }
        if($ch==='"'){self::readString($s,$i);return;}
        while($i<strlen($s)&&strpos(" ,]}\r\n\t",$s[$i])===false)$i++;
    }
    public static function json_object(string $raw): object {
        if($raw===''||strlen($raw)>self::MAX_JSON)self::fail('invalid_request_size',413);
        try{$v=json_decode($raw,false,12,JSON_THROW_ON_ERROR);}catch(JsonException $e){self::fail('invalid_json');}
        if(!is_object($v))self::fail('json_object_required');
        $i=0;self::scanValue($raw,$i,0);
        return $v;
    }
    public static function text($value,int $max,string $reason): string {
        if(!is_string($value)||trim($value)===''||strlen($value)>$max||!preg_match('//u',$value)||preg_match('/[\x00-\x1f\x7f]/u',$value))self::fail($reason);
        return $value;
    }
    public static function phone($phone): string {
        if(!is_string($phone)||!preg_match('/^\+[1-9][0-9]{7,14}$/D',$phone))self::fail('invalid_e164_phone');
        // Format only. Do not claim this proves a reachable or assigned recipient.
        if(class_exists('libphonenumber\\PhoneNumberUtil')){
            try{$util=\libphonenumber\PhoneNumberUtil::getInstance();if(!$util->isValidNumber($util->parse($phone,null)))self::fail('invalid_e164_phone');}
            catch(Sk_External_wa_error $e){throw $e;}catch(Throwable $e){self::fail('invalid_e164_phone');}
        }
        return $phone;
    }
    public static function name($name): string {
        if(!is_string($name)||!preg_match('/^[a-z0-9_]{1,190}$/D',$name))self::fail('invalid_template_name');return $name;
    }
    public static function lang($lang): string {
        if(!is_string($lang)||!preg_match('/^[a-z]{2,3}(?:_[A-Z]{2})?$/D',$lang))self::fail('invalid_language');return $lang;
    }
    public static function idempotency($key): string {
        if(!is_string($key)||!preg_match('/^[A-Za-z0-9._:-]{16,128}$/D',$key))self::fail('invalid_idempotency_key');return hash('sha256',$key);
    }
    public static function public_id($id,string $kind): string {
        if(!is_string($id)||!preg_match('/^'.preg_quote($kind,'/').'_[a-f0-9]{32}$/D',$id))self::fail('invalid_identifier');return $id;
    }
    public static function request(object $o): array {
        $a=get_object_vars($o);$allowed=['template_name','phone_number','parameters','language','media_id'];
        foreach(array_keys($a) as $k)if(!in_array($k,$allowed,true))self::fail('unknown_field');
        foreach(['template_name','phone_number','parameters'] as $k)if(!array_key_exists($k,$a))self::fail('required_field');
        $params=$a['parameters'];
        if(is_object($params)){
            $map=get_object_vars($params);$params=[];
            for($i=1;$i<=count($map);$i++){if(!array_key_exists((string)$i,$map))self::fail('invalid_parameter_positions');$params[]=$map[(string)$i];}
        }
        if(!is_array($params)||count($params)>self::MAX_PARAMS||array_values($params)!==$params)self::fail('invalid_parameters');
        foreach($params as $v)self::text($v,512,'invalid_parameter_value');
        return ['template_name'=>self::name($a['template_name']),'phone_number'=>self::phone($a['phone_number']),
            'language'=>array_key_exists('language',$a)?self::lang($a['language']):null,
            'parameters'=>$params,'media_id'=>array_key_exists('media_id',$a)?self::public_id($a['media_id'],'med'):null];
    }
    public static function token(): array {
        $prefix=bin2hex(random_bytes(8));$secret='tap_'.$prefix.'_'.bin2hex(random_bytes(32));
        return ['prefix'=>$prefix,'token'=>$secret,'hash'=>hash('sha256',$secret)];
    }
    public static function bearer($header): array {
        if(!is_string($header)||!preg_match('/^Bearer (tap_([a-f0-9]{16})_[a-f0-9]{64})$/D',$header,$m))self::fail('unauthorized',401);
        return ['prefix'=>$m[2],'hash'=>hash('sha256',$m[1])];
    }
    public static function signing_secret(): string {return bin2hex(random_bytes(32));}
    /** Canonical path is the published API route, never an alternate CI controller/URL alias. */
    public static function canonical_uri(string $uri): array {
        if(strlen($uri)>2048||strpos($uri,'#')!==false||strpos($uri,'?')!==strrpos($uri,'?'))self::fail('invalid_request_target');
        [$path,$query]=array_pad(explode('?',$uri,2),2,'');
        if(!preg_match('#^/api/v1/whatsapp/(?:templates(?:/[a-z0-9_]{1,190})?|media|messages/(?:template|msg_[0-9a-f]{32})|campaigns(?:/cmp_[0-9a-f]{32}/messages)?)$#D',$path))self::fail('invalid_request_target');
        $pairs=[];
        if($query!==''){
            foreach(explode('&',$query) as $p){
                if(!preg_match('/^(language|month|page)=([A-Za-z0-9_-]{1,20})$/D',$p,$m)||isset($pairs[$m[1]]))self::fail('invalid_request_target');
                $pairs[$m[1]]=$m[2];
            }
        }
        ksort($pairs,SORT_STRING);$normalized=http_build_query($pairs,'','&',PHP_QUERY_RFC3986);
        return ['path'=>$path,'query'=>$normalized,'pairs'=>$pairs];
    }
    /** Sender signs exact bytes, including whitespace. Nonce must change for every HTTP attempt. */
    public static function signature_input(string $method,string $path,string $query,string $digest,string $idem,string $timestamp,string $nonce): string {
        return implode("\n",['TAP-WA-HMAC-V1',$method,$path,$query,$digest,$idem,$timestamp,$nonce]);
    }
    public static function signing_headers(array $h,int $now): array {
        $time=$h['timestamp']??'';$nonce=$h['nonce']??'';$sig=$h['signature']??'';
        if(!is_string($time)||!preg_match('/^[1-9][0-9]{9}$/D',$time)||abs($now-(int)$time)>300||
            !is_string($nonce)||!preg_match('/^[a-f0-9]{32,64}$/D',$nonce)||
            !is_string($sig)||!preg_match('/^v1=([a-f0-9]{64})$/D',$sig,$m))self::fail('invalid_signature',401);
        return ['timestamp'=>$time,'nonce'=>$nonce,'signature'=>$m[1]];
    }
    public static function verify_signature(string $secret,string $input,string $provided): void {
        if(!preg_match('/^[a-f0-9]{64}$/D',$secret)||!hash_equals(hash_hmac('sha256',$input,$secret),$provided))self::fail('invalid_signature',401);
    }
    private static function placeholders(string $text): int {
        preg_match_all('/\{\{([1-9][0-9]*)\}\}/',$text,$m);
        $rest=preg_replace('/\{\{[1-9][0-9]*\}\}/','',$text);
        if(strpos($rest,'{{')!==false||strpos($rest,'}}')!==false)self::fail('unsupported_template_placeholders',422);
        $nums=array_values(array_unique(array_map('intval',$m[1])));sort($nums,SORT_NUMERIC);
        $n=count($nums);
        if($n>self::MAX_PARAMS||($n&&$nums!==range(1,$n)))self::fail('unsupported_template_placeholders',422);
        return $n;
    }
    /** Approved Meta components only, v1 supports positional BODY + static TEXT or DOCUMENT header. */
    public static function remote_schema(array $remote): array {
        if(($remote['status']??'')!=='APPROVED'||!in_array($remote['category']??'',['UTILITY','MARKETING'],true))self::fail('template_not_approved_or_supported',422);
        $id=(string)($remote['id']??'');
        if(!preg_match('/^[1-9][0-9]{3,127}$/D',$id))self::fail('template_metadata_missing',422);
        if(strtoupper((string)($remote['parameter_format']??'POSITIONAL'))!=='POSITIONAL')self::fail('named_parameters_not_supported',422);
        $body=null;$header='NONE';$headerText='';$footer='';$buttons=[];$seen=[];
        if(!is_array($remote['components']??null))self::fail('template_metadata_missing',422);
        foreach($remote['components'] as $c){
            if(!is_array($c))self::fail('unsupported_template_component',422);
            $type=strtoupper((string)($c['type']??''));
            if(isset($seen[$type]))self::fail('duplicate_template_component',422);$seen[$type]=true;
            if($type==='BODY'){
                $body=$c['text']??null;
                if(!is_string($body)||trim($body)===''||strlen($body)>8192)self::fail('template_body_missing',422);
            }elseif($type==='HEADER'){
                $header=strtoupper((string)($c['format']??''));
                if($header==='TEXT'){$headerText=(string)($c['text']??'');if(self::placeholders($headerText)>0)self::fail('dynamic_header_unsupported',422);}
                elseif($header!=='DOCUMENT')self::fail('header_type_unsupported',422);
            }elseif($type==='FOOTER'){
                $footer=(string)($c['text']??'');if(self::placeholders($footer)>0)self::fail('dynamic_footer_unsupported',422);
            }elseif($type==='BUTTONS'){
                if(!is_array($c['buttons']??null)||count($c['buttons'])>10)self::fail('button_type_unsupported',422);
                foreach($c['buttons'] as $b){
                    if(!is_array($b))self::fail('button_type_unsupported',422);
                    $bt=strtoupper((string)($b['type']??''));$label=(string)($b['text']??'');
                    if($bt==='URL'){
                        $value=(string)($b['url']??'');
                        if(!preg_match('#^https://[^\s]+$#D',$value)||self::placeholders($value)>0)self::fail('dynamic_or_unsafe_button_unsupported',422);
                    }elseif($bt==='PHONE_NUMBER'){$value=(string)($b['phone_number']??'');if(!preg_match('/^\+[1-9][0-9]{7,14}$/D',$value))self::fail('button_type_unsupported',422);}
                    else self::fail('button_type_unsupported',422);
                    $buttons[]=['type'=>$bt,'text'=>$label,'value'=>$value];
                }
            }else self::fail('unsupported_template_component',422);
        }
        if($body===null)self::fail('template_body_missing',422);
        $schema=['meta_id'=>$id,'name'=>self::name($remote['name']??null),'language'=>self::lang($remote['language']??null),
            'category'=>$remote['category'],'body'=>$body,'count'=>self::placeholders($body),'header'=>$header,
            'header_text'=>$headerText,'footer'=>$footer,'static_buttons'=>$buttons];
        $schema['hash']=hash('sha256',self::encode($schema));
        return $schema;
    }
    public static function local_schema(array $row): array {
        if(($row['status']??'')!=='APPROVED')self::fail('template_not_approved_or_supported',422);
        try{$remote=json_decode((string)($row['meta_payload']??''),true,32,JSON_THROW_ON_ERROR);}catch(Throwable $e){self::fail('template_metadata_missing',422);}
        if(!is_array($remote))self::fail('template_metadata_missing',422);
        $s=self::remote_schema($remote);
        if((string)($row['meta_id']??'')!==$s['meta_id']||($row['name']??'')!==$s['name']||($row['language']??'')!==$s['language']||
            ($row['category']??'')!==$s['category']||($row['body_text']??'')!==$s['body'])self::fail('template_metadata_mismatch',422);
        return $s;
    }
    public static function validate_values(array $s,array $values,?string $mediaId): void {
        if(count($values)!==$s['count'])self::fail('parameter_count_mismatch',422);
        foreach($values as $v)self::text($v,512,'invalid_parameter_value');
        if(($s['header']==='DOCUMENT')!==($mediaId!==null))self::fail($s['header']==='DOCUMENT'?'document_required':'unexpected_document',422);
        $replace=[];foreach($values as $i=>$v)$replace['{{'.($i+1).'}}']=$v;
        $rendered=strtr($s['body'],$replace);
        if(preg_match_all('/./us',$rendered,$ignore)>1024)self::fail('rendered_body_too_long',422);
    }
    public static function components(array $s,array $values,?string $providerMedia): array {
        $out=[];
        if($s['header']==='DOCUMENT'){
            if(!is_string($providerMedia)||!preg_match('/^[A-Za-z0-9_-]{1,190}$/D',$providerMedia))self::fail('provider_document_missing',422);
            $out[]=['type'=>'header','parameters'=>[['type'=>'document','document'=>['id'=>$providerMedia,'filename'=>'report.pdf']]]];
        }elseif($providerMedia!==null)self::fail('unexpected_document',422);
        if($values)$out[]=['type'=>'body','parameters'=>array_map(static function($v){return ['type'=>'text','text'=>$v];},$values)];
        return $out;
    }
    public static function data_key(): string {
        $key=base64_decode(self::env('TAP_WA_API_DATA_KEY'),true);
        if(!function_exists('sodium_crypto_aead_xchacha20poly1305_ietf_encrypt')||!is_string($key)||strlen($key)!==32)self::fail('secure_storage_unavailable',503);
        return $key;
    }
    public static function encrypt(string $value,string $aad): string {
        $nonce=random_bytes(24);$key=self::data_key();
        return base64_encode($nonce.sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($value,$aad,$nonce,$key));
    }
    public static function decrypt(string $encoded,string $aad): string {
        $raw=base64_decode($encoded,true);if(!is_string($raw)||strlen($raw)<40)self::fail('secure_storage_invalid',503);
        $plain=sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($raw,24),$aad,substr($raw,0,24),self::data_key());
        if($plain===false)self::fail('secure_storage_invalid',503);return $plain;
    }
    public static function pdf_bytes(string $bytes): void {
        if(strlen($bytes)<16||strlen($bytes)>self::MAX_PDF||!preg_match('/^%PDF-[12]\.\d/',$bytes)||
            !preg_match('/%%EOF[\x20\t\r\n]*$/D',$bytes))self::fail('invalid_pdf',422);
        // Conservative application-level rejection of common active/encrypted content, in addition to mandatory malware scan.
        if(preg_match('#/(?:Encrypt|JavaScript|JS|Launch|EmbeddedFile|OpenAction|RichMedia)(?:[\s/<>{}\[\]()])#i',$bytes))self::fail('pdf_active_content_unsupported',422);
    }
    public static function scan_pdf(string $path): string {
        if(!function_exists('finfo_open')||!function_exists('proc_open'))self::fail('pdf_scanner_unavailable',503);
        $size=filesize($path);if($size===false||$size>self::MAX_PDF||$size<16)self::fail('invalid_pdf_size',413);
        $f=finfo_open(FILEINFO_MIME_TYPE);$mime=finfo_file($f,$path);finfo_close($f);
        if($mime!=='application/pdf')self::fail('invalid_pdf_media_type',422);
        $bytes=file_get_contents($path,false,null,0,self::MAX_PDF+1);if(!is_string($bytes))self::fail('media_read_failed',503);
        self::pdf_bytes($bytes);
        $scanner=realpath(self::env('TAP_WA_API_PDF_SCANNER'));
        if(!$scanner||!is_executable($scanner)||!in_array(basename($scanner),['clamscan','clamdscan'],true))self::fail('pdf_scanner_unavailable',503);
        $proc=proc_open([$scanner,'--no-summary',$path],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes,null,null,['bypass_shell'=>true]);
        if(!is_resource($proc))self::fail('pdf_scanner_unavailable',503);
        fclose($pipes[0]);stream_set_blocking($pipes[1],false);stream_set_blocking($pipes[2],false);
        $deadline=microtime(true)+20;$exit=null;
        try{
            do{
                stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);$state=proc_get_status($proc);
                if(!$state['running']){$exit=$state['exitcode'];break;}
                if(microtime(true)>$deadline){proc_terminate($proc,9);break;}
                usleep(25000);
            }while(true);
        }finally{fclose($pipes[1]);fclose($pipes[2]);proc_close($proc);}
        if($exit!==0)self::fail($exit===1?'pdf_scan_rejected':'pdf_scanner_unavailable',$exit===1?422:503);
        if(!hash_equals(hash('sha256',$bytes),hash_file('sha256',$path)))self::fail('media_changed_during_scan',422);
        return $bytes;
    }
}
