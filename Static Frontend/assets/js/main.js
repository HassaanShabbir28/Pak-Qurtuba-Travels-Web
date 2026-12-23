/**
 * Site entry point. Keeps the initial script tiny: everything else is
 * imported only when the page actually uses it.
 */
import { initModules } from './core/loader.js';
import { initReveal } from './core/reveal.js';

initReveal();
initModules();

// Demo forms (enquiry, account) share one validation module.
if (document.querySelector('[data-demo-form]')) {
  import('./components/forms.js').then((m) => m.initDemoForms());
}

// Assistant: loaded on first interaction so it costs nothing on page load.
const chatToggle = document.querySelector('[data-chat-toggle]');
if (chatToggle) {
  let chat;
  const getChat = async () => {
    if (!chat) chat = (await import('./components/chatbot.js')).default(document.getElementById('assistant'), chatToggle);
    return chat;
  };
  chatToggle.addEventListener('click', async () => (await getChat()).toggle());
  document.addEventListener('click', async (e) => {
    const trigger = e.target.closest('[data-chat-open]');
    if (!trigger) return;
    e.preventDefault();
    (await getChat()).open(trigger.dataset.chatOpen);
  });
  // Show the hint bubble once per session after a short delay.
  if (!sessionStorage.getItem('pq-hint')) {
    setTimeout(() => {
      const hint = chatToggle.querySelector('.float-hint');
      if (!hint || chatToggle.getAttribute('aria-expanded') === 'true') return;
      hint.classList.add('is-shown');
      sessionStorage.setItem('pq-hint', '1');
      setTimeout(() => hint.classList.remove('is-shown'), 6000);
    }, 6000);
  }
}

// Customer account preview modal.
document.addEventListener('click', async (e) => {
  const trigger = e.target.closest('[data-account-open]');
  if (!trigger) return;
  e.preventDefault();
  const { openAccount } = await import('./components/account.js');
  openAccount(trigger.dataset.accountOpen);
});
