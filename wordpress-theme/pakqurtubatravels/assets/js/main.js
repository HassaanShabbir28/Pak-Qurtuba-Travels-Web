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

  // Tuck the floating WhatsApp and chat buttons away while a form marked
  // [data-float-clear] is on screen, so they never cover its controls.
  const clearZones = document.querySelectorAll('[data-float-clear]');
  if (clearZones.length && 'IntersectionObserver' in window) {
    const visible = new Set();
    const io = new IntersectionObserver((entries) => {
      for (const entry of entries) {
        if (entry.isIntersecting) visible.add(entry.target);
        else visible.delete(entry.target);
      }
      document.body.classList.toggle('floats-tucked', visible.size > 0);
    }, { rootMargin: '0px 0px -12% 0px' });
    clearZones.forEach((el) => io.observe(el));
  }

  // Customer account preview modal.
  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-account-open]');
    if (!trigger) return;
    e.preventDefault();
    PQ.openAccount(trigger.dataset.accountOpen);
  });
})(window.PQ);
