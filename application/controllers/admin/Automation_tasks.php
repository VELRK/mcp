<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/admin/Sk_Base.php';

/**
 * Legacy automation task CRUD removed from live UI (no runner existed).
 * Bookmarks redirect to the dashboard.
 */
class Automation_tasks extends Sk_Base {

    public function __construct()
    {
        parent::__construct();
        $this->session->set_flashdata('error', 'Automation tasks were removed. Use WhatsApp → AI sales steps.');
        redirect('admin/dashboard');
    }

    public function index() {}
    public function create() {}
    public function store() {}
    public function edit($id = 0) {}
    public function update($id = 0) {}
    public function delete($id = 0) {}
}
