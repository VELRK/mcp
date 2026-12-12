<?php
defined('BASEPATH') OR exit('No direct script access allowed');

function sk_mcp_tool_resolve_tenant($tenant = null): array {
    $CI =& get_instance();
    if (!isset($CI->Sk_Admin_model)) {
        $CI->load->model('Sk_Admin_model');
    }
    $settings = $CI->Sk_Admin_model->get_settings();

    $defaultTenant = (int)($settings['saas_default_vendor_id'] ?? $settings['tenant_id'] ?? $settings['vendor_id'] ?? 1);
    $raw = trim((string)($tenant ?? $_SERVER['HTTP_X_TENANT'] ?? $_SERVER['HTTP_X_STORE'] ?? ''));
    $resolved = $raw !== '' ? $raw : (string)$defaultTenant;
    $tenantId = (int)preg_replace('/[^0-9]/', '', $resolved);
    if ($tenantId <= 0) {
        $tenantId = $defaultTenant;
    }

    return [
        'tenant' => (string)$tenantId,
        'tenant_id' => $tenantId,
        'store' => (string)$tenantId,
        'resolved' => (string)$tenantId,
        'is_default' => $tenantId === $defaultTenant,
        'source' => $tenant !== null ? 'payload' : 'trusted_settings',
    ];
}

function sk_ai_product_is_active(array $product): bool {
    return strtolower(trim((string)($product['status'] ?? ''))) === 'active';
}

function sk_mcp_conversational_fillers(): array {
    return [
        'tell', 'me', 'show', 'give', 'details', 'detail', 'about', 'want', 'need',
        'looking', 'look', 'can', 'you', 'your', 'item', 'items', 'product', 'products',
        'prodct', 'prodcts', 'prdct', 'prdcts', 'prouct', 'proucts',
        'list', 'info', 'information', 'send', 'share', 'the', 'and', 'for', 'are',
        'stock', 'available', 'price', 'this', 'that', 'with', 'from', 'have', 'has',
        'more', 'image', 'images', 'photo', 'photos', 'picture', 'pictures', 'gallery',
        'please', 'all', 'any', 'some', 'what', 'which', 'how', 'much', 'cost', 'rate',
        'i', 'we', 'am', 'is', 'a', 'an', 'of', 'in', 'on', 'at', 'to', 'do', 'does',
        'our', 'these', 'those', 'there', 'here', 'see', 'buy', 'order', 'shop', 'menu', 'catalog', 'collection', 'options'
    ];
}

function sk_mcp_tool_parse_query(?string $query): array {
    $raw = trim((string)$query);
    if ($raw === '') {
        return [
            'query' => '',
            'terms' => [],
            'product_name' => '',
            'color' => '',
            'size' => '',
            'intent' => 'search',
        ];
    }

    $normalized = preg_replace('/[?!.]+$/u', '', $raw);
    $normalized = trim((string)$normalized);
    $lower = mb_strtolower($normalized, 'UTF-8');

    $tokens = preg_split('/[\s\-_,:;]+/', $lower, -1, PREG_SPLIT_NO_EMPTY);
    if ($tokens === false || empty($tokens)) {
        $tokens = [$lower];
    }

    $sizeAliases = [
        'xxs' => 'XXS', 'xs' => 'XS', 's' => 'S', 'm' => 'M', 'l' => 'L', 'xl' => 'XL',
        'xxl' => 'XXL', 'xxxl' => 'XXXL', 'one size' => 'One Size', 'free size' => 'Free Size',
        'os' => 'OS', 'size 1' => '1', 'size 2' => '2', 'size 3' => '3', 'size 4' => '4',
        'size 5' => '5', 'size 6' => '6', 'size 7' => '7', 'size 8' => '8', 'size 9' => '9',
    ];
    $colorAliases = [
        'black' => 'Black', 'white' => 'White', 'blue' => 'Blue', 'red' => 'Red', 'green' => 'Green',
        'yellow' => 'Yellow', 'pink' => 'Pink', 'purple' => 'Purple', 'orange' => 'Orange', 'brown' => 'Brown',
        'grey' => 'Grey', 'gray' => 'Gray', 'navy' => 'Navy', 'beige' => 'Beige', 'gold' => 'Gold',
        'silver' => 'Silver', 'olive' => 'Olive', 'maroon' => 'Maroon', 'teal' => 'Teal', 'cream' => 'Cream',
        'wine' => 'Wine', 'indigo' => 'Indigo', 'peach' => 'Peach', 'charcoal' => 'Charcoal',
    ];

    $size = '';
    foreach ($tokens as $token) {
        $tokenKey = trim($token);
        if (isset($sizeAliases[$tokenKey])) {
            $size = $sizeAliases[$tokenKey];
            break;
        }
    }

    $color = '';
    foreach ($tokens as $token) {
        $tokenKey = trim($token);
        if (isset($colorAliases[$tokenKey])) {
            $color = $colorAliases[$tokenKey];
            break;
        }
    }

    $conversationalFillers = sk_mcp_conversational_fillers();

    $filtered = [];
    foreach ($tokens as $token) {
        $token = trim($token);
        if ($token === '') {
            continue;
        }
        $ignore = array_key_exists($token, $sizeAliases) || array_key_exists($token, $colorAliases);
        if ($ignore) {
            continue;
        }
        if (in_array($token, $conversationalFillers, true)) {
            continue;
        }
        $filtered[] = $token;
    }

    $productName = trim(implode(' ', $filtered));

    return [
        'query' => $normalized,
        'terms' => $tokens,
        'product_name' => trim((string)$productName),
        'color' => $color,
        'size' => $size,
        'intent' => 'search',
    ];
}

function sk_mcp_tool_product_image_path(array $product): string {
    $images = is_array($product['images'] ?? null) ? $product['images'] : [];
    foreach ($images as $img) {
        if (!is_array($img)) {
            continue;
        }
        $path = trim((string)($img['image'] ?? ''));
        if ($path !== '') {
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
                return $path;
            }
        }
    }
    $thumb = trim((string)($product['thumbnail'] ?? ''));
    if ($thumb !== '') {
        $ext = strtolower(pathinfo($thumb, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
            return $thumb;
        }
    }
    foreach ($images as $img) {
        if (!is_array($img)) {
            continue;
        }
        $path = trim((string)($img['image'] ?? ''));
        if ($path !== '') {
            return $path;
        }
    }
    return $thumb;
}

function sk_mcp_tool_resolve_product_image_url(array $product): string {
    $path = sk_mcp_tool_product_image_path($product);
    return $path !== '' ? sk_mcp_tool_whatsapp_image_url($path) : '';
}

/** Main image, gallery rows, and variant photos, in that order, without duplicates. */
function sk_mcp_tool_product_gallery_paths(array $product): array {
    $paths = [];
    $push = static function (string $path) use (&$paths): void {
        $path = trim($path);
        if ($path === '' || in_array($path, $paths, true)) {
            return;
        }
        $paths[] = $path;
    };
    $push((string)($product['thumbnail'] ?? ''));
    foreach (is_array($product['images'] ?? null) ? $product['images'] : [] as $img) {
        if (!is_array($img)) {
            continue;
        }
        $push((string)($img['image'] ?? ''));
    }
    return array_slice($paths, 0, 10);
}

function sk_mcp_tool_is_catalog_request(string $query): bool {
    $q = mb_strtolower(trim($query), 'UTF-8');
    if ($q === '') {
        return true;
    }
    if (!preg_match('/\b(all|list|products?|prodcts?|prdcts?|proucts?|items?|catalog|menu|available|collection|details?|sarees?|options)\b/u', $q)) {
        return false;
    }
    $stripped = trim((string)preg_replace('/\b(show|me|all|the|your|list|of|products?|prodcts?|prdcts?|proucts?|items?|catalog|menu|available|what|do|you|have|please|stock|any|give|tell|detail|details|collection|options|our|see|share|send|item|items|saree|sarees)\b/u', ' ', $q));
    $stripped = trim((string)preg_replace('/[?!.,\-_]/u', ' ', $stripped));
    $stripped = trim((string)preg_replace('/\s+/u', ' ', $stripped));
    return $stripped === '';
}

function sk_mcp_tool_is_gallery_request(string $query): bool {
    return (bool)preg_match('/\b(more\s+(image|images|photo|photos|pic|pics|picture|pictures)|gallery|all\s+(image|images|photo|photos|picture|pictures)|show\s+(me\s+)?(more\s+)?(image|images|photo|photos|picture|pictures)|other\s+(image|images|photo|photos|picture|pictures))\b/i', $query);
}

function sk_mcp_tool_strip_gallery_words(string $query): string {
    $stripped = preg_replace('/\b(more|all|other|show|me|the|images|image|photos|photo|pictures|picture|pics|pic|gallery|of|please)\b/i', ' ', $query);
    return trim((string)preg_replace('/\s+/', ' ', (string)$stripped));
}

/**
 * WhatsApp card photos must be a public JPEG or PNG. WebP and other files are omitted
 * so the card text still sends instead of a blank card.
 */
