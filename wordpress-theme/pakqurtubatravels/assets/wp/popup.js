/*
 * Homepage campaign popup (Theme Options > Ramadan Promotional Popup).
 * Opens once after the delay, as often as the frequency setting allows. Images load only when it opens.
 */
(function () {
  'use strict';
  var d = document.getElementById('pqc-popup');
  if (!d || typeof d.showModal !== 'function') return;
  var cfg = {};
  try { cfg = JSON.parse(d.getAttribute('data-config')) || {}; } catch (e) {}
  var key = cfg.key || 'pq_popup', freq = cfg.freq || 'session';

  function seen() {
    try {
      if (freq === 'always') return false;
      if (freq === 'day') return localStorage.getItem(key) === new Date().toDateString();
      return sessionStorage.getItem(key) === '1';
    } catch (e) { return false; }
  }
  function remember() {
    try {
      if (freq === 'day') localStorage.setItem(key, new Date().toDateString());
      else if (freq === 'session') sessionStorage.setItem(key, '1');
    } catch (e) {}
  }
  if (seen()) return;

  var scrollY = 0, imgs = Array.prototype.slice.call(d.querySelectorAll('.pqc-popup__img')), cur = 0, timer;
  function load() {
    imgs.forEach(function (img) {
      if (img.dataset.srcset) img.srcset = img.dataset.srcset;
      if (img.dataset.src) img.src = img.dataset.src;
    });
  }
  function show(i) {
    cur = (i + imgs.length) % imgs.length;
    imgs.forEach(function (img, n) { img.classList.toggle('is-on', n === cur); });
  }
  function open() {
    if (document.querySelector('dialog[open]')) return; // never on top of another dialog
    load();
    scrollY = window.scrollY;
    document.documentElement.classList.add('pqc-lock');
    document.body.style.top = -scrollY + 'px';
    d.showModal();
    d.focus({ preventScroll: true }); // focus the dialog, not the close button
    remember();
    if (imgs.length > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) timer = setInterval(function () { show(cur + 1); }, 6000);
  }
  function close() { if (d.open) d.close(); }
  d.addEventListener('close', function () {
    clearInterval(timer);
    document.documentElement.classList.remove('pqc-lock');
    document.body.style.top = '';
    window.scrollTo(0, scrollY);
  });
  d.addEventListener('click', function (e) {
    if (e.target === d || e.target.closest('[data-popup-close]')) { close(); return; }
    var s = e.target.closest('[data-slide]');
    if (s) { clearInterval(timer); show(cur + (+s.dataset.slide)); }
  });
  // Escape closes a modal <dialog> natively.

  var delay = Math.max(0, +cfg.delay || 0) * 1000;
  function start() { setTimeout(open, delay); }
  if (document.readyState === 'complete') start(); else window.addEventListener('load', start);
})();
