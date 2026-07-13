/* دکمه «صدور پیش‌فاکتور» در صفحه تسویه‌حساب */
(function () {
  'use strict';

  document.addEventListener('click', function (e) {
    const button = e.target.closest('.faktorak-proforma-submit');
    if (!button) return;
    e.preventDefault();

    const form = document.querySelector('form.checkout');
    if (!form) return;

    let marker = form.querySelector('input[name="faktorak_create_proforma_checkout"]');
    if (!marker) {
      marker = document.createElement('input');
      marker.type = 'hidden';
      marker.name = 'faktorak_create_proforma_checkout';
      form.appendChild(marker);
    }
    marker.value = '1';

    let nonceField = form.querySelector('input[name="faktorak_create_proforma_checkout_nonce"]');
    if (!nonceField) {
      nonceField = document.createElement('input');
      nonceField.type = 'hidden';
      nonceField.name = 'faktorak_create_proforma_checkout_nonce';
      form.appendChild(nonceField);
    }
    nonceField.value = button.getAttribute('data-faktorak-proforma-nonce') || '';

    HTMLFormElement.prototype.submit.call(form);
  });
})();
