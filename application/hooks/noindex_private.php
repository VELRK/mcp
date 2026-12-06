<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Keep admin, dashboard, and login URLs out of search results.
 * Public marketing pages are not in this list.
 */
function sk_noindex_private_areas($params = '')
{
    $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $path = strtolower(trim((string) $path, '/'));
    if (strpos($path, 'index.php/') === 0) {
        $path = substr($path, strlen('index.php/'));
    } elseif ($path === 'index.php') {
        $path = '';
    }
    $first = ($path === '' || $path === false) ? '' : strtok($path, '/');
    $private = array('admin', 'shopkart', 'dashboard', 'login', 'register', 'auth');
    if (!in_array($first, $private, true)) {
        return;
    }
    if (!headers_sent()) {
        header('X-Robots-Tag: noindex, nofollow');
    }
}
