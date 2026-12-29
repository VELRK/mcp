<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH.'libraries/Sk_Marketing_rules.php';

/**
 * Optional adapter for the existing signature-verified provider webhook.
 * Not a public route. Only call with the resolved tenant/phone and normalized inbound message.
 * Installation of the tiny webhook call site is a separate reviewed integration step.
 */
function sk_marketing_capture_signed_inbound(int $vendorId,string $phoneNumberId,string $peer,string $wamid,array $message): void {
    if ($vendorId<1||$phoneNumberId===''||!Sk_Marketing_rules::flag('TAP_MARKETING_HUB_ENABLED')||
        !Sk_Marketing_rules::flag('TAP_MARKETING_CAPTURE_ENABLED')) return;
    $CI =& get_instance();
    if (!isset($CI->db)) return;
    $debug=$CI->db->db_debug;
    $CI->db->db_debug=false;
    try {
        $CI->load->model('Sk_Marketing_hub_model','marketing_capture');
        $CI->marketing_capture->record_inbound($vendorId,$phoneNumberId,$peer,$wamid,$message);
    } catch(Throwable $e) {
        // Optional capture must never reject existing webhook processing.
        log_message('error','Marketing Hub optional inbound capture failed');
    } finally {
        $CI->db->db_debug=$debug;
    }
}
