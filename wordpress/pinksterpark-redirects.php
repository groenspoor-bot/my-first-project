<?php
/**
 * Pinksterpark: permanent redirects for renamed pages.
 * Installed on pinksterpark.co.za as Code Snippets snippet "Pinksterpark redirects" (id 7, front-end scope).
 * Paste the contents (without the opening <?php line) into the snippet when this file changes.
 */
if (!defined('ABSPATH')) { exit; }
add_action('template_redirect', function () {
    $map = array(
        'listings-grid-v7-full-width-3cols' => '/available-homes/',
        'grid-full-width-2-cols'            => '/accommodation/',
    );
    $path = trim((string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH), '/');
    if (isset($map[$path])) {
        $query = isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
        wp_safe_redirect(home_url($map[$path]) . $query, 301);
        exit;
    }
}, 1);
