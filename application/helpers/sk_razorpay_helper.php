<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Shared Razorpay / Curlec helpers for checkout, wallet top-up, and webhooks.
 */

/**
 * Create a Razorpay / Curlec payment link for a product or order amount.
 *
 * @return array{success:bool,payment_link:string,message:string,id:string,currency:string}
 */
function sk_razorpay_create_payment_link(
    float $amount,
    string $description,
    string $referenceId,
    array $notes = [],
    ?array $settings = null,
    string $callbackUrl = ''
): array {
    $fail = static function (string $message): array {
        return ['success' => false, 'payment_link' => '', 'message' => $message, 'id' => '', 'currency' => ''];
    };
    if ($amount <= 0) {
        return $fail('Payment amount must be greater than 0.');
    }
    $CI =& get_instance();
    if ($settings === null) {
        if (!isset($CI->Sk_Admin_model)) {
            $CI->load->model('Sk_Admin_model');
        }
        $settings = $CI->Sk_Admin_model->get_settings();
    }
    $CI->load->helper('sk_currency');
    $keyId = trim((string)($settings['razorpay_key_id'] ?? ''));
    $keySecret = sk_razorpay_key_secret($settings);
    if ($keyId === '' || $keySecret === '') {
        $CI->config->load('ecommerce', true);
        $cfg = $CI->config->item('ecommerce');
        $cfg = is_array($cfg) ? $cfg : [];
        if ($keyId === '') {
            $keyId = trim((string)($cfg['razorpay_key_id'] ?? ''));
        }
        if ($keySecret === '') {
            $keySecret = trim((string)($cfg['razorpay_key_secret'] ?? ''));
        }
    }
    if ($keyId === '' || $keySecret === '') {
        return $fail('Razorpay Key ID and Key Secret are missing in Settings.');
    }
    $currency = sk_currency_code($settings);
    $amountInPaise = (int)round($amount * 100);
    if ($amountInPaise < 100) {
        return $fail('Amount is below the payment gateway minimum.');
    }
    $referenceId = substr(preg_replace('/[^A-Za-z0-9_\-]/', '', $referenceId) ?: ('pay_' . time()), 0, 40);
    $noteOut = [];
    foreach ($notes as $k => $v) {
        $noteOut[substr((string)$k, 0, 40)] = substr((string)$v, 0, 250);
    }
    $payload = [
        'amount'          => $amountInPaise,
        'currency'        => $currency,
        'accept_partial'  => false,
        'description'     => mb_substr($description !== '' ? $description : 'Payment', 0, 250),
        'reference_id'    => $referenceId,
        'notify'          => ['sms' => false, 'email' => false, 'whatsapp' => false],
        'reminder_enable' => false,
    ];
    $accountId = trim((string)($settings['razorpay_account_id'] ?? ''));
    if ($accountId !== '') {
        $noteOut['account_id'] = substr($accountId, 0, 250);
    }
    $noteOut = sk_razorpay_apply_commission_notes($noteOut, $amount);
    if ($noteOut) {
        $payload['notes'] = $noteOut;
    }
    $contact = sk_razorpay_phone_digits((string)($noteOut['phone'] ?? ''));
    if (strlen($contact) >= 10) {
        $payload['customer'] = ['contact' => $contact];
    }
    $callbackUrl = trim($callbackUrl);
    if ($callbackUrl !== '' && preg_match('#^https://#i', $callbackUrl)) {
        $payload['callback_url'] = $callbackUrl;
        $payload['callback_method'] = 'get';
    }
    // Route transfers are not attached. A vendor's own Razorpay merchant ID
    // is not a linked-account ID, and this shop has no approved Route account.
    $ch = curl_init('https://api.razorpay.com/v1/payment_links');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD        => $keyId . ':' . $keySecret,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 25,
    ]);
    $response = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    if ($curlError) {
        return $fail('Could not reach Razorpay: ' . $curlError);
    }
    $res = json_decode((string)$response, true);
    if ($httpCode >= 200 && $httpCode < 300 && !empty($res['short_url'])) {
        return [
            'success'      => true,
            'payment_link' => (string)$res['short_url'],
            'message'      => 'Payment link created.',
            'id'           => (string)($res['id'] ?? ''),
            'currency'     => $currency,
        ];
    }
    $err = is_array($res) ? (string)($res['error']['description'] ?? $res['message'] ?? '') : '';
    return $fail($err !== '' ? ('Razorpay: ' . $err) : ('Payment link failed (HTTP ' . $httpCode . ').'));
}

/**
 * Create a Razorpay order. Orders accept amounts above the payment-link cap.
 *
 * @return array{success:bool,id:string,message:string,key_id:string,amount_paise:int,currency:string}
 */
function sk_razorpay_create_gateway_order(float $amount, string $receipt, array $notes = [], ?array $settings = null): array {
    $fail = static function (string $message): array {
        return ['success' => false, 'id' => '', 'message' => $message, 'key_id' => '', 'amount_paise' => 0, 'currency' => ''];
    };
    if ($amount <= 0) {
        return $fail('Payment amount must be greater than 0.');
    }
    $CI =& get_instance();
    if ($settings === null) {
        if (!isset($CI->Sk_Admin_model)) {
            $CI->load->model('Sk_Admin_model');
        }
        $settings = $CI->Sk_Admin_model->get_settings();
    }
    $CI->load->helper('sk_currency');
    $keyId = trim((string)($settings['razorpay_key_id'] ?? ''));
    $keySecret = sk_razorpay_key_secret($settings);
    if ($keyId === '' || $keySecret === '') {
        return $fail('Razorpay Key ID and Key Secret are missing.');
    }
    $currency = sk_currency_code($settings);
    $amountInPaise = (int)round($amount * 100);
    if ($amountInPaise < 100) {
        return $fail('Amount is below the payment gateway minimum.');
    }
    $receipt = substr(preg_replace('/[^A-Za-z0-9_\-]/', '', $receipt) ?: ('ord_' . time()), 0, 40);
    $noteOut = [];
    foreach ($notes as $k => $v) {
        $noteOut[substr((string)$k, 0, 40)] = substr((string)$v, 0, 250);
    }
    $payload = [
        'amount'          => $amountInPaise,
        'currency'        => $currency,
        'receipt'         => $receipt,
        'payment_capture' => 1,
    ];
    if ($noteOut) {
        $payload['notes'] = $noteOut;
    }
    $ch = curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD        => $keyId . ':' . $keySecret,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 25,
    ]);
    $response = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    if ($curlError) {
        return $fail('Could not reach Razorpay: ' . $curlError);
    }
    $res = json_decode((string)$response, true);
    $id = is_array($res) ? trim((string)($res['id'] ?? '')) : '';
    if ($httpCode >= 200 && $httpCode < 300 && $id !== '') {
        return [
            'success'      => true,
            'id'           => $id,
            'message'      => 'Payment order created.',
            'key_id'       => $keyId,
            'amount_paise' => $amountInPaise,
            'currency'     => $currency,
        ];
    }
    $err = is_array($res) ? (string)($res['error']['description'] ?? $res['message'] ?? '') : '';
    return $fail($err !== '' ? ('Razorpay: ' . $err) : ('Payment order failed (HTTP ' . $httpCode . ').'));
}

