-- External template API. Additive only, manually apply to staging, then explicitly enable flags.
-- UTC timestamps. Feature/dispatch default OFF. No seeded keys, consent, messages or runtime DDL.
CREATE TABLE IF NOT EXISTS sk_extwa_integrations (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, vendor_id INT UNSIGNED NOT NULL,
 account_id INT UNSIGNED NOT NULL, phone_number_id VARCHAR(128) NOT NULL, waba_id VARCHAR(128) NOT NULL,
 name VARCHAR(120) NOT NULL, status VARCHAR(16) NOT NULL DEFAULT 'active',
 created_by VARCHAR(80) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
 PRIMARY KEY(id), KEY idx_vendor(vendor_id,status), KEY idx_sender(account_id,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS sk_extwa_credentials (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, integration_id BIGINT UNSIGNED NOT NULL, vendor_id INT UNSIGNED NOT NULL,
 key_prefix CHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 secret_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 expires_at DATETIME NOT NULL, revoked_at DATETIME NULL, created_at DATETIME NOT NULL,
 PRIMARY KEY(id), UNIQUE KEY uq_prefix(key_prefix), KEY idx_credential_scope(vendor_id,integration_id,revoked_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS sk_extwa_template_grants (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, vendor_id INT UNSIGNED NOT NULL, integration_id BIGINT UNSIGNED NOT NULL,
 template_id INT UNSIGNED NOT NULL, schema_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 enabled TINYINT UNSIGNED NOT NULL DEFAULT 1, updated_at DATETIME NOT NULL,
 PRIMARY KEY(id), UNIQUE KEY uq_grant(vendor_id,integration_id,template_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS sk_extwa_contacts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, public_id CHAR(35) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 vendor_id INT UNSIGNED NOT NULL, phone_e164 VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 display_name VARCHAR(160) NULL, user_id INT UNSIGNED NULL, source VARCHAR(24) NOT NULL DEFAULT 'external_api',
 created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
 PRIMARY KEY(id), UNIQUE KEY uq_public_contact(public_id), UNIQUE KEY uq_contact(vendor_id,phone_e164)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS sk_extwa_consents (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, vendor_id INT UNSIGNED NOT NULL, account_id INT UNSIGNED NOT NULL,
 phone_e164 VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, template_id INT UNSIGNED NOT NULL,
 schema_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, evidence_ref VARCHAR(120) NOT NULL,
 method VARCHAR(32) NOT NULL, status VARCHAR(16) NOT NULL,
 granted_at DATETIME NOT NULL, expires_at DATETIME NOT NULL, revoked_at DATETIME NULL,
 attested_by VARCHAR(80) NOT NULL, updated_at DATETIME NOT NULL,
 PRIMARY KEY(id), UNIQUE KEY uq_consent(vendor_id,account_id,phone_e164,template_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS sk_extwa_consent_events (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, vendor_id INT UNSIGNED NOT NULL, consent_id BIGINT UNSIGNED NOT NULL,
 action VARCHAR(16) NOT NULL, evidence_ref VARCHAR(120) NOT NULL, actor VARCHAR(80) NOT NULL,
 created_at DATETIME NOT NULL, PRIMARY KEY(id), KEY idx_consent_audit(vendor_id,consent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS sk_extwa_media (
 id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, vendor_id INT UNSIGNED NOT NULL,
 integration_id BIGINT UNSIGNED NOT NULL, size_bytes INT UNSIGNED NOT NULL,
 sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, cipher MEDIUMTEXT NULL,
 scan_status VARCHAR(16) NOT NULL, expires_at DATETIME NOT NULL,
 claimed_message_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL, created_at DATETIME NOT NULL,
 PRIMARY KEY(id), KEY idx_media_scope(vendor_id,integration_id,expires_at), UNIQUE KEY uq_media_claim(claimed_message_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS sk_extwa_campaigns (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, public_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 vendor_id INT UNSIGNED NOT NULL, integration_id BIGINT UNSIGNED NOT NULL, account_id INT UNSIGNED NOT NULL,
 template_id INT UNSIGNED NOT NULL, template_name VARCHAR(190) NOT NULL, language VARCHAR(16) NOT NULL,
 report_month CHAR(7) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, created_at DATETIME NOT NULL,
 PRIMARY KEY(id), UNIQUE KEY uq_campaign_public(public_id),
 UNIQUE KEY uq_campaign(vendor_id,integration_id,account_id,template_id,language,report_month),
 KEY idx_campaign_scope(vendor_id,integration_id,report_month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS sk_extwa_messages (
 id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, vendor_id INT UNSIGNED NOT NULL,
 integration_id BIGINT UNSIGNED NOT NULL, credential_id BIGINT UNSIGNED NOT NULL, account_id INT UNSIGNED NOT NULL,
 phone_number_id VARCHAR(128) NOT NULL, waba_id VARCHAR(128) NOT NULL,
 contact_id BIGINT UNSIGNED NOT NULL, campaign_id BIGINT UNSIGNED NOT NULL, template_id INT UNSIGNED NOT NULL,
 template_name VARCHAR(190) NOT NULL, language VARCHAR(16) NOT NULL,
 schema_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 idempotency_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 request_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 params_cipher MEDIUMTEXT NULL, media_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
 status VARCHAR(24) NOT NULL DEFAULT 'queued', error_code VARCHAR(40) NULL,
 wamid VARCHAR(190) NULL, inbox_synced TINYINT UNSIGNED NOT NULL DEFAULT 0,
 contact_created TINYINT UNSIGNED NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, accepted_at DATETIME NULL, status_checked_at DATETIME NULL,
 PRIMARY KEY(id), UNIQUE KEY uq_idempotency(integration_id,idempotency_hash),
 UNIQUE KEY uq_provider_message(phone_number_id,wamid),
 KEY idx_message_scope(vendor_id,integration_id,created_at), KEY idx_campaign_status(campaign_id,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS sk_extwa_outbox (
 message_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 state VARCHAR(20) NOT NULL DEFAULT 'queued', attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
 lease_token CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL, lease_until DATETIME NULL,
 due_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
 PRIMARY KEY(message_id), KEY idx_outbox(state,due_at), KEY idx_lease(state,lease_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS sk_extwa_rate (
 scope_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 bucket CHAR(12) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, n INT UNSIGNED NOT NULL DEFAULT 0,
 expires_at DATETIME NOT NULL, PRIMARY KEY(scope_hash,bucket), KEY idx_rate_expiry(expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