function sk_mcp_tool_whatsapp_image_url(string $path, ?array $prod = null): string {
    $path = trim($path);
    if ($path !== '') {
        if (!preg_match('#^https?://#i', $path)) {
            $base = function_exists('base_url') ? base_url() : 'https://talkaipilot.com/';
            $base = rtrim($base, '/');
            if ($base === '' || stripos($base, 'localhost') !== false) {
                $base = 'https://talkaipilot.com';
            }
            $cleanPath = ltrim($path, '/');
            $localFile = (defined('FCPATH') ? FCPATH : '/var/www/mcp/') . $cleanPath;
            if (file_exists($localFile) && filesize($localFile) > 0) {
                $path = $base . '/' . $cleanPath;
            } else {
                $path = '';
            }
        }
        if ($path !== '') {
            if (stripos($path, 'http://') === 0) {
                $path = 'https://' . substr($path, 7);
            }
            $parts = parse_url($path);
            if (!empty($parts['host']) && !empty($parts['path'])) {
                $ext = strtolower(pathinfo($parts['path'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $segments = array_map(static function ($segment) {
                        return rawurlencode(rawurldecode($segment));
                    }, explode('/', $parts['path']));
                    return 'https://' . $parts['host'] . implode('/', $segments);
                }
            }
        }
    }

    // Fallback product gallery images (Unsplash CDN) when a product has no photos
    $name = strtolower(trim((string)($prod['name'] ?? '')));
    $fabric = strtolower(trim((string)($prod['fabric'] ?? '')));
    $category = strtolower(trim((string)($prod['category_name'] ?? '')));
    $combo = $name . ' ' . $fabric . ' ' . $category;

    if (strpos($combo, 'cotton') !== false || strpos($combo, 'handloom') !== false) {
        return 'https://images.unsplash.com/photo-1617627143750-d86bc21e42bb?auto=format&fit=crop&w=600&q=80';
    }
    if (strpos($combo, 'banarasi') !== false || strpos($combo, 'zari') !== false || strpos($combo, 'wedding') !== false || strpos($combo, 'kanjivaram') !== false || strpos($combo, 'silk') !== false) {
        return 'https://images.unsplash.com/photo-1610030469983-98e550d6193c?auto=format&fit=crop&w=600&q=80';
    }
    if (strpos($combo, 'casual') !== false || strpos($combo, 'daily') !== false || strpos($combo, 'georgette') !== false || strpos($combo, 'crepe') !== false) {
        return 'https://images.unsplash.com/photo-1609357605129-26f69add5d6e?auto=format&fit=crop&w=600&q=80';
    }
    if (strpos($combo, 'party') !== false || strpos($combo, 'designer') !== false || strpos($combo, 'chiffon') !== false) {
        return 'https://images.unsplash.com/photo-1610030469668-935cb31db8b6?auto=format&fit=crop&w=600&q=80';
    }

    return 'https://images.unsplash.com/photo-1610030469983-98e550d6193c?auto=format&fit=crop&w=600&q=80';
}

function sk_mcp_tool_plain_text(string $value, int $max = 360): string {
    $text = trim(html_entity_decode(strip_tags($value), ENT_QUOTES, 'UTF-8'));
    $text = trim((string)preg_replace('/\s+/u', ' ', $text));
    if ($text === '') {
        return '';
    }
    if (function_exists('mb_strlen') && mb_strlen($text, 'UTF-8') > $max) {
        return rtrim(mb_substr($text, 0, $max - 1, 'UTF-8')) . '…';
    }
    if (strlen($text) > $max) {
        return rtrim(substr($text, 0, $max - 3)) . '...';
    }
    return $text;
}

function sk_mcp_tool_product_specs(array $product): string {
    $parts = [];
    foreach (['color', 'sizes', 'pack_of', 'fabric', 'length', 'saree_length'] as $key) {
        $value = trim((string)($product[$key] ?? ''));
        if ($value !== '' && !in_array($value, $parts, true)) {
            $parts[] = $value;
        }
    }
    return implode(' · ', $parts);
}

/** Delivery line from the shop's saved charge. No arrival promise is invented. */
function sk_mcp_tool_delivery_footer(int $vendorId): string {
    $CI =& get_instance();
    $CI->load->helper(['sk_currency', 'sk_delivery']);
    if (!isset($CI->Sk_Admin_model)) {
        $CI->load->model('Sk_Admin_model');
    }
    $settings = isset($CI->Sk_Admin_model) ? $CI->Sk_Admin_model->get_settings() : [];
    $quote = sk_delivery_quote(1, is_array($settings) ? $settings : [], $vendorId, '');
    $flat = (float)($quote['flat_rate'] ?? 0);
    $freeAbove = (float)($quote['threshold'] ?? 0);
    if ($flat <= 0) {
        $line = 'Free delivery';
    } elseif ($freeAbove > 0) {
        $line = 'delivery ' . sk_mcp_tool_inr($flat) . ' · free over ' . sk_mcp_tool_inr($freeAbove);
    } else {
        $line = 'delivery ' . sk_mcp_tool_inr($flat);
    }
    return function_exists('mb_substr') ? mb_substr($line, 0, 60, 'UTF-8') : substr($line, 0, 60);
}

function sk_mcp_tool_inr(float $amount): string {
    $amount = round($amount, 2);
    if (abs($amount - round($amount)) < 0.001) {
        return '₹' . number_format($amount, 0);
    }
    return '₹' . number_format($amount, 2);
}

/** One ecommerce line: name, selected variant, quantity, amount. */
function sk_mcp_tool_line_text(string $name, string $variant, int $qty, float $amount): string {
    $lines = [trim($name) !== '' ? trim($name) : 'Product'];
    $variant = trim($variant);
    if ($variant !== '') {
        $lines[] = 'Variant: ' . $variant;
    }
    $lines[] = 'Qty ' . max(1, $qty);
    $lines[] = 'Amount ' . sk_mcp_tool_inr($amount);
    return implode("\n", $lines);
}

/**
 * Up to 10 variant rows for the WhatsApp list.
 *
 * @return array<int, array<string, mixed>>
 */
function sk_mcp_tool_variant_choices(array $variants): array {
    $out = [];
    foreach ($variants as $variant) {
        if (!is_array($variant)) {
            continue;
        }
        $id = (int)($variant['id'] ?? 0);
        $label = trim((string)($variant['label'] ?? ''));
        if ($id <= 0 || $label === '') {
            continue;
        }
        $price = (float)($variant['effective_price'] ?? 0);
        if ($price <= 0) {
            $sale = (float)($variant['sale_price'] ?? 0);
            $base = (float)($variant['price'] ?? 0);
            $price = ($sale > 0 && ($base <= 0 || $sale < $base)) ? $sale : $base;
        }
        $title = function_exists('mb_substr') ? mb_substr($label, 0, 24) : substr($label, 0, 24);
        $out[] = [
            'id'          => $id,
            'label'       => $label,
            'title'       => $title,
            'price'       => $price,
            'description' => sk_mcp_tool_inr($price),
            'image_url'   => sk_mcp_tool_whatsapp_image_url((string)($variant['image_url'] ?? $variant['image'] ?? '')),
        ];
        if (count($out) >= 10) {
            break;
        }
    }
    return $out;
}

/**
 * Build a WhatsApp native interactive list message payload (Option B).
 * Enforces WhatsApp Cloud API strict limits:
 * - header.text: max 60 chars
 * - body.text: max 1024 chars
 * - footer.text: max 60 chars
 * - action.button: max 20 chars
 * - section.title: max 24 chars
 * - row.title: max 24 chars
 * - row.description: max 72 chars
 * - total rows: max 10 across all sections
 *
 * @param array $products
 * @param string $shopName
 * @param string $footer
 * @return array
 */
function sk_mcp_tool_build_product_interactive_list(array $products, string $shopName = '', string $footer = '', string $productLabel = 'products'): array {
    $shopName = trim($shopName) !== '' ? trim($shopName) : 'Our Shop';
    $productLabel = trim($productLabel) !== '' ? trim($productLabel) : 'products';
    $headerText = function_exists('mb_substr') ? mb_substr($shopName . ' ' . ucfirst($productLabel), 0, 60) : substr($shopName . ' ' . ucfirst($productLabel), 0, 60);
    $bodyText = "Explore our collection of {$productLabel}.\nTap below to browse styles, options, and prices:";
    $footerText = trim($footer) !== '' ? $footer : 'Ask us about delivery options';
    $footerText = function_exists('mb_substr') ? mb_substr($footerText, 0, 60) : substr($footerText, 0, 60);
    $buttonText = function_exists('mb_substr') ? mb_substr('Browse ' . ucfirst($productLabel), 0, 20) : substr('Browse ' . ucfirst($productLabel), 0, 20);

    $silkRows = [];
    $dailyRows = [];
    $allRows = [];

    foreach (array_slice($products, 0, 10) as $idx => $p) {
        $pName = trim((string)($p['name'] ?? 'Product'));
        $price = (float)($p['price'] ?? 0);
        $priceStr = sk_mcp_tool_inr($price);
        $color = trim((string)($p['color'] ?? ''));
        
        $rowTitle = function_exists('mb_substr') ? mb_substr($pName, 0, 24) : substr($pName, 0, 24);
        $desc = $priceStr . ($color !== '' ? " · {$color}" : '');
        $rowDesc = function_exists('mb_substr') ? mb_substr($desc, 0, 72) : substr($desc, 0, 72);
        
        $row = [
            'id'          => (string)($p['sku'] ?? ('prod_' . ($p['id'] ?? ($idx + 1)))),
            'title'       => $rowTitle,
            'description' => $rowDesc,
        ];

        // Classify silk vs daily/cotton or all in one
        $lower = strtolower($pName);
        if (strpos($lower, 'silk') !== false || strpos($lower, 'zari') !== false || strpos($lower, 'crepe') !== false || strpos($lower, 'bridal') !== false || strpos($lower, 'tissue') !== false) {
            $silkRows[] = $row;
        } else {
            $dailyRows[] = $row;
        }
        $allRows[] = $row;
    }

    $labelTitle = function_exists('mb_substr') ? mb_substr(ucfirst($productLabel), 0, 24) : substr(ucfirst($productLabel), 0, 24);
    $sections = [];
    // Prefer a single industry-neutral section; split only when both groups exist.
    if (!empty($silkRows) && !empty($dailyRows) && (count($silkRows) + count($dailyRows) <= 10)) {
        $sections[] = [
            'title' => function_exists('mb_substr') ? mb_substr('Featured ' . $labelTitle, 0, 24) : substr('Featured ' . $labelTitle, 0, 24),
            'rows'  => $silkRows,
        ];
        $sections[] = [
            'title' => function_exists('mb_substr') ? mb_substr('More ' . $labelTitle, 0, 24) : substr('More ' . $labelTitle, 0, 24),
            'rows'  => $dailyRows,
        ];
    } else {
        $sections[] = [
            'title' => function_exists('mb_substr') ? mb_substr('Available ' . $labelTitle, 0, 24) : substr('Available ' . $labelTitle, 0, 24),
            'rows'  => $allRows,
        ];
    }

    return [
        'type'   => 'list',
        'header' => [
            'type' => 'text',
            'text' => $headerText,
        ],
        'body'   => [
            'text' => $bodyText,
        ],
        'footer' => [
            'text' => $footerText,
        ],
        'action' => [
            'button'   => $buttonText,
            'sections' => $sections,
        ],
    ];
}

function sk_mcp_tool_find_products(?string $query, ?array $tenant = null, int $limit = 5): array {
    $CI =& get_instance();
    if (!isset($CI->Sk_Product_model)) {
        $CI->load->model('Sk_Product_model');
    }

    $parsed = sk_mcp_tool_parse_query($query);
    $tenantInfo = sk_mcp_tool_resolve_tenant($tenant['tenant'] ?? null);
    $tenantId = (int)($tenant['tenant_id'] ?? $tenant['tenant'] ?? 0);

    $isCatReq = sk_mcp_tool_is_catalog_request((string)$query);
    $catalog = $isCatReq || ($parsed['product_name'] === '' && $parsed['color'] === '' && $parsed['size'] === '');

    $search = '';
    if (!$catalog) {
        $search = trim($parsed['product_name'] . ' ' . $parsed['color']);
        $search = trim((string)preg_replace('/\s+/', ' ', $search));
    }

    $filters = ['status' => 'active', 'search' => $catalog ? '' : $search, 'sort' => 'newest'];
    if ($tenantId > 0) {
        $filters['vendor_id'] = $tenantId;
    }

    $result = $CI->Sk_Product_model->get_all($filters, max(1, min(10, $limit)), 0);
    $items = is_array($result['data'] ?? null) ? $result['data'] : [];

    // Fallback 1: If multi-word search returned 0 items, try searching with individual significant words
    if (empty($items) && !$catalog && $search !== '') {
        $words = preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY);
        foreach ($words as $word) {
            if (strlen($word) < 3) continue;
            $filters['search'] = $word;
            $fallback = $CI->Sk_Product_model->get_all($filters, max(1, min(10, $limit)), 0);
            $fallbackItems = is_array($fallback['data'] ?? null) ? $fallback['data'] : [];
            if (!empty($fallbackItems)) {
                $items = $fallbackItems;
                break;
            }
        }
    }

    // Fallback 2: If still empty, return catalog products so customer always gets products
    if (empty($items)) {
        $filters['search'] = '';
        $fallback = $CI->Sk_Product_model->get_all($filters, max(1, min(10, $limit)), 0);
        $items = is_array($fallback['data'] ?? null) ? $fallback['data'] : [];
        $catalog = true;
    }

    $matchRows = [];

    foreach ($items as $product) {
        $pVendor = (int)($product['vendor_id'] ?? 0);
        // Strict vendor isolation — never leak other shops or unscoped rows.
        if ($tenantId > 0 && $pVendor !== $tenantId) {
            continue;
        }
        $productName = trim((string)($product['name'] ?? ''));
        $tags = trim((string)($product['tags'] ?? ''));
        $description = trim((string)($product['description'] ?? ''));
        $colorText = trim((string)($product['color'] ?? ''));
        $haystack = mb_strtolower(($productName . ' ' . $tags . ' ' . $description . ' ' . $colorText), 'UTF-8');

        $score = 0;
        if ($parsed['product_name'] !== '') {
            $pnLower = mb_strtolower($parsed['product_name'], 'UTF-8');
            if (stripos($haystack, $pnLower) !== false) {
                $score += 20;
            } else {
                $pnWords = preg_split('/\s+/', $pnLower, -1, PREG_SPLIT_NO_EMPTY);
                foreach ($pnWords as $pnw) {
                    if (strlen($pnw) >= 3 && stripos($haystack, $pnw) !== false) {
                        $score += 10;
                    }
                }
            }
        }
        $fillers = sk_mcp_conversational_fillers();
        foreach ($parsed['terms'] as $term) {
            $term = trim((string)$term);
            if (strlen($term) < 3 || in_array($term, $fillers, true)) {
                continue;
            }
            if (stripos($haystack, $term) !== false) {
                $score += 8;
            }
        }
        if ($parsed['color'] !== '' && stripos($haystack, mb_strtolower($parsed['color'], 'UTF-8')) !== false) {
            $score += 20;
        }

        $sizeMatch = false;
        $candidateSize = $parsed['size'];
        if ($candidateSize !== '') {
            $variantLabels = [];
            foreach (($product['variants'] ?? []) as $variant) {
                if (!empty($variant['label'])) {
                    $variantLabels[] = mb_strtolower((string)$variant['label'], 'UTF-8');
                }
                if (!empty($variant['sku'])) {
                    $variantLabels[] = mb_strtolower((string)$variant['sku'], 'UTF-8');
                }
            }
            if (!empty($variantLabels)) {
                foreach ($variantLabels as $label) {
                    if (stripos($label, mb_strtolower($candidateSize, 'UTF-8')) !== false) {
                        $sizeMatch = true;
                        break;
                    }
                }
            }
        }
        if ($candidateSize !== '' && $sizeMatch) {
            $score += 25;
        }

        if (!$catalog) {
            $distinctiveTerms = [];
            foreach ($parsed['terms'] as $term) {
                $term = trim((string)$term);
                if (strlen($term) < 3 || in_array($term, $fillers, true)) continue;
                if (in_array($term, ['saree', 'sarees', 'jewellery', 'jewelry', 'grocery', 'electronics', 'device', 'devices', 'cloth', 'clothes', 'dress', 'item', 'product', 'prodct'], true)) continue;
                $distinctiveTerms[] = $term;
            }
            if (!empty($distinctiveTerms)) {
                $hasDistinctiveMatch = false;
                foreach ($distinctiveTerms as $dt) {
                    if (stripos($haystack, $dt) !== false) {
                        $hasDistinctiveMatch = true;
                        break;
                    }
                }
                if (!$hasDistinctiveMatch) {
                    continue;
                }
            }
        }

        if ($catalog) {
            $score = max($score, 1);
        }
        if ($score <= 0) {
            continue;
        }

        $stocks = array_map(static function ($v) {
            return (int)($v['stock'] ?? 0);
        }, $product['variants'] ?? []);
        $availableStock = !empty($stocks) ? max($stocks) : (int)($product['stock'] ?? 0);
        $basePrice = (float)($product['price'] ?? 0);
        $displayPrice = isset($product['effective_price']) ? (float)$product['effective_price'] : $basePrice;
        if ($displayPrice <= 0) {
            $displayPrice = $basePrice;
        }

        if (strtolower(trim((string)($product['status'] ?? ''))) !== 'active') {
            continue;
        }

        $matchRows[] = [
            'id' => (int)($product['id'] ?? 0),
            'vendor_id' => (int)($product['vendor_id'] ?? 0),
            'name' => (string)($product['name'] ?? ''),
            'sku' => (string)($product['sku'] ?? ''),
            'color' => trim((string)($product['color'] ?? '')),
            'sizes' => trim((string)($product['sizes'] ?? '')),
            'size' => $candidateSize !== '' && $sizeMatch ? $candidateSize : '',
            'pack_of' => trim((string)($product['pack_of'] ?? '')),
            'length' => trim((string)($product['length'] ?? $product['saree_length'] ?? '')),
            'fabric' => trim((string)($product['fabric'] ?? '')),
            'shipping_mode' => (string)($product['shipping_mode'] ?? 'default'),
            'available' => $availableStock > 0,
            'stock' => $availableStock,
            'price' => $displayPrice,
            'mrp' => $basePrice > $displayPrice ? $basePrice : 0,
            'currency' => 'INR',
            'status' => 'active',
            'match_score' => $score,
            'slug' => (string)($product['slug'] ?? ''),
            'image' => sk_mcp_tool_product_image_path($product),
            'gallery' => sk_mcp_tool_product_gallery_paths($product),
            'variants' => sk_mcp_tool_variant_choices(is_array($product['variants'] ?? null) ? $product['variants'] : []),
            'description' => sk_mcp_tool_plain_text((string)(($product['short_desc'] ?? '') !== '' ? $product['short_desc'] : ($product['description'] ?? ''))),
            'specs' => sk_mcp_tool_product_specs($product),
        ];
    }

    usort($matchRows, static function ($a, $b) {
        return ($b['match_score'] ?? 0) <=> ($a['match_score'] ?? 0);
    });

    $results = array_slice($matchRows, 0, max(1, min(10, $limit)));

    return [
        'tenant' => $tenantInfo,
        'query' => $parsed['query'],
        'parsed' => $parsed,
        'count' => count($results),
        'results' => $results,
    ];
}

function sk_ai_normalize_whatsapp_message(array $payload): array {
    $messageId = trim((string)($payload['message_id'] ?? $payload['messageId'] ?? $payload['id'] ?? ''));
    $phoneNumberId = trim((string)($payload['phone_number_id'] ?? $payload['phoneNumberId'] ?? $payload['phone_number'] ?? ''));
    $customerPhone = trim((string)($payload['customer_phone'] ?? $payload['customerPhone'] ?? $payload['from'] ?? ''));
    $messageType = strtolower((string)($payload['message_type'] ?? $payload['type'] ?? 'text'));
    $text = trim((string)($payload['text'] ?? $payload['body'] ?? $payload['message'] ?? ''));
    if ($messageType === '') {
        $messageType = $text !== '' ? 'text' : 'unknown';
    }
    if ($customerPhone !== '' && !preg_match('/^\+?\d{8,15}$/', $customerPhone)) {
        $customerPhone = preg_replace('/[^0-9]/', '', $customerPhone);
    }

    $out = [
        'message_id' => $messageId,
        'phone_number_id' => $phoneNumberId,
        'customer_phone' => $customerPhone,
        'message_type' => $messageType,
        'text' => $text,
        'media_id' => $payload['media_id'] ?? $payload['mediaId'] ?? null,
        'timestamp' => $payload['timestamp'] ?? date('c'),
    ];

    if ($out['customer_phone'] === '' && !empty($payload['customer']['phone'])) {
        $out['customer_phone'] = trim((string)$payload['customer']['phone']);
    }
    if ($out['message_id'] === '' && !empty($payload['meta']['message_id'])) {
        $out['message_id'] = trim((string)$payload['meta']['message_id']);
    }

    return $out;
}

function sk_ai_tenant_resolve(array $message = [], ?array $settings = null): array {
    $CI =& get_instance();
    if (!isset($CI->Sk_Admin_model)) {
        $CI->load->model('Sk_Admin_model');
    }
    $settings = $settings ?? $CI->Sk_Admin_model->get_settings();
    $CI->load->helper('sk_whatsapp_cloud');

    $phoneNumberId = trim((string)($message['phone_number_id'] ?? ''));
    $customerPhone = trim((string)($message['customer_phone'] ?? ''));
    $tenantId = 0;
    $shopName = '';
    $source = 'unresolved';

    if ($phoneNumberId !== '') {
        $match = sk_wa_cloud_resolve_vendor_from_phone($phoneNumberId, $settings);
        if ($match && (int)($match['vendor_id'] ?? 0) > 0) {
            $tenantId = (int)$match['vendor_id'];
            $source = 'phone_number_id';
        }
    }
    if ($tenantId < 1) {
        $fromMessage = (int)($message['vendor_id'] ?? $message['tenant_id'] ?? 0);
        if ($fromMessage > 0) {
            $tenantId = $fromMessage;
            $source = 'message_vendor';
        }
    }
    if ($tenantId > 0 && $CI->db->table_exists('vendor_stores')) {
        $store = $CI->db->select('store_name')->where('vendor_id', $tenantId)->limit(1)->get('vendor_stores')->row_array();
        $shopName = trim((string)($store['store_name'] ?? ''));
        if ($shopName !== '' && strcasecmp($shopName, 'Default Store') === 0) {
            $shopName = '';
        }
    }
    if ($shopName === '' && $tenantId > 0 && $CI->db->table_exists('vendors')) {
        $vendor = $CI->db->select('business_name, owner_name')->where('id', $tenantId)->limit(1)->get('vendors')->row_array();
        $shopName = trim((string)($vendor['business_name'] ?? $vendor['owner_name'] ?? ''));
    }

    return [
        'tenant_id' => $tenantId,
        'shop_name' => $shopName !== '' ? $shopName : ($tenantId > 0 ? 'this shop' : ''),
        'phone_number_id' => $phoneNumberId,
        'customer_phone' => $customerPhone,
        'source' => $source,
    ];
}

function sk_ai_order_in_shop(array $order, int $tenantId): bool {
    if ($tenantId < 1) {
        return false;
    }
    if ((int)($order['vendor_id'] ?? 0) === $tenantId) {
        return true;
    }
    $CI =& get_instance();
    $orderId = (int)($order['id'] ?? 0);
    if ($orderId < 1) {
        return false;
    }
    if ($CI->db->table_exists('order_items') && $CI->db->field_exists('vendor_id', 'order_items')) {
        $hit = $CI->db->where('order_id', $orderId)->where('vendor_id', $tenantId)->limit(1)->get('order_items')->row_array();
        if ($hit) {
            return true;
        }
    }
    if ($CI->db->table_exists('order_items') && $CI->db->table_exists('products') && $CI->db->field_exists('vendor_id', 'products')) {
        $hit = $CI->db->select('oi.id')
            ->from('order_items oi')
            ->join('products p', 'p.id = oi.product_id', 'inner')
            ->where('oi.order_id', $orderId)
            ->where('p.vendor_id', $tenantId)
            ->limit(1)
            ->get()
            ->row_array();
        return !empty($hit);
    }
    return false;
}

function sk_ai_mcp_tool_registry(): array {
    return [
        // Customer
        'identify_customer',
        'create_customer',
        'update_customer',
        'get_customer',
        'save_customer', // legacy alias
        // Catalog
        'get_main_menu',
        'get_categories',
        'get_offers',
        'search_products',
        'get_product',
        'get_product_price',
        'get_product_details',
        'get_product_variants',
        'check_stock',
        'list_categories',
        // Cart / order
        'calculate_cart',
        'calculate_order_total',
        'calculate_shipping',
        'calculate_tax',
        'create_cart',
        'add_to_cart',
        'update_cart',
        // Multi-item Cart Management (Meta Business Agent standard)
        'get_cart',
        'add_cart_item',
        'update_cart_item',
        'apply_discount_code',
        'create_order',
        'confirm_order_summary',
        'get_order',
        'update_order',
        'get_order_status',
        // Payment / invoice
        'create_payment_link',
        'get_payment_status',
        'generate_invoice',
        'get_invoice',
        // Ops
        'get_delivery_status',
        'handover_to_human',
        'human_handoff', // legacy alias
        'get_tenant_config',
        'save_conversation_state',
    ];
}

function sk_ai_get_customer_by_phone(string $phone, ?int $tenantId = null): array {
    $phone = trim((string)$phone);
    if ($phone === '') {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'PHONE_REQUIRED', 'message' => 'Phone number is required.']];
    }

    $CI =& get_instance();
    if (!isset($CI->Sk_User_model)) {
        $CI->load->model('Sk_User_model');
    }

    $user = $CI->Sk_User_model->get_by_phone($phone);
    if (!$user) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'CUSTOMER_NOT_FOUND', 'message' => 'Customer not found for this phone number.']];
    }

    $addresses = $CI->Sk_User_model->get_addresses((int)$user['id']);
    $defaultAddress = null;
    foreach ($addresses as $addr) {
        if (!empty($addr['is_default'])) {
            $defaultAddress = $addr;
            break;
        }
    }
    if ($defaultAddress === null && !empty($addresses)) {
        $defaultAddress = $addresses[0];
    }

    $userVendor = (int)($user['vendor_id'] ?? 0);
    $tenant = (int)($tenantId ?? 0);
    // A customer tagged to another shop must not be reused in this Business Agent chat.
    if ($tenant > 0 && $userVendor > 0 && $userVendor !== $tenant) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'CUSTOMER_OTHER_SHOP', 'message' => 'Customer not found for this shop.']];
    }

    return [
        'success' => true,
        'data' => [
            'tenant_id' => $tenant > 0 ? $tenant : $userVendor,
            'vendor_id' => $userVendor > 0 ? $userVendor : $tenant,
            'customer_id' => (int)$user['id'],
            'name' => trim((string)($user['name'] ?? $user['full_name'] ?? '')),
            'phone' => trim((string)($user['phone'] ?? $phone)),
            'email' => trim((string)($user['email'] ?? '')),
            'status' => (int)($user['status'] ?? 1),
            'address' => $defaultAddress,
            'addresses' => $addresses,
        ],
        'error' => null,
    ];
}

