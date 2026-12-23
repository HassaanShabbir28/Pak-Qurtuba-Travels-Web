/** Counts numbers up once when they first become visible. */
(function (PQ) {
  'use strict';

  const { prefersReducedMotion } = PQ.dom;

  PQ.components['counters'] = function initCounters(root) {
    if (prefersReducedMotion()) return;
    const els = [...root.querySelectorAll('[data-count]')];
    const run = (el) => {
      const target = Number(el.dataset.count);
      const from = Number(el.dataset.countFrom ?? 0);
      const duration = 1400;
      const t0 = performance.now();
      const tick = (now) => {
        const p = Math.min(1, (now - t0) / duration);
        const eased = 1 - Math.pow(1 - p, 4);
        el.textContent = Math.round(from + (target - from) * eased);
        if (p < 1) requestAnimationFrame(tick);
      };
      requestAnimationFrame(tick);
    };
    const io = new IntersectionObserver((entries) => {
      for (const entry of entries) {
        if (!entry.isIntersecting) continue;
        io.unobserve(entry.target);
        run(entry.target);
      }
    }, { threshold: 0.6 });
    els.forEach((el) => io.observe(el));
  }
})(window.PQ);
