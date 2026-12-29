-- Talk AI Pilot: additive Marketing Hub schema. Apply in staging before enabling feature.
-- All timestamps in this module UTC; all data scoped to vendor + WhatsApp phone_number_id.
CREATE TABLE IF NOT EXISTS sk_marketing_sources (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, vendor_id INT UNSIGNED NOT NULL,
 phone_number_id VARCHAR(128) NOT NULL, source_key VARCHAR(80) NOT NULL,
 label VARCHAR(160) NOT NULL, channel VARCHAR(32) NOT NULL,
 ref_code CHAR(24) CHARACTER SET ascii COLLATE ascii_bin NULL, provider_ref VARCHAR(128) NULL,
 created_at DATETIME NOT NULL,
 PRIMARY KEY (id), UNIQUE KEY uq_source (vendor_id,phone_number_id,source_key),
 UNIQUE KEY uq_ref (vendor_id,phone_number_id,ref_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS sk_marketing_leads (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, vendor_id INT UNSIGNED NOT NULL,
 phone_number_id VARCHAR(128) NOT NULL, peer_phone VARCHAR(32) NOT NULL,
 first_source_id BIGINT UNSIGNED NOT NULL, last_source_id BIGINT UNSIGNED NOT NULL,
 first_origin VARCHAR(16) NOT NULL DEFAULT 'provider', last_origin VARCHAR(16) NOT NULL DEFAULT 'provider',
 first_seen_at DATETIME NOT NULL, last_seen_at DATETIME NOT NULL, last_attributed_at DATETIME NULL,
 score TINYINT UNSIGNED NOT NULL DEFAULT 0, signal_mask INT UNSIGNED NOT NULL DEFAULT 0,
 stage VARCHAR(16) NOT NULL DEFAULT 'new', opted_out TINYINT UNSIGNED NOT NULL DEFAULT 0,
 updated_at DATETIME NOT NULL,
 PRIMARY KEY (id), UNIQUE KEY uq_lead (vendor_id,phone_number_id,peer_phone),
 KEY idx_leads (vendor_id,phone_number_id,first_seen_at),
 KEY idx_score (vendor_id,phone_number_id,score)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS sk_marketing_events (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, vendor_id INT UNSIGNED NOT NULL,
 phone_number_id VARCHAR(128) NOT NULL, lead_id BIGINT UNSIGNED NOT NULL,
 source_id BIGINT UNSIGNED NOT NULL, event_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 signal_mask INT UNSIGNED NOT NULL DEFAULT 0, event_origin VARCHAR(16) NOT NULL DEFAULT 'provider', happened_at DATETIME NOT NULL,
 PRIMARY KEY(id), UNIQUE KEY uq_event(vendor_id,phone_number_id,event_key),
 KEY idx_lead_event(vendor_id,phone_number_id,lead_id,happened_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS sk_marketing_journeys (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, vendor_id INT UNSIGNED NOT NULL,
 phone_number_id VARCHAR(128) NOT NULL, name VARCHAR(120) NOT NULL,
 graph_json MEDIUMTEXT NOT NULL, status VARCHAR(16) NOT NULL DEFAULT 'draft',
 version INT UNSIGNED NOT NULL DEFAULT 1, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
 PRIMARY KEY(id), KEY idx_journeys(vendor_id,phone_number_id,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS sk_marketing_runs (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, vendor_id INT UNSIGNED NOT NULL,
 phone_number_id VARCHAR(128) NOT NULL, journey_id BIGINT UNSIGNED NOT NULL,
 journey_version INT UNSIGNED NOT NULL, lead_id BIGINT UNSIGNED NOT NULL,
 graph_json MEDIUMTEXT NOT NULL, current_node VARCHAR(40) NOT NULL,
 status VARCHAR(16) NOT NULL DEFAULT 'queued', due_at DATETIME NOT NULL, attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
 PRIMARY KEY(id), UNIQUE KEY uq_run(vendor_id,phone_number_id,journey_id,lead_id),
 KEY idx_due(status,due_at), KEY idx_lead_run(vendor_id,phone_number_id,lead_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS sk_marketing_tasks (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, vendor_id INT UNSIGNED NOT NULL,
 phone_number_id VARCHAR(128) NOT NULL, lead_id BIGINT UNSIGNED NOT NULL, run_id BIGINT UNSIGNED NOT NULL,
 node_key VARCHAR(40) NOT NULL, title VARCHAR(160) NOT NULL, status VARCHAR(16) NOT NULL DEFAULT 'open',
 created_at DATETIME NOT NULL, completed_at DATETIME NULL,
 PRIMARY KEY(id), UNIQUE KEY uq_task(vendor_id,phone_number_id,run_id,node_key),
 KEY idx_tasks(vendor_id,phone_number_id,status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS sk_marketing_conversions (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, vendor_id INT UNSIGNED NOT NULL,
 phone_number_id VARCHAR(128) NOT NULL, lead_id BIGINT UNSIGNED NOT NULL,
 first_source_id BIGINT UNSIGNED NOT NULL, last_source_id BIGINT UNSIGNED NOT NULL,
 conversion_ref VARCHAR(120) NOT NULL, kind VARCHAR(24) NOT NULL,
 amount DECIMAL(14,2) NOT NULL, currency CHAR(3) NOT NULL,
 happened_at DATETIME NOT NULL, recorded_at DATETIME NOT NULL,
 PRIMARY KEY(id), UNIQUE KEY uq_conversion(vendor_id,conversion_ref),
 KEY idx_conversion(vendor_id,phone_number_id,currency,happened_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS sk_marketing_costs (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, vendor_id INT UNSIGNED NOT NULL,
 phone_number_id VARCHAR(128) NOT NULL, source_id BIGINT UNSIGNED NOT NULL,
 cost_date DATE NOT NULL, currency CHAR(3) NOT NULL, amount DECIMAL(14,2) NOT NULL,
 evidence_ref VARCHAR(120) NOT NULL, updated_at DATETIME NOT NULL,
 PRIMARY KEY(id), UNIQUE KEY uq_daily_cost(vendor_id,phone_number_id,source_id,currency,cost_date),
 KEY idx_cost(vendor_id,phone_number_id,currency,cost_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
