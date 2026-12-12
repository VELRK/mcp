<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * WhatsApp Flow Campaign Tracking, Correlation & Response Parsing Helper.
 */

function sk_wa_flow_tracking_ensure_schema(): void {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $CI =& get_instance();
    if (!$CI) {
        return;
    }
    if (!isset($CI->db)) {
        $CI->load->database();
    }
    $sqlFile = FCPATH . 'database/flow_campaign_tracking.sql';
    if (is_file($sqlFile)) {
        $raw = (string)file_get_contents($sqlFile);
        foreach (preg_split('/;\s*(?:\r?\n|$)/', $raw) as $stmt) {
            $stmt = trim($stmt);
            if ($stmt === '' || strpos($stmt, '--') === 0 && stripos($stmt, 'CREATE') === false) {
                continue;
            }
            if (stripos($stmt, 'CREATE TABLE') === false) {
                continue;
            }
            try {
                $CI->db->query($stmt);
            } catch (Throwable $e) {
                // table may already exist
            }
        }
    }

    // Extend legacy wa_flow_campaigns with scheduling/template/delivery columns safely.
    if ($CI->db->table_exists('wa_flow_campaigns')) {
        $alters = [
            'delivery_mode'               => "ALTER TABLE `wa_flow_campaigns` ADD COLUMN `delivery_mode` VARCHAR(24) NOT NULL DEFAULT 'template' AFTER `var_overrides`",
            'template_id'                 => "ALTER TABLE `wa_flow_campaigns` ADD COLUMN `template_id` INT UNSIGNED NULL AFTER `delivery_mode`",
            'template_name'               => "ALTER TABLE `wa_flow_campaigns` ADD COLUMN `template_name` VARCHAR(190) NULL AFTER `template_id`",
            'scheduled_at'                => "ALTER TABLE `wa_flow_campaigns` ADD COLUMN `scheduled_at` DATETIME NULL AFTER `status`",
            'completed_submissions_count' => "ALTER TABLE `wa_flow_campaigns` ADD COLUMN `completed_submissions_count` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `failed`",
        ];
        foreach ($alters as $col => $ddl) {
            if (!$CI->db->field_exists($col, 'wa_flow_campaigns')) {
                try {
                    $CI->db->query($ddl);
                } catch (Throwable $e) {
                    // ignore concurrent alter
                }
            }
        }
    }
}

function sk_wa_flow_tracking_secret(): string {
    $secret = getenv('WA_CLOUD_APP_SECRET')
        ?: getenv('ENCRYPTION_KEY')
        ?: getenv('JWT_SECRET')
        ?: (function_exists('config_item') ? (string)(config_item('encryption_key') ?? '') : '');
    $secret = trim((string)$secret);
    if ($secret === '') {
        $secret = 'talkaipilot-flow-tracking-hmac-default-key';
    }
    return $secret;
}

/**
 * Signed correlation token embedded in every outbound Flow message.
 * Format: fc|<tenantId>|<campaignId>|<flowId>|<messageRefId>|<sig10>
 */
function sk_wa_flow_build_correlation_token(
    int $tenantId,
    int $campaignId,
    int $flowId,
    string $peer = '',
    int $messageRefId = 0
): string {
    $tenantId = max(0, $tenantId);
    $campaignId = max(0, $campaignId);
    $flowId = max(0, $flowId);
    $messageRefId = max(0, $messageRefId);
    $nonce = substr(md5($peer . microtime(true) . mt_rand()), 0, 6);
    $core = "fc|{$tenantId}|{$campaignId}|{$flowId}|{$messageRefId}|{$nonce}";
    $sig = substr(hash_hmac('sha256', $core, sk_wa_flow_tracking_secret()), 0, 10);
    return $core . '|' . $sig;
}

