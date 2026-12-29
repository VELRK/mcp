<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH.'libraries/Sk_External_wa_rules.php';

/** Dedicated service API. Does NOT inherit legacy JWT, CORS wildcard, session or MCP-token fallback. */
class Sk_External_whatsapp extends CI_Controller {
    private int $responseStatus=500;
    public function __construct(){
        parent::__construct();
        $this->load->database();$this->load->helper('sk_dotenv');$this->load->model('Sk_External_wa_model','external_wa');
    }
    private function respond(array $payload,int $status): void {
        $this->responseStatus=$status;
        // CI3's CGI status helper may emit only a Status header; set the native
        // HTTP code as well, including at final output below.
        http_response_code($status);
        $this->output->set_content_type('application/json','utf-8')
            ->set_header('Cache-Control: no-store, private, max-age=0')
            ->set_header('X-Content-Type-Options: nosniff')
            ->set_output(Sk_External_wa_rules::encode($payload));
        if($status===429)$this->output->set_header('Retry-After: 60');
        if($status===401)$this->output->set_header('WWW-Authenticate: Bearer realm="Talk AI Pilot"');
    }
    /** CI_Output calls this when emitting the final body. Keep this API's status authoritative. */
    public function _output(string $body): void {
        http_response_code($this->responseStatus);
        echo $body;
    }
    private function handle(string $method,callable $fn): void {
        try{
            if(strtoupper($this->input->method(true))!==$method)Sk_External_wa_rules::fail('method_not_allowed',405);
            // Require the web server's TLS indicator; never trust caller-controlled X-Forwarded-Proto.
            $https=strtolower((string)($_SERVER['HTTPS']??''));
            if(!in_array($https,['on','1'],true)&&(int)($_SERVER['SERVER_PORT']??0)!==443)Sk_External_wa_rules::fail('https_required',403);
            if(!Sk_External_wa_rules::flag('TAP_WA_EXTERNAL_API_ENABLED'))Sk_External_wa_rules::fail('api_disabled',503);
            $auth=$this->external_wa->authenticate((string)$this->input->get_request_header('Authorization',false));
            $this->external_wa->request_quota($auth);
            [$payload,$status]=$fn($auth);$this->respond(['success'=>true]+$payload,$status);
        }catch(Sk_External_wa_error $e){$this->respond(['success'=>false,'error'=>$e->reason],$e->http);}
        catch(Throwable $e){log_message('error','External WhatsApp API request failed');$this->respond(['success'=>false,'error'=>'service_unavailable'],503);}
    }
    private function query(array $allowed): array {
        $q=$this->input->get(null,false);if(!is_array($q))$q=[];
        foreach($q as $k=>$v)if(!in_array($k,$allowed,true)||!is_string($v))Sk_External_wa_rules::fail('unknown_query_parameter');
        return $q;
    }
    private function json_body(): object {
        $type=strtolower(trim(explode(';',(string)$this->input->get_request_header('Content-Type',false))[0]));
        if($type!=='application/json')Sk_External_wa_rules::fail('application_json_required',415);
        if((int)($_SERVER['CONTENT_LENGTH']??0)>Sk_External_wa_rules::MAX_JSON)Sk_External_wa_rules::fail('invalid_request_size',413);
        $raw=file_get_contents('php://input',false,null,0,Sk_External_wa_rules::MAX_JSON+1);
        if(!is_string($raw))Sk_External_wa_rules::fail('invalid_json');
        return Sk_External_wa_rules::json_object($raw);
    }
    public function templates($name=null): void {
        $this->handle('GET',function($auth)use($name){
            $q=$this->query(['language']);
            $n=$name!==null?Sk_External_wa_rules::name($name):null;$l=isset($q['language'])?Sk_External_wa_rules::lang($q['language']):null;
            return [['templates'=>$this->external_wa->templates($auth,$n,$l)],200];
        });
    }
    public function upload(): void {
        $this->handle('POST',function($auth){
            $this->query([]);
            $type=strtolower((string)$this->input->get_request_header('Content-Type',false));
            if(strpos($type,'multipart/form-data;')!==0)Sk_External_wa_rules::fail('multipart_required',415);
            if((int)($_SERVER['CONTENT_LENGTH']??0)>Sk_External_wa_rules::MAX_PDF+65536)Sk_External_wa_rules::fail('invalid_pdf_size',413);
            if(!empty($_POST)||array_keys($_FILES)!==['file'])Sk_External_wa_rules::fail('one_pdf_file_required');
            $f=$_FILES['file'];
            if(!is_array($f)||($f['error']??null)!==UPLOAD_ERR_OK||!is_string($f['tmp_name']??null)||
                !is_uploaded_file($f['tmp_name'])||!is_int($f['size']??null)||$f['size']>Sk_External_wa_rules::MAX_PDF)
                Sk_External_wa_rules::fail('invalid_pdf_upload',422);
            return [$this->external_wa->upload_pdf($auth,$f['tmp_name']),201];
        });
    }
    public function send(): void {
        $this->handle('POST',function($auth){
            $this->query([]);$request=Sk_External_wa_rules::request($this->json_body());
            $idem=Sk_External_wa_rules::idempotency($this->input->get_request_header('Idempotency-Key',false));
            $result=$this->external_wa->enqueue($auth,$request,$idem);
            return [$result,$result['duplicate']?200:202];
        });
    }
    public function message($id=''): void {
        $this->handle('GET',function($auth)use($id){
            $this->query([]);return [$this->external_wa->status($auth,Sk_External_wa_rules::public_id($id,'msg')),200];
        });
    }
    public function campaigns(): void {
        $this->handle('GET',function($auth){
            $q=$this->query(['month']);return [['campaigns'=>$this->external_wa->reports($auth,$q['month']??gmdate('Y-m')),'timezone'=>'UTC'],200];
        });
    }
    public function campaign_messages($campaign=''): void {
        $this->handle('GET',function($auth)use($campaign){
            $q=$this->query(['page']);$page=$q['page']??'1';
            if(!preg_match('/^[1-9][0-9]{0,3}$/D',$page))Sk_External_wa_rules::fail('invalid_page');
            return [['messages'=>$this->external_wa->campaign_messages($auth,Sk_External_wa_rules::public_id($campaign,'cmp'),(int)$page),'page'=>(int)$page],200];
        });
    }
}