function sk_ai_store_customer_address(int $userId, string $name, string $phone, array $addr): void {
    $line1 = trim((string)($addr['line1'] ?? ''));
    $pincode = preg_replace('/\D+/', '', (string)($addr['pincode'] ?? '')) ?? '';
    if ($userId < 1 || $line1 === '' || strlen($pincode) !== 6) {
        return;
    }
    $CI =& get_instance();
    if (!isset($CI->Sk_User_model)) {
        $CI->load->model('Sk_User_model');
    }
    $existing = $CI->db->where('user_id', $userId)
        ->where('address_type', 'shipping')
        ->order_by('is_default', 'DESC')
        ->order_by('id', 'DESC')
        ->limit(1)
        ->get('addresses')
        ->row_array();
    $CI->Sk_User_model->save_address([
        'id'           => (int)($existing['id'] ?? 0),
        'user_id'      => $userId,
        'full_name'    => $name !== '' ? $name : 'Customer',
        'phone'        => $phone,
        'line1'        => $line1,
        'line2'        => trim((string)($addr['line2'] ?? '')),
        'city'         => trim((string)($addr['city'] ?? '')) ?: 'NA',
        'state'        => trim((string)($addr['state'] ?? '')) ?: 'NA',
        'pincode'      => $pincode,
        'country'      => 'India',
        'label'        => 'Home',
        'address_type' => 'shipping',
        'is_default'   => 1,
    ]);
}

function sk_ai_save_customer(array $data, ?int $tenantId = null): array {
    $CI =& get_instance();
    if (!isset($CI->Sk_User_model)) {
        $CI->load->model('Sk_User_model');
    }

    $phone = trim((string)($data['phone'] ?? $data['customer_phone'] ?? ''));
    $name = trim((string)($data['name'] ?? $data['full_name'] ?? ''));
    $vendorId = (int)($tenantId ?? 0);
    if ($vendorId < 1) {
        $vendorId = (int)($data['vendor_id'] ?? $data['tenant_id'] ?? $data['tenant'] ?? 0);
    }
    if ($phone === '') {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'PHONE_REQUIRED', 'message' => 'Phone number is required.']];
    }
    if ($vendorId < 1) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'VENDOR_REQUIRED', 'message' => 'Shop vendor_id is required to save a customer from chat.']];
    }
    $hasVendorCol = $CI->db->field_exists('vendor_id', 'users');

    $existing = $CI->Sk_User_model->get_by_phone($phone);
    if ($existing) {
        $update = [];
        if ($name !== '') {
            $update['name'] = $name;
        }
        if (!empty($data['email'])) {
            $update['email'] = trim((string)$data['email']);
        }
        if (!empty($data['status'])) {
            $update['status'] = (int)$data['status'];
        }
        // Attach the shop when the row has no vendor yet. Do not move a customer that already belongs to another shop.
        if ($hasVendorCol) {
            $currentVendor = (int)($existing['vendor_id'] ?? 0);
            if ($currentVendor < 1) {
                $update['vendor_id'] = $vendorId;
            } elseif ($currentVendor !== $vendorId) {
                return ['success' => false, 'data' => null, 'error' => ['code' => 'CUSTOMER_OTHER_SHOP', 'message' => 'This phone already belongs to another shop.']];
            }
        }
        if (!empty($update)) {
            $CI->Sk_User_model->update((int)$existing['id'], $update);
        }
        if (is_array($data['address'] ?? null)) {
            sk_ai_store_customer_address((int)$existing['id'], $name !== '' ? $name : (string)($existing['name'] ?? ''), $phone, $data['address']);
        }
        $customer = $CI->Sk_User_model->get_by_id((int)$existing['id']);
        return ['success' => true, 'data' => ['tenant_id' => $vendorId, 'vendor_id' => $vendorId, 'customer_id' => (int)$customer['id'], 'name' => trim((string)($customer['name'] ?? $name)), 'phone' => $phone], 'error' => null];
    }

    $create = [
        'name' => $name !== '' ? $name : 'Customer',
        'email' => !empty($data['email']) ? trim((string)$data['email']) : null,
        'phone' => $phone,
        'status' => 1,
    ];
    if ($hasVendorCol) {
        $create['vendor_id'] = $vendorId;
    }
    $newId = $CI->Sk_User_model->create($create);

    if (is_array($data['address'] ?? null)) {
        sk_ai_store_customer_address((int)$newId, $name, $phone, $data['address']);
    }

    return ['success' => true, 'data' => ['tenant_id' => $vendorId, 'vendor_id' => $vendorId, 'customer_id' => (int)$newId, 'name' => $name !== '' ? $name : 'Customer', 'phone' => $phone], 'error' => null];
}

