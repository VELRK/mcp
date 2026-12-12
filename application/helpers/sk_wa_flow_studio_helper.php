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
    if (!$CI) {
        return;
    }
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
            `reengagement_template_id` INT UNSIGNED NULL,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_wa_flows_vendor` (`vendor_id`),
            KEY `idx_wa_flows_reeng_tpl` (`vendor_id`, `reengagement_template_id`)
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
        'wa_flow_campaigns' => "CREATE TABLE `wa_flow_campaigns` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `vendor_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `name` VARCHAR(190) NOT NULL,
            `flow_id` INT UNSIGNED NOT NULL,
            `var_overrides` MEDIUMTEXT NULL,
            `status` VARCHAR(32) NOT NULL DEFAULT 'draft',
            `total` INT UNSIGNED NOT NULL DEFAULT 0,
            `queued` INT UNSIGNED NOT NULL DEFAULT 0,
            `sent` INT UNSIGNED NOT NULL DEFAULT 0,
            `delivered` INT UNSIGNED NOT NULL DEFAULT 0,
            `read_count` INT UNSIGNED NOT NULL DEFAULT 0,
            `failed` INT UNSIGNED NOT NULL DEFAULT 0,
            `started_at` DATETIME NULL,
            `finished_at` DATETIME NULL,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_wa_flow_camp_vendor` (`vendor_id`),
            KEY `idx_wa_flow_camp_flow` (`flow_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'wa_flow_campaign_recipients' => "CREATE TABLE `wa_flow_campaign_recipients` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `campaign_id` INT UNSIGNED NOT NULL,
            `user_id` INT UNSIGNED NULL,
            `phone` VARCHAR(32) NOT NULL DEFAULT '',
            `name` VARCHAR(190) NOT NULL DEFAULT '',
            `status` VARCHAR(32) NOT NULL DEFAULT 'queued',
            `wamid` VARCHAR(128) NULL,
            `error_text` VARCHAR(500) NULL,
            `payload_json` MEDIUMTEXT NULL,
            `sent_at` DATETIME NULL,
            `updated_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_wa_flow_camp_rec` (`campaign_id`, `status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ];
    foreach ($tables as $name => $ddl) {
        if (!$CI->db->table_exists($name)) {
            $CI->db->query($ddl);
        }
    }
    if ($CI->db->table_exists('wa_flows') && !$CI->db->field_exists('reengagement_template_id', 'wa_flows')) {
        try {
            $CI->db->query('ALTER TABLE `wa_flows` ADD COLUMN `reengagement_template_id` INT UNSIGNED NULL AFTER `notes`');
            $CI->db->query('ALTER TABLE `wa_flows` ADD KEY `idx_wa_flows_reeng_tpl` (`vendor_id`, `reengagement_template_id`)');
        } catch (Throwable $e) {
            // column/index may already exist on concurrent boot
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
    // Meta Flow JSON v7.x practical builder set (docs-aligned labels + props).
    return [
        'TextHeading' => [
            'group' => 'Text', 'label' => 'Heading', 'icon' => 'bi-type-h1',
            'props' => ['text' => ['type' => 'string', 'required' => true, 'max' => 80]],
        ],
        'TextSubheading' => [
            'group' => 'Text', 'label' => 'Subheading', 'icon' => 'bi-type-h2',
            'props' => ['text' => ['type' => 'string', 'required' => true, 'max' => 80]],
        ],
        'TextBody' => [
            'group' => 'Text', 'label' => 'Body', 'icon' => 'bi-text-paragraph',
            'props' => [
                'text' => ['type' => 'string', 'required' => true, 'max' => 4096],
                'markdown' => ['type' => 'boolean'],
                'font-weight' => ['type' => 'enum', 'values' => ['normal', 'bold', 'italic', 'bold_italic']],
            ],
        ],
        'TextCaption' => [
            'group' => 'Text', 'label' => 'Caption', 'icon' => 'bi-chat-left-quote',
            'props' => [
                'text' => ['type' => 'string', 'required' => true, 'max' => 409],
                'markdown' => ['type' => 'boolean'],
            ],
        ],
        'RichText' => [
            'group' => 'Text', 'label' => 'Rich text', 'icon' => 'bi-markdown',
            'props' => ['text' => ['type' => 'string', 'required' => true]],
        ],
        'Text' => [
            'group' => 'Text', 'label' => 'Text', 'icon' => 'bi-fonts',
            'props' => [
                'text' => ['type' => 'string', 'required' => true, 'max' => 4096],
                'markdown' => ['type' => 'boolean'],
            ],
        ],
        'Image' => [
            'group' => 'Media', 'label' => 'Image', 'icon' => 'bi-image',
            'props' => [
                'src' => ['type' => 'string', 'required' => true],
                'width' => ['type' => 'number'],
                'height' => ['type' => 'number'],
                'scale-type' => ['type' => 'enum', 'values' => ['contain', 'cover']],
                'alt-text' => ['type' => 'string'],
            ],
        ],
        'ImageCarousel' => [
            'group' => 'Media', 'label' => 'Image carousel', 'icon' => 'bi-images',
            'props' => [
                'images' => ['type' => 'array', 'required' => true],
                'aspect-ratio' => ['type' => 'enum', 'values' => ['4:3', '16:9']],
                'scale-type' => ['type' => 'enum', 'values' => ['contain', 'cover']],
            ],
        ],
        'EmbeddedLink' => [
            'group' => 'Media', 'label' => 'Link', 'icon' => 'bi-link-45deg',
            'props' => [
                'text' => ['type' => 'string', 'required' => true, 'max' => 25],
                'on-click-action' => ['type' => 'object', 'required' => true],
            ],
        ],
        'TextInput' => [
            'group' => 'Inputs', 'label' => 'Text input', 'icon' => 'bi-input-cursor-text',
            'props' => [
                'name' => ['type' => 'string', 'required' => true],
                'label' => ['type' => 'string', 'required' => true],
                'required' => ['type' => 'boolean'],
                'input-type' => ['type' => 'enum', 'values' => ['text', 'number', 'email', 'password', 'passcode', 'phone']],
                'helper-text' => ['type' => 'string'],
            ],
        ],
        'TextArea' => [
            'group' => 'Inputs', 'label' => 'Text area', 'icon' => 'bi-textarea-t',
            'props' => [
                'name' => ['type' => 'string', 'required' => true],
                'label' => ['type' => 'string', 'required' => true],
                'required' => ['type' => 'boolean'],
                'helper-text' => ['type' => 'string'],
            ],
        ],
        'Dropdown' => [
            'group' => 'Inputs', 'label' => 'Dropdown', 'icon' => 'bi-menu-button-wide',
            'props' => [
                'name' => ['type' => 'string', 'required' => true],
                'label' => ['type' => 'string', 'required' => true],
                'required' => ['type' => 'boolean'],
                'data-source' => ['type' => 'array', 'required' => true],
            ],
        ],
        'RadioButtonsGroup' => [
            'group' => 'Inputs', 'label' => 'Radio', 'icon' => 'bi-ui-radios',
            'props' => [
                'name' => ['type' => 'string', 'required' => true],
                'label' => ['type' => 'string', 'required' => true],
                'required' => ['type' => 'boolean'],
                'data-source' => ['type' => 'array', 'required' => true],
            ],
        ],
        'CheckboxGroup' => [
            'group' => 'Inputs', 'label' => 'Checkboxes', 'icon' => 'bi-ui-checks',
            'props' => [
                'name' => ['type' => 'string', 'required' => true],
                'label' => ['type' => 'string', 'required' => true],
                'required' => ['type' => 'boolean'],
                'data-source' => ['type' => 'array', 'required' => true],
            ],
        ],
        'ChipsSelector' => [
            'group' => 'Inputs', 'label' => 'Chips', 'icon' => 'bi-grid-3x3-gap',
            'props' => [
                'name' => ['type' => 'string', 'required' => true],
                'label' => ['type' => 'string', 'required' => true],
                'required' => ['type' => 'boolean'],
                'data-source' => ['type' => 'array', 'required' => true],
                'max-selected-items' => ['type' => 'number'],
            ],
        ],
        'DatePicker' => [
            'group' => 'Inputs', 'label' => 'Date', 'icon' => 'bi-calendar-date',
            'props' => [
                'name' => ['type' => 'string', 'required' => true],
                'label' => ['type' => 'string', 'required' => true],
                'required' => ['type' => 'boolean'],
                'min-date' => ['type' => 'string'],
                'max-date' => ['type' => 'string'],
            ],
        ],
        'CalendarPicker' => [
            'group' => 'Inputs', 'label' => 'Calendar', 'icon' => 'bi-calendar3',
            'props' => [
                'name' => ['type' => 'string', 'required' => true],
                'label' => ['type' => 'string', 'required' => true],
                'mode' => ['type' => 'enum', 'values' => ['single', 'range']],
                'required' => ['type' => 'boolean'],
            ],
        ],
        'OptIn' => [
            'group' => 'Inputs', 'label' => 'Opt-in', 'icon' => 'bi-check2-square',
            'props' => [
                'name' => ['type' => 'string', 'required' => true],
                'label' => ['type' => 'string', 'required' => true],
                'required' => ['type' => 'boolean'],
            ],
        ],
        'PhotoPicker' => [
            'group' => 'Media', 'label' => 'Photo picker', 'icon' => 'bi-camera',
            'props' => [
                'name' => ['type' => 'string', 'required' => true],
                'label' => ['type' => 'string', 'required' => true],
                'description' => ['type' => 'string'],
                'photo-source' => ['type' => 'enum', 'values' => ['camera_gallery', 'camera', 'gallery']],
                'max-file-size-kb' => ['type' => 'number'],
                'min-uploaded-photos' => ['type' => 'number'],
                'max-uploaded-photos' => ['type' => 'number'],
            ],
        ],
        'DocumentPicker' => [
            'group' => 'Media', 'label' => 'Document picker', 'icon' => 'bi-file-earmark',
            'props' => [
                'name' => ['type' => 'string', 'required' => true],
                'label' => ['type' => 'string', 'required' => true],
                'description' => ['type' => 'string'],
                'max-file-size-kb' => ['type' => 'number'],
                'min-uploaded-documents' => ['type' => 'number'],
                'max-uploaded-documents' => ['type' => 'number'],
                'allowed-mime-types' => ['type' => 'array'],
            ],
        ],
        'NavigationList' => [
            'group' => 'Actions', 'label' => 'Navigation list', 'icon' => 'bi-list-ul',
            'props' => [
                'name' => ['type' => 'string', 'required' => true],
                'list-items' => ['type' => 'array', 'required' => true],
            ],
        ],
        'If' => [
            'group' => 'Logic', 'label' => 'If condition', 'icon' => 'bi-diagram-2',
            'props' => [
                'condition' => ['type' => 'string', 'required' => true],
                'then' => ['type' => 'array', 'required' => true],
                'else' => ['type' => 'array'],
            ],
        ],
        'Switch' => [
            'group' => 'Logic', 'label' => 'Switch', 'icon' => 'bi-shuffle',
            'props' => [
                'value' => ['type' => 'string', 'required' => true],
                'cases' => ['type' => 'object', 'required' => true],
            ],
        ],
        'Footer' => [
            'group' => 'Actions', 'label' => 'Footer button', 'icon' => 'bi-box-arrow-in-right',
            'props' => [
                'label' => ['type' => 'string', 'required' => true, 'max' => 35],
                'on-click-action' => ['type' => 'object', 'required' => true],
            ],
        ],
        'Form' => [
            'group' => 'Actions', 'label' => 'Form', 'icon' => 'bi-ui-checks-grid',
            'props' => [
                'name' => ['type' => 'string', 'required' => true],
                'children' => ['type' => 'array', 'required' => true],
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
        // Chat opener only (NOT a Flow screen). Meta requires this CTA card before screens open.
        'send_message' => [
            'header_type'           => 'none', // none|text|image|video|document
            'header'                => '',
            'header_media_url'      => '',
            'header_media_filename' => '',
            'body'                  => '',
            'footer'                => '',
            'cta'                   => 'Open',
            'omit_header'           => true,
            'omit_footer'           => true,
        ],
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
 * Resolve ${data.key} placeholders in entry-message copy.
 *
 * @param array<string,string> $data
 */
function sk_wa_flow_studio_resolve_template(string $text, array $data): string {
    return (string)preg_replace_callback('/\$\{data\.([a-zA-Z0-9_]+)\}/', static function ($m) use ($data) {
        $k = $m[1];
        if (array_key_exists($k, $data) && trim((string)$data[$k]) !== '') {
            return (string)$data[$k];
        }
        return '';
    }, $text) ?? $text;
}

/**
 * Normalize a stored entry-media path/URL to an absolute https/http URL Meta can fetch.
 */
function sk_wa_flow_studio_entry_media_abs_url(string $url): string {
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $url)) {
        return $url;
    }
    if ($url[0] === '/') {
        return rtrim(base_url(), '/') . $url;
    }
    return base_url(ltrim($url, '/'));
}

/**
 * Chat CTA card only — NOT a Flow screen.
 * Meta Cloud API requires this interactive message; tapping CTA opens screens[].
 * Header may be none|text|image|video|document (interactive Flow message).
 *
 * @param array<string,mixed> $flowRow
 * @param array<string,string> $payloadData
 * @return array<string,mixed>
 */
function sk_wa_flow_studio_entry_message(array $flowRow, array $payloadData = []): array {
    $builder = json_decode((string)($flowRow['builder_json'] ?? ''), true);
    if (!is_array($builder)) {
        $builder = [];
    }
    $cfg = is_array($builder['send_message'] ?? null) ? $builder['send_message'] : [];
    $screens = is_array($builder['screens'] ?? null) ? $builder['screens'] : [];
    $first = is_array($screens[0] ?? null) ? $screens[0] : [];

    $headerType = strtolower(trim((string)($cfg['header_type'] ?? '')));
    if (!in_array($headerType, ['none', 'text', 'image', 'video', 'document'], true)) {
        // Legacy drafts only had text header / omit flags.
        if (trim((string)($cfg['header_media_url'] ?? '')) !== '') {
            $ext = strtolower(pathinfo(parse_url((string)$cfg['header_media_url'], PHP_URL_PATH) ?: (string)$cfg['header_media_url'], PATHINFO_EXTENSION));
            if (in_array($ext, ['mp4', '3gp', 'mov', 'webm'], true)) {
                $headerType = 'video';
            } elseif ($ext === 'pdf') {
                $headerType = 'document';
            } else {
                $headerType = 'image';
            }
        } elseif (!empty($cfg['omit_header']) || trim((string)($cfg['header'] ?? '')) === '') {
            $headerType = 'none';
        } else {
            $headerType = 'text';
        }
    }

    $omitFooter = array_key_exists('omit_footer', $cfg) ? !empty($cfg['omit_footer']) : true;
    $headerText = $headerType === 'text' ? trim((string)($cfg['header'] ?? '')) : '';
    $mediaUrl = in_array($headerType, ['image', 'video', 'document'], true)
        ? trim((string)($cfg['header_media_url'] ?? ''))
        : '';
    $mediaFilename = trim((string)($cfg['header_media_filename'] ?? ''));
    $body = trim((string)($cfg['body'] ?? ''));
    $footer = $omitFooter ? '' : trim((string)($cfg['footer'] ?? ''));
    $cta = trim((string)($cfg['cta'] ?? ''));

    if ($cta === '') {
        $cta = 'Open';
    }

    $headerText = $headerText !== '' ? sk_wa_flow_studio_resolve_template($headerText, $payloadData) : '';
    $body = sk_wa_flow_studio_resolve_template($body, $payloadData);
    $footer = $footer !== '' ? sk_wa_flow_studio_resolve_template($footer, $payloadData) : '';
    $cta = sk_wa_flow_studio_resolve_template($cta, $payloadData);

    $headerText = trim(preg_replace('/\s+/', ' ', $headerText) ?? $headerText);
    // Preserve intentional newlines in body (WhatsApp markdown / line breaks).
    $body = trim(preg_replace("/[ \t]+/u", ' ', $body) ?? $body);
    $footer = trim(preg_replace('/\s+/', ' ', $footer) ?? $footer);
    $cta = trim(preg_replace('/\s+/', ' ', $cta) ?? $cta);

    if ($cta === '') {
        $cta = 'Open';
    }
    if ($omitFooter) {
        $footer = '';
    }
    if ($headerType === 'text' && $headerText === '') {
        $headerType = 'none';
    }
    if (in_array($headerType, ['image', 'video', 'document'], true) && $mediaUrl === '') {
        $headerType = 'none';
    }

    $cut = static function (string $s, int $max): string {
        if ($s === '') {
            return '';
        }
        if (function_exists('mb_substr')) {
            return (string)mb_substr($s, 0, $max);
        }
        return substr($s, 0, $max);
    };

    $screen = trim((string)($first['id'] ?? 'START')) ?: 'START';
    if (function_exists('sk_wa_flow_studio_send_preview')) {
        $preview = sk_wa_flow_studio_send_preview($flowRow);
        if (!empty($preview['screen'])) {
            $screen = trim((string)$preview['screen']);
        }
    }

    $absMedia = sk_wa_flow_studio_entry_media_abs_url($mediaUrl);

    return [
        'header_type'           => $headerType,
        'header'                => $cut($headerText, 60),
        'header_media_url'      => $absMedia,
        'header_media_filename' => $cut($mediaFilename !== '' ? $mediaFilename : basename(parse_url($absMedia, PHP_URL_PATH) ?: $absMedia), 240),
        'body'                  => $cut($body, 1024),
        'footer'                => $cut($footer, 60),
        'cta'                   => $cut($cta, 30),
        'screen'                => $screen,
        'omit_header'           => $headerType === 'none',
        'omit_footer'           => $footer === '',
    ];
}

/**
 * Build Meta interactive.header object for a Flow first message.
 *
 * @param array<string,mixed> $entry from sk_wa_flow_studio_entry_message()
 * @return array<string,mixed>|null
 */
function sk_wa_flow_studio_entry_header_payload(array $entry): ?array {
    $type = strtolower((string)($entry['header_type'] ?? 'none'));
    if ($type === 'text') {
        $text = trim((string)($entry['header'] ?? ''));
        return $text !== '' ? ['type' => 'text', 'text' => $text] : null;
    }
    $url = trim((string)($entry['header_media_url'] ?? ''));
    if ($url === '' || !preg_match('#^https?://#i', $url)) {
        return null;
    }
    if ($type === 'image') {
        return ['type' => 'image', 'image' => ['link' => $url]];
    }
    if ($type === 'video') {
        return ['type' => 'video', 'video' => ['link' => $url]];
    }
    if ($type === 'document') {
        $doc = ['link' => $url];
        $fn = trim((string)($entry['header_media_filename'] ?? ''));
        if ($fn !== '') {
            $doc['filename'] = $fn;
        }
        return ['type' => 'document', 'document' => $doc];
    }
    return null;
}

/**
 * Meta Flow screen ids: letters + underscores only (no digits). e.g. START, DETAILS, SCREEN_B.
 */
function sk_wa_flow_studio_sanitize_screen_id(string $id, string $fallback = 'SCREEN'): string {
    $id = strtoupper(trim($id));
    // Map common digit suffixes before stripping: SCREEN_2 → SCREEN_B
    static $digitLetter = [
        '0' => 'ZERO', '1' => 'A', '2' => 'B', '3' => 'C', '4' => 'D',
        '5' => 'E', '6' => 'F', '7' => 'G', '8' => 'H', '9' => 'I',
    ];
    $id = preg_replace_callback('/([0-9])/', static function ($m) use ($digitLetter) {
        return $digitLetter[$m[1]] ?? 'X';
    }, $id) ?? $id;
    $id = preg_replace('/[^A-Z_]/', '_', $id) ?? '';
    $id = preg_replace('/_+/', '_', $id) ?? '';
    $id = trim($id, '_');
    if ($id === '') {
        $id = preg_replace('/[^A-Z_]/', '_', strtoupper($fallback)) ?: 'SCREEN';
        $id = trim($id, '_') ?: 'SCREEN';
    }
    return $id;
}

/**
 * Rewrite invalid screen ids (digits etc.) across screens, routing_model, and navigate targets.
 *
 * @param array<string,mixed> $builder
 * @return array<string,mixed>
 */
function sk_wa_flow_studio_normalize_screen_ids(array $builder): array {
    $screens = $builder['screens'] ?? [];
    if (!is_array($screens)) {
        return $builder;
    }
    $map = [];
    $used = [];
    $letters = range('A', 'Z');
    foreach ($screens as $si => $screen) {
        if (!is_array($screen)) {
            continue;
        }
        $old = trim((string)($screen['id'] ?? ''));
        $base = sk_wa_flow_studio_sanitize_screen_id($old !== '' ? $old : ('SCREEN_' . ($letters[$si] ?? 'X')));
        $next = $base;
        $n = 0;
        while (isset($used[$next])) {
            $suffix = $letters[$n] ?? ('X' . $n);
            $next = sk_wa_flow_studio_sanitize_screen_id($base . '_' . $suffix);
            $n++;
        }
        $used[$next] = true;
        if ($old !== '') {
            $map[$old] = $next;
        }
        $screens[$si]['id'] = $next;
    }
    // Navigate / routing references
    foreach ($screens as $si => $screen) {
        if (!is_array($screen)) {
            continue;
        }
        $children = $screen['layout']['children'] ?? null;
        if (!is_array($children)) {
            continue;
        }
        $walk = static function (&$nodes) use (&$walk, $map): void {
            if (!is_array($nodes)) {
                return;
            }
            foreach ($nodes as &$c) {
                if (!is_array($c)) {
                    continue;
                }
                if (!empty($c['on-click-action']['next']['name'])) {
                    $t = (string)$c['on-click-action']['next']['name'];
                    if (isset($map[$t])) {
                        $c['on-click-action']['next']['name'] = $map[$t];
                    }
                }
                if (!empty($c['children']) && is_array($c['children'])) {
                    $walk($c['children']);
                }
            }
            unset($c);
        };
        $walk($children);
        $screens[$si]['layout']['children'] = $children;
    }
    $rm = is_array($builder['routing_model'] ?? null) ? $builder['routing_model'] : [];
    $newRm = [];
    foreach ($rm as $from => $tos) {
        $fromN = $map[$from] ?? sk_wa_flow_studio_sanitize_screen_id((string)$from);
        $list = [];
        foreach ((array)$tos as $to) {
            $to = (string)$to;
            $list[] = $map[$to] ?? sk_wa_flow_studio_sanitize_screen_id($to);
        }
        $newRm[$fromN] = array_values(array_unique($list));
    }
    foreach ($screens as $screen) {
        if (!is_array($screen)) {
            continue;
        }
        $sid = (string)($screen['id'] ?? '');
        if ($sid !== '' && !isset($newRm[$sid])) {
            $newRm[$sid] = [];
        }
    }
    $builder['screens'] = array_values($screens);
    $builder['routing_model'] = $newRm;
    return $builder;
}

/**
 * Ensure Meta connectivity rules:
 * - every screen is reachable via routing_model from the first screen
 * - on-click-action "complete" only on terminal screens
 *
 * @param array<string,mixed> $builder
 * @return array<string,mixed>
 */
function sk_wa_flow_studio_normalize_connectivity(array $builder): array {
    $screens = $builder['screens'] ?? [];
    if (!is_array($screens) || count($screens) < 1) {
        return $builder;
    }

    $hasComplete = static function (array $nodes) use (&$hasComplete): bool {
        foreach ($nodes as $c) {
            if (!is_array($c)) {
                continue;
            }
            $name = (string)($c['on-click-action']['name'] ?? '');
            if ($name === 'complete') {
                return true;
            }
            if (!empty($c['children']) && is_array($c['children']) && $hasComplete($c['children'])) {
                return true;
            }
        }
        return false;
    };

    $rewriteActions = static function (array &$nodes, ?string $navigateTo, bool $allowComplete) use (&$rewriteActions): void {
        foreach ($nodes as &$c) {
            if (!is_array($c)) {
                continue;
            }
            $actName = (string)($c['on-click-action']['name'] ?? '');
            if ($actName === 'complete' && !$allowComplete) {
                if ($navigateTo !== null && $navigateTo !== '') {
                    $c['on-click-action'] = [
                        'name'    => 'navigate',
                        'next'    => ['type' => 'screen', 'name' => $navigateTo],
                        'payload' => new stdClass(),
                    ];
                }
            }
            if (!empty($c['children']) && is_array($c['children'])) {
                $rewriteActions($c['children'], $navigateTo, $allowComplete);
            }
        }
        unset($c);
    };

    $ids = [];
    foreach ($screens as $si => $screen) {
        if (!is_array($screen)) {
            continue;
        }
        $ids[] = (string)($screen['id'] ?? '');
    }
    $ids = array_values(array_filter($ids, static function ($id) {
        return $id !== '';
    }));
    $lastId = $ids ? $ids[count($ids) - 1] : '';

    foreach ($screens as $si => $screen) {
        if (!is_array($screen)) {
            continue;
        }
        $sid = (string)($screen['id'] ?? '');
        $children = $screen['layout']['children'] ?? [];
        if (!is_array($children)) {
            $children = [];
        }
        $isLast = ($sid !== '' && $sid === $lastId);
        $nextId = null;
        if (!$isLast) {
            foreach ($ids as $i => $id) {
                if ($id === $sid && isset($ids[$i + 1])) {
                    $nextId = $ids[$i + 1];
                    break;
                }
            }
        }
        // Non-last screens must not end with complete — navigate to next.
        if (!$isLast && $nextId !== null) {
            $rewriteActions($children, $nextId, false);
            $screens[$si]['terminal'] = false;
            unset($screens[$si]['success']);
        } else {
            // Last screen: complete is allowed → force terminal.
            if ($hasComplete($children) || !empty($screen['terminal'])) {
                $screens[$si]['terminal'] = true;
                $screens[$si]['success'] = true;
            }
        }
        $screens[$si]['layout']['children'] = $children;
    }

    // Rebuild routing_model from navigate actions + linear fallback so Meta sees all screens connected.
    $rm = [];
    foreach ($ids as $id) {
        $rm[$id] = [];
    }
    foreach ($screens as $screen) {
        if (!is_array($screen)) {
            continue;
        }
        $sid = (string)($screen['id'] ?? '');
        if ($sid === '' || !isset($rm[$sid])) {
            continue;
        }
        $stack = $screen['layout']['children'] ?? [];
        if (!is_array($stack)) {
            $stack = [];
        }
        while ($stack) {
            $c = array_shift($stack);
            if (!is_array($c)) {
                continue;
            }
            if ((string)($c['on-click-action']['name'] ?? '') === 'navigate') {
                $to = trim((string)($c['on-click-action']['next']['name'] ?? ''));
                if ($to !== '' && isset($rm[$to]) && !in_array($to, $rm[$sid], true)) {
                    $rm[$sid][] = $to;
                }
            }
            if (!empty($c['children']) && is_array($c['children'])) {
                foreach ($c['children'] as $inner) {
                    $stack[] = $inner;
                }
            }
        }
    }
    // Linear chain fallback for any still-disconnected screen.
    for ($i = 0; $i < count($ids) - 1; $i++) {
        $from = $ids[$i];
        $to = $ids[$i + 1];
        if (!in_array($to, $rm[$from], true)) {
            $rm[$from][] = $to;
        }
    }

    $builder['screens'] = array_values($screens);
    $builder['routing_model'] = $rm;
    return $builder;
}

/**
 * Collect ${data.key} references from a layout tree.
 *
 * @param mixed $nodes
 * @return list<string>
 */
function sk_wa_flow_studio_collect_data_refs($nodes): array {
    $keys = [];
    $stack = is_array($nodes) ? $nodes : [];
    while ($stack) {
        $c = array_shift($stack);
        if (!is_array($c)) {
            continue;
        }
        foreach (['text', 'label', 'caption', 'url'] as $prop) {
            $t = (string)($c[$prop] ?? '');
            if ($t !== '' && preg_match_all('/\$\{data\.([a-zA-Z0-9_]+)\}/', $t, $m)) {
                foreach ($m[1] as $k) {
                    $keys[$k] = true;
                }
            }
        }
        $url = (string)($c['on-click-action']['url'] ?? '');
        if ($url !== '' && preg_match_all('/\$\{data\.([a-zA-Z0-9_]+)\}/', $url, $m2)) {
            foreach ($m2[1] as $k) {
                $keys[$k] = true;
            }
        }
        if (!empty($c['children']) && is_array($c['children'])) {
            foreach ($c['children'] as $inner) {
                $stack[] = $inner;
            }
        }
    }
    return array_keys($keys);
}

/**
 * Register every ${data.*} used in screen text into that screen's data model
 * so Meta can substitute values from flow_action_payload (fixes literal Hai ${data.customer_name}).
 *
 * @param array<string,mixed> $builder
 * @return array<string,mixed>
 */
function sk_wa_flow_studio_ensure_data_model_refs(array $builder): array {
    $screens = $builder['screens'] ?? [];
    if (!is_array($screens)) {
        return $builder;
    }
    $examples = [
        'customer_name' => 'Priya Sharma',
        'client_name'   => 'Priya Sharma',
        'name'          => 'Priya Sharma',
        'first_name'    => 'Priya',
        'customer_phone'=> '9876543210',
        'phone'         => '9876543210',
        'customer_email'=> 'priya@example.com',
        'email'         => 'priya@example.com',
        'shop_name'     => 'Webpulls',
        'site_name'     => 'Webpulls',
        'company_name'  => 'ABC Traders',
        'address_line1' => '12 MG Road',
        'city'          => 'Chennai',
        'state'         => 'Tamil Nadu',
        'pincode'       => '600001',
        'full_address'  => '12 MG Road, Chennai',
        'order_number'  => 'ORD-1001',
        'order_total'   => '1,299.00',
        'order_status'  => 'delivered',
        'start_date'    => '01-01-2026',
        'end_date'      => '07-01-2026',
        'pdf_url'       => 'https://example.com/report.pdf',
        'pdf_label'     => 'Weekly SEO Report.pdf',
        'website'       => 'https://example.com',
    ];
    foreach (sk_wa_flow_studio_customer_fields() as $ck => $meta) {
        if (!isset($examples[$ck]) && !empty($meta['example'])) {
            $examples[$ck] = (string)$meta['example'];
        }
    }
    foreach ($screens as $si => $screen) {
        if (!is_array($screen)) {
            continue;
        }
        $data = $screen['data'] ?? [];
        if ($data instanceof stdClass) {
            $data = (array)$data;
        }
        if (!is_array($data)) {
            $data = [];
        }
        $refs = sk_wa_flow_studio_collect_data_refs($screen['layout']['children'] ?? []);
        foreach ($refs as $key) {
            if ($key === '' || isset($data[$key])) {
                continue;
            }
            $data[$key] = [
                'type'         => 'string',
                '__example__'  => $examples[$key] ?? $key,
            ];
        }
        // Keep object form when empty for Meta
        $screens[$si]['data'] = $data === [] ? new stdClass() : $data;
    }
    $builder['screens'] = $screens;
    return $builder;
}

/**
 * @param array<string,mixed> $builder
 * @return array{ok:bool,json:array,errors:array<int,string>}
 */
function sk_wa_flow_studio_generate_json(array $builder): array {
    $errors = [];
    $builder = sk_wa_flow_studio_normalize_screen_ids($builder);
    $builder = sk_wa_flow_studio_normalize_connectivity($builder);
    $builder = sk_wa_flow_studio_ensure_data_model_refs($builder);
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
        } elseif (!preg_match('/^[A-Za-z_]+$/', $sid)) {
            $errors[] = 'Screen id "' . $sid . '" must be letters and underscores only (Meta rejects digits).';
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
            if ($type === 'If') {
                foreach (['then', 'else'] as $branch) {
                    if (!empty($child[$branch]) && is_array($child[$branch])) {
                        foreach ($child[$branch] as $fi => $inner) {
                            $stack[] = [$inner, $ci . '.' . $branch . $fi];
                        }
                    }
                }
            }
            if ($type === 'Switch' && !empty($child['cases']) && is_array($child['cases'])) {
                foreach ($child['cases'] as $caseKey => $caseKids) {
                    if (!is_array($caseKids)) {
                        continue;
                    }
                    foreach ($caseKids as $fi => $inner) {
                        $stack[] = [$inner, $ci . '.case.' . $caseKey . '.' . $fi];
                    }
                }
            }
            if ($type === 'NavigationList') {
                $items = $child['list-items'] ?? [];
                if (!is_array($items) || count($items) < 1) {
                    $errors[] = 'Screen ' . $sid . ' NavigationList needs at least one list item.';
                }
            }
            if ($type === 'If' && trim((string)($child['condition'] ?? '')) === '') {
                $errors[] = 'Screen ' . $sid . ' If component needs a condition.';
            }
            if ($type === 'Switch' && trim((string)($child['value'] ?? '')) === '') {
                $errors[] = 'Screen ' . $sid . ' Switch component needs a value expression.';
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
        'client_name'    => ['label' => 'Client name', 'example' => 'Priya Sharma', 'source' => 'users', 'column' => 'name', 'group' => 'Customer'],
        'name'           => ['label' => 'Name', 'example' => 'Priya Sharma', 'source' => 'users', 'column' => 'name', 'group' => 'Customer'],
        'first_name'     => ['label' => 'First name', 'example' => 'Priya', 'source' => 'users', 'column' => 'name', 'group' => 'Customer'],
        'customer_phone' => ['label' => 'Phone', 'example' => '9876543210', 'source' => 'users', 'column' => 'phone', 'group' => 'Customer'],
        'phone'          => ['label' => 'Phone (alias)', 'example' => '9876543210', 'source' => 'users', 'column' => 'phone', 'group' => 'Customer'],
        'customer_email' => ['label' => 'Email', 'example' => 'priya@example.com', 'source' => 'users', 'column' => 'email', 'group' => 'Customer'],
        'email'          => ['label' => 'Email (alias)', 'example' => 'priya@example.com', 'source' => 'users', 'column' => 'email', 'group' => 'Customer'],
        'shop_name'      => ['label' => 'Shop name', 'example' => 'Webpulls', 'source' => 'settings', 'column' => 'site_name', 'group' => 'Shop'],
        'site_name'      => ['label' => 'Site name', 'example' => 'Webpulls', 'source' => 'settings', 'column' => 'site_name', 'group' => 'Shop'],
        'company_name'   => ['label' => 'Company', 'example' => 'ABC Traders', 'source' => 'address', 'column' => 'company_name', 'group' => 'Address'],
        'address_line1'  => ['label' => 'Address line 1', 'example' => '12 MG Road', 'source' => 'address', 'column' => 'line1', 'group' => 'Address'],
        'address_line2'  => ['label' => 'Address line 2', 'example' => 'Near City Mall', 'source' => 'address', 'column' => 'line2', 'group' => 'Address'],
        'city'           => ['label' => 'City', 'example' => 'Chennai', 'source' => 'address', 'column' => 'city', 'group' => 'Address'],
        'state'          => ['label' => 'State', 'example' => 'Tamil Nadu', 'source' => 'address', 'column' => 'state', 'group' => 'Address'],
        'pincode'        => ['label' => 'PIN code', 'example' => '600001', 'source' => 'address', 'column' => 'pincode', 'group' => 'Address'],
        'country'        => ['label' => 'Country', 'example' => 'India', 'source' => 'address', 'column' => 'country', 'group' => 'Address'],
        'full_address'   => ['label' => 'Full address', 'example' => '12 MG Road, Chennai', 'source' => 'address', 'column' => 'line1', 'group' => 'Address'],
        'order_number'   => ['label' => 'Last order #', 'example' => 'ORD-1001', 'source' => 'orders', 'column' => 'order_number', 'group' => 'Orders'],
        'order_total'    => ['label' => 'Last order total', 'example' => '1,299.00', 'source' => 'orders', 'column' => 'total', 'group' => 'Orders'],
        'order_status'   => ['label' => 'Last order status', 'example' => 'delivered', 'source' => 'orders', 'column' => 'status', 'group' => 'Orders'],
    ];
}

/**
 * Flow / campaign keys filled from the customer table (never asked on campaign form).
 *
 * @return list<string>
 */
function sk_wa_flow_campaign_from_customer_keys(): array {
    return [
        'client_name', 'name', 'customer_name', 'first_name', 'last_name',
        'email', 'customer_email', 'phone', 'customer_phone',
        'shop_name', 'site_name', 'company', 'company_name',
        'address_line1', 'address_line2', 'city', 'state', 'pincode', 'country', 'full_address',
        'last_order_number', 'last_order_total', 'last_order_status',
        'order_number', 'order_status', 'order_total',
    ];
}

/**
 * Keys that are always campaign-wide (including PDF — never from customer).
 *
 * @return list<string>
 */
function sk_wa_flow_campaign_wide_keys(): array {
    return [
        'start_date', 'end_date', 'report_title', 'custom_1', 'custom_2',
        'website', 'tagline', 'organic_traffic', 'keywords_ranked', 'conversions', 'report_summary',
        'pdf_url', 'pdf_label',
    ];
}

/**
 * Classify a Flow data key: from_customer | campaign_wide | pdf.
 */
function sk_wa_flow_campaign_field_source(string $key): string {
    $key = strtolower(trim($key));
    if ($key === 'pdf_url' || $key === 'pdf_label') {
        return 'pdf';
    }
    if (in_array($key, sk_wa_flow_campaign_from_customer_keys(), true)) {
        return 'from_customer';
    }
    return 'campaign_wide';
}

/**
 * Resolve Flow payload values from a customer (users + primary address).
 *
 * @param array<string,mixed> $user
 * @param array<string,mixed> $address
 * @return array<string,string>
 */
function sk_wa_flow_studio_customer_payload(array $user, array $address = [], array $settings = [], array $order = []): array {
    $map = sk_wa_flow_studio_customer_fields();
    $out = [];
    foreach ($map as $flowKey => $meta) {
        $col = (string)($meta['column'] ?? '');
        $src = (string)($meta['source'] ?? 'users');
        if ($src === 'users') {
            $out[$flowKey] = trim((string)($user[$col] ?? ''));
        } elseif ($src === 'settings') {
            $out[$flowKey] = trim((string)($settings[$col] ?? $settings['shop_name'] ?? ''));
        } elseif ($src === 'orders') {
            $out[$flowKey] = trim((string)($order[$col] ?? $order['last_' . $col] ?? ''));
        } else {
            $out[$flowKey] = trim((string)($address[$col] ?? ''));
        }
    }
    // Aliases used by SEO / common Flows
    $displayName = trim((string)($out['customer_name'] ?? $out['client_name'] ?? $out['name'] ?? $user['name'] ?? ''));
    if ($displayName !== '') {
        $out['customer_name'] = $displayName;
        $out['client_name'] = $displayName;
        $out['name'] = $displayName;
        $parts = preg_split('/\s+/', $displayName, 2);
        $out['first_name'] = (string)($parts[0] ?? $displayName);
    }
    if (!empty($out['customer_phone'])) {
        $out['phone'] = $out['customer_phone'];
    }
    if (!empty($out['customer_email'])) {
        $out['email'] = $out['customer_email'];
    }
    if (!empty($out['company_name'])) {
        $out['company'] = $out['company_name'];
    }
    if (!empty($out['shop_name']) && empty($out['site_name'])) {
        $out['site_name'] = $out['shop_name'];
    }
    if (empty($out['full_address'])) {
        $bits = array_filter([
            trim((string)($out['address_line1'] ?? '')),
            trim((string)($out['address_line2'] ?? '')),
            trim((string)($out['city'] ?? '')),
            trim((string)($out['state'] ?? '')),
            trim((string)($out['pincode'] ?? '')),
        ]);
        if ($bits) {
            $out['full_address'] = implode(', ', $bits);
        }
    }
    if (!empty($out['order_number']) && empty($out['last_order_number'])) {
        $out['last_order_number'] = $out['order_number'];
    }
    if (!empty($out['order_total']) && empty($out['last_order_total'])) {
        $out['last_order_total'] = $out['order_total'];
    }
    if (!empty($out['order_status']) && empty($out['last_order_status'])) {
        $out['last_order_status'] = $out['order_status'];
    }
    return $out;
}

/**
 * Resolve per-recipient Flow payload: customer table + campaign-wide overrides.
 * PDF / dates / metrics come from $overrides (or CSV row), never invent customer PDF.
 *
 * @param array<string,mixed> $flowRow
 * @param array<string,mixed> $user
 * @param array<string,string> $overrides
 * @param array<string,mixed>|null $settings
 * @return array<string,string>
 */
function sk_wa_flow_campaign_resolve_payload(array $flowRow, array $user, array $overrides = [], ?array $settings = null): array {
    $CI =& get_instance();
    $CI->load->helper(['sk_whatsapp_cloud', 'sk_wa_seo_report_flow']);
    if ($settings === null && isset($CI->Sk_Admin_model)) {
        $settings = $CI->Sk_Admin_model->get_settings();
    }
    $settings = is_array($settings) ? $settings : [];

    $preview = sk_wa_flow_studio_send_preview($flowRow);
    $fields = is_array($preview['fields'] ?? null) ? $preview['fields'] : [];

    $cloudCtx = sk_wa_cloud_load_customer_context($user, $settings);
    $address = [];
    $userId = (int)($user['id'] ?? 0);
    if ($userId > 0 && $CI->db->table_exists('addresses')) {
        $address = $CI->db->where('user_id', $userId)
            ->order_by('is_default', 'DESC')
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('addresses')
            ->row_array() ?: [];
    }
    $orderCtx = [];
    foreach (['order_number', 'order_total', 'order_status', 'last_order_number', 'last_order_total', 'last_order_status'] as $ok) {
        if (isset($cloudCtx[$ok]) && (string)$cloudCtx[$ok] !== '') {
            $orderCtx[$ok] = $cloudCtx[$ok];
            if (strpos($ok, 'last_') === 0) {
                $orderCtx[substr($ok, 5)] = $cloudCtx[$ok];
            }
        }
    }
    $flowCust = sk_wa_flow_studio_customer_payload(
        $user,
        is_array($address) ? $address : [],
        $settings,
        $orderCtx
    );
    $merged = array_merge($cloudCtx, $flowCust);
    // Keep name aliases in sync so ${data.customer_name} / client_name / name all resolve.
    $displayName = trim((string)($merged['customer_name'] ?? $merged['client_name'] ?? $merged['name'] ?? $user['name'] ?? ''));
    if ($displayName !== '') {
        $merged['customer_name'] = $displayName;
        $merged['client_name'] = $displayName;
        $merged['name'] = $displayName;
    }

    // Honor editor customer_field_map: flowKey → customer column source
    $builder = json_decode((string)($flowRow['builder_json'] ?? ''), true);
    $fieldMap = is_array($builder['customer_field_map'] ?? null) ? $builder['customer_field_map'] : [];
    foreach ($fieldMap as $flowKey => $meta) {
        if (!is_string($flowKey) || $flowKey === '') {
            continue;
        }
        $col = is_array($meta) ? (string)($meta['column'] ?? '') : '';
        $src = is_array($meta) ? (string)($meta['source'] ?? 'users') : 'users';
        if ($col === '') {
            continue;
        }
        if ($src === 'users') {
            $val = trim((string)($user[$col] ?? $merged[$col] ?? $merged[$flowKey] ?? ''));
        } elseif ($src === 'settings') {
            $val = trim((string)($settings[$col] ?? $settings['shop_name'] ?? $merged[$flowKey] ?? ''));
        } elseif ($src === 'orders') {
            $val = trim((string)($orderCtx[$col] ?? $orderCtx['last_' . $col] ?? $merged[$flowKey] ?? ''));
        } else {
            $val = trim((string)($address[$col] ?? $merged[$flowKey] ?? ''));
        }
        if ($val !== '') {
            $merged[$flowKey] = $val;
        }
    }

    $out = [];
    foreach ($fields as $key => $meta) {
        if (!is_string($key) || $key === '') {
            continue;
        }
        $source = sk_wa_flow_campaign_field_source($key);
        $example = is_array($meta) ? trim((string)($meta['example'] ?? '')) : '';
        if ($source === 'from_customer') {
            $val = trim((string)($merged[$key] ?? ''));
            if ($val === '' && ($key === 'client_name' || $key === 'name' || $key === 'customer_name')) {
                $val = trim((string)($merged['client_name'] ?? $merged['name'] ?? $merged['customer_name'] ?? ''));
            }
            $out[$key] = $val !== '' ? $val : $example;
        } else {
            // campaign_wide / pdf — prefer overrides, else leave empty (or example only for preview)
            $ov = trim((string)($overrides[$key] ?? ''));
            $out[$key] = $ov !== '' ? $ov : '';
        }
    }

    // Apply remaining overrides (extra CSV columns)
    foreach ($overrides as $k => $v) {
        if (!is_string($k) || $k === '') {
            continue;
        }
        $v = trim((string)$v);
        if ($v === '') {
            continue;
        }
        if (sk_wa_flow_campaign_field_source($k) === 'from_customer' && !empty($out[$k])) {
            continue; // customer value wins unless empty
        }
        $out[$k] = $v;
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
        if ($key === 'helper-text' && is_string($v) && trim($v) === '') {
            continue;
        }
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
 * Deprecate a published Meta Flow. Real Graph response only — never faked.
 *
 * @return array{ok:bool,text:string,data?:array}
 */
function sk_wa_flow_studio_meta_deprecate(string $metaFlowId, array $settings, ?int $vendorId = null): array {
    $CI =& get_instance();
    $CI->load->helper('sk_whatsapp_cloud');
    $cfg = sk_wa_cloud_config($settings, $vendorId);
    $token = trim((string)($cfg['access_token'] ?? ''));
    if ($token === '' || $metaFlowId === '') {
        return ['ok' => false, 'text' => 'Missing Meta Flow ID or token.'];
    }
    $res = sk_wa_meta_graph('POST', $metaFlowId . '/deprecate', [], '{}', $token, $settings);
    if (empty($res['ok'])) {
        return [
            'ok' => false,
            'text' => (string)($res['error'] ?? 'Meta deprecate failed.'),
            'data' => is_array($res['data'] ?? null) ? $res['data'] : [],
        ];
    }
    return [
        'ok' => true,
        'text' => 'Deprecate requested on Meta.',
        'data' => is_array($res['data'] ?? null) ? $res['data'] : [],
    ];
}

/**
 * Import Meta Flow JSON into a local builder document.
 *
 * @return array{ok:bool,builder?:array,errors:string[]}
 */
function sk_wa_flow_studio_builder_from_flow_json($raw): array {
    $json = is_array($raw) ? $raw : json_decode((string)$raw, true);
    if (!is_array($json)) {
        return ['ok' => false, 'errors' => ['Flow JSON must be a valid object.']];
    }
    if (empty($json['screens']) || !is_array($json['screens'])) {
        return ['ok' => false, 'errors' => ['Flow JSON must include a screens array.']];
    }
    $builder = [
        'version' => (string)($json['version'] ?? '7.0'),
        'screens' => array_values($json['screens']),
    ];
    if (!empty($json['data_api_version'])) {
        $builder['data_api_version'] = (string)$json['data_api_version'];
    }
    if (!empty($json['routing_model']) && is_array($json['routing_model'])) {
        $builder['routing_model'] = $json['routing_model'];
    }
    $gen = sk_wa_flow_studio_generate_json($builder);
    if (!$gen['ok']) {
        return ['ok' => false, 'errors' => $gen['errors'], 'builder' => $builder];
    }
    return ['ok' => true, 'builder' => $builder, 'errors' => []];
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
