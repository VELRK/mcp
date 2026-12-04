<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Meta Billing Hub payment account for tenant and admin dashboards.
 * The hub URL shape is asset_id + business_id + payment_account_id.
 */

function sk_meta_payment_digits(string $value): string
{
    return preg_replace('/\D+/', '', $value) ?: '';
}

/**
 * The Billing Hub account from the admin payment page.
 *
 * @return array{asset_id:string,business_id:string,payment_account_id:string}
 */
function sk_meta_payment_known_hub(): array
{
    return [
        'asset_id'           => '2076326679671502',
        'business_id'        => '367977279738963',
        'payment_account_id' => '2022636088354882',
    ];
}

function sk_meta_payment_billing_url(string $assetId, string $businessId, string $paymentAccountId): string
{
    $assetId = sk_meta_payment_digits($assetId);
    $businessId = sk_meta_payment_digits($businessId);
    $paymentAccountId = sk_meta_payment_digits($paymentAccountId);
    if ($assetId === '' && $businessId === '' && $paymentAccountId === '') {
        return 'https://business.facebook.com/billing_hub/payment_settings';
    }
    return 'https://business.facebook.com/latest/billing_hub/accounts/details/?asset_id='
        . rawurlencode($assetId)
        . '&business_id=' . rawurlencode($businessId)
        . '&payment_account_id=' . rawurlencode($paymentAccountId)
        . '&placement=BILLING_HUB&payment_method_id=';
}

function sk_meta_payment_method_label(string $fundingId, string $paymentAccountId): string
{
    if (sk_meta_payment_digits($fundingId) !== '') {
        return 'Added';
    }
    if (sk_meta_payment_digits($paymentAccountId) !== '') {
        return 'Account linked';
    }
    return 'Missing';
}

/**
 * Fill the known Billing Hub payment only when this shop is that asset or business.
 *
 * @param array<string,mixed> $row
 * @return array<string,mixed>
 */
function sk_meta_payment_fill_known(array $row): array
{
    $known = sk_meta_payment_known_hub();
    $asset = sk_meta_payment_digits((string)($row['asset_id'] ?? ''));
    $biz = sk_meta_payment_digits((string)($row['business_id'] ?? ''));
    $pay = sk_meta_payment_digits((string)($row['payment_account_id'] ?? ''));
    $waba = sk_meta_payment_digits((string)($row['waba_id'] ?? ''));
    $ba = sk_meta_payment_digits((string)($row['ba_account_id'] ?? ''));
    $hit = in_array($known['asset_id'], [$asset, $waba, $ba], true)
        || $biz === $known['business_id']
        || $pay === $known['payment_account_id'];
    if (!$hit) {
        return $row;
    }
    if ($biz === '') {
        $row['business_id'] = $known['business_id'];
    }
    if ($pay === '') {
        $row['payment_account_id'] = $known['payment_account_id'];
    }
    if ($asset === '' && $ba === '' && $waba === '') {
        $row['asset_id'] = $known['asset_id'];
    }
    return $row;
}

/**
 * @param mixed $node
 * @return array{amount:string,currency:string}
 */
function sk_meta_payment_money($node): array
{
    if (is_string($node) || is_numeric($node)) {
        return ['amount' => trim((string)$node), 'currency' => ''];
    }
    if (!is_array($node)) {
        return ['amount' => '', 'currency' => ''];
    }
    if (isset($node['total_amount']) || isset($node['net_amount'])) {
        return [
            'amount'   => trim((string)($node['total_amount'] ?? $node['net_amount'] ?? '')),
            'currency' => trim((string)($node['currency'] ?? '')),
        ];
    }
    return [
        'amount'   => trim((string)($node['amount'] ?? $node['value'] ?? '')),
        'currency' => trim((string)($node['currency'] ?? '')),
    ];
}

/**
 * @param array<string,mixed> $data
 * @return array{amount:string,currency:string,available:string}
 */
