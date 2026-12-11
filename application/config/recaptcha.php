<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Google reCAPTCHA
|--------------------------------------------------------------------------
|
| Contact form at /contact.
|
| version options:
|   v2           = "I'm not a robot" checkbox (needs Checkbox keys)
|   v2_invisible = invisible challenge (needs Invisible keys)
|   v3           = score-based (needs v3 keys)
|
| Current keys fail as Checkbox and as v3 ("Invalid key type"), so they
| are wired as Invisible v2.
|
*/

$config['recaptcha'] = array(
	'site_key'   => '6LcxZ0UuAAAAALZr0A_dN0tet5B5xgonOC1u4dBu',
	'secret_key' => '6LcxZ0UuAAAAAHTvIJPcefh-DFddP5S_QA3fNh8k',
	'version'    => 'v2_invisible',
	'threshold'  => 0.5,
	'action'     => 'contact',
	'enabled'    => true,
);
