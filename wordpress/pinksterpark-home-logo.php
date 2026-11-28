<?php
/**
 * Pinksterpark: larger, more prominent header logo on the Home page only.
 * Desktop 280x140 (theme default 200x100), phone 190x95 (theme default 100x50); the header grows to fit.
 *
 * Installed on pinksterpark.co.za as Code Snippets snippet "Pinksterpark home logo size" (front-end scope).
 * Source of truth: paste the contents (without the opening <?php line) into the snippet when this file changes.
 * To use the larger logo on every page, remove the is_front_page() line and the ".home " prefixes.
 */
if (!defined('ABSPATH')) { exit; }

add_action('wp_head', function () {
    if (!is_front_page()) { return; }
    echo '<style id="pp-home-logo">'
       . '.home .header-desktop .logo-desktop img{width:280px!important;height:140px!important;max-width:none!important;max-height:none!important}'
       . '.home .header-desktop .header-top .navbar,.home .header-desktop .header-top .header-inner-wrap{height:auto!important}'
       . '.home .header-desktop .logo-desktop{height:auto!important;padding:8px 0}'
       . '.home #header-mobile{height:auto!important;min-height:60px}'
       . '.home .logo-mobile img{width:190px!important;height:95px!important;max-width:none!important;max-height:none!important;margin:6px 0}'
       . '</style>' . "\n";
}, 99);
