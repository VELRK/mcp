<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Minimal Meta Product Catalog sync for the local ecommerce catalog.
 *
 * Flow:
 * 1) Resolve an active WhatsApp vendor account for the vendor.
 * 2) Ensure a Meta product catalog exists and is linked to that WABA.
 * 3) Upsert products to that catalog from the local product table.
 * 4) Or delete rows when products are removed.
 *
 * This is intentionally small and safe: it keeps the catalog sourced from the
 * application database and does not bypass the existing ecommerce logic.
 */

if (!function_exists('sk_meta_ba_http')) {
    require_once APPPATH . 'helpers/sk_meta_business_agent_helper.php';
}

function sk_meta_catalog_http(string $method, string $url, string $token, $body = null, int $timeout = 30): array {
    $method = strtoupper($method);
    $headers = [
        'Accept: application/json',
        'Content-Type: application/json',
        'Authorization: Bearer ' . $token,
    ];
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_CONNECTTIMEOUT => min(15, max(5, $timeout)),
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_CUSTOMREQUEST  => $method,
    ];
    if ($body !== null) {
        $bodyJson = is_string($body) ? $body : json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $opts[CURLOPT_POSTFIELDS] = $bodyJson;
    }
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($err !== '') {
        return ['ok' => false, 'http' => $http, 'error' => $err, 'data' => null, 'raw' => ''];
    }
    $decoded = json_decode((string)$raw, true);
    $ok = $http >= 200 && $http < 300;
    $error = '';
    if (!$ok && is_array($decoded)) {
        $error = (string)($decoded['error']['message'] ?? $decoded['error']['type'] ?? $decoded['message'] ?? $decoded['detail'] ?? 'Meta catalog request failed');
    }
    return [
        'ok'    => $ok,
        'http'  => $http,
        'error' => $error,
        'data'  => is_array($decoded) ? $decoded : null,
        'raw'   => (string)$raw,
    ];
}

function sk_meta_catalog_error_message(string $operation, array $response): string {
    $message = trim((string)($response['error'] ?? 'Meta request failed.'));
    $metaError = is_array($response['data']['error'] ?? null) ? $response['data']['error'] : [];
    $code = trim((string)($metaError['code'] ?? ''));
    $subcode = trim((string)($metaError['error_subcode'] ?? ''));
    $userMsg = trim((string)($metaError['error_user_msg'] ?? $metaError['error_user_title'] ?? ''));
    if ($message === '' && !empty($metaError['message'])) {
        $message = trim((string)$metaError['message']);
    }
    $http = (int)($response['http'] ?? 0);
    $details = [];
    if ($http > 0) {
        $details[] = 'HTTP ' . $http;
    }
    if ($code !== '') {
        $details[] = 'Meta code ' . $code . ($subcode !== '' ? '/' . $subcode : '');
    }
    $error = $operation . ' failed' . ($details ? ' (' . implode(', ', $details) . ')' : '') . ': ' . ($message !== '' ? $message : 'Meta request failed.');
    if ($userMsg !== '' && stripos($error, $userMsg) === false) {
        $error .= ' ' . $userMsg;
    }
    if ($code === '10' || $code === '100' || $code === '200'
        || stripos($message, 'permission') !== false
        || stripos($userMsg, 'admin') !== false
        || stripos($message, 'Missing Permission') !== false
    ) {
        $error .= ' Token scopes like catalog_management are not enough — the token user must be an Admin of that Business Manager.';
    }
    return $error;
}

function sk_meta_catalog_resolve_phone_for_vendor(int $vendorId): ?string {
    if ($vendorId < 1) {
        return null;
    }
    if (function_exists('get_instance') && get_instance() !== null) {
        $CI =& get_instance();
        if (!isset($CI->Sk_Vendor_whatsapp_account_model)) {
            $CI->load->model('Sk_Vendor_whatsapp_account_model');
        }
        $result = $CI->Sk_Vendor_whatsapp_account_model->resolve_for_vendor($vendorId);
        $phone = trim((string)($result['phone_number_id'] ?? ''));
        if ($phone !== '') {
            return $phone;
        }
    }
    return null;
}

/**
 * Tokens for catalog create/list need catalog_management (+ business asset access).
 * Prefer the Meta system-user token; fall back to the vendor WhatsApp Cloud token.
 *
 * @return list<string>
 */
function sk_meta_catalog_candidate_tokens(int $vendorId, string $phoneNumberId, ?array $settings = null): array {
    $tokens = [];
    // The shop WhatsApp token can send messages without catalog_management.
    // Catalog reads must try the platform system user first when it is a different token.
    if (function_exists('sk_meta_ba_config_array')) {
        $platform = trim((string)(sk_meta_ba_config_array()['system_user_token'] ?? ''));
        if ($platform !== '') {
            $tokens[] = $platform;
        }
    }
    $system = '';
    if (function_exists('sk_meta_ba_access_token')) {
        $system = trim((string)sk_meta_ba_access_token($phoneNumberId, $settings));
    }
    if ($system !== '' && !in_array($system, $tokens, true)) {
        $tokens[] = $system;
    }
    $vendorId = (int)$vendorId;
    $phoneNumberId = trim($phoneNumberId);
    if ($vendorId > 0 && $phoneNumberId !== '' && function_exists('get_instance') && get_instance() !== null) {
        $CI =& get_instance();
        if (!isset($CI->Sk_Vendor_whatsapp_account_model)) {
            $CI->load->model('Sk_Vendor_whatsapp_account_model');
        }
        $account = $CI->Sk_Vendor_whatsapp_account_model->get_by_phone($phoneNumberId, true);
        if ((int)($account['vendor_id'] ?? 0) === $vendorId) {
            $catalogTok = trim((string)($account['catalog_access_token'] ?? ''));
            if ($catalogTok !== '' && !in_array($catalogTok, $tokens, true)) {
                array_unshift($tokens, $catalogTok);
            }
            $vendorTok = trim((string)($account['access_token'] ?? ''));
            if ($vendorTok !== '' && !in_array($vendorTok, $tokens, true)) {
                $tokens[] = $vendorTok;
            }
        }
    }
    return $tokens;
}

function sk_meta_catalog_access_token(int $vendorId, string $phoneNumberId, ?array $settings = null): string {
    $tokens = sk_meta_catalog_candidate_tokens($vendorId, $phoneNumberId, $settings);
    return $tokens[0] ?? '';
}

function sk_meta_catalog_permission_hint(string $operationError = ''): string {
    $hint = ' Sync Catalog cannot create a new Meta catalog with the WhatsApp messaging token alone.'
        . ' Use Products → Connect Catalog (Facebook login as a Business Admin) to create/link the catalog automatically,'
        . ' or paste a Catalog ID from Commerce Manager, then Sync again.';
    return trim($operationError . $hint);
}

