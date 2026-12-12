-- WhatsApp Flow Studio (Meta Flows) — Shopkart / Talk AI Pilot
-- vendor_id = tenant scope (matches vendor_whatsapp_accounts). Runtime ensure_schema also creates these.

CREATE TABLE IF NOT EXISTS `wa_flows` (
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
  KEY `idx_wa_flows_meta` (`meta_flow_id`),
  KEY `idx_wa_flows_status` (`vendor_id`, `meta_status`),
  KEY `idx_wa_flows_reeng_tpl` (`vendor_id`, `reengagement_template_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `wa_flow_versions` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `wa_flow_media` (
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
  PRIMARY KEY (`id`),
  KEY `idx_wa_flow_media_vendor` (`vendor_id`),
  KEY `idx_wa_flow_media_flow` (`flow_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `wa_flow_submissions` (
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
  KEY `idx_wa_flow_sub_vendor` (`vendor_id`, `created_at`),
  KEY `idx_wa_flow_sub_flow` (`flow_id`),
  KEY `idx_wa_flow_sub_phone` (`contact_phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `wa_flow_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vendor_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `flow_id` INT UNSIGNED NULL,
  `action` VARCHAR(64) NOT NULL,
  `detail` MEDIUMTEXT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_wa_flow_logs` (`flow_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `wa_flow_campaigns` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `wa_flow_campaign_recipients` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
