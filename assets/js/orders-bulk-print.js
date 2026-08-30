/**
 * چاپ گروهی سفارش‌ها را در تب جدید باز می‌کند.
 *
 * اکشن دسته‌جمعی وردپرس فرم را در همان تب می‌فرستد، پس بعد از چاپ لیست سفارش‌ها
 * از دست می‌رفت و کاربر باید برمی‌گشت. اینجا فقط وقتی یکی از سه اکشن چاپِ فاکتورک
 * انتخاب شده باشد، target فرم را روی _blank می‌گذاریم؛ برای بقیه اکشن‌ها پاکش
 * می‌کنیم تا رفتار پیش‌فرض وردپرس دست‌نخورده بماند.
 */
(function () {
  var PRINT_ACTIONS = [
    'faktorak_bulk_print_invoices',
    'faktorak_bulk_print_labels',
    'faktorak_bulk_print_thermal'
  ];

  function isPrintAction(value) {
    return PRINT_ACTIONS.indexOf(value) !== -1;
  }

  function bindApply(selectId, buttonId) {
    var select = document.getElementById(selectId);
    var button = document.getElementById(buttonId);
    if (!select || !button) { return; }

    button.addEventListener('click', function () {
      var form = button.form || button.closest('form');
      if (!form) { return; }
      form.target = isPrintAction(select.value) ? '_blank' : '';
    });
  }

  // دکمه‌های دیگرِ همان فرم (فیلتر، جستجو) نباید تب جدید باز کنند.
  function bindOtherSubmits() {
    // 'order-query-submit' دکمهٔ فیلترِ HPOS است و 'post-query-submit' مالِ حالت قدیمی.
    [
      'order-query-submit',
      'post-query-submit',
      'search-submit',
      'delete_all'
    ].forEach(function (id) {
      var el = document.getElementById(id);
      if (!el) { return; }
      el.addEventListener('click', function () {
        var form = el.form || el.closest('form');
        if (form) { form.target = ''; }
      });
    });
  }

  function init() {
    bindApply('bulk-action-selector-top', 'doaction');
    bindApply('bulk-action-selector-bottom', 'doaction2');
    bindOtherSubmits();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
