<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Explicitly CLI-only. Never call the WhatsApp provider from this worker. */
class Marketing_journeys extends CI_Controller {
    public function __construct() {
        parent::__construct();
        if (!is_cli()) show_404();
        $this->load->database();
        $this->load->model('Sk_Marketing_hub_model','marketing');
    }
    public function run() {
        if (!is_cli()) {show_404();return;}
        $result=$this->marketing->run_due(50);
        echo json_encode($result).PHP_EOL;
        if ($result['errors']>0) exit(1);
    }
}
