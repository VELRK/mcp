<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Shop delivery charges.
 * Priority for default goods: named state zone → same/other/india tiers → flat → platform.
 * Product shipping_mode: free (0) | fixed (fixed×qty) | default (shop tiers).
 * Free-above zeros tier shipping only; product fixed charges still apply.
 */

function sk_delivery_ensure_schema(): void {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    if (function_exists('sk_tax_ensure_schema')) {
        sk_tax_ensure_schema();
        return;
    }
    $CI =& get_instance();
    if (!isset($CI->db) || !$CI->db->table_exists('products')) {
        return;
    }
    foreach ([
        'shipping_mode'  => "VARCHAR(16) NOT NULL DEFAULT 'default'",
        'shipping_fixed' => 'DECIMAL(12,2) NULL DEFAULT NULL',
        'tax_rate'       => 'DECIMAL(8,2) NULL DEFAULT NULL',
    ] as $col => $def) {
        if (!$CI->db->field_exists($col, 'products')) {
            @$CI->db->query("ALTER TABLE `products` ADD COLUMN `{$col}` {$def}");
        }
    }
}

function sk_delivery_parse_zones(string $text): array {
    $zones = [];
    foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') {
            continue;
        }
        $parts = array_map('trim', explode('|', $line));
        if (count($parts) < 2 || $parts[0] === '') {
            continue;
        }
        $zones[] = [
            'state'      => $parts[0],
            'charge'     => round(max(0, (float)$parts[1]), 2),
            'free_above' => (isset($parts[2]) && $parts[2] !== '') ? round(max(0, (float)$parts[2]), 2) : null,
        ];
    }
    return $zones;
}

function sk_delivery_zones_text(array $zones): string {
    $lines = [];
    foreach ($zones as $zone) {
        if (!is_array($zone) || trim((string)($zone['state'] ?? '')) === '') {
            continue;
        }
        $line = trim((string)$zone['state']) . ' | ' . (float)($zone['charge'] ?? 0);
        if (isset($zone['free_above']) && $zone['free_above'] !== null && $zone['free_above'] !== '') {
            $line .= ' | ' . (float)$zone['free_above'];
        }
        $lines[] = $line;
    }
    return implode("\n", $lines);
}

function sk_delivery_nullable_rate($raw): ?float {
    if ($raw === null || $raw === '') {
        return null;
    }
    return round(max(0, (float)$raw), 2);
}

function sk_delivery_vendor_rules(int $vendorId): array {
    $rules = [
        'flat_rate'           => null,
        'free_shipping_above' => null,
        'same_state_rate'     => null,
        'other_state_rate'    => null,
        'india_rate'          => null,
        'seller_state'        => '',
        'processing_days'     => 2,
        'cod_enabled'         => 1,
        'zones'               => [],
    ];
    if ($vendorId < 1) {
        return $rules;
    }
    $CI =& get_instance();
    if (!$CI->db->table_exists('vendor_stores')) {
        return $rules;
    }
    $select = 'delivery_settings';
    if ($CI->db->field_exists('state_code', 'vendor_stores')) {
        $select .= ', state_code';
    }
    if ($CI->db->field_exists('pickup_state', 'vendor_stores')) {
        $select .= ', pickup_state';
    }
    $row = $CI->db->select($select)->where('vendor_id', $vendorId)->get('vendor_stores')->row_array();
    $raw = $row['delivery_settings'] ?? [];
    if (is_string($raw)) {
        $raw = json_decode($raw, true) ?: [];
    }
    if (!is_array($raw)) {
        $raw = [];
    }
    foreach (['flat_rate', 'free_shipping_above', 'same_state_rate', 'other_state_rate', 'india_rate'] as $key) {
        if (array_key_exists($key, $raw)) {
            $rules[$key] = sk_delivery_nullable_rate($raw[$key]);
        }
    }
    if (isset($raw['processing_days'])) {
        $rules['processing_days'] = max(0, (int)$raw['processing_days']);
    }
    if (array_key_exists('cod_enabled', $raw)) {
        $rules['cod_enabled'] = !empty($raw['cod_enabled']) ? 1 : 0;
    }
    if (!empty($raw['zones']) && is_array($raw['zones'])) {
        $rules['zones'] = $raw['zones'];
    }
    $seller = '';
    if (function_exists('sk_tax_normalize_state')) {
        $seller = sk_tax_normalize_state((string)($row['state_code'] ?? $row['pickup_state'] ?? ''));
    } else {
        $seller = strtoupper(trim((string)($row['state_code'] ?? $row['pickup_state'] ?? '')));
    }
    $rules['seller_state'] = $seller;
    return $rules;
}

