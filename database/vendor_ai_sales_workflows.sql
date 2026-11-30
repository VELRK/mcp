-- Multi-vendor DB-driven AI sales workflows (industry-neutral).
-- Run once or rely on runtime ensure_schema() in sk_ai_workflow_helper.php.

CREATE TABLE IF NOT EXISTS `vendor_ai_sales_workflows` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vendor_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL DEFAULT 'Default sales flow',
  `industry_template` VARCHAR(40) NOT NULL DEFAULT 'generic',
  `product_label` VARCHAR(40) NOT NULL DEFAULT 'products',
  `welcome_text` VARCHAR(500) NOT NULL DEFAULT '',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `require_confirm_before_pay` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_vendor_wf` (`vendor_id`),
  KEY `idx_vendor_active` (`vendor_id`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `vendor_ai_sales_steps` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `workflow_id` INT UNSIGNED NOT NULL,
  `step_key` VARCHAR(64) NOT NULL,
  `title` VARCHAR(80) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `mandatory` TINYINT(1) NOT NULL DEFAULT 1,
  `prompt_text` TEXT NULL,
  `tool_hint` VARCHAR(120) NULL,
  `config_json` TEXT NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wf_step` (`workflow_id`, `step_key`),
  KEY `idx_wf_sort` (`workflow_id`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `vendor_payment_gateway_accounts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vendor_id` INT UNSIGNED NOT NULL,
  `provider` VARCHAR(24) NOT NULL DEFAULT 'razorpay',
  `mode` VARCHAR(16) NOT NULL DEFAULT 'test',
  `key_id` VARCHAR(128) NULL,
  `key_secret` VARCHAR(255) NULL,
  `webhook_secret` VARCHAR(255) NULL,
  `is_connected` TINYINT(1) NOT NULL DEFAULT 0,
  `use_platform_fallback` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vendor_provider` (`vendor_id`, `provider`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
