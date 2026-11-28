<?php
/**
 * Pinksterpark: gentle "floating" (parallax) background for the Home banner and the About hero.
 *
 * Why: the theme's own parallax shifts the banner picture while scrolling. With a short, wide picture it
 * runs out and shows a grey strip. This script sizes each picture so it always has room to move, then
 * moves it more slowly than the page so the content appears to float over it.
 *
 * How: the size and position are applied through a stylesheet rule (with !important) driven by CSS
 * variables set on the parent element, because the theme rewrites the banner's own style attribute
 * on every scroll.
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
  var MOVE = 0.22;          // how far the picture travels, as a share of the area's height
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
    var vh = window.innerHeight;
    items.forEach(function (it) {
      var r = it.el.getBoundingClientRect(), bw = r.width, bh = r.height;
      if (!bw || !bh) { return; }
      var travel = reduce ? 0 : Math.round(bh * MOVE);
      var w = Math.max(bw, (bh + travel) * it.ratio), h = w / it.ratio;
      var extra = h - bh;                         // room the picture has to move
      var t = Math.min(extra, travel);
      var base = -(extra - t) / 2;                // keep the picture centred
      var p = (vh - r.top) / (vh + bh);           // 0 when the area enters at the bottom, 1 when it leaves at the top
      p = Math.min(1, Math.max(0, p));
      var y = base - t * (1 - p);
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
