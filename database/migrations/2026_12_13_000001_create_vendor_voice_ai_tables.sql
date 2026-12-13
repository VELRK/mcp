-- Migration: Create Multi-Tenant AI Voice Agent tables
-- Reversible via: 2026_12_13_000001_drop_vendor_voice_ai_tables.sql

CREATE TABLE IF NOT EXISTS `vendor_voice_agents` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `instructions` TEXT NULL,
  `language` VARCHAR(20) NOT NULL DEFAULT 'tanglish',
  `voice` VARCHAR(40) NOT NULL DEFAULT 'nova',
  `greeting` TEXT NULL,
  `working_hours_json` TEXT NULL,
  `human_transfer_number` VARCHAR(32) NULL,
  `monthly_minute_limit` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vva_tenant_active` (`tenant_id`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vendor_voice_phone_numbers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `agent_id` BIGINT UNSIGNED NOT NULL,
  `exotel_number` VARCHAR(32) NOT NULL,
  `exotel_sid` VARCHAR(64) NULL,
  `label` VARCHAR(100) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_vvpn_exotel_number` (`exotel_number`),
  KEY `idx_vvpn_tenant` (`tenant_id`),
  KEY `idx_vvpn_agent` (`agent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vendor_voice_calls` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `agent_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `phone_number_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `exotel_call_sid` VARCHAR(80) NOT NULL,
  `direction` ENUM('inbound', 'outbound') NOT NULL DEFAULT 'inbound',
  `from_number` VARCHAR(32) NOT NULL,
  `to_number` VARCHAR(32) NOT NULL,
  `status` VARCHAR(40) NOT NULL DEFAULT 'initiated',
  `duration_sec` INT UNSIGNED NOT NULL DEFAULT 0,
  `recording_url` VARCHAR(512) NULL,
  `summary` TEXT NULL,
  `handoff_requested` TINYINT(1) NOT NULL DEFAULT 0,
  `handoff_number` VARCHAR(32) NULL,
  `assigned_user_id` INT UNSIGNED NULL,
  `is_on_hold` TINYINT(1) NOT NULL DEFAULT 0,
  `missed_status` ENUM('none','new','assigned','followed_up') NOT NULL DEFAULT 'none',
  `lead_id` BIGINT UNSIGNED NULL,
  `order_id` BIGINT UNSIGNED NULL,
  `estimated_cost` DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
  `session_state_json` MEDIUMTEXT NULL,
  `started_at` DATETIME NULL,
  `ended_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_vvc_call_sid` (`exotel_call_sid`),
  KEY `idx_vvc_tenant_created` (`tenant_id`, `created_at`),
  KEY `idx_vvc_tenant_status` (`tenant_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vendor_voice_call_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `call_id` BIGINT UNSIGNED NOT NULL,
  `exotel_call_sid` VARCHAR(80) NOT NULL,
  `event_type` VARCHAR(60) NOT NULL,
  `idempotency_key` VARCHAR(128) NOT NULL,
  `payload_json` MEDIUMTEXT NULL,
  `processed` TINYINT(1) NOT NULL DEFAULT 1,
  `retry_count` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `error_message` VARCHAR(500) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_vvce_idempotency` (`idempotency_key`),
  KEY `idx_vvce_call` (`call_id`),
  KEY `idx_vvce_tenant_retry` (`tenant_id`, `processed`, `retry_count`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vendor_voice_transcripts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `call_id` BIGINT UNSIGNED NOT NULL,
  `turn_index` INT UNSIGNED NOT NULL DEFAULT 0,
  `speaker` ENUM('customer', 'assistant', 'system', 'tool') NOT NULL DEFAULT 'customer',
  `language` VARCHAR(20) NULL,
  `content` TEXT NOT NULL,
  `tool_name` VARCHAR(80) NULL,
  `tool_result_json` MEDIUMTEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vvt_call_turn` (`call_id`, `turn_index`),
  KEY `idx_vvt_tenant` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vendor_voice_usage` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `call_id` BIGINT UNSIGNED NOT NULL,
  `usage_date` DATE NOT NULL,
  `telephony_seconds` INT UNSIGNED NOT NULL DEFAULT 0,
  `ai_input_tokens` INT UNSIGNED NOT NULL DEFAULT 0,
  `ai_output_tokens` INT UNSIGNED NOT NULL DEFAULT 0,
  `tts_chars` INT UNSIGNED NOT NULL DEFAULT 0,
  `telephony_cost` DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
  `ai_cost` DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
  `total_cost` DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
  `reconciled` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_vvu_call` (`call_id`),
  KEY `idx_vvu_tenant_date` (`tenant_id`, `usage_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vendor_voice_agent_tools` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `agent_id` BIGINT UNSIGNED NOT NULL,
  `tool_key` VARCHAR(60) NOT NULL,
  `is_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `config_json` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_vvat_agent_tool` (`agent_id`, `tool_key`),
  KEY `idx_vvat_tenant` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
