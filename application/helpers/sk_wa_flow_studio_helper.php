<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * WhatsApp Flow Studio — schema, component registry (Flow JSON v7.0), JSON generate/validate, Meta sync.
 * Reuses sk_wa_cloud_config + sk_wa_meta_graph. Does not replace address/menu Flow helpers.
 */

function sk_wa_flow_studio_ensure_schema(): void {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $CI =& get_instance();
    if (!isset($CI->db)) {
        $CI->load->database();
    }
    $sqlFile = FCPATH . 'database/wa_flow_studio.sql';
    if (is_file($sqlFile)) {
        $raw = file_get_contents($sqlFile);
        if (is_string($raw) && $raw !== '') {
            foreach (preg_split('/;\s*\n/', $raw) as $stmt) {
                $stmt = trim($stmt);
                if ($stmt === '' || strpos($stmt, '--') === 0 && strpos($stmt, 'CREATE') === false) {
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
    }
    $tables = [
        'wa_flows' => "CREATE TABLE `wa_flows` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `vendor_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `wa_account_id` INT UNSIGNED NULL,
            `name` VARCHAR(190) NOT NULL,
            `slug` VARCHAR(120) NOT NULL DEFAULT '',
            `categories` VARCHAR(255) NOT NULL DEFAULT 'OTHER',
            `flow_json_version` VARCHAR(16) NOT NULL DEFAULT '7.0',
            `data_api_version` VARCHAR(16) NOT NULL DEFAULT '3.0',
            `endpoint_uri` VARCHAR(512) NULL,
            `builder_json` MEDIUMTEXT NULL,
            `generated_json` MEDIUMTEXT NULL,
            `meta_flow_id` VARCHAR(64) NULL,
            `meta_status` VARCHAR(32) NOT NULL DEFAULT 'DRAFT',
            `meta_validation_errors` MEDIUMTEXT NULL,
            `publish_status` VARCHAR(32) NOT NULL DEFAULT 'draft',
            `clone_of` INT UNSIGNED NULL,
            `notes` VARCHAR(500) NULL,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_wa_flows_vendor` (`vendor_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'wa_flow_versions' => "CREATE TABLE `wa_flow_versions` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `flow_id` INT UNSIGNED NOT NULL,
            `version_no` INT UNSIGNED NOT NULL DEFAULT 1,
            `builder_json` MEDIUMTEXT NULL,
            `generated_json` MEDIUMTEXT NULL,
            `meta_status` VARCHAR(32) NULL,
            `created_by` INT UNSIGNED NULL,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_wa_flow_ver` (`flow_id`, `version_no`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'wa_flow_media' => "CREATE TABLE `wa_flow_media` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `vendor_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `flow_id` INT UNSIGNED NULL,
            `file_name` VARCHAR(255) NOT NULL,
            `mime` VARCHAR(80) NOT NULL,
            `size_bytes` INT UNSIGNED NOT NULL DEFAULT 0,
            `storage_path` VARCHAR(512) NOT NULL,
            `public_url` VARCHAR(512) NULL,
            `meta_media_id` VARCHAR(128) NULL,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'wa_flow_submissions' => "CREATE TABLE `wa_flow_submissions` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `vendor_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `flow_id` INT UNSIGNED NULL,
            `meta_flow_id` VARCHAR(64) NULL,
            `wa_account_id` INT UNSIGNED NULL,
            `contact_phone` VARCHAR(32) NOT NULL DEFAULT '',
            `flow_token` VARCHAR(255) NULL,
            `payload_json` MEDIUMTEXT NULL,
            `response_json` MEDIUMTEXT NULL,
            `status` VARCHAR(32) NOT NULL DEFAULT 'received',
            `error_text` VARCHAR(500) NULL,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_wa_flow_sub_vendor` (`vendor_id`, `created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'wa_flow_logs' => "CREATE TABLE `wa_flow_logs` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `vendor_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `flow_id` INT UNSIGNED NULL,
            `action` VARCHAR(64) NOT NULL,
            `detail` MEDIUMTEXT NULL,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ];
    foreach ($tables as $name => $ddl) {
        if (!$CI->db->table_exists($name)) {
            $CI->db->query($ddl);
        }
    }
}

/**
 * Metadata-driven registry for Flow JSON v7.0 (aligned with existing address/menu Flows).
 * Properties listed are Meta-compatible fields exposed in the builder — not HTML inputs.
 *
 * @return array<string,array<string,mixed>>
 */
function sk_wa_flow_studio_component_registry(string $version = '7.0'): array {
    $v = $version !== '' ? $version : '7.0';
    // Shared across 5.0–7.0 common set used by this app; publish gates check version.
    return [
        'TextHeading' => [
            'group' => 'Display', 'label' => 'Heading', 'versions' => ['5.0','6.0','7.0'],
            'props' => ['text' => ['type' => 'string', 'required' => true, 'max' => 80]],
        ],
        'TextSubheading' => [
            'group' => 'Display', 'label' => 'Subheading', 'versions' => ['5.0','6.0','7.0'],
            'props' => ['text' => ['type' => 'string', 'required' => true, 'max' => 80]],
        ],
        'TextBody' => [
            'group' => 'Display', 'label' => 'Body text', 'versions' => ['5.0','6.0','7.0'],
            'props' => ['text' => ['type' => 'string', 'required' => true, 'max' => 4096]],
        ],
        'TextCaption' => [
            'group' => 'Display', 'label' => 'Caption', 'versions' => ['5.0','6.0','7.0'],
            'props' => ['text' => ['type' => 'string', 'required' => true, 'max' => 300]],
        ],
        'Image' => [
            'group' => 'Display', 'label' => 'Image', 'versions' => ['5.0','6.0','7.0'],
            'props' => [
                'src' => ['type' => 'string', 'required' => true],
                'width' => ['type' => 'number'],
                'height' => ['type' => 'number'],
            ],
        ],
        'Form' => [
            'group' => 'Structural', 'label' => 'Form', 'versions' => ['5.0','6.0','7.0'],
            'props' => [
                'name' => ['type' => 'string', 'required' => true],
                'children' => ['type' => 'array', 'required' => true],
            ],
        ],
        'TextInput' => [
            'group' => 'Input', 'label' => 'Text input', 'versions' => ['5.0','6.0','7.0'],
            'props' => [
                'name' => ['type' => 'string', 'required' => true],
                'label' => ['type' => 'string', 'required' => true],
                'required' => ['type' => 'boolean'],
                'input-type' => ['type' => 'enum', 'values' => ['text','number','email','password','passcode','phone']],
                'helper-text' => ['type' => 'string'],
                'min-chars' => ['type' => 'number'],
                'max-chars' => ['type' => 'number'],
            ],
        ],
        'TextArea' => [
            'group' => 'Input', 'label' => 'Text area', 'versions' => ['5.0','6.0','7.0'],
            'props' => [
                'name' => ['type' => 'string', 'required' => true],
                'label' => ['type' => 'string', 'required' => true],
                'required' => ['type' => 'boolean'],
                'helper-text' => ['type' => 'string'],
                'max-length' => ['type' => 'number'],
            ],
        ],
        'Dropdown' => [
            'group' => 'Input', 'label' => 'Dropdown', 'versions' => ['5.0','6.0','7.0'],
            'props' => [
                'name' => ['type' => 'string', 'required' => true],
                'label' => ['type' => 'string', 'required' => true],
                'required' => ['type' => 'boolean'],
                'data-source' => ['type' => 'array', 'required' => true],
            ],
        ],
        'RadioButtonsGroup' => [
            'group' => 'Input', 'label' => 'Radio buttons', 'versions' => ['5.0','6.0','7.0'],
            'props' => [
                'name' => ['type' => 'string', 'required' => true],
                'label' => ['type' => 'string', 'required' => true],
                'required' => ['type' => 'boolean'],
                'data-source' => ['type' => 'array', 'required' => true],
            ],
        ],
        'CheckboxGroup' => [
            'group' => 'Input', 'label' => 'Checkbox group', 'versions' => ['5.0','6.0','7.0'],
            'props' => [
                'name' => ['type' => 'string', 'required' => true],
                'label' => ['type' => 'string', 'required' => true],
                'required' => ['type' => 'boolean'],
                'data-source' => ['type' => 'array', 'required' => true],
                'min-selected-items' => ['type' => 'number'],
                'max-selected-items' => ['type' => 'number'],
            ],
        ],
        'DatePicker' => [
            'group' => 'Input', 'label' => 'Date picker', 'versions' => ['5.0','6.0','7.0'],
            'props' => [
                'name' => ['type' => 'string', 'required' => true],
                'label' => ['type' => 'string', 'required' => true],
                'required' => ['type' => 'boolean'],
                'min-date' => ['type' => 'string'],
                'max-date' => ['type' => 'string'],
            ],
        ],
        'OptIn' => [
            'group' => 'Input', 'label' => 'Opt-in', 'versions' => ['5.0','6.0','7.0'],
            'props' => [
                'name' => ['type' => 'string', 'required' => true],
                'label' => ['type' => 'string', 'required' => true],
                'required' => ['type' => 'boolean'],
            ],
        ],
        'Footer' => [
            'group' => 'Structural', 'label' => 'Footer', 'versions' => ['5.0','6.0','7.0'],
            'props' => [
                'label' => ['type' => 'string', 'required' => true],
                'on-click-action' => ['type' => 'object', 'required' => true],
            ],
        ],
        'EmbeddedLink' => [
            'group' => 'Display', 'label' => 'Embedded link', 'versions' => ['5.0','6.0','7.0'],
            'props' => [
                'text' => ['type' => 'string', 'required' => true],
                'on-click-action' => ['type' => 'object', 'required' => true],
            ],
        ],
        '_meta' => ['flow_json_version' => $v, 'max_components_per_screen' => 50],
    ];
}

function sk_wa_flow_studio_default_builder(string $name = 'New flow'): array {
    // No data_api_version by default — static Flows publish without an endpoint health check.
    return [
        'version' => '7.0',
        'routing_model' => ['START' => []],
        'screens' => [[
            'id' => 'START',
            'title' => 'Start',
            'terminal' => true,
            'success' => true,
            'data' => new stdClass(),
            'layout' => [
                'type' => 'SingleColumnLayout',
                'children' => [
                    ['type' => 'TextHeading', 'text' => $name],
                    ['type' => 'TextBody', 'text' => 'Configure this screen in Flow Studio.'],
                    [
                        'type' => 'Footer',
                        'label' => 'Done',
                        'on-click-action' => ['name' => 'complete', 'payload' => new stdClass()],
                    ],
                ],
            ],
        ]],
    ];
}

/**
 * @param array<string,mixed> $builder
 * @return array{ok:bool,json:array,errors:array<int,string>}
 */
function sk_wa_flow_studio_generate_json(array $builder): array {
    $errors = [];
    $version = (string)($builder['version'] ?? '7.0');
    $screens = $builder['screens'] ?? [];
    if (!is_array($screens) || !$screens) {
        $errors[] = 'At least one screen is required.';
    }
    $registry = sk_wa_flow_studio_component_registry($version);
    $ids = [];
    foreach ($screens as $si => $screen) {
        if (!is_array($screen)) {
            $errors[] = 'Screen #' . $si . ' is invalid.';
            continue;
        }
        $sid = trim((string)($screen['id'] ?? ''));
        if ($sid === '') {
            $errors[] = 'Screen #' . $si . ' is missing id.';
        } elseif (isset($ids[$sid])) {
            $errors[] = 'Duplicate screen id: ' . $sid;
        } else {
            $ids[$sid] = true;
        }
        $children = $screen['layout']['children'] ?? [];
        if (!is_array($children)) {
            $errors[] = 'Screen ' . $sid . ' has invalid layout children.';
            continue;
        }
        if (count($children) > 50) {
            $errors[] = 'Screen ' . $sid . ' exceeds Meta 50-component limit.';
        }
        $hasFooter = false;
        $stack = [];
        foreach ($children as $ci => $child) {
            $stack[] = [$child, $ci];
        }
        while ($stack) {
            [$child, $ci] = array_shift($stack);
            if (!is_array($child)) {
                continue;
            }
            $type = (string)($child['type'] ?? '');
            if ($type === 'Footer') {
                $hasFooter = true;
            }
            if ($type !== '' && $type[0] !== '_' && !isset($registry[$type])) {
                $errors[] = 'Screen ' . $sid . ' component #' . $ci . ' type "' . $type . '" is not in the v' . $version . ' registry.';
            }
            if ($type === 'Form' && !empty($child['children']) && is_array($child['children'])) {
                foreach ($child['children'] as $fi => $inner) {
                    $stack[] = [$inner, $ci . '.' . $fi];
                }
            }
        }
        if (!empty($screen['terminal']) && !$hasFooter) {
            $errors[] = 'Terminal screen ' . $sid . ' should include a Footer action.';
        }
    }
    $out = [
        'version' => $version,
        'screens' => array_values(array_map(static function ($s) {
            if (!is_array($s)) {
                return $s;
            }
            if (!isset($s['data'])) {
                $s['data'] = new stdClass();
            } elseif (is_array($s['data']) && $s['data'] === []) {
                $s['data'] = new stdClass();
            }
            return $s;
        }, $screens)),
    ];
    if (!empty($builder['data_api_version'])) {
        $out['data_api_version'] = (string)$builder['data_api_version'];
    }
    if (!empty($builder['routing_model']) && is_array($builder['routing_model'])) {
        $out['routing_model'] = $builder['routing_model'];
    }
    $fixed = sk_wa_flow_studio_fix_empty_objects($out);
    if (is_array($fixed)) {
        $out = $fixed;
    }
    return ['ok' => $errors === [], 'json' => $out, 'errors' => $errors];
}

function sk_wa_flow_studio_endpoint_url(): string {
    return site_url('shopkart-api/whatsapp/flow/studio');
}

/**
 * Customer / address table fields that can be bound as Flow ${data.*} dynamics.
 * `source` = users|address column used when sending to a selected customer.
 *
 * @return array<string,array{label:string,example:string,source:string,column:string,group:string}>
 */
function sk_wa_flow_studio_customer_fields(): array {
    return [
        'customer_name'  => ['label' => 'Customer name', 'example' => 'Priya Sharma', 'source' => 'users', 'column' => 'name', 'group' => 'Customer'],
        'customer_phone' => ['label' => 'Customer phone', 'example' => '9876543210', 'source' => 'users', 'column' => 'phone', 'group' => 'Customer'],
        'customer_email' => ['label' => 'Customer email', 'example' => 'priya@example.com', 'source' => 'users', 'column' => 'email', 'group' => 'Customer'],
        'company_name'   => ['label' => 'Company', 'example' => 'ABC Traders', 'source' => 'address', 'column' => 'company_name', 'group' => 'Address'],
        'address_line1'  => ['label' => 'Address line 1', 'example' => '12 MG Road', 'source' => 'address', 'column' => 'line1', 'group' => 'Address'],
        'address_line2'  => ['label' => 'Address line 2', 'example' => 'Near City Mall', 'source' => 'address', 'column' => 'line2', 'group' => 'Address'],
        'city'           => ['label' => 'City', 'example' => 'Chennai', 'source' => 'address', 'column' => 'city', 'group' => 'Address'],
        'state'          => ['label' => 'State', 'example' => 'Tamil Nadu', 'source' => 'address', 'column' => 'state', 'group' => 'Address'],
        'pincode'        => ['label' => 'PIN code', 'example' => '600001', 'source' => 'address', 'column' => 'pincode', 'group' => 'Address'],
        'country'        => ['label' => 'Country', 'example' => 'India', 'source' => 'address', 'column' => 'country', 'group' => 'Address'],
    ];
}

/**
 * Resolve Flow payload values from a customer (users + primary address).
 *
 * @param array<string,mixed> $user
 * @param array<string,mixed> $address
 * @return array<string,string>
 */
function sk_wa_flow_studio_customer_payload(array $user, array $address = []): array {
    $map = sk_wa_flow_studio_customer_fields();
    $out = [];
    foreach ($map as $flowKey => $meta) {
        $col = (string)($meta['column'] ?? '');
        if (($meta['source'] ?? '') === 'users') {
            $out[$flowKey] = trim((string)($user[$col] ?? ''));
        } else {
            $out[$flowKey] = trim((string)($address[$col] ?? ''));
        }
        if ($out[$flowKey] === '' && !empty($meta['example'])) {
            // keep empty — send form can fall back to example if needed
        }
    }
    // Aliases used by SEO / common Flows
    if (!empty($out['customer_name'])) {
        $out['client_name'] = $out['customer_name'];
        $out['name'] = $out['customer_name'];
    }
    return $out;
}

/**
 * Meta Flow JSON requires object types for payload/data — PHP json_decode(..., true) turns {} into [].
 *
 * @param mixed $node
 * @param string|null $parentKey
 * @return mixed
 */
function sk_wa_flow_studio_fix_empty_objects($node, ?string $parentKey = null) {
    if ($node instanceof stdClass) {
        $arr = (array)$node;
        if ($arr === []) {
            return new stdClass();
        }
        $node = $arr;
    }
    if (!is_array($node)) {
        return $node;
    }

    // Empty array under object-typed keys must become {}
    if ($node === [] && ($parentKey === 'payload' || $parentKey === 'data')) {
        return new stdClass();
    }
    if ($node === []) {
        return []; // list (e.g. routing targets, children)
    }

    $isList = array_keys($node) === range(0, count($node) - 1);
    $out = [];
    foreach ($node as $k => $v) {
        $key = is_string($k) ? $k : null;
        if ($key === 'routing_model' && is_array($v)) {
            $rm = [];
            foreach ($v as $sid => $targets) {
                $rm[$sid] = is_array($targets) ? array_values($targets) : [];
            }
            $out[$k] = $rm;
            continue;
        }
        if (($key === 'payload' || $key === 'data') && (is_array($v) || $v instanceof stdClass || $v === null)) {
            if ($v === null || $v === [] || ($v instanceof stdClass && (array)$v === [])) {
                $out[$k] = new stdClass();
                continue;
            }
            if (is_array($v) && $v === []) {
                $out[$k] = new stdClass();
                continue;
            }
            // Assoc map → keep walking; empty result → object
            $walked = sk_wa_flow_studio_fix_empty_objects($v, $key);
            if (is_array($walked) && $walked === []) {
                $out[$k] = new stdClass();
            } elseif (is_array($walked) && array_keys($walked) === range(0, count($walked) - 1) && count($walked) === 0) {
                $out[$k] = new stdClass();
            } else {
                $out[$k] = $walked;
            }
            continue;
        }
        $out[$k] = is_array($v) || $v instanceof stdClass
            ? sk_wa_flow_studio_fix_empty_objects($v, $key)
            : $v;
    }
    if ($isList) {
        return array_values($out);
    }
    return $out;
}

/**
 * True when Flow JSON uses a data-exchange endpoint (Meta health-checks it on publish).
 */
function sk_wa_flow_studio_needs_endpoint(array $flow): bool {
    $dav = trim((string)($flow['data_api_version'] ?? ''));
    if ($dav !== '') {
        return true;
    }
    $builder = json_decode((string)($flow['builder_json'] ?? ''), true);
    if (is_array($builder) && trim((string)($builder['data_api_version'] ?? '')) !== '') {
        return true;
    }
    $gen = json_decode((string)($flow['generated_json'] ?? ''), true);
    if (is_array($gen) && trim((string)($gen['data_api_version'] ?? '')) !== '') {
        return true;
    }
    return false;
}

/**
 * Upload business public key so Meta can encrypt health-check / data-exchange calls.
 *
 * @return array{ok:bool,text:string}
 */
function sk_wa_flow_studio_ensure_encryption_key(array $settings, ?int $vendorId = null): array {
    $CI =& get_instance();
    $CI->load->helper(['sk_whatsapp_cloud', 'sk_wa_address_flow']);
    $cfg = sk_wa_cloud_config($settings, $vendorId);
    $token = trim((string)($cfg['access_token'] ?? ''));
    $phoneId = trim((string)($cfg['phone_number_id'] ?? ''));
    if ($token === '' || $phoneId === '') {
        return ['ok' => false, 'text' => 'Phone number id / token missing for Flow encryption key.'];
    }
    $public = sk_wa_flow_public_key_pem();
    if ($public === '') {
        return ['ok' => false, 'text' => 'Could not create the Flow encryption key.'];
    }
    $keyRes = sk_wa_meta_graph('POST', $phoneId . '/whatsapp_business_encryption', [], [
        'business_public_key' => $public,
    ], $token, $settings);
    if (empty($keyRes['ok'])) {
        $err = (string)($keyRes['error'] ?? 'Encryption key upload failed.');
        if (stripos($err, 'already') !== false) {
            return ['ok' => true, 'text' => 'Encryption key already on Meta.'];
        }
        return ['ok' => false, 'text' => $err];
    }
    return ['ok' => true, 'text' => 'Encryption key uploaded.'];
}

/**
 * @return array{ok:bool,text:string,data?:array}
 */
function sk_wa_flow_studio_meta_create(array $flow, array $settings, ?int $vendorId = null): array {
    $CI =& get_instance();
    $CI->load->helper('sk_whatsapp_cloud');
    $vid = $vendorId !== null ? (int)$vendorId : (int)($flow['vendor_id'] ?? 0);
    if ($vid > 0) {
        $settings['vendor_id'] = $vid;
    }
    $cfg = sk_wa_cloud_config($settings, $vid > 0 ? $vid : null);
    $token = trim((string)($cfg['access_token'] ?? ''));
    $waba = trim((string)($cfg['waba_id'] ?? ''));
    if ($token === '' || $waba === '') {
        return ['ok' => false, 'text' => 'WABA or access token missing for this vendor.'];
    }
    $gen = json_decode((string)($flow['generated_json'] ?? ''), true);
    if (!is_array($gen)) {
        return ['ok' => false, 'text' => 'Generate valid Flow JSON before publishing.'];
    }
    // Static / payload-driven Flows must not declare data_api_version (Meta would require endpoint).
    if (!sk_wa_flow_studio_needs_endpoint($flow)) {
        unset($gen['data_api_version']);
    }
    $cats = array_values(array_filter(array_map('trim', explode(',', (string)($flow['categories'] ?? 'OTHER')))));
    if (!$cats) {
        $cats = ['OTHER'];
    }
    $payload = [
        'name'       => (string)$flow['name'],
        'categories' => $cats,
        'flow_json'  => json_encode($gen, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'publish'    => false,
    ];
    // Only attach endpoint when Flow uses data exchange — otherwise Meta health-check blocks publish.
    if (sk_wa_flow_studio_needs_endpoint($flow)) {
        $endpoint = trim((string)($flow['endpoint_uri'] ?? ''));
        if ($endpoint === '') {
            $endpoint = sk_wa_flow_studio_endpoint_url();
        }
        if (stripos($endpoint, 'https://') !== 0) {
            return ['ok' => false, 'text' => 'Data-exchange Flows need a public HTTPS endpoint_uri.'];
        }
        $key = sk_wa_flow_studio_ensure_encryption_key($settings, $vid > 0 ? $vid : null);
        if (empty($key['ok'])) {
            return ['ok' => false, 'text' => $key['text'], 'data' => []];
        }
        $payload['endpoint_uri'] = $endpoint;
    }
    $res = sk_wa_meta_graph('POST', $waba . '/flows', [], json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $token, $settings);
    if (!empty($res['ok'])) {
        return ['ok' => true, 'text' => 'Flow created on Meta (DRAFT).', 'data' => is_array($res['data'] ?? null) ? $res['data'] : []];
    }

    // Name already used on this WABA — reuse existing Meta Flow id.
    $errData = is_array($res['data'] ?? null) ? $res['data'] : [];
    $sub = (int)($errData['error']['error_subcode'] ?? 0);
    $msg = strtolower((string)($res['error'] ?? '') . ' ' . (string)($errData['error']['error_user_msg'] ?? ''));
    if ($sub === 4016019 || strpos($msg, 'not unique') !== false || strpos($msg, 'unique within') !== false) {
        $found = sk_wa_flow_studio_meta_find_by_name((string)$payload['name'], $settings, $vid > 0 ? $vid : null);
        if ($found !== '') {
            return [
                'ok'   => true,
                'text' => 'Flow name already on Meta — linked existing Flow ID ' . $found . '.',
                'data' => ['id' => $found, 'reused' => true],
            ];
        }
        // Create under a unique name so publish can continue.
        $payload['name'] = rtrim((string)$payload['name']) . ' ' . date('Ymd-His');
        $retry = sk_wa_meta_graph('POST', $waba . '/flows', [], json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $token, $settings);
        if (!empty($retry['ok'])) {
            $data = is_array($retry['data'] ?? null) ? $retry['data'] : [];
            $data['name'] = $payload['name'];
            return ['ok' => true, 'text' => 'Flow created on Meta as "' . $payload['name'] . '".', 'data' => $data];
        }
        return ['ok' => false, 'text' => (string)($retry['error'] ?? $res['error'] ?? 'Meta create Flow failed.'), 'data' => $retry['data'] ?? $errData];
    }

    return ['ok' => false, 'text' => (string)($res['error'] ?? 'Meta create Flow failed.'), 'data' => $errData];
}

/**
 * Find a Meta Flow id by exact name (case-insensitive).
 */
function sk_wa_flow_studio_meta_find_by_name(string $name, array $settings, ?int $vendorId = null): string {
    $name = trim($name);
    if ($name === '') {
        return '';
    }
    $listed = sk_wa_flow_studio_meta_list($settings, $vendorId);
    foreach ($listed['flows'] as $f) {
        if (!is_array($f)) {
            continue;
        }
        if (strcasecmp(trim((string)($f['name'] ?? '')), $name) === 0) {
            return trim((string)($f['id'] ?? ''));
        }
    }
    return '';
}

/**
 * Upload / replace Flow JSON on an existing Meta Flow (multipart assets API).
 * Returns Meta validation_errors so they can be shown before publish.
 *
 * @param array<string,mixed> $flowJson
 * @return array{ok:bool,text:string,validation_errors:array,data?:array}
 */
function sk_wa_flow_studio_meta_upload_json(string $metaFlowId, array $flowJson, array $settings, ?int $vendorId = null): array {
    $CI =& get_instance();
    $CI->load->helper('sk_whatsapp_cloud');
    $cfg = sk_wa_cloud_config($settings, $vendorId);
    $token = trim((string)($cfg['access_token'] ?? ''));
    if ($token === '' || $metaFlowId === '') {
        return ['ok' => false, 'text' => 'Missing Meta Flow ID or token.', 'validation_errors' => []];
    }
    // Static Flows must not carry data_api_version (forces endpoint health check).
    if (empty($flowJson['data_api_version'])) {
        unset($flowJson['data_api_version']);
    }
    $flowJson = sk_wa_flow_studio_fix_empty_objects($flowJson);
    if (!is_array($flowJson)) {
        return ['ok' => false, 'text' => 'Flow JSON normalize failed.', 'validation_errors' => []];
    }
    $jsonStr = json_encode($flowJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($jsonStr === false || $jsonStr === '') {
        return ['ok' => false, 'text' => 'Could not encode Flow JSON.', 'validation_errors' => []];
    }
    $tmp = tempnam(sys_get_temp_dir(), 'waflow');
    if ($tmp === false) {
        return ['ok' => false, 'text' => 'Could not create temp file for Flow JSON upload.', 'validation_errors' => []];
    }
    $path = $tmp . '.json';
    @rename($tmp, $path);
    file_put_contents($path, $jsonStr);
    $file = new CURLFile($path, 'application/json', 'flow.json');
    $res = sk_wa_meta_graph('POST', $metaFlowId . '/assets', [], [
        'file'       => $file,
        'name'       => 'flow.json',
        'asset_type' => 'FLOW_JSON',
    ], $token, $settings);
    @unlink($path);
    $data = is_array($res['data'] ?? null) ? $res['data'] : [];
    $ve = [];
    if (!empty($data['validation_errors']) && is_array($data['validation_errors'])) {
        foreach ($data['validation_errors'] as $item) {
            if (is_string($item) && $item !== '') {
                $ve[] = $item;
            } elseif (is_array($item)) {
                $msg = trim((string)($item['message'] ?? $item['error'] ?? ''));
                $pathHint = '';
                if (!empty($item['pointers'][0]['path'])) {
                    $pathHint = ' @ ' . $item['pointers'][0]['path'];
                }
                if ($msg !== '') {
                    $ve[] = $msg . $pathHint;
                } else {
                    $ve[] = json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }
            }
        }
    }
    if (empty($res['ok']) && empty($data['success'])) {
        return [
            'ok' => false,
            'text' => (string)($res['error'] ?? 'Flow JSON upload failed.'),
            'validation_errors' => $ve,
            'data' => $data,
        ];
    }
    if ($ve) {
        return [
            'ok' => false,
            'text' => 'Meta rejected Flow JSON — fix validation errors before publish.',
            'validation_errors' => $ve,
            'data' => $data,
        ];
    }
    return [
        'ok' => true,
        'text' => 'Flow JSON uploaded to Meta.',
        'validation_errors' => [],
        'data' => $data,
    ];
}

/**
 * @return array{ok:bool,text:string,data?:array}
 */
function sk_wa_flow_studio_meta_publish(string $metaFlowId, array $settings, ?int $vendorId = null): array {
    $CI =& get_instance();
    $CI->load->helper('sk_whatsapp_cloud');
    $cfg = sk_wa_cloud_config($settings, $vendorId);
    $token = trim((string)($cfg['access_token'] ?? ''));
    if ($token === '' || $metaFlowId === '') {
        return ['ok' => false, 'text' => 'Missing Meta Flow ID or token.'];
    }
    $res = sk_wa_meta_graph('POST', $metaFlowId . '/publish', [], '{}', $token, $settings);
    if (empty($res['ok'])) {
        // Pull stored validation_errors for clearer AJAX banner
        $details = sk_wa_meta_graph('GET', $metaFlowId, ['fields' => 'id,name,status,validation_errors,endpoint_uri'], null, $token, $settings);
        $data = is_array($res['data'] ?? null) ? $res['data'] : [];
        if (!empty($details['data']['validation_errors'])) {
            $data['validation_errors'] = $details['data']['validation_errors'];
        }
        if (!empty($details['data']['endpoint_uri'])) {
            $data['endpoint_uri'] = $details['data']['endpoint_uri'];
        }
        return ['ok' => false, 'text' => (string)($res['error'] ?? 'Meta publish failed.'), 'data' => $data];
    }
    return ['ok' => true, 'text' => 'Publish requested. Status must be confirmed from Meta.', 'data' => is_array($res['data'] ?? null) ? $res['data'] : []];
}

/**
 * @return array{ok:bool,text:string,flows:array}
 */
function sk_wa_flow_studio_meta_list(array $settings, ?int $vendorId = null): array {
    $CI =& get_instance();
    $CI->load->helper('sk_whatsapp_cloud');
    $cfg = sk_wa_cloud_config($settings, $vendorId);
    $token = trim((string)($cfg['access_token'] ?? ''));
    $waba = trim((string)($cfg['waba_id'] ?? ''));
    if ($token === '' || $waba === '') {
        return ['ok' => false, 'text' => 'WABA or token missing.', 'flows' => []];
    }
    $res = sk_wa_meta_graph('GET', $waba . '/flows', ['fields' => 'id,name,status,categories,validation_errors'], null, $token, $settings);
    $data = is_array($res['data'] ?? null) ? $res['data'] : [];
    $list = [];
    if (!empty($data['data']) && is_array($data['data'])) {
        $list = $data['data'];
    }
    if (empty($res['ok'])) {
        return ['ok' => false, 'text' => (string)($res['error'] ?? 'List failed.'), 'flows' => $list];
    }
    return ['ok' => true, 'text' => 'OK', 'flows' => $list];
}

function sk_wa_flow_studio_log(int $vendorId, ?int $flowId, string $action, $detail = null): void {
    $CI =& get_instance();
    sk_wa_flow_studio_ensure_schema();
    if (!$CI->db->table_exists('wa_flow_logs')) {
        return;
    }
    $CI->db->insert('wa_flow_logs', [
        'vendor_id'  => $vendorId,
        'flow_id'    => $flowId,
        'action'     => substr($action, 0, 64),
        'detail'     => is_string($detail) ? $detail : json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'created_at' => date('Y-m-d H:i:s'),
    ]);
}
