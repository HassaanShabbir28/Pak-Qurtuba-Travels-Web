/**
 * Site entry point: runs last in the bundle, once every component is registered.
 */
(function (PQ) {
  'use strict';

  PQ.initReveal();
  PQ.initModules();
  PQ.forms.initDemoForms();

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

  // Customer account preview modal.
  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-account-open]');
    if (!trigger) return;
    e.preventDefault();
    PQ.openAccount(trigger.dataset.accountOpen);
  });
})(window.PQ);
