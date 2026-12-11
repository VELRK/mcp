<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Google reCAPTCHA (v2 checkbox)
|--------------------------------------------------------------------------
|
| Used on the public contact form at /contact.
| Create keys at https://www.google.com/recaptcha/admin (reCAPTCHA v2).
|
*/

$config['recaptcha'] = array(
	'site_key'   => '6LcxZ0UuAAAAALZr0A_dN0tet5B5xgonOC1u4dBu',
	'secret_key' => '6LcxZ0UuAAAAAHTvIJPcefh-DFddP5S_QA3fNh8k',
	'version'    => 'v2',
	'enabled'    => true,
);
