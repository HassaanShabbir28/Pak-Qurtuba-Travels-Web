/**
 * Form validation and demonstration submit handling.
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

  /** Shows the demo message inside the form's .form-status element. */
  function showStatus(form, message, type = 'demo') {
    const status = form.querySelector('.form-status');
    if (!status) return;
    status.className = `form-status form-status--${type} is-shown`;
    status.innerHTML = `<svg class="icon" aria-hidden="true"><use href="#i-info"/></svg><span></span>`;
    status.querySelector('span').textContent = message;
  }

  async function submitHandler(form) {
    // Placeholder for the Phase 2 CRM integration. Nothing is sent.
    const data = Object.fromEntries(new FormData(form));
    await wait(900);
    return { ok: true, demo: true, data };
  }

  function initDemoForm(form) {
    if (form.dataset.formReady) return;
    form.dataset.formReady = '1';
    liveValidate(form);
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!validate(form)) return;
      const btn = form.querySelector('[type="submit"]');
      btn?.classList.add('is-loading');
      btn?.setAttribute('aria-busy', 'true');
      try {
        await submitHandler(form);
        showStatus(form, form.dataset.demoMessage || 'This is a design preview. Your details have not been sent.');
      } catch {
        showStatus(form, 'Something went wrong. Please call or WhatsApp us instead.', 'error');
      } finally {
        btn?.classList.remove('is-loading');
        btn?.removeAttribute('aria-busy');
      }
    });
  }

  function initDemoForms(root = document) {
    root.querySelectorAll('[data-demo-form]').forEach(initDemoForm);
  }

  PQ.forms = { validate, liveValidate, showStatus, initDemoForm, initDemoForms };
})(window.PQ);
