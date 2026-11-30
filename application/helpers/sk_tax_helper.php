<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * GST-style tax quote: same seller/buyer state → CGST+SGST, else IGST.
 * Optional named extras from settings.tax_extras JSON.
 */

function sk_tax_ensure_schema(): void {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $CI =& get_instance();
    if (!isset($CI->db)) {
        return;
    }
    if ($CI->db->table_exists('products')) {
        $cols = [
            'shipping_mode'  => "VARCHAR(16) NOT NULL DEFAULT 'default'",
            'shipping_fixed' => 'DECIMAL(12,2) NULL DEFAULT NULL',
            'tax_rate'       => 'DECIMAL(8,2) NULL DEFAULT NULL',
        ];
        foreach ($cols as $col => $def) {
            if (!$CI->db->field_exists($col, 'products')) {
                @$CI->db->query("ALTER TABLE `products` ADD COLUMN `{$col}` {$def}");
            }
        }
    }
}

/**
 * @return array<int,array{name:string,rate:float,scope:string}>
 */
function sk_tax_parse_extras($raw): array {
    if (is_string($raw)) {
        $trim = trim($raw);
        if ($trim === '') {
            return [];
        }
        if ($trim[0] === '[') {
            $raw = json_decode($trim, true) ?: [];
        } else {
            $rows = [];
            foreach (preg_split('/\r\n|\r|\n/', $trim) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#') {
                    continue;
                }
                $parts = array_map('trim', explode('|', $line));
                if (count($parts) < 2 || $parts[0] === '') {
                    continue;
                }
                $rows[] = [
                    'name'  => $parts[0],
                    'rate'  => (float)$parts[1],
                    'scope' => strtolower((string)($parts[2] ?? 'goods')),
                ];
            }
            $raw = $rows;
        }
    }
    if (!is_array($raw)) {
        return [];
    }
    $out = [];
    foreach ($raw as $row) {
        if (!is_array($row)) {
            continue;
        }
        $name = trim((string)($row['name'] ?? ''));
        $rate = round(max(0, (float)($row['rate'] ?? 0)), 4);
        if ($name === '' || $rate <= 0) {
            continue;
        }
        $scope = strtolower(trim((string)($row['scope'] ?? 'goods')));
        if (!in_array($scope, ['goods', 'order'], true)) {
            $scope = 'goods';
        }
        $out[] = ['name' => $name, 'rate' => $rate, 'scope' => $scope];
    }
    return $out;
}

function sk_tax_extras_text(array $extras): string {
    $lines = [];
    foreach (sk_tax_parse_extras($extras) as $row) {
        $lines[] = $row['name'] . ' | ' . $row['rate'] . ' | ' . $row['scope'];
    }
    return implode("\n", $lines);
}

function sk_tax_normalize_state(string $state): string {
    $state = strtoupper(trim($state));
    $state = preg_replace('/\s+/', ' ', $state) ?? $state;
    // Common India state codes / names aliases (short map).
    $map = [
        'TN' => 'TAMIL NADU', 'KL' => 'KERALA', 'KA' => 'KARNATAKA', 'AP' => 'ANDHRA PRADESH',
        'TS' => 'TELANGANA', 'TG' => 'TELANGANA', 'MH' => 'MAHARASHTRA', 'DL' => 'DELHI',
        'GJ' => 'GUJARAT', 'RJ' => 'RAJASTHAN', 'UP' => 'UTTAR PRADESH', 'WB' => 'WEST BENGAL',
        'PB' => 'PUNJAB', 'HR' => 'HARYANA', 'MP' => 'MADHYA PRADESH', 'OR' => 'ODISHA',
        'OD' => 'ODISHA', 'AS' => 'ASSAM', 'BR' => 'BIHAR', 'JH' => 'JHARKHAND',
    ];
    if (isset($map[$state])) {
        return $map[$state];
    }
    return $state;
}

function sk_tax_seller_state(int $vendorId, array $settings = []): string {
    $CI = function_exists('get_instance') ? get_instance() : null;
    if ($CI && $vendorId > 0 && isset($CI->db) && $CI->db->table_exists('vendor_stores')) {
        $cols = ['state_code'];
        if ($CI->db->field_exists('pickup_state', 'vendor_stores')) {
            $cols[] = 'pickup_state';
        }
        $store = $CI->db->select(implode(',', $cols))->where('vendor_id', $vendorId)->limit(1)->get('vendor_stores')->row_array();
        $fromStore = sk_tax_normalize_state((string)($store['state_code'] ?? $store['pickup_state'] ?? ''));
        if ($fromStore !== '') {
            return $fromStore;
        }
    }
    return sk_tax_normalize_state((string)($settings['state_code'] ?? ''));
}

