<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Turn a stored WhatsApp message into the same bubble the phone shows:
 * image, catalog, reply buttons, list, and flow.
 */

function sk_wa_inbox_unwrap(array $raw): array
{
    if (isset($raw['message']) && is_array($raw['message'])) {
        $inner = $raw['message'];
        unset($raw['message']);
        $raw = array_merge($inner, $raw);
    }
    return $raw;
}

function sk_wa_inbox_decode_raw($rawJson): array
{
    if (is_array($rawJson)) {
        return sk_wa_inbox_unwrap($rawJson);
    }
    $text = trim((string)$rawJson);
    if ($text === '') {
        return [];
    }
    $decoded = json_decode($text, true);
    if (is_string($decoded)) {
        $decoded = json_decode($decoded, true);
    }
    return is_array($decoded) ? sk_wa_inbox_unwrap($decoded) : [];
}

/**
 * Media id or public link hidden in an image, video, file, or button-card header.
 *
 * @return array{kind:string,media_id:string,link:string}
 */
function sk_wa_inbox_media_ref(array $row): array
{
    $empty = ['kind' => '', 'media_id' => '', 'link' => ''];
    $raw = sk_wa_inbox_decode_raw($row['raw_json'] ?? []);
    $type = strtolower(trim((string)($raw['type'] ?? '')));
    $mediaKinds = ['image', 'video', 'audio', 'document', 'sticker'];
    if (in_array($type, $mediaKinds, true) && is_array($raw[$type] ?? null)) {
        return [
            'kind'     => $type,
            'media_id' => trim((string)($raw[$type]['id'] ?? '')),
            'link'     => trim((string)($raw[$type]['link'] ?? '')),
        ];
    }
    $header = is_array($raw['interactive']['header'] ?? null) ? $raw['interactive']['header'] : [];
    $headerType = strtolower(trim((string)($header['type'] ?? '')));
    if (in_array($headerType, ['image', 'video', 'document'], true) && is_array($header[$headerType] ?? null)) {
        return [
            'kind'     => $headerType,
            'media_id' => trim((string)($header[$headerType]['id'] ?? '')),
            'link'     => trim((string)($header[$headerType]['link'] ?? '')),
        ];
    }
    $storedId = trim((string)($row['media_id'] ?? ''));
    $storedUrl = trim((string)($row['media_url'] ?? ''));
    if ($storedId === '' && ctype_digit($storedUrl)) {
        $storedId = $storedUrl;
    }
    $doc = sk_wa_inbox_document($raw);
    if ($doc['id'] !== '' || $doc['link'] !== '') {
        return ['kind' => 'document', 'media_id' => $doc['id'], 'link' => $doc['link']];
    }
    $storedType = strtolower(trim((string)($row['type'] ?? '')));
    if ($storedId !== '' && in_array($storedType, $mediaKinds, true)) {
        return ['kind' => $storedType, 'media_id' => $storedId, 'link' => ''];
    }
    return $empty;
}

/**
 * @return array{id:string,link:string,filename:string,caption:string}
 */
function sk_wa_inbox_document(array $raw): array
{
    $raw = sk_wa_inbox_unwrap($raw);
    $empty = ['id' => '', 'link' => '', 'filename' => '', 'caption' => ''];
    $type = strtolower(trim((string)($raw['type'] ?? '')));
    if ($type === 'document' && is_array($raw['document'] ?? null)) {
        return sk_wa_inbox_document_node($raw['document']);
    }
    $template = is_array($raw['template'] ?? null) ? $raw['template'] : [];
    foreach ((array)($template['components'] ?? []) as $component) {
        if (!is_array($component) || strtolower((string)($component['type'] ?? '')) !== 'header') {
            continue;
        }
        foreach ((array)($component['parameters'] ?? []) as $param) {
            if (!is_array($param) || strtolower((string)($param['type'] ?? '')) !== 'document') {
                continue;
            }
            $node = is_array($param['document'] ?? null) ? $param['document'] : [];
            return sk_wa_inbox_document_node($node);
        }
    }
    return $empty;
}

/**
 * @param array<string,mixed> $node
 * @return array{id:string,link:string,filename:string,caption:string}
 */