function sk_meta_payment_read_credit(array $data): array
{
    $rows = [];
    if (isset($data['data']) && is_array($data['data'])) {
        $rows = $data['data'];
    } elseif (isset($data['extendedcredits']['data']) && is_array($data['extendedcredits']['data'])) {
        $rows = $data['extendedcredits']['data'];
    }
    $first = is_array($rows[0] ?? null) ? $rows[0] : [];
    $balance = sk_meta_payment_money($first['balance'] ?? ($first['max_balance'] ?? ''));
    $available = sk_meta_payment_money($first['credit_available'] ?? '');
    return [
        'amount'    => $balance['amount'],
        'currency'  => $balance['currency'] !== '' ? $balance['currency'] : $available['currency'],
        'available' => $available['amount'],
    ];
}

/**
 * @param array<string,mixed> $data
 * @return array{amount:string,currency:string,period:string}
 */
function sk_meta_payment_read_invoice(array $data): array
{
    $rows = [];
    if (isset($data['business_invoices']['data']) && is_array($data['business_invoices']['data'])) {
        $rows = $data['business_invoices']['data'];
    } elseif (isset($data['data']) && is_array($data['data'])) {
        $rows = $data['data'];
    }
    $first = is_array($rows[0] ?? null) ? $rows[0] : [];
    $money = sk_meta_payment_money($first['billed_amount_details'] ?? '');
    return [
        'amount'   => $money['amount'],
        'currency' => $money['currency'],
        'period'   => trim((string)($first['billing_period'] ?? '')),
    ];
}

/**
 * @return array<string,mixed>
 */
function sk_meta_payment_blank(string $shop = ''): array
{
    return [
        'vendor_id'           => 0,
        'shop'                => $shop,
        'business_id'         => '',
        'business_name'       => '',
        'asset_id'            => '',
        'waba_id'             => '',
        'payment_account_id'  => '',
        'funding_id'          => '',
        'method_label'        => 'Missing',
        'currency'            => '',
        'credit_balance'      => '',
        'credit_available'    => '',
        'invoice_total'       => '',
        'invoice_period'      => '',
        'billing_url'         => sk_meta_payment_billing_url('', '', ''),
        'error'               => '',
        'checked_at'          => '',
    ];
}

/**
 * @param array<string,mixed> $payload
 * @return array<string,mixed>
 */
function sk_meta_payment_present(array $payload): array
{
    $row = sk_meta_payment_blank((string)($payload['shop'] ?? ''));
    foreach (['vendor_id', 'shop', 'business_id', 'business_name', 'asset_id', 'waba_id', 'ba_account_id', 'payment_account_id', 'funding_id', 'currency', 'credit_balance', 'credit_available', 'invoice_total', 'invoice_period', 'error', 'checked_at'] as $key) {
        if (array_key_exists($key, $payload)) {
            $row[$key] = $payload[$key];
        }
    }
    $row = sk_meta_payment_fill_known($row);
    $asset = sk_meta_payment_digits((string)($row['asset_id'] ?? ''));
    if ($asset === '') {
        $asset = sk_meta_payment_digits((string)($row['ba_account_id'] ?? $row['waba_id'] ?? ''));
        $row['asset_id'] = $asset;
    }
    $row['business_id'] = sk_meta_payment_digits((string)$row['business_id']);
    $row['payment_account_id'] = sk_meta_payment_digits((string)$row['payment_account_id']);
    $row['funding_id'] = sk_meta_payment_digits((string)$row['funding_id']);
    $row['method_label'] = sk_meta_payment_method_label((string)$row['funding_id'], (string)$row['payment_account_id']);
    $row['billing_url'] = sk_meta_payment_billing_url((string)$row['asset_id'], (string)$row['business_id'], (string)$row['payment_account_id']);
    $row['vendor_id'] = (int)$row['vendor_id'];
    return $row;
}

/**
 * @return array{ok:bool,data:array<string,mixed>,error:string}
 */
function sk_meta_payment_graph(string $path, string $token, ?array $settings = null): array
{
    if (!function_exists('sk_wa_cloud_config')) {
        $CI = function_exists('get_instance') ? get_instance() : null;
        if ($CI) {
            $CI->load->helper('sk_whatsapp_cloud');
        }
    }
    $cfg = function_exists('sk_wa_cloud_config') ? sk_wa_cloud_config($settings) : ['graph_base' => 'https://graph.facebook.com/v21.0'];
    $url = rtrim((string)($cfg['graph_base'] ?? 'https://graph.facebook.com/v21.0'), '/') . '/' . ltrim($path, '/');
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_HTTPHEADER     => ['Accept: application/json', 'Authorization: Bearer ' . $token],
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $json = is_string($raw) ? json_decode($raw, true) : null;
    $json = is_array($json) ? $json : [];
    $apiErr = trim((string)($json['error']['message'] ?? ''));
    return [
        'ok'    => $err === '' && $status >= 200 && $status < 300 && $apiErr === '',
        'data'  => $json,
        'error' => $err !== '' ? $err : $apiErr,
    ];
}

