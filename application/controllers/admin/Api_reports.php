<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH.'controllers/admin/Sk_Base.php';
require_once APPPATH.'libraries/Sk_External_wa_rules.php';

class Api_reports extends Sk_Base {
    private int $vendorId;
    public function __construct(){
        parent::__construct();
        $this->vendorId=$this->scoped_vendor_id();
        if($this->vendorId<1||!in_array(strtolower((string)($this->admin['role']??'')),['vendor','vendor_admin','admin','superadmin'],true))show_error('Business scope required',403);
        $this->load->helper('sk_dotenv');$this->load->model('Sk_External_wa_model','external_wa');
    }
    private function number($value): int {
        if(!is_string($value)||!preg_match('/^[1-9][0-9]{0,4}$/D',$value)||(int)$value>10000)Sk_External_wa_rules::fail('invalid_page');
        return (int)$value;
    }
    public function validate(): void {
        if(strtoupper($this->input->method(true))!=='POST')show_error('Method not allowed',405);
        $this->output->set_header('Cache-Control: no-store, private, max-age=0');
        $valid=false;$error='';
        try{
            $raw=$this->input->post('request_json',false);
            if(!is_string($raw))Sk_External_wa_rules::fail('invalid_request_size');
            Sk_External_wa_rules::request(Sk_External_wa_rules::json_object($raw));$valid=true;
        }catch(Sk_External_wa_error $e){$error=$e->reason;}
        catch(Throwable $e){$error='validation_unavailable';}
        $this->render('api_integrations/report_validation',['title'=>'API Request Validation','valid'=>$valid,'error'=>$error]);
    }
    public function index(): void {
        if(strtoupper($this->input->method(true))!=='GET')show_error('Method not allowed',405);
        $this->output->set_header('Cache-Control: no-store, private, max-age=0');
        $month=gmdate('Y-m');$page=1;$messagePage=1;$campaign=null;$ready=false;$data=[];$error='';
        try{
            $q=$this->input->get(null,false);if(!is_array($q))$q=[];
            foreach($q as $key=>$value)if(!in_array($key,['month','page','campaign','message_page'],true)||!is_string($value))Sk_External_wa_rules::fail('invalid_report_filter');
            $month=$q['month']??$month;if(!preg_match('/^20[0-9]{2}-(0[1-9]|1[0-2])$/D',$month))Sk_External_wa_rules::fail('invalid_report_month');
            $page=$this->number($q['page']??'1');$messagePage=$this->number($q['message_page']??'1');
            $campaign=isset($q['campaign'])?Sk_External_wa_rules::public_id($q['campaign'],'cmp'):null;
            if($campaign===null&&isset($q['message_page']))Sk_External_wa_rules::fail('invalid_report_filter');
            $ready=$this->external_wa->ready();
            if($ready)$data=$this->external_wa->vendor_report($this->vendorId,$month,$page,$campaign,$messagePage);
        }catch(Sk_External_wa_error $e){$error=$e->reason;http_response_code($e->http);}
        catch(Throwable $e){$ready=false;$error='report_unavailable';http_response_code(503);log_message('error','External API report unavailable');}
        $this->render('api_integrations/reports',['title'=>'External API Reports','month'=>$month,'page'=>$page,'message_page'=>$messagePage,'ready'=>$ready,'data'=>$data,'error'=>$error,'api_enabled'=>Sk_External_wa_rules::flag('TAP_WA_EXTERNAL_API_ENABLED'),'worker_enabled'=>Sk_External_wa_rules::flag('TAP_WA_EXTERNAL_DISPATCH_ENABLED')]);
    }
}