function sk_delivery_match_zone(array $zones, string $state): ?array {
    $state = strtolower(trim($state));
    if ($state === '') {
        return null;
    }
    foreach ($zones as $zone) {
        if (!is_array($zone)) {
            continue;
        }
        $name = strtolower(trim((string)($zone['state'] ?? '')));
        if ($name === '') {
            continue;
        }
        if ($name === $state || strpos($state, $name) !== false || strpos($name, $state) !== false) {
            return $zone;
        }
    }
    return null;
}

function sk_delivery_same_state(string $sellerState, string $buyerState): bool {
    if (function_exists('sk_tax_same_state')) {
        return sk_tax_same_state($sellerState, $buyerState);
    }
    $a = strtoupper(trim($sellerState));
    $b = strtoupper(trim($buyerState));
    if ($a === '' || $b === '') {
        return false;
    }
    return $a === $b || strpos($a, $b) !== false || strpos($b, $a) !== false;
}

/**
 * Resolve tier flat rate for default goods (before free-above).
 *
 * @return array{flat:float,source:string,zone:string,free_above:float}
 */
function sk_delivery_resolve_tier_rate(array $rules, array $settings, string $buyerState): array {
    $platformFlat = round(max(0, (float)($settings['shipping_charge'] ?? 0)), 2);
    $freeAbove = $rules['free_shipping_above'];
    if ($freeAbove === null) {
        $freeAbove = round(max(0, (float)($settings['free_shipping_above'] ?? 0)), 2);
    }
    $flat = $rules['flat_rate'];
    $source = ($rules['flat_rate'] !== null || $rules['free_shipping_above'] !== null
        || $rules['same_state_rate'] !== null || $rules['other_state_rate'] !== null || $rules['india_rate'] !== null)
        ? 'shop' : 'platform';
    if ($flat === null) {
        $flat = $platformFlat;
    }
    $zoneName = '';

    $zone = sk_delivery_match_zone($rules['zones'], $buyerState);
    if ($zone) {
        $flat = round(max(0, (float)($zone['charge'] ?? $flat)), 2);
        if (isset($zone['free_above']) && $zone['free_above'] !== null && $zone['free_above'] !== '') {
            $freeAbove = round(max(0, (float)$zone['free_above']), 2);
        }
        return [
            'flat' => $flat,
            'source' => 'zone',
            'zone' => (string)($zone['state'] ?? ''),
            'free_above' => $freeAbove,
        ];
    }

    $buyer = function_exists('sk_tax_normalize_state')
        ? sk_tax_normalize_state($buyerState)
        : strtoupper(trim($buyerState));
    $seller = (string)($rules['seller_state'] ?? '');

    if ($buyer !== '' && $seller !== '' && sk_delivery_same_state($seller, $buyer) && $rules['same_state_rate'] !== null) {
        return [
            'flat' => (float)$rules['same_state_rate'],
            'source' => 'same_state',
            'zone' => $zoneName,
            'free_above' => $freeAbove,
        ];
    }
    if ($buyer !== '' && $seller !== '' && !sk_delivery_same_state($seller, $buyer) && $rules['other_state_rate'] !== null) {
        return [
            'flat' => (float)$rules['other_state_rate'],
            'source' => 'other_state',
            'zone' => $zoneName,
            'free_above' => $freeAbove,
        ];
    }
    if ($rules['india_rate'] !== null) {
        return [
            'flat' => (float)$rules['india_rate'],
            'source' => 'india',
            'zone' => $zoneName,
            'free_above' => $freeAbove,
        ];
    }
    if ($buyer !== '' && $seller !== '' && sk_delivery_same_state($seller, $buyer) && $rules['same_state_rate'] === null && $rules['flat_rate'] !== null) {
        // Same state but only flat configured.
        $source = 'shop';
    } elseif ($buyer !== '' && $rules['other_state_rate'] === null && $rules['india_rate'] === null && $rules['flat_rate'] !== null) {
        $source = 'shop';
    }

    return [
        'flat' => (float)$flat,
        'source' => $source,
        'zone' => $zoneName,
        'free_above' => $freeAbove,
    ];
}

/**
 * @return array{shipping:float,free:bool,threshold:float,flat_rate:float,amount_remaining:float,message:string,cod_enabled:bool,source:string,zone:string,vendor_id:int,fixed_shipping:float,tier_shipping:float}
 */
