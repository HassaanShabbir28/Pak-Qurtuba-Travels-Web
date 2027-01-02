/**
 * Form validation and submission (forms send the enquiry to the team on WhatsApp).
 *
 * During the design phase no data leaves the browser. When the backend is
 * approved, replace `submitHandler` with a real request (the form data is
 * already collected) and keep the same UI states.
 */
(function (PQ) {
  'use strict';

  const { wait } = PQ.dom;

  const PHONE = /^[+0-9 ()-]{7,20}$/;

  function fieldValid(input) {
    if (input.disabled || input.closest('fieldset:disabled')) return true;
    const value = input.value.trim();
    if (input.type === 'checkbox') return !input.required || input.checked;
    if (input.required && !value) return false;
    if (value && input.dataset.validate === 'phone' && !PHONE.test(value)) return false;
    if (value && input.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) return false;
    if (value && input.minLength > 0 && value.length < input.minLength) return false;
    return true;
  }

  function showError(input, invalid) {
    const field = input.closest('.field');
    input.setAttribute('aria-invalid', String(invalid));
    if (field) {
      field.classList.toggle('has-error', invalid);
      const msg = field.querySelector('.field__error');
      if (msg) {
        if (!msg.id) msg.id = `err-${Math.random().toString(36).slice(2, 8)}`;
        if (invalid) input.setAttribute('aria-describedby', msg.id);
        else input.removeAttribute('aria-describedby');
      }
    } else if (input.type === 'checkbox') {
      input.closest('form')?.querySelector('[data-consent-error]')?.classList.toggle('is-shown', invalid);
    }
  }

  /** Validates the inputs inside `scope`. Focuses the first invalid one. */
  function validate(scope) {
    const inputs = [...scope.querySelectorAll('input, select, textarea')];
    let first = null;
    for (const input of inputs) {
      const invalid = !fieldValid(input);
      showError(input, invalid);
      if (invalid && !first) first = input;
    }
    first?.focus();
    return !first;
  }

  /** Re-validate a field as the user corrects it. */
  function liveValidate(form) {
    form.addEventListener('input', (e) => {
      const input = e.target;
      if (input.getAttribute('aria-invalid') === 'true') showError(input, !fieldValid(input));
    });
    form.addEventListener('change', (e) => {
      const input = e.target;
      if (input.getAttribute('aria-invalid') === 'true') showError(input, !fieldValid(input));
    });
  }

  /** Shows a message inside the form's .form-status element. */
  function showStatus(form, message, type = 'success') {
    const status = form.querySelector('.form-status');
    if (!status) return;
    status.className = `form-status form-status--${type} is-shown`;
    status.innerHTML = `<svg class="icon" aria-hidden="true"><use href="#i-${type === 'error' ? 'info' : 'check'}"/></svg><span></span>`;
    status.querySelector('span').textContent = message;
  }

  /** Readable "Label: value" lines from a form, for the WhatsApp message. */
  function formLines(form, root = form, keepHidden = false) {
    const lines = [];
    for (const el of root.querySelectorAll('input, select, textarea')) {
      if (!el.name || el.disabled || el.type === 'password' || el.type === 'hidden' || el.type === 'submit') continue;
      if ((el.type === 'radio' || el.type === 'checkbox') && !el.checked) continue;
      if (!keepHidden && el.closest('[hidden]')) continue;
      const v = el.tagName === 'SELECT' ? el.options[el.selectedIndex]?.text : el.value;
      if (!v || !String(v).trim()) continue;
      let label = (el.getAttribute("aria-labelledby") && document.getElementById(el.getAttribute("aria-labelledby"))?.textContent) || (el.id && form.querySelector(`label[for="${el.id}"]`)?.textContent);
      if (!label || el.type === 'radio') label = el.closest('fieldset, [role="radiogroup"]')?.getAttribute('aria-label') || el.closest('fieldset')?.querySelector('legend')?.textContent || label || el.name;
      let val = String(v).trim();
      if (el.type === 'month' && /^\d{4}-\d{2}$/.test(val)) val = new Date(val + '-01').toLocaleDateString('en-GB', { month: 'long', year: 'numeric' });
      if (el.type === 'date' && /^\d{4}-\d{2}-\d{2}$/.test(val)) val = new Date(val).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
      lines.push(`• ${label.trim().replace(/\s+/g, ' ').replace(/\s*\(optional\)/i, '').replace(/[:?*]+$/, '')}: ${val}`);
    }
    return lines;
  }

  /**
   * Sends the enquiry to the team on WhatsApp (opens WhatsApp with the message filled in).
   * When the CRM is connected, post the same data to it here.
   */
  function sendToWhatsApp(form, heading, sections) {
    const base = document.body.dataset.whatsapp || 'https://wa.me/';
    const blocks = sections || [{ title: 'My details', lines: formLines(form) }];
    const text = [
      'Assalam o Alaikum, Pak Qurtuba Travels.',
      '',
      heading || `I am contacting you about: *${form.dataset.subject || 'a general enquiry'}*`,
      ...blocks.filter((b) => b.lines.length).flatMap((b) => ['', `*${b.title}*`, ...b.lines]),
      '',
      'Please get back to me at your earliest convenience. Thank you.',
      '',
      `_Sent from ${location.hostname.replace(/^www\./, '')}_`,
    ].join('\n');
    waPopup(`${base}?text=${encodeURIComponent(text)}`, text);
  }

  /**
   * Shows a small in-page popup with the WhatsApp link, so the customer stays on the site.
   * WhatsApp opens only when they press the button. Exposed as PQ.waPopup.
   */
  function waPopup(url, text, saved = true) {
    let d = document.getElementById('wa-pop');
    if (!d) {
      d = document.createElement('dialog');
      d.id = 'wa-pop';
      d.className = 'wa-pop';
      d.setAttribute('aria-labelledby', 'wa-pop-title');
      d.tabIndex = -1;
      d.innerHTML = '<button type="button" class="wa-pop__x" data-wa-close aria-label="Close">&times;</button>'
        + '<p class="wa-pop__title" id="wa-pop-title">Your message is ready</p>'
        + '<p class="wa-pop__text"></p>'
        + '<pre class="wa-pop__msg"></pre>'
        + '<div class="wa-pop__actions"><a class="btn btn--primary wa-pop__go" target="_blank" rel="noopener">Send on WhatsApp</a>'
        + '<button type="button" class="btn btn--ghost wa-pop__copy">Copy message</button></div>';
      document.body.appendChild(d);
      d.addEventListener('click', (e) => {
        if (e.target === d || e.target.closest('[data-wa-close]')) d.close();
        if (e.target.closest('.wa-pop__go')) setTimeout(() => d.close(), 300);
        const c = e.target.closest('.wa-pop__copy');
        if (c && navigator.clipboard) navigator.clipboard.writeText(d.dataset.text || '').then(() => { c.textContent = 'Copied'; });
      });
    }
    d.dataset.text = text || '';
    d.querySelector('.wa-pop__text').textContent = 'Press the button to send it to our team on WhatsApp.'
      + (saved ? ' Your details are already with us, so you can also just close this.' : '');
    d.querySelector('.wa-pop__msg').textContent = text || '';
    d.querySelector('.wa-pop__msg').hidden = !text;
    d.querySelector('.wa-pop__go').href = url;
    d.querySelector('.wa-pop__copy').textContent = 'Copy message';
    d.querySelector('.wa-pop__copy').hidden = !text;
    if (typeof d.showModal === 'function') { if (!d.open) d.showModal(); d.focus({ preventScroll: true }); }
    else window.open(url, '_blank', 'noopener');
  }

  /** True when the customer chose to be phoned (a "contact" choice such as "Phone call"). */
  function wantsCall(form) {
    const choice = form.querySelector('[name="contact"]:checked, select[name="contact"]');
    return !!choice && /phone|call/i.test(choice.value);
  }

  /**
   * Sends the enquiry the way the customer asked: a phone call starts a call to the office,
   * anything else opens WhatsApp with the details filled in. Returns the message to show.
   */
  function deliver(form, heading, whatsappMessage, sections) {
    if (wantsCall(form)) {
      const tel = document.body.dataset.phone;
      if (tel) window.location.href = tel;
      return `Calling our team now. If the call does not start, please dial ${document.body.dataset.phoneDisplay || 'our office'}.`;
    }
    sendToWhatsApp(form, heading, sections);
    return whatsappMessage;
  }

  function initDemoForm(form) {
    if (form.dataset.formReady) return;
    form.dataset.formReady = '1';
    liveValidate(form);
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      if (!validate(form)) return;
      try {
        showStatus(form, deliver(form, null, 'Thank you. We have your details and our team will reply during office hours. You can also send them to us on WhatsApp.'));
      } catch {
        showStatus(form, 'Something went wrong. Please call or WhatsApp us instead.', 'error');
      }
    });
  }

  function initDemoForms(root = document) {
    root.querySelectorAll('[data-demo-form]').forEach(initDemoForm);
  }

  PQ.waPopup = waPopup;
  PQ.forms = { validate, liveValidate, showStatus, formLines, sendToWhatsApp, deliver, initDemoForm, initDemoForms };
})(window.PQ);
