# External WhatsApp Template API (v1, staging-first)

This API lets a client's backend request a locally configured Meta-approved template by name, with E.164 phone number and exact positional parameters, and tracks the result separately per tenant, integration, sender, template/language and UTC month.

## Setup

1. Apply `database/migrations/2026_12_29_000002_external_whatsapp_api.sql` and then `database/migrations/2026_12_29_000003_external_wa_request_signing.sql` to an isolated staging database. Verify all 13 tables exist and legacy account/inbox scope columns are present. No schema is created at request time.
2. Configure server-side secrets via environment (never commit them):
   * `TAP_WA_API_DATA_KEY`: base64 of 32 cryptographically random bytes, stable across web/worker processes, backed up securely; loss makes queued values/documents unreadable. Rotation requires a controlled drain and migration, not replacement in place.
   * `TAP_WA_API_GRAPH_VERSION`: deployment's supported Meta Graph version, or configured `WA_CLOUD_API_VERSION`; remote verification fails closed.
   * `TAP_WA_API_PDF_SCANNER`: absolute trusted executable path to ClamAV clamscan/clamdscan, available with up-to-date signatures in worker/web runtime. Scanner unavailable or timeout rejects upload. PDF upload is capped at 5 MiB, rejects active/encrypted content, runs MIME/scan checks, encrypted at rest and scoped for one request only.
   * `TAP_WA_EXTERNAL_API_ENABLED` and `TAP_WA_EXTERNAL_DISPATCH_ENABLED`: both default off. Keep off until staging validation. Enable intake first, dispatch separately only after the operator verifies sender/configuration/consent and worker. Disable intake to stop new API operations, disable dispatch to prevent new sends. Already authorized network calls may be in flight.
3. Configure TLS indication on the trusted web server, edge request/body size limits, pre-auth IP throttling and abuse alerting, Authorization header forwarding, PHP upload/post size, cURL, Sodium, Fileinfo, writable private temporary directory outside public root; redact Authorization/idempotency keys, form payloads/PDFs and message parameters from access/APM logs. Database access must be limited. Do not send credentials to browser/mobile clients.
4. As a business-owner/admin scoped to a selected vendor, visit Admin → Settings → External WhatsApp API. Create integration (exact active WhatsApp sender + initial supported approved template); copy both the bearer credential and separate HMAC signing secret once into the client's backend secret store. Existing credentials created before request signing cannot make API requests; rotate them to issue both secrets. Grant additional exact template versions as needed. Every credential expires after 90 days; rotation or disable revokes old keys, including pending sends.
5. Record actual recipient consent for that sender and exact template, with evidence reference, consent time and expiry UTC. The API cannot create or assert consent; a phone number is not permission. Historical exact stop keywords or Marketing Hub opt-out block sending even after a new attestation, pending manual review. Only record evidence you have actually verified. A previously unseen number may be queued and automatically added as a phone-only contact only if valid consent already exists for that exact sender/template version; absent or revoked consent creates no contact, message or outbox job. The send request cannot establish consent, even for a new customer.
6. Verify staging with a dedicated Meta test sender and expressly authorized test recipient before enabling dispatch. Schedule CLI `php index.php cron external-wa` from the application directory (e.g. every minute; no public HTTP worker). Start with low volumes and inspect delivery, errors, stale leases and storage. Never run production migration or enable flags merely because the code was merged.

## Client contract

POST `/api/v1/whatsapp/messages/template`:

```http
Authorization: Bearer <integration-key>
Idempotency-Key: order-12345-notice-v1
X-TAP-Timestamp: <current Unix UTC seconds>
X-TAP-Nonce: <random lowercase hex, 32–64 characters>
X-TAP-Signature: v1=<HMAC SHA-256 lowercase hex>
Content-Type: application/json
```

```json
{
  "template_name": "order_update",
  "phone_number": "+919000000001",
  "parameters": ["INV-12345", "Ready"]
}
```