function sk_delivery_quote(float $goods, array $settings, int $vendorId = 0, string $state = ''): array {
    $rules = sk_delivery_vendor_rules($vendorId);
    $resolved = sk_delivery_resolve_tier_rate($rules, $settings, $state);
    $flat = $resolved['flat'];
    $freeAbove = $resolved['free_above'];
    $source = $resolved['source'];
    $zoneName = $resolved['zone'];

    $goods = round(max(0, $goods), 2);
    $free = $goods <= 0 || ($freeAbove > 0 && $goods >= $freeAbove);
    $tierShipping = $free ? 0.0 : $flat;
    $shipping = $tierShipping;
    $remaining = ($goods <= 0 || $free || $freeAbove <= 0) ? 0.0 : round(max(0, $freeAbove - $goods), 2);
    $symbol = function_exists('sk_currency_symbol') ? sk_currency_symbol($settings) : '';
    if ($goods <= 0) {
        $message = '';
    } elseif ($free) {
        $message = 'You qualify for free delivery.';
    } elseif ($freeAbove > 0) {
        $message = 'Add ' . $symbol . number_format($remaining, 2) . ' more for free delivery.';
    } else {
        $message = 'Delivery charge ' . $symbol . number_format($shipping, 2) . '.';
    }

    return [
        'shipping'         => round($shipping, 2),
        'free'             => $free && $goods > 0,
        'threshold'        => $freeAbove,
        'flat_rate'        => $flat,
        'amount_remaining' => $remaining,
        'message'          => $message,
        'cod_enabled'      => (bool)$rules['cod_enabled'],
        'source'           => $source,
        'zone'             => $zoneName,
        'vendor_id'        => $vendorId,
        'fixed_shipping'   => 0.0,
        'tier_shipping'    => round($tierShipping, 2),
    ];
}

/**
 * Quote with per-product shipping modes.
 *
 * @param array<int,array{amount?:float,qty?:int,shipping_mode?:string,shipping_fixed?:float|null,vendor_id?:int}> $lines
 * @return array{shipping:float,free:bool,threshold:float,flat_rate:float,amount_remaining:float,message:string,cod_enabled:bool,source:string,zone:string,vendor_id:int,fixed_shipping:float,tier_shipping:float,detail:string}
 */
