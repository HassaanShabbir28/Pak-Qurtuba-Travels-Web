(function (PQ) {
  'use strict';

  /**
   * <div data-module="name"> runs PQ.components[name](el) when the element nears
   * the viewport, so off-screen components cost nothing until they are needed.
   */
  const started = new WeakSet();

  function start(el) {
    if (started.has(el)) return;
    started.add(el);
    for (const name of el.dataset.module.split(/\s+/).filter(Boolean)) {
      const init = PQ.components[name];
      if (!init) {
        console.warn(`[PQ] unknown module "${name}"`);
        continue;
      }
      try {
        init(el);
      } catch (err) {
        console.error(`[PQ:${name}]`, err);
      }
    }
  }

  PQ.initModules = function initModules(root = document) {
    const els = [...root.querySelectorAll('[data-module]')];
    if (!('IntersectionObserver' in window)) {
      els.forEach(start);
      return;
    }
    const io = new IntersectionObserver((entries) => {
      for (const entry of entries) {
        if (entry.isIntersecting) {
          io.unobserve(entry.target);
          start(entry.target);
        }
      }
    }, { rootMargin: '400px 0px' });
    els.forEach((el) => io.observe(el));
  };
})(window.PQ);
