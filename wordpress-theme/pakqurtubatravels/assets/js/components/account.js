/**
 * "My bookings": asks for booking details and sends them to the team on WhatsApp.
 * When the customer portal is built, open the portal sign-in from here instead.
 */
(function (PQ) {
  'use strict';

  let dialog;

  PQ.openAccount = function openAccount() {
    if (!dialog) {
      dialog = document.getElementById('account-modal');
      PQ.forms.initDemoForms(dialog);
      dialog.addEventListener('click', (e) => {
        if (e.target === dialog || e.target.closest('[data-modal-close]')) dialog.close();
      });
    }
    dialog.showModal();
  };
})(window.PQ);