function sk_shop_pay_token(int $orderId): string {
    $key = (string)(config_item('encryption_key') ?: 'shop-pay');
    return substr(hash_hmac('sha256', 'pay|' . $orderId, $key), 0, 24);
}

function sk_shop_pay_url(int $orderId): string {
    $url = function_exists('site_url') ? site_url('pay/' . $orderId . '/' . sk_shop_pay_token($orderId)) : '';
    if ($url !== '' && stripos($url, 'http://') === 0) {
        $host = strtolower((string)parse_url($url, PHP_URL_HOST));
        if ($host !== '' && $host !== 'localhost' && $host !== '127.0.0.1') {
            $url = 'https://' . substr($url, strlen('http://'));
        }
    }
    return $url;
}

function sk_razorpay_key_secret(array $settings = null): string {
    if ($settings === null) {
        $CI =& get_instance();
        if (!isset($CI->Sk_Admin_model)) {
            $CI->load->model('Sk_Admin_model');
        }
        $settings = $CI->Sk_Admin_model->get_settings();
    }
    return trim((string)($settings['razorpay_key_secret'] ?? config_item('razorpay_key_secret') ?? ''));
}

function sk_razorpay_webhook_secret(array $settings = null): string {
    if ($settings === null) {
        $CI =& get_instance();
        if (!isset($CI->Sk_Admin_model)) {
            $CI->load->model('Sk_Admin_model');
        }
        $settings = $CI->Sk_Admin_model->get_settings();
    }
    $fromSettings = trim((string)($settings['razorpay_webhook_secret'] ?? ''));
    if ($fromSettings !== '') {
        return $fromSettings;
    }
    return trim((string)(config_item('razorpay_webhook_secret') ?? ''));
}

/**
 * Resolve Razorpay Key ID / Secret / webhook secret for a shop (tenant).
 * Prefers vendor_payment_gateway_accounts; falls back to platform when allowed.
 *
 * @param array<string,mixed>|null $platformSettings
 * @return array<string,mixed>
 */
function sk_razorpay_settings_for_vendor(int $vendorId, ?array $platformSettings = null): array {
    $CI =& get_instance();
    if ($platformSettings === null) {
        if (!isset($CI->Sk_Admin_model)) {
            $CI->load->model('Sk_Admin_model');
        }
        $platformSettings = $CI->Sk_Admin_model->get_settings();
    }
    if (!function_exists('sk_ai_payment_gateway_settings')) {
        $CI->load->helper('sk_ai_workflow');
    }
    return sk_ai_payment_gateway_settings($vendorId, is_array($platformSettings) ? $platformSettings : []);
}

/**
 * Resolve Razorpay settings from an orders row (vendor_id).
 *
 * @param array<string,mixed> $order
 * @param array<string,mixed>|null $platformSettings
 * @return array<string,mixed>
 */
function sk_razorpay_settings_for_order(array $order, ?array $platformSettings = null): array {
    $vendorId = (int)($order['vendor_id'] ?? 0);
    if ($vendorId < 1 && function_exists('sk_whatsapp_order_vendor_id')) {
        $vendorId = (int)sk_whatsapp_order_vendor_id($order);
    }
    return sk_razorpay_settings_for_vendor($vendorId, $platformSettings);
}

/**
 * Best-effort vendor_id from a Razorpay webhook event payload.
 */
function sk_razorpay_vendor_id_from_webhook_event(array $event): int {
    $CI =& get_instance();
    if (!isset($CI->Sk_Order_model)) {
        $CI->load->model('Sk_Order_model');
    }
    $payload = is_array($event['payload'] ?? null) ? $event['payload'] : [];
    foreach (['payment_link', 'payment', 'order'] as $key) {
        $entity = $payload[$key]['entity'] ?? null;
        if (!is_array($entity)) {
            continue;
        }
        $notes = is_array($entity['notes'] ?? null) ? $entity['notes'] : [];
        $vid = (int)($notes['vendor_id'] ?? 0);
        if ($vid > 0) {
            return $vid;
        }
        $orderId = (int)($notes['order_id'] ?? 0);
        if ($orderId > 0) {
            $order = $CI->Sk_Order_model->get_by_id($orderId);
            if ($order) {
                $v = (int)($order['vendor_id'] ?? 0);
                if ($v > 0) {
                    return $v;
                }
            }
        }
        $rzpOrder = trim((string)($entity['order_id'] ?? $entity['id'] ?? ''));
        if ($rzpOrder !== '' && strpos($rzpOrder, 'order_') === 0) {
            $paymentRow = $CI->Sk_Order_model->get_payment_by_rzp_order_id($rzpOrder);
            $shopOrderId = (int)($paymentRow['order_id'] ?? 0);
            if ($shopOrderId > 0) {
                $order = $CI->Sk_Order_model->get_by_id($shopOrderId);
                if ($order) {
                    $v = (int)($order['vendor_id'] ?? 0);
                    if ($v > 0) {
                        return $v;
                    }
                }
            }
        }
    }
    return 0;
}

/**
 * Match the webhook to a shop. A saved webhook secret must match.
 * When the shop has no webhook secret, the event is accepted and the payment
 * is confirmed afterwards with that shop's Razorpay Key ID and Key Secret.
 *
 * @param array<string,mixed>|null $platformSettings
 * @return array{ok:bool,settings:array<string,mixed>,vendor_id:int,unsigned?:bool}
 */
