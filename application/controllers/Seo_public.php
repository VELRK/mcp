<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Public crawler files for the marketing site.
 * robots.txt and sitemap.xml are routes so Apache serves them through index.php
 * when no static file is present.
 */
class Seo_public extends CI_Controller {

	public function robots()
	{
		$this->load->helper('site_seo');
		$this->output
			->set_content_type('text/plain', 'UTF-8')
			->set_header('Cache-Control: public, max-age=3600')
			->set_output(site_seo_robots_txt());
	}

	public function sitemap()
	{
		$this->load->helper('site_seo');
		$this->output
			->set_content_type('application/xml', 'UTF-8')
			->set_header('Cache-Control: public, max-age=3600')
			->set_output(site_seo_sitemap_xml());
	}
}
