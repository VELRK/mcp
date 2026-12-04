<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * WhatsApp Business app coexistence (Cloud API + WhatsApp Business app on one number).
 * Pure helpers are safe to call without a database. Graph and webhook writers run inside CI.
 */

function sk_wa_coexistence_truthy($value): bool
{
    if ($value === true || $value === 1) {
        return true;
    }
    if (is_string($value)) {
        $value = strtolower(trim($value));
        return $value === '1' || $value === 'true' || $value === 'yes';
    }
    return false;
}

function sk_wa_coexistence_digits(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone);
    return $digits === null ? '' : $digits;
}

function sk_wa_coexistence_same_phone(string $a, string $b): bool
{
    $da = sk_wa_coexistence_digits($a);
    $db = sk_wa_coexistence_digits($b);
    if ($da === '' || $db === '') {
        return false;
    }
    if ($da === $db) {
        return true;
    }
    if (strlen($da) >= 10 && strlen($db) >= 10 && substr($da, -10) === substr($db, -10)) {
        return true;
    }
    return false;
}

/**
 * Coexistence keeps the WhatsApp Business app. A plain FINISH with the app flag off is a new Cloud API number.
 */
function sk_wa_coexistence_onboarding_mode(string $event, $isOnBizApp): string
{
    $event = strtoupper(trim($event));
    if ($event === 'FINISH_WHATSAPP_BUSINESS_APP_ONBOARDING' || sk_wa_coexistence_truthy($isOnBizApp)) {
        return 'coexistence';
    }
    return 'cloud';
}

/**
 * Pick the phone the admin clicked when it is on this WABA, otherwise the number Embedded Signup returned.
 *
 * @param array<int,array<string,mixed>> $phones
 * @param array<string,mixed> $signup
 * @param array<string,mixed> $preferred Existing vendor account, if the button was on an old number.
 * @return array<string,mixed>
 */
function sk_wa_coexistence_pick_phone(array $phones, array $signup, array $preferred = array()): array
{
    $norm = array();
    foreach ($phones as $p) {
        if (!is_array($p)) {
            continue;
        }
        $id = trim((string)($p['id'] ?? $p['phone_number_id'] ?? ''));
        if ($id === '') {
            continue;
        }
        $norm[] = array(
            'phone_number_id' => $id,
            'display_phone'   => (string)($p['display_phone_number'] ?? $p['display_phone'] ?? ''),
            'verified_name'   => (string)($p['verified_name'] ?? ''),
            'is_on_biz_app'   => array_key_exists('is_on_biz_app', $p) ? sk_wa_coexistence_truthy($p['is_on_biz_app']) : null,
            'platform_type'   => (string)($p['platform_type'] ?? ''),
            'status'          => (string)($p['status'] ?? ''),
        );
    }
    if (!$norm) {
        return array();
    }

    $wantId = trim((string)($preferred['phone_number_id'] ?? ''));
    if ($wantId === '') {
        $wantId = trim((string)($signup['phone_number_id'] ?? ''));
    }
    if ($wantId === '' && !empty($signup['phone_number_ids'][0])) {
        $wantId = trim((string)$signup['phone_number_ids'][0]);
    }
    $wantDisplay = trim((string)($preferred['display_phone'] ?? ($signup['display_phone_number'] ?? '')));

    if ($wantId !== '') {
        foreach ($norm as $p) {
            if ($p['phone_number_id'] === $wantId) {
                return $p;
            }
        }
    }
    if ($wantDisplay !== '') {
        foreach ($norm as $p) {
            if (sk_wa_coexistence_same_phone($p['display_phone'], $wantDisplay)) {
                return $p;
            }
        }
    }

    $event = strtoupper(trim((string)($signup['event'] ?? '')));
    if ($event === 'FINISH_WHATSAPP_BUSINESS_APP_ONBOARDING') {
        foreach ($norm as $p) {
            if ($p['is_on_biz_app'] === true) {
                return $p;
            }
        }
    }
    return $norm[0];
}

/**
 * @return array{direction:string,peer:string}
 */