function sk_razorpay_webhook_resolve_settings(string $rawBody, string $signature, ?array $platformSettings = null): array {
    $CI =& get_instance();
    if ($platformSettings === null) {
        if (!isset($CI->Sk_Admin_model)) {
            $CI->load->model('Sk_Admin_model');
        }
        $platformSettings = $CI->Sk_Admin_model->get_settings();
    }
    $event = json_decode($rawBody, true);
    $vendorId = is_array($event) ? sk_razorpay_vendor_id_from_webhook_event($event) : 0;
    $candidates = [];
    if ($vendorId > 0) {
        $cfg = sk_razorpay_settings_for_vendor($vendorId, $platformSettings);
        $cfg['vendor_id'] = $vendorId;
        $candidates[] = $cfg;
    }
    // A platform secret is not a shop. Paid status is set only when a shop secret matches.
    if (function_exists('sk_ai_workflow_ensure_schema')) {
        sk_ai_workflow_ensure_schema();
        if ($CI->db->table_exists('vendor_payment_gateway_accounts')) {
            $rows = $CI->db->where('provider', 'razorpay')->where('is_connected', 1)
                ->where('webhook_secret IS NOT NULL', null, false)
                ->where('webhook_secret !=', '')
                ->limit(50)
                ->get('vendor_payment_gateway_accounts')
                ->result_array();
            foreach ($rows as $row) {
                $rowVendor = (int)($row['vendor_id'] ?? 0);
                if ($rowVendor < 1) {
                    continue;
                }
                $candidates[] = [
                    'vendor_id' => $rowVendor,
                    'razorpay_key_id' => (string)($row['key_id'] ?? ''),
                    'razorpay_key_secret' => (string)($row['key_secret'] ?? ''),
                    'razorpay_webhook_secret' => (string)($row['webhook_secret'] ?? ''),
                    'razorpay_mode' => (string)($row['mode'] ?? 'test'),
                    'source' => 'vendor',
                    'vendor_connected' => true,
                ];
            }
        }
    }
    $seen = [];
    foreach ($candidates as $cfg) {
        if (!is_array($cfg)) {
            continue;
        }
        $secret = sk_razorpay_webhook_secret($cfg);
        $cfgVendor = (int)($cfg['vendor_id'] ?? 0);
        if ($secret === '' || $cfgVendor < 1 || isset($seen[$cfgVendor . '|' . $secret])) {
            continue;
        }
        $seen[$cfgVendor . '|' . $secret] = true;
        if (sk_razorpay_webhook_signature_valid($rawBody, $signature, $cfg)) {
            return ['ok' => true, 'settings' => $cfg, 'vendor_id' => $cfgVendor];
        }
    }
    if (!is_array($event) || $vendorId < 1) {
        return ['ok' => false, 'settings' => $platformSettings, 'vendor_id' => 0];
    }
    $open = sk_razorpay_settings_for_vendor($vendorId, $platformSettings);
    $open['vendor_id'] = $vendorId;
    if (sk_razorpay_webhook_secret($open) !== '') {
        return ['ok' => false, 'settings' => $platformSettings, 'vendor_id' => 0];
    }
    if (trim((string)($open['razorpay_key_id'] ?? '')) === '' || sk_razorpay_key_secret($open) === '') {
        return ['ok' => false, 'settings' => $platformSettings, 'vendor_id' => 0];
    }
    return ['ok' => true, 'settings' => $open, 'vendor_id' => $vendorId, 'unsigned' => true];
}

function sk_razorpay_payment_signature_valid(
    string $rzpOrderId,
    string $rzpPaymentId,
    string $signature,
    array $settings = null
): bool {
    $secret = sk_razorpay_key_secret($settings);
    if ($secret === '' || $signature === '') {
        return false;
    }
    $expected = hash_hmac('sha256', $rzpOrderId . '|' . $rzpPaymentId, $secret);
    return hash_equals($expected, $signature);
}

function sk_razorpay_phone_digits(string $phone): string {
    return preg_replace('/\D+/', '', $phone) ?? '';
}

/**
 * Values sent to Razorpay at payment start. The webhook must return the same shop and phone.
 *
 * @return array{shop_order_id:string,order_id:string,vendor_id:string,phone?:string}
 */
function sk_razorpay_checkout_notes(int $orderId, int $vendorId, string $phone): array {
    $notes = [
        'shop_order_id' => (string)$orderId,
        'order_id'      => (string)$orderId,
        'vendor_id'     => (string)$vendorId,
    ];
    $digits = sk_razorpay_phone_digits($phone);
    if ($digits !== '') {
        $notes['phone'] = substr($digits, 0, 20);
    }
    return $notes;
}

function sk_razorpay_webhook_signature_valid(string $rawBody, string $signature, array $settings = null): bool {
    $secret = sk_razorpay_webhook_secret($settings);
    if ($secret === '' || $signature === '') {
        return false;
    }
    $expected = hash_hmac('sha256', $rawBody, $secret);
    return hash_equals($expected, $signature);
}

/**
 * Fetch a Razorpay payment by id (server-side confirmation fallback).
 */
function sk_razorpay_fetch_payment(string $paymentId, array $settings = null): ?array {
    $paymentId = trim($paymentId);
    if ($paymentId === '') {
        return null;
    }

    if ($settings === null) {
        $CI =& get_instance();
        if (!isset($CI->Sk_Admin_model)) {
            $CI->load->model('Sk_Admin_model');
        }
        $settings = $CI->Sk_Admin_model->get_settings();
    }

    $keyId = trim((string)($settings['razorpay_key_id'] ?? config_item('razorpay_key_id') ?? ''));
    $keySecret = sk_razorpay_key_secret($settings);
    if ($keyId === '' || $keySecret === '') {
        return null;
    }

    $ch = curl_init('https://api.razorpay.com/v1/payments/' . rawurlencode($paymentId));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD        => $keyId . ':' . $keySecret,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 20,
    ]);
    $response = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200 || !is_string($response) || $response === '') {
        log_message('error', 'Razorpay fetch payment failed HTTP ' . $httpCode . ': ' . (string)$response);
        return null;
    }

    $pay = json_decode($response, true);
    return is_array($pay) ? $pay : null;
}

function sk_razorpay_fetch_gateway_order(string $orderId, array $settings = null): ?array {
    $orderId = trim($orderId);
    if ($orderId === '' || strpos($orderId, 'order_') !== 0) {
        return null;
    }
    if ($settings === null) {
        $CI =& get_instance();
        if (!isset($CI->Sk_Admin_model)) {
            $CI->load->model('Sk_Admin_model');
        }
        $settings = $CI->Sk_Admin_model->get_settings();
    }
    $keyId = trim((string)($settings['razorpay_key_id'] ?? config_item('razorpay_key_id') ?? ''));
    $keySecret = sk_razorpay_key_secret($settings);
    if ($keyId === '' || $keySecret === '') {
        return null;
    }
    $ch = curl_init('https://api.razorpay.com/v1/orders/' . rawurlencode($orderId));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD        => $keyId . ':' . $keySecret,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 20,
    ]);
    $response = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($httpCode !== 200 || !is_string($response) || $response === '') {
        return null;
    }
    $order = json_decode($response, true);
    return is_array($order) ? $order : null;
}

/**
 * Touch 'n Go / FPX can sit in "issuer pending" — Curlec shows Failed but money may still settle.
 */
