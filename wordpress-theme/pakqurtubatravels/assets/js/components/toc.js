/** Table of contents: highlights the link of the section currently being read. */
(function (PQ) {
  'use strict';

  PQ.initToc = function initToc() {
    const links = [...document.querySelectorAll('.toc a[href^="#"], .legal-toc a[href^="#"], .faq-jump a[href^="#"]')];
    if (!links.length || !('IntersectionObserver' in window)) return;
    const map = new Map();
    for (const a of links) {
      const el = document.getElementById(decodeURIComponent(a.hash.slice(1)));
      if (el) map.set(el, a);
    }
    const visible = new Set();
    const setActive = () => {
      const first = [...map.keys()].find((el) => visible.has(el));
      if (!first) return;
      links.forEach((a) => a.classList.toggle('is-active', a === map.get(first)));
      map.get(first).setAttribute('aria-current', 'location');
      links.forEach((a) => { if (a !== map.get(first)) a.removeAttribute('aria-current'); });
    };
    const io = new IntersectionObserver((entries) => {
      for (const e of entries) (e.isIntersecting ? visible.add(e.target) : visible.delete(e.target));
      setActive();
    }, { rootMargin: '-20% 0px -60% 0px' });
    map.forEach((_, el) => io.observe(el));
  };
})(window.PQ);
