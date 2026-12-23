/**
 * Accessible tabs (WAI-ARIA pattern, automatic activation).
 * Markup: [data-tabs] > [role=tablist] > [role=tab][aria-controls], plus [role=tabpanel].
 * Panels that are <fieldset> elements are disabled while hidden so their fields
 * are skipped by validation and form submission.
 * Emits a "tabs:change" event on the root with { tab, panel }.
 */
(function (PQ) {
  'use strict';

  function initTabs(root) {
    if (root.dataset.tabsReady) return;
    root.dataset.tabsReady = '1';
    const tabs = [...root.querySelectorAll('[role="tab"]')].filter((t) => t.closest('[data-tabs]') === root);

    const select = (tab, focus = false) => {
      for (const t of tabs) {
        const selected = t === tab;
        const panel = document.getElementById(t.getAttribute('aria-controls'));
        t.setAttribute('aria-selected', String(selected));
        t.tabIndex = selected ? 0 : -1;
        if (!panel) continue;
        panel.hidden = !selected;
        if (panel.tagName === 'FIELDSET') panel.disabled = !selected;
        if (selected) {
          panel.classList.remove('is-entering');
          void panel.offsetWidth;
          panel.classList.add('is-entering');
        }
      }
      if (focus) tab.focus();
      root.dispatchEvent(new CustomEvent('tabs:change', {
        detail: { tab, panel: document.getElementById(tab.getAttribute('aria-controls')) },
      }));
    };

    tabs.forEach((tab, i) => {
      tab.addEventListener('click', () => select(tab));
      tab.addEventListener('keydown', (e) => {
        let next;
        if (e.key === 'ArrowRight') next = tabs[(i + 1) % tabs.length];
        else if (e.key === 'ArrowLeft') next = tabs[(i - 1 + tabs.length) % tabs.length];
        else if (e.key === 'Home') next = tabs[0];
        else if (e.key === 'End') next = tabs[tabs.length - 1];
        if (next) {
          e.preventDefault();
          select(next, true);
        }
      });
    });

    return { select };
  }

  PQ.components['tabs'] = function init(root) {
    initTabs(root);
  }

  PQ.tabs = { initTabs };
})(window.PQ);
