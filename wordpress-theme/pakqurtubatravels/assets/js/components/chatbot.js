/**
 * Floating travel assistant.
 *
 * The UI talks to an "engine" with one method: `reply(text) -> Promise<{ html, chips }>`.
 * The preview uses a scripted engine (keyword matching on chatbot-script.js).
 * To go live, implement the same interface against the approved AI/CRM endpoint
 * and pass it to createChat; the UI does not need to change.
 */
(function (PQ) {
  'use strict';

  const { escapeHtml, trapFocus, wait, prefersReducedMotion } = PQ.dom;
  const script = PQ.data.chat;

  function createScriptedEngine({ intents, greeting, fallback }, vars = {}) {
    const fill = (html) => html.replace(/\{(\w+)\}/g, (_, k) => escapeHtml(vars[k] ?? ''));
    const normalise = (s) => s.toLowerCase().replace(/[^a-z0-9\s]/g, ' ').replace(/\s+/g, ' ').trim();

    return {
      greet: async () => ({ html: fill(greeting.reply), chips: greeting.chips }),
      async reply(text) {
        const q = ` ${normalise(text)} `;
        let best = null;
        let bestScore = 0;
        for (const intent of intents) {
          for (const kw of intent.keywords) {
            const k = normalise(kw);
            if (q.includes(` ${k} `) || q.includes(k)) {
              const score = k.length;
              if (score > bestScore) {
                best = intent;
                bestScore = score;
              }
            }
          }
        }
        const hit = best || fallback;
        return { html: fill(hit.reply), chips: hit.chips || [], action: hit.action };
      },
    };
  }

  PQ.createChat = function createChat(panel, toggle) {
    const log = panel.querySelector('.chat__log');
    const form = panel.querySelector('.chat__form');
    const input = form.querySelector('input');
    const { phone, phoneDisplay, whatsapp } = panel.dataset;
    const engine = createScriptedEngine(script, { phone, phoneDisplay, whatsapp });

    let started = false;
    let busy = false;
    let release = () => {};

    const scroll = () => log.scrollTo({ top: log.scrollHeight, behavior: prefersReducedMotion() ? 'auto' : 'smooth' });

    const addMessage = (html, who) => {
      const el = document.createElement('div');
      el.className = `msg msg--${who}`;
      el.innerHTML = html;
      log.append(el);
      scroll();
      return el;
    };

    const addChips = (chips, action) => {
      log.querySelectorAll('.chat__chips').forEach((c) => c.remove());
      if (!chips?.length) return;
      const wrap = document.createElement('div');
      wrap.className = 'chat__chips';
      for (const label of chips) {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'chat__chip';
        b.textContent = label;
        b.addEventListener('click', () => {
          if (action && label === action.label) {
            close();
            location.href = PQ.url(action.href);
            return;
          }
          send(label);
        });
        wrap.append(b);
      }
      log.append(wrap);
      scroll();
    };

    const botSay = async (res) => {
      const typing = addMessage('<span></span><span></span><span></span>', 'bot');
      typing.classList.add('msg--typing');
      typing.setAttribute('aria-label', 'Assistant is typing');
      await wait(prefersReducedMotion() ? 100 : 650 + Math.random() * 400);
      typing.remove();
      addMessage(res.html, 'bot');
      addChips(res.chips, res.action);
    };

    const send = async (text) => {
      const clean = text.trim();
      if (!clean || busy) return;
      busy = true;
      addMessage(`<p>${escapeHtml(clean)}</p>`, 'user');
      try {
        await botSay(await engine.reply(clean));
      } catch {
        addMessage('<p>Sorry, something went wrong. Please contact us on WhatsApp.</p>', 'bot');
      }
      busy = false;
    };

    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const v = input.value;
      input.value = '';
      send(v);
    });

    const open = async (prefill) => {
      panel.hidden = false;
      requestAnimationFrame(() => panel.classList.add('is-open'));
      toggle.setAttribute('aria-expanded', 'true');
      toggle.querySelector('.visually-hidden').textContent = 'Close travel assistant';
      toggle.querySelector('.float-hint')?.classList.remove('is-shown');
      release = trapFocus(panel);
      input.focus({ preventScroll: true });
      if (!started) {
        started = true;
        await botSay(await engine.greet());
      }
      if (prefill) send(prefill);
    };

    const close = () => {
      panel.classList.remove('is-open');
      toggle.setAttribute('aria-expanded', 'false');
      toggle.querySelector('.visually-hidden').textContent = 'Open travel assistant';
      release();
      setTimeout(() => {
        if (!panel.classList.contains('is-open')) panel.hidden = true;
      }, 320);
    };

    panel.querySelector('[data-chat-close]').addEventListener('click', () => {
      close();
      toggle.focus();
    });
    panel.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        close();
        toggle.focus();
      }
    });

    return {
      open,
      close,
      toggle: () => (panel.classList.contains('is-open') ? close() : open()),
    };
  }

  PQ.createScriptedEngine = createScriptedEngine;
})(window.PQ);