function sk_wa_inbox_document_node(array $node): array
{
    $filename = trim((string)($node['filename'] ?? ''));
    if ($filename === '') {
        $filename = 'Document.pdf';
    }
    return [
        'id'       => trim((string)($node['id'] ?? '')),
        'link'     => trim((string)($node['link'] ?? '')),
        'filename' => $filename,
        'caption'  => trim((string)($node['caption'] ?? '')),
    ];
}

/**
 * @param array<string,mixed> $row
 * @return array<string,mixed>
 */
function sk_wa_inbox_view(array $row): array
{
    $raw = sk_wa_inbox_decode_raw($row['raw_json'] ?? []);
    $storedUrl = trim((string)($row['media_url'] ?? ''));
    $http = preg_match('#^https?://#i', $storedUrl) ? $storedUrl : '';
    $fallback = trim((string)($row['body'] ?? ''));
    if (isset($raw['mcp']) && is_array($raw['mcp']) && !isset($raw['type']) && !isset($raw['interactive'])) {
        return sk_wa_inbox_from_mcp($raw['mcp'], $http, $fallback);
    }
    $type = strtolower(trim((string)($raw['type'] ?? $row['type'] ?? 'text')));

    if (in_array($type, ['image', 'video', 'audio', 'document', 'sticker'], true)) {
        $node = is_array($raw[$type] ?? null) ? $raw[$type] : [];
        $link = trim((string)($node['link'] ?? ''));
        if ($http === '' && preg_match('#^https?://#i', $link)) {
            $http = $link;
        }
        $caption = trim((string)($node['caption'] ?? ''));
        $filename = trim((string)($node['filename'] ?? ''));
        if ($type === 'document') {
            if ($filename === '' || strcasecmp($filename, 'Document.pdf') === 0) {
                if (preg_match('/\.(pdf|docx?|xlsx?|pptx?|txt|csv)$/i', $fallback)) {
                    $filename = $fallback;
                } elseif ($filename === '') {
                    $filename = 'Document.pdf';
                }
            }
            if ($caption === '' && $fallback !== '' && strcasecmp($fallback, $filename) !== 0 && strcasecmp($fallback, 'document') !== 0) {
                $caption = $fallback;
            }
        }
        if ($caption === '' && $type !== 'document') {
            $caption = $fallback;
            if (in_array(strtolower($caption), [$type, 'image', 'video', 'audio', 'document', 'sticker'], true)) {
                $caption = '';
            }
        }
        return sk_wa_inbox_card($type, $caption, $http, [], [], [], '', $filename);
    }

    if ($type === 'interactive') {
        return sk_wa_inbox_interactive(is_array($raw['interactive'] ?? null) ? $raw['interactive'] : [], $fallback, $http);
    }
    if ($type === 'button') {
        $title = trim((string)($raw['button']['text'] ?? $fallback));
        return sk_wa_inbox_card('reply', $title, '', [], [], [], '');
    }
    if ($type === 'order') {
        return sk_wa_inbox_order(is_array($raw['order'] ?? null) ? $raw['order'] : [], $fallback);
    }
    if ($type === 'template') {
        $doc = sk_wa_inbox_document($raw);
        $name = trim((string)($raw['template']['name'] ?? ''));
        if ($doc['id'] !== '' || $doc['link'] !== '' || $doc['filename'] !== '') {
            $link = $doc['link'];
            if ($http === '' && preg_match('#^https?://#i', $link)) {
                $http = $link;
            }
            $text = $fallback;
            if ($text === '' || preg_match('/^(template|campaign)\s*:/i', $text)) {
                $text = $name !== '' ? $name : $doc['caption'];
            }
            return sk_wa_inbox_card('document', $text, $http, [], [], [], '', $doc['filename'] !== '' ? $doc['filename'] : 'Document.pdf');
        }
        $text = $fallback !== '' ? $fallback : ($name !== '' ? $name : 'Template');
        return sk_wa_inbox_card('template', $text, '', [], [], [], '');
    }
    if ($type === 'reaction') {
        $emoji = trim((string)($raw['reaction']['emoji'] ?? ''));
        return sk_wa_inbox_card('reaction', $emoji !== '' ? $emoji : '', '', [], [], [], '');
    }
    if ($type === 'location') {
        $loc = is_array($raw['location'] ?? null) ? $raw['location'] : [];
        $name = trim((string)($loc['name'] ?? ''));
        $addr = trim((string)($loc['address'] ?? ''));
        $lat = trim((string)($loc['latitude'] ?? ''));
        $lng = trim((string)($loc['longitude'] ?? ''));
        $text = $name;
        if ($addr !== '') {
            $text .= ($text !== '' ? "\n" : '') . $addr;
        }
        if ($lat !== '' && $lng !== '') {
            $text .= ($text !== '' ? "\n" : '') . $lat . ', ' . $lng;
        }
        return sk_wa_inbox_card('text', $text !== '' ? $text : $fallback, '', [], [], [], '');
    }
    if ($type === 'contacts') {
        $lines = [];
        foreach ((array)($raw['contacts'] ?? []) as $contact) {
            if (!is_array($contact)) {
                continue;
            }
            $name = trim((string)($contact['name']['formatted_name'] ?? ''));
            $phones = [];
            foreach ((array)($contact['phones'] ?? []) as $phone) {
                if (!is_array($phone)) {
                    continue;
                }
                $number = trim((string)($phone['phone'] ?? $phone['wa_id'] ?? ''));
                if ($number !== '') {
                    $phones[] = $number;
                }
            }
            $line = $name;
            if ($phones) {
                $line .= ($line !== '' ? "\n" : '') . implode(', ', $phones);
            }
            if ($line !== '') {
                $lines[] = $line;
            }
        }
        return sk_wa_inbox_card('text', $lines ? implode("\n", $lines) : $fallback, '', [], [], [], '');
    }

    $text = trim((string)($raw['text']['body'] ?? ''));
    if ($text === '') {
        $text = $fallback;
    }
    $flowCta = sk_wa_inbox_find_flow_cta($raw);
    if ($flowCta === '') {
        $flowCta = sk_wa_inbox_known_flow_cta($text, '');
    }
    if ($flowCta !== '') {
        return sk_wa_inbox_card('flow', $text, $http, [['title' => $flowCta, 'flow' => true]], [], [], '');
    }
    return sk_wa_inbox_card('text', $text, '', [], [], [], '');
}

