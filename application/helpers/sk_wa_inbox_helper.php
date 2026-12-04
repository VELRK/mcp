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
    $storedType = strtolower(trim((string)($row['type'] ?? '')));
    if ($storedId !== '' && in_array($storedType, $mediaKinds, true)) {
        return ['kind' => $storedType, 'media_id' => $storedId, 'link' => ''];
    }
    return $empty;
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
        $name = trim((string)($raw['template']['name'] ?? ''));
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
    return sk_wa_inbox_card('text', $text, '', [], [], [], '');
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

    if ($itype === 'flow') {
        $params = is_array($action['parameters'] ?? null) ? $action['parameters'] : [];
        $cta = trim((string)($params['flow_cta'] ?? 'Open'));
        return sk_wa_inbox_card('flow', $body !== '' ? $body : $fallback, $mediaUrl, [['title' => $cta !== '' ? $cta : 'Open']], [], [], $header, '', $footer);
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