function sk_ai_get_product_variants(int $productId, ?int $tenantId = null): array {
    if ($productId <= 0) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'INVALID_PRODUCT', 'message' => 'product_id is required.']];
    }

    $CI =& get_instance();
    if (!isset($CI->Sk_Product_model)) {
        $CI->load->model('Sk_Product_model');
    }
    $product = $CI->Sk_Product_model->get_by_id($productId);
    if (!$product || !sk_ai_product_is_active($product)) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'PRODUCT_NOT_FOUND', 'message' => 'Product not found.']];
    }

    $variants = is_array($product['variants'] ?? null) ? $product['variants'] : [];
    return [
        'success' => true,
        'data' => [
            'tenant_id' => $tenantId ?? 0,
            'product_id' => (int)($product['id'] ?? $productId),
            'name' => (string)($product['name'] ?? ''),
            'variants' => $variants,
            'count' => count($variants),
        ],
        'error' => null,
    ];
}

function sk_ai_calculate_cart(array $items, ?int $tenantId = null, string $state = ''): array {
    $lines = is_array($items) ? $items : [];
    if (empty($lines)) {
        return ['success' => true, 'data' => ['tenant_id' => $tenantId ?? 0, 'subtotal' => 0.0, 'shipping' => 0.0, 'tax' => 0.0, 'total' => 0.0, 'items' => []], 'error' => null];
    }

    $CI =& get_instance();
    if (!isset($CI->Sk_Product_model)) {
        $CI->load->model('Sk_Product_model');
    }

    $subtotal = 0.0;
    $shipLines = [];
    $taxHints = [];
    foreach ($lines as $line) {
        $productId = (int)($line['product_id'] ?? 0);
        $qty = max(1, (int)($line['quantity'] ?? 1));
        if ($productId <= 0) {
            continue;
        }
        $product = $CI->Sk_Product_model->get_by_id($productId);
        if (!$product || !sk_ai_product_is_active($product)) {
            continue;
        }
        if ($tenantId && (int)($product['vendor_id'] ?? 0) !== (int)$tenantId) {
            continue;
        }
        $variantId = !empty($line['variant_id']) ? (int)$line['variant_id'] : null;
        $variant = null;
        if ($variantId) {
            foreach (($product['variants'] ?? []) as $v) {
                if ((int)($v['id'] ?? 0) === $variantId) {
                    $variant = $v;
                    break;
                }
            }
        }
        $unitPrice = $variant
            ? ((float)($variant['effective_price'] ?? $variant['sale_price'] ?? $variant['price'] ?? 0))
            : ((float)($product['effective_price'] ?? $product['sale_price'] ?? $product['price'] ?? 0));
        $lineAmount = round($unitPrice * $qty, 2);
        $subtotal += $lineAmount;
        $mode = strtolower(trim((string)($product['shipping_mode'] ?? 'default')));
        if (!in_array($mode, ['default', 'free', 'fixed'], true)) {
            $mode = 'default';
        }
        $shipLines[] = [
            'amount' => $lineAmount,
            'qty' => $qty,
            'shipping_mode' => $mode,
            'shipping_fixed' => $product['shipping_fixed'] ?? null,
            'vendor_id' => (int)($product['vendor_id'] ?? $tenantId ?? 0),
        ];
        $taxHints[] = [
            'amount' => $lineAmount,
            'tax_rate' => array_key_exists('tax_rate', $product) && $product['tax_rate'] !== null && $product['tax_rate'] !== ''
                ? (float)$product['tax_rate']
                : null,
        ];
    }

    $settings = [];
    if (!isset($CI->Sk_Admin_model)) {
        $CI->load->model('Sk_Admin_model');
    }
    $settings = $CI->Sk_Admin_model->get_settings();
    $CI->load->helper(['sk_currency', 'sk_delivery', 'sk_tax']);
    $vid = (int)($tenantId ?? 0);
    $quote = function_exists('sk_delivery_quote_cart')
        ? sk_delivery_quote_cart($shipLines, $settings, $vid, $state)
        : sk_delivery_quote($subtotal, $settings, $vid, $state);
    $shipping = (float)$quote['shipping'];
    $taxQuote = sk_tax_quote($subtotal, $settings, $vid, $state, $taxHints);
    $tax = (float)$taxQuote['tax'];
    $total = $subtotal + $shipping + $tax;

    return [
        'success' => true,
        'data' => [
            'tenant_id' => $tenantId ?? 0,
            'subtotal' => round($subtotal, 2),
            'shipping' => round($shipping, 2),
            'shipping_detail' => (string)($quote['detail'] ?? $quote['message'] ?? $quote['source'] ?? ''),
            'shipping_message' => (string)($quote['message'] ?? ''),
            'tax' => round($tax, 2),
            'tax_detail' => (string)($taxQuote['detail'] ?? ''),
            'tax_breakdown' => [
                'cgst' => $taxQuote['cgst'],
                'sgst' => $taxQuote['sgst'],
                'igst' => $taxQuote['igst'],
                'extras' => $taxQuote['extras'],
                'rate' => $taxQuote['rate'],
                'same_state' => $taxQuote['same_state'],
            ],
            'total' => round($total, 2),
            'items' => $lines,
        ],
        'error' => null,
    ];
}

function sk_ai_get_order_status(int $orderId, ?int $tenantId = null): array {
    if ($orderId <= 0) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'INVALID_ORDER', 'message' => 'order_id is required.']];
    }

    $CI =& get_instance();
    if (!isset($CI->Sk_Order_model)) {
        $CI->load->model('Sk_Order_model');
    }
    $order = $CI->Sk_Order_model->get_by_id($orderId);
    if (!$order) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'ORDER_NOT_FOUND', 'message' => 'Order not found.']];
    }
    if ($tenantId > 0 && !sk_ai_order_in_shop($order, (int)$tenantId)) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'ORDER_FORBIDDEN', 'message' => 'That order is not from this shop.']];
    }

    return [
        'success' => true,
        'data' => [
            'tenant_id' => $tenantId ?? 0,
            'order_id' => (int)$order['id'],
            'order_number' => (string)($order['order_number'] ?? ''),
            'status' => (string)($order['status'] ?? 'pending'),
            'payment_status' => (string)($order['payment_status'] ?? 'pending'),
            'total' => (float)($order['total'] ?? 0),
            'shipping_phone' => (string)($order['shipping_phone'] ?? ''),
        ],
        'error' => null,
    ];
}

function sk_ai_generate_invoice(int $orderId, ?int $tenantId = null): array {
    if ($orderId <= 0) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'INVALID_ORDER', 'message' => 'order_id is required.']];
    }

    $CI =& get_instance();
    if (!isset($CI->Sk_Order_model)) {
        $CI->load->model('Sk_Order_model');
    }
    $order = $CI->Sk_Order_model->get_by_id($orderId);
    if (!$order) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'ORDER_NOT_FOUND', 'message' => 'Order not found.']];
    }

    $CI->load->helper(['sk_invoice', 'sk_invoice_pdf']);
    $settings = $CI->Sk_Admin_model->get_settings();
    $invoice = sk_invoice_build($order, $settings);

    return [
        'success' => true,
        'data' => [
            'tenant_id' => $tenantId ?? 0,
            'order_id' => (int)$order['id'],
            'order_number' => (string)($invoice['order_number'] ?? $order['order_number'] ?? ''),
            'invoice_no' => (string)($invoice['invoice_no'] ?? ''),
            'total' => (float)($invoice['total'] ?? $order['total'] ?? 0),
            'view_url' => site_url('invoice/view/' . (int)$order['id'] . '/' . sk_invoice_public_token((int)$order['id'], (string)($order['order_number'] ?? ''))),
            'download_url' => site_url('invoice/download/' . (int)$order['id'] . '/' . sk_invoice_public_token((int)$order['id'], (string)($order['order_number'] ?? ''))),
        ],
        'error' => null,
    ];
}

function sk_ai_get_delivery_status(int $orderId, ?int $tenantId = null): array {
    if ($orderId <= 0) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'INVALID_ORDER', 'message' => 'order_id is required.']];
    }

    $status = sk_ai_get_order_status($orderId, $tenantId);
    if (!$status['success']) {
        return $status;
    }
    $state = (string)($status['data']['status'] ?? 'pending');
    $delivery = in_array($state, ['shipped', 'delivered'], true) ? $state : 'pending';
    return [
        'success' => true,
        'data' => [
            'tenant_id' => $tenantId ?? 0,
            'order_id' => (int)$orderId,
            'status' => $delivery,
            'tracking_status' => $delivery,
            'message' => $delivery === 'pending' ? 'Order is still being processed.' : ('Order is ' . $delivery . '.'),
        ],
        'error' => null,
    ];
}

function sk_ai_human_handoff(array $context = [], ?int $tenantId = null): array {
    $data = is_array($context) ? $context : [];
    $reason = trim((string)($data['reason'] ?? $data['summary'] ?? 'Customer requested human support.'));
    if (!empty($data['summary']) && empty($data['reason'])) {
        $reason = trim((string)$data['summary']);
    }
    $phone = trim((string)($data['customer_phone'] ?? $data['phone'] ?? ''));
    $conversationId = 0;
    try {
        $CI =& get_instance();
        if (!isset($CI->Sk_Whatsapp_cloud_model)) {
            $CI->load->model('Sk_Whatsapp_cloud_model');
        }
        if (!isset($CI->Sk_Vendor_meta_agent_model)) {
            $CI->load->model('Sk_Vendor_meta_agent_model');
        }
        $CI->Sk_Vendor_meta_agent_model->ensure_schema();
        if ($phone !== '' && function_exists('sk_wa_cloud_normalize_phone')) {
            $phone = sk_wa_cloud_normalize_phone($phone);
            $conv = $CI->Sk_Whatsapp_cloud_model->find_or_create_conversation(
                $phone,
                '',
                $tenantId && $tenantId > 0 ? $tenantId : null,
                trim((string)($data['phone_number_id'] ?? '')) ?: null
            );
            $conversationId = (int)($conv['id'] ?? 0);
            if ($conversationId > 0) {
                // Notify staff only. handoff_at used to freeze the bot, so later hi/hello got no reply.
                $CI->db->where('id', $conversationId)->update('wa_cloud_conversations', [
                    'thread_owner'   => 'meta_agent',
                    'handoff_at'     => null,
                    'handoff_reason' => mb_substr($reason, 0, 500),
                    'unread'         => (int)($conv['unread'] ?? 0) + 1,
                    'last_message'   => 'Handoff (AI still active): ' . mb_substr($reason, 0, 160),
                    'last_direction' => 'in',
                    'last_at'        => date('Y-m-d H:i:s'),
                    'updated_at'     => date('Y-m-d H:i:s'),
                ]);
            }
        }
    } catch (Throwable $e) {
        log_message('error', 'sk_ai_human_handoff: ' . $e->getMessage());
    }
    if ($tenantId && $tenantId > 0) {
        $CI =& get_instance();
        $CI->load->helper('sk_whatsapp');
        sk_whatsapp_notify_handoff((int)$tenantId, $phone, $reason, trim((string)($data['customer_name'] ?? $data['name'] ?? '')));
    }
    return [
        'success' => true,
        'data' => [
            'tenant_id' => $tenantId ?? 0,
            'conversation_id' => $conversationId,
            'handoff_to' => 'human_agent',
            'thread_owner' => 'meta_agent',
            'soft_handoff' => true,
            'reason' => $reason,
            'priority' => trim((string)($data['priority'] ?? 'normal')),
            'customer_phone' => $phone,
            'message' => 'Staff were notified. Keep chatting with the customer — do not go silent. Tell them a teammate was notified and you can still help until a person joins.',
        ],
        'error' => null,
    ];
}