function sk_wa_inbox_flow_cta(array $action, string $body, string $header): string
{
    $params = is_array($action['parameters'] ?? null) ? $action['parameters'] : [];
    foreach ([$params['flow_cta'] ?? '', $action['flow_cta'] ?? ''] as $cta) {
        $cta = trim((string)$cta);
        if ($cta !== '') {
            return $cta;
        }
    }
    $known = sk_wa_inbox_known_flow_cta($body, $header);
    if ($known !== '') {
        return $known;
    }
    if (!empty($params['flow_id']) || strtolower((string)($action['name'] ?? '')) === 'flow') {
        return 'Open';
    }
    return '';
}

function sk_wa_inbox_known_flow_cta(string $body, string $header): string
{
    $header = strtolower(trim($header));
    $body = strtolower(trim($body));
    if ($header === 'edit address' || strpos($body, 'update the delivery address') === 0) {
        return 'Edit address';
    }
    if ($header === 'delivery address' || strpos($body, 'enter the delivery address') === 0) {
        return 'Enter address';
    }
    if ($header === 'search product' || strpos($body, 'enter the product name') === 0) {
        return 'Search';
    }
    if ($header === 'track order' || strpos($body, 'enter the order number') === 0) {
        return 'Track';
    }
    if ($header === 'talk to team' || strpos($body, 'write your message') === 0) {
        return 'Write message';
    }
    return '';
}

function sk_wa_inbox_find_flow_cta(array $node): string
{
    if (isset($node['flow_cta']) && is_scalar($node['flow_cta'])) {
        $cta = trim((string)$node['flow_cta']);
        if ($cta !== '') {
            return $cta;
        }
    }
    foreach ($node as $value) {
        if (!is_array($value)) {
            continue;
        }
        $found = sk_wa_inbox_find_flow_cta($value);
        if ($found !== '') {
            return $found;
        }
    }
    return '';
}

/**
 * Keep the sent card when a later echo only has the text and dropped the button.
 *
 * @param array<string,mixed> $existing
 * @param array<string,mixed> $payload
 * @param array<string,mixed> $view
 */
