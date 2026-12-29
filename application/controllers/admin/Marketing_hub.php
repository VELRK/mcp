<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH.'controllers/admin/Sk_Base.php';
require_once APPPATH.'libraries/Sk_Marketing_rules.php';

/** Admin Marketing Hub. All mutations are POST + application CSRF protection. */
class Marketing_hub extends Sk_Base {
    public function __construct() {
        parent::__construct();
        $role=strtolower((string)($this->admin['role']??''));
        if (!$this->is_super_admin() && (!$this->current_vendor_id() || !in_array($role,['vendor','vendor_admin','admin','superadmin'],true))) {
            show_error('Marketing Hub is available to business administrators.',403);
        }
        $this->load->model('Sk_Marketing_hub_model','marketing');
    }
    private function param(string $key,bool $post=false,string $default=''): string {
        $v=$post?$this->input->post($key,false):$this->input->get($key,false);
        return is_scalar($v)?trim((string)$v):$default;
    }
    private function context(bool $post=false): array {
        $v=(int)$this->current_vendor_id();
        $vendors=[];
        if ($this->is_super_admin()) {
            $v=(int)$this->param('vendor',$post);
            $vendors=$this->db->select('id,business_name,owner_name')->order_by('business_name')->get('vendors')->result_array();
            $valid=array_map(static function($r){return (int)$r['id'];},$vendors);
            if (!in_array($v,$valid,true)) $v=0;
        }
        $accounts=$v>0?$this->marketing->accounts($v):[];
        $p=$this->param('number',$post);
        $available=array_column($accounts,'phone_number_id');
        if ($p===''&&!$post&&count($available)===1) $p=(string)$available[0];
        if (!in_array($p,$available,true)) $p='';
        return [$v,$p,$vendors,$accounts];
    }
    private function url_for(int $v,string $p,string $tab='overview',int $journey=0): string {
        return site_url('admin/marketing-hub').'?'.http_build_query(['vendor'=>$v,'number'=>$p,'tab'=>$tab,'journey'=>$journey]);
    }
    public function index() {
        $ready=$this->marketing->ready();
        [$v,$p,$vendors,$accounts]=$this->context();
        $tab=$this->param('tab',false,'overview');
        if (!in_array($tab,['overview','sources','leads','journeys','tasks'],true)) $tab='overview';
        $data=['title'=>'Marketing Hub | Talk AI Pilot','ready'=>$ready,'vendor_id'=>$v,'number'=>$p,'vendors'=>$vendors,
          'accounts'=>$accounts,'tab'=>$tab,'worker_enabled'=>Sk_Marketing_rules::flag('TAP_MARKETING_WORKER_ENABLED')];
        if ($ready&&$v>0&&$p!=='') {
            try {
                $data['sources']=$this->marketing->source_list($v,$p);
                if ($tab==='overview') {
                    $from=$this->param('from',false,gmdate('Y-m-01'));
                    $to=$this->param('to',false,gmdate('Y-m-d'));
                    $currency=$this->param('currency',false,'INR');
                    $attr=$this->param('attribution',false,'first')==='last'?'last':'first';
                    $data+=['from'=>$from,'to'=>$to,'currency'=>$currency,'attribution'=>$attr,
                        'report'=>$this->marketing->dashboard($v,$p,$from,$to,$currency,$attr),
                        'costs'=>$this->marketing->costs($v,$p),'conversions'=>$this->marketing->conversions($v,$p)];
                } elseif ($tab==='leads') {
                    $page=max(1,(int)$this->param('page',false,'1'));$stage=$this->param('stage');
                    $data+=['leads'=>$this->marketing->leads($v,$p,$stage,$page),'page'=>$page,'stage_filter'=>$stage];
                } elseif ($tab==='journeys') {
                    $id=max(0,(int)$this->param('journey'));
                    $data['journeys']=$this->marketing->journey_list($v,$p);
                    $data['journey']=$this->marketing->journey($v,$p,$id);
                    if (!$data['journey']) show_404();
                } elseif ($tab==='tasks') {
                    $data['tasks']=$this->marketing->tasks($v,$p);
                }
            } catch(InvalidArgumentException $e) { $data['error']=$e->getMessage(); }
            catch(Throwable $e) { log_message('error','Marketing Hub view failed');$data['error']='Could not load marketing data. Check schema and configuration.'; }
        }
        $this->render('marketing_hub/index',$data);
    }
    public function action() {
        if (strtoupper($this->input->method(true))!=='POST') { show_error('POST required.',405);return; }
        if (!$this->marketing->ready()) { show_error('Marketing Hub is not enabled or migration is missing.',503);return; }
        [$v,$p]=$this->context(true);
        if ($v<1||$p==='') { show_error('Choose an active number in your workspace.',403);return; }
        $action=$this->param('action',true);$tab='overview';$id=0;
        try {
            switch($action) {
                case 'source':
                    $tab='sources';$this->marketing->create_source($v,$p,$this->param('label',true),$this->param('channel',true));break;
                case 'manual_lead':
                    $tab='leads';
                    if ($this->param('attest',true)!=='1') throw new InvalidArgumentException('Confirm this is an actual enquiry received by your business.');
                    if (!$this->marketing->record_manual($v,$p,$this->param('peer',true),(int)$this->param('source',true),$this->param('reference',true),$this->param('body',true)))
                        throw new InvalidArgumentException('This enquiry evidence reference is already recorded.');
                    break;
                case 'stage':
                    $tab='leads';$this->marketing->change_stage($v,$p,(int)$this->param('lead',true),$this->param('stage',true));break;
                case 'suppress':
                    $tab='leads';$this->marketing->suppress($v,$p,(int)$this->param('lead',true));break;
                case 'conversion':
                    $tab='leads';$this->marketing->record_conversion($v,$p,(int)$this->param('lead',true),
                        $this->param('reference',true),$this->param('kind',true),$this->param('amount',true),
                        $this->param('currency',true),$this->param('date',true));break;
                case 'cost':
                    $this->marketing->record_cost($v,$p,(int)$this->param('source',true),$this->param('date',true),
                        $this->param('currency',true),$this->param('amount',true),$this->param('reference',true));break;
                case 'journey_save':
                case 'journey_publish':
                    $tab='journeys';$id=(int)$this->param('journey',true);
                    $raw=$this->param('graph',true);
                    if(strlen($raw)>65536) throw new InvalidArgumentException('Journey JSON is too large.');
                    $graph=json_decode($raw,true);
                    if (!is_array($graph)) throw new InvalidArgumentException('Invalid journey graph.');
                    $id=$this->marketing->save_journey($v,$p,$id,$this->param('name',true),$graph,$action==='journey_publish');break;
                case 'journey_pause':
                    $tab='journeys';$id=(int)$this->param('journey',true);
                    $this->marketing->pause($v,$p,$id);break;
                case 'task_complete':
                    $tab='tasks';$this->marketing->complete_task($v,$p,(int)$this->param('task',true));break;
                default: throw new InvalidArgumentException('Unknown marketing action.');
            }
            $this->session->set_flashdata('marketing_success','Saved successfully.');
        } catch(InvalidArgumentException $e) { $this->session->set_flashdata('marketing_error',$e->getMessage()); }
        catch(Throwable $e) { log_message('error','Marketing Hub action failed: '.$action);$this->session->set_flashdata('marketing_error','Could not save. Verify existing records and migration.'); }
        redirect($this->url_for($v,$p,$tab,max(0,$id)));
    }
    /** Server-side simulation uses exactly the same graph validation and planner as real worker. */
    public function simulate() {
        if(strtoupper($this->input->method(true))!=='POST') { $this->json(['success'=>false,'message'=>'POST required'],405);return; }
        [$v,$p]=$this->context(true);
        if(!$this->marketing->ready()||$v<1||$p==='') { $this->json(['success'=>false,'message'=>'Workspace unavailable'],403);return; }
        try {
            $raw=$this->param('graph',true);
            if(strlen($raw)>65536) throw new InvalidArgumentException('Journey JSON is too large.');
            $graph=json_decode($raw,true);
            if(!is_array($graph)) throw new InvalidArgumentException('Invalid journey graph.');
            $result=Sk_Marketing_rules::simulate($graph,(int)$this->param('score',true),$this->param('suppressed',true)==='1');
            $this->json(['success'=>true,'steps'=>$result]);
        } catch(InvalidArgumentException $e) { $this->json(['success'=>false,'message'=>$e->getMessage()],422); }
    }
}
