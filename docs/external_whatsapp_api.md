# External WhatsApp Template API (v1, staging-first)

This API lets a client's backend request a locally configured Meta-approved template by name, with E.164 phone number and exact positional parameters, and tracks the result separately per tenant, integration, sender, template/language and UTC month.

## Setup

1. Apply `database/migrations/2026_12_29_000002_external_whatsapp_api.sql` to an isolated staging database. Verify all 11 tables exist and legacy account/inbox scope columns are present. No schema is created at request time.
2. Configure server-side secrets via environment (never commit them):
   * `TAP_WA_API_DATA_KEY`: base64 of 32 cryptographically random bytes, stable across web/worker processes, backed up securely; loss makes queued values/documents unreadable. Rotation requires a controlled drain and migration, not replacement in place.
   * `TAP_WA_API_GRAPH_VERSION`: deployment's supported Meta Graph version, or configured `WA_CLOUD_API_VERSION`; remote verification fails closed.
   * `TAP_WA_API_PDF_SCANNER`: absolute trusted executable path to ClamAV clamscan/clamdscan, available with up-to-date signatures in worker/web runtime. Scanner unavailable or timeout rejects upload. PDF upload is capped at 5 MiB, rejects active/encrypted content, runs MIME/scan checks, encrypted at rest and scoped for one request only.
   * `TAP_WA_EXTERNAL_API_ENABLED` and `TAP_WA_EXTERNAL_DISPATCH_ENABLED`: both default off. Keep off until staging validation. Enable intake first, dispatch separately only after the operator verifies sender/configuration/consent and worker. Disable intake to stop new API operations, disable dispatch to prevent new sends. Already authorized network calls may be in flight.
3. Configure TLS indication on the trusted web server, edge request/body size limits, pre-auth IP throttling and abuse alerting, Authorization header forwarding, PHP upload/post size, cURL, Sodium, Fileinfo, writable private temporary directory outside public root; redact Authorization/idempotency keys, form payloads/PDFs and message parameters from access/APM logs. Database access must be limited. Do not send credentials to browser/mobile clients.
4. As a business-owner/admin scoped to a selected vendor, visit Admin → Settings → External WhatsApp API. Create integration (exact active WhatsApp sender + initial supported approved template); copy credential once into the client's backend secret store. Grant additional exact template versions as needed. Every credential expires after 90 days; rotation or disable revokes old keys, including pending sends.
5. Record actual recipient consent for that sender and exact template, with evidence reference, consent time and expiry UTC. The API cannot create or assert consent; a phone number is not permission. Historical exact stop keywords or Marketing Hub opt-out block sending even after a new attestation, pending manual review. Only record evidence you have actually verified.
6. Verify staging with a dedicated Meta test sender and expressly authorized test recipient before enabling dispatch. Schedule CLI `php index.php cron external-wa` from the application directory (e.g. every minute; no public HTTP worker). Start with low volumes and inspect delivery, errors, stale leases and storage. Never run production migration or enable flags merely because the code was merged.

## Client contract

POST `/api/v1/whatsapp/messages/template`:

```http
Authorization: Bearer <integration-key>
Idempotency-Key: order-12345-notice-v1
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

Other endpoints (same Bearer key):
- GET `/api/v1/whatsapp/templates` or `/api/v1/whatsapp/templates/{template_name}?language=en`: allowed locally approved schemas; actual Meta verification happens before sending.
- GET `/api/v1/whatsapp/messages/{message_id}`: scoped status and campaign/contact references.
- GET `/api/v1/whatsapp/campaigns?month=2026-12`: current-state counts by template/language/integration in UTC month.
- GET `/api/v1/whatsapp/campaigns/{campaign_id}/messages?page=1`: paginated scoped message statuses.

## Safety and boundaries

* Each key binds one tenant, exact account/sender/WABA, and approved template version allowlist. Key hashes are stored; keys are high entropy and shown once. No client-supplied tenant, sender, credential, consent or provider URL.
* V1 supports approved UTILITY/MARKETING templates with positional body parameters, static text or document header, static HTTPS URL/telephone buttons and static footer. Named parameters, dynamic headers/buttons, quick replies, images/videos, authentication/OTP and other unsupported templates are rejected.
* Existing contacts are matched only inside the exact tenant if a tenant-scoped users table is available. Otherwise create or reuse the dedicated WhatsApp-only contact. No dummy names, fake email, credentials or shipping data.
* Queue, contact, media claim, campaign, idempotency and outbox write in one DB transaction. Preflight leases can be recovered; durable dispatch authorization rechecks key/account/template/version/consent just before one provider send. Uncertain outcomes stay unknown and never retry automatically. Do not resend with a new key unless a human has independently resolved the prior provider outcome. This provides application-level at-most-one automatic dispatch, not a guarantee of exactly-once provider delivery.
* Strict sender token only, HTTPS Graph hostname only, remote template schema matching, no fallback to legacy global access token. No logging of provider response details or customer parameters.
* Existing signed webhook is unchanged. Accepted API messages are mirrored into inbox with metadata only, then worker/status endpoint polls exact WAMID+tenant+sender for delivery/read/failed. A status arriving before the inbox mirror may be missed; such records remain accepted until a later verified status. Direct callback capture and unknown-result operator reconciliation are future work. Existing webhook internals have not been refactored. Do not interpret accepted as delivered.
* API limits valid authenticated reads/uploads/sends by integration/sender/tenant plus daily send/upload caps. Edge throttling protects pre-auth and upload parsing. No public CORS support.
* Media ciphertext is scrubbed after expiry and terminal message parameters after 30 days when cleanup runs; encrypted database backups may have their own retention. Contact, consent audit, idempotency and metadata retention/deletion must be covered by the business data policy.
* E.164 validation verifies syntax; installed libphonenumber also validates numbering plan, not existence or ownership. Never auto-consent or cold send.

## Verification

Run PHP lint on all changed PHP files, `php tests/external_wa_rules_smoke.php`; database fixture test uses disposable MariaDB on loopback port 43332 and requires `TAP_FIXTURE_ONLY=1`, mysqli and Sodium. It creates and deletes one random fixture schema, never connects to production, and injects only a mock provider and synthetic scanner. The loopback HTTP test invokes the actual controller with isolated CI-like input/output/model adapters: `TAP_TEST_PHP=php python3 tests/external_wa_http_smoke.py`. Local verification: 28 pure rule tests, 44 disposable MariaDB checks (including migration applied twice), and 11 controller HTTP checks passed. Production signed-in UI, actual Meta sending, provider PDF upload and real signed webhook delivery must be validated in a dedicated staging account before activation.