function sk_tax_same_state(string $sellerState, string $buyerState): bool {
    $a = sk_tax_normalize_state($sellerState);
    $b = sk_tax_normalize_state($buyerState);
    if ($a === '' || $b === '') {
        return false;
    }
    return $a === $b || strpos($a, $b) !== false || strpos($b, $a) !== false;
}

/**
 * Weighted average rate when lines carry product tax_rate overrides.
 *
 * @param array<int,array{amount?:float,tax_rate?:float|null}> $lineHints
 */
function sk_tax_effective_rate(float $goods, array $settings, array $lineHints = []): float {
    $platform = round(max(0, (float)($settings['tax_rate'] ?? 0)), 4);
    if (!$lineHints) {
        return $platform;
    }
    $weighted = 0.0;
    $covered = 0.0;
    foreach ($lineHints as $line) {
        $amt = round(max(0, (float)($line['amount'] ?? 0)), 2);
        if ($amt <= 0) {
            continue;
        }
        $rate = array_key_exists('tax_rate', $line) && $line['tax_rate'] !== null && $line['tax_rate'] !== ''
            ? round(max(0, (float)$line['tax_rate']), 4)
            : $platform;
        $weighted += $amt * $rate;
        $covered += $amt;
    }
    if ($covered <= 0) {
        return $platform;
    }
    // Untaxed remainder of goods uses platform rate.
    if ($goods > $covered) {
        $weighted += ($goods - $covered) * $platform;
        $covered = $goods;
    }
    return round($weighted / max(0.01, $covered), 4);
}

/**
 * @param array<int,array{amount?:float,tax_rate?:float|null}> $lineHints
 * @return array{tax:float,cgst:float,sgst:float,igst:float,extras:array,extras_total:float,rate:float,same_state:bool,seller_state:string,buyer_state:string,message:string,detail:string}
 */
function sk_tax_quote(float $goods, array $settings, int $vendorId = 0, string $buyerState = '', array $lineHints = []): array {
    sk_tax_ensure_schema();
    $goods = round(max(0, $goods), 2);
    $rate = sk_tax_effective_rate($goods, $settings, $lineHints);
    $sellerState = sk_tax_seller_state($vendorId, $settings);
    $buyerNorm = sk_tax_normalize_state($buyerState);
    $same = sk_tax_same_state($sellerState, $buyerNorm);

    $gst = round($goods * $rate / 100, 2);
    $cgst = 0.0;
    $sgst = 0.0;
    $igst = 0.0;
    if ($same) {
        $cgst = round($gst / 2, 2);
        $sgst = round($gst - $cgst, 2);
    } else {
        $igst = $gst;
    }

    $extras = [];
    $extrasTotal = 0.0;
    foreach (sk_tax_parse_extras($settings['tax_extras'] ?? []) as $extra) {
        $base = $extra['scope'] === 'order' ? ($goods + $gst) : $goods;
        $amt = round($base * $extra['rate'] / 100, 2);
        if ($amt <= 0) {
            continue;
        }
        $extras[] = [
            'name' => $extra['name'],
            'rate' => $extra['rate'],
            'scope' => $extra['scope'],
            'amount' => $amt,
        ];
        $extrasTotal += $amt;
    }
    $extrasTotal = round($extrasTotal, 2);
    $tax = round($gst + $extrasTotal, 2);

    $parts = [];
    if ($cgst > 0 || $sgst > 0) {
        $parts[] = 'CGST ' . number_format($cgst, 2) . ' + SGST ' . number_format($sgst, 2);
    } elseif ($igst > 0) {
        $parts[] = 'IGST ' . number_format($igst, 2);
    }
    foreach ($extras as $ex) {
        $parts[] = $ex['name'] . ' ' . number_format($ex['amount'], 2);
    }
    $message = $tax > 0
        ? ('Tax ' . number_format($tax, 2) . ($rate > 0 ? ' @ ' . rtrim(rtrim(number_format($rate, 2), '0'), '.') . '%' : ''))
        : '';

    return [
        'tax'          => $tax,
        'cgst'         => $cgst,
        'sgst'         => $sgst,
        'igst'         => $igst,
        'extras'       => $extras,
        'extras_total' => $extrasTotal,
        'rate'         => $rate,
        'same_state'   => $same,
        'seller_state' => $sellerState,
        'buyer_state'  => $buyerNorm,
        'message'      => $message,
        'detail'       => implode('; ', $parts),
    ];
}
