-- Mandatory signed requests. Additive; apply after 000002. Existing keys require rotation.
CREATE TABLE IF NOT EXISTS sk_extwa_signing_keys (
 credential_id BIGINT UNSIGNED NOT NULL, vendor_id INT UNSIGNED NOT NULL,
 integration_id BIGINT UNSIGNED NOT NULL, secret_cipher TEXT NOT NULL,
 created_at DATETIME NOT NULL, PRIMARY KEY(credential_id),
 KEY idx_signing_scope(vendor_id,integration_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS sk_extwa_nonces (
 credential_id BIGINT UNSIGNED NOT NULL, nonce_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 expires_at DATETIME NOT NULL, PRIMARY KEY(credential_id,nonce_hash),
 KEY idx_nonce_expiry(expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
