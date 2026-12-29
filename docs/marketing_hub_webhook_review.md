# Pending optional webhook integration — independent review required

The draft branch intentionally does **not** modify the existing multi-purpose `application/controllers/api/Sk_Whatsapp_webhook.php`. This is a proposal for the product owner/engineer to review and authorize separately because that file also handles existing order, payment, invoice and message workflows. Do not activate live capture until review, staging verification and explicit release authorization.

Baseline: `f664dadcebcc3809328571a10345758c4c432af6`, file blob `5fa1db5bd3445fafa6eaeb4a141bedb17e5cca25`. Proposed source location is the existing private `_store_messages()` method, after validating normalized peer and WAMID. The signature and tenant/phone resolution happen in the existing `_ingest()` before calling this method. This would be additive only, without changing any existing send, order, payment, invoice, status or media code.

Proposed minimal review diff (documentation only, not applied or automated):

```diff
@@ private function _store_messages(...)
             if ($peer === '' || $wamid === '') {
                 continue;
             }
+            // Optional marketing capture of signature-verified inbound events only.
+            if ($dir === 'in' && $vendorId > 0 && $phoneNumberId !== '') {
+                $this->load->helper('sk_marketing_capture');
+                if (!isset($m['referral']) && isset($raw['referral'])) {
+                    $m['referral'] = $raw['referral'];
+                }
+                sk_marketing_capture_signed_inbound($vendorId, $phoneNumberId, $peer, $wamid, $m);
+            }
             $existing = $this->Sk_Whatsapp_cloud_model->find_by_wamid($wamid);
```

The standalone helper in this branch checks both feature flags (default false) before opening the model; it performs active-number and tenant-scoped event capture, catches optional errors, and never sends messages. Capture occurs ahead of existing inbox WAMID deduplication so retry can recover an independent marketing capture failure. The marketing event key is separately deduplicated in the database.

In staging, validate a dummy signed inbound event, same WAMID replay, wrong signature, outbound echo, unresolved/foreign number, absent migration and disabled flag. In every case preserve existing webhook HTTP behavior and provider calls. Do not use real customer numbers or actual outbound provider credentials in tests. The branch's model tests do not constitute a full signed webhook integration test. Until the call site is separately approved and installed, the lead-source links and other admin modules can be prepared, but new WhatsApp messages will not automatically populate Marketing Hub.
