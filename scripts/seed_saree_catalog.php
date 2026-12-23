<?php
/**
 * Upsert 50 live-style saree products (gallery + details) and download photos.
 * Safe to run on every deploy: matching SKUs are updated, other products are left alone.
 *
 *   php scripts/seed_saree_catalog.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$dotenv = $root . DIRECTORY_SEPARATOR . 'application' . DIRECTORY_SEPARATOR . 'helpers' . DIRECTORY_SEPARATOR . 'sk_dotenv_helper.php';
if (is_file($dotenv)) {
    require_once $dotenv;
    sk_dotenv_load($root . DIRECTORY_SEPARATOR . '.env');
}
if (!defined('BASEPATH')) {
    define('BASEPATH', $root . DIRECTORY_SEPARATOR . 'system' . DIRECTORY_SEPARATOR);
}
if (!defined('ENVIRONMENT')) {
    define('ENVIRONMENT', getenv('CI_ENV') ?: 'production');
}

$dbFile = $root . DIRECTORY_SEPARATOR . 'application' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';
if (!is_file($dbFile)) {
    fwrite(STDERR, "database.php missing — skip saree seed.\n");
    exit(0);
}
$active_group = 'default';
$query_builder = true;
$db = [];
require $dbFile;
$cfg = $db[$active_group] ?? null;
if (!is_array($cfg) || empty($cfg['database'])) {
    fwrite(STDERR, "Invalid database config.\n");
    exit(1);
}
$mysqli = @new mysqli(
    (string)($cfg['hostname'] ?? 'localhost'),
    (string)($cfg['username'] ?? ''),
    (string)($cfg['password'] ?? ''),
    (string)$cfg['database']
);
if ($mysqli->connect_errno) {
    fwrite(STDERR, 'DB connect failed: ' . $mysqli->connect_error . PHP_EOL);
    exit(1);
}
$mysqli->set_charset((string)($cfg['char_set'] ?? 'utf8mb4'));

$hasProducts = $mysqli->query("SHOW TABLES LIKE 'products'");
if (!$hasProducts || $hasProducts->num_rows < 1) {
    echo "Saree seed skipped: products table missing.\n";
    $mysqli->close();
    exit(0);
}

const SAREE_CATALOG_REV = '3';

/** @return array<string,bool> */
function seed_columns(mysqli $db, string $table): array {
    $out = [];
    $res = $db->query('SHOW COLUMNS FROM `' . str_replace('`', '', $table) . '`');
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $out[(string)$row['Field']] = true;
        }
    }
    return $out;
}

function seed_slug(string $name): string {
    $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name) ?? '', '-'));
    return $slug !== '' ? $slug : 'saree';
}

function seed_id_by_slug(mysqli $db, string $table, string $slug, array $insert): int {
    $slugEsc = $db->real_escape_string($slug);
    $res = $db->query("SELECT id FROM `{$table}` WHERE slug = '{$slugEsc}' LIMIT 1");
    if ($res && ($row = $res->fetch_assoc())) {
        return (int)$row['id'];
    }
    $cols = seed_columns($db, $table);
    $data = [];
    foreach ($insert as $k => $v) {
        if (isset($cols[$k])) {
            $data[$k] = $v;
        }
    }
    if (!$data) {
        return 0;
    }
    $fields = [];
    $values = [];
    foreach ($data as $k => $v) {
        $fields[] = '`' . $k . '`';
        $values[] = $v === null ? 'NULL' : "'" . $db->real_escape_string((string)$v) . "'";
    }
    if (!$db->query('INSERT INTO `' . $table . '` (' . implode(',', $fields) . ') VALUES (' . implode(',', $values) . ')')) {
        fwrite(STDERR, "Insert {$table} {$slug}: {$db->error}\n");
        return 0;
    }
    return (int)$db->insert_id;
}

