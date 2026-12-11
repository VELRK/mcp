<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Google reCAPTCHA v3
|--------------------------------------------------------------------------
|
| Used on the public contact form at /contact.
| Keys must be reCAPTCHA v3 from https://www.google.com/recaptcha/admin
|
*/

$config['recaptcha'] = array(
	'site_key'   => '6LcxZ0UuAAAAALZr0A_dN0tet5B5xgonOC1u4dBu',
	'secret_key' => '6LcxZ0UuAAAAAHTvIJPcefh-DFddP5S_QA3fNh8k',
	'version'    => 'v3',
	'threshold'  => 0.5,
	'action'     => 'contact',
	'enabled'    => true,
);