function sk_wa_coexistence_history_message_target(array $message, string $threadId, string $businessDisplay): array
{
    $from = trim((string)($message['from'] ?? ''));
    $to = trim((string)($message['to'] ?? ''));
    $fromBiz = $businessDisplay !== '' && $from !== '' && sk_wa_coexistence_same_phone($from, $businessDisplay);
    $fromThread = $threadId !== '' && $from !== '' && sk_wa_coexistence_same_phone($from, $threadId);
    $toThread = $threadId !== '' && $to !== '' && sk_wa_coexistence_same_phone($to, $threadId);

    if ($fromBiz || $toThread || ($threadId !== '' && $from !== '' && !$fromThread)) {
        $peer = $threadId;
        if ($peer === '' || ($businessDisplay !== '' && sk_wa_coexistence_same_phone($peer, $businessDisplay))) {
            $peer = $to !== '' ? $to : $from;
        }
        return array('direction' => 'out', 'peer' => $peer);
    }

    if ($fromThread || $threadId !== '') {
        return array('direction' => 'in', 'peer' => $threadId !== '' ? $threadId : $from);
    }
    return array('direction' => 'in', 'peer' => $from !== '' ? $from : $to);
}

/**
 * @return array{type:string,body:string,media_id:string}
 */
function sk_wa_coexistence_message_body(array $message): array
{
    $type = strtolower(trim((string)($message['type'] ?? 'text')));
    if ($type === '' || $type === 'media_placeholder') {
        return array('type' => 'text', 'body' => $type === 'media_placeholder' ? '[Media]' : '', 'media_id' => '');
    }
    if ($type === 'text') {
        return array(
            'type'     => 'text',
            'body'     => (string)($message['text']['body'] ?? ''),
            'media_id' => '',
        );
    }
    $mediaTypes = array('image', 'video', 'audio', 'document', 'sticker');
    if (in_array($type, $mediaTypes, true)) {
        $node = is_array($message[$type] ?? null) ? $message[$type] : array();
        $caption = trim((string)($node['caption'] ?? ''));
        $filename = trim((string)($node['filename'] ?? ''));
        $body = $caption !== '' ? $caption : ($filename !== '' ? $filename : ucfirst($type));
        return array(
            'type'     => $type,
            'body'     => $body,
            'media_id' => (string)($node['id'] ?? ''),
        );
    }
    if ($type === 'edit' && is_array($message['edit']['message'] ?? null)) {
        return sk_wa_coexistence_message_body($message['edit']['message']);
    }
    return array('type' => 'text', 'body' => ucfirst($type), 'media_id' => '');
}

function sk_wa_coexistence_message_status(array $message, string $direction): string
{
    $raw = strtolower(trim((string)($message['history_context']['status'] ?? '')));
    $map = array(
        'read'      => 'read',
        'delivered' => 'delivered',
        'sent'      => 'sent',
        'pending'   => 'sent',
        'played'    => 'read',
        'error'     => 'failed',
    );
    if (isset($map[$raw])) {
        return $map[$raw];
    }
    return $direction === 'out' ? 'sent' : 'received';
}

function sk_wa_coexistence_message_time(array $message): string
{
    $ts = (int)($message['timestamp'] ?? 0);
    if ($ts > 1000000000000) {
        $ts = (int)floor($ts / 1000);
    }
    if ($ts < 1000000000) {
        return date('Y-m-d H:i:s');
    }
    return date('Y-m-d H:i:s', $ts);
}

function sk_wa_coexistence_history_declined(array $value): bool
{
    foreach ((array)($value['history'] ?? array()) as $node) {
        if (!is_array($node)) {
            continue;
        }
        foreach ((array)($node['errors'] ?? array()) as $err) {
            if (is_array($err) && (int)($err['code'] ?? 0) === 2593109) {
                return true;
            }
        }
    }
    return false;
}

function sk_wa_coexistence_history_progress(array $value): ?int
{
    $max = null;
    foreach ((array)($value['history'] ?? array()) as $node) {
        if (!is_array($node) || !isset($node['metadata']['progress'])) {
            continue;
        }
        $progress = (int)$node['metadata']['progress'];
        if ($max === null || $progress > $max) {
            $max = $progress;
        }
    }
    return $max;
}

