/* Tulsi Fabrication — public site JS. Deliberately tiny: mobile nav,
   header shadow, gallery thumbs and scroll-reveal. No libraries. */
(function () {
  'use strict';

  // Mobile navigation
  var toggle = document.getElementById('navToggle');
  var header = document.getElementById('siteHeader');
  if (toggle && header) {
    toggle.addEventListener('click', function () {
      var open = header.classList.toggle('nav-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // Header shadow after scrolling
  var onScroll = function () {
    if (header) header.classList.toggle('scrolled', window.scrollY > 8);
  };
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  // Gallery thumbnail switching
  var main = document.getElementById('galleryMain');
  var thumbs = document.querySelectorAll('.gallery-thumb');
  thumbs.forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (main && btn.dataset.src) main.src = btn.dataset.src;
    });
  });

  // Scroll-reveal (skipped for reduced-motion users via CSS)
  var reveals = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && reveals.length) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('visible');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });
    reveals.forEach(function (el) { io.observe(el); });
  } else {
    reveals.forEach(function (el) { el.classList.add('visible'); });
  }
})();