function seed_download(string $url, string $dest): bool {
    if (is_file($dest) && filesize($dest) > 8000) {
        return true;
    }
    $dir = dirname($dest);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return false;
    }
    $ch = curl_init($url);
    if ($ch === false) {
        return false;
    }
    $fh = fopen($dest . '.part', 'wb');
    if ($fh === false) {
        curl_close($ch);
        return false;
    }
    curl_setopt_array($ch, [
        CURLOPT_FILE => $fh,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 40,
        CURLOPT_CONNECTTIMEOUT => 12,
        CURLOPT_USERAGENT => 'TalkAIPilotSareeCatalog/1.0 (product seed; contact shop admin)',
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $ok = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    fclose($fh);
    $size = is_file($dest . '.part') ? (int)filesize($dest . '.part') : 0;
    $head = $size > 12 ? (string)file_get_contents($dest . '.part', false, null, 0, 12) : '';
    $isImage = strncmp($head, "\xFF\xD8\xFF", 3) === 0
        || strncmp($head, "\x89PNG", 4) === 0
        || strncmp($head, 'RIFF', 4) === 0
        || strncmp($head, 'GIF8', 4) === 0;
    if (!$ok || $code >= 400 || $size < 8000 || !$isImage) {
        @unlink($dest . '.part');
        return is_file($dest) && filesize($dest) > 8000;
    }
    @unlink($dest);
    return rename($dest . '.part', $dest);
}

$now = date('Y-m-d H:i:s');
$categories = [
    'silk-sarees' => ['Silk Sarees', 'Handwoven silk sarees for wedding, festival, and heirloom wear.'],
    'cotton-sarees' => ['Cotton Sarees', 'Breathable cotton and handloom sarees for everyday drapes.'],
    'designer-sarees' => ['Designer Sarees', 'Contemporary designer sarees with modern borders and pallus.'],
    'wedding-sarees' => ['Wedding Sarees', 'Bridal and reception silks with heavy zari and blouse pieces.'],
    'casual-sarees' => ['Casual Sarees', 'Light sarees for office, puja, and daily wear.'],
];
$categoryIds = [];
foreach ($categories as $slug => [$name, $desc]) {
    $categoryIds[$slug] = seed_id_by_slug($mysqli, 'categories', $slug, [
        'name' => $name,
        'slug' => $slug,
        'description' => $desc,
        'sort_order' => 1,
        'status' => 1,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
}

$brands = [
    'kanjivaram-house' => 'Kanjivaram House',
    'banarasi-weavers' => 'Banarasi Weavers',
    'paithani-atelier' => 'Paithani Atelier',
    'patola-guild' => 'Patola Guild',
    'handloom-collective' => 'Handloom Collective',
];
$brandIds = [];
foreach ($brands as $slug => $name) {
    $brandIds[$slug] = seed_id_by_slug($mysqli, 'brands', $slug, [
        'name' => $name,
        'slug' => $slug,
        'status' => 1,
        'created_at' => $now,
    ]);
}

$vendorId = 0;
$vendorCols = seed_columns($mysqli, 'vendors');
if ($vendorCols) {
    // Seed sarees belong to the VEL shop (vendor 2), not the first approved tenant.
    $vres = $mysqli->query("SELECT id FROM vendors WHERE id = 2 LIMIT 1");
    if ($vres && ($vrow = $vres->fetch_assoc())) {
        $vendorId = (int)$vrow['id'];
    } else {
        $vres = $mysqli->query("SELECT id FROM vendors WHERE status = 'approved' ORDER BY id ASC LIMIT 1");
        if ($vres && ($vrow = $vres->fetch_assoc())) {
            $vendorId = (int)$vrow['id'];
        }
    }
}

/** Direct Wikimedia originals — real saree photographs, not placeholders. */
$pool = [
    'https://upload.wikimedia.org/wikipedia/commons/0/0b/Bridal-sarees-kanchipuram-pachaiyappas-silks.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/thumb/f/f1/Kanchipuram_silk_sareer.JPG/1280px-Kanchipuram_silk_sareer.JPG',
    'https://upload.wikimedia.org/wikipedia/commons/9/93/Traditional_Bridal_Silk_Saree_%E2%80%93_Kanchipuram_Style.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/c/c8/Traditional_Silk_Saree_in_Dark_Green_with_Gold_Zari_and_Maroon_Border.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/d/d2/Traditional_Silk_Sarees_%E2%80%93_Indian_Silk_Saree_Craftsmanship.webp',
    'https://upload.wikimedia.org/wikipedia/commons/8/8b/Traditional_Silk_Sarees_%E2%80%93_Timeless_Kanchipuram_Elegance.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/5/5c/Chilly_Red_Bridal_Tissue_Silk_Saree_with_Silver_and_Gold_Zari.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/6/62/Green_brocade_silk_saree.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/3/30/Silk_saree.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/1/12/Silk_saree_2.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/e/e9/Banarasi_Silk_Saree.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/thumb/f/f0/Banarasi_sari_pallu_by_ashish4.JPG/1280px-Banarasi_sari_pallu_by_ashish4.JPG',
    'https://upload.wikimedia.org/wikipedia/commons/thumb/e/ec/Crape_silk_fabric_Banarasi_work_bandhani_saree.jpg/1280px-Crape_silk_fabric_Banarasi_work_bandhani_saree.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/e/e1/Shrimaa_banarasi_saree.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/4/4e/%27Sari%27_from_Varanasi_%28north-central_India%29%2C_silk_and_gold-wrapped_silk_yarn_with_supplementary_weft_brocade.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/2/2d/Allover_work_paithani_saree.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/7/72/Half_allover_work_paithani_saree.webp',
    'https://upload.wikimedia.org/wikipedia/commons/3/3b/Parrot_Peacock_border_paithani_saree.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/thumb/8/89/Wedding_saree_%281050936%29.jpg/1280px-Wedding_saree_%281050936%29.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/thumb/6/67/Wedding_saree_%284120283%29.jpg/1280px-Wedding_saree_%284120283%29.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/8/8a/Red_saree_look_for_girl.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/d/d1/Gujarat_patola.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/b/bc/Patola_%28India%29%2C_19th_century_%28CH_18437535%29.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/1/1c/Manamedu_Saree.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/thumb/8/8a/Tasar_Sarees.jpg/1280px-Tasar_Sarees.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/6/6d/Sambalpuri_Saree.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/6/67/Sambalpuri_saree.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/5/5b/Sambalpuri_saree1.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/1/15/Sambalpuri_saree_pallu.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/0/04/Sambalpuri_Odisha_Saree_Ekamra_Haat_Bhubaneswar.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/1/13/What_Makes_Vintage-Inspired_Borders_Interesting_in_Silk_Saree_Designs%3F.jpg',
    'https://upload.wikimedia.org/wikipedia/commons/4/4d/Woman%27s_Wedding_Sari_LACMA_M.71.37.2_%282_of_2%29.jpg',
];

$imageDir = $root . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'products' . DIRECTORY_SEPARATOR . 'seed';
$revFile = $imageDir . DIRECTORY_SEPARATOR . '.rev';
$forceImages = !is_file($revFile) || trim((string)file_get_contents($revFile)) !== SAREE_CATALOG_REV;
if ($forceImages && is_dir($imageDir)) {
    foreach (glob($imageDir . DIRECTORY_SEPARATOR . 'pool-*.*') ?: [] as $old) {
        if (is_file($old)) {
            @unlink($old);
        }
    }
}

$localPool = [];
$downloaded = 0;
$imageMiss = 0;
foreach ($pool as $i => $url) {
    $ext = 'jpg';
    if (preg_match('/\.(webp|png|jpe?g)(?:$|\?)/i', $url, $m)) {
        $ext = strtolower($m[1] === 'jpeg' ? 'jpg' : $m[1]);
    }
    $rel = 'images/products/seed/pool-' . sprintf('%02d', $i + 1) . '.' . $ext;
    $dest = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    if (!seed_download($url, $dest)) {
        $imageMiss++;
        fwrite(STDERR, "Image skipped: {$url}\n");
        continue;
    }
    $downloaded++;
    $localPool[] = $rel;
}
if (!$localPool) {
    fwrite(STDERR, "No saree images downloaded. Products were not written.\n");
    $mysqli->close();
    exit(1);
}
if (!is_dir($imageDir)) {
    @mkdir($imageDir, 0755, true);
}
file_put_contents($revFile, SAREE_CATALOG_REV);

/** name, type, fabric, color, hex, color2, occasion, work, origin, weave, zari, border, price, sale, stock, pattern, cat, brand */
$catalog = [
    ['Temple Border Kanjivaram Silk', 'Kanjivaram', 'Silk', 'Maroon', '#800000', 'Gold', 'Wedding', 'Zari Work', 'Tamil Nadu', 'Korvai', 'Pure zari', 'Temple', 18990, 16990, 140, 'Temple border', 'wedding-sarees', 'kanjivaram-house'],
    ['Mayil Border Kanjivaram', 'Kanjivaram', 'Silk', 'Peacock Green', '#0b6e4f', 'Gold', 'Bridal', 'Zari Work', 'Tamil Nadu', 'Korvai', 'Gold zari', 'Peacock', 24990, 22990, 96, 'Peacock motif', 'wedding-sarees', 'kanjivaram-house'],
    ['Classic Maroon Kanjivaram', 'Kanjivaram', 'Silk', 'Maroon', '#6b1d2a', 'Antique gold', 'Reception', 'Woven', 'Tamil Nadu', 'Korvai', 'Tested zari', 'Contrast', 15990, null, 160, 'Butta', 'silk-sarees', 'kanjivaram-house'],
    ['Royal Blue Kanjivaram', 'Kanjivaram', 'Silk', 'Royal Blue', '#1d3f8a', 'Gold', 'Wedding', 'Zari Work', 'Tamil Nadu', 'Korvai', 'Gold zari', 'Wide zari', 21990, 19990, 88, 'Checks', 'wedding-sarees', 'kanjivaram-house'],
    ['Mustard Korvai Silk', 'Kanjivaram', 'Silk', 'Mustard', '#c48a12', 'Maroon', 'Festival', 'Zari Work', 'Tamil Nadu', 'Korvai', 'Half-fine zari', 'Temple', 12990, 11490, 180, 'Small butta', 'silk-sarees', 'kanjivaram-house'],
    ['Ivory Kanjivaram with Red Pallu', 'Kanjivaram', 'Silk', 'Ivory', '#f4efe4', 'Red', 'Reception', 'Woven', 'Tamil Nadu', 'Korvai', 'Silver-gold zari', 'Contrast pallu', 27990, null, 72, 'Floral', 'wedding-sarees', 'kanjivaram-house'],
    ['Deep Green Kanjivaram', 'Kanjivaram', 'Silk', 'Dark Green', '#0e3b2e', 'Maroon', 'Wedding', 'Zari Work', 'Tamil Nadu', 'Korvai', 'Gold zari', 'Maroon border', 20990, 18990, 110, 'Traditional', 'silk-sarees', 'kanjivaram-house'],
    ['Ruby Tissue Kanjivaram', 'Kanjivaram', 'Tissue Silk', 'Ruby', '#9b1b30', 'Silver', 'Bridal', 'Zari Work', 'Tamil Nadu', 'Tissue', 'Silver zari', 'Tissue border', 32990, 29990, 64, 'All-over zari', 'wedding-sarees', 'kanjivaram-house'],
    ['Lavender Kanjivaram', 'Kanjivaram', 'Silk', 'Lavender', '#b7a0c8', 'Gold', 'Sangeet', 'Woven', 'Tamil Nadu', 'Korvai', 'Gold zari', 'Narrow', 14990, 13490, 150, 'Small checks', 'silk-sarees', 'kanjivaram-house'],
    ['Black and Gold Kanjivaram', 'Kanjivaram', 'Silk', 'Black', '#111111', 'Gold', 'Reception', 'Zari Work', 'Tamil Nadu', 'Korvai', 'Pure zari', 'Broad gold', 35990, null, 54, 'Heavy border', 'wedding-sarees', 'kanjivaram-house'],
    ['Banarasi Jangla Silk', 'Banarasi', 'Silk', 'Red', '#b11226', 'Gold', 'Wedding', 'Woven', 'Uttar Pradesh (Varanasi)', 'Kadwa', 'Gold zari', 'Jangla', 16990, 15490, 130, 'Jaal', 'silk-sarees', 'banarasi-weavers'],
    ['Banarasi Tanchoi', 'Banarasi', 'Silk', 'Bottle Green', '#0f4c3a', 'Gold', 'Festival', 'Woven', 'Uttar Pradesh (Varanasi)', 'Tanchoi', 'Gold zari', 'Meenakari', 18990, null, 120, 'All-over weave', 'silk-sarees', 'banarasi-weavers'],
    ['Rani Pink Banarasi', 'Banarasi', 'Silk', 'Rani Pink', '#d81b60', 'Gold', 'Sangeet', 'Zari Work', 'Uttar Pradesh (Varanasi)', 'Kadwa', 'Tested zari', 'Floral border', 13990, 12490, 170, 'Floral booti', 'silk-sarees', 'banarasi-weavers'],
    ['Midnight Blue Banarasi', 'Banarasi', 'Silk', 'Navy', '#0b1f4b', 'Gold', 'Reception', 'Woven', 'Uttar Pradesh (Varanasi)', 'Kadwa', 'Gold zari', 'Kadhuan border', 22990, 20990, 90, 'Jaal pallu', 'wedding-sarees', 'banarasi-weavers'],
    ['Cream Banarasi with Red Border', 'Banarasi', 'Silk', 'Cream', '#f6f0e4', 'Red', 'Puja / Religious', 'Woven', 'Uttar Pradesh (Varanasi)', 'Kadwa', 'Gold zari', 'Red selvedge', 11990, null, 200, 'Booti', 'silk-sarees', 'banarasi-weavers'],
    ['Banarasi Tissue Gold', 'Banarasi', 'Tissue Silk', 'Gold', '#c9a227', 'Maroon', 'Bridal', 'Zari Work', 'Uttar Pradesh (Varanasi)', 'Tissue', 'Gold zari', 'Tissue', 28990, 26990, 70, 'Shimmer', 'wedding-sarees', 'banarasi-weavers'],
    ['Orange Banarasi Cutwork', 'Banarasi', 'Silk', 'Orange', '#e06a12', 'Gold', 'Mehendi', 'Cutwork', 'Uttar Pradesh (Varanasi)', 'Kadwa', 'Gold zari', 'Cutwork', 15990, 14490, 115, 'Cutwork jaal', 'designer-sarees', 'banarasi-weavers'],
    ['Wine Banarasi', 'Banarasi', 'Silk', 'Wine', '#6a1b3a', 'Antique gold', 'Anniversary', 'Woven', 'Uttar Pradesh (Varanasi)', 'Kadwa', 'Antique zari', 'Traditional', 17990, null, 125, 'Paisley', 'silk-sarees', 'banarasi-weavers'],
    ['Yellow Banarasi Festive', 'Banarasi', 'Silk', 'Yellow', '#e2b007', 'Red', 'Festival', 'Zari Work', 'Uttar Pradesh (Varanasi)', 'Kadwa', 'Gold zari', 'Temple', 10990, 9990, 210, 'Butta', 'silk-sarees', 'banarasi-weavers'],
    ['Silver Banarasi Tissue', 'Banarasi', 'Tissue Silk', 'Silver', '#c0c6ce', 'Pink', 'Party', 'Zari Work', 'Uttar Pradesh (Varanasi)', 'Tissue', 'Silver zari', 'Fine', 19990, 17990, 100, 'All-over', 'designer-sarees', 'banarasi-weavers'],
    ['Peacock Paithani', 'Paithani', 'Silk', 'Peacock Green', '#067a63', 'Gold', 'Bridal', 'Woven', 'Maharashtra', 'Paithani', 'Gold zari', 'Peacock', 42990, 39990, 48, 'Peacock border', 'wedding-sarees', 'paithani-atelier'],
    ['Parrot Border Paithani', 'Paithani', 'Silk', 'Purple', '#5c2d91', 'Gold', 'Wedding', 'Woven', 'Maharashtra', 'Paithani', 'Gold zari', 'Parrot', 38990, null, 52, 'Parrot motif', 'wedding-sarees', 'paithani-atelier'],
    ['Half All-over Paithani', 'Paithani', 'Silk', 'Magenta', '#c2185b', 'Gold', 'Reception', 'Woven', 'Maharashtra', 'Paithani', 'Gold zari', 'Narali', 34990, 32990, 60, 'Half body', 'silk-sarees', 'paithani-atelier'],
    ['Lotus Paithani', 'Paithani', 'Silk', 'Pink', '#e8a0b0', 'Green', 'Sangeet', 'Woven', 'Maharashtra', 'Paithani', 'Gold zari', 'Lotus', 29990, 27990, 74, 'Lotus butta', 'silk-sarees', 'paithani-atelier'],
    ['Royal Purple Paithani', 'Paithani', 'Silk', 'Purple', '#4a148c', 'Gold', 'Bridal', 'Zari Work', 'Maharashtra', 'Paithani', 'Pure zari', 'Broad', 45990, null, 40, 'Traditional', 'wedding-sarees', 'paithani-atelier'],
    ['Double Ikat Patola', 'Patola', 'Silk', 'Red', '#a32020', 'Ivory', 'Wedding', 'Woven', 'Gujarat', 'Double ikat', 'Resham', 'Ikat', 52990, 49990, 36, 'Geometric ikat', 'wedding-sarees', 'patola-guild'],
    ['Patan Patola Silk', 'Patola', 'Silk', 'Maroon', '#7a1f2b', 'Yellow', 'Bridal', 'Woven', 'Gujarat', 'Patola', 'Resham', 'Elephant', 56990, null, 28, 'Elephant border', 'wedding-sarees', 'patola-guild'],
    ['Navrangi Patola', 'Patola', 'Silk', 'Multi', '#c62828', 'Green', 'Festival', 'Woven', 'Gujarat', 'Double ikat', 'Resham', 'Navrangi', 48990, 45990, 32, 'Multi ikat', 'silk-sarees', 'patola-guild'],
    ['Sambalpuri Ikat Silk', 'Sambalpuri', 'Silk', 'Red', '#b71c1c', 'Black', 'Festival', 'Woven', 'Odisha', 'Ikat', 'Resham', 'Bandha', 8990, 7990, 190, 'Ikat', 'silk-sarees', 'handloom-collective'],
    ['Sambalpuri Pallu Silk', 'Sambalpuri', 'Silk', 'Maroon', '#6d1b2a', 'Cream', 'Puja / Religious', 'Woven', 'Odisha', 'Bandha', 'Resham', 'Temple', 7490, null, 220, 'Pallu ikat', 'silk-sarees', 'handloom-collective'],
    ['Black Sambalpuri', 'Sambalpuri', 'Silk', 'Black', '#1a1a1a', 'Red', 'Party', 'Woven', 'Odisha', 'Ikat', 'Resham', 'Pasapalli', 9990, 8990, 160, 'Pasapalli', 'designer-sarees', 'handloom-collective'],
    ['Cream Sambalpuri Cotton Silk', 'Sambalpuri', 'Cotton Silk', 'Cream', '#f3ead7', 'Maroon', 'Office / Formal', 'Woven', 'Odisha', 'Ikat', 'Resham', 'Fine', 5490, 4990, 240, 'Small ikat', 'casual-sarees', 'handloom-collective'],
    ['Tussar Ghicha Silk', 'Tussar', 'Tussar Silk', 'Gold Beige', '#c2a36b', 'Brown', 'Office / Formal', 'Woven', 'West Bengal', 'Plain weave', 'Resham', 'Temple', 6490, null, 200, 'Natural slub', 'casual-sarees', 'handloom-collective'],
    ['Tussar with Maroon Border', 'Tussar', 'Tussar Silk', 'Beige', '#d8c3a5', 'Maroon', 'Casual', 'Woven', 'Bihar', 'Handloom', 'Resham', 'Contrast', 5990, 5290, 230, 'Slub', 'cotton-sarees', 'handloom-collective'],
    ['Mustard Tussar Festive', 'Tussar', 'Tussar Silk', 'Mustard', '#d4a017', 'Green', 'Festival', 'Thread Work', 'West Bengal', 'Handloom', 'Resham', 'Contrast', 7290, 6590, 170, 'Stripe', 'silk-sarees', 'handloom-collective'],
    ['Handloom Cotton Temple Border', 'Handloom', 'Cotton', 'Ivory', '#f7f1e3', 'Red', 'Casual', 'Woven', 'Tamil Nadu', 'Handloom', 'Cotton zari', 'Temple', 2490, 2190, 260, 'Temple', 'cotton-sarees', 'handloom-collective'],
    ['Chettinad Cotton Checks', 'Chettinad', 'Cotton', 'Mustard', '#e0a106', 'Black', 'Office / Formal', 'Woven', 'Tamil Nadu', 'Handloom', 'None', 'Checks', 1890, null, 280, 'Checks', 'cotton-sarees', 'handloom-collective'],
    ['Bengal Cotton Tant', 'Tant', 'Cotton', 'White', '#f8f8f8', 'Red', 'Puja / Religious', 'Woven', 'West Bengal', 'Tant', 'None', 'Woven', 1690, 1490, 300, 'Fine stripe', 'cotton-sarees', 'handloom-collective'],
    ['Mangalgiri Cotton', 'Mangalgiri', 'Cotton', 'Teal', '#0e7c86', 'Gold', 'Casual', 'Woven', 'Andhra Pradesh', 'Handloom', 'Zari', 'Nizam border', 2290, null, 240, 'Solid', 'cotton-sarees', 'handloom-collective'],
    ['Kalamkari Cotton', 'Kalamkari', 'Cotton', 'Indigo', '#1a237e', 'Red', 'Festival', 'Kalamkari', 'Andhra Pradesh', 'Hand block', 'None', 'Printed', 3290, 2890, 180, 'Mythological', 'cotton-sarees', 'handloom-collective'],
    ['Bagru Block Print Cotton', 'Block Print', 'Cotton', 'Indigo', '#283593', 'Red', 'Casual', 'Block Print', 'Rajasthan', 'Hand block', 'None', 'Printed', 2790, null, 210, 'Floral block', 'casual-sarees', 'handloom-collective'],
    ['Bandhani Georgette', 'Bandhani', 'Georgette', 'Red', '#c62828', 'Yellow', 'Festival', 'Bandhani / Tie-Dye', 'Gujarat', 'Bandhani', 'None', 'Tie-dye', 4590, 3990, 190, 'Bandhani', 'designer-sarees', 'patola-guild'],
    ['Chanderi Silk Cotton', 'Chanderi', 'Chanderi Silk', 'Pastel Pink', '#f3c6d3', 'Gold', 'Party', 'Woven', 'Madhya Pradesh', 'Chanderi', 'Zari', 'Fine zari', 6890, 6290, 150, 'Sheer body', 'designer-sarees', 'handloom-collective'],
    ['Kota Doria Checks', 'Kota', 'Kota', 'Peach', '#f6c7a1', 'Gold', 'Office / Formal', 'Woven', 'Rajasthan', 'Kota doria', 'Zari', 'Check', 3990, null, 200, 'Khat', 'casual-sarees', 'handloom-collective'],
    ['Designer Sequin Georgette', 'Designer', 'Georgette', 'Wine', '#6a1230', 'Gold', 'Party', 'Sequence / Sequin', 'Maharashtra', 'Embellished', 'Sequin', 'Sequin border', 7990, 6990, 140, 'Sequin scatter', 'designer-sarees', 'paithani-atelier'],
    ['Embroidered Net Saree', 'Designer', 'Net', 'Blush', '#f4c2c2', 'Gold', 'Sangeet', 'Embroidery', 'Delhi', 'Embroidered', 'Sequin', 'Scallop', 8990, null, 120, 'Floral embroidery', 'designer-sarees', 'banarasi-weavers'],
    ['Mirror Work Georgette', 'Designer', 'Georgette', 'Navy', '#14213d', 'Silver', 'Mehendi', 'Mirror Work', 'Gujarat', 'Embellished', 'Mirror', 'Mirror border', 7590, 6890, 130, 'Mirror butta', 'designer-sarees', 'patola-guild'],
    ['Printed Crepe Daily Wear', 'Printed', 'Crepe', 'Sage', '#8aa37b', 'Brown', 'Casual', 'Digital Print', 'Karnataka', 'Printed', 'None', 'Printed', 1990, 1690, 260, 'Floral print', 'casual-sarees', 'handloom-collective'],
    ['Linen Saree Office Edit', 'Linen', 'Linen', 'Olive', '#6b7040', 'Beige', 'Office / Formal', 'Plain', 'Kerala', 'Plain weave', 'None', 'Solid', 3490, null, 180, 'Solid', 'casual-sarees', 'handloom-collective'],
    ['Bridal Red Silk with Gold Pallu', 'Bridal', 'Silk', 'Red', '#9b0d18', 'Gold', 'Bridal', 'Zari Work', 'Tamil Nadu', 'Korvai', 'Pure zari', 'Heavy pallu', 38990, 35990, 58, 'Bridal', 'wedding-sarees', 'kanjivaram-house'],
];

$productCols = seed_columns($mysqli, 'products');
$imageCols = seed_columns($mysqli, 'product_images');
$hasImages = (bool)$imageCols;
$variantCols = [];
$variantTable = $mysqli->query("SHOW TABLES LIKE 'product_variants'");
if ($variantTable && $variantTable->num_rows > 0) {
    $variantCols = seed_columns($mysqli, 'product_variants');
}
$unitId = 0;
$unitTable = $mysqli->query("SHOW TABLES LIKE 'variant_units'");
if ($unitTable && $unitTable->num_rows > 0) {
    $ures = $mysqli->query("SELECT id FROM variant_units WHERE name LIKE '%iece%' OR name LIKE '%pc%' OR code IN ('pc','piece') ORDER BY id ASC LIMIT 1");
    if ($ures && ($urow = $ures->fetch_assoc())) {
        $unitId = (int)$urow['id'];
    }
}

$poolCount = count($localPool);
$saved = 0;
$updated = 0;
foreach ($catalog as $index => $row) {
    [$name, $type, $fabric, $color, $hex, $color2, $occasion, $work, $origin, $weave, $zari, $border, $price, $sale, $stock, $pattern, $catSlug, $brandSlug] = $row;
    $n = $index + 1;
    $sku = 'SEED-SAREE-' . sprintf('%03d', $n);
    $slug = seed_slug($name) . '-' . sprintf('%03d', $n);
    $catId = $categoryIds[$catSlug] ?? 0;
    $brandId = $brandIds[$brandSlug] ?? 0;
    $shots = [];
    for ($g = 0; $g < 4; $g++) {
        $shots[] = $localPool[($index + $g) % $poolCount];
    }
    $thumb = $shots[0];
    $short = $type . ' ' . strtolower($fabric) . ' saree in ' . strtolower($color) . ' with ' . strtolower($border) . ' border. Blouse piece included. Stock ' . $stock . ' pieces.';
    $description = '<p>' . htmlspecialchars($name, ENT_QUOTES) . ' is a ready-to-ship ' . htmlspecialchars(strtolower($fabric), ENT_QUOTES)
        . ' saree woven in the ' . htmlspecialchars($weave, ENT_QUOTES) . ' tradition of ' . htmlspecialchars($origin, ENT_QUOTES)
        . '. The body is ' . htmlspecialchars(strtolower($color), ENT_QUOTES) . ' with ' . htmlspecialchars(strtolower($color2), ENT_QUOTES)
        . ' accents and a ' . htmlspecialchars(strtolower($border), ENT_QUOTES) . ' border. The pallu carries ' . htmlspecialchars(strtolower($pattern), ENT_QUOTES) . ' work.</p>'
        . '<h3>What you receive</h3><ul>'
        . '<li>Saree length 5.50 metres, blouse piece 0.80 metre, unstitched</li>'
        . '<li>Fabric: ' . htmlspecialchars($fabric, ENT_QUOTES) . '</li>'
        . '<li>Weave: ' . htmlspecialchars($weave, ENT_QUOTES) . ' · Work: ' . htmlspecialchars($work, ENT_QUOTES) . '</li>'
        . '<li>Zari: ' . htmlspecialchars($zari, ENT_QUOTES) . '</li>'
        . '<li>Occasion: ' . htmlspecialchars($occasion, ENT_QUOTES) . '</li>'
        . '</ul>'
        . '<h3>Care and dispatch</h3><p>Dry clean only. Do not bleach. Iron on the reverse at low heat. Packed flat and shipped in 2 to 4 working days. Easy 7-day return on unused pieces with tags intact.</p>';
    $data = [
        'name' => $name,
        'slug' => $slug,
        'sku' => $sku,
        'category_id' => $catId > 0 ? $catId : null,
        'brand_id' => $brandId > 0 ? $brandId : null,
        'description' => $description,
        'short_desc' => $short,
        'price' => number_format((float)$price, 2, '.', ''),
        'sale_price' => $sale === null ? null : number_format((float)$sale, 2, '.', ''),
        'stock' => (int)$stock,
        'min_order_qty' => 1,
        'thumbnail' => $thumb,
        'og_image' => $thumb,
        'featured' => $n <= 12 ? 1 : 0,
        'hot_sale' => $sale !== null ? 1 : 0,
        'special_product' => $n % 5 === 0 ? 1 : 0,
        'nav_featured' => $n % 4 === 1 ? 1 : 0,
        'status' => 'active',
        'listing_status' => 'ACTIVE',
        'fabric' => $fabric,
        'saree_type' => $type,
        'color' => $color,
        'color_hex' => $hex,
        'color2' => $color2,
        'brand_color' => $color,
        'occasion' => $occasion,
        'work_type' => $work,
        'blouse_included' => 1,
        'blouse_length' => '0.80',
        'saree_length' => '5.50',
        'wash_care' => 'Dry Clean Only',
        'origin_state' => $origin,
        'weave_type' => $weave,
        'zari_type' => $zari,
        'border_type' => $border,
        'pattern' => $pattern,
        'transparency' => in_array($fabric, ['Kota', 'Net', 'Chanderi Silk'], true) ? 'semi-sheer' : 'opaque',
        'set_contains' => '1 saree (5.50 m) + 1 unstitched blouse piece (0.80 m)',
        'weight' => '0.80',
        'net_weight' => '0.75',
        'tags' => strtolower($type . ', ' . $fabric . ', ' . $color . ', ' . $occasion . ', saree, blouse'),
        'subtitle' => $type . ' · ' . $fabric . ' · ' . $color,
        'model_name' => $sku,
        'style_code' => $sku,
        'meta_title' => $name . ' | ' . $type . ' Saree',
        'meta_desc' => $short,
        'meta_keywords' => strtolower($type . ', ' . $fabric . ', ' . $color . ' saree, ' . $occasion),
        'suitable_for' => 'Women',
        'return_policy' => 'Unused saree with tags can be returned within 7 days of delivery.',
        'shipping_info' => 'Ships in 2 to 4 working days. Blouse piece is included and unstitched.',
        'hsn_code' => '500720',
        'tax_code' => 'GST5',
        'tax_rate' => '5.00',
        'shipping_mode' => 'default',
        'procurement_type' => 'IN_STOCK',
        'procurement_sla' => 2,
        'manufacturer_name' => $brands[$brandSlug] ?? 'Handloom Collective',
        'manufacturer_address' => $origin,
        'updated_at' => $now,
    ];
    if ($vendorId > 0) {
        $data['vendor_id'] = $vendorId;
    }

    $skuEsc = $mysqli->real_escape_string($sku);
    $existing = $mysqli->query("SELECT id FROM products WHERE sku = '{$skuEsc}' LIMIT 1");
    $productId = 0;
    $isUpdate = false;
    if ($existing && ($erow = $existing->fetch_assoc())) {
        $productId = (int)$erow['id'];
        $isUpdate = true;
    }

    $sets = [];
    foreach ($data as $col => $val) {
        if (!isset($productCols[$col])) {
            continue;
        }
        if ($isUpdate && $col === 'vendor_id' && $vendorId < 1) {
            continue;
        }
        $sets[] = '`' . $col . '` = ' . ($val === null ? 'NULL' : "'" . $mysqli->real_escape_string((string)$val) . "'");
    }
    if ($isUpdate) {
        if (!$mysqli->query('UPDATE products SET ' . implode(', ', $sets) . " WHERE id = {$productId}")) {
            fwrite(STDERR, "Update {$sku}: {$mysqli->error}\n");
            continue;
        }
        $updated++;
    } else {
        if (isset($productCols['created_at'])) {
            $sets[] = "`created_at` = '" . $mysqli->real_escape_string($now) . "'";
        }
        if (!$mysqli->query('INSERT INTO products SET ' . implode(', ', $sets))) {
            fwrite(STDERR, "Insert {$sku}: {$mysqli->error}\n");
            continue;
        }
        $productId = (int)$mysqli->insert_id;
        $saved++;
    }

    if ($hasImages && $productId > 0) {
        $mysqli->query('DELETE FROM product_images WHERE product_id = ' . $productId);
        foreach ($shots as $sort => $path) {
            $img = [
                'product_id' => $productId,
                'image' => $path,
                'alt' => $name . ' photo ' . ($sort + 1),
                'sort_order' => $sort,
            ];
            if ($vendorId > 0) {
                $img['vendor_id'] = $vendorId;
            }
            $parts = [];
            foreach ($img as $col => $val) {
                if (!isset($imageCols[$col])) {
                    continue;
                }
                $parts[] = '`' . $col . '` = ' . "'" . $mysqli->real_escape_string((string)$val) . "'";
            }
            if ($parts) {
                $mysqli->query('INSERT INTO product_images SET ' . implode(', ', $parts));
            }
        }
    }

    if ($variantCols && $productId > 0) {
        $vsku = $sku . '-PC';
        $mysqli->query("DELETE FROM product_variants WHERE product_id = {$productId} AND sku LIKE 'SEED-SAREE-%'");
        $variant = [
            'product_id' => $productId,
            'unit_id' => $unitId > 0 ? $unitId : null,
            'label' => '1 pc',
            'unit_value' => '1',
            'price' => number_format((float)$price, 2, '.', ''),
            'sale_price' => $sale === null ? null : number_format((float)$sale, 2, '.', ''),
            'stock' => (int)$stock,
            'sku' => $vsku,
            'image' => $thumb,
            'is_default' => 1,
            'sort_order' => 0,
            'status' => 1,
        ];
        if ($vendorId > 0) {
            $variant['vendor_id'] = $vendorId;
        }
        $parts = [];
        foreach ($variant as $col => $val) {
            if (!isset($variantCols[$col])) {
                continue;
            }
            $parts[] = '`' . $col . '` = ' . ($val === null ? 'NULL' : "'" . $mysqli->real_escape_string((string)$val) . "'");
        }
        if ($parts) {
            $mysqli->query('INSERT INTO product_variants SET ' . implode(', ', $parts));
        }
    }
}

echo 'Saree catalog: ' . count($catalog) . " defined, {$saved} inserted, {$updated} updated, {$downloaded} images ready, {$imageMiss} image misses.\n";
$mysqli->close();
exit(0);
