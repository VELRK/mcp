<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Redirect the retired marketing detail pages to the current WhatsApp setup page. */
class Service extends CI_Controller {
    public function index()
    {
        $this->output->set_status_header(301)->set_header('Location: '.site_url('services'));
    }

    public function detail($slug = '')
    {
        $slug = strtolower(trim((string) $slug));
        $services = site_services();
        if ($slug === '' || !isset($services[$slug])) {
            show_404();
            return;
        }
        $this->output->set_status_header(301)->set_header('Location: '.site_url('services'));
    }
}