/**
 * @param array<string,mixed> $account
 * @return array<string,mixed>
 */
function sk_meta_payment_live(array $account, ?array $settings = null): array
{
    $shop = trim((string)($account['business_name'] ?? $account['shop'] ?? ''));
    $base = sk_meta_payment_present([
        'vendor_id'          => (int)($account['vendor_id'] ?? 0),
        'shop'               => $shop !== '' ? $shop : 'Shop',
        'business_id'        => (string)($account['business_id'] ?? ''),
        'asset_id'           => (string)($account['ba_account_id'] ?? ''),
        'waba_id'            => (string)($account['waba_id'] ?? ''),
        'ba_account_id'      => (string)($account['ba_account_id'] ?? ''),
        'payment_account_id' => (string)($account['payment_account_id'] ?? ''),
    ]);
    $phone = trim((string)($account['phone_number_id'] ?? ''));
    if (!function_exists('sk_meta_ba_access_token')) {
        $CI = function_exists('get_instance') ? get_instance() : null;
        if ($CI) {
            $CI->load->helper('sk_meta_business_agent');
        }
    }
    $token = function_exists('sk_meta_ba_access_token') ? sk_meta_ba_access_token($phone, $settings) : '';
    if ($token === '') {
        $base['error'] = 'Meta token is missing for this shop.';
        $base['checked_at'] = date('Y-m-d H:i:s');
        return $base;
    }

    $notes = [];
    if ($base['business_id'] !== '') {
        $biz = sk_meta_payment_graph($base['business_id'] . '?fields=id,name,payment_account_id', $token, $settings);
        if (!empty($biz['ok'])) {
            $base['business_name'] = trim((string)($biz['data']['name'] ?? $base['business_name']));
            $pay = sk_meta_payment_digits((string)($biz['data']['payment_account_id'] ?? ''));
            if ($pay !== '') {
                $base['payment_account_id'] = $pay;
            }
        } elseif (($biz['error'] ?? '') !== '') {
            $notes[] = (string)$biz['error'];
        }
        $credit = sk_meta_payment_graph($base['business_id'] . '/extendedcredits?fields=balance,credit_available,max_balance', $token, $settings);
        if (!empty($credit['ok'])) {
            $money = sk_meta_payment_read_credit($credit['data']);
            $base['credit_balance'] = $money['amount'];
            $base['credit_available'] = $money['available'];
            if ($money['currency'] !== '') {
                $base['currency'] = $money['currency'];
            }
        }
        $start = date('Y-m-01', strtotime('-2 months'));
        $end = date('Y-m-t');
        $inv = sk_meta_payment_graph(
            $base['business_id'] . '/business_invoices?fields=billed_amount_details,billing_period,invoice_id&start_date=' . $start . '&end_date=' . $end,
            $token,
            $settings
        );
        if (!empty($inv['ok'])) {
            $invoice = sk_meta_payment_read_invoice($inv['data']);
            $base['invoice_total'] = $invoice['amount'];
            $base['invoice_period'] = $invoice['period'];
            if ($invoice['currency'] !== '' && $base['currency'] === '') {
                $base['currency'] = $invoice['currency'];
            }
        }
    }
    if ($base['waba_id'] !== '') {
        $waba = sk_meta_payment_graph($base['waba_id'] . '?fields=id,name,currency,primary_funding_id', $token, $settings);
        if (!empty($waba['ok'])) {
            $base['funding_id'] = sk_meta_payment_digits((string)($waba['data']['primary_funding_id'] ?? ''));
            $currency = trim((string)($waba['data']['currency'] ?? ''));
            if ($currency !== '') {
                $base['currency'] = $currency;
            }
            if ($base['business_name'] === '' && !empty($waba['data']['name'])) {
                $base['business_name'] = trim((string)$waba['data']['name']);
            }
        } elseif (($waba['error'] ?? '') !== '') {
            $notes[] = (string)$waba['error'];
        }
    }
    $base['error'] = $notes ? $notes[0] : '';
    $base['checked_at'] = date('Y-m-d H:i:s');
    return sk_meta_payment_present($base);
}