function sk_delivery_quote_cart(array $lines, array $settings, int $vendorId = 0, string $state = ''): array {
    sk_delivery_ensure_schema();
    $defaultGoods = 0.0;
    $thresholdGoods = 0.0;
    $fixedShipping = 0.0;
    $hasDefault = false;

    foreach ($lines as $line) {
        if (!is_array($line)) {
            continue;
        }
        $amount = round(max(0, (float)($line['amount'] ?? 0)), 2);
        $qty = max(1, (int)($line['qty'] ?? $line['quantity'] ?? 1));
        $mode = strtolower(trim((string)($line['shipping_mode'] ?? 'default')));
        if (!in_array($mode, ['default', 'free', 'fixed'], true)) {
            $mode = 'default';
        }
        $thresholdGoods += $amount;
        if ($mode === 'free') {
            continue;
        }
        if ($mode === 'fixed') {
            $unit = round(max(0, (float)($line['shipping_fixed'] ?? 0)), 2);
            $fixedShipping += $unit * $qty;
            continue;
        }
        $hasDefault = true;
        $defaultGoods += $amount;
    }

    $fixedShipping = round($fixedShipping, 2);
    if (!$hasDefault && $defaultGoods <= 0) {
        // Only free/fixed products — still evaluate free-above messaging from threshold goods via shop rules.
        $base = sk_delivery_quote($thresholdGoods, $settings, $vendorId, $state);
        $shipping = $fixedShipping;
        $base['shipping'] = round($shipping, 2);
        $base['fixed_shipping'] = $fixedShipping;
        $base['tier_shipping'] = 0.0;
        $base['free'] = $thresholdGoods > 0 && $fixedShipping <= 0 && !empty($base['free']);
        $base['source'] = $fixedShipping > 0 ? 'product_fixed' : ($base['free'] ? 'free' : 'product_free');
        $base['detail'] = $fixedShipping > 0
            ? ('product fixed ' . number_format($fixedShipping, 2))
            : ($base['message'] !== '' ? $base['message'] : 'Free delivery');
        if ($fixedShipping > 0) {
            $symbol = function_exists('sk_currency_symbol') ? sk_currency_symbol($settings) : '';
            $base['message'] = 'Delivery charge ' . $symbol . number_format($shipping, 2) . '.';
            $base['free'] = false;
        }
        return $base;
    }

    $tier = sk_delivery_quote($defaultGoods > 0 ? $defaultGoods : $thresholdGoods, $settings, $vendorId, $state);
    // Free-above uses default+fixed goods (and free product amounts) per plan.
    $rules = sk_delivery_vendor_rules($vendorId);
    $freeAbove = $rules['free_shipping_above'];
    if ($freeAbove === null) {
        $freeAbove = round(max(0, (float)($settings['free_shipping_above'] ?? 0)), 2);
    }
    $resolved = sk_delivery_resolve_tier_rate($rules, $settings, $state);
    $flat = $resolved['flat'];
    if (isset($resolved['free_above'])) {
        $freeAbove = $resolved['free_above'];
    }
    $tierFree = $thresholdGoods <= 0 || ($freeAbove > 0 && $thresholdGoods >= $freeAbove);
    $tierShipping = ($hasDefault && !$tierFree) ? $flat : 0.0;
    // If default goods empty but we had only fixed — handled above.
    if ($hasDefault && $defaultGoods <= 0) {
        $tierShipping = 0.0;
    }
    $shipping = round($tierShipping + $fixedShipping, 2);
    $remaining = ($thresholdGoods <= 0 || $tierFree || $freeAbove <= 0)
        ? 0.0
        : round(max(0, $freeAbove - $thresholdGoods), 2);
    $symbol = function_exists('sk_currency_symbol') ? sk_currency_symbol($settings) : '';
    if ($thresholdGoods <= 0) {
        $message = '';
    } elseif ($shipping <= 0) {
        $message = 'You qualify for free delivery.';
    } elseif ($remaining > 0) {
        $message = 'Add ' . $symbol . number_format($remaining, 2) . ' more for free delivery.';
    } else {
        $message = 'Delivery charge ' . $symbol . number_format($shipping, 2) . '.';
    }
    $parts = [];
    if ($tierShipping > 0) {
        $parts[] = ($tier['source'] ?? 'shop') . ' ' . number_format($tierShipping, 2);
    }
    if ($fixedShipping > 0) {
        $parts[] = 'product fixed ' . number_format($fixedShipping, 2);
    }

    return [
        'shipping'         => $shipping,
        'free'             => $thresholdGoods > 0 && $shipping <= 0,
        'threshold'        => $freeAbove,
        'flat_rate'        => $flat,
        'amount_remaining' => $remaining,
        'message'          => $message,
        'cod_enabled'      => (bool)$rules['cod_enabled'],
        'source'           => $fixedShipping > 0 && $tierShipping > 0 ? 'mixed' : ($fixedShipping > 0 ? 'product_fixed' : ($tier['source'] ?? 'shop')),
        'zone'             => (string)($tier['zone'] ?? ''),
        'vendor_id'        => $vendorId,
        'fixed_shipping'   => $fixedShipping,
        'tier_shipping'    => round($tierShipping, 2),
        'detail'           => implode('; ', $parts),
    ];
}

/**
 * Quote one charge per shop, then add them.
 * $groups is vendor_id => goods amount after discount.
 *
 * @param array<int,float> $groups
 */
function sk_delivery_quote_groups(array $groups, array $settings, string $state = ''): array {
    if (!$groups) {
        $groups = [0 => 0.0];
    }
    $shipping = 0.0;
    $threshold = 0.0;
    $flat = 0.0;
    $remaining = 0.0;
    $cod = true;
    $parts = [];
    $messages = [];
    foreach ($groups as $vendorId => $goods) {
        $quote = sk_delivery_quote((float)$goods, $settings, (int)$vendorId, $state);
        $shipping += $quote['shipping'];
        $threshold = max($threshold, $quote['threshold']);
        $flat += $quote['flat_rate'];
        $remaining += $quote['amount_remaining'];
        if (!$quote['cod_enabled']) {
            $cod = false;
        }
        $label = $quote['zone'] !== '' ? $quote['zone'] : $quote['source'];
        $parts[] = $label . ' ' . number_format($quote['shipping'], 2);
        if ($quote['message'] !== '') {
            $messages[] = $quote['message'];
        }
    }
    $shipping = round($shipping, 2);
    $goodsTotal = round(array_sum($groups), 2);
    return [
        'shipping'         => $shipping,
        'free'             => $goodsTotal > 0 && $shipping <= 0,
        'threshold'        => $threshold,
        'flat_rate'        => round($flat, 2),
        'amount_remaining' => round($remaining, 2),
        'message'          => $messages ? $messages[0] : '',
        'cod_enabled'      => $cod,
        'source'           => count($groups) > 1 ? 'shops' : 'shop',
        'zone'             => '',
        'vendor_id'        => (int)array_key_first($groups),
        'detail'           => implode('; ', $parts),
        'fixed_shipping'   => 0.0,
        'tier_shipping'    => $shipping,
    ];
}