function sk_razorpay_is_gateway_pending(?array $pay = null, string $reason = '', string $description = ''): bool {
    $reason = strtolower(trim($reason));
    $description = strtolower(trim($description));
    $status = strtolower(trim((string)($pay['status'] ?? '')));
    $payReason = strtolower(trim((string)($pay['error_reason'] ?? $pay['reason'] ?? '')));
    $payDesc = strtolower(trim((string)($pay['error_description'] ?? $pay['description'] ?? '')));

    if ($reason === 'payment_pending_gateway' || $payReason === 'payment_pending_gateway') {
        return true;
    }
    if (in_array($status, ['created', 'pending', 'authenticated'], true)) {
        return true;
    }
    foreach ([$description, $payDesc] as $text) {
        if ($text === '') {
            continue;
        }
        if (strpos($text, 'taking more time than usual') !== false
            || strpos($text, 'being processed') !== false
            || strpos($text, 'notified shortly') !== false) {
            return true;
        }
    }
    return false;
}

function sk_razorpay_pending_order_response(array $order, string $message): array {
    return [
        'confirmed'      => false,
        'pending'        => true,
        'order_id'       => (int)($order['id'] ?? 0),
        'order_number'   => (string)($order['order_number'] ?? ''),
        'payment_status' => (string)($order['payment_status'] ?? 'pending'),
        'status'         => (string)($order['status'] ?? 'payment_attempt'),
        'total'          => (float)($order['total'] ?? 0),
        'order'          => $order,
        'message'        => $message,
    ];
}

function sk_razorpay_pending_message(): string {
    return 'Your payment is still processing with the bank / e-wallet (e.g. Touch ’n Go). '
        . 'Do not pay again. We will confirm the order automatically when Curlec captures the payment. '
        . 'Check My Orders in a few minutes.';
}

/**
 * Map Curlec/Razorpay error_reason + payment status to a shop-facing outcome.
 *
 * @return array{kind:string,reason:string,code:string,message:string,retry_allowed:bool}
 */
function sk_razorpay_outcome_from_gateway(?array $pay, string $reason = '', string $description = '', string $code = ''): array {
    $status = strtolower(trim((string)($pay['status'] ?? '')));
    $reason = strtolower(trim($reason !== '' ? $reason : (string)($pay['error_reason'] ?? $pay['reason'] ?? '')));
    $description = trim($description !== '' ? $description : (string)($pay['error_description'] ?? $pay['description'] ?? ''));
    $code = strtoupper(trim($code !== '' ? $code : (string)($pay['error_code'] ?? $pay['code'] ?? '')));

    if (in_array($status, ['captured', 'authorized'], true)) {
        return [
            'kind'           => 'captured',
            'reason'         => $reason,
            'code'           => $code,
            'message'        => 'Payment successful! Your order is confirmed.',
            'retry_allowed'  => false,
        ];
    }

    if (sk_razorpay_is_gateway_pending($pay, $reason, $description)) {
        return [
            'kind'           => 'pending',
            'reason'         => $reason !== '' ? $reason : 'payment_pending_gateway',
            'code'           => $code,
            'message'        => sk_razorpay_pending_message(),
            'retry_allowed'  => false,
        ];
    }

    $messages = [
        'card_declined'            => 'Card was declined by the bank. Try another card, or pay with FPX / Touch ’n Go. Your order is saved under My Orders.',
        'payment_session_expired'  => 'The bank payment session expired. Open My Orders and tap Complete payment to try FPX again.',
        'payment_timed_out'        => 'The bank took too long to respond. Please try again from My Orders.',
        'authentication_failed'    => 'Card / bank authentication failed. Try again or use another payment method.',
        'insufficient_funds'       => 'Insufficient funds. Use another card, FPX, or Touch ’n Go.',
        'invalid_amount'           => 'This amount cannot be charged on that method. Try FPX or another card.',
        'gateway_technical_error'  => 'The payment gateway had a technical error. Please try again in a few minutes from My Orders.',
        'payment_failed'           => 'Payment was not completed. Try again from My Orders.',
        'bad_request_error'        => 'Payment could not be completed. Try again from My Orders.',
    ];

    $mapped = $messages[$reason] ?? null;
    if ($mapped === null && $code === 'GATEWAY_ERROR') {
        $mapped = $messages['gateway_technical_error'];
        if ($reason === '') {
            $reason = 'gateway_technical_error';
        }
    }
    if ($mapped === null && $description !== '') {
        $mapped = $description . ' Your order is saved — complete payment from My Orders. If money was deducted, it is usually returned in 5–7 working days.';
    }
    if ($mapped === null) {
        $mapped = 'Payment was not completed. Try another method from My Orders. If money was deducted, it is usually returned in 5–7 working days.';
    }

    return [
        'kind'           => 'failed',
        'reason'         => $reason !== '' ? $reason : strtolower($code),
        'code'           => $code,
        'message'        => $mapped,
        'retry_allowed'  => true,
    ];
}

function sk_razorpay_failed_order_response(array $order, array $outcome): array {
    return [
        'confirmed'      => false,
        'pending'        => false,
        'failed'         => true,
        'retry_allowed'  => !empty($outcome['retry_allowed']),
        'error_reason'   => (string)($outcome['reason'] ?? ''),
        'error_code'     => (string)($outcome['code'] ?? ''),
        'order_id'       => (int)($order['id'] ?? 0),
        'order_number'   => (string)($order['order_number'] ?? ''),
        'payment_status' => (string)($order['payment_status'] ?? 'pending'),
        'status'         => (string)($order['status'] ?? 'payment_attempt'),
        'total'          => (float)($order['total'] ?? 0),
        'order'          => $order,
        'message'        => (string)($outcome['message'] ?? ''),
    ];
}

/**
 * Confirm captured Razorpay payment matches a shop order payment row.
 */
function sk_razorpay_order_payment_trusted(
    array $paymentRow,
    int $orderId,
    string $rzpOrderId,
    string $rzpPaymentId,
    array $settings = null
): bool {
    $pay = sk_razorpay_fetch_payment($rzpPaymentId, $settings);
    if (!$pay) {
        return false;
    }

    $status = strtolower((string)($pay['status'] ?? ''));
    if (!in_array($status, ['captured', 'authorized'], true)) {
        return false;
    }

    if ((string)($pay['order_id'] ?? '') !== $rzpOrderId) {
        return false;
    }

    if ($orderId > 0 && (int)($paymentRow['order_id'] ?? 0) !== $orderId) {
        return false;
    }

    $expectedSen = (int)round((float)($paymentRow['amount'] ?? 0) * 100);
    $paidSen = (int)($pay['amount'] ?? 0);
    if ($expectedSen > 0 && $paidSen !== $expectedSen) {
        return false;
    }

    return true;
}

/**
 * Build a consistent order payment success payload for mobile apps.
 */