/**
 * Parse signed fc|... or legacy fs|.../tpl|... tokens.
 * Tampered signatures mark tampered=true and zero out campaign/tenant trust.
 *
 * @return array{format:string,tenant_id:int,campaign_id:int,flow_id:int,message_ref_id:int,phone:string,sig_valid:bool,tampered:bool}
 */
function sk_wa_flow_parse_correlation_token(string $token): array {
    $token = trim($token);
    $empty = [
        'format'         => 'none',
        'tenant_id'      => 0,
        'campaign_id'    => 0,
        'flow_id'        => 0,
        'message_ref_id' => 0,
        'phone'          => '',
        'sig_valid'      => false,
        'tampered'       => false,
    ];
    if ($token === '') {
        return $empty;
    }
    $parts = explode('|', $token);
    if (($parts[0] ?? '') === 'fc' && count($parts) === 7) {
        $core = implode('|', array_slice($parts, 0, 6));
        $expected = substr(hash_hmac('sha256', $core, sk_wa_flow_tracking_secret()), 0, 10);
        if (!hash_equals($expected, (string)$parts[6])) {
            $empty['format'] = 'fc';
            $empty['tampered'] = true;
            return $empty;
        }
        return [
            'format'         => 'fc',
            'tenant_id'      => max(0, (int)$parts[1]),
            'campaign_id'    => max(0, (int)$parts[2]),
            'flow_id'        => max(0, (int)$parts[3]),
            'message_ref_id' => max(0, (int)$parts[4]),
            'phone'          => '',
            'sig_valid'      => true,
            'tampered'       => false,
        ];
    }
    if (in_array($parts[0] ?? '', ['fs', 'tpl'], true) && count($parts) >= 3) {
        return [
            'format'         => (string)$parts[0],
            'tenant_id'      => max(0, (int)$parts[1]),
            'campaign_id'    => 0,
            'flow_id'        => 0,
            'message_ref_id' => 0,
            'phone'          => preg_replace('/\D+/', '', (string)($parts[2] ?? '')) ?? '',
            'sig_valid'      => false,
            'tampered'       => false,
        ];
    }
    return $empty;
}

/**
 * Walk a Flow screen node tree and extract field metadata keyed by field name.
 *
 * @param array<int,mixed> $nodes
 * @return array<string,array{type:string,label:string,options:array<string,string>}>
 */
function sk_wa_flow_extract_screen_fields(array $nodes): array {
    $fields = [];
    $stack = $nodes;
    $inputTypes = [
        'TextInput', 'TextArea', 'Dropdown', 'RadioButtonsGroup',
        'CheckboxGroup', 'ChipsSelector', 'DatePicker', 'CalendarPicker',
        'OptIn', 'PhotoPicker', 'DocumentPicker',
    ];
    while ($stack) {
        $c = array_shift($stack);
        if (!is_array($c)) {
            continue;
        }
        $type = (string)($c['type'] ?? '');
        if (in_array($type, $inputTypes, true) && !empty($c['name'])) {
            $key = trim((string)$c['name']);
            $label = trim((string)($c['label'] ?? ''));
            if ($label === '') {
                $label = ucwords(str_replace(['_', '-'], ' ', $key));
            }
            $opts = [];
            if (!empty($c['data-source']) && is_array($c['data-source'])) {
                foreach ($c['data-source'] as $o) {
                    if (is_array($o) && isset($o['id'])) {
                        $opts[(string)$o['id']] = trim((string)($o['title'] ?? $o['id']));
                    }
                }
            }
            $fields[$key] = [
                'type'    => $type,
                'label'   => $label,
                'options' => $opts,
            ];
        }
        if (!empty($c['children']) && is_array($c['children'])) {
            foreach ($c['children'] as $child) {
                $stack[] = $child;
            }
        }
        if ($type === 'If') {
            foreach (['then', 'else'] as $branch) {
                if (!empty($c[$branch]) && is_array($c[$branch])) {
                    foreach ($c[$branch] as $child) {
                        $stack[] = $child;
                    }
                }
            }
        }
        if ($type === 'Switch' && !empty($c['cases']) && is_array($c['cases'])) {
            foreach ($c['cases'] as $caseKids) {
                if (is_array($caseKids)) {
                    foreach ($caseKids as $child) {
                        $stack[] = $child;
                    }
                }
            }
        }
    }
    return $fields;
}

