<?php
/**
 * Pinksterpark: "floating" (parallax) background for the Home banner and the About hero.
 *
 * The picture moves more slowly than the page, so the page appears to float over it.
 *
 * How it works
 *  - The picture is sized to cover the area. If that leaves less spare height than ZOOM_ROOM allows,
 *    it is enlarged a little so there is room to move (never more than needed).
 *  - While the area scrolls from its starting place until it leaves the top of the screen, the picture
 *    starts with its top edge showing and glides by up to SPEED x the distance scrolled, limited by the
 *    spare height.
 *  - Size and position are applied through a stylesheet rule (!important) driven by CSS variables on the
 *    parent element, because the theme rewrites the banner's own style attribute on every scroll and
 *    Elementor adds a background transition (switched off here).
 *
 * Applies to:
 *  - Home page banner:  .top-banner-wrap .banner-inner   (theme header image)
 *  - About page hero:   .elementor-element-188b7c6       (Elementor container background)
 * Respects "reduce motion" settings (the picture then stays still and fully covers the area).
 *
 * Installed on pinksterpark.co.za as Code Snippets snippet "Pinksterpark hero parallax" (front-end scope).
 * Source of truth: paste the contents (without the opening <?php line) into the snippet when this file changes.
 */
if (!defined('ABSPATH')) { exit; }

add_action('wp_footer', function () {
    if (!is_front_page() && !is_page(16650)) { return; }
    ?>
<script id="pp-hero-parallax">
(function () {
  var SELECTORS = ['.top-banner-wrap .banner-inner', '.elementor-element-188b7c6'];
  var SPEED = 0.45;         // picture slides this share of the distance scrolled (0 = none, 1 = pinned to the screen)
  var ZOOM_ROOM = 0.40;     // enlarge the picture, if needed, until it has this share of the area's height to move in
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var items = [];

  var css = document.createElement('style');
  css.id = 'pp-hero-parallax-css';
  css.textContent = SELECTORS.map(function (s) {
    return s + '{background-size:var(--pp-bs,cover)!important;background-position:center var(--pp-y,50%)!important;' +
      'background-repeat:no-repeat!important;background-attachment:scroll!important;transition:none!important}';
  }).join('');
  document.head.appendChild(css);

  function setup() {
    SELECTORS.forEach(function (s) {
      var el = document.querySelector(s);
      if (!el || el.dataset.ppPx) { return; }
      var m = getComputedStyle(el).backgroundImage.match(/url\(["']?(.*?)["']?\)/);
      if (!m) { return; }
      el.dataset.ppPx = '1';
      el.classList.remove('houzez-parallax');
      var img = new Image();
      img.onload = function () { items.push({ el: el, ratio: img.naturalWidth / img.naturalHeight }); update(); };
      img.src = m[1];
    });
  }

  function update() {
    ticking = false;
    var vh = window.innerHeight, sy = window.pageYOffset;
    items.forEach(function (it) {
      var r = it.el.getBoundingClientRect(), bw = r.width, bh = r.height;
      if (!bw || !bh) { return; }
      var docTop = r.top + sy;
      var start = Math.max(0, docTop - vh);            // scroll position where the area starts to matter
      var range = Math.max(1, docTop + bh - start);    // distance scrolled until the area has left the screen
      var room = reduce ? 0 : bh * ZOOM_ROOM;
      var w = Math.max(bw, bh * it.ratio, (bh + room) * it.ratio), h = w / it.ratio;
      if (bw / it.ratio - bh > room) { w = Math.max(bw, bh * it.ratio); h = w / it.ratio; }  // already enough spare height
      var extra = h - bh;                              // spare picture height
      var travel = reduce ? 0 : Math.min(extra, range * SPEED);
      var p = Math.min(1, Math.max(0, (sy - start) / range));
      var y = -travel * p;                             // starts at the top of the picture, then glides upward as the page scrolls
      var host = it.el.parentElement;
      host.style.setProperty('--pp-bs', Math.ceil(w) + 'px ' + Math.ceil(h) + 'px');
      host.style.setProperty('--pp-y', y.toFixed(1) + 'px');
    });
  }

  var ticking = false;
  function request() { if (!ticking) { ticking = true; window.requestAnimationFrame(update); } }
  window.addEventListener('scroll', request, { passive: true });
  window.addEventListener('resize', request);
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', setup); } else { setup(); }
  window.addEventListener('load', function () { setup(); request(); });
})();
</script>
    <?php
}, 100);