/**
 * @param array<string,mixed> $account
 * @return array<string,mixed>
 */
function sk_meta_payment_for_account(array $account, ?array $settings = null, bool $allowLive = true): array
{
    $cachedAt = strtotime((string)($account['payment_cached_at'] ?? '')) ?: 0;
    $cached = json_decode((string)($account['payment_cache_json'] ?? ''), true);
    if (is_array($cached) && $cachedAt > 0 && (time() - $cachedAt) < 1800) {
        $cached['shop'] = trim((string)($account['business_name'] ?? $cached['shop'] ?? 'Shop'));
        $cached['vendor_id'] = (int)($account['vendor_id'] ?? 0);
        return sk_meta_payment_present($cached);
    }
    if (!$allowLive) {
        return sk_meta_payment_present([
            'vendor_id'          => (int)($account['vendor_id'] ?? 0),
            'shop'               => (string)($account['business_name'] ?? 'Shop'),
            'business_id'        => (string)($account['business_id'] ?? ''),
            'asset_id'           => (string)($account['ba_account_id'] ?? ''),
            'waba_id'            => (string)($account['waba_id'] ?? ''),
            'ba_account_id'      => (string)($account['ba_account_id'] ?? ''),
            'payment_account_id' => (string)($account['payment_account_id'] ?? ''),
            'error'              => 'Payment details refresh on the next dashboard load.',
        ]);
    }
    $live = sk_meta_payment_live($account, $settings);
    $CI = function_exists('get_instance') ? get_instance() : null;
    if ($CI && (int)($account['id'] ?? 0) > 0) {
        if (!isset($CI->Sk_Vendor_whatsapp_account_model)) {
            $CI->load->model('Sk_Vendor_whatsapp_account_model');
        }
        $CI->Sk_Vendor_whatsapp_account_model->save_payment_cache(
            (int)$account['id'],
            (string)$live['payment_account_id'],
            json_encode($live, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}'
        );
    }
    return $live;
}

/**
 * @return array{mode:string,rows:list<array<string,mixed>>}
 */
function sk_meta_payment_dashboard(int $vendorId = 0): array
{
    $CI = function_exists('get_instance') ? get_instance() : null;
    if (!$CI) {
        return ['mode' => $vendorId > 0 ? 'one' : 'list', 'rows' => []];
    }
    $CI->load->model(['Sk_Vendor_whatsapp_account_model', 'Sk_Admin_model']);
    $CI->load->helper(['sk_whatsapp_cloud', 'sk_meta_business_agent']);
    $settings = $CI->Sk_Admin_model->get_settings();
    $accounts = $CI->Sk_Vendor_whatsapp_account_model->list_payment_accounts($vendorId > 0 ? $vendorId : null);
    $rows = [];
    $liveLeft = $vendorId > 0 ? 1 : 8;
    foreach ($accounts as $account) {
        $cachedAt = (string)($account['payment_cached_at'] ?? '');
        $row = sk_meta_payment_for_account($account, $settings, $liveLeft > 0);
        if ($liveLeft > 0 && (string)($row['checked_at'] ?? '') !== '' && (string)$row['checked_at'] !== $cachedAt) {
            $liveLeft--;
        }
        $rows[] = $row;
    }
    $known = sk_meta_payment_known_hub();
    $seen = false;
    foreach ($rows as $row) {
        if ((string)$row['payment_account_id'] === $known['payment_account_id'] || (string)$row['asset_id'] === $known['asset_id'] || (string)$row['business_id'] === $known['business_id']) {
            $seen = true;
            break;
        }
    }
    if ($vendorId < 1 && !$seen) {
        array_unshift($rows, sk_meta_payment_live([
            'vendor_id'          => 0,
            'business_name'      => 'Meta billing',
            'business_id'        => $known['business_id'],
            'ba_account_id'      => $known['asset_id'],
            'payment_account_id' => $known['payment_account_id'],
        ], $settings));
    }
    return [
        'mode' => $vendorId > 0 ? 'one' : 'list',
        'rows' => $rows,
    ];
}