/**
 * @return array<int,array<string,string>>
 */
function sk_wa_coexistence_contact_rows(array $value): array
{
    $out = array();
    foreach ((array)($value['state_sync'] ?? array()) as $row) {
        if (!is_array($row)) {
            continue;
        }
        $type = strtolower((string)($row['type'] ?? 'contact'));
        if ($type !== '' && $type !== 'contact') {
            continue;
        }
        $contact = is_array($row['contact'] ?? null) ? $row['contact'] : array();
        $action = strtolower(trim((string)($row['action'] ?? 'add')));
        if (!in_array($action, array('add', 'remove'), true)) {
            $action = 'add';
        }
        $out[] = array(
            'phone'      => (string)($contact['phone_number'] ?? ''),
            'user_id'    => (string)($contact['user_id'] ?? ''),
            'full_name'  => (string)($contact['full_name'] ?? ''),
            'first_name' => (string)($contact['first_name'] ?? ''),
            'username'   => (string)($contact['username'] ?? ''),
            'action'     => $action,
            'timestamp'  => (string)($row['metadata']['timestamp'] ?? ''),
        );
    }
    return $out;
}

/**
 * @return array{event:string,kind:string,waba_id:string,reason:string,initiated_by:string}
 */
function sk_wa_coexistence_account_update(array $value, string $entryId = ''): array
{
    $event = strtoupper(trim((string)($value['event'] ?? '')));
    $waba = trim((string)($value['waba_info']['waba_id'] ?? ''));
    if ($waba === '' && in_array($event, array('ACCOUNT_OFFBOARDED', 'ACCOUNT_RECONNECTED'), true)) {
        $waba = trim($entryId);
    }
    $kind = 'ignore';
    if (in_array($event, array('PARTNER_REMOVED', 'ACCOUNT_OFFBOARDED'), true)) {
        $kind = 'offboard';
    } elseif ($event === 'ACCOUNT_RECONNECTED') {
        $kind = 'reconnect';
    }
    return array(
        'event'        => $event,
        'kind'         => $kind,
        'waba_id'      => $waba,
        'reason'       => trim((string)($value['disconnection_info']['reason'] ?? '')),
        'initiated_by' => trim((string)($value['disconnection_info']['initiated_by'] ?? '')),
    );
}

/**
 * @param array<int,array<string,mixed>> $messages
 * @return array{messages:array<int,array<string,mixed>>,edits:array<int,array<string,mixed>>}
 */
function sk_wa_coexistence_split_message_edits(array $messages): array
{
    $normal = array();
    $edits = array();
    foreach ($messages as $message) {
        if (!is_array($message)) {
            continue;
        }
        $type = strtolower((string)($message['type'] ?? ''));
        if ($type === 'edit' || $type === 'revoke') {
            $edits[] = $message;
            continue;
        }
        $normal[] = $message;
    }
    return array('messages' => $normal, 'edits' => $edits);
}

/**
 * @return array<int,array<string,mixed>>
 */
function sk_wa_coexistence_fetch_phones(string $wabaId, string $token, ?array $settings = null): array
{
    $wabaId = trim($wabaId);
    $token = trim($token);
    if ($wabaId === '' || $token === '' || !function_exists('sk_wa_meta_graph')) {
        return array();
    }
    $res = sk_wa_meta_graph('GET', $wabaId . '/phone_numbers', array(
        'fields' => 'id,display_phone_number,verified_name,status,is_on_biz_app,platform_type',
        'limit'  => 50,
    ), null, $token, $settings);
    $list = $res['data']['data'] ?? array();
    return is_array($list) ? $list : array();
}

/**
 * @return array<string,mixed>
 */
function sk_wa_coexistence_phone_detail(string $phoneId, string $token, ?array $settings = null): array
{
    $phoneId = trim($phoneId);
    if ($phoneId === '' || $token === '' || !function_exists('sk_wa_meta_graph')) {
        return array();
    }
    $res = sk_wa_meta_graph('GET', $phoneId, array(
        'fields' => 'id,display_phone_number,verified_name,status,is_on_biz_app,platform_type',
    ), null, $token, $settings);
    return (!empty($res['ok']) && is_array($res['data'])) ? $res['data'] : array();
}

