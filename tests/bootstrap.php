<?php
declare(strict_types=1);

/**
 * PHPUnit bootstrap for CodeIgniter 3 helpers / libraries (no full CI boot).
 */

define('BASEPATH', __DIR__ . '/../system/');
define('APPPATH', __DIR__ . '/../application/');
define('FCPATH', __DIR__ . '/../');
define('ENVIRONMENT', 'testing');

require_once __DIR__ . '/../vendor/autoload.php';

/** @var array<string, mixed> */
$GLOBALS['__test_config'] = [
    'encryption_key' => getenv('ENCRYPTION_KEY') ?: 'phpunit-test-encryption-key-32ch!!',
    'jwt_secret'     => getenv('JWT_SECRET') ?: 'phpunit-test-jwt-secret-key-32chars!!',
    'jwt_expire'     => 3600,
];

if (!function_exists('config_item')) {
    function config_item($item) {
        return $GLOBALS['__test_config'][$item] ?? null;
    }
}

if (!function_exists('log_message')) {
    function log_message($level, $message) {
        // no-op in unit tests
    }
}

if (!function_exists('get_instance')) {
    function &get_instance() {
        $null = null;
        return $null;
    }
}

require_once APPPATH . 'helpers/sk_dotenv_helper.php';
require_once APPPATH . 'helpers/api_response_helper.php';
require_once APPPATH . 'helpers/slug_helper.php';
require_once APPPATH . 'helpers/sk_currency_helper.php';
require_once APPPATH . 'helpers/sk_datetime_helper.php';
require_once APPPATH . 'helpers/sk_delivery_helper.php';
require_once APPPATH . 'helpers/sk_tax_helper.php';
require_once APPPATH . 'helpers/sk_invoice_pdf_helper.php';
require_once APPPATH . 'helpers/sk_meta_business_agent_helper.php';
require_once APPPATH . 'helpers/sk_wa_address_flow_helper.php';
require_once APPPATH . 'helpers/sk_ai_workflow_helper.php';
require_once APPPATH . 'libraries/Sk_JWT.php';