function sk_razorpay_order_payment_response(array $order, string $message): array {
    $userId = (int)($order['user_id'] ?? 0);
    $orderId = (int)($order['id'] ?? 0);
    $cartClearLines = ($userId > 0 && $orderId > 0)
        ? sk_cart_remove_items_for_paid_order($userId, $orderId)
        : [];
    return [
        'confirmed'        => true,
        'order_id'         => $orderId,
        'order_number'     => (string)($order['order_number'] ?? ''),
        'payment_status'   => (string)($order['payment_status'] ?? 'paid'),
        'status'           => (string)($order['status'] ?? 'confirmed'),
        'total'            => (float)($order['total'] ?? 0),
        'order'            => $order,
        'cart_clear_lines' => $cartClearLines,
        'message'          => $message,
    ];
}

/**
 * After a paid order, drop those products from the user's cart table.
 *
 * @return list<array{product_id:int,variant_id:?int}>
 */
function sk_cart_remove_items_for_paid_order(int $userId, int $orderId): array {
    $CI =& get_instance();
    if ($userId <= 0 || $orderId <= 0) {
        return [];
    }
    if (!isset($CI->Sk_Order_model)) {
        $CI->load->model('Sk_Order_model');
    }
    $items = $CI->Sk_Order_model->get_items($orderId);
    if (!is_array($items) || $items === []) {
        return [];
    }

    $lines = [];
    $seen = [];
    foreach ($items as $item) {
        $pid = (int)($item['product_id'] ?? 0);
        if ($pid <= 0 || isset($seen[$pid])) {
            continue;
        }
        $seen[$pid] = true;
        $vid = isset($item['variant_id']) && $item['variant_id'] !== '' && $item['variant_id'] !== null
            ? (int)$item['variant_id']
            : null;
        $CI->db->where('user_id', $userId)->where('product_id', $pid)->delete('cart');
        $lines[] = ['product_id' => $pid, 'variant_id' => $vid];
    }
    return $lines;
}

/**
 * Build Curlec/Razorpay prefill for web + mobile SDKs.
 *
 * @return array{name:string,contact:string,contact_digits:string,contact_local:string,email?:string}
 */
function sk_razorpay_build_prefill(string $name, string $phone, string $email = '', array $settings = null): array {
    $CI =& get_instance();
    if (!function_exists('sk_razorpay_contact')) {
        $CI->load->helper('sk_isms');
    }

    $name = trim($name);
    if ($name === '' || preg_match('/^(User|SER|USR|CUST)\s*\d+$/i', $name)) {
        $name = 'Customer';
    }

    $contact = sk_razorpay_contact($phone, $settings);
    $digits = preg_replace('/\D/', '', $contact);
    if (strpos($digits, '91') === 0 && strlen($digits) === 12) {
        $local = substr($digits, 2);
    } else {
        $local = preg_replace('/\D/', '', $phone);
    }

    $prefill = [
        'name'            => $name,
        'contact'         => $contact,
        'contact_digits'  => $digits,
        'contact_local'   => $local,
    ];

    $safeEmail = sk_razorpay_prefill_email($email);
    if ($safeEmail !== '') {
        $prefill['email'] = $safeEmail;
    }

    return $prefill;
}

/**
 * Mark a shop order paid after Razorpay capture (verify API or webhook).
 *
 * @return array{success:bool,message:string,order?:array}
 */
function sk_razorpay_clear_whatsapp_cart(array $order): void {
    if (strtolower((string)($order['order_source'] ?? '')) !== 'whatsapp') {
        return;
    }
    $CI =& get_instance();
    $vendorId = (int)($order['vendor_id'] ?? 0);
    if ($vendorId < 1) {
        $CI->load->helper('sk_whatsapp');
        $vendorId = (int)sk_whatsapp_order_vendor_id($order);
    }
    $phone = '';
    $userId = (int)($order['user_id'] ?? 0);
    if ($userId > 0 && $CI->db->table_exists('users')) {
        $user = $CI->db->select('phone')->where('id', $userId)->get('users')->row_array();
        $phone = preg_replace('/\D+/', '', (string)($user['phone'] ?? ''));
    }
    if ($phone === '') {
        $phone = preg_replace('/\D+/', '', (string)($order['shipping_phone'] ?? ''));
    }
    if ($phone === '' || $vendorId < 1 || !$CI->db->table_exists('cart')) {
        return;
    }
    $CI->db->where('session_id', 'wa_' . $phone)->where('vendor_id', $vendorId)->delete('cart');
}

