<?php
/**
 * Pinksterpark: make browsers pick up page-style changes immediately.
 *
 * Elementor writes each page's styles (including hero background pictures and spacing) to
 * wp-content/uploads/elementor/css/post-<id>.css and links it without a version number, so browsers keep
 * showing an old saved copy after a change. This adds the file's last-modified time to the link, so the
 * address changes whenever the file changes.
 *
 * Installed on pinksterpark.co.za as Code Snippets snippet "Pinksterpark fresh styles" (front-end scope).
 */
if (!defined('ABSPATH')) { exit; }

add_filter('style_loader_src', function ($src, $handle) {
    if (strpos($src, '/uploads/elementor/css/') === false) { return $src; }
    $uploads = wp_upload_dir();
    $file = trailingslashit($uploads['basedir']) . 'elementor/css/' . basename((string) parse_url($src, PHP_URL_PATH));
    if (file_exists($file)) { $src = add_query_arg('ppv', filemtime($file), $src); }
    return $src;
}, 99999, 2); // runs last: the theme strips "ver" from asset links