Use a stable unique idempotency key for each business event. The same request returns its original message; a reused key with different data returns 409. An accepted queue response is not a delivery receipt. If multiple approved grants share the same template name, include `language` exactly (e.g. `en`); do not guess. For document-header templates only, first POST multipart field `file` containing a real PDF to `/api/v1/whatsapp/media`, then include the returned `media_id`. Media IDs are private, expire after 24 hours, and are single-use except replay of the same idempotency key. No arbitrary URLs, shared media fallbacks, filesystem paths or demo files.

Other endpoints (same Bearer key and fresh HMAC signature; omit Idempotency-Key):
- GET `/api/v1/whatsapp/templates` or `/api/v1/whatsapp/templates/{template_name}?language=en`: allowed locally approved schemas; actual Meta verification happens before sending.
- GET `/api/v1/whatsapp/messages/{message_id}`: scoped status and campaign/contact references.
- GET `/api/v1/whatsapp/campaigns?month=2026-12`: current-state counts by template/language/integration in UTC month.
- GET `/api/v1/whatsapp/campaigns/{campaign_id}/messages?page=1`: paginated scoped message statuses.

## Mandatory request signing (v1)

Every published endpoint requires both the bearer key and separate signing secret. Sign the following UTF-8 string, joined by exactly one LF (no trailing newline):

```
TAP-WA-HMAC-V1
HTTP_METHOD
/published/api/path
sorted_query_without_question_mark
lowercase_hex_sha256_of_body_bytes
raw_idempotency_key_or_empty
unix_timestamp_utc_seconds
random_hex_nonce
```

For GET or body-less requests the digest is SHA-256 of the empty byte string. For JSON, sign the exact serialized bytes sent (including whitespace and Unicode encoding). Query supports only `language`, `month`, `page`, unique keys and ASCII alphanumeric/underscore/hyphen values, sorted by key; endpoint-specific unsupported keys reject. Use the exact public route, no alternate controller aliases, encoded paths or trailing slash. For multipart upload sign only exact PDF file bytes; one field named `file`, no other fields. The server validates original file byte count and hash, and rechecks the digest after malware scanning. The sender must protect both secrets; use a backend only, not JavaScript, mobile client or browser. Origin and preflight are rejected. Never log authorization, signature, body or signing secret.

Clock tolerance is 300 seconds either way (synchronize server clocks). Generate a fresh cryptographic nonce for every HTTP attempt, including idempotent retries. Reusing the same nonce rejects with 409 before business effects; re-sign the same logical request with a random new nonce and the original idempotency key. A valid HMAC reserves its nonce atomically; rotate a credential to revoke both old key and its encrypted signing secret.

PHP client example (fill secrets from your own backend secret store, not source):

```php
$apiKey = getenv('TAP_CLIENT_BEARER');
$signingSecret = getenv('TAP_CLIENT_HMAC_SECRET'); // 64 ASCII hex characters; use as ASCII key
$method = 'POST';
$path = '/api/v1/whatsapp/messages/template';
$query = '';
$body = json_encode([
    'template_name' => 'order_update',
    'phone_number' => '+919000000001',
    'parameters' => ['INV-12345', 'Ready']
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
$idem = 'order-12345-notice-v1'; // persist per business event
$timestamp = (string) time();
$nonce = bin2hex(random_bytes(16));
$canonical = implode("\n", [
    'TAP-WA-HMAC-V1', $method, $path, $query, hash('sha256', $body),
    $idem, $timestamp, $nonce
]);
$signature = 'v1='.hash_hmac('sha256', $canonical, $signingSecret);
$ch = curl_init('https://talkaipilot.com'.$path);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $body,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json', 'Authorization: Bearer '.$apiKey,
        'Idempotency-Key: '.$idem, 'X-TAP-Timestamp: '.$timestamp,
        'X-TAP-Nonce: '.$nonce, 'X-TAP-Signature: '.$signature
    ],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
]);
$response = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
```