/**
 * One-time SMB sync. contacts = smb_app_state_sync, history = history.
 *
 * @return array{ok:bool,error:string,request_id:string}
 */
function sk_wa_coexistence_request_sync(string $phoneId, string $token, string $syncType, ?array $settings = null): array
{
    $phoneId = trim($phoneId);
    $token = trim($token);
    if ($phoneId === '' || $token === '' || !function_exists('sk_wa_meta_graph')) {
        return array('ok' => false, 'error' => 'Missing phone or token', 'request_id' => '');
    }
    if (!in_array($syncType, array('smb_app_state_sync', 'history'), true)) {
        return array('ok' => false, 'error' => 'Unknown sync type', 'request_id' => '');
    }
    $res = sk_wa_meta_graph('POST', $phoneId . '/smb_app_data', array(), json_encode(array(
        'messaging_product' => 'whatsapp',
        'sync_type'         => $syncType,
    )), $token, $settings);
    return array(
        'ok'         => !empty($res['ok']),
        'error'      => (string)($res['error'] ?? ''),
        'request_id' => (string)($res['data']['request_id'] ?? ''),
    );
}

function sk_wa_coexistence_handle_account_update(array $value, string $entryId = ''): void
{
    $parsed = sk_wa_coexistence_account_update($value, $entryId);
    if ($parsed['kind'] === 'ignore' || $parsed['waba_id'] === '') {
        return;
    }
    $CI =& get_instance();
    if (!$CI || !isset($CI->load)) {
        return;
    }
    $CI->load->model('Sk_Vendor_whatsapp_account_model');
    $note = $parsed['event'];
    if ($parsed['reason'] !== '') {
        $note .= ' ' . $parsed['reason'];
    }
    if ($parsed['initiated_by'] !== '') {
        $note .= ' by ' . $parsed['initiated_by'];
    }
    if ($parsed['kind'] === 'offboard') {
        $CI->Sk_Vendor_whatsapp_account_model->apply_coexistence_to_waba($parsed['waba_id'], array(
            'status'                    => 'inactive',
            'coexistence_status'        => 'offboarded',
            'coexistence_offboarded_at' => date('Y-m-d H:i:s'),
            'coexistence_note'          => $note,
        ));
        return;
    }
    $CI->Sk_Vendor_whatsapp_account_model->apply_coexistence_to_waba($parsed['waba_id'], array(
        'status'                    => 'active',
        'coexistence_status'        => 'reconnected',
        'coexistence_offboarded_at' => null,
        'coexistence_note'          => $note,
    ));
}

