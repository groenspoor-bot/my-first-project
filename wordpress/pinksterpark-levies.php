<?php
/**
 * Pinksterpark: automatic "Monthly Levies" text on listings.
 * For Sale  -> R28.50 x size in m2, calculated from the listing's size.
 * For Rent  -> fixed notice about additional levies.
 *
 * Installed on pinksterpark.co.za as Code Snippets snippet "Pinksterpark automatic levies" (id 6).
 * This file is the source of truth; paste its contents (without the opening <?php line) into the snippet.
 * To change the rate or the rental wording, edit the two constants below.
 */
if (!defined('ABSPATH')) { exit; }
define('PP_LEVY_RATE_PER_M2', 28.50);
define('PP_LEVY_RENT_TEXT', 'In addition to rent, water, sanitation and refuse removal levies apply.');

add_filter('get_post_metadata', function ($value, $post_id, $meta_key, $single) {
    if ($meta_key !== 'fave_monthly-levies') { return $value; }
    if (is_admin() && !wp_doing_ajax()) { return $value; }
    if (get_post_type($post_id) !== 'property') { return $value; }
    $text = null;
    if (has_term('for-rent', 'property_status', $post_id)) {
        $text = PP_LEVY_RENT_TEXT;
    } elseif (has_term('for-sale', 'property_status', $post_id)) {
        $size = (float) str_replace(array(' ', ','), array('', '.'), (string) get_post_meta($post_id, 'fave_property_size', true));
        if ($size > 0) { $text = 'R' . number_format($size * PP_LEVY_RATE_PER_M2, 2, '.', ','); }
    }
    if ($text === null) { return $value; }
    return $single ? $text : array($text);
}, 10, 4);

/* Give the levies line its own row on listing cards so longer text never runs under the Details button. */
add_action('wp_head', function () {
    echo '<style id="pp-levies-css">.item-amenities li.h-monthly-levies{flex:1 1 100%;display:block!important;margin-right:0!important;line-height:1.45}.item-amenities li.h-monthly-levies .hz-figure{font-weight:inherit}.item-amenities li.h-monthly-levies~li.h-type{min-height:40px;align-items:center}</style>' . "\n";
});