/**
 * Format an answer scalar/array into clean value + human-readable option display.
 *
 * @param mixed $rawVal
 * @param array<string,string> $options
 * @return array{value:string,display:string}
 */
function sk_wa_flow_format_answer($rawVal, array $options = []): array {
    if (is_bool($rawVal)) {
        $txt = $rawVal ? 'Yes' : 'No';
        return ['value' => $rawVal ? 'true' : 'false', 'display' => $txt];
    }
    if (is_array($rawVal)) {
        $vals = [];
        $disp = [];
        foreach ($rawVal as $item) {
            $s = is_scalar($item) ? (string)$item : json_encode($item, JSON_UNESCAPED_UNICODE);
            $vals[] = $s;
            $disp[] = isset($options[$s]) && $options[$s] !== '' && $options[$s] !== $s
                ? $options[$s]
                : $s;
        }
        return [
            'value'   => implode(', ', $vals),
            'display' => implode(', ', $disp),
        ];
    }
    $s = is_scalar($rawVal) ? (string)$rawVal : (json_encode($rawVal, JSON_UNESCAPED_UNICODE) ?: '');
    $label = (isset($options[$s]) && $options[$s] !== '') ? $options[$s] : $s;
    return ['value' => $s, 'display' => $label];
}

/**
 * Map a completed Flow response JSON onto the Flow's defined screens & field labels.
 *
 * @param array<string,mixed>|null $builderJson
 * @param array<string,mixed> $responsePayload
 * @return array{
 *   screens:list<array{screen_order:int,screen_id:string,screen_title:string,answers:array<string,mixed>,items:list<array<string,mixed>>}>,
 *   answers:list<array<string,mixed>>
 * }
 */
function sk_wa_flow_map_response_to_screens(?array $builderJson, array $responsePayload): array {
    $cleanPayload = [];
    foreach ($responsePayload as $k => $v) {
        if (!is_string($k) || $k === '' || $k === 'flow_token') {
            continue;
        }
        $cleanPayload[$k] = $v;
    }

    $screensOut = [];
    $answersOut = [];
    $consumed = [];
    $sortOrder = 0;

    $screens = is_array($builderJson['screens'] ?? null) ? $builderJson['screens'] : [];
    foreach ($screens as $sIdx => $screen) {
        if (!is_array($screen)) {
            continue;
        }
        $screenId = trim((string)($screen['id'] ?? ('SCREEN_' . ($sIdx + 1))));
        $screenTitle = trim((string)($screen['title'] ?? $screenId));
        $fields = sk_wa_flow_extract_screen_fields(
            is_array($screen['layout']['children'] ?? null) ? $screen['layout']['children'] : []
        );
        $screenAnswers = [];
        $screenItems = [];
        foreach ($fields as $key => $meta) {
            if (!array_key_exists($key, $cleanPayload)) {
                continue;
            }
            $consumed[$key] = true;
            $formatted = sk_wa_flow_format_answer($cleanPayload[$key], $meta['options']);
            $item = [
                'screen_order'   => $sIdx + 1,
                'screen_id'      => $screenId,
                'screen_title'   => $screenTitle,
                'field_key'      => $key,
                'field_label'    => $meta['label'],
                'field_type'     => $meta['type'],
                'answer_value'   => $formatted['value'],
                'answer_display' => $formatted['display'],
                'sort_order'     => ++$sortOrder,
            ];
            $screenAnswers[$key] = $cleanPayload[$key];
            $screenItems[] = $item;
            $answersOut[] = $item;
        }
        if ($screenItems) {
            $screensOut[] = [
                'screen_order' => $sIdx + 1,
                'screen_id'    => $screenId,
                'screen_title' => $screenTitle,
                'answers'      => $screenAnswers,
                'items'        => $screenItems,
            ];
        }
    }

    // Include any submitted keys not matched in current builder_json
    $extraAnswers = [];
    $extraItems = [];
    foreach ($cleanPayload as $key => $val) {
        if (isset($consumed[$key])) {
            continue;
        }
        $formatted = sk_wa_flow_format_answer($val, []);
        $label = ucwords(str_replace(['_', '-'], ' ', $key));
        $item = [
            'screen_order'   => count($screensOut) + 1,
            'screen_id'      => 'ADDITIONAL',
            'screen_title'   => 'Additional Responses',
            'field_key'      => $key,
            'field_label'    => $label,
            'field_type'     => 'text',
            'answer_value'   => $formatted['value'],
            'answer_display' => $formatted['display'],
            'sort_order'     => ++$sortOrder,
        ];
        $extraAnswers[$key] = $val;
        $extraItems[] = $item;
        $answersOut[] = $item;
    }
    if ($extraItems) {
        $screensOut[] = [
            'screen_order' => count($screensOut) + 1,
            'screen_id'    => 'ADDITIONAL',
            'screen_title' => 'Additional Responses',
            'answers'      => $extraAnswers,
            'items'        => $extraItems,
        ];
    }

    return [
        'screens' => $screensOut,
        'answers' => $answersOut,
    ];
}

