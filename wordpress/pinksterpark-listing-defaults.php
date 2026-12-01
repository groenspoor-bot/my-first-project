<?php
/**
 * Pinksterpark: sensible defaults for homes added through the short "Create a Listing" form.
 *
 * The form only asks for title, description, For Sale / For Rent, price, photos, bedrooms, size and
 * house number. Everything else a listing needs is filled in here when it is left empty:
 *  - address        -> the Pinksterpark address
 *  - property type  -> Residential
 *  - size unit      -> m2
 *  - rentals        -> price shown "per month"
 *  - agent box      -> hidden (enquiries go to the Pinksterpark Office)
 * Values that have been filled in (for example through the WordPress admin editor) are never overwritten.
 *
 * Installed on pinksterpark.co.za as Code Snippets snippet "Pinksterpark listing defaults" (runs everywhere).
 * Source of truth: paste the contents (without the opening <?php line) into the snippet when this file changes.
 */
if (!defined('ABSPATH')) { exit; }

function pp_listing_apply_defaults($post_id) {
    if (get_post_type($post_id) !== 'property') { return; }
    $status = get_post_status($post_id);
    if (!$status || in_array($status, array('auto-draft', 'trash'), true)) { return; }

    $defaults = array(
        'fave_property_map_address'  => 'Pinksterpark, C/O N2 Highway & Mondeor Road, Helderberg Rural, Cape Town, 7135',
        'fave_property_address'      => 'C/O N2 Highway & Mondeor Road',
        'fave_property_zip'          => '7135',
        'fave_property_size_prefix'  => 'm²',
        'fave_agent_display_option'  => 'none',
        'fave_property_map'          => '0',
    );
    foreach ($defaults as $key => $value) {
        if ((string) get_post_meta($post_id, $key, true) === '') { update_post_meta($post_id, $key, $value); }
    }
    if (!wp_get_object_terms($post_id, 'property_type', array('fields' => 'ids'))) {
        $term = get_term_by('slug', 'residential', 'property_type');
        if ($term) { wp_set_object_terms($post_id, array((int) $term->term_id), 'property_type'); }
    }
    if (has_term('for-rent', 'property_status', $post_id) && (string) get_post_meta($post_id, 'fave_property_price_postfix', true) === '') {
        update_post_meta($post_id, 'fave_property_price_postfix', 'month');
    }
}

/* The theme writes a listing's details after the post itself is saved, so apply the defaults at the very end of the request. */
add_action('save_post_property', function ($post_id) {
    static $queued = array();
    if (wp_is_post_revision($post_id) || isset($queued[$post_id])) { return; }
    $queued[$post_id] = true;
    add_action('shutdown', function () use ($post_id) { pp_listing_apply_defaults($post_id); }, 1);
});

/* New listings: preselect "Pinksterpark Office" (user 2) as the Author on the Create a Listing form.
   Only when starting a new listing; editing an existing home keeps its author. It can still be changed by hand. */
add_action('wp_footer', function () {
    if (!is_page(16053) || !empty($_GET['edit_property']) || !get_userdata(2)) { return; }
    ?>
<script id="pp-default-author">
(function () {
  var OFFICE = '2';
  function apply() {
    var hidden = document.querySelector('#submit_property_form [name="property_author"]');
    if (hidden) { hidden.value = OFFICE; }
    ['property-author-js', 'property-author-mobile-js'].forEach(function (id) {
      var s = document.getElementById(id);
      if (!s || !s.querySelector('option[value="' + OFFICE + '"]')) { return; }
      s.value = OFFICE;
      if (window.jQuery && jQuery.fn.selectpicker) { jQuery(s).selectpicker('refresh'); }
    });
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', apply); } else { apply(); }
  window.addEventListener('load', apply);
})();
</script>
    <?php
}, 100);
