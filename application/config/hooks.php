<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| Hooks
| -------------------------------------------------------------------------
| This file lets you define "hooks" to extend CI without hacking the core
| files.  Please see the user guide for info:
|
|	https://codeigniter.com/userguide3/general/hooks.html
|
*/

$hook['pre_controller'] = [
    [
        'class'    => '',
        'function' => 'redirect_shopkart_panel_to_admin',
        'filename' => 'admin_url',
        'filepath' => 'hooks',
    ],
    [
        'class'    => '',
        'function' => 'sk_noindex_private_areas',
        'filename' => 'noindex_private.php',
        'filepath' => 'hooks',
    ],
];