function sk_razorpay_finalize_order_payment(
    int $orderId,
    string $rzpOrderId,
    string $rzpPaymentId,
    string $rzpSignature,
    ?int $userId = null,
    array $settings = null,
    bool $skipSignatureCheck = false
): array {
    $CI =& get_instance();
    $CI->load->model('Sk_Order_model');

    if ($orderId <= 0) {
        $paymentRow = $CI->Sk_Order_model->get_payment_by_rzp_order_id($rzpOrderId);
        $orderId = (int)($paymentRow['order_id'] ?? 0);
    }

    if ($orderId <= 0) {
        return ['success' => false, 'message' => 'Order not found for this payment.'];
    }

    $order = $CI->Sk_Order_model->get_by_id($orderId, $userId);
    if (!$order) {
        return ['success' => false, 'message' => 'Order not found.'];
    }

    // Always settle with this shop's Razorpay keys (tenant), not only platform settings.
    $settings = sk_razorpay_settings_for_order($order, $settings);

    if (($order['payment_status'] ?? '') === 'paid') {
        $order = $CI->Sk_Order_model->get_by_id($orderId, $userId);
        $msg = 'Payment successful! Your order is confirmed.';
        return [
            'success'  => true,
            'message'  => $msg,
            'order'    => $order,
            'response' => sk_razorpay_order_payment_response($order, $msg),
        ];
    }

    $paymentRow = $CI->Sk_Order_model->get_payment_by_rzp_order_id($rzpOrderId);
    if (!$paymentRow && $orderId > 0) {
        $paymentRow = $CI->Sk_Order_model->get_payment($orderId);
    }

    if (!$skipSignatureCheck) {
        $sigOk = ($rzpSignature !== '')
            && sk_razorpay_payment_signature_valid($rzpOrderId, $rzpPaymentId, $rzpSignature, $settings);
        if (!$sigOk) {
            if ($paymentRow && sk_razorpay_order_payment_trusted($paymentRow, $orderId, $rzpOrderId, $rzpPaymentId, $settings)) {
                $skipSignatureCheck = true;
                log_message('info', 'Order payment verified via Razorpay API fallback for order ' . $orderId);
            } else {
                log_message('error', 'Razorpay signature mismatch for order ' . $orderId);
                $pay = $rzpPaymentId !== '' ? sk_razorpay_fetch_payment($rzpPaymentId, $settings) : null;
                if (sk_razorpay_is_gateway_pending($pay)) {
                    if ($paymentRow && $rzpPaymentId !== '') {
                        $CI->Sk_Order_model->update_payment($rzpOrderId, [
                            'razorpay_payment_id' => $rzpPaymentId,
                            'status'              => 'pending',
                        ]);
                    }
                    $msg = sk_razorpay_pending_message();
                    return [
                        'success'  => false,
                        'pending'  => true,
                        'message'  => $msg,
                        'order'    => $order,
                        'response' => sk_razorpay_pending_order_response($order, $msg),
                    ];
                }
                return ['success' => false, 'message' => 'Payment verification failed. Invalid signature.'];
            }
        }
    }

    if ($paymentRow) {
        $CI->Sk_Order_model->update_payment($rzpOrderId, [
            'razorpay_payment_id' => $rzpPaymentId,
            'razorpay_signature'  => $rzpSignature,
            'status'              => 'captured',
        ]);
    } else {
        $CI->load->helper('sk_whatsapp');
        $payRow = [
            'order_id'            => $orderId,
            'razorpay_order_id'   => $rzpOrderId,
            'razorpay_payment_id' => $rzpPaymentId,
            'razorpay_signature'  => $rzpSignature,
            'amount'              => (float)($order['total'] ?? 0),
            'currency'            => strtoupper((string)($order['currency'] ?? sk_currency_code($settings))),
            'status'              => 'captured',
        ];
        $payVendor = sk_whatsapp_order_vendor_id($order);
        if ($payVendor > 0 && $CI->db->field_exists('vendor_id', 'payments')) {
            $payRow['vendor_id'] = $payVendor;
        }
        $CI->Sk_Order_model->save_payment($payRow);
    }

    $CI->Sk_Order_model->update_payment_status($orderId, 'paid');
    $CI->Sk_Order_model->update_status($orderId, 'confirmed');
    sk_razorpay_clear_whatsapp_cart($order);

    $order = $CI->Sk_Order_model->get_by_id($orderId, $userId);

    if (!isset($CI->Sk_Admin_model)) {
        $CI->load->model('Sk_Admin_model');
    }
    if ($settings === null) {
        $settings = $CI->Sk_Admin_model->get_settings();
    }

    $CI->load->helper(['sk_mailer', 'sk_invoice', 'sk_whatsapp']);
    sk_invoice_ensure_vendor_schema();
    if (empty($order['invoice_emailed_at'])) {
        sk_mail_order_invoice($order, $settings);
    }
    sk_whatsapp_notify_order_status($order, $order['status'] ?? 'confirmed', $settings);
    sk_whatsapp_notify_payment_result($order, true, $settings);
    sk_whatsapp_notify_invoice($order, $settings);

    $msg = 'Payment successful! Your order is confirmed.';
    return [
        'success'  => true,
        'message'  => $msg,
        'order'    => $order,
        'response' => sk_razorpay_order_payment_response($order, $msg),
    ];
}

/**
 * Process Razorpay webhook payload (payment.captured / order.paid).
 */
function sk_razorpay_handle_webhook_event(array $event, array $settings = null, int $verifiedVendorId = 0): array {
    if ($verifiedVendorId < 1) {
        return ['handled' => false, 'message' => 'Webhook secret is not tied to a shop.'];
    }
    $settings = sk_razorpay_settings_for_vendor($verifiedVendorId, $settings);
    $eventName = (string)($event['event'] ?? '');
    $payload = is_array($event['payload'] ?? null) ? $event['payload'] : [];

    if ($eventName === 'payment.failed') {
        $failed = is_array($payload['payment']['entity'] ?? null) ? $payload['payment']['entity'] : [];
        $failedOrder = (string)($failed['order_id'] ?? '');
        $notes = is_array($failed['notes'] ?? null) ? $failed['notes'] : [];
        $shopOrderId = sk_razorpay_webhook_shop_order_id($failedOrder, $notes);
        if ($shopOrderId > 0 && sk_razorpay_webhook_tenant_ok($shopOrderId, $verifiedVendorId, (int)($notes['vendor_id'] ?? 0))) {
            $CI =& get_instance();
            $CI->load->model('Sk_Order_model');
            $CI->load->helper('sk_whatsapp');
            $shopOrder = $CI->Sk_Order_model->get_by_id($shopOrderId);
            if ($shopOrder && strtolower((string)($shopOrder['payment_status'] ?? '')) !== 'paid') {
                sk_whatsapp_notify_payment_result($shopOrder, false, $settings);
            }
        }
        return ['handled' => true, 'type' => 'payment_failed'];
    }

    if (!in_array($eventName, ['payment.captured', 'order.paid', 'payment_link.paid'], true)) {
        return ['handled' => false, 'message' => 'Ignored event: ' . $eventName];
    }

    $link = is_array($payload['payment_link']['entity'] ?? null) ? $payload['payment_link']['entity'] : [];
    $payment = is_array($payload['payment']['entity'] ?? null) ? $payload['payment']['entity'] : [];
    $orderEntity = is_array($payload['order']['entity'] ?? null) ? $payload['order']['entity'] : [];
    $notes = [];
    foreach ([$link, $payment, $orderEntity] as $entity) {
        if (is_array($entity['notes'] ?? null)) {
            $notes = array_merge($notes, $entity['notes']);
        }
    }
    $paymentId = trim((string)($payment['id'] ?? ''));
    $rzpOrderId = trim((string)($payment['order_id'] ?? ''));
    if ($rzpOrderId === '' && strpos((string)($orderEntity['id'] ?? ''), 'order_') === 0) {
        $rzpOrderId = (string)$orderEntity['id'];
    }
    if ($paymentId === '' && is_array($orderEntity['payments'] ?? null) && !empty($orderEntity['payments'])) {
        $first = $orderEntity['payments'][0];
        $paymentId = is_array($first) ? trim((string)($first['id'] ?? '')) : trim((string)$first);
    }
    $shopOrderId = sk_razorpay_webhook_shop_order_id($rzpOrderId, $notes);
    if ($shopOrderId < 1 || $paymentId === '') {
        return ['handled' => false, 'message' => 'Webhook is missing the shop order or payment.'];
    }
    $result = sk_razorpay_webhook_confirm(
        $shopOrderId,
        $rzpOrderId,
        $paymentId,
        $verifiedVendorId,
        (int)($notes['vendor_id'] ?? 0),
        $settings
    );
    return ['handled' => !empty($result['success']), 'type' => $eventName, 'result' => $result];
}

function sk_razorpay_webhook_shop_order_id(string $rzpOrderId, array $notes): int {
    $fromNotes = (int)($notes['shop_order_id'] ?? $notes['order_id'] ?? 0);
    if ($fromNotes > 0) {
        return $fromNotes;
    }
    $rzpOrderId = trim($rzpOrderId);
    if ($rzpOrderId === '') {
        return 0;
    }
    $CI =& get_instance();
    $CI->load->model('Sk_Order_model');
    $paymentRow = $CI->Sk_Order_model->get_payment_by_rzp_order_id($rzpOrderId);
    return (int)($paymentRow['order_id'] ?? 0);
}