function sk_wa_inbox_upgrade_message(array $existing, array $payload, array $view): void
{
    $old = sk_wa_inbox_view($existing);
    $score = static function (array $card): int {
        return count((array)($card['buttons'] ?? []))
            + count((array)($card['rows'] ?? []))
            + count((array)($card['products'] ?? []))
            + (trim((string)($card['header'] ?? '')) !== '' ? 1 : 0)
            + (trim((string)($card['media_url'] ?? '')) !== '' ? 1 : 0)
            + (trim((string)($card['filename'] ?? '')) !== '' ? 2 : 0);
    };
    if ($score($view) <= $score($old)) {
        return;
    }
    $CI =& get_instance();
    if (!$CI || !isset($CI->db)) {
        return;
    }
    $kind = (string)($view['kind'] ?? 'text');
    if ($kind === '' || strlen($kind) > 16) {
        $kind = 'text';
    }
    $CI->db->where('id', (int)$existing['id'])->update('wa_cloud_messages', [
        'type'     => $kind,
        'body'     => trim((string)($view['text'] ?? '')) !== '' ? (string)$view['text'] : (string)($existing['body'] ?? ''),
        'raw_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
}

/**
 * Write the exact interactive card (flow button, reply buttons, catalog) into the inbox.
 *
 * @param array<string,mixed> $payload
 * @param array<string,mixed> $result
 */
function sk_wa_inbox_store_outbound(string $to, array $payload, array $result, int $vendorId = 0, string $phoneNumberId = ''): void
{
    $CI =& get_instance();
    if (!$CI || !isset($CI->load)) {
        return;
    }
    $CI->load->helper('sk_whatsapp_cloud');
    $CI->load->model('Sk_Whatsapp_cloud_model');
    $phone = function_exists('sk_wa_cloud_normalize_phone') ? sk_wa_cloud_normalize_phone($to) : preg_replace('/\D+/', '', $to);
    $phone = $phone === null ? '' : $phone;
    if ($phone === '') {
        return;
    }
    $wamid = trim((string)($result['data']['messages'][0]['id'] ?? ''));
    $view = sk_wa_inbox_view(['raw_json' => $payload]);
    if ($wamid !== '') {
        $existing = $CI->Sk_Whatsapp_cloud_model->find_by_wamid($wamid);
        if ($existing) {
            sk_wa_inbox_upgrade_message($existing, $payload, $view);
            return;
        }
    }
    $kind = (string)($view['kind'] ?? 'text');
    if ($kind === '' || strlen($kind) > 16) {
        $kind = 'text';
    }
    $body = trim((string)($view['text'] ?? ''));
    if ($body === '' && !empty($view['buttons'][0]['title'])) {
        $body = (string)$view['buttons'][0]['title'];
    }
    $doc = $kind === 'document' ? sk_wa_inbox_document($payload) : ['id' => '', 'link' => '', 'filename' => ''];
    if ($body === '' && $doc['filename'] !== '') {
        $body = $doc['filename'];
    }
    $mediaUrl = preg_match('#^https?://#i', (string)$doc['link']) ? $doc['link'] : null;
    $conv = $CI->Sk_Whatsapp_cloud_model->find_or_create_conversation(
        $phone,
        '',
        $vendorId > 0 ? $vendorId : null,
        $phoneNumberId !== '' ? $phoneNumberId : null
    );
    $CI->Sk_Whatsapp_cloud_model->add_message((int)$conv['id'], [
        'vendor_id'       => $vendorId > 0 ? $vendorId : null,
        'phone_number_id' => $phoneNumberId !== '' ? $phoneNumberId : null,
        'wamid'           => $wamid !== '' ? $wamid : null,
        'direction'       => 'out',
        'type'            => $kind,
        'body'            => $body,
        'media_id'        => $doc['id'] !== '' ? $doc['id'] : null,
        'media_url'       => $mediaUrl,
        'status'          => !empty($result['success']) ? 'sent' : 'failed',
        'error_text'      => !empty($result['success']) ? null : (string)($result['message'] ?? 'Send failed'),
        'raw_json'        => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
}

/**
 * @param array<string,mixed> $inter
 * @return array<string,mixed>
 */
function sk_wa_inbox_interactive(array $inter, string $fallback, string $mediaUrl = ''): array
{
    $itype = strtolower(trim((string)($inter['type'] ?? '')));
    $body = trim((string)($inter['body']['text'] ?? ''));
    $footer = trim((string)($inter['footer']['text'] ?? ''));
    $header = '';
    $headerNode = is_array($inter['header'] ?? null) ? $inter['header'] : [];
    $headerType = strtolower(trim((string)($headerNode['type'] ?? '')));
    if ($headerType === 'text') {
        $header = trim((string)($headerNode['text'] ?? ''));
    } elseif (in_array($headerType, ['image', 'video', 'document'], true) && is_array($headerNode[$headerType] ?? null)) {
        $link = trim((string)($headerNode[$headerType]['link'] ?? ''));
        if ($mediaUrl === '' && preg_match('#^https?://#i', $link)) {
            $mediaUrl = $link;
        }
    }
    $action = is_array($inter['action'] ?? null) ? $inter['action'] : [];
    if ($itype === '') {
        $itype = strtolower(trim((string)($action['name'] ?? '')));
    }
    $flowCta = sk_wa_inbox_flow_cta($action, $body !== '' ? $body : $fallback, $header);

    if ($itype === 'button') {
        $buttons = [];
        foreach ((array)($action['buttons'] ?? []) as $button) {
            if (!is_array($button)) {
                continue;
            }
            $title = trim((string)($button['reply']['title'] ?? $button['title'] ?? ''));
            if ($title !== '') {
                $buttons[] = ['title' => $title];
            }
        }
        return sk_wa_inbox_card('buttons', $body !== '' ? $body : $fallback, $mediaUrl, $buttons, [], [], $header, '', $footer);
    }

    if ($itype === 'list') {
        $rows = [];
        foreach ((array)($action['sections'] ?? []) as $section) {
            if (!is_array($section)) {
                continue;
            }
            foreach ((array)($section['rows'] ?? []) as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $title = trim((string)($row['title'] ?? ''));
                if ($title === '') {
                    continue;
                }
                $rows[] = [
                    'title'       => $title,
                    'description' => trim((string)($row['description'] ?? '')),
                ];
            }
        }
        $cta = trim((string)($action['button'] ?? 'Menu'));
        return sk_wa_inbox_card('list', $body !== '' ? $body : $fallback, $mediaUrl, [['title' => $cta !== '' ? $cta : 'Menu']], $rows, [], $header, '', $footer);
    }

    $isCustomerReply = in_array($itype, ['button_reply', 'list_reply', 'nfm_reply'], true);
    $isOtherCard = in_array($itype, ['catalog_message', 'product', 'product_list', 'cta_url'], true);
    if (!$isCustomerReply && !$isOtherCard && ($itype === 'flow' || $itype === 'nfm' || $flowCta !== '')) {
        return sk_wa_inbox_card('flow', $body !== '' ? $body : $fallback, $mediaUrl, [[
            'title' => $flowCta !== '' ? $flowCta : 'Open',
            'flow'  => true,
        ]], [], [], $header, '', $footer);
    }

    if ($itype === 'cta_url') {
        $params = is_array($action['parameters'] ?? null) ? $action['parameters'] : [];
        $cta = trim((string)($params['display_text'] ?? 'Open'));
        $url = trim((string)($params['url'] ?? ''));
        return sk_wa_inbox_card('flow', $body !== '' ? $body : $fallback, $mediaUrl, [[
            'title' => $cta !== '' ? $cta : 'Open',
            'url'   => $url,
        ]], [], [], $header, '', $footer);
    }

    if (in_array($itype, ['catalog_message', 'product', 'product_list'], true)) {
        $products = sk_wa_inbox_products($action);
        $cta = $itype === 'catalog_message' ? 'View catalog' : 'View items';
        return sk_wa_inbox_card('catalog', $body !== '' ? $body : $fallback, $mediaUrl, [['title' => $cta]], [], $products, $header, '', $footer);
    }

    if ($itype === 'button_reply') {
        $title = trim((string)($inter['button_reply']['title'] ?? $fallback));
        return sk_wa_inbox_card('reply', $title, '', [], [], [], '');
    }
    if ($itype === 'list_reply') {
        $title = trim((string)($inter['list_reply']['title'] ?? ''));
        $desc = trim((string)($inter['list_reply']['description'] ?? ''));
        $text = $title !== '' ? $title : $fallback;
        if ($desc !== '') {
            $text .= "\n" . $desc;
        }
        return sk_wa_inbox_card('reply', $text, '', [], [], [], '');
    }
    if ($itype === 'nfm_reply') {
        $reply = is_array($inter['nfm_reply'] ?? null) ? $inter['nfm_reply'] : [];
        $text = sk_wa_inbox_flow_answers((string)($reply['response_json'] ?? ''));
        if ($text === '') {
            $text = $fallback !== '' ? $fallback : 'Flow submitted';
        }
        return sk_wa_inbox_card('reply', $text, '', [], [], [], '');
    }

    return sk_wa_inbox_card('text', $body !== '' ? $body : $fallback, $mediaUrl, [], [], [], $header, '', $footer);
}

/**
 * @param array<string,mixed> $action
 * @return array<int,array{id:string,title:string,image:string}>
 */
function sk_wa_inbox_products(array $action): array
{
    $products = [];
    $single = trim((string)($action['product_retailer_id'] ?? ''));
    if ($single !== '') {
        $products[] = ['id' => $single, 'title' => sk_wa_inbox_product_label($single), 'image' => ''];
    }
    foreach ((array)($action['sections'] ?? []) as $section) {
        if (!is_array($section)) {
            continue;
        }
        foreach ((array)($section['product_items'] ?? []) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $id = trim((string)($item['product_retailer_id'] ?? ''));
            if ($id === '') {
                continue;
            }
            $products[] = ['id' => $id, 'title' => sk_wa_inbox_product_label($id), 'image' => ''];
        }
    }
    return $products;
}

/**
 * Older inbox rows stored the send spec as {mcp: ...} instead of the WhatsApp payload.
 *
 * @param array<string,mixed> $spec
 * @return array<string,mixed>
 */
function sk_wa_inbox_from_mcp(array $spec, string $mediaUrl, string $fallback): array
{
    $type = strtolower(trim((string)($spec['type'] ?? 'text')));
    $header = trim((string)($spec['header'] ?? ''));
    $footer = trim((string)($spec['footer'] ?? ''));
    if ($type === 'image') {
        $url = trim((string)($spec['url'] ?? ''));
        if ($mediaUrl === '' && preg_match('#^https?://#i', $url)) {
            $mediaUrl = $url;
        }
        $caption = trim((string)($spec['caption'] ?? ''));
        if ($caption === '' && !in_array(strtolower($fallback), ['', 'image'], true)) {
            $caption = $fallback;
        }
        return sk_wa_inbox_card('image', $caption, $mediaUrl, [], [], [], '');
    }
    if ($type === 'buttons') {
        $buttons = [];
        foreach ((array)($spec['buttons'] ?? []) as $button) {
            if (!is_array($button)) {
                continue;
            }
            $title = trim((string)($button['title'] ?? ''));
            if ($title !== '') {
                $buttons[] = ['title' => $title];
            }
        }
        $body = trim((string)($spec['body'] ?? $fallback));
        return sk_wa_inbox_card('buttons', $body, $mediaUrl, $buttons, [], [], $header, '', $footer);
    }
    if ($type === 'list') {
        $rows = [];
        foreach ((array)($spec['sections'] ?? []) as $section) {
            if (!is_array($section)) {
                continue;
            }
            foreach ((array)($section['rows'] ?? []) as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $title = trim((string)($row['title'] ?? ''));
                if ($title === '') {
                    continue;
                }
                $rows[] = [
                    'title'       => $title,
                    'description' => trim((string)($row['description'] ?? '')),
                ];
            }
        }
        $cta = trim((string)($spec['button'] ?? 'Menu'));
        $body = trim((string)($spec['body'] ?? $fallback));
        return sk_wa_inbox_card('list', $body, $mediaUrl, [['title' => $cta !== '' ? $cta : 'Menu']], $rows, [], $header, '', $footer);
    }
    if ($type === 'cta') {
        $cta = trim((string)($spec['display_text'] ?? $spec['button'] ?? 'Open'));
        $url = trim((string)($spec['url'] ?? ''));
        $body = trim((string)($spec['body'] ?? $fallback));
        return sk_wa_inbox_card('flow', $body, $mediaUrl, [[
            'title' => $cta !== '' ? $cta : 'Open',
            'url'   => $url,
        ]], [], [], $header, '', $footer);
    }
    $text = trim((string)($spec['text'] ?? $spec['body'] ?? $fallback));
    return sk_wa_inbox_card('text', $text, '', [], [], [], '');
}

function sk_wa_inbox_product_label(string $retailerId): string
{
    if (preg_match('/^product_(\d+)(?:_v_\d+)?$/', $retailerId, $m)) {
        return 'Product ' . $m[1];
    }
    return $retailerId;
}

function sk_wa_inbox_flow_answers(string $json): string
{
    $json = trim($json);
    if ($json === '') {
        return '';
    }
    $data = json_decode($json, true);
    if (!is_array($data)) {
        return $json;
    }
    $lines = [];
    foreach ($data as $key => $value) {
        if (is_array($value) || is_object($value)) {
            continue;
        }
        $label = ucwords(str_replace(['_', '-'], ' ', (string)$key));
        $text = trim((string)$value);
        if ($text === '' || $label === '') {
            continue;
        }
        $lines[] = $label . ': ' . $text;
    }
    return implode("\n", $lines);
}

/**
 * @param array<string,mixed> $order
 * @return array<string,mixed>
 */
function sk_wa_inbox_order(array $order, string $fallback): array
{
    $products = [];
    foreach ((array)($order['product_items'] ?? []) as $item) {
        if (!is_array($item)) {
            continue;
        }
        $id = trim((string)($item['product_retailer_id'] ?? ''));
        $qty = max(1, (int)($item['quantity'] ?? 1));
        if ($id === '') {
            continue;
        }
        $products[] = [
            'id'    => $id,
            'title' => sk_wa_inbox_product_label($id) . ' × ' . $qty,
            'image' => '',
        ];
    }
    $text = $fallback !== '' ? $fallback : 'Catalog order';
    return sk_wa_inbox_card('order', $text, '', [], [], $products, 'Order');
}

/**
 * @param array<int,array{title:string}> $buttons
 * @param array<int,array{title:string,description?:string}> $rows
 * @param array<int,array{id:string,title:string,image:string}> $products
 * @return array<string,mixed>
 */
function sk_wa_inbox_card(string $kind, string $text, string $mediaUrl, array $buttons, array $rows, array $products, string $header, string $filename = '', string $footer = ''): array
{
    return [
        'kind'      => $kind,
        'text'      => $text,
        'header'    => $header,
        'footer'    => $footer,
        'media_url' => $mediaUrl,
        'filename'  => $filename,
        'buttons'   => $buttons,
        'rows'      => $rows,
        'products'  => $products,
        'quote_id'  => '',
        'quote'     => '',
        'emoji'     => '',
    ];
}

function sk_wa_inbox_same_phone(string $a, string $b): bool
{
    $da = preg_replace('/\D+/', '', $a);
    $db = preg_replace('/\D+/', '', $b);
    $da = $da === null ? '' : $da;
    $db = $db === null ? '' : $db;
    if ($da === '' || $db === '') {
        return false;
    }
    if ($da === $db) {
        return true;
    }
    return strlen($da) >= 10 && strlen($db) >= 10 && substr($da, -10) === substr($db, -10);
}

function sk_wa_inbox_quote_id(array $raw): string
{
    $raw = sk_wa_inbox_unwrap($raw);
    $id = trim((string)($raw['context']['id'] ?? ''));
    if ($id === '' && strtolower(trim((string)($raw['type'] ?? ''))) === 'reaction') {
        $id = trim((string)($raw['reaction']['message_id'] ?? ''));
    }
    return $id;
}

/**
 * Customer messages stay on the left. Shop replies stay on the right, including history
 * rows that were stored before the sender was known.
 */
function sk_wa_inbox_direction(array $row, string $customerPhone, string $businessPhone = ''): string
{
    $stored = strtolower(trim((string)($row['direction'] ?? 'in')));
    if (!in_array($stored, ['in', 'out'], true)) {
        $stored = 'in';
    }
    $raw = sk_wa_inbox_decode_raw($row['raw_json'] ?? []);
    $from = trim((string)($raw['from'] ?? ''));
    $to = trim((string)($raw['to'] ?? ''));
    if ($from === '' && $to === '') {
        return $stored;
    }
    if ($customerPhone !== '' && $from !== '' && sk_wa_inbox_same_phone($from, $customerPhone)) {
        return 'in';
    }
    if ($businessPhone !== '' && $from !== '' && sk_wa_inbox_same_phone($from, $businessPhone)) {
        return 'out';
    }
    if ($customerPhone !== '' && $from !== '' && !sk_wa_inbox_same_phone($from, $customerPhone)) {
        return 'out';
    }
    if ($customerPhone !== '' && $to !== '' && sk_wa_inbox_same_phone($to, $customerPhone)) {
        return 'out';
    }
    return $stored;
}