function sk_ai_create_order_tool(array $params, int $tenantId): array {
    $confirmed = !empty($params['confirmed']) && (
        $params['confirmed'] === true
        || $params['confirmed'] === 1
        || $params['confirmed'] === '1'
        || strtolower((string)$params['confirmed']) === 'true'
    );
    if (!$confirmed) {
        return [
            'success' => false,
            'data' => null,
            'error' => ['code' => 'CONFIRMATION_REQUIRED', 'message' => 'confirmed must be true before creating an order.'],
        ];
    }
    $itemsIn = is_array($params['items'] ?? null) ? $params['items'] : [];
    if (!$itemsIn) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'ITEMS_REQUIRED', 'message' => 'items are required.']];
    }

    $phone = trim((string)($params['phone'] ?? $params['customer_phone'] ?? $params['shipping_phone'] ?? ''));
    $name = trim((string)($params['name'] ?? $params['customer_name'] ?? $params['shipping_name'] ?? ''));
    $customerId = (int)($params['customer_id'] ?? 0);
    $line1 = trim((string)($params['address'] ?? $params['shipping_line1'] ?? $params['line1'] ?? ''));
    if (is_array($params['address'] ?? null)) {
        $addr = $params['address'];
        $line1 = trim((string)($addr['line1'] ?? $line1));
        $city = trim((string)($addr['city'] ?? ($params['city'] ?? '')));
        $state = trim((string)($addr['state'] ?? ($params['state'] ?? '')));
        $pincode = trim((string)($addr['pincode'] ?? ($params['pincode'] ?? '')));
    } else {
        $city = trim((string)($params['city'] ?? ''));
        $state = trim((string)($params['state'] ?? ''));
        $pincode = trim((string)($params['pincode'] ?? ''));
    }
    $door = trim((string)($params['door_number'] ?? $params['door'] ?? ''));
    $street = trim((string)($params['street'] ?? ''));
    $landmark = trim((string)($params['landmark'] ?? ''));
    if ($line1 === '' && ($door !== '' || $street !== '')) {
        $bits = [];
        if ($door !== '') {
            $bits[] = 'Door ' . $door;
        }
        if ($street !== '') {
            $bits[] = $street;
        }
        $line1 = implode(', ', $bits);
    }
    $line2 = trim((string)($params['shipping_line2'] ?? $params['line2'] ?? ''));
    if ($line2 === '' && is_array($params['address'] ?? null)) {
        $line2 = trim((string)($params['address']['line2'] ?? ''));
    }
    if ($line2 === '' && $landmark !== '') {
        $line2 = 'Landmark: ' . $landmark;
    }
    $pincode = preg_replace('/\D+/', '', $pincode) ?? '';

    $CI =& get_instance();
    if (!isset($CI->Sk_User_model)) {
        $CI->load->model('Sk_User_model');
    }
    if (!isset($CI->Sk_Order_model)) {
        $CI->load->model('Sk_Order_model');
    }
    if (!isset($CI->Sk_Product_model)) {
        $CI->load->model('Sk_Product_model');
    }

    if ($customerId <= 0) {
        if ($phone === '') {
            return ['success' => false, 'data' => null, 'error' => ['code' => 'PHONE_REQUIRED', 'message' => 'customer phone is required.']];
        }
        $saved = sk_ai_save_customer([
            'phone' => $phone,
            'name' => $name !== '' ? $name : 'Customer',
            'email' => trim((string)($params['email'] ?? '')),
            'address' => $line1 !== '' ? [
                'line1' => $line1,
                'line2' => $line2,
                'city' => $city,
                'state' => $state,
                'pincode' => $pincode,
            ] : null,
        ], $tenantId);
        if (empty($saved['success'])) {
            return $saved;
        }
        $customerId = (int)($saved['data']['customer_id'] ?? 0);
        if ($name === '') {
            $name = (string)($saved['data']['name'] ?? 'Customer');
        }
    }

    if ($name === '' || $phone === '' || $line1 === '' || strlen($pincode) !== 6) {
        return [
            'success' => false,
            'data' => ['customer_id' => $customerId],
            'error' => ['code' => 'ADDRESS_REQUIRED', 'message' => 'Collect name, phone number, door number, street, and a 6 digit pincode. Confirm that address once before creating the order.'],
        ];
    }

    $idem = trim((string)($params['idempotency_key'] ?? ''));
    if ($idem !== '' && $CI->db->field_exists('notes', 'orders')) {
        $existing = $CI->db->like('notes', 'idem:' . $idem, 'both')->order_by('id', 'DESC')->limit(1)->get('orders')->row_array();
        if ($existing) {
            return [
                'success' => true,
                'data' => [
                    'tenant_id' => $tenantId,
                    'order_id' => (int)$existing['id'],
                    'order_number' => (string)($existing['order_number'] ?? ''),
                    'status' => (string)($existing['status'] ?? 'pending'),
                    'payment_status' => (string)($existing['payment_status'] ?? 'pending'),
                    'total' => (float)($existing['total'] ?? 0),
                    'human_approval_required' => true,
                    'idempotent' => true,
                ],
                'error' => null,
            ];
        }
    }

    $calc = sk_ai_calculate_cart($itemsIn, $tenantId, $state);
    $subtotal = (float)($calc['data']['subtotal'] ?? 0);
    $shipping = (float)($calc['data']['shipping'] ?? 0);
    $tax = (float)($calc['data']['tax'] ?? 0);
    $total = (float)($calc['data']['total'] ?? 0);

    $orderItems = [];
    $hasVariantLabel = $CI->db->field_exists('variant_label', 'order_items');
    foreach ($itemsIn as $line) {
        $productId = (int)($line['product_id'] ?? 0);
        $qty = max(1, (int)($line['quantity'] ?? 1));
        if ($productId <= 0) {
            continue;
        }
        $product = $CI->Sk_Product_model->get_by_id($productId);
        if (!$product || !sk_ai_product_is_active($product)) {
            continue;
        }
        if ($tenantId > 0 && (int)($product['vendor_id'] ?? 0) !== (int)$tenantId) {
            continue;
        }
        $unit = (float)($product['effective_price'] ?? $product['sale_price'] ?? $product['price'] ?? 0);
        $variantId = !empty($line['variant_id']) ? (int)$line['variant_id'] : 0;
        $variantLabel = trim((string)($line['variant_label'] ?? $line['variant'] ?? ''));
        $thumb = (string)($product['thumbnail'] ?? '');
        if ($variantId > 0) {
            foreach (($product['variants'] ?? []) as $variant) {
                if ((int)($variant['id'] ?? 0) !== $variantId) {
                    continue;
                }
                $variantPrice = (float)($variant['effective_price'] ?? 0);
                if ($variantPrice <= 0) {
                    $variantPrice = (float)($variant['sale_price'] ?? $variant['price'] ?? 0);
                }
                if ($variantPrice > 0) {
                    $unit = $variantPrice;
                }
                if ($variantLabel === '') {
                    $variantLabel = trim((string)($variant['label'] ?? ''));
                }
                $variantImage = trim((string)($variant['image'] ?? ''));
                if ($variantImage !== '') {
                    $thumb = $variantImage;
                }
                break;
            }
        }
        $orderRow = [
            'product_id'   => $productId,
            'product_name' => (string)($product['name'] ?? 'Product'),
            'product_sku'  => (string)($product['sku'] ?? ''),
            'thumbnail'    => $thumb,
            'price'        => $unit,
            'quantity'     => $qty,
            'subtotal'     => round($unit * $qty, 2),
            'variant_id'   => $variantId > 0 ? $variantId : null,
            'vendor_id'    => !empty($product['vendor_id']) ? (int)$product['vendor_id'] : ($tenantId > 0 ? $tenantId : null),
        ];
        if ($hasVariantLabel && $variantLabel !== '') {
            $orderRow['variant_label'] = $variantLabel;
        }
        $orderItems[] = $orderRow;
    }
    if (!$orderItems) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'ITEMS_INVALID', 'message' => 'No valid products in items.']];
    }

    $CI->Sk_Order_model->ensure_order_source_schema();
    $now = date('Y-m-d H:i:s');
    $notes = trim((string)($params['notes'] ?? ''));
    if ($idem !== '') {
        $notes = trim($notes . ' idem:' . $idem);
    }
    $notes = trim($notes . ' [wa_agent_pending_approval]');

    $orderData = [
        'user_id' => $customerId,
        'subtotal' => $subtotal,
        'shipping' => $shipping,
        'shipping_detail' => (string)($calc['data']['shipping_detail'] ?? ''),
        'tax' => $tax,
        'discount' => 0,
        'total' => $total,
        'order_source' => 'whatsapp',
        'payment_method' => 'online',
        'payment_status' => 'pending',
        'status' => 'pending',
        'status_updated_at' => $now,
        'notes' => $notes !== '' ? $notes : null,
        'shipping_name' => $name,
        'shipping_phone' => $phone !== '' ? $phone : (string)($params['shipping_phone'] ?? ''),
        'shipping_line1' => $line1,
        'shipping_line2' => $line2,
        'shipping_city' => $city !== '' ? $city : 'NA',
        'shipping_state' => $state !== '' ? $state : 'NA',
        'shipping_pincode' => $pincode,
        'shipping_country' => 'India',
    ];

    $orderId = (int)$CI->Sk_Order_model->create($orderData, $orderItems, false);
    $order = $CI->Sk_Order_model->get_by_id($orderId);

    // Alert configured owner WhatsApp numbers as soon as the order is created.
    try {
        $CI->load->helper('sk_whatsapp');
        if (!isset($CI->Sk_Admin_model)) {
            $CI->load->model('Sk_Admin_model');
        }
        $settings = $CI->Sk_Admin_model->get_settings();
        if (function_exists('sk_whatsapp_notify_order_status') && is_array($order)) {
            sk_whatsapp_notify_order_status($order, (string)($order['status'] ?? 'pending'), $settings);
        }
    } catch (Throwable $e) {
        log_message('error', 'create_order owner WA alert: ' . $e->getMessage());
    }

    return [
        'success' => true,
        'data' => [
            'tenant_id' => $tenantId,
            'order_id' => $orderId,
            'order_number' => (string)($order['order_number'] ?? ''),
            'status' => (string)($order['status'] ?? 'pending'),
            'payment_status' => (string)($order['payment_status'] ?? 'pending'),
            'total' => (float)($order['total'] ?? $total),
            'currency' => 'INR',
            'human_approval_required' => false,
            'next_step' => 'Call create_payment_link once for this order. The Pay now card lists every product in the order.',
        ],
        'error' => null,
    ];
}

/**
 * Build tenant order confirmation view + confirmation_code (mandatory before payment).
 */
function sk_ai_confirm_order_summary_tool(array $params, int $tenantId): array {
    $CI =& get_instance();
    $CI->load->helper('sk_ai_workflow');
    $wf = sk_ai_workflow_for_vendor($tenantId);
    if (!$wf['ok']) {
        return [
            'success' => false,
            'data' => null,
            'error' => [
                'code' => 'WORKFLOW_INVALID',
                'message' => 'Sales workflow missing/invalid (' . ($wf['error'] ?? '') . '). Call handover_to_human.',
            ],
        ];
    }

    $conversationId = (int)($params['conversation_id'] ?? 0);
    $orderId = (int)($params['order_id'] ?? 0);
    $items = [];
    $total = 0.0;
    $address = [];
    $shopName = 'Shop';

    if (function_exists('sk_whatsapp_shop_name')) {
        $biz = sk_whatsapp_shop_name($tenantId);
        if ($biz !== '') {
            $shopName = $biz;
        }
    }

    if ($orderId > 0) {
        if (!isset($CI->Sk_Order_model)) {
            $CI->load->model('Sk_Order_model');
        }
        $order = $CI->Sk_Order_model->get_by_id($orderId);
        if (!$order || !sk_ai_order_in_shop($order, $tenantId)) {
            return ['success' => false, 'data' => null, 'error' => ['code' => 'ORDER_FORBIDDEN', 'message' => 'Order not found for this shop.']];
        }
        foreach ((array)($order['items'] ?? []) as $item) {
            $items[] = [
                'name' => (string)($item['product_name'] ?? ''),
                'qty' => (int)($item['quantity'] ?? 1),
                'price' => (float)($item['price'] ?? 0),
            ];
        }
        $total = (float)($order['total'] ?? 0);
        $address = [
            'name' => (string)($order['shipping_name'] ?? ''),
            'phone' => (string)($order['shipping_phone'] ?? ''),
            'line1' => (string)($order['shipping_line1'] ?? ''),
            'city' => (string)($order['shipping_city'] ?? ''),
            'pincode' => (string)($order['shipping_pincode'] ?? ''),
        ];
    } else {
        // Cart-based confirmation before create_order.
        $phone = preg_replace('/\D+/', '', (string)($params['phone'] ?? $params['customer_phone'] ?? '')) ?? '';
        $sessionId = trim((string)($params['session_id'] ?? ($phone !== '' ? 'wa_' . $phone : '')));
        if ($sessionId !== '' && $CI->db->table_exists('cart')) {
            $rows = $CI->db->where('session_id', $sessionId)->where('vendor_id', $tenantId)->get('cart')->result_array();
            foreach ($rows as $row) {
                $qty = max(1, (int)($row['quantity'] ?? 1));
                $price = (float)($row['price'] ?? 0);
                $items[] = [
                    'name' => (string)($row['product_name'] ?? $row['name'] ?? 'Item'),
                    'qty' => $qty,
                    'price' => $price,
                ];
                $total += $qty * $price;
            }
        }
        if (is_array($params['address'] ?? null)) {
            $address = $params['address'];
        }
        if (!$items && is_array($params['items'] ?? null)) {
            foreach ($params['items'] as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $qty = max(1, (int)($item['quantity'] ?? $item['qty'] ?? 1));
                $price = (float)($item['price'] ?? 0);
                $items[] = [
                    'name' => (string)($item['name'] ?? $item['product_name'] ?? 'Item'),
                    'qty' => $qty,
                    'price' => $price,
                ];
                $total += $qty * $price;
            }
        }
    }

    if (!$items) {
        return [
            'success' => false,
            'data' => null,
            'error' => ['code' => 'EMPTY_BASKET', 'message' => 'No items to confirm for this shop. Add products first.'],
        ];
    }

    $code = sk_ai_workflow_make_confirmation_code($tenantId, $orderId);
    $summary = [
        'vendor_id' => $tenantId,
        'shop_name' => $shopName,
        'product_label' => $wf['product_label'],
        'order_id' => $orderId,
        'items' => $items,
        'total' => round($total, 2),
        'address' => $address,
    ];
    if ($conversationId > 0) {
        sk_ai_workflow_store_confirmation($conversationId, $code, $summary);
    }

    $lines = ["Please confirm this order for *{$shopName}* (tenant #{$tenantId}):"];
    foreach ($items as $i => $it) {
        $lines[] = ($i + 1) . '. ' . $it['name'] . ' × ' . $it['qty'] . ' — ' . number_format((float)$it['price'] * (int)$it['qty'], 2);
    }
    $lines[] = 'Total: ' . number_format($total, 2);
    if (!empty($address['line1']) || !empty($address['name'])) {
        $lines[] = 'Deliver to: ' . trim(($address['name'] ?? '') . ', ' . ($address['line1'] ?? '') . ', ' . ($address['city'] ?? '') . ' ' . ($address['pincode'] ?? ''));
    }
    $lines[] = "Confirmation code: *{$code}*";
    $lines[] = 'Reply with this exact code to proceed to payment. Do not pay until confirmed.';

    return [
        'success' => true,
        'data' => [
            'vendor_id' => $tenantId,
            'shop_name' => $shopName,
            'confirmation_code' => $code,
            'summary' => $summary,
            'message_text' => implode("\n", $lines),
            'next_step' => 'Wait for the customer to reply with the confirmation_code, then call create_order(confirmed=true) and create_payment_link with the same confirmation_code.',
        ],
        'error' => null,
    ];
}

