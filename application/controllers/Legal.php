<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Legal extends CI_Controller {
    public function terms()
    {
        $this->output->set_status_header(301)->set_header('Location: '.site_url('terms'));
    }

    public function privacy()
    {
        $this->output->set_status_header(301)->set_header('Location: '.site_url('privacy'));
    }
}