function sk_razorpay_webhook_tenant_ok(int $shopOrderId, int $verifiedVendorId, int $noteVendorId = 0): bool {
    if ($shopOrderId < 1 || $verifiedVendorId < 1) {
        return false;
    }
    if ($noteVendorId > 0 && $noteVendorId !== $verifiedVendorId) {
        return false;
    }
    $CI =& get_instance();
    $CI->load->model('Sk_Order_model');
    $CI->load->helper('sk_whatsapp');
    $order = $CI->Sk_Order_model->get_by_id($shopOrderId);
    if (!$order) {
        return false;
    }
    return sk_whatsapp_order_vendor_id($order) === $verifiedVendorId;
}

/**
 * Webhook-only paid confirmation. The signature already matched this shop.
 * The payment must be captured on that shop's Razorpay account for the order total.
 */
function sk_razorpay_webhook_confirm(
    int $shopOrderId,
    string $rzpOrderId,
    string $paymentId,
    int $verifiedVendorId,
    int $noteVendorId,
    array $settings
): array {
    if (!sk_razorpay_webhook_tenant_ok($shopOrderId, $verifiedVendorId, $noteVendorId)) {
        return ['success' => false, 'message' => 'Payment tenant does not match this order.'];
    }
    $CI =& get_instance();
    $CI->load->model('Sk_Order_model');
    $order = $CI->Sk_Order_model->get_by_id($shopOrderId);
    if (!$order) {
        return ['success' => false, 'message' => 'Order not found.'];
    }
    $pay = sk_razorpay_fetch_payment($paymentId, $settings);
    if (!$pay || strtolower((string)($pay['status'] ?? '')) !== 'captured') {
        return ['success' => false, 'message' => 'Payment is not captured for this shop.'];
    }
    $expected = (int)round((float)($order['total'] ?? 0) * 100);
    $paidSen = (int)($pay['amount'] ?? 0);
    if ($expected < 100 || $paidSen !== $expected) {
        return ['success' => false, 'message' => 'Payment amount does not match the order.'];
    }
    $payNotes = is_array($pay['notes'] ?? null) ? $pay['notes'] : [];
    $rzpFromPay = trim((string)($pay['order_id'] ?? ''));
    if ($rzpOrderId === '' && $rzpFromPay !== '') {
        $rzpOrderId = $rzpFromPay;
    }
    if ($rzpOrderId !== '') {
        $gatewayOrder = sk_razorpay_fetch_gateway_order($rzpOrderId, $settings);
        if (is_array($gatewayOrder) && is_array($gatewayOrder['notes'] ?? null)) {
            foreach ($gatewayOrder['notes'] as $noteKey => $noteValue) {
                if (!isset($payNotes[$noteKey]) || $payNotes[$noteKey] === '' || $payNotes[$noteKey] === null) {
                    $payNotes[$noteKey] = $noteValue;
                }
            }
        }
    }
    $payVendor = (int)($payNotes['vendor_id'] ?? 0);
    $payOrder = (int)($payNotes['shop_order_id'] ?? $payNotes['order_id'] ?? 0);
    $payPhone = sk_razorpay_phone_digits((string)($payNotes['phone'] ?? $pay['contact'] ?? ''));
    if ($payVendor < 1 || $payPhone === '') {
        return ['success' => false, 'message' => 'Webhook did not return the shop and phone from payment start.'];
    }
    if ($payVendor !== $verifiedVendorId) {
        return ['success' => false, 'message' => 'Payment notes tenant does not match.'];
    }
    if ($payOrder > 0 && $payOrder !== $shopOrderId) {
        return ['success' => false, 'message' => 'Payment notes order does not match.'];
    }
    if (!sk_razorpay_phone_matches_order($payPhone, $order)) {
        return ['success' => false, 'message' => 'Payment phone does not match this order.'];
    }
    return sk_razorpay_finalize_order_payment(
        $shopOrderId,
        $rzpOrderId !== '' ? $rzpOrderId : ('pay_' . $paymentId),
        $paymentId,
        '',
        null,
        $settings,
        true
    );
}

function sk_razorpay_phone_matches_order(string $returnedPhone, array $order): bool {
    $got = sk_razorpay_phone_digits($returnedPhone);
    if ($got === '') {
        return false;
    }
    $got10 = strlen($got) > 10 ? substr($got, -10) : $got;
    $candidates = [
        (string)($order['shipping_phone'] ?? ''),
        (string)($order['billing_phone'] ?? ''),
    ];
    $userId = (int)($order['user_id'] ?? 0);
    if ($userId > 0) {
        $CI =& get_instance();
        if ($CI->db->table_exists('users')) {
            $user = $CI->db->select('phone')->where('id', $userId)->get('users')->row_array();
            $candidates[] = (string)($user['phone'] ?? '');
        }
    }
    foreach ($candidates as $candidate) {
        $digits = sk_razorpay_phone_digits($candidate);
        if ($digits === '') {
            continue;
        }
        $last10 = strlen($digits) > 10 ? substr($digits, -10) : $digits;
        if ($digits === $got || $last10 === $got10) {
            return true;
        }
    }
    return false;
}

function sk_razorpay_order_vendor_ok(int $shopOrderId, int $noteVendorId): bool {
    return sk_razorpay_webhook_tenant_ok($shopOrderId, $noteVendorId, $noteVendorId);
}

/**
 * Browser return URL after Curlec FPX / card 3DS / e-wallet (no JWT).
 */
function sk_razorpay_callback_url(): string {
    $url = site_url('shopkart-api/payment/razorpay-return');
    if (stripos($url, 'http://2deal.my') === 0 || stripos($url, 'http://www.2deal.my') === 0) {
        $url = 'https://' . substr($url, strlen('http://'));
    }
    return $url;
}

/**
 * Collect Razorpay/Curlec redirect fields from GET, POST, or JSON.
 *
 * @return array{razorpay_order_id:string,razorpay_payment_id:string,razorpay_signature:string,error_code:string,error_description:string,error_reason:string}
 */
