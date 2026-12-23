(function (PQ) {
  'use strict';

  const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

  PQ.dom = {
    $: (sel, root = document) => root.querySelector(sel),
    $$: (sel, root = document) => [...root.querySelectorAll(sel)],
    prefersReducedMotion: () => window.matchMedia('(prefers-reduced-motion: reduce)').matches,
    wait: (ms) => new Promise((r) => setTimeout(r, ms)),

    /** Keep keyboard focus inside `container` while it is open. Returns a release function. */
    trapFocus(container) {
      const onKey = (e) => {
        if (e.key !== 'Tab') return;
        const items = [...container.querySelectorAll(FOCUSABLE)].filter((el) => el.offsetParent !== null);
        if (!items.length) return;
        const first = items[0];
        const last = items[items.length - 1];
        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        }
      };
      container.addEventListener('keydown', onKey);
      return () => container.removeEventListener('keydown', onKey);
    },

    /** Escape text for safe insertion into HTML. */
    escapeHtml: (s) => String(s).replace(/[&<>"']/g, (c) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[c])),
  };
})(window.PQ);
