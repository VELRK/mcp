-- Migration: Complete Multi-Tenant Call Centre tables
-- Reversible via: 2026_12_13_000002_drop_call_centre_tables.sql

CREATE TABLE IF NOT EXISTS `vendor_cc_departments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `routing_strategy` ENUM('simultaneous','sequential','round_robin','least_busy') NOT NULL DEFAULT 'round_robin',
  `overflow_number` VARCHAR(32) NULL,
  `max_wait_seconds` INT UNSIGNED NOT NULL DEFAULT 60,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vccd_tenant` (`tenant_id`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vendor_cc_employees` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `department_id` BIGINT UNSIGNED NULL,
  `name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(32) NOT NULL,
  `role` ENUM('agent','supervisor','admin') NOT NULL DEFAULT 'agent',
  `skills_json` TEXT NULL,
  `status` ENUM('available','busy','break','offline') NOT NULL DEFAULT 'available',
  `active_calls_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `max_concurrent_calls` INT UNSIGNED NOT NULL DEFAULT 1,
  `last_routed_at` DATETIME NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vcce_tenant_status` (`tenant_id`, `status`, `is_active`),
  KEY `idx_vcce_dept` (`department_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vendor_cc_call_legs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `call_id` BIGINT UNSIGNED NOT NULL,
  `parent_leg_id` BIGINT UNSIGNED NULL,
  `exotel_leg_sid` VARCHAR(80) NOT NULL,
  `participant_type` ENUM('customer','employee','supervisor','ai','external') NOT NULL DEFAULT 'employee',
  `employee_id` BIGINT UNSIGNED NULL,
  `phone` VARCHAR(32) NOT NULL,
  `leg_type` ENUM('primary','transfer_blind','transfer_attended','conference','monitor_listen','monitor_whisper','monitor_barge') NOT NULL DEFAULT 'primary',
  `status` VARCHAR(40) NOT NULL DEFAULT 'initiated',
  `is_muted` TINYINT(1) NOT NULL DEFAULT 0,
  `is_on_hold` TINYINT(1) NOT NULL DEFAULT 0,
  `started_at` DATETIME NULL,
  `ended_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_vcccl_sid` (`exotel_leg_sid`),
  KEY `idx_vcccl_call` (`call_id`),
  KEY `idx_vcccl_tenant` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vendor_cc_callbacks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `call_id` BIGINT UNSIGNED NULL,
  `customer_phone` VARCHAR(32) NOT NULL,
  `assigned_employee_id` BIGINT UNSIGNED NULL,
  `scheduled_at` DATETIME NOT NULL,
  `retry_count` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `max_retries` TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `status` ENUM('pending','in_progress','completed','failed','cancelled') NOT NULL DEFAULT 'pending',
  `notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vccb_tenant_sched` (`tenant_id`, `status`, `scheduled_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vendor_cc_scripts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `direction` ENUM('inbound','outbound','both') NOT NULL DEFAULT 'both',
  `language` VARCHAR(20) NOT NULL DEFAULT 'tanglish',
  `script_json` MEDIUMTEXT NOT NULL,
  `required_fields_json` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vccs_tenant` (`tenant_id`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vendor_cc_campaigns` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `agent_id` BIGINT UNSIGNED NOT NULL,
  `script_id` BIGINT UNSIGNED NULL,
  `name` VARCHAR(120) NOT NULL,
  `status` ENUM('draft','running','paused','completed') NOT NULL DEFAULT 'draft',
  `total_targets` INT UNSIGNED NOT NULL DEFAULT 0,
  `completed_targets` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vccmp_tenant` (`tenant_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vendor_cc_audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `actor_user_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `action` VARCHAR(80) NOT NULL,
  `target_type` VARCHAR(60) NOT NULL,
  `target_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `meta_json` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vccal_tenant` (`tenant_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
