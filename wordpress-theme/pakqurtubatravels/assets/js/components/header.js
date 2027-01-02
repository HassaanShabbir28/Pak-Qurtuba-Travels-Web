(function (PQ) {
  'use strict';

  const { $, $$, trapFocus } = PQ.dom;

  PQ.components['header'] = function initHeader(header) {
    /* Scrolled state */
    let ticking = false;
    const update = () => {
      header.classList.toggle('is-scrolled', window.scrollY > 24);
      ticking = false;
    };
    window.addEventListener('scroll', () => {
      if (!ticking) {
        ticking = true;
        requestAnimationFrame(update);
      }
    }, { passive: true });
    update();

    /* Desktop dropdowns */
    const triggers = $$('.nav__trigger', header);
    const hoverCapable = window.matchMedia('(hover: hover) and (pointer: fine)');
    const setOpen = (btn, open) => btn.setAttribute('aria-expanded', String(open));
    const closeAll = (except) => triggers.forEach((t) => t !== except && setOpen(t, false));

    for (const btn of triggers) {
      const item = btn.closest('.nav__item');
      let timer;
      let byHover = false;
      btn.addEventListener('click', (e) => {
        // Hovering has just opened it: the first mouse click keeps it open instead of closing it.
        const keep = byHover && e.detail > 0;
        byHover = false;
        const open = keep || btn.getAttribute('aria-expanded') !== 'true';
        closeAll(btn);
        setOpen(btn, open);
      });
      item.addEventListener('mouseenter', () => {
        if (!hoverCapable.matches) return;
        clearTimeout(timer);
        closeAll(btn);
        if (btn.getAttribute('aria-expanded') !== 'true') byHover = true;
        setOpen(btn, true);
      });
      item.addEventListener('mouseleave', () => {
        if (!hoverCapable.matches) return;
        byHover = false;
        timer = setTimeout(() => setOpen(btn, false), 140);
      });
      item.addEventListener('focusout', (e) => {
        if (!item.contains(e.relatedTarget)) setOpen(btn, false);
      });
      item.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && btn.getAttribute('aria-expanded') === 'true') {
          setOpen(btn, false);
          btn.focus();
        }
      });
    }
    document.addEventListener('click', (e) => {
      if (!e.target.closest('.nav__item')) closeAll();
    });

    /* Mobile drawer */
    const drawer = $('#drawer');
    const toggle = $('[data-drawer-open]', header);
    if (!drawer || !toggle) return;
    let release = () => {};

    const open = () => {
      drawer.classList.add('is-open');
      header.classList.add('menu-open');
      toggle.setAttribute('aria-expanded', 'true');
      document.body.classList.add('no-scroll');
      release = trapFocus(drawer);
      requestAnimationFrame(() => $('.drawer__head .icon-btn', drawer)?.focus());
    };
    const close = (returnFocus = true) => {
      drawer.classList.remove('is-open');
      header.classList.remove('menu-open');
      toggle.setAttribute('aria-expanded', 'false');
      document.body.classList.remove('no-scroll');
      release();
      if (returnFocus) toggle.focus();
    };

    toggle.addEventListener('click', open);
    drawer.addEventListener('click', (e) => {
      if (e.target.closest('[data-drawer-close]')) close();
      else if (e.target.closest('a[href]')) close(false);
      else if (e.target.closest('[data-account-open]')) close(false);
    });
    drawer.addEventListener('keydown', (e) => e.key === 'Escape' && close());
    window.matchMedia('(min-width: 1024px)').addEventListener('change', (mq) => {
      if (mq.matches && drawer.classList.contains('is-open')) close(false);
    });
  }
})(window.PQ);