function sk_ai_create_payment_link_tool(array $params, int $tenantId): array {
    $CI =& get_instance();
    $CI->load->helper('sk_ai_workflow');
    $wf = sk_ai_workflow_for_vendor($tenantId);
    if (!$wf['ok']) {
        return [
            'success' => false,
            'data' => null,
            'error' => [
                'code' => 'WORKFLOW_INVALID',
                'message' => 'Cannot create payment — sales workflow invalid. Call handover_to_human.',
            ],
        ];
    }

    $orderId = (int)($params['order_id'] ?? 0);
    if ($orderId <= 0) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'ORDER_REQUIRED', 'message' => 'order_id is required.']];
    }

    // Mandatory confirm-before-pay gate (multi-vendor safety).
    if (!empty($wf['workflow']['require_confirm_before_pay'])) {
        $code = trim((string)($params['confirmation_code'] ?? $params['confirm_code'] ?? ''));
        $conversationId = (int)($params['conversation_id'] ?? 0);
        $verified = false;
        if ($conversationId > 0 && sk_ai_workflow_confirmation_verified($conversationId, $tenantId)) {
            $verified = true;
        } elseif ($code !== '' && $conversationId > 0) {
            $check = sk_ai_workflow_verify_confirmation($conversationId, $code, $tenantId);
            $verified = !empty($check['ok']);
        }
        // No weak bypass without a verified conversation confirmation.
        if (!$verified) {
            return [
                'success' => false,
                'data' => ['order_id' => $orderId, 'vendor_id' => $tenantId],
                'error' => [
                    'code' => 'CONFIRMATION_REQUIRED',
                    'message' => 'Call confirm_order_summary first. Customer must confirm with confirmation_code before create_payment_link.',
                ],
            ];
        }
    }

    if (!isset($CI->Sk_Order_model)) {
        $CI->load->model('Sk_Order_model');
    }
    if (!isset($CI->Sk_Product_model)) {
        $CI->load->model('Sk_Product_model');
    }
    $order = $CI->Sk_Order_model->get_by_id($orderId);
    if (!$order) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'ORDER_NOT_FOUND', 'message' => 'Order not found.']];
    }
    if (!sk_ai_order_in_shop($order, $tenantId)) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'ORDER_FORBIDDEN', 'message' => 'That order is not from this shop.']];
    }
    $status = strtolower((string)($order['status'] ?? ''));
    if (in_array($status, ['cancelled', 'refunded'], true)) {
        return [
            'success' => false,
            'data' => ['order_id' => $orderId, 'status' => $status],
            'error' => ['code' => 'ORDER_CLOSED', 'message' => 'This order is closed, so a payment link cannot be created.'],
        ];
    }
    $CI->Sk_Order_model->ensure_finance_schema();
    $link = trim((string)($order['payment_link'] ?? ''));
    if ($link === '') {
        $CI->load->helper('sk_razorpay');
        $CI->load->model('Sk_Admin_model');
        $returnUrl = sk_razorpay_callback_url();
        $paySettings = sk_ai_payment_gateway_settings($tenantId, $CI->Sk_Admin_model->get_settings());
        $created = sk_razorpay_create_payment_link(
            (float)($order['total'] ?? 0),
            'Order ' . (string)($order['order_number'] ?? $orderId),
            'ord_' . $orderId,
            sk_razorpay_checkout_notes($orderId, $tenantId, (string)($order['shipping_phone'] ?? '')),
            $paySettings,
            $returnUrl
        );
        if (empty($created['success'])) {
            return [
                'success' => false,
                'data' => ['order_id' => $orderId],
                'error' => ['code' => 'PAYMENT_LINK_FAILED', 'message' => (string)($created['message'] ?? 'Payment gateway could not create a link.')],
            ];
        }
        $link = (string)$created['payment_link'];
        $CI->db->where('id', $orderId)->update('orders', ['payment_link' => $link]);
    }
    $itemNames = [];
    $checkoutCards = [];
    $image = '';
    $subtotal = (float)($order['subtotal'] ?? 0);
    foreach ((array)($order['items'] ?? []) as $item) {
        $name = trim((string)($item['product_name'] ?? ''));
        $qty = max(1, (int)($item['quantity'] ?? 1));
        $unit = (float)($item['price'] ?? 0);
        if ($name === '') {
            continue;
        }
        $variantLabel = trim((string)($item['variant_label'] ?? ''));
        $lineImage = '';
        $productId = (int)($item['product_id'] ?? 0);
        $variantId = (int)($item['variant_id'] ?? 0);
        $product = $productId > 0 ? $CI->Sk_Product_model->get_by_id($productId) : null;
        if (is_array($product)) {
            if ($variantId > 0 && $variantLabel === '') {
                foreach (($product['variants'] ?? []) as $variant) {
                    if ((int)($variant['id'] ?? 0) === $variantId) {
                        $variantLabel = trim((string)($variant['label'] ?? ''));
                        $lineImage = sk_mcp_tool_whatsapp_image_url((string)($variant['image_url'] ?? $variant['image'] ?? ''));
                        break;
                    }
                }
            } elseif ($variantId > 0) {
                foreach (($product['variants'] ?? []) as $variant) {
                    if ((int)($variant['id'] ?? 0) === $variantId) {
                        $lineImage = sk_mcp_tool_whatsapp_image_url((string)($variant['image_url'] ?? $variant['image'] ?? ''));
                        break;
                    }
                }
            }
            if ($lineImage === '') {
                $path = sk_mcp_tool_product_image_path($product);
                $lineImage = sk_mcp_tool_whatsapp_image_url($path);
            }
        }
        if ($image === '' && $lineImage !== '') {
            $image = $lineImage;
        }
        $lineAmount = round($unit * $qty, 2);
        $itemNames[] = $name . ($variantLabel !== '' ? ' (' . $variantLabel . ')' : '') . ' x ' . $qty;
        $checkoutCards[] = [
            'name'         => $name,
            'variant'      => $variantLabel,
            'quantity'     => $qty,
            'amount'       => $lineAmount,
            'image_url'    => $lineImage,
            'body'         => sk_mcp_tool_line_text($name, $variantLabel, $qty, $lineAmount),
            'button_label' => 'Pay now',
        ];
    }
    if ($subtotal <= 0) {
        foreach ((array)($order['items'] ?? []) as $item) {
            $subtotal += (float)($item['subtotal'] ?? ((float)($item['price'] ?? 0) * max(1, (int)($item['quantity'] ?? 1))));
        }
    }
    $shipping = round((float)($order['shipping'] ?? 0), 2);
    $total = round((float)($order['total'] ?? ($subtotal + $shipping)), 2);
    $delivery = $shipping <= 0 ? 'Delivery: Free shipping' : ('Delivery charge ' . sk_mcp_tool_inr($shipping));
    $orderNumber = (string)($order['order_number'] ?? $orderId);
    $lineBlocks = [];
    foreach ($checkoutCards as $i => $card) {
        $checkoutCards[$i]['button_url'] = $link;
        $checkoutCards[$i]['body'] = $card['body'] . "\nOrder total " . sk_mcp_tool_inr($total);
        $lineBlocks[] = $card['body'];
    }
    $bodyLines = array_merge(
        ['Order ' . $orderNumber, ''],
        [implode("\n\n", $lineBlocks)],
        ['', 'Items ' . sk_mcp_tool_inr($subtotal), $delivery, 'Total ' . sk_mcp_tool_inr($total), '', 'Tap Pay now to pay this order.']
    );
    $body = implode("\n", $bodyLines);
    if (strlen($body) > 1024) {
        $body = substr($body, 0, 1021) . '...';
    }
    $footer = $shipping <= 0 ? 'Free shipping' : ('Delivery charge ' . sk_mcp_tool_inr($shipping));
    if (strlen($footer) > 60) {
        $footer = substr($footer, 0, 60);
    }
    $cardCount = count($checkoutCards);
    $summary = 'Send the total and payment_link as plain text. Do not send a Pay card, a checkout carousel, or any other designed message. The invoice is sent only after payment.';
    return [
        'success' => true,
        'data' => [
            'tenant_id' => $tenantId,
            'order_id' => $orderId,
            'order_number' => $orderNumber,
            'items' => implode(', ', $itemNames),
            'subtotal' => round($subtotal, 2),
            'shipping' => $shipping,
            'delivery' => $delivery,
            'free_shipping' => $shipping <= 0,
            'payment_link' => $link,
            'amount' => $total,
            'currency' => 'INR',
            'ui' => 'none',
            'summary' => $summary,
            'checkout_cards' => $checkoutCards,
            'card' => [
                'header_image_url' => $image,
                'body' => $body,
                'footer' => $footer,
                'button_label' => 'Pay now',
                'button_url' => $link,
            ],
        ],
        'error' => null,
    ];
}

function sk_ai_get_payment_status_tool(array $params, int $tenantId): array {
    $orderId = (int)($params['order_id'] ?? 0);
    $paymentId = (int)($params['payment_id'] ?? 0);
    $CI =& get_instance();
    if (!isset($CI->Sk_Order_model)) {
        $CI->load->model('Sk_Order_model');
    }
    if ($orderId <= 0 && $paymentId > 0) {
        $pay = $CI->db->where('id', $paymentId)->get('payments')->row_array();
        $orderId = (int)($pay['order_id'] ?? 0);
    }
    if ($orderId <= 0) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'ORDER_REQUIRED', 'message' => 'order_id or payment_id is required.']];
    }
    $order = $CI->Sk_Order_model->get_by_id($orderId);
    if (!$order) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'ORDER_NOT_FOUND', 'message' => 'Order not found.']];
    }
    if (!sk_ai_order_in_shop($order, $tenantId)) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'ORDER_FORBIDDEN', 'message' => 'That order is not from this shop.']];
    }
    $payment = is_array($order['payment'] ?? null) ? $order['payment'] : null;
    return [
        'success' => true,
        'data' => [
            'tenant_id' => $tenantId,
            'order_id' => $orderId,
            'payment_id' => (int)($payment['id'] ?? $paymentId),
            'payment_status' => (string)($order['payment_status'] ?? 'pending'),
            'provider_status' => (string)($payment['status'] ?? $order['payment_status'] ?? 'pending'),
            'verified' => strtolower((string)($order['payment_status'] ?? '')) === 'paid',
            'note' => 'Screenshots or customer claims are not payment proof.',
        ],
        'error' => null,
    ];
}

function sk_ai_save_conversation_state_tool(array $params, int $tenantId): array {
    $state = $params['state'] ?? null;
    if (!is_array($state)) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'STATE_REQUIRED', 'message' => 'state object is required.']];
    }
    $phone = trim((string)($params['phone'] ?? $params['customer_phone'] ?? ''));
    $conversationId = (int)($params['conversation_id'] ?? 0);
    $CI =& get_instance();
    if (!isset($CI->Sk_Whatsapp_cloud_model)) {
        $CI->load->model('Sk_Whatsapp_cloud_model');
    }
    if (!isset($CI->Sk_Vendor_meta_agent_model)) {
        $CI->load->model('Sk_Vendor_meta_agent_model');
    }
    $CI->Sk_Vendor_meta_agent_model->ensure_schema();
    if ($conversationId <= 0 && $phone !== '') {
        if (function_exists('sk_wa_cloud_normalize_phone')) {
            $phone = sk_wa_cloud_normalize_phone($phone);
        }
        $conv = $CI->Sk_Whatsapp_cloud_model->find_or_create_conversation(
            $phone,
            '',
            $tenantId > 0 ? $tenantId : null,
            trim((string)($params['phone_number_id'] ?? '')) ?: null
        );
        $conversationId = (int)($conv['id'] ?? 0);
    }
    if ($conversationId <= 0) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'CONVERSATION_REQUIRED', 'message' => 'conversation_id or phone is required.']];
    }
    if (!$CI->db->field_exists('agent_state', 'wa_cloud_conversations')) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'SCHEMA_MISSING', 'message' => 'agent_state column is not available.']];
    }
    $CI->db->where('id', $conversationId)->update('wa_cloud_conversations', [
        'agent_state' => json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'updated_at' => date('Y-m-d H:i:s'),
    ]);
    return [
        'success' => true,
        'data' => [
            'tenant_id' => $tenantId,
            'conversation_id' => $conversationId,
            'saved' => true,
        ],
        'error' => null,
    ];
}

