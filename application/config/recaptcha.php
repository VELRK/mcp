<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Google reCAPTCHA
|--------------------------------------------------------------------------
|
| Contact form at /contact.
| version: v2 = "I'm not a robot" checkbox
|
*/

$config['recaptcha'] = array(
	'site_key'   => '6LcYaUUuAAAAAF4ikNFUFFL8aJQ_Ew1aGDHMvxw7',
	'secret_key' => '6LcYaUUuAAAAAIN993bnut5PrQf94uFKHWf8cmct',
	'version'    => 'v2',
	'threshold'  => 0.5,
	'action'     => 'contact',
	'enabled'    => true,
);
