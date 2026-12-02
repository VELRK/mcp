<?php
/**
 * HTTPS deploy webhook for Hostinger (called by GitHub Actions).
 *
 * Why: GitHub runners often cannot open SSH to Hostinger :65002 (i/o timeout).
 * This script runs ON the server and pulls main over git (outbound HTTPS), which works.
 *
 * Setup (once):
 * 1. Put the same random token in GitHub secret DEPLOY_WEBHOOK_TOKEN
 *    and in application/config/deploy_webhook_secret.php (see .example file).
 * 2. Optional GitHub secret DEPLOY_WEBHOOK_URL =
 *    https://superfinelabels.in/deal/deploy-webhook.php
 * 3. Ensure this file is live on the server (manual upload / one SSH pull).
 * 4. Re-run the failed GitHub Action (workflow_dispatch) or push to main.
 *
 * Security: header-only token (X-Deploy-Token), timing-safe compare, optional IP allowlist,
 * fixed command list (no user input in shell), POST only.
 */
declare(strict_types=1);

header('Content-Type: text/plain; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo "Method not allowed. Use POST.\n";
    exit;
}

// Header-only — never accept token via query/body (logs, Referer, proxies).
$token = (string)($_SERVER['HTTP_X_DEPLOY_TOKEN'] ?? '');

$expected = '';
$allowedIps = [];
$secretFile = __DIR__ . '/application/config/deploy_webhook_secret.php';
if (is_file($secretFile)) {
    $loaded = include $secretFile;
    if (is_string($loaded)) {
        $expected = $loaded;
    } elseif (is_array($loaded)) {
        $expected = (string)($loaded['token'] ?? '');
        if (!empty($loaded['allowed_ips']) && is_array($loaded['allowed_ips'])) {
            $allowedIps = array_values(array_filter(array_map('strval', $loaded['allowed_ips'])));
        }
    }
}

if ($expected === '' || strlen($expected) < 24 || $token === '' || !hash_equals($expected, $token)) {
    http_response_code(401);
    echo "Unauthorized.\n";
    exit;
}

if ($allowedIps) {
    $remote = (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '');
    $remote = trim(explode(',', $remote)[0]);
    $okIp = false;
    foreach ($allowedIps as $ip) {
        if ($ip !== '' && hash_equals($ip, $remote)) {
            $okIp = true;
            break;
        }
    }
    if (!$okIp) {
        http_response_code(403);
        echo "Forbidden.\n";
        exit;
    }
}

$root = __DIR__;
if (!is_dir($root . '/.git')) {
    http_response_code(500);
    echo "No .git directory at deploy root: {$root}\n";
    echo "Initialize git on the server once, then retry.\n";
    exit;
}

// Fixed allowlist only — never interpolate request data into the shell.
$commands = [
    'git remote set-url origin https://github.com/VELRK/deal.git',
    'git fetch origin main',
    'git reset --hard origin/main',
    'git rev-parse --short HEAD',
];

$lines = [];
$failed = false;
foreach ($commands as $cmd) {
    $lines[] = '$ ' . $cmd;
    $output = [];
    $code = 0;
    exec('cd ' . escapeshellarg($root) . ' && ' . $cmd . ' 2>&1', $output, $code);
    $lines = array_merge($lines, $output);
    if ($code !== 0) {
        $failed = true;
        $lines[] = "ERROR: exit code {$code}";
        break;
    }
}

$body = implode("\n", $lines) . "\n";
if ($failed) {
    http_response_code(500);
    echo "Deploy failed.\n" . $body;
    exit;
}

// After code pull: ensure newly added DB tables exist (AI sales workflows, payment connect, etc.).
$schemaScript = $root . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'ensure_schema.php';
if (is_file($schemaScript)) {
    $lines[] = '$ php scripts/ensure_schema.php';
    $output = [];
    $code = 0;
    exec('cd ' . escapeshellarg($root) . ' && php ' . escapeshellarg('scripts/ensure_schema.php') . ' 2>&1', $output, $code);
    $lines = array_merge($lines, $output);
    if ($code !== 0) {
        http_response_code(500);
        echo "Deploy OK but schema ensure failed.\n" . implode("\n", $lines) . "\n";
        exit;
    }
}

$seedScript = $root . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'seed_saree_catalog.php';
if (is_file($seedScript)) {
    $lines[] = '$ php scripts/seed_saree_catalog.php';
    $output = [];
    $code = 0;
    exec('cd ' . escapeshellarg($root) . ' && php ' . escapeshellarg('scripts/seed_saree_catalog.php') . ' 2>&1', $output, $code);
    $lines = array_merge($lines, $output);
    if ($code !== 0) {
        http_response_code(500);
        echo "Deploy OK but saree catalog seed failed.\n" . implode("\n", $lines) . "\n";
        exit;
    }
}

http_response_code(200);
echo "Deploy OK.\n" . implode("\n", $lines) . "\n";
exit;
