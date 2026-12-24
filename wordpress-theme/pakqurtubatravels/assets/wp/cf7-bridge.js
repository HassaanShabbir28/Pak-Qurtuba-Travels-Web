/**
 * Contact Form 7 bridge.
 *
 * The design's own scripts (forms.js, inquiry.js) validate each form, show the messages and open
 * WhatsApp or start a call. This file only sends a copy of a successful submission to Contact
 * Form 7, so it is emailed to the team and saved under Leads in the dashboard.
 *
 * How it knows the submission succeeded: before the design's handler runs, the status box is
 * cleared; after it runs, a shown success status means the form passed validation.
 */
(function () {
  'use strict';

  var cfg = window.pqCf7 || {};
  var loadedAt = Date.now();

  function statusOf(form) {
    return form.querySelector('.form-status');
  }

  // 1. Capture phase: runs before the form's own submit handlers.
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.matches || !form.matches('form[data-wpcf7-id]')) return;
    var status = statusOf(form);
    if (status) status.classList.remove('is-shown');
  }, true);

  // 2. Bubble phase: runs after them.
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.matches || !form.matches('form[data-wpcf7-id]')) return;
    e.preventDefault();
    var status = statusOf(form);
    var ok = status && status.classList.contains('is-shown') && status.classList.contains('form-status--success');
    if (!ok || !cfg.rest) return;

    var data = new FormData(form);
    // bot checks (see inc/forms.php): proof the page's own script sent it, and time on the page
    data.set('pq_human', 'pqt-' + new Date().getUTCFullYear());
    data.set('pq_elapsed', String(Date.now() - loadedAt));
    // inputs in disabled or hidden steps are left out by FormData already
    fetch(cfg.rest + encodeURIComponent(form.dataset.wpcf7Id) + '/feedback', {
      method: 'POST',
      body: data,
      credentials: 'same-origin',
    }).catch(function () { /* the customer already has WhatsApp or a call open */ });
  });
})();