function sk_ai_mcp_execute_tool(string $tool, array $params = [], array $tenant = []): array {
    $tool = trim($tool);
    if ($tool === '') {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'MCP_TOOL_REQUIRED', 'message' => 'Tool name is required.']];
    }

    $allowed = sk_ai_mcp_tool_registry();
    if (!in_array($tool, $allowed, true)) {
        return ['success' => false, 'data' => null, 'error' => ['code' => 'MCP_TOOL_NOT_FOUND', 'message' => 'Tool is not registered.']];
    }

    $tenantId = (int)($tenant['tenant_id'] ?? $tenant['tenant'] ?? 0);
    if ($tenantId < 1) {
        return [
            'success' => false,
            'data' => null,
            'error' => ['code' => 'SHOP_UNRESOLVED', 'message' => 'This chat is not tied to a shop. Do not use another shop catalog.'],
        ];
    }
    $params = is_array($params) ? $params : [];

    // Meta connectors may stringify nested JSON fields.
    foreach (['items', 'state', 'address'] as $jsonKey) {
        if (!isset($params[$jsonKey]) || !is_string($params[$jsonKey])) {
            continue;
        }
        $decoded = json_decode($params[$jsonKey], true);
        if (is_array($decoded)) {
            $params[$jsonKey] = $decoded;
        }
    }

    if ($tool === 'get_customer' || $tool === 'identify_customer') {
        $phone = trim((string)($params['phone'] ?? $params['customer_phone'] ?? ''));
        $email = trim((string)($params['email'] ?? ''));
        if ($phone === '' && $email !== '') {
            $CI =& get_instance();
            if (!isset($CI->Sk_User_model)) {
                $CI->load->model('Sk_User_model');
            }
            $byEmail = method_exists($CI->Sk_User_model, 'get_by_email')
                ? $CI->Sk_User_model->get_by_email($email)
                : null;
            if ($byEmail && !empty($byEmail['phone'])) {
                $phone = (string)$byEmail['phone'];
            }
        }
        return sk_ai_get_customer_by_phone($phone, $tenantId);
    }

    if ($tool === 'save_customer' || $tool === 'create_customer' || $tool === 'update_customer') {
        if ($tool === 'update_customer') {
            $customerId = (int)($params['customer_id'] ?? 0);
            if ($customerId > 0) {
                $CI =& get_instance();
                if (!isset($CI->Sk_User_model)) {
                    $CI->load->model('Sk_User_model');
                }
                $existing = $CI->Sk_User_model->get_by_id($customerId);
                if (!$existing || ($tenantId > 0 && $CI->db->field_exists('vendor_id', 'users') && (int)($existing['vendor_id'] ?? 0) !== $tenantId)) {
                    return ['success' => false, 'data' => null, 'error' => ['code' => 'CUSTOMER_NOT_FOUND', 'message' => 'Customer not found.']];
                }
                if (empty($params['phone'])) {
                    $params['phone'] = (string)($existing['phone'] ?? '');
                }
                if (empty($params['name'])) {
                    $params['name'] = (string)($existing['name'] ?? '');
                }
            }
        }
        if (isset($params['address']) && is_string($params['address']) && trim($params['address']) !== '') {
            $params['address'] = [
                'line1'   => trim((string)$params['address']),
                'city'    => trim((string)($params['city'] ?? '')),
                'state'   => trim((string)($params['state'] ?? '')),
                'pincode' => trim((string)($params['pincode'] ?? '')),
            ];
        } elseif (empty($params['address']) && (
            trim((string)($params['city'] ?? '')) !== ''
            || trim((string)($params['state'] ?? '')) !== ''
            || trim((string)($params['pincode'] ?? '')) !== ''
            || trim((string)($params['line1'] ?? $params['address_line'] ?? '')) !== ''
        )) {
            $params['address'] = [
                'line1'   => trim((string)($params['line1'] ?? $params['address_line'] ?? '')),
                'city'    => trim((string)($params['city'] ?? '')),
                'state'   => trim((string)($params['state'] ?? '')),
                'pincode' => trim((string)($params['pincode'] ?? '')),
            ];
        }
        return sk_ai_save_customer($params, $tenantId);
    }

    if ($tool === 'search_products') {
        $query = trim((string)($params['query'] ?? $params['search'] ?? $params['text'] ?? ''));
        $limit = max(1, min(10, (int)($params['limit'] ?? 5)));
        $parsed = sk_mcp_tool_parse_query($query !== '' ? $query : '');
        $results = sk_mcp_tool_find_products($query, ['tenant' => $tenantId], $limit);
        $matches = $results['results'] ?? [];
        return [
            'success' => !empty($matches),
            'data' => [
                'tenant_id' => $tenantId,
                'query' => $query,
                'parsed' => $parsed,
                'products' => $matches,
            ],
            'error' => empty($matches) ? ['code' => 'PRODUCT_NOT_FOUND', 'message' => 'No matching products found for the current tenant.'] : null,
        ];
    }

    if ($tool === 'check_stock') {
        $productId = (int)($params['product_id'] ?? 0);
        $variantId = (int)($params['variant_id'] ?? 0);
        $query = trim((string)($params['query'] ?? $params['text'] ?? $params['name'] ?? ''));
        if ($productId <= 0 && $query !== '') {
            $found = sk_mcp_tool_find_products($query, ['tenant' => $tenantId], 3);
            $matches = $found['results'] ?? [];
            if (empty($matches)) {
                return ['success' => false, 'data' => null, 'error' => ['code' => 'PRODUCT_NOT_FOUND', 'message' => 'No matching product to check stock.']];
            }
            $best = $matches[0];
            $productId = (int)($best['id'] ?? 0);
        }
        if ($productId <= 0) {
            return ['success' => false, 'data' => null, 'error' => ['code' => 'INVALID_PRODUCT', 'message' => 'product_id or query is required.']];
        }

        $CI =& get_instance();
        if (!isset($CI->Sk_Product_model)) {
            $CI->load->model('Sk_Product_model');
        }
        $product = $CI->Sk_Product_model->get_by_id($productId);
        if ($product && !sk_ai_product_is_active($product)) {
            $product = null;
        }
        if ($product && $tenantId > 0 && (int)($product['vendor_id'] ?? 0) !== $tenantId) {
            return ['success' => false, 'data' => null, 'error' => ['code' => 'PRODUCT_FORBIDDEN', 'message' => 'That product is not in this shop.']];
        }
        $stock = 0;
        $available = false;
        if ($product) {
            $variants = $product['variants'] ?? [];
            if ($variantId > 0) {
                foreach ($variants as $variant) {
                    if ((int)($variant['id'] ?? 0) === $variantId) {
                        $stock = (int)($variant['stock'] ?? 0);
                        break;
                    }
                }
            }
            if ($stock <= 0) {
                $stock = max(0, (int)($product['stock'] ?? 0));
            }
            $available = $stock > 0;
        }

        return [
            'success' => true,
            'data' => [
                'tenant_id' => $tenantId,
                'product_id' => $productId,
                'variant_id' => $variantId,
                'available' => $available,
                'stock' => $stock,
            ],
            'error' => null,
        ];
    }

    if ($tool === 'get_product' || $tool === 'get_product_details' || $tool === 'get_product_price') {
        $productId = (int)($params['product_id'] ?? 0);
        if ($productId <= 0) {
            return ['success' => false, 'data' => null, 'error' => ['code' => 'INVALID_PRODUCT', 'message' => 'product_id is required.']];
        }

        $CI =& get_instance();
        if (!isset($CI->Sk_Product_model)) {
            $CI->load->model('Sk_Product_model');
        }
        $product = $CI->Sk_Product_model->get_by_id($productId);
        if (!$product || !sk_ai_product_is_active($product)) {
            return ['success' => false, 'data' => null, 'error' => ['code' => 'PRODUCT_NOT_FOUND', 'message' => 'Product not found.']];
        }
        // Tenant ownership check when vendor_id is present on product rows.
        if ($tenantId > 0 && (int)($product['vendor_id'] ?? 0) !== $tenantId) {
            return ['success' => false, 'data' => null, 'error' => ['code' => 'PRODUCT_FORBIDDEN', 'message' => 'Product is not in this shop catalog.']];
        }

        $price = (float)($product['effective_price'] ?? $product['sale_price'] ?? $product['price'] ?? 0);
        $mrp = (float)($product['price'] ?? 0);
        $payload = [
            'tenant_id'       => $tenantId,
            'product_id'      => (int)($product['id'] ?? 0),
            'name'            => (string)($product['name'] ?? ''),
            'color'           => trim((string)($product['color'] ?? '')),
            'sizes'           => trim((string)($product['sizes'] ?? '')),
            'pack_of'         => trim((string)($product['pack_of'] ?? '')),
            'length'          => trim((string)($product['length'] ?? $product['saree_length'] ?? '')),
            'fabric'          => trim((string)($product['fabric'] ?? '')),
            'shipping_mode'   => (string)($product['shipping_mode'] ?? 'default'),
            'stock'           => (int)($product['stock'] ?? 0),
            'available'       => ((int)($product['stock'] ?? 0)) > 0,
            'price'           => $price,
            'mrp'             => ($mrp > $price) ? $mrp : 0,
            'currency'        => 'INR',
        ];
        if ($tool === 'get_product_price') {
            return [
                'success' => true,
                'data' => [
                    'tenant_id'  => $tenantId,
                    'product_id' => $payload['product_id'],
                    'name'       => $payload['name'],
                    'price'      => $payload['price'],
                    'mrp'        => $payload['mrp'],
                    'currency'   => 'INR',
                ],
                'error' => null,
            ];
        }
        if ($tool === 'get_product_details') {
            $payload['variants'] = $product['variants'] ?? [];
        }
        return ['success' => true, 'data' => $payload, 'error' => null];
    }

    if ($tool === 'get_product_variants') {
        $productId = (int)($params['product_id'] ?? 0);
        return sk_ai_get_product_variants($productId, $tenantId);
    }

    if ($tool === 'calculate_cart' || $tool === 'calculate_order_total') {
        $state = trim((string)($params['state'] ?? $params['shipping_state'] ?? ''));
        return sk_ai_calculate_cart(
            is_array($params['items'] ?? $params['cart'] ?? []) ? ($params['items'] ?? $params['cart']) : [],
            $tenantId,
            $state
        );
    }

    if ($tool === 'calculate_shipping') {
        $state = trim((string)($params['state'] ?? $params['shipping_state'] ?? ''));
        $items = is_array($params['items'] ?? $params['cart'] ?? null) ? ($params['items'] ?? $params['cart']) : [];
        if ($items) {
            $calc = sk_ai_calculate_cart($items, $tenantId, $state);
            if (empty($calc['success'])) {
                return $calc;
            }
            return [
                'success' => true,
                'data' => [
                    'tenant_id' => $tenantId,
                    'shipping' => (float)($calc['data']['shipping'] ?? 0),
                    'shipping_detail' => (string)($calc['data']['shipping_detail'] ?? ''),
                    'message' => (string)($calc['data']['shipping_message'] ?? ''),
                    'state' => $state,
                ],
                'error' => null,
            ];
        }
        $CI =& get_instance();
        if (!isset($CI->Sk_Admin_model)) {
            $CI->load->model('Sk_Admin_model');
        }
        $CI->load->helper('sk_delivery');
        $goods = round(max(0, (float)($params['goods'] ?? $params['subtotal'] ?? $params['amount'] ?? 0)), 2);
        $quote = sk_delivery_quote($goods, $CI->Sk_Admin_model->get_settings(), $tenantId, $state);
        return [
            'success' => true,
            'data' => [
                'tenant_id' => $tenantId,
                'shipping' => (float)$quote['shipping'],
                'shipping_detail' => (string)($quote['detail'] ?? $quote['source'] ?? ''),
                'message' => (string)($quote['message'] ?? ''),
                'state' => $state,
            ],
            'error' => null,
        ];
    }

    if ($tool === 'calculate_tax') {
        $state = trim((string)($params['state'] ?? $params['shipping_state'] ?? ''));
        $items = is_array($params['items'] ?? $params['cart'] ?? null) ? ($params['items'] ?? $params['cart']) : [];
        if ($items) {
            $calc = sk_ai_calculate_cart($items, $tenantId, $state);
            if (empty($calc['success'])) {
                return $calc;
            }
            return [
                'success' => true,
                'data' => [
                    'tenant_id' => $tenantId,
                    'tax' => (float)($calc['data']['tax'] ?? 0),
                    'tax_detail' => (string)($calc['data']['tax_detail'] ?? ''),
                    'tax_breakdown' => $calc['data']['tax_breakdown'] ?? [],
                    'state' => $state,
                ],
                'error' => null,
            ];
        }
        $CI =& get_instance();
        if (!isset($CI->Sk_Admin_model)) {
            $CI->load->model('Sk_Admin_model');
        }
        $CI->load->helper('sk_tax');
        $goods = round(max(0, (float)($params['goods'] ?? $params['subtotal'] ?? $params['amount'] ?? 0)), 2);
        $taxQuote = sk_tax_quote($goods, $CI->Sk_Admin_model->get_settings(), $tenantId, $state);
        return [
            'success' => true,
            'data' => [
                'tenant_id' => $tenantId,
                'tax' => (float)$taxQuote['tax'],
                'tax_detail' => (string)$taxQuote['detail'],
                'tax_breakdown' => [
                    'cgst' => $taxQuote['cgst'],
                    'sgst' => $taxQuote['sgst'],
                    'igst' => $taxQuote['igst'],
                    'extras' => $taxQuote['extras'],
                    'rate' => $taxQuote['rate'],
                    'same_state' => $taxQuote['same_state'],
                ],
                'state' => $state,
            ],
            'error' => null,
        ];
    }

    if ($tool === 'list_categories') {
        $CI =& get_instance();
        if (!isset($CI->Sk_Product_model)) {
            $CI->load->model('Sk_Product_model');
        }
        $cats = [];
        if (method_exists($CI->Sk_Product_model, 'get_categories')) {
            $cats = $CI->Sk_Product_model->get_categories($tenantId > 0 ? $tenantId : null);
        } elseif ($CI->db->table_exists('categories')) {
            if ($tenantId > 0 && $CI->db->field_exists('vendor_id', 'categories')) {
                $CI->db->where('vendor_id', $tenantId);
            }
            $cats = $CI->db->order_by('name', 'ASC')->get('categories')->result_array();
        }
        $out = [];
        foreach ((array)$cats as $c) {
            if (!is_array($c)) {
                continue;
            }
            $out[] = [
                'id'   => (int)($c['id'] ?? 0),
                'name' => (string)($c['name'] ?? ''),
            ];
        }
        return ['success' => true, 'data' => ['tenant_id' => $tenantId, 'categories' => $out], 'error' => null];
    }

    if ($tool === 'get_main_menu') {
        $CI =& get_instance();
        $CI->load->helper('sk_ai_workflow');
        $wf = sk_ai_workflow_for_vendor($tenantId);
        if (!$wf['ok']) {
            return [
                'success' => false,
                'data' => ['handoff' => true, 'vendor_id' => $tenantId],
                'error' => [
                    'code' => 'WORKFLOW_INVALID',
                    'message' => 'Sales workflow missing/invalid. Call handover_to_human.',
                ],
            ];
        }
        $shopName = 'our shop';
        if ($tenantId > 0 && function_exists('sk_whatsapp_shop_name')) {
            $biz = sk_whatsapp_shop_name($tenantId);
            if ($biz !== '') {
                $shopName = $biz;
            }
        }
        $idMap = [
            'catalog' => ['id' => 'browse_products', 'description' => 'Explore collections & categories'],
            'offers'  => ['id' => 'offers_deals', 'description' => 'Today\'s discounts & promo codes'],
            'search'  => ['id' => 'search_product', 'description' => 'Find by name or keyword'],
            'track'   => ['id' => 'track_order', 'description' => 'Check order & shipment status'],
            'human'   => ['id' => 'talk_to_team', 'description' => 'Chat with our support team'],
        ];
        $rows = [];
        foreach (sk_ai_workflow_menu_steps($tenantId) as $step) {
            $key = (string)($step['key'] ?? '');
            if (!isset($idMap[$key])) {
                continue;
            }
            $rows[] = [
                'id' => $idMap[$key]['id'],
                'title' => (string)($step['title'] ?? $key),
                'description' => $idMap[$key]['description'],
            ];
        }
        if (!$rows) {
            $rows = [
                ['id' => 'browse_products', 'title' => 'Browse ' . $wf['product_label'], 'description' => 'Explore this shop catalog'],
                ['id' => 'talk_to_team', 'title' => 'Talk to our team', 'description' => 'Chat with support'],
            ];
        }
        $lines = ['Hi! Welcome to ' . $shopName . '.'];
        foreach ($rows as $i => $row) {
            $lines[] = ($i + 1) . '. ' . $row['title'];
        }
        return [
            'success' => true,
            'data' => [
                'ui' => 'interactive_list',
                'menu_options' => $rows,
                'product_label' => $wf['product_label'],
                'vendor_id' => $tenantId,
                'message' => implode("\n", $lines),
            ],
            'error' => null,
        ];
    }

    if ($tool === 'get_categories') {
        $CI =& get_instance();
        $sql = "SELECT c.id, c.name, COUNT(p.id) as product_count 
                FROM categories c 
                INNER JOIN products p ON p.category_id = c.id 
                WHERE p.vendor_id = ? AND p.status = 'active' 
                GROUP BY c.id HAVING product_count > 0 
                ORDER BY c.name ASC";
        $rows = $CI->db->query($sql, [$tenantId])->result_array();
        if (empty($rows)) {
            $rows = $CI->db->query("SELECT id, name FROM categories ORDER BY name ASC LIMIT 10")->result_array();
        }
        return ['success' => true, 'data' => ['categories' => $rows, 'count' => count($rows)], 'error' => null];
    }

    if ($tool === 'get_offers') {
        $CI =& get_instance();
        $now = date('Y-m-d H:i:s');
        $sql = "SELECT p.id, p.sku, p.name, p.price, p.sale_price, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON c.id = p.category_id 
                WHERE p.vendor_id = ? AND p.status = 'active' 
                  AND p.sale_price IS NOT NULL AND p.sale_price > 0 AND p.sale_price < p.price
                  AND (p.sale_start_at IS NULL OR p.sale_start_at <= ?)
                  AND (p.sale_end_at IS NULL OR p.sale_end_at >= ?)
                ORDER BY (p.price - p.sale_price) DESC LIMIT 10";
        $discounted = $CI->db->query($sql, [$tenantId, $now, $now])->result_array();
        return ['success' => true, 'data' => ['offers' => $discounted, 'count' => count($discounted)], 'error' => null];
    }

    if ($tool === 'confirm_order_summary') {
        return sk_ai_confirm_order_summary_tool($params, $tenantId);
    }

    if ($tool === 'create_order') {
        $CI =& get_instance();
        $CI->load->helper('sk_ai_workflow');
        $wf = sk_ai_workflow_for_vendor($tenantId);
        if (!$wf['ok']) {
            return [
                'success' => false,
                'data' => null,
                'error' => [
                    'code' => 'WORKFLOW_INVALID',
                    'message' => 'Sales workflow missing/invalid. Call handover_to_human.',
                ],
            ];
        }
        if (!empty($wf['workflow']['require_confirm_before_pay'])) {
            $code = trim((string)($params['confirmation_code'] ?? $params['confirm_code'] ?? ''));
            $conversationId = (int)($params['conversation_id'] ?? 0);
            $verified = false;
            if ($conversationId > 0 && sk_ai_workflow_confirmation_verified($conversationId, $tenantId)) {
                $verified = true;
            } elseif ($code !== '' && $conversationId > 0) {
                $check = sk_ai_workflow_verify_confirmation($conversationId, $code, $tenantId);
                $verified = !empty($check['ok']);
            }
            if (!$verified) {
                return [
                    'success' => false,
                    'data' => ['vendor_id' => $tenantId],
                    'error' => [
                        'code' => 'CONFIRMATION_REQUIRED',
                        'message' => 'Call confirm_order_summary first. Customer must confirm with confirmation_code before create_order.',
                    ],
                ];
            }
            $params['confirmed'] = true;
        }
        return sk_ai_create_order_tool($params, $tenantId);
    }

    if ($tool === 'get_order' || $tool === 'get_order_status') {
        $orderId = (int)($params['order_id'] ?? 0);
        $orderNumber = trim((string)($params['order_number'] ?? ''));
        if ($orderId <= 0 && $orderNumber !== '') {
            $CI =& get_instance();
            if (!isset($CI->Sk_Order_model)) {
                $CI->load->model('Sk_Order_model');
            }
            $row = $CI->db->where('order_number', $orderNumber)->get('orders')->row_array();
            $orderId = (int)($row['id'] ?? 0);
        }
        return sk_ai_get_order_status($orderId, $tenantId);
    }

    if ($tool === 'update_order') {
        $orderId = (int)($params['order_id'] ?? 0);
        $status = trim((string)($params['status'] ?? ''));
        if ($orderId <= 0 || $status === '') {
            return ['success' => false, 'data' => null, 'error' => ['code' => 'INVALID_ORDER', 'message' => 'order_id and status are required.']];
        }
        $CI =& get_instance();
        if (!isset($CI->Sk_Order_model)) {
            $CI->load->model('Sk_Order_model');
        }
        $order = $CI->Sk_Order_model->get_by_id($orderId);
        if (!$order) {
            return ['success' => false, 'data' => null, 'error' => ['code' => 'ORDER_NOT_FOUND', 'message' => 'Order not found.']];
        }
        if (!sk_ai_order_in_shop($order, $tenantId)) {
            return ['success' => false, 'data' => null, 'error' => ['code' => 'ORDER_FORBIDDEN', 'message' => 'That order is not from this shop.']];
        }
        $CI->Sk_Order_model->update_status($orderId, $status);
        return sk_ai_get_order_status($orderId, $tenantId);
    }

    if ($tool === 'create_payment_link') {
        return sk_ai_create_payment_link_tool($params, $tenantId);
    }

    if ($tool === 'get_payment_status') {
        return sk_ai_get_payment_status_tool($params, $tenantId);
    }

    if ($tool === 'generate_invoice' || $tool === 'get_invoice') {
        $orderId = (int)($params['order_id'] ?? 0);
        if ($tool === 'get_invoice' && $orderId <= 0) {
            // invoice_id currently maps to order_id in this shop.
            $orderId = (int)($params['invoice_id'] ?? 0);
        }
        $status = sk_ai_get_order_status($orderId, $tenantId);
        if (empty($status['success'])) {
            return $status;
        }
        if (strtolower((string)($status['data']['payment_status'] ?? '')) !== 'paid') {
            return [
                'success' => false,
                'data' => $status['data'],
                'error' => ['code' => 'PAYMENT_REQUIRED', 'message' => 'Invoice is only available after verified payment.'],
            ];
        }
        return sk_ai_generate_invoice($orderId, $tenantId);
    }

    if ($tool === 'get_delivery_status') {
        $orderId = (int)($params['order_id'] ?? 0);
        return sk_ai_get_delivery_status($orderId, $tenantId);
    }

    if ($tool === 'human_handoff' || $tool === 'handover_to_human') {
        return sk_ai_human_handoff($params, $tenantId);
    }

    if ($tool === 'get_tenant_config') {
        $CI =& get_instance();
        $settings = [];
        if (isset($CI->Sk_Admin_model)) {
            $settings = $CI->Sk_Admin_model->get_settings();
        }
        return [
            'success' => true,
            'data' => [
                'tenant_id' => $tenantId,
                'currency' => 'INR',
                'shipping_charge' => (float)($settings['shipping_charge'] ?? 0),
                'free_shipping_above' => (float)($settings['free_shipping_above'] ?? 0),
                'cod_enabled' => !empty($settings['cod_enabled']),
                'human_approval_required' => true,
            ],
            'error' => null,
        ];
    }

    if ($tool === 'save_conversation_state') {
        return sk_ai_save_conversation_state_tool($params, $tenantId);
    }

    // Unimplemented registry members must not invent success payloads.
    return [
        'success' => false,
        'data' => null,
        'error' => ['code' => 'MCP_TOOL_UNIMPLEMENTED', 'message' => 'Tool is registered but not implemented yet: ' . $tool],
    ];
}

