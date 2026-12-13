<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Voice_ai_cron extends CI_Controller {

    public function __construct() {
        parent::__construct();
        if (!is_cli()) {
            show_404();
        }
        $this->load->model('Voice_call_model');
        $this->load->model('Voice_transcript_model');
        $this->load->library('Openai_realtime');
    }

    public function summarize_calls() {
        $calls = $this->Voice_call_model->list_calls_needing_summary(20);
        $count = 0;
        foreach ($calls as $c) {
            $turns = $this->Voice_transcript_model->get_call_transcript((int)$c['id'], (int)$c['tenant_id']);
            if (empty($turns)) {
                continue;
            }
            $summary = $this->openai_realtime->summarize_transcript($turns);
            if ($summary !== '') {
                $this->Voice_call_model->upsert_call([
                    'exotel_call_sid' => $c['exotel_call_sid'],
                    'summary'         => $summary,
                ]);
                $count++;
            }
        }
        echo "Summarized {$count} voice call(s).\n";
    }
}
