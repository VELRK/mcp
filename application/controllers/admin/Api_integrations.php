<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH.'controllers/admin/Sk_Base.php';
require_once APPPATH.'libraries/Sk_External_wa_rules.php';

class Api_integrations extends Sk_Base {
    private int $vendorId;
    public function __construct(){
        parent::__construct();
        $this->vendorId=$this->scoped_vendor_id();
        if($this->vendorId<1||!in_array(strtolower((string)($this->admin['role']??'')),['vendor','vendor_admin','admin','superadmin'],true))show_error('Business scope required',403);
        $this->load->helper('sk_dotenv');
        $this->load->model('Sk_External_wa_model','external_wa');
    }
    private function page(string $notice='',string $error='',array $key=[]): void {
        $this->output->set_header('Cache-Control: no-store, private, max-age=0');
        $nonce=bin2hex(random_bytes(24));$this->session->set_userdata('tap_extwa_nonce',$nonce);
        $ready=false;$data=[];
        try{$ready=$this->external_wa->ready();if($ready)$data=$this->external_wa->admin_summary($this->vendorId);}
        catch(Throwable $e){$ready=false;$error='api_schema_not_ready';}
        $this->render('api_integrations/index',['title'=>'External WhatsApp API','ready'=>$ready,'api_enabled'=>Sk_External_wa_rules::flag('TAP_WA_EXTERNAL_API_ENABLED'),'worker_enabled'=>Sk_External_wa_rules::flag('TAP_WA_EXTERNAL_DISPATCH_ENABLED'),'data'=>$data,'nonce'=>$nonce,'notice'=>$notice,'error'=>$error,'key'=>$key]);
    }
    public function index(): void {$this->page();}
    private function field(string $name): string {$v=$this->input->post($name,false);return is_string($v)?$v:'';}
    private function number(string $name): int {$v=$this->field($name);if(!preg_match('/^[1-9][0-9]{0,9}$/D',$v))Sk_External_wa_rules::fail('invalid_identifier');return (int)$v;}
    public function action(): void {
        if(strtoupper($this->input->method(true))!=='POST')show_error('Method not allowed',405);
        $nonce=(string)$this->session->userdata('tap_extwa_nonce');
        if(!$nonce||!hash_equals($nonce,$this->field('nonce')))show_error('Form expired. Reload the integrations page.',403);
        $this->session->unset_userdata('tap_extwa_nonce');
        $v=$this->vendorId;$actor='admin:'.(int)($this->admin['id']??0).':vendor:'.$v;$key=[];
        try{
            if(!$this->external_wa->ready())Sk_External_wa_rules::fail('api_schema_not_ready',503);
            switch($this->field('action')){
                case 'create':$key=$this->external_wa->create_integration($v,$this->number('account'),$this->number('template'),$this->field('name'),$actor);break;
                case 'rotate':$key=$this->external_wa->rotate($v,$this->number('integration'));break;
                case 'disable':$this->external_wa->disable($v,$this->number('integration'));break;
                case 'grant':case 'revoke_grant':$this->external_wa->set_grant($v,$this->number('integration'),$this->number('template'),$this->field('action')==='grant');break;
                case 'attest':
                    if($this->field('attestation')!=='yes')Sk_External_wa_rules::fail('consent_attestation_required');
                    $this->external_wa->attest_consent($v,$this->number('account'),$this->number('template'),$this->field('phone'),$this->field('reference'),$this->field('method'),$this->field('granted'),$this->field('expires'),$actor);break;
                case 'revoke_consent':$this->external_wa->revoke_consent($v,$this->number('consent'),$actor);break;
                default:Sk_External_wa_rules::fail('unknown_action');
            }
            $this->page('Saved successfully.','',$key);
        }catch(Sk_External_wa_error $e){$this->page('',$e->reason);}
        catch(Throwable $e){log_message('error','External API administration failed');$this->page('','service_unavailable');}
    }
}