function sk_wa_coexistence_handle_state_sync(array $value, int $vendorId, string $phoneNumberId): void
{
    $phoneNumberId = trim($phoneNumberId);
    if ($phoneNumberId === '') {
        $phoneNumberId = trim((string)($value['metadata']['phone_number_id'] ?? ''));
    }
    $rows = sk_wa_coexistence_contact_rows($value);
    if (!$rows) {
        return;
    }
    $CI =& get_instance();
    if (!$CI || !isset($CI->load)) {
        return;
    }
    $CI->load->helper('sk_whatsapp_cloud');
    $CI->load->model(array('Sk_Vendor_whatsapp_account_model', 'Sk_Whatsapp_cloud_model'));
    if ($vendorId < 1 && $phoneNumberId !== '') {
        $match = sk_wa_cloud_resolve_vendor_from_phone($phoneNumberId);
        $vendorId = $match ? (int)$match['vendor_id'] : 0;
    }
    if ($vendorId < 1) {
        return;
    }
    $wabaId = '';
    $account = $CI->Sk_Vendor_whatsapp_account_model->get_by_phone($phoneNumberId, true);
    if ($account) {
        $wabaId = (string)($account['waba_id'] ?? '');
    }
    foreach ($rows as $row) {
        $CI->Sk_Vendor_whatsapp_account_model->upsert_coexistence_contact($vendorId, $phoneNumberId, $wabaId, $row);
        $phone = function_exists('sk_wa_cloud_normalize_phone')
            ? sk_wa_cloud_normalize_phone($row['phone'])
            : sk_wa_coexistence_digits($row['phone']);
        if ($phone === '') {
            continue;
        }
        $name = trim($row['full_name'] !== '' ? $row['full_name'] : $row['first_name']);
        if ($row['action'] === 'remove') {
            continue;
        }
        $conv = $CI->Sk_Whatsapp_cloud_model->find_or_create_conversation($phone, $name, $vendorId, $phoneNumberId);
        if ($name !== '' && trim((string)($conv['name'] ?? '')) !== $name) {
            $CI->db->where('id', (int)$conv['id'])->update('wa_cloud_conversations', array(
                'name'       => mb_substr($name, 0, 160),
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        }
    }
    if ($account && (int)($account['id'] ?? 0) > 0) {
        $status = (string)($account['coexistence_status'] ?? '');
        if (!in_array($status, array('synced', 'history_declined', 'offboarded'), true)) {
            $CI->Sk_Vendor_whatsapp_account_model->save_coexistence_state((int)$account['id'], array(
                'coexistence_status' => 'syncing',
            ));
        }
    }
}

function sk_wa_coexistence_handle_history(array $value, int $vendorId, string $phoneNumberId, array $settings = array()): void
{
    $CI =& get_instance();
    if (!$CI || !isset($CI->load)) {
        return;
    }
    $CI->load->helper('sk_whatsapp_cloud');
    $CI->load->model(array('Sk_Vendor_whatsapp_account_model', 'Sk_Whatsapp_cloud_model'));

    $phoneNumberId = trim($phoneNumberId);
    if ($phoneNumberId === '') {
        $phoneNumberId = trim((string)($value['metadata']['phone_number_id'] ?? ''));
    }
    if ($vendorId < 1 && $phoneNumberId !== '') {
        $match = sk_wa_cloud_resolve_vendor_from_phone($phoneNumberId, $settings);
        $vendorId = $match ? (int)$match['vendor_id'] : 0;
    }
    $account = $phoneNumberId !== '' ? $CI->Sk_Vendor_whatsapp_account_model->get_by_phone($phoneNumberId, true) : null;
    if ($vendorId < 1 && $account) {
        $vendorId = (int)($account['vendor_id'] ?? 0);
    }
    $businessDisplay = (string)($value['metadata']['display_phone_number'] ?? ($account['display_phone'] ?? ''));

    if ($account && sk_wa_coexistence_history_declined($value)) {
        $CI->Sk_Vendor_whatsapp_account_model->save_coexistence_state((int)$account['id'], array(
            'coexistence_status' => 'history_declined',
            'coexistence_note'   => 'History sharing is turned off in the WhatsApp Business app',
        ));
    }

    $progress = sk_wa_coexistence_history_progress($value);
    if ($account && $progress !== null) {
        $current = (int)($account['coexistence_history_progress'] ?? 0);
        $fields = array('coexistence_history_progress' => max($current, $progress));
        if ($progress >= 100 && (string)($account['coexistence_status'] ?? '') !== 'offboarded') {
            $fields['coexistence_status'] = 'synced';
            $fields['coexistence_synced_at'] = date('Y-m-d H:i:s');
            $fields['coexistence_note'] = 'Contact and chat history sync finished';
        } elseif (!in_array((string)($account['coexistence_status'] ?? ''), array('synced', 'history_declined', 'offboarded'), true)) {
            $fields['coexistence_status'] = 'syncing';
        }
        $CI->Sk_Vendor_whatsapp_account_model->save_coexistence_state((int)$account['id'], $fields);
        $account = array_merge($account, $fields);
    }

    if ($vendorId < 1 || $phoneNumberId === '') {
        return;
    }

    foreach ((array)($value['history'] ?? array()) as $node) {
        if (!is_array($node)) {
            continue;
        }
        foreach ((array)($node['threads'] ?? array()) as $thread) {
            if (!is_array($thread)) {
                continue;
            }
            $threadId = (string)($thread['id'] ?? '');
            foreach ((array)($thread['messages'] ?? array()) as $message) {
                if (!is_array($message)) {
                    continue;
                }
                sk_wa_coexistence_store_history_message($message, $threadId, $businessDisplay, $vendorId, $phoneNumberId);
            }
        }
    }

    // Later webhook that fills in a media id for a recent history placeholder.
    foreach ((array)($value['messages'] ?? array()) as $message) {
        if (!is_array($message)) {
            continue;
        }
        sk_wa_coexistence_store_history_message($message, '', $businessDisplay, $vendorId, $phoneNumberId);
    }
}

function sk_wa_coexistence_store_history_message(array $message, string $threadId, string $businessDisplay, int $vendorId, string $phoneNumberId): void
{
    $CI =& get_instance();
    if (!$CI || !isset($CI->Sk_Whatsapp_cloud_model)) {
        return;
    }
    $target = sk_wa_coexistence_history_message_target($message, $threadId, $businessDisplay);
    $peer = function_exists('sk_wa_cloud_normalize_phone')
        ? sk_wa_cloud_normalize_phone($target['peer'])
        : sk_wa_coexistence_digits($target['peer']);
    $wamid = trim((string)($message['id'] ?? ''));
    if ($peer === '' || $wamid === '') {
        return;
    }
    $parsed = sk_wa_coexistence_message_body($message);
    $CI->load->helper('sk_wa_inbox');
    $view = sk_wa_inbox_view(array(
        'type'     => $parsed['type'],
        'body'     => $parsed['body'],
        'raw_json' => $message,
    ));
    if (trim((string)($view['text'] ?? '')) !== '') {
        $parsed['body'] = (string)$view['text'];
    }
    if (!empty($view['kind']) && strlen((string)$view['kind']) <= 16) {
        $parsed['type'] = (string)$view['kind'];
    }
    $type = $parsed['type'];
    if (strlen($type) > 16) {
        $type = 'text';
    }
    $conv = $CI->Sk_Whatsapp_cloud_model->find_or_create_conversation($peer, '', $vendorId, $phoneNumberId);
    $CI->Sk_Whatsapp_cloud_model->add_synced_message((int)$conv['id'], array(
        'vendor_id'       => $vendorId,
        'phone_number_id' => $phoneNumberId,
        'wamid'           => $wamid,
        'direction'       => $target['direction'],
        'type'            => $type,
        'body'            => $parsed['body'],
        'media_id'        => $parsed['media_id'] !== '' ? $parsed['media_id'] : null,
        'status'          => sk_wa_coexistence_message_status($message, $target['direction']),
        'raw_json'        => json_encode($message, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'created_at'      => sk_wa_coexistence_message_time($message),
    ));
}

/**
 * @param array<int,array<string,mixed>> $edits
 */
function sk_wa_coexistence_apply_edits(array $edits): void
{
    if (!$edits) {
        return;
    }
    $CI =& get_instance();
    if (!$CI || !isset($CI->load)) {
        return;
    }
    $CI->load->model('Sk_Whatsapp_cloud_model');
    foreach ($edits as $message) {
        $type = strtolower((string)($message['type'] ?? ''));
        if ($type === 'revoke') {
            $wamid = trim((string)($message['revoke']['original_message_id'] ?? ''));
            if ($wamid !== '') {
                $CI->Sk_Whatsapp_cloud_model->update_synced_body($wamid, 'Message deleted', 'text');
            }
            continue;
        }
        if ($type !== 'edit') {
            continue;
        }
        $wamid = trim((string)($message['edit']['original_message_id'] ?? ''));
        $inner = is_array($message['edit']['message'] ?? null) ? $message['edit']['message'] : array();
        $parsed = sk_wa_coexistence_message_body($inner);
        if ($wamid !== '' && $parsed['body'] !== '') {
            $CI->Sk_Whatsapp_cloud_model->update_synced_body($wamid, $parsed['body'], $parsed['type']);
        }
    }
}
