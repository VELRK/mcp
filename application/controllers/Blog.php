<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Public marketing blog. Posts live in site_blog_helper.php, not the database.
 * This does not replace the admin blog screens.
 */
class Blog extends CI_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->helper(array('site_seo', 'site_blog'));
	}

	public function index()
	{
		$this->load->view('website/blog_index', array(
			'active' => 'blog',
			'seo_key' => 'blog',
			'posts' => site_blog_posts(),
		));
	}

	public function show($slug = '')
	{
		$post = site_blog_find($slug);
		if ($post === null) {
			show_404();
			return;
		}

		$this->load->view('website/blog_post', array(
			'active' => 'blog',
			'seo_key' => 'blog',
			'post' => $post,
			'seo_extra' => site_blog_seo_extra($post),
			'others' => site_blog_others($post['slug']),
		));
	}
}