function sk_meta_catalog_store_catalog_id(int $vendorId, string $phoneNumberId, string $catalogId, ?string $catalogName = null): void {
    if ($vendorId < 1 || trim($phoneNumberId) === '' || trim($catalogId) === '') {
        return;
    }
    if (function_exists('get_instance') && get_instance() !== null) {
        $CI =& get_instance();
        if (!isset($CI->Sk_Vendor_meta_agent_model)) {
            $CI->load->model('Sk_Vendor_meta_agent_model');
        }
        $CI->Sk_Vendor_meta_agent_model->ensure_schema();
        $row = $CI->Sk_Vendor_meta_agent_model->get_by_phone($phoneNumberId);
        $payload = [
            'catalog_id' => trim($catalogId),
            'catalog_name' => trim((string)($catalogName !== null ? $catalogName : ($row['catalog_name'] ?? ''))),
            'last_synced_at' => date('Y-m-d H:i:s'),
            'sync_status' => 'active',
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($row) {
            $CI->db->where('id', (int)$row['id'])->update('vendor_meta_agents', $payload);
        } else {
            $CI->db->insert('vendor_meta_agents', [
                'vendor_id'       => $vendorId,
                'phone_number_id' => $phoneNumberId,
                'catalog_id'      => trim($catalogId),
                'catalog_name'    => trim((string)($catalogName ?? '')),
                'sync_status'     => 'active',
                'onboarded'      => 1,
                'eligible'        => 1,
                'created_at'      => date('Y-m-d H:i:s'),
                'updated_at'      => date('Y-m-d H:i:s'),
                'last_synced_at'  => date('Y-m-d H:i:s'),
            ]);
        }
    }
}

function sk_meta_catalog_pick_first_catalog(array $listResponse, string $preferredName = ''): array {
    $rows = $listResponse['data']['data'] ?? [];
    if (!is_array($rows)) {
        return ['id' => '', 'name' => ''];
    }
    $preferredName = trim($preferredName);
    $fallback = ['id' => '', 'name' => ''];
    foreach ($rows as $catalog) {
        if (!is_array($catalog)) {
            continue;
        }
        $candidateId = trim((string)($catalog['id'] ?? ''));
        if ($candidateId === '') {
            continue;
        }
        $candidateName = trim((string)($catalog['name'] ?? ''));
        $picked = ['id' => $candidateId, 'name' => $candidateName];
        if ($fallback['id'] === '') {
            $fallback = $picked;
        }
        if ($preferredName !== '' && strcasecmp($candidateName, $preferredName) === 0) {
            return $picked;
        }
    }
    return $fallback;
}

/** Catalogs assigned to the current token user (system user), e.g. VelAi Catalog. */
function sk_meta_catalog_list_assigned(string $token): array {
    $token = trim($token);
    if ($token === '') {
        return ['ok' => false, 'http' => 0, 'error' => 'Missing token', 'data' => null];
    }
    $meRes = sk_meta_catalog_http('GET', 'https://graph.facebook.com/v21.0/me?fields=id', $token, null, 20);
    $meId = trim((string)($meRes['data']['id'] ?? ''));
    if ($meId === '') {
        return $meRes['ok'] ? ['ok' => false, 'http' => $meRes['http'], 'error' => 'Could not resolve token user id', 'data' => $meRes['data']] : $meRes;
    }
    return sk_meta_catalog_http(
        'GET',
        'https://graph.facebook.com/v21.0/' . rawurlencode($meId) . '/assigned_product_catalogs?fields=id,name,product_count,vertical',
        $token,
        null,
        30
    );
}

/**
 * Turn on the WhatsApp storefront icon + cart for a phone number.
 * Cloud API defaults is_catalog_visible=false — BA connect does not enable it.
 *
 * @return array{ok:bool,error:string,http?:int}
 */
function sk_meta_catalog_enable_whatsapp_storefront(int $vendorId, string $phoneNumberId, ?array $settings = null): array {
    $vendorId = (int)$vendorId;
    $phoneNumberId = trim($phoneNumberId);
    if ($vendorId < 1 || $phoneNumberId === '') {
        return ['ok' => false, 'error' => 'Vendor and WhatsApp phone number id are required.'];
    }
    $tokens = sk_meta_catalog_candidate_tokens($vendorId, $phoneNumberId, $settings);
    if (!$tokens) {
        return ['ok' => false, 'error' => 'No Meta token available to update commerce settings.'];
    }
    $last = ['ok' => false, 'http' => 0, 'error' => 'Commerce settings update failed.', 'data' => null];
    foreach ($tokens as $candidateToken) {
        if ($candidateToken === '') {
            continue;
        }
        $last = sk_meta_catalog_http(
            'POST',
            'https://graph.facebook.com/v21.0/' . rawurlencode($phoneNumberId) . '/whatsapp_commerce_settings',
            $candidateToken,
            [
                'is_catalog_visible' => true,
                'is_cart_enabled' => true,
            ],
            20
        );
        if (!empty($last['ok'])) {
            return ['ok' => true, 'error' => ''];
        }
    }
    return [
        'ok' => false,
        'error' => sk_meta_catalog_error_message('Enabling WhatsApp catalog storefront', $last),
        'http' => (int)($last['http'] ?? 0),
    ];
}

/**
 * True when this token can load the catalog and its products edge
 * (assigned_product_catalogs can list IDs the user cannot manage).
 *
 * @return array{ok:bool,error:string,name:string}
 */
function sk_meta_catalog_probe_access(string $catalogId, string $token): array {
    $catalogId = preg_replace('/\D+/', '', trim($catalogId)) ?: '';
    $token = trim($token);
    if ($catalogId === '' || $token === '') {
        return ['ok' => false, 'error' => 'Catalog id or token missing.', 'name' => ''];
    }
    $meta = sk_meta_catalog_http(
        'GET',
        'https://graph.facebook.com/v21.0/' . rawurlencode($catalogId) . '?fields=id,name',
        $token,
        null,
        20
    );
    if (empty($meta['ok'])) {
        return [
            'ok' => false,
            'error' => sk_meta_catalog_error_message('Reading product catalog', $meta),
            'name' => '',
        ];
    }
    $products = sk_meta_catalog_http(
        'GET',
        'https://graph.facebook.com/v21.0/' . rawurlencode($catalogId) . '/products?fields=id&limit=1',
        $token,
        null,
        20
    );
    if (empty($products['ok'])) {
        return [
            'ok' => false,
            'error' => sk_meta_catalog_error_message('Listing Meta catalog products', $products),
            'name' => trim((string)($meta['data']['name'] ?? '')),
        ];
    }
    return [
        'ok' => true,
        'error' => '',
        'name' => trim((string)($meta['data']['name'] ?? '')),
    ];
}

/**
 * Businesses this Facebook login can manage (for creating a catalog).
 *
 * @return list<string>
 */
function sk_meta_catalog_token_business_ids(string $token): array {
    $token = trim($token);
    if ($token === '') {
        return [];
    }
    $ids = [];
    $res = sk_meta_catalog_http(
        'GET',
        'https://graph.facebook.com/v21.0/me/businesses?fields=id,name&limit=50',
        $token,
        null,
        25
    );
    foreach (($res['data']['data'] ?? []) as $row) {
        $id = trim((string)($row['id'] ?? ''));
        if ($id !== '' && !in_array($id, $ids, true)) {
            $ids[] = $id;
        }
    }
    return $ids;
}

function sk_meta_catalog_ensure_vendor_catalog(int $vendorId, ?string $phoneNumberId = null, ?array $settings = null, ?string $forceCatalogId = null): array {
    $vendorId = (int)$vendorId;
    if ($vendorId < 1) {
        return ['ok' => false, 'error' => 'Vendor id is required.'];
    }
    $phoneNumberId = trim((string)($phoneNumberId ?: sk_meta_catalog_resolve_phone_for_vendor($vendorId)));
    if ($phoneNumberId === '') {
        return ['ok' => false, 'error' => 'No active WhatsApp number is linked to this vendor.'];
    }
    $tokens = sk_meta_catalog_candidate_tokens($vendorId, $phoneNumberId, $settings);
    if (!$tokens) {
        return ['ok' => false, 'error' => 'Meta access token is missing.'];
    }
    $token = $tokens[0];
    $forceCatalogId = preg_replace('/\D+/', '', trim((string)$forceCatalogId)) ?: '';

    $shopName = 'Shop Catalog';
    $storedCatalogId = '';
    $storedCatalogName = '';
    if (function_exists('get_instance') && get_instance() !== null) {
        $CI =& get_instance();
        if (!isset($CI->Sk_Vendor_model)) {
            $CI->load->model('Sk_Vendor_model');
        }
        $vendor = $CI->Sk_Vendor_model->get_by_id($vendorId);
        $shopName = trim((string)($vendor['business_name'] ?? $vendor['shop_name'] ?? $vendor['owner_name'] ?? ''));
        if ($shopName === '') {
            $shopName = 'Shop Catalog';
        }
        if (!isset($CI->Sk_Vendor_meta_agent_model)) {
            $CI->load->model('Sk_Vendor_meta_agent_model');
        }
        $CI->Sk_Vendor_meta_agent_model->ensure_schema();
        $metaRow = $CI->Sk_Vendor_meta_agent_model->get_by_phone($phoneNumberId);
        if ((int)($metaRow['vendor_id'] ?? 0) === $vendorId) {
            $storedCatalogId = trim((string)($metaRow['catalog_id'] ?? ''));
            $storedCatalogName = trim((string)($metaRow['catalog_name'] ?? ''));
        }
    }

    $metaUrl = 'https://graph.facebook.com/v21.0/' . rawurlencode($phoneNumberId) . '?fields=id,display_phone_number,verified_name';
    $metaRes = sk_meta_catalog_http('GET', $metaUrl, $token, null, 30);
    if (!$metaRes['ok'] && count($tokens) > 1) {
        $token = $tokens[1];
        $metaRes = sk_meta_catalog_http('GET', $metaUrl, $token, null, 30);
    }
    if (!$metaRes['ok']) {
        return ['ok' => false, 'error' => $metaRes['error'] ?: 'Unable to read WhatsApp account metadata.'];
    }
    $businessId = '';
    $account = null;
    $cloudConfig = [];
    if (function_exists('get_instance') && get_instance() !== null) {
        $CI =& get_instance();
        if (!isset($CI->Sk_Vendor_whatsapp_account_model)) {
            $CI->load->model('Sk_Vendor_whatsapp_account_model');
        }
        $candidate = $CI->Sk_Vendor_whatsapp_account_model->get_by_phone($phoneNumberId, true);
        if ((int)($candidate['vendor_id'] ?? 0) === $vendorId) {
            $account = $candidate;
        }
        $businessId = trim((string)($account['business_id'] ?? ''));
        if ($businessId === '') {
            if (!function_exists('sk_wa_cloud_config')) {
                $CI->load->helper('sk_whatsapp_cloud');
            }
            $cloudConfig = sk_wa_cloud_config($settings, $vendorId);
            $businessId = trim((string)($cloudConfig['business_id'] ?? ''));
        }
    }
    $wabaId = trim((string)($account['waba_id'] ?? $cloudConfig['waba_id'] ?? ''));
    $businessLookupError = '';
    if ($businessId === '' && $wabaId !== '' && function_exists('sk_wa_meta_graph')) {
        $ownerRes = sk_wa_meta_graph('GET', $wabaId, ['fields' => 'owner_business_info'], null, $token, $settings);
        if ($ownerRes['ok']) {
            $businessId = trim((string)($ownerRes['data']['owner_business_info']['id'] ?? ''));
        } else {
            $businessLookupError = sk_meta_catalog_error_message('Reading WhatsApp Business Account ownership', $ownerRes);
        }
        if ($businessId === '') {
            $businessesRes = sk_wa_meta_graph('GET', 'me/businesses', ['fields' => 'id'], null, $token, $settings);
            $businesses = $businessesRes['data']['data'] ?? [];
            if (!$businessesRes['ok']) {
                $businessLookupError = sk_meta_catalog_error_message('Listing businesses available to the access token', $businessesRes);
            }
            if ($businessesRes['ok'] && is_array($businesses)) {
                foreach ($businesses as $business) {
                    $candidateBusinessId = trim((string)($business['id'] ?? ''));
                    if ($candidateBusinessId === '') {
                        continue;
                    }
                    foreach (['owned_whatsapp_business_accounts', 'client_whatsapp_business_accounts'] as $edge) {
                        $wabasRes = sk_wa_meta_graph('GET', $candidateBusinessId . '/' . $edge, ['fields' => 'id'], null, $token, $settings);
                        $wabas = $wabasRes['data']['data'] ?? [];
                        if (!$wabasRes['ok'] || !is_array($wabas)) {
                            if (!$wabasRes['ok'] && $businessLookupError === '') {
                                $businessLookupError = sk_meta_catalog_error_message('Checking WhatsApp accounts for an accessible business', $wabasRes);
                            }
                            continue;
                        }
                        foreach ($wabas as $waba) {
                            if (trim((string)($waba['id'] ?? '')) === $wabaId) {
                                $businessId = $candidateBusinessId;
                                break 3;
                            }
                        }
                    }
                }
            }
        }
        if ($businessId !== '' && is_array($account)) {
            $CI->Sk_Vendor_whatsapp_account_model->save_for_vendor($vendorId, [
                'phone_number_id' => $phoneNumberId,
                'waba_id' => $wabaId,
                'business_id' => $businessId,
            ]);
        }
    }
    $catalogId = $forceCatalogId !== '' ? $forceCatalogId : $storedCatalogId;
    $catalogName = $storedCatalogName;
    if ($forceCatalogId !== '') {
        $catalogName = $catalogName !== '' ? $catalogName : ('Catalog ' . $forceCatalogId);
    }

    // Drop a stored/forced catalog the current tokens cannot actually manage.
    if ($catalogId !== '') {
        $probeOk = false;
        foreach ($tokens as $candidateToken) {
            if ($candidateToken === '') {
                continue;
            }
            $probe = sk_meta_catalog_probe_access($catalogId, $candidateToken);
            if (!empty($probe['ok'])) {
                $token = $candidateToken;
                $probeOk = true;
                if ($catalogName === '' && $probe['name'] !== '') {
                    $catalogName = $probe['name'];
                }
                break;
            }
        }
        if (!$probeOk) {
            // Keep force_catalog_id failures explicit; clear stale stored IDs so Sync can recover.
            if ($forceCatalogId !== '') {
                return [
                    'ok' => false,
                    'error' => sk_meta_catalog_permission_hint(
                        'Catalog ' . $catalogId . ' is not readable with the current Meta tokens.'
                    ),
                ];
            }
            $catalogId = '';
            $catalogName = '';
        }
    }

    // 1) Catalogs already linked to this WABA.
    if ($catalogId === '' && $wabaId !== '') {
        $wabaListRes = sk_meta_catalog_http(
            'GET',
            'https://graph.facebook.com/v21.0/' . rawurlencode($wabaId) . '/product_catalogs?fields=id,name,product_count',
            $token,
            null,
            30
        );
        if ($wabaListRes['ok']) {
            $picked = sk_meta_catalog_pick_first_catalog($wabaListRes, $shopName);
            $catalogId = $picked['id'];
            $catalogName = $picked['name'];
        }
    }

    // 2) Catalogs assigned to this system user (e.g. VelAi Catalog on Sona Chips Factory).
    if ($catalogId === '') {
        foreach ($tokens as $candidateToken) {
            $assignedRes = sk_meta_catalog_list_assigned($candidateToken);
            if (!$assignedRes['ok']) {
                continue;
            }
            $picked = sk_meta_catalog_pick_first_catalog($assignedRes, $shopName);
            if ($picked['id'] === '') {
                $picked = sk_meta_catalog_pick_first_catalog($assignedRes);
            }
            if ($picked['id'] !== '') {
                $token = $candidateToken;
                $catalogId = $picked['id'];
                $catalogName = $picked['name'];
                break;
            }
        }
    }

    // 3) Catalogs owned by the WABA owner business.
    if ($catalogId === '' && $businessId !== '') {
        $catalogListUrl = 'https://graph.facebook.com/v21.0/' . rawurlencode($businessId) . '/owned_product_catalogs?fields=id,name,product_count';
        $listRes = sk_meta_catalog_http('GET', $catalogListUrl, $token, null, 30);
        if (!$listRes['ok'] && count($tokens) > 1) {
            foreach ($tokens as $candidateToken) {
                if ($candidateToken === $token) {
                    continue;
                }
                $altList = sk_meta_catalog_http('GET', $catalogListUrl, $candidateToken, null, 30);
                if ($altList['ok']) {
                    $token = $candidateToken;
                    $listRes = $altList;
                    break;
                }
            }
        }
        if ($listRes['ok']) {
            $picked = sk_meta_catalog_pick_first_catalog($listRes, $shopName);
            $catalogId = $picked['id'];
            $catalogName = $picked['name'];
        }
    }

    // 4) No catalog yet → try create on the WABA owner business (needs BM Admin).
    // Most shop tokens only have messaging access — create often fails with (#100) Missing Permission.
    if ($catalogId === '') {
        if ($businessId === '') {
            return [
                'ok' => false,
                'error' => sk_meta_catalog_permission_hint(
                    $businessLookupError !== ''
                        ? $businessLookupError
                        : 'No Meta catalog is linked to this WhatsApp number yet.'
                ),
            ];
        }
        $createRes = ['ok' => false, 'http' => 0, 'error' => '', 'data' => null];
        $createPayloads = [
            ['name' => $shopName, 'vertical' => 'commerce'],
            ['name' => $shopName],
        ];
        foreach ($tokens as $candidateToken) {
            foreach ($createPayloads as $payload) {
                $createRes = sk_meta_catalog_http(
                    'POST',
                    'https://graph.facebook.com/v21.0/' . rawurlencode($businessId) . '/owned_product_catalogs',
                    $candidateToken,
                    $payload,
                    30
                );
                if ($createRes['ok']) {
                    $token = $candidateToken;
                    break 2;
                }
            }
        }
        if (!$createRes['ok']) {
            $metaMsg = sk_meta_catalog_error_message('Creating a product catalog', $createRes);
            // Prefer a Sync-focused message: Sync updates products; it is not a catalog creator for non-admins.
            return [
                'ok' => false,
                'error' => sk_meta_catalog_permission_hint(
                    'No catalog found for this WhatsApp number, and auto-create was denied by Meta. ' . $metaMsg
                ),
            ];
        }
        $catalogId = trim((string)($createRes['data']['id'] ?? ''));
        $catalogName = trim((string)($createRes['data']['name'] ?? $shopName));
    }

    if ($catalogId === '') {
        return ['ok' => false, 'error' => 'Meta catalog id could not be resolved.'];
    }

    // Attach catalog to this WhatsApp number's WABA.
    // If the catalog lives on another BM (e.g. Sona → Intellectworks WABA), share it as an agency asset first.
    $linkOk = false;
    $linkWarning = '';
    if ($wabaId !== '') {
        $already = sk_meta_catalog_http(
            'GET',
            'https://graph.facebook.com/v21.0/' . rawurlencode($wabaId) . '/product_catalogs?fields=id,name',
            $token,
            null,
            20
        );
        if ($already['ok']) {
            foreach (($already['data']['data'] ?? []) as $linked) {
                if (trim((string)($linked['id'] ?? '')) === $catalogId) {
                    $linkOk = true;
                    break;
                }
            }
        }

        if (!$linkOk && $businessId !== '') {
            foreach ($tokens as $candidateToken) {
                $shareRes = sk_meta_catalog_http(
                    'POST',
                    'https://graph.facebook.com/v21.0/' . rawurlencode($catalogId) . '/agencies',
                    $candidateToken,
                    [
                        'business' => $businessId,
                        'permitted_tasks' => ['MANAGE', 'ADVERTISE'],
                    ],
                    30
                );
                // success, or already shared / already has access
                $shareErr = strtolower((string)($shareRes['error'] ?? '') . ' ' . (string)($shareRes['data']['error']['message'] ?? ''));
                if ($shareRes['ok']
                    || strpos($shareErr, 'already') !== false
                    || strpos($shareErr, 'duplicate') !== false
                    || strpos($shareErr, 'exist') !== false
                ) {
                    $token = $candidateToken;
                    break;
                }
            }
        }

        if (!$linkOk) {
            $linkRes = ['ok' => false, 'error' => '', 'data' => null, 'http' => 0];
            foreach ($tokens as $candidateToken) {
                $linkRes = sk_meta_catalog_http(
                    'POST',
                    'https://graph.facebook.com/v21.0/' . rawurlencode($wabaId) . '/product_catalogs',
                    $candidateToken,
                    ['catalog_id' => $catalogId],
                    30
                );
                if ($linkRes['ok']) {
                    $linkOk = true;
                    $token = $candidateToken;
                    break;
                }
                $err = strtolower((string)$linkRes['error'] . ' ' . (string)($linkRes['data']['error']['error_user_msg'] ?? ''));
                if (strpos($err, 'already') !== false || strpos($err, 'exists') !== false) {
                    $linkOk = true;
                    break;
                }
            }
            if (!$linkOk) {
                $linkWarning = trim((string)($linkRes['data']['error']['error_user_msg'] ?? $linkRes['error'] ?? 'Could not link catalog to WhatsApp number.'));
            }
        }

        // Make catalog visible on the WhatsApp profile for this phone number.
        if ($linkOk && $phoneNumberId !== '') {
            foreach ($tokens as $candidateToken) {
                $commerceRes = sk_meta_catalog_http(
                    'POST',
                    'https://graph.facebook.com/v21.0/' . rawurlencode($phoneNumberId) . '/whatsapp_commerce_settings',
                    $candidateToken,
                    [
                        'is_catalog_visible' => true,
                        'is_cart_enabled' => true,
                    ],
                    20
                );
                if ($commerceRes['ok']) {
                    break;
                }
            }
        }
    } else {
        $linkWarning = 'WhatsApp Business Account id is missing for this number.';
    }

    sk_meta_catalog_store_catalog_id($vendorId, $phoneNumberId, $catalogId, $catalogName);

    return [
        'ok'              => true,
        'vendor_id'       => $vendorId,
        'phone_number_id' => $phoneNumberId,
        'business_id'     => $businessId,
        'catalog_id'      => $catalogId,
        'catalog_name'    => $catalogName,
        'waba_linked'     => $linkOk,
        'link_warning'    => $linkOk ? '' : $linkWarning,
    ];
}

/**
 * Build one Meta catalog item payload.
 * Pass $variant to sync a shop product_variants row (grouped under the parent product).
 */
function sk_meta_catalog_build_product_payload(array $product, ?array $variant = null): array {
    $productId = (int)($product['id'] ?? 0);
    $name = trim((string)($product['name'] ?? ''));
    $description = trim((string)($product['short_desc'] ?? $product['description'] ?? ''));
    $currency = strtoupper(trim((string)($product['currency'] ?? 'INR')));
    $imageUrl = trim((string)($product['thumbnail'] ?? $product['image_url'] ?? ''));
    $price = (float)($product['price'] ?? 0);
    $sale = (float)($product['sale_price'] ?? 0);
    $stock = max(0, (int)($product['stock'] ?? 0));
    $retailerId = 'product_' . $productId;
    $sizeLabel = '';
    $itemGroupId = '';

    if (is_array($variant) && !empty($variant['id'])) {
        $variantId = (int)$variant['id'];
        $retailerId = 'product_' . $productId . '_v_' . $variantId;
        $itemGroupId = 'product_' . $productId;
        $sizeLabel = trim((string)($variant['label'] ?? ''));
        if ($sizeLabel === '') {
            $sizeLabel = trim((string)($variant['unit_name'] ?? $variant['unit_symbol'] ?? ''));
        }
        if ($sizeLabel !== '') {
            $name = ($name !== '' ? $name : 'Product') . ' - ' . $sizeLabel;
        }
        $variantPrice = (float)($variant['price'] ?? 0);
        $variantSale = isset($variant['sale_price']) && $variant['sale_price'] !== null && $variant['sale_price'] !== ''
            ? (float)$variant['sale_price']
            : 0.0;
        if ($variantPrice <= 0 && !empty($variant['effective_price'])) {
            $variantPrice = (float)$variant['effective_price'];
        }
        if ($variantPrice > 0) {
            $price = $variantPrice;
            $sale = $variantSale > 0 ? $variantSale : 0.0;
        } elseif ($variantSale > 0) {
            $sale = $variantSale;
        }
        if (array_key_exists('stock', $variant) && $variant['stock'] !== null && $variant['stock'] !== '') {
            $stock = max(0, (int)$variant['stock']);
        }
        $variantImage = trim((string)($variant['image_url'] ?? $variant['image'] ?? ''));
        if ($variantImage !== '') {
            $imageUrl = $variantImage;
        }
    }

    if ($sale > 0 && ($price <= 0 || $sale < $price)) {
        $price = $sale;
    }
    if ($imageUrl !== '' && !preg_match('#^https?://#i', $imageUrl)) {
        $base = function_exists('base_url') ? rtrim(base_url(), '/') : 'https://talkaipilot.com';
        $imageUrl = $base . '/' . ltrim($imageUrl, '/');
    }
    // Meta requires image_url on create — fall back to product thumbnail, then a stable site image.
    if ($imageUrl === '') {
        $fallback = trim((string)($product['thumbnail'] ?? $product['image'] ?? ''));
        if ($fallback !== '' && !preg_match('#^https?://#i', $fallback)) {
            $base = function_exists('base_url') ? rtrim(base_url(), '/') : 'https://talkaipilot.com';
            $fallback = $base . '/' . ltrim($fallback, '/');
        }
        $imageUrl = $fallback !== '' ? $fallback : 'https://talkaipilot.com/assets/img/logo.png';
    }
    $status = strtolower(trim((string)($product['status'] ?? 'active')));
    if ($status !== '' && $status !== 'active') {
        $stock = 0;
    }
    if (is_array($variant) && isset($variant['status']) && (int)$variant['status'] !== 1) {
        $stock = 0;
    }

    // Meta Product Catalog price is an integer in the currency's smallest unit (paise for INR).
    $priceMinor = (int)round(max(0, $price) * 100);
    if ($priceMinor < 1) {
        $priceMinor = 100;
    }
    $payload = [
        'retailer_id' => $retailerId,
        'name'        => $name !== '' ? $name : 'Product',
        'description' => $description !== '' ? mb_substr($description, 0, 1000) : 'Product from local catalog.',
        'price'       => $priceMinor,
        'currency'    => $currency !== '' ? $currency : 'INR',
        'availability'=> $stock > 0 ? 'in stock' : 'out of stock',
        'condition'   => 'new',
        'brand'       => 'Shop',
        'origin_country' => 'IN',
        'url'         => function_exists('base_url') ? rtrim(base_url(), '/') . '/' : 'https://talkaipilot.com/',
        'image_url'   => $imageUrl,
    ];
    if ($itemGroupId !== '') {
        $payload['item_group_id'] = $itemGroupId;
    }
    if ($sizeLabel !== '') {
        $payload['size'] = $sizeLabel;
    }
    return $payload;
}

/**
 * Expand a product into Meta catalog rows (one per active variant, or one base product).
 *
 * @return list<array{product:array,variant:?array,payload:array}>
 */
function sk_meta_catalog_expand_product_rows(array $product): array {
    $productId = (int)($product['id'] ?? 0);
    $variants = [];
    if ($productId > 0 && function_exists('get_instance') && get_instance() !== null) {
        $CI =& get_instance();
        // Prefer the variant model (labels, effective_price, image_url).
        if (!isset($CI->Sk_Product_variant_model) && isset($CI->load) && method_exists($CI->load, 'model')) {
            try {
                $CI->load->model('Sk_Product_variant_model');
            } catch (Throwable $e) {
                // Fall through to direct query.
            }
        }
        if (isset($CI->Sk_Product_variant_model) && method_exists($CI->Sk_Product_variant_model, 'get_by_product')) {
            $variants = $CI->Sk_Product_variant_model->get_by_product($productId, true);
        }
        // Direct DB fallback when model is unavailable (CLI stubs) or returned nothing.
        if (empty($variants) && isset($CI->db) && method_exists($CI->db, 'table_exists') && $CI->db->table_exists('product_variants')) {
            $CI->db->from('product_variants')->where('product_id', $productId)->where('status', 1);
            if (method_exists($CI->db, 'order_by')) {
                $CI->db->order_by('is_default', 'DESC')->order_by('sort_order', 'ASC')->order_by('id', 'ASC');
            }
            $variants = $CI->db->get()->result_array();
            foreach ($variants as &$v) {
                if (empty($v['label']) && !empty($v['unit_value'])) {
                    $v['label'] = (string)$v['unit_value'];
                }
                $base = (float)($v['price'] ?? 0);
                $sale = isset($v['sale_price']) && $v['sale_price'] !== null && $v['sale_price'] !== ''
                    ? (float)$v['sale_price'] : null;
                $v['effective_price'] = ($sale !== null && $sale > 0 && $sale < $base) ? $sale : $base;
                if (!empty($v['image']) && empty($v['image_url'])) {
                    $v['image_url'] = $v['image'];
                }
            }
            unset($v);
        }
    }
    $out = [];
    $sellable = [];
    foreach ($variants as $variant) {
        if (!is_array($variant) || empty($variant['id'])) {
            continue;
        }
        $label = trim((string)($variant['label'] ?? ''));
        $ownPrice = (float)($variant['price'] ?? 0);
        $ownSale = (float)($variant['sale_price'] ?? 0);
        $ownImage = trim((string)($variant['image'] ?? $variant['image_url'] ?? ''));
        $ownUnit = (int)($variant['unit_id'] ?? 0);
        if ($label === '' && $ownPrice <= 0 && $ownSale <= 0 && $ownImage === '' && $ownUnit < 1) {
            continue;
        }
        $sellable[] = $variant;
    }
    if ($sellable !== []) {
        foreach ($sellable as $variant) {
            $out[] = [
                'product' => $product,
                'variant' => $variant,
                'payload' => sk_meta_catalog_build_product_payload($product, $variant),
            ];
        }
    }
    if (!$out) {
        $out[] = [
            'product' => $product,
            'variant' => null,
            'payload' => sk_meta_catalog_build_product_payload($product, null),
        ];
    }
    return $out;
}

/**
 * Delete a Meta catalog product item.
 * Prefer Meta item id (DELETE /{item-id}). Fall back to retailer_id query on the catalog.
 *
 * @param string $catalogId Meta catalog id
 * @param string $retailerId Local retailer_id (e.g. product_12)
 * @param string $token Access token
 * @param string $metaItemId Optional Graph product item id
 */
function sk_meta_catalog_delete_product(string $catalogId, string $retailerId, string $token, string $metaItemId = ''): array {
    $catalogId = trim($catalogId);
    $retailerId = trim($retailerId);
    $metaItemId = trim($metaItemId);
    $token = trim($token);
    if ($token === '') {
        return ['ok' => false, 'error' => 'Missing token', 'data' => null, 'http' => 0];
    }
    if ($metaItemId !== '') {
        $byId = sk_meta_catalog_http('DELETE', 'https://graph.facebook.com/v21.0/' . rawurlencode($metaItemId), $token, null, 30);
        if ($byId['ok']) {
            return $byId;
        }
    }
    if ($catalogId === '' || $retailerId === '') {
        return ['ok' => false, 'error' => 'catalog id and retailer id are required', 'data' => null, 'http' => 0];
    }
    // Batch delete by retailer_id (supported on many catalogs).
    $batch = sk_meta_catalog_http(
        'POST',
        'https://graph.facebook.com/v21.0/' . rawurlencode($catalogId) . '/items_batch',
        $token,
        [
            'item_type' => 'PRODUCT_ITEM',
            'requests' => [[
                'method' => 'DELETE',
                'retailer_id' => $retailerId,
            ]],
        ],
        40
    );
    if ($batch['ok']) {
        $status = $batch['data']['validation_status'][0] ?? null;
        $errs = is_array($status) ? ($status['errors'] ?? []) : [];
        if (!$errs) {
            return $batch;
        }
    }
    $url = 'https://graph.facebook.com/v21.0/' . rawurlencode($catalogId) . '/products?retailer_id=' . rawurlencode($retailerId);
    return sk_meta_catalog_http('DELETE', $url, $token, null, 30);
}

/**
 * List Meta catalog products as [{id, retailer_id}, ...] (paginated).
 *
 * @return array{ok:bool,error:string,items:list<array{id:string,retailer_id:string}>}
 */
function sk_meta_catalog_list_items(string $catalogId, string $token): array {
    $items = [];
    $url = 'https://graph.facebook.com/v21.0/' . rawurlencode($catalogId) . '/products?fields=id,retailer_id&limit=100';
    $guard = 0;
    while ($url !== '' && $guard < 20) {
        $guard++;
        $res = sk_meta_catalog_http('GET', $url, $token, null, 30);
        if (!$res['ok']) {
            return ['ok' => false, 'error' => sk_meta_catalog_error_message('Listing Meta catalog products', $res), 'items' => $items];
        }
        foreach (($res['data']['data'] ?? []) as $row) {
            $id = trim((string)($row['id'] ?? ''));
            $rid = trim((string)($row['retailer_id'] ?? ''));
            if ($id === '' && $rid === '') {
                continue;
            }
            $items[] = ['id' => $id, 'retailer_id' => $rid];
        }
        $next = trim((string)($res['data']['paging']['next'] ?? ''));
        $url = $next;
    }
    return ['ok' => true, 'items' => $items, 'error' => ''];
}

/** @deprecated use sk_meta_catalog_list_items */
function sk_meta_catalog_list_retailer_ids(string $catalogId, string $token): array {
    $listed = sk_meta_catalog_list_items($catalogId, $token);
    $ids = [];
    foreach ($listed['items'] as $item) {
        if ($item['retailer_id'] !== '') {
            $ids[] = $item['retailer_id'];
        }
    }
    return ['ok' => !empty($listed['ok']), 'ids' => $ids, 'error' => (string)($listed['error'] ?? '')];
}

/**
 * Sync local shop products → Meta catalog.
 * - Upsert each active variant (or base product when no variants).
 * - Delete Meta items for this shop that are no longer in the local active set.
 */
function sk_meta_catalog_sync_vendor_products(int $vendorId, ?string $phoneNumberId = null, ?array $settings = null, ?string $forceCatalogId = null): array {
    $vendorId = (int)$vendorId;
    if ($vendorId < 1) {
        return ['ok' => false, 'error' => 'Vendor id is required.'];
    }
    $catalog = sk_meta_catalog_ensure_vendor_catalog($vendorId, $phoneNumberId, $settings, $forceCatalogId);
    if (!$catalog['ok']) {
        return ['ok' => false, 'error' => $catalog['error']];
    }

    $rows = [];
    if (function_exists('get_instance') && get_instance() !== null) {
        $CI =& get_instance();
        if (!isset($CI->Sk_Product_variant_model)) {
            $CI->load->model('Sk_Product_variant_model');
        }
        // Only this vendor's products (do not or_where vendor_id=0 — that leaks other shops).
        $CI->db->from('products')->where('vendor_id', $vendorId);
        if ($CI->db->field_exists('status', 'products')) {
            $CI->db->where('status', 'active');
        }
        $rows = $CI->db->order_by('id', 'ASC')->get()->result_array();
    }

    $tokens = sk_meta_catalog_candidate_tokens($vendorId, (string)($phoneNumberId ?: $catalog['phone_number_id']), $settings);
    $token = $tokens[0] ?? sk_meta_catalog_access_token($vendorId, (string)($phoneNumberId ?: $catalog['phone_number_id']), $settings);
    $catalogId = trim((string)$catalog['catalog_id']);
    $keepRetailerIds = [];
    $productsSynced = [];

    foreach ($rows as $product) {
        foreach (sk_meta_catalog_expand_product_rows($product) as $entry) {
            $payload = $entry['payload'];
            $variant = $entry['variant'];
            $retailerId = (string)($payload['retailer_id'] ?? '');
            if ($retailerId !== '') {
                $keepRetailerIds[$retailerId] = true;
            }
            $res = ['ok' => false, 'error' => 'No token', 'data' => null, 'http' => 0];
            foreach ($tokens ?: [$token] as $candidateToken) {
                if ($candidateToken === '') {
                    continue;
                }
                // Create/upsert via /products first (requires image_url). Batch UPDATE alone
                // can return HTTP 200 without creating a missing retailer_id.
                $res = sk_meta_catalog_http(
                    'POST',
                    'https://graph.facebook.com/v21.0/' . rawurlencode($catalogId) . '/products',
                    $candidateToken,
                    $payload,
                    30
                );
                if (!$res['ok']) {
                    $batchData = $payload;
                    unset($batchData['retailer_id']);
                    $batch = sk_meta_catalog_http(
                        'POST',
                        'https://graph.facebook.com/v21.0/' . rawurlencode($catalogId) . '/items_batch',
                        $candidateToken,
                        [
                            'item_type' => 'PRODUCT_ITEM',
                            'allow_upsert' => true,
                            'requests' => [[
                                'method' => 'UPDATE',
                                'retailer_id' => $retailerId,
                                'data' => $batchData,
                            ]],
                        ],
                        40
                    );
                    $batchOk = !empty($batch['ok']);
                    $handles = $batch['data']['handles'] ?? null;
                    $validation = $batch['data']['validation_status'][0] ?? null;
                    if ($batchOk && is_array($validation) && !empty($validation['errors'])) {
                        $batchOk = false;
                        $batch['ok'] = false;
                        $batch['error'] = (string)($validation['errors'][0]['message'] ?? 'items_batch validation failed');
                    }
                    if ($batchOk && (empty($handles) || (is_array($handles) && count($handles) < 1))) {
                        // Accept UPDATE that queued a handle; empty handles after create miss is not success.
                        // Still allow when Meta returns only validation_status without handles.
                        if (!empty($validation['errors'])) {
                            $batchOk = false;
                        }
                    }
                    if ($batchOk) {
                        $res = $batch;
                    } elseif (!$res['ok'] && !empty($batch['error'])) {
                        $res['error'] = trim(($res['error'] ?? '') . ' / batch: ' . $batch['error']);
                    }
                }
                if ($res['ok']) {
                    $token = $candidateToken;
                    break;
                }
            }
            $productsSynced[] = [
                'product_id'  => (int)($product['id'] ?? 0),
                'variant_id'  => (int)($variant['id'] ?? 0),
                'retailer_id' => $retailerId,
                'action'      => 'upsert',
                'ok'          => !empty($res['ok']),
                'error'       => !empty($res['ok']) ? '' : sk_meta_catalog_error_message('Updating product ' . $retailerId, $res),
            ];
        }
    }

    // Remove Meta catalog items that no longer exist (or are inactive) in this shop.
    $deleted = [];
    $remote = ['ok' => false, 'error' => 'Could not list Meta catalog products.', 'items' => []];
    $listWarning = '';
    foreach ($tokens ?: [$token] as $candidateToken) {
        if ($candidateToken === '') {
            continue;
        }
        $remote = sk_meta_catalog_list_items($catalogId, $candidateToken);
        if (!empty($remote['ok'])) {
            $token = $candidateToken;
            break;
        }
    }
    if (!$remote['ok']) {
        $failedUpsertsEarly = array_values(array_filter($productsSynced, static function (array $p): bool {
            return empty($p['ok']);
        }));
        $listErr = strtolower((string)($remote['error'] ?? ''));
        $permissionListFail = (strpos($listErr, 'missing permission') !== false
            || strpos($listErr, 'does not exist') !== false
            || strpos($listErr, 'unsupported get request') !== false
            || strpos($listErr, 'code 100') !== false);
        // Don't fail Connect/Sync solely on cleanup list when upserts are fine
        // (or there is nothing to upsert). Probe already validated catalog access.
        if ($permissionListFail && !$failedUpsertsEarly) {
            $listWarning = (string)($remote['error'] ?? 'Could not list Meta catalog products for cleanup.');
            $remote = ['ok' => true, 'error' => '', 'items' => []];
        } else {
            return [
                'ok' => false,
                'error' => $remote['error'] ?: 'Could not list Meta catalog products for cleanup.',
                'catalog_id' => $catalogId,
                'catalog_name' => (string)($catalog['catalog_name'] ?? ''),
                'synced' => $productsSynced,
                'deleted' => $deleted,
            ];
        }
    }
    foreach ($remote['items'] as $remoteItem) {
        $remoteRetailerId = (string)($remoteItem['retailer_id'] ?? '');
        $remoteMetaId = (string)($remoteItem['id'] ?? '');
        // Only manage items we own (product_* / probe). Leave unrelated catalog rows alone.
        if ($remoteRetailerId !== '' && strpos($remoteRetailerId, 'product_') !== 0 && strpos($remoteRetailerId, 'product_probe_') !== 0) {
            continue;
        }
        if ($remoteRetailerId !== '' && isset($keepRetailerIds[$remoteRetailerId])) {
            continue;
        }
        $delRes = sk_meta_catalog_delete_product($catalogId, $remoteRetailerId, $token, $remoteMetaId);
        $deleted[] = [
            'retailer_id' => $remoteRetailerId,
            'meta_id' => $remoteMetaId,
            'action' => 'delete',
            'ok' => !empty($delRes['ok']),
            'error' => !empty($delRes['ok']) ? '' : sk_meta_catalog_error_message('Deleting product ' . ($remoteRetailerId ?: $remoteMetaId), $delRes),
        ];
    }

    $failedUpserts = array_values(array_filter($productsSynced, static function (array $p): bool {
        return empty($p['ok']);
    }));
    $failedDeletes = array_values(array_filter($deleted, static function (array $p): bool {
        return empty($p['ok']);
    }));
    if ($failedUpserts || $failedDeletes) {
        $parts = [];
        if ($failedUpserts) {
            $parts[] = count($failedUpserts) . ' update(s) failed';
        }
        if ($failedDeletes) {
            $parts[] = count($failedDeletes) . ' delete(s) failed';
        }
        return [
            'ok' => false,
            'error' => implode('; ', $parts) . '.',
            'catalog_id' => $catalogId,
            'catalog_name' => (string)($catalog['catalog_name'] ?? ''),
            'waba_linked' => !empty($catalog['waba_linked']),
            'link_warning' => (string)($catalog['link_warning'] ?? ''),
            'synced' => $productsSynced,
            'deleted' => $deleted,
        ];
    }

    $linkWarning = trim((string)($catalog['link_warning'] ?? ''));
    if ($listWarning !== '') {
        $linkWarning = trim($linkWarning . ($linkWarning !== '' ? ' ' : '') . 'Cleanup skipped: ' . $listWarning);
    }

    return [
        'ok' => true,
        'catalog_id' => $catalogId,
        'catalog_name' => (string)($catalog['catalog_name'] ?? ''),
        'waba_linked' => !empty($catalog['waba_linked']),
        'link_warning' => $linkWarning,
        'synced' => $productsSynced,
        'deleted' => $deleted,
        'kept' => count($keepRetailerIds),
        'removed' => count($deleted),
    ];
}

/**
 * Save a Facebook catalog login on one WhatsApp account and push that shop's
 * products into the Commerce Manager catalog linked to that account.
 *
 * @return array{ok:bool,error?:string,message?:string,catalog_id?:string,catalog_name?:string}
 */
function sk_meta_catalog_apply_account_login(int $accountId, string $token, ?array $settings = null): array {
    $accountId = (int)$accountId;
    $token = trim($token);
    if ($accountId < 1 || $token === '' || !function_exists('get_instance') || get_instance() === null) {
        return ['ok' => false, 'error' => 'Catalog sign-in is missing the account or token.'];
    }
    $CI =& get_instance();
    if (!isset($CI->Sk_Vendor_whatsapp_account_model)) {
        $CI->load->model('Sk_Vendor_whatsapp_account_model');
    }
    $CI->Sk_Vendor_whatsapp_account_model->ensure_schema();
    $account = $CI->Sk_Vendor_whatsapp_account_model->get_by_id($accountId);
    if (!$account) {
        return ['ok' => false, 'error' => 'WhatsApp account not found.'];
    }
    $vendorId = (int)($account['vendor_id'] ?? 0);
    $phoneNumberId = trim((string)($account['phone_number_id'] ?? ''));
    $wabaId = trim((string)($account['waba_id'] ?? ''));
    $businessId = trim((string)($account['business_id'] ?? ''));
    $display = trim((string)($account['display_phone'] ?? ''));
    if ($vendorId < 1 || $phoneNumberId === '') {
        return ['ok' => false, 'error' => 'This WhatsApp account is not linked to a shop.'];
    }

    $permRes = sk_meta_catalog_http('GET', 'https://graph.facebook.com/v21.0/me/permissions', $token, null, 20);
    $hasCatalog = false;
    foreach (($permRes['data']['data'] ?? []) as $perm) {
        if (($perm['status'] ?? '') === 'granted' && ($perm['permission'] ?? '') === 'catalog_management') {
            $hasCatalog = true;
            break;
        }
    }
    if (!$hasCatalog) {
        return ['ok' => false, 'error' => 'This Facebook login can open WhatsApp, but Commerce Manager did not grant catalog access. Approve catalog access for this account and sign in again.'];
    }

    $shopName = 'Shop Catalog';
    if (!isset($CI->Sk_Vendor_model)) {
        $CI->load->model('Sk_Vendor_model');
    }
    $vendor = $CI->Sk_Vendor_model->get_by_id($vendorId);
    $named = trim((string)($vendor['business_name'] ?? ''));
    if ($named !== '') {
        $shopName = $named;
    }

    $listed = [];
    if ($wabaId !== '') {
        $wabaRes = sk_meta_catalog_http(
            'GET',
            'https://graph.facebook.com/v21.0/' . rawurlencode($wabaId) . '/product_catalogs?fields=id,name,product_count',
            $token,
            null,
            30
        );
        if (!empty($wabaRes['ok'])) {
            foreach (($wabaRes['data']['data'] ?? []) as $row) {
                if (is_array($row) && trim((string)($row['id'] ?? '')) !== '') {
                    $row['_on_waba'] = true;
                    $listed[] = $row;
                }
            }
        }
    }
    $assigned = sk_meta_catalog_list_assigned($token);
    if (!empty($assigned['ok'])) {
        foreach (($assigned['data']['data'] ?? []) as $row) {
            if (is_array($row) && trim((string)($row['id'] ?? '')) !== '') {
                $listed[] = $row;
            }
        }
    }
    $businessIds = [];
    if ($businessId !== '') {
        $businessIds[] = $businessId;
    }
    foreach (sk_meta_catalog_token_business_ids($token) as $bid) {
        if (!in_array($bid, $businessIds, true)) {
            $businessIds[] = $bid;
        }
    }
    foreach ($businessIds as $bid) {
        $owned = sk_meta_catalog_http(
            'GET',
            'https://graph.facebook.com/v21.0/' . rawurlencode($bid) . '/owned_product_catalogs?fields=id,name,product_count',
            $token,
            null,
            30
        );
        if (!empty($owned['ok'])) {
            foreach (($owned['data']['data'] ?? []) as $row) {
                if (is_array($row) && trim((string)($row['id'] ?? '')) !== '') {
                    $listed[] = $row;
                }
            }
        }
    }

    // Prefer WABA-linked, then name match — but only catalogs this login can actually manage.
    $candidates = [];
    $seenIds = [];
    foreach ($listed as $row) {
        $id = trim((string)($row['id'] ?? ''));
        if ($id === '' || isset($seenIds[$id])) {
            continue;
        }
        $seenIds[$id] = true;
        $candidates[] = $row;
    }
    usort($candidates, static function ($a, $b) use ($shopName) {
        $aWaba = !empty($a['_on_waba']) ? 0 : 1;
        $bWaba = !empty($b['_on_waba']) ? 0 : 1;
        if ($aWaba !== $bWaba) {
            return $aWaba <=> $bWaba;
        }
        $aName = strcasecmp(trim((string)($a['name'] ?? '')), $shopName) === 0 ? 0 : 1;
        $bName = strcasecmp(trim((string)($b['name'] ?? '')), $shopName) === 0 ? 0 : 1;
        return $aName <=> $bName;
    });

    $picked = ['id' => '', 'name' => '', 'on_waba' => false];
    $probeErrors = [];
    foreach ($candidates as $row) {
        $id = trim((string)($row['id'] ?? ''));
        $probe = sk_meta_catalog_probe_access($id, $token);
        if (empty($probe['ok'])) {
            $probeErrors[] = $id . ': ' . ($probe['error'] ?? 'inaccessible');
            continue;
        }
        $picked = [
            'id' => $id,
            'name' => $probe['name'] !== '' ? $probe['name'] : trim((string)($row['name'] ?? '')),
            'on_waba' => !empty($row['_on_waba']),
        ];
        break;
    }

    $createError = '';
    if ($picked['id'] === '') {
        foreach ($businessIds as $bid) {
            $createRes = sk_meta_catalog_http(
                'POST',
                'https://graph.facebook.com/v21.0/' . rawurlencode($bid) . '/owned_product_catalogs',
                $token,
                ['name' => $shopName, 'vertical' => 'commerce'],
                30
            );
            $newId = trim((string)($createRes['data']['id'] ?? ''));
            if ($newId === '') {
                $createError = sk_meta_catalog_error_message('Opening Commerce Manager for this account', $createRes);
                continue;
            }
            $probe = sk_meta_catalog_probe_access($newId, $token);
            if (empty($probe['ok'])) {
                $createError = $probe['error'] !== '' ? $probe['error'] : 'Created catalog is not manageable.';
                continue;
            }
            $picked = [
                'id' => $newId,
                'name' => $probe['name'] !== '' ? $probe['name'] : $shopName,
                'on_waba' => false,
            ];
            if ($businessId === '') {
                $businessId = $bid;
                $CI->db->where('id', $accountId)->update('vendor_whatsapp_accounts', [
                    'business_id' => $bid,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
            break;
        }
    }
    if ($picked['id'] === '') {
        $detail = $createError !== '' ? $createError : ($probeErrors ? implode(' | ', array_slice($probeErrors, 0, 3)) : '');
        return [
            'ok' => false,
            'error' => sk_meta_catalog_permission_hint(
                'This Facebook login could not open a manageable Commerce Manager catalog for this WhatsApp account.'
                . ($detail !== '' ? ' ' . $detail : '')
            ),
        ];
    }

    $linked = !empty($picked['on_waba']);
    $linkWarning = '';
    if (!$linked && $wabaId !== '') {
        $linkRes = sk_meta_catalog_http(
            'POST',
            'https://graph.facebook.com/v21.0/' . rawurlencode($wabaId) . '/product_catalogs',
            $token,
            ['catalog_id' => $picked['id']],
            30
        );
        $linked = !empty($linkRes['ok']);
        if (!$linked) {
            $err = strtolower((string)($linkRes['error'] ?? ''));
            if (strpos($err, 'already') !== false || strpos($err, 'exist') !== false) {
                $linked = true;
            } else {
                $linkWarning = trim((string)($linkRes['error'] ?? 'Could not link the catalog to this WhatsApp number.'));
            }
        }
    }
    sk_meta_catalog_http(
        'POST',
        'https://graph.facebook.com/v21.0/' . rawurlencode($phoneNumberId) . '/whatsapp_commerce_settings',
        $token,
        ['is_catalog_visible' => true, 'is_cart_enabled' => true],
        20
    );

    $CI->db->where('id', $accountId)->update('vendor_whatsapp_accounts', [
        'catalog_access_token' => $token,
        'updated_at' => date('Y-m-d H:i:s'),
    ]);
    sk_meta_catalog_store_catalog_id($vendorId, $phoneNumberId, $picked['id'], $picked['name']);

    $sync = sk_meta_catalog_sync_vendor_products($vendorId, $phoneNumberId, $settings);
    $who = $display !== '' ? $display : $phoneNumberId;
    if (empty($sync['ok'])) {
        return [
            'ok' => false,
            'error' => 'Catalog ' . ($picked['name'] !== '' ? $picked['name'] : $picked['id']) . ' is saved for ' . $who
                . ', but Commerce Manager was not updated. ' . (string)($sync['error'] ?? ''),
            'catalog_id' => $picked['id'],
            'catalog_name' => $picked['name'],
        ];
    }
    $kept = (int)($sync['kept'] ?? 0);
    $removed = (int)($sync['removed'] ?? 0);
    $message = 'Commerce Manager updated for ' . $who . '. Catalog ' . ($picked['name'] !== '' ? $picked['name'] : $picked['id'])
        . ' (' . $picked['id'] . '): ' . $kept . ' product(s) upserted, ' . $removed . ' removed.';
    if ($linkWarning !== '') {
        $message .= ' ' . $linkWarning;
    }
    return [
        'ok' => true,
        'message' => $message,
        'catalog_id' => $picked['id'],
        'catalog_name' => $picked['name'],
    ];
}
