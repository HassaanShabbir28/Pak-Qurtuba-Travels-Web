/**
 * Customer account preview (sign in / create account / my bookings).
 * The real portal arrives in Phase 3; this only demonstrates the entry point.
 */
(function (PQ) {
  'use strict';

  const { initTabs } = PQ.tabs;
  const { initDemoForms } = PQ.forms;

  let api;

  function setup() {
    const dialog = document.getElementById('account-modal');
    const tabsRoot = dialog.querySelector('[data-tabs]');
    const tabs = initTabs(tabsRoot);
    initDemoForms(dialog);

    dialog.addEventListener('click', (e) => {
      if (e.target === dialog || e.target.closest('[data-modal-close]')) dialog.close();
    });

    return {
      open(mode = 'signin') {
        const title = dialog.querySelector('#account-title');
        const intro = dialog.querySelector('.modal__head p');
        if (mode === 'bookings') {
          title.textContent = 'My bookings';
          intro.textContent = 'Sign in to track your booking requests, tickets, invoices and payment status.';
        } else {
          title.textContent = 'Your Pak Qurtuba account';
          intro.textContent = 'Sign in to see your bookings, documents and payment status in one place.';
        }
        tabs?.select(dialog.querySelector(mode === 'signup' ? '#acc-tab-signup' : '#acc-tab-signin'));
        dialog.showModal();
      },
    };
  }

  PQ.openAccount = function openAccount(mode) {
    api ??= setup();
    api.open(mode);
  }
})(window.PQ);
