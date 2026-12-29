<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH.'libraries/Sk_External_wa_worker.php';

/** CLI-only outbox runner: no HTTP worker endpoint or provider calls while flags are disabled. */
class External_wa extends CI_Controller {
    public function __construct(){
        parent::__construct();if(!is_cli())show_404();
        $this->load->database();$this->load->helper('sk_dotenv');$this->load->model('Sk_External_wa_model','external_wa');
    }
    public function run(){
        if(!is_cli()){show_404();return;}
        try{$worker=new Sk_External_wa_worker($this->external_wa);echo Sk_External_wa_rules::encode($worker->run()).PHP_EOL;}
        catch(Throwable $e){log_message('error','External WA worker failed');echo '{"error":"worker_unavailable"}'.PHP_EOL;exit(1);}
    }
}
