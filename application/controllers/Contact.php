<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Contact extends CI_Controller {

	public function index()
	{
		$this->output->set_status_header(301)->set_header('Location: '.site_url('contact'));
	}

	public function save()
	{
		save_site_enquiry('contact');
	}

	public function submit()
	{
		$this->save();
	}
}
