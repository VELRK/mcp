<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH.'libraries/Sk_External_wa_rules.php';
require_once APPPATH.'libraries/Sk_External_wa_transport.php';

/** Durable worker orchestration. A mock factory is used only by isolated tests. */
final class Sk_External_wa_worker {
    private $model;
    private $factory;
    public function __construct($model,?callable $factory=null){$this->model=$model;$this->factory=$factory??static function($a){return new Sk_External_wa_transport($a);};}
    public function run(int $limit=10): array {
        $out=['enabled'=>false,'processed'=>0,'accepted'=>0,'failed'=>0,'unknown'=>0,'reconciled'=>0];
        if(!Sk_External_wa_rules::flag('TAP_WA_EXTERNAL_API_ENABLED')||!$this->model->ready())return $out;
        $this->model->recover();
        if(!Sk_External_wa_rules::flag('TAP_WA_EXTERNAL_DISPATCH_ENABLED')){
            $out['reconciled']=$this->model->reconcile();$this->model->cleanup();return $out;
        }
        Sk_External_wa_rules::data_key();$out['enabled']=true;
        for($n=0;$n<max(1,min(50,$limit));$n++){
            $job=$this->model->claim();if(!$job)break;$id=$job['id'];$lease=$job['lease'];$dispatching=false;
            try{
                $pre=$this->model->prepare($id,$lease);
                $transport=($this->factory)($pre['account']);
                $transport->verify_template($pre['schema']);
                $providerMedia=$pre['pdf']!==null?$transport->upload_pdf($pre['pdf']):null;
                // Commit permission/version/consent check immediately before the irreversible provider call.
                $final=$this->model->authorize_dispatch($id,$lease,hash('sha256',$pre['account']['access_token']));
                $dispatching=true;
                $result=$transport->send($final['phone'],$final['schema'],$final['values'],$providerMedia);
                if(!is_array($result)||!in_array($result['status']??'',['accepted','failed','unknown'],true))
                    $result=['status'=>'unknown','wamid'=>null,'reason'=>'provider_result_uncertain'];
                $status=$result['status'];
                if($this->model->finish($id,$lease,$status,$result['wamid']??null,$result['reason']??'')){
                    $out['processed']++;$out[$status]++;
                    if($status==='accepted'){try{$this->model->mirror($id);}catch(Throwable $e){log_message('error','External API inbox mirror pending');}}
                }
            }catch(Throwable $e){
                // If a provider call may have begun, hold unknown; never infer that a retry is safe.
                $status=$dispatching?'unknown':'failed';
                $reason=$dispatching?'dispatch_uncertain':($e instanceof Sk_External_wa_error?$e->reason:'preflight_error');
                try{if($this->model->finish($id,$lease,$status,null,$reason)){$out['processed']++;$out[$status]++;}}
                catch(Throwable $ignored){log_message('error','External API job requires reconciliation');}
            }
        }
        $out['reconciled']=$this->model->reconcile();$this->model->cleanup();return $out;
    }
}