/** Neutralize CSV spreadsheet formula injection (=, +, -, @, tab, cr). */
function sk_wa_flow_csv_safe($val): string {
    $s = is_scalar($val) ? (string)$val : (json_encode($val, JSON_UNESCAPED_UNICODE) ?: '');
    if ($s !== '' && preg_match('/^[=+\-@\t\r]/', $s)) {
        return "'" . $s;
    }
    return $s;
}

/**
 * Build valid SpreadsheetML (.xls) XML workbook compatible with Excel/LibreOffice/Sheets.
 *
 * @param list<string> $headers
 * @param list<list<mixed>> $rows
 */
function sk_wa_flow_build_excel_xml(array $headers, array $rows, string $sheetTitle = 'Flow Responses'): string {
    $esc = static function ($v): string {
        $safe = sk_wa_flow_csv_safe($v);
        return htmlspecialchars($safe, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    };
    $sheetName = preg_replace('/[:\\\\\/?*\[\]]+/', ' ', trim($sheetTitle)) ?: 'Sheet1';
    if (function_exists('mb_substr')) {
        $sheetName = mb_substr($sheetName, 0, 31);
    } else {
        $sheetName = substr($sheetName, 0, 31);
    }

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<?mso-application progid="Excel.Sheet"?>' . "\n"
        . '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'
        . ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">' . "\n"
        . '<Styles><Style ss:ID="hdr"><Font ss:Bold="1"/><Interior ss:Color="#ECFDF5" ss:Pattern="Solid"/></Style></Styles>' . "\n"
        . '<Worksheet ss:Name="' . htmlspecialchars($sheetName, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '">' . "\n"
        . '<Table>' . "\n";

    $xml .= '<Row>';
    foreach ($headers as $h) {
        $xml .= '<Cell ss:StyleID="hdr"><Data ss:Type="String">' . $esc($h) . '</Data></Cell>';
    }
    $xml .= '</Row>' . "\n";

    foreach ($rows as $row) {
        $xml .= '<Row>';
        foreach ($row as $cell) {
            $xml .= '<Cell><Data ss:Type="String">' . $esc($cell) . '</Data></Cell>';
        }
        $xml .= '</Row>' . "\n";
    }

    $xml .= '</Table>' . "\n" . '</Worksheet>' . "\n" . '</Workbook>' . "\n";
    return $xml;
}