function sk_razorpay_collect_callback_params(): array {
    $CI =& get_instance();
    $json = json_decode((string)$CI->input->raw_input_stream, true);
    if (!is_array($json)) {
        $json = [];
    }

    $error = $CI->input->post('error');
    if (!is_array($error)) {
        $error = $CI->input->get('error');
    }
    if (!is_array($error)) {
        $error = is_array($json['error'] ?? null) ? $json['error'] : [];
    }

    $meta = is_array($error['metadata'] ?? null) ? $error['metadata'] : [];

    $rzpOrderId = trim((string)(
        $CI->input->post('razorpay_order_id')
        ?: $CI->input->get('razorpay_order_id')
        ?: ($json['razorpay_order_id'] ?? '')
        ?: ($meta['order_id'] ?? '')
    ));
    $rzpPaymentId = trim((string)(
        $CI->input->post('razorpay_payment_id')
        ?: $CI->input->get('razorpay_payment_id')
        ?: ($json['razorpay_payment_id'] ?? '')
        ?: ($meta['payment_id'] ?? '')
    ));
    $rzpSignature = trim((string)(
        $CI->input->post('razorpay_signature')
        ?: $CI->input->get('razorpay_signature')
        ?: ($json['razorpay_signature'] ?? '')
    ));

    return [
        'razorpay_order_id'   => $rzpOrderId,
        'razorpay_payment_id' => $rzpPaymentId,
        'razorpay_signature'  => $rzpSignature,
        'error_code'          => trim((string)($error['code'] ?? '')),
        'error_description'   => trim((string)($error['description'] ?? '')),
        'error_reason'        => trim((string)($error['reason'] ?? '')),
    ];
}

/**
 * Fetch payments for a Razorpay order (used when redirect omits payment_id).
 */
function sk_razorpay_fetch_order_payments(string $orderId, array $settings = null): array {
    $orderId = trim($orderId);
    if ($orderId === '') {
        return [];
    }
    if ($settings === null) {
        $CI =& get_instance();
        if (!isset($CI->Sk_Admin_model)) {
            $CI->load->model('Sk_Admin_model');
        }
        $settings = $CI->Sk_Admin_model->get_settings();
    }
    $keyId = trim((string)($settings['razorpay_key_id'] ?? config_item('razorpay_key_id') ?? ''));
    $keySecret = sk_razorpay_key_secret($settings);
    if ($keyId === '' || $keySecret === '') {
        return [];
    }

    $ch = curl_init('https://api.razorpay.com/v1/orders/' . rawurlencode($orderId) . '/payments');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD        => $keyId . ':' . $keySecret,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 20,
    ]);
    $response = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($httpCode !== 200 || !is_string($response) || $response === '') {
        return [];
    }
    $decoded = json_decode($response, true);
    $items = $decoded['items'] ?? [];
    return is_array($items) ? $items : [];
}

/**
 * Split a customer payment into ShopKart commission and the vendor remainder.
 * Amounts are integer paise. Rounding: commission is rounded half-up, vendor gets the rest.
 * This does not create a Razorpay Route transfer.
 *
 * @return array{gross_paise:int,commission_paise:int,vendor_paise:int,rate:float}
 */
function sk_razorpay_commission_split(float $grossAmount, float $ratePercent): array {
    $grossPaise = (int)round($grossAmount * 100);
    if ($grossPaise < 0) {
        $grossPaise = 0;
    }
    $rate = $ratePercent;
    if ($rate < 0) {
        $rate = 0.0;
    }
    if ($rate > 100) {
        $rate = 100.0;
    }
    $commissionPaise = (int)round($grossPaise * ($rate / 100));
    if ($commissionPaise > $grossPaise) {
        $commissionPaise = $grossPaise;
    }
    return [
        'gross_paise'      => $grossPaise,
        'commission_paise' => $commissionPaise,
        'vendor_paise'     => $grossPaise - $commissionPaise,
        'rate'             => $rate,
    ];
}

/**
 * Record the commission split on the payment-link notes.
 * Looks up the vendor from vendor_id, or from the product when only product_id is present.
 * Never adds a Razorpay transfers payload.
 */
function sk_razorpay_apply_commission_notes(array $notes, float $amount): array {
    $CI =& get_instance();
    $vendorId = (int)($notes['vendor_id'] ?? 0);
    if ($vendorId < 1 && !empty($notes['product_id']) && isset($CI->db)) {
        $productId = (int)$notes['product_id'];
        if ($productId > 0 && $CI->db->table_exists('products')) {
            $product = $CI->db->select('vendor_id')->where('id', $productId)->get('products')->row_array();
            $vendorId = (int)($product['vendor_id'] ?? 0);
        }
    }
    if ($vendorId < 1 || !isset($CI->db) || !$CI->db->table_exists('vendors')) {
        return $notes;
    }
    $vendor = $CI->db->select('id, commission_rate')->where('id', $vendorId)->get('vendors')->row_array();
    if (!$vendor) {
        return $notes;
    }
    $split = sk_razorpay_commission_split($amount, (float)($vendor['commission_rate'] ?? 0));
    $notes['vendor_id'] = (string)$vendorId;
    $notes['commission_rate'] = (string)$split['rate'];
    $notes['commission_paise'] = (string)$split['commission_paise'];
    $notes['vendor_paise'] = (string)$split['vendor_paise'];
    $notes['route_status'] = 'not_linked';
    sk_razorpay_ensure_vendor_account((int)$vendorId);
    return $notes;
}

/** Linked-account row. Transfers stay blocked until Razorpay Route onboarding exists. */
function sk_razorpay_ensure_vendor_account(int $vendorId): array {
    $empty = [
        'vendor_id'          => $vendorId,
        'provider'           => 'razorpay',
        'linked_account_id'  => '',
        'onboarding_status'  => 'not_linked',
        'transfer_allowed'   => 0,
    ];
    if ($vendorId < 1) {
        return $empty;
    }
    $CI =& get_instance();
    if (!isset($CI->db)) {
        return $empty;
    }
    if (!$CI->db->table_exists('vendor_razorpay_accounts')) {
        $CI->db->query(
            "CREATE TABLE `vendor_razorpay_accounts` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `vendor_id` INT UNSIGNED NOT NULL,
                `provider` VARCHAR(24) NOT NULL DEFAULT 'razorpay',
                `linked_account_id` VARCHAR(64) NULL DEFAULT NULL,
                `onboarding_status` VARCHAR(32) NOT NULL DEFAULT 'not_linked',
                `transfer_allowed` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` DATETIME NOT NULL,
                `updated_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_vendor_provider` (`vendor_id`, `provider`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }
    $row = $CI->db->where('vendor_id', $vendorId)->where('provider', 'razorpay')->get('vendor_razorpay_accounts')->row_array();
    if ($row) {
        return $row;
    }
    $now = date('Y-m-d H:i:s');
    $CI->db->insert('vendor_razorpay_accounts', [
        'vendor_id'         => $vendorId,
        'provider'          => 'razorpay',
        'linked_account_id' => null,
        'onboarding_status' => 'not_linked',
        'transfer_allowed'  => 0,
        'created_at'        => $now,
        'updated_at'        => $now,
    ]);
    $empty['id'] = (int)$CI->db->insert_id();
    return $empty;
}
