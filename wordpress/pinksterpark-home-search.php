<?php
/**
 * Pinksterpark: home page banner search.
 * - Removes the "All Cities" dropdown and the keyword box (not needed for a handful of homes).
 * - The Houzez status tabs (All / For Rent / For Sale) stay; the main button opens Available Homes
 *   on the chosen tab instead of the generic search-results page.
 * - Adds an "Apply to Live Here" button that opens the application form.
 *
 * Installed on pinksterpark.co.za as Code Snippets snippet "Pinksterpark home banner search" (front-end scope).
 * Source of truth: paste the contents (without the opening <?php line) into the snippet when this file changes.
 */
if (!defined('ABSPATH')) { exit; }

add_action('wp_head', function () {
    if (!is_front_page()) { return; }
    echo '<style id="pp-home-search-css">'
        . '.houzez-search-form-js .search-banner-wrap .flex-search:not(.pp-keep){display:none!important}'
        . '.houzez-search-form-js .search-banner-wrap .d-flex{justify-content:center}'
        . '.houzez-search-form-js .search-banner-wrap .pp-keep{flex:0 1 auto;min-width:210px}'
        . '.houzez-search-form-js .pp-apply-btn{display:block;text-align:center;background:#fff;color:#2f5e99;border:2px solid #2f5e99;font-weight:600;border-radius:4px;padding:.55rem 1.2rem;text-decoration:none;line-height:1.4}'
        . '.houzez-search-form-js .pp-apply-btn:hover{background:#2f5e99;color:#fff}'
        . '.pp-photo-credit{position:absolute;right:12px;bottom:8px;z-index:5;font-size:11px;color:rgba(255,255,255,.85)!important;text-decoration:none;text-shadow:0 1px 3px rgba(0,0,0,.6)}.pp-photo-credit:hover{color:#fff!important;text-decoration:underline}'
        . '@media(max-width:575px){.top-banner-wrap .banner-inner{background-position:center 12%!important}}'
        . '@media(max-width:575px){.houzez-search-form-js .search-banner-wrap .pp-keep{width:100%}}'
        . '</style>' . "\n";
});

add_action('wp_footer', function () {
    if (!is_front_page()) { return; }
    $homes = esc_url_raw(home_url('/available-homes/'));
    $apply = esc_url_raw(home_url('/application/'));
    ?>
<script id="pp-home-search-js">
(function () {
  var homes = <?php echo wp_json_encode($homes); ?>, apply = <?php echo wp_json_encode($apply); ?>;
  function init() {
    var form = document.querySelector('form.houzez-search-form-js');
    if (!form || form.dataset.ppReady) { return; }
    form.dataset.ppReady = '1';
    form.setAttribute('action', homes);
    var btnWrap = form.querySelector('button.btn-search');
    btnWrap = btnWrap && btnWrap.closest('.flex-search');
    if (!btnWrap) { return; }
    btnWrap.classList.add('pp-keep');
    btnWrap.querySelector('button.btn-search').textContent = 'View Available Homes';
    var row = btnWrap.parentNode;
    var a = document.createElement('div');
    a.className = 'flex-search pp-keep';
    a.innerHTML = '<a class="pp-apply-btn" href="' + apply + '">Apply to Live Here</a>';
    row.appendChild(a);
    var wrap = document.querySelector(".top-banner-wrap");
    if (wrap && !document.getElementById("pp-photo-credit")) {
      if (getComputedStyle(wrap).position === "static") { wrap.style.position = "relative"; }
      var cr = document.createElement("a");
      cr.id = "pp-photo-credit";
      cr.className = "pp-photo-credit";
      cr.href = "https://commons.wikimedia.org/wiki/File:Helderberg_Mountain_in_Somerset_West.jpg";
      cr.target = "_blank";
      cr.rel = "noopener";
      cr.textContent = "Photo: SkyPixels, CC BY-SA 4.0, Wikimedia Commons";
      wrap.appendChild(cr);
    }
    var all = form.querySelector('.houzez-status-tabs a[data-val=""]');
    if (all) { all.textContent = 'All Homes'; }
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      e.stopImmediatePropagation();
      var hidden = form.querySelector('input[name="status[]"]');
      var active = form.querySelector('.houzez-status-tabs a.active');
      var v = (active && active.getAttribute('data-val')) || (hidden && hidden.value) || '';
      window.location.href = homes + (v ? '?tab=' + encodeURIComponent(v) : '');
    }, true);
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
  window.addEventListener('load', init);
})();
</script>
    <?php
}, 99);