For GET sign method GET, empty body digest and idempotency; for PDF sign `hash_file('sha256', $localPdf)`, omit Idempotency-Key and send multipart `['file'=>new CURLFile($localPdf, 'application/pdf', 'report.pdf')]` without manually specifying boundary. HTTP 401 means missing/invalid credential or signing data; 409 nonce replay/idempotency conflict; 429 throttle; 503 disabled/schema/storage unavailable. Native clients should retry only fresh nonce and stable idempotency key when appropriate, not send a second business event.

## Safety and boundaries

* Each key binds one tenant, exact account/sender/WABA, and approved template version allowlist. Key hashes are stored; keys are high entropy and shown once. No client-supplied tenant, sender, credential, consent or provider URL.
* V1 supports approved UTILITY/MARKETING templates with positional body parameters, static text or document header, static HTTPS URL/telephone buttons and static footer. Named parameters, dynamic headers/buttons, quick replies, images/videos, authentication/OTP and other unsupported templates are rejected.
* Existing contacts are matched only inside the exact tenant if a tenant-scoped users table is available. Otherwise create or reuse the dedicated WhatsApp-only contact. No dummy names, fake email, credentials or shipping data.
* Queue, contact, media claim, campaign, idempotency and outbox write in one DB transaction. Preflight leases can be recovered; durable dispatch authorization rechecks key/account/template/version/consent just before one provider send. Uncertain outcomes stay unknown and never retry automatically. Do not resend with a new key unless a human has independently resolved the prior provider outcome. This provides application-level at-most-one automatic dispatch, not a guarantee of exactly-once provider delivery.
* Strict sender token only, HTTPS Graph hostname only, remote template schema matching, no fallback to legacy global access token. No logging of provider response details or customer parameters.
* Existing signed webhook is unchanged. Accepted API messages are mirrored into inbox with metadata only, then worker/status endpoint polls exact WAMID+tenant+sender for delivery/read/failed. A status arriving before the inbox mirror may be missed; such records remain accepted until a later verified status. Direct callback capture and unknown-result operator reconciliation are future work. Existing webhook internals have not been refactored. Do not interpret accepted as delivered.
* Mandatory per-key HMAC protects all request components; nonce registry is bounded by TTL, authentication quotas and fixed pre-auth rate buckets keyed to actual REMOTE_ADDR (not forwarded headers). Global pre-auth cap 1,800/minute and 256 hashed peer buckets at 120/minute; shared NAT/proxy or hash collisions can share limits. Keep edge throttling before PHP multipart parsing; no public CORS support. If a reverse proxy terminates TLS, configure trusted server TLS and IP handling rather than trusting client headers.
* Media ciphertext is scrubbed after expiry and terminal message parameters after 30 days when cleanup runs; encrypted database backups may have their own retention. Contact, consent audit, idempotency and metadata retention/deletion must be covered by the business data policy.
* E.164 validation verifies syntax; installed libphonenumber also validates numbering plan, not existence or ownership. Never auto-consent or cold send.

## Verification

Run PHP lint on all changed PHP files, `php tests/external_wa_rules_smoke.php`; database fixture test uses disposable MariaDB on loopback port 43332 and requires `TAP_FIXTURE_ONLY=1`, mysqli and Sodium. It creates and deletes one random fixture schema, never connects to production, and injects only a mock provider and synthetic scanner. The loopback HTTP test invokes the actual controller with isolated CI-like input/output/model adapters: `TAP_TEST_PHP=php python3 tests/external_wa_http_smoke.py`. Local security verification: 38 pure rule tests, 64 disposable MariaDB checks (both migrations applied twice, concurrent nonce reservation, quota, credential rotation and 10-value consent-gated PDF report), 28 actual-controller HTTP checks and 4 front-controller CORS checks passed (134 checks total). To run concurrent DB fixture processes, supply `TAP_TEST_MYSQLND` and `TAP_TEST_MYSQLI` as paths to the test environment's matching PHP extensions. The fixture accepts only the loopback disposable database on port 43332. Verify actual Apache/LiteSpeed CORS header removal and native HTTP status through the deployed gateway in staging before activation. Production signed-in UI, actual Meta sending, provider PDF upload and real signed webhook delivery must be validated in a dedicated staging account before activation.
