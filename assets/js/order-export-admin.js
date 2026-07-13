/* اسکریپت تب «خروجی‌ها»: خروجی سفارشات + خروجی کاربران */
(function () {
  'use strict';

  /* ---------- خروجی سفارشات ---------- */
  function initOrderExport() {
    const form = document.getElementById('faktorak-export-form');
    if (!form) return;

    const formatInput = document.getElementById('faktorak_export_format');
    const selectAll = document.getElementById('faktorak-select-all');
    const modeRadios = form.querySelectorAll('input[name="export_field_mode"]');
    const fieldGrid = document.getElementById('faktorak-field-grid');
    const fieldChecks = form.querySelectorAll('input[name="export_fields[]"]');

    function initFaktorakDatepicker(attempt) {
      attempt = attempt || 1;
      if (!window.jQuery) {
        if (attempt < 12) setTimeout(function () { initFaktorakDatepicker(attempt + 1); }, 150);
        return;
      }
      const $ = window.jQuery;
      const $fields = $('.fak-datepicker');
      if (!$fields.length) return;

      if ($.fn && $.fn.datepicker) {
        $fields.each(function () {
          const $field = $(this);
          if ($field.data('faktorak-datepicker-ready')) return;
          $field.data('faktorak-datepicker-ready', true);
          $field.datepicker({
            dateFormat: 'yy-mm-dd',
            changeMonth: true,
            changeYear: true,
            showButtonPanel: true,
            closeText: 'بستن',
            currentText: 'امروز',
            monthNames: ['ژانویه', 'فوریه', 'مارس', 'آوریل', 'مه', 'ژوئن', 'ژوئیه', 'اوت', 'سپتامبر', 'اکتبر', 'نوامبر', 'دسامبر'],
            monthNamesShort: ['ژان', 'فور', 'مار', 'آور', 'مه', 'ژوئن', 'ژوئیه', 'اوت', 'سپ', 'اکت', 'نوا', 'دسا'],
            dayNames: ['یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه', 'شنبه'],
            dayNamesShort: ['یک', 'دو', 'سه', 'چهار', 'پنج', 'جمعه', 'شنبه'],
            dayNamesMin: ['ی', 'د', 'س', 'چ', 'پ', 'ج', 'ش'],
            isRTL: true,
            beforeShow: function (input, inst) {
              setTimeout(function () {
                if (inst && inst.dpDiv) inst.dpDiv.attr('dir', 'rtl');
              }, 0);
            }
          });
        });
      } else if (attempt < 12) {
        setTimeout(function () { initFaktorakDatepicker(attempt + 1); }, 150);
      } else {
        // fallback امن: اگر به هر دلیل jQuery UI در محیط ادمین لود نشد، تقویم Native مرورگر فعال می‌شود.
        $fields.attr('type', 'date');
      }
    }
    initFaktorakDatepicker(1);

    function syncFieldMode() {
      const customRadio = form.querySelector('input[name="export_field_mode"][value="custom"]');
      const custom = customRadio ? customRadio.checked : false;
      if (fieldGrid) fieldGrid.setAttribute('aria-disabled', custom ? 'false' : 'true');
      fieldChecks.forEach(function (cb) { cb.disabled = !custom; });
    }
    modeRadios.forEach(function (r) { r.addEventListener('change', syncFieldMode); });
    syncFieldMode();

    if (selectAll) {
      selectAll.addEventListener('change', function () {
        form.querySelectorAll('input[name="order_ids[]"]').forEach(function (cb) { cb.checked = selectAll.checked; });
      });
    }
    form.addEventListener('click', function (e) {
      const btn = e.target.closest('button[data-format]');
      if (!btn) return;
      formatInput.value = btn.getAttribute('data-format');
    });
  }

  /* ---------- خروجی کاربران ---------- */
  function initUserExport() {
    const form = document.getElementById('faktorak-user-export-form');
    if (!form) return;

    const formatInput = document.getElementById('faktorak_user_export_format');
    const selectAll = document.getElementById('faktorak-user-select-all');
    const fieldGrid = document.getElementById('faktorak-user-field-grid');
    const modeRadios = form.querySelectorAll('input[name="export_field_mode"]');
    const fieldChecks = form.querySelectorAll('input[name="export_fields[]"]');

    function syncFieldMode() {
      const customRadio = form.querySelector('input[name="export_field_mode"][value="custom"]');
      const custom = customRadio ? customRadio.checked : false;
      if (fieldGrid) fieldGrid.setAttribute('aria-disabled', custom ? 'false' : 'true');
      fieldChecks.forEach(function (cb) { cb.disabled = !custom; });
    }
    modeRadios.forEach(function (r) { r.addEventListener('change', syncFieldMode); });
    syncFieldMode();

    if (selectAll) {
      selectAll.addEventListener('change', function () {
        form.querySelectorAll('input[name="user_ids[]"]').forEach(function (cb) { cb.checked = selectAll.checked; });
      });
    }
    form.addEventListener('click', function (e) {
      const btn = e.target.closest('button[data-format]');
      if (!btn) return;
      formatInput.value = btn.getAttribute('data-format');
    });
  }

  function init() {
    initOrderExport();
    initUserExport();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