function sk_ai_build_talkai_response(array $processed): array {
    $tenant = is_array($processed['tenant'] ?? null) ? $processed['tenant'] : [];
    $tool = $processed['tool'] ?? null;
    $toolResult = is_array($processed['tool_result'] ?? null) ? $processed['tool_result'] : [];
    $facts = [];

    if (!empty($toolResult['data']['products'])) {
        foreach (array_slice($toolResult['data']['products'], 0, 3) as $product) {
            $facts[] = [
                'type' => 'product',
                'name' => trim((string)($product['name'] ?? '')),
                'price' => (float)($product['price'] ?? 0),
                'available' => !empty($product['available']) || ((int)($product['stock'] ?? 0) > 0),
                'size' => trim((string)($product['size'] ?? '')),
                'currency' => trim((string)($product['currency'] ?? 'INR')),
            ];
        }
    }

    if (!empty($toolResult['data']['customer'])) {
        $customer = $toolResult['data']['customer'];
        $facts[] = [
            'type' => 'customer',
            'customer_id' => (int)($customer['customer_id'] ?? 0),
            'name' => trim((string)($customer['name'] ?? '')),
            'phone' => trim((string)($customer['phone'] ?? '')),
        ];
    }

    if (!empty($toolResult['data']['order'])) {
        $order = $toolResult['data']['order'];
        $facts[] = [
            'type' => 'order',
            'order_id' => (int)($order['order_id'] ?? 0),
            'status' => trim((string)($order['status'] ?? 'pending')),
            'payment_status' => trim((string)($order['payment_status'] ?? 'pending')),
        ];
    }

    return [
        'success' => true,
        'status' => 'ok',
        'reply' => (string)($processed['reply'] ?? ''),
        'intent' => (string)($processed['intent'] ?? 'general'),
        'tool' => $tool,
        'tool_calls' => $tool ? [$tool] : [],
        'facts' => $facts,
        'message_id' => (string)($processed['message_id'] ?? ''),
        'customer_phone' => (string)($processed['customer_phone'] ?? ''),
        'tenant' => $tenant,
        'raw_tool_result' => is_array($toolResult) ? $toolResult : [],
    ];
}

function sk_ai_process_whatsapp_message(array $payload, array $tenant = []): array {
    $message = sk_ai_normalize_whatsapp_message($payload);
    $tenant = $tenant ?: sk_ai_tenant_resolve($message);
    $text = trim((string)($message['text'] ?? ''));

    $result = [
        'message_id' => $message['message_id'],
        'phone_number_id' => $message['phone_number_id'],
        'customer_phone' => $message['customer_phone'],
        'tenant' => $tenant,
        'intent' => 'general',
        'tool' => null,
        'tool_result' => null,
        'reply' => '',
    ];

    if ($text === '') {
        $result['reply'] = 'I can help with products, stock, and orders. Please send your product query.';
        return $result;
    }

    $CI =& get_instance();
    $CI->load->helper('sk_wa_ai');
    if (sk_wa_ai_is_ready()) {
        $chat = sk_wa_ai_chat($text, $tenant, [], null);
        if (trim((string)($chat['reply'] ?? '')) !== '') {
            $result['intent'] = $chat['tool'] ?: 'llm';
            $result['tool'] = $chat['tool'];
            $result['tool_result'] = $chat['tool_result'];
            $result['reply'] = $chat['reply'];
            return $result;
        }
    }

    $intent = 'general';
    if (preg_match('/(shirt|dress|top|jeans|kurta|saree|product|stock|price|available|order|buy|photo|image)/ui', $text)) {
        $intent = 'product_search';
    }

    $result['intent'] = $intent;

    if ($intent === 'product_search') {
        $toolResult = sk_ai_mcp_execute_tool('search_products', ['query' => $text], $tenant);
        $result['tool'] = 'search_products';
        $result['tool_result'] = $toolResult;

        if (!empty($toolResult['data']['products'])) {
            $best = $toolResult['data']['products'][0];
            $result['reply'] = 'Yes bro 😊 ' . trim((string)($best['name'] ?? 'product')) . ' available. ' . ($best['size'] !== '' ? 'Size ' . $best['size'] . ' ' : '') . '₹' . number_format((float)($best['price'] ?? 0), 0) . '. Which size do you want?';
        } else {
            $result['reply'] = 'Sorry bro 😊 I could not find that item in this shop. I can check a similar product.';
        }
    }

    return $result;
}
