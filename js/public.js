/*
 * Public website: content slides and fades in as it scrolls into view, cards in a row arrive one after
 * another, and number boxes count up. Works on every public page without extra markup.
 * Visitors who prefer reduced motion see everything at once (see css/public.css).
 */
(function () {
  'use strict';

  // what animates, and from which direction ('split' = left half from the left, right half from the right)
  var groups = [
    ['.eyebrow, .section-title', 'left'],
    ['.section-sub, .page-hero h1', 'up'],
    ['.about-photo, .location-photo, .service-photo', 'left'],
    ['.about-body, .info-list', 'right'],
    ['.service-card, .why-card, .mvv-card, .dentist-card, .gallery figure, .testimonial-card, .case-card, .update-card', 'split'],
    ['.updates-box, .partners-row', 'up'],
    ['.fact', 'up'],
    ['.map-wrap, .auth-card, .site-footer .col-md-4', 'up'],
    ['.cta-banner', 'zoom']
  ];

  // a card slides in from its own side of the row; the middle card of an odd row rises
  function sideOf(index, count) {
    if (count < 2) return 'up';
    if (count % 2 === 1 && index === (count - 1) / 2) return 'up';
    return index < count / 2 ? 'left' : 'right';
  }

  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var items = [];

  groups.forEach(function (g) {
    document.querySelectorAll(g[0]).forEach(function (el) {
      if (el.hasAttribute('data-reveal') || el.closest('.hero')) {
        return;
      }
      // position of this card among its neighbours in the same row (rows of up to 4 on large screens)
      var col = el.closest('[class*="col-"]') || el;
      var index = col.parentElement ? Array.prototype.indexOf.call(col.parentElement.children, col) : 0;
      var perRow = col.parentElement ? Math.min(col.parentElement.children.length, 4) : 1;
      var dir = g[1] === 'split' ? sideOf(index % perRow, perRow) : g[1];
      el.setAttribute('data-reveal', dir);
      el.style.setProperty('--reveal-delay', (index % perRow) * 0.1 + Math.floor(index / perRow) * 0.15 + 's');
      items.push(el);
    });
  });

  // count a number up from 0 (e.g. "8 dental services")
  function countUp(el) {
    var target = parseInt(el.textContent, 10);
    if (!/^\d+$/.test(el.textContent.trim()) || target < 2 || reduce) {
      return;
    }
    var start = null;
    var duration = 1200;
    function step(t) {
      if (!start) start = t;
      var p = Math.min((t - start) / duration, 1);
      el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
      if (p < 1) requestAnimationFrame(step);
    }
    el.textContent = '0';
    requestAnimationFrame(step);
  }

  function show(el) {
    el.classList.add('is-visible');
    if (el.matches('.fact')) {
      var s = el.querySelector('strong');
      if (s) countUp(s);
    }
  }

  if (!('IntersectionObserver' in window) || reduce) {
    items.forEach(function (el) { el.classList.add('is-visible'); });
    return;
  }
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (entry.isIntersecting) {
        show(entry.target);
        io.unobserve(entry.target);    // animate once, then stay
      }
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
  items.forEach(function (el) { io.observe(el); });
})();

/*
 * Clinic map: the name label sits over the red pin. Once the visitor clicks into the map (to move or
 * zoom it) the pin may move away from the label, so the label fades out.
 */
(function () {
  'use strict';
  window.addEventListener('blur', function () {
    var frame = document.activeElement;
    var wrap = frame && frame.tagName === 'IFRAME' ? frame.closest('.map-wrap') : null;
    if (wrap) wrap.classList.add('map-moved');
  });
})();
