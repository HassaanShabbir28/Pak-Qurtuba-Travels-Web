/**
 * Hero quick enquiry: tabbed trip details (step 1), then contact details (step 2).
 * Sends the request to the team on WhatsApp (see forms.js).
 */
(function (PQ) {
  'use strict';

  const { initTabs } = PQ.tabs;
  const { validate, liveValidate, showStatus } = PQ.forms;
  const { wait } = PQ.dom;

  const fmtMonth = (v) => {
    const [y, m] = v.split('-').map(Number);
    return new Date(y, m - 1, 1).toLocaleDateString('en-GB', { month: 'long', year: 'numeric' });
  };
  const fmtDate = (v) => new Date(v).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });

  PQ.components['inquiry'] = function initInquiry(form) {
    initTabs(form);
    liveValidate(form);
    initSteppers(form);
    setMinDates(form);

    const step1 = form.querySelector('[data-step="1"]');
    const step2 = form.querySelector('[data-step="2"]');
    const summaryOut = form.querySelector('[data-summary-out]');
    let service = form.querySelector('[role="tab"][aria-selected="true"]')?.dataset.service || '';

    form.addEventListener('tabs:change', (e) => {
      service = e.detail.tab.dataset.service;
      if (!step2.hidden) goTo(1);
    });

    const activePanel = () => form.querySelector('[role="tabpanel"]:not([hidden])');

    const summarise = () => {
      const parts = [service];
      for (const el of activePanel().querySelectorAll('[data-summary]')) {
        let v = el.value.trim();
        if (!v) continue;
        if (el.type === 'month') v = fmtMonth(v);
        if (el.type === 'date') v = fmtDate(v);
        parts.push(`${el.dataset.summaryPrefix || ''}${v}${el.dataset.summarySuffix || ''}`);
      }
      return parts.join(' · ');
    };

    const goTo = (n) => {
      step1.hidden = n !== 1;
      step2.hidden = n !== 2;
      step2.querySelector('fieldset').disabled = n !== 2;
      const status = form.querySelector('.form-status');
      status.classList.remove('is-shown');
      (n === 2 ? step2.querySelector('input') : activePanel().querySelector('input, select'))?.focus();
    };
    step2.querySelector('fieldset').disabled = true;

    form.querySelector('[data-step-back]').addEventListener('click', () => goTo(1));

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!step1.hidden) {
        if (!validate(activePanel())) return;
        summaryOut.textContent = summarise();
        goTo(2);
        return;
      }
      if (!validate(step2)) return;
      showStatus(form, PQ.forms.deliver(form, `I would like a quotation for *${service}*. My requirements are below.`,
        'Thank you. We have your request and will come back with options and a written quote. You can also send it to us on WhatsApp.',
        [
          { title: 'Trip details', lines: PQ.forms.formLines(form, activePanel(), true) },
          { title: 'Contact details', lines: PQ.forms.formLines(form, step2) },
        ]));
    });
  }

  function initSteppers(root) {
    for (const s of root.querySelectorAll('[data-stepper]')) {
      const input = s.querySelector('input');
      s.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-step]');
        if (!btn) return;
        const min = Number(input.min) || 1;
        const max = Number(input.max) || 99;
        const v = Math.min(max, Math.max(min, (Number(input.value) || min) + Number(btn.dataset.step)));
        input.value = v;
        input.dispatchEvent(new Event('change', { bubbles: true }));
      });
    }
  }

  function setMinDates(root) {
    const today = new Date();
    const iso = today.toISOString().slice(0, 10);
    const month = iso.slice(0, 7);
    root.querySelectorAll('input[type="date"]').forEach((i) => (i.min = iso));
    root.querySelectorAll('input[type="month"]').forEach((i) => (i.min = month));
    // Keep return / check-out after the outbound / check-in date.
    const link = (a, b) => {
      const from = root.querySelector(a);
      const to = root.querySelector(b);
      from?.addEventListener('change', () => {
        to.min = from.value;
        if (to.value && to.value < from.value) to.value = '';
      });
    };
    link('#f-date', '#f-return');
    link('#ho-in', '#ho-out');
  }
})(window.PQ);
