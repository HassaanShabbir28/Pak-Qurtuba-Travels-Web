/**
 * Site entry point: runs last in the bundle, once every component is registered.
 */
(function (PQ) {
  'use strict';

  PQ.initReveal();
  PQ.initModules();
  PQ.forms.initDemoForms();
  PQ.initToc();

  // Assistant: created on first use.
  const chatToggle = document.querySelector('[data-chat-toggle]');
  const chatPanel = document.getElementById('assistant');
  if (chatToggle && chatPanel) {
    let chat;
    const getChat = () => (chat ??= PQ.createChat(chatPanel, chatToggle));
    chatToggle.addEventListener('click', () => getChat().toggle());
    document.addEventListener('click', (e) => {
      const trigger = e.target.closest('[data-chat-open]');
      if (!trigger) return;
      e.preventDefault();
      getChat().open(trigger.dataset.chatOpen);
    });

    // Show the hint bubble once per session after a short delay.
    let seen = false;
    try { seen = !!sessionStorage.getItem('pq-hint'); } catch { /* storage unavailable */ }
    if (!seen) {
      setTimeout(() => {
        const hint = chatToggle.querySelector('.float-hint');
        if (!hint || chatToggle.getAttribute('aria-expanded') === 'true') return;
        hint.classList.add('is-shown');
        try { sessionStorage.setItem('pq-hint', '1'); } catch { /* ignore */ }
        setTimeout(() => hint.classList.remove('is-shown'), 6000);
      }, 6000);
    }
  }

  // Tuck the floating WhatsApp and chat buttons away only while they would
  // actually cover a field or button of a form marked [data-float-clear].
  const clearZones = document.querySelectorAll('[data-float-clear]');
  const stack = document.querySelector('.float-stack');
  if (clearZones.length && stack) {
    let ticking = false;
    const check = () => {
      ticking = false;
      const f = stack.getBoundingClientRect();
      const hit = [...clearZones].some((zone) => [...zone.querySelectorAll('input, select, textarea, button, [role="tab"]')].some((el) => {
        const r = el.getBoundingClientRect();
        return r.left < f.right && r.right > f.left && r.top < f.bottom && r.bottom > f.top;
      }));
      document.body.classList.toggle('floats-tucked', hit);
    };
    const queue = () => { if (!ticking) { ticking = true; requestAnimationFrame(check); } };
    addEventListener('scroll', queue, { passive: true });
    addEventListener('resize', queue);
    check();
  }

  // Customer account preview modal.
  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-account-open]');
    if (!trigger) return;
    e.preventDefault();
    PQ.openAccount(trigger.dataset.accountOpen);
  });
})(window.PQ);
