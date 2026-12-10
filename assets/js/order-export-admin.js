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

    /* ---------- تقویم شمسی واقعی سبک و مستقل ---------- */
    function toFaDigits(v) {
      var map = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
      return String(v).replace(/\d/g, function (d) { return map[d]; });
    }
    function pad2(n) { return n < 10 ? '0' + n : String(n); }

    function g2j(gy, gm, gd) {
      var gdm = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
      var gy2 = (gm > 2) ? (gy + 1) : gy;
      var days = 355666 + (365 * gy) + Math.floor((gy2 + 3) / 4) - Math.floor((gy2 + 99) / 100) + Math.floor((gy2 + 399) / 400) + gd + gdm[gm - 1];
      var jy = -1595 + (33 * Math.floor(days / 12053));
      days %= 12053;
      jy += 4 * Math.floor(days / 1461);
      days %= 1461;
      if (days > 365) {
        jy += Math.floor((days - 1) / 365);
        days = (days - 1) % 365;
      }
      var jm = (days < 186) ? 1 + Math.floor(days / 31) : 7 + Math.floor((days - 186) / 30);
      var jd = 1 + ((days < 186) ? (days % 31) : ((days - 186) % 30));
      return [jy, jm, jd];
    }

    function j2g(jy, jm, jd) {
      jy += 1595;
      var days = -355668 + (365 * jy) + (Math.floor(jy / 33) * 8) + Math.floor(((jy % 33) + 3) / 4) + jd + ((jm < 7) ? (jm - 1) * 31 : ((jm - 7) * 30) + 186);
      var gy = 400 * Math.floor(days / 146097);
      days %= 146097;
      if (days > 36524) {
        gy += 100 * Math.floor(--days / 36524);
        days %= 36524;
        if (days >= 365) days++;
      }
      gy += 4 * Math.floor(days / 1461);
      days %= 1461;
      if (days > 365) {
        gy += Math.floor((days - 1) / 365);
        days = (days - 1) % 365;
      }
      var gd = days + 1;
      var sal_a = [0, 31, ((gy % 4 === 0 && gy % 100 !== 0) || (gy % 400 === 0)) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
      var gm = 0;
      for (gm = 0; gm < 13 && gd > sal_a[gm]; gm++) gd -= sal_a[gm];
      return [gy, gm, gd];
    }

    function isJalaliLeap(jy) {
      var breaks = [-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178];
      var bl = breaks.length, jp = breaks[0], jump = 0, leapJ = -14;
      for (var i = 1; i < bl; i++) {
        var jm = breaks[i];
        jump = jm - jp;
        if (jy < jm) break;
        leapJ += Math.floor(jump / 33) * 8 + Math.floor((jump % 33) / 4);
        jp = jm;
      }
      var n = jy - jp;
      if (jump - n < 6) n = n - jump + Math.floor((jump + 4) / 33) * 33;
      var leap = (((n + 1) % 33) - 1) % 4;
      if (leap === -1) leap = 4;
      return leap === 0;
    }

    function jalaliMonthLength(jy, jm) {
      if (jm <= 6) return 31;
      if (jm <= 11) return 30;
      return isJalaliLeap(jy) ? 30 : 29;
    }

    function formatJalaliLabel(jy, jm, jd) {
      return toFaDigits(jy + '/' + pad2(jm) + '/' + pad2(jd));
    }

    function parseGregorian(val) {
      var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(val || '').trim());
      if (!m) return null;
      return [parseInt(m[1], 10), parseInt(m[2], 10), parseInt(m[3], 10)];
    }

    function initJalaliDatepickers() {
      var inputs = document.querySelectorAll('.fak-datepicker');
      if (!inputs.length) return;

      var monthNames = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
      var weekDays = ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'];
      var activePopup = null;
      var activeInput = null;
      var activeDisplay = null;
      var viewYear, viewMonth;

      var now = new Date();
      var todayJ = g2j(now.getFullYear(), now.getMonth() + 1, now.getDate());

      function closePopup() {
        if (activePopup) {
          activePopup.remove();
          activePopup = null;
        }
        activeInput = null;
        activeDisplay = null;
      }

      function renderPopup() {
        if (!activePopup || !activeDisplay) return;
        var selectedG = parseGregorian(activeInput.value);
        var selectedJ = selectedG ? g2j(selectedG[0], selectedG[1], selectedG[2]) : null;

        var firstG = j2g(viewYear, viewMonth, 1);
        var firstDate = new Date(firstG[0], firstG[1] - 1, firstG[2]);
        // شنبه = 0 .. جمعه = 6
        var startDow = (firstDate.getDay() + 1) % 7;
        var daysInMonth = jalaliMonthLength(viewYear, viewMonth);

        var html = '<div class="fak-jdp-head">' +
          '<button type="button" class="fak-jdp-nav" data-nav="prev" aria-label="ماه قبل">&#8250;</button>' +
          '<div class="fak-jdp-title">' + monthNames[viewMonth - 1] + ' ' + toFaDigits(viewYear) + '</div>' +
          '<button type="button" class="fak-jdp-nav" data-nav="next" aria-label="ماه بعد">&#8249;</button>' +
          '</div><div class="fak-jdp-weekdays">';
        weekDays.forEach(function (w) { html += '<span>' + w + '</span>'; });
        html += '</div><div class="fak-jdp-days">';

        for (var b = 0; b < startDow; b++) {
          html += '<span class="fak-jdp-empty"></span>';
        }
        for (var d = 1; d <= daysInMonth; d++) {
          var cls = 'fak-jdp-day';
          if (todayJ[0] === viewYear && todayJ[1] === viewMonth && todayJ[2] === d) cls += ' is-today';
          if (selectedJ && selectedJ[0] === viewYear && selectedJ[1] === viewMonth && selectedJ[2] === d) cls += ' is-selected';
          html += '<button type="button" class="' + cls + '" data-day="' + d + '">' + toFaDigits(d) + '</button>';
        }
        html += '</div><div class="fak-jdp-foot">' +
          '<button type="button" class="fak-jdp-btn is-primary" data-act="today">امروز</button>' +
          '<button type="button" class="fak-jdp-btn" data-act="clear">پاک کردن</button>' +
          '<button type="button" class="fak-jdp-btn" data-act="close">بستن</button>' +
          '</div>';

        activePopup.innerHTML = html;
      }

      function openPopup(hiddenInput, displayInput) {
        if (activeInput === hiddenInput && activePopup) {
          closePopup();
          return;
        }
        closePopup();
        activeInput = hiddenInput;
        activeDisplay = displayInput;

        var selG = parseGregorian(hiddenInput.value);
        var baseJ = selG ? g2j(selG[0], selG[1], selG[2]) : todayJ;
        viewYear = baseJ[0];
        viewMonth = baseJ[1];

        activePopup = document.createElement('div');
        activePopup.className = 'fak-jdp-popup';
        activePopup.setAttribute('dir', 'rtl');
        renderPopup();
        document.body.appendChild(activePopup);

        var rect = displayInput.getBoundingClientRect();
        var top = rect.bottom + window.scrollY + 6;
        var left = rect.right + window.scrollX - activePopup.offsetWidth;
        if (left < 10) left = rect.left + window.scrollX;
        activePopup.style.top = top + 'px';
        activePopup.style.left = left + 'px';

        activePopup.addEventListener('click', function (e) {
          e.stopPropagation();
          var navBtn = e.target.closest('[data-nav]');
          if (navBtn) {
            if (navBtn.getAttribute('data-nav') === 'prev') {
              viewMonth--;
              if (viewMonth < 1) { viewMonth = 12; viewYear--; }
            } else {
              viewMonth++;
              if (viewMonth > 12) { viewMonth = 1; viewYear++; }
            }
            renderPopup();
            return;
          }
          var dayBtn = e.target.closest('[data-day]');
          if (dayBtn) {
            var jd = parseInt(dayBtn.getAttribute('data-day'), 10);
            var g = j2g(viewYear, viewMonth, jd);
            hiddenInput.value = g[0] + '-' + pad2(g[1]) + '-' + pad2(g[2]);
            displayInput.value = formatJalaliLabel(viewYear, viewMonth, jd);
            closePopup();
            return;
          }
          var actBtn = e.target.closest('[data-act]');
          if (actBtn) {
            var act = actBtn.getAttribute('data-act');
            if (act === 'today') {
              var tg = j2g(todayJ[0], todayJ[1], todayJ[2]);
              hiddenInput.value = tg[0] + '-' + pad2(tg[1]) + '-' + pad2(tg[2]);
              displayInput.value = formatJalaliLabel(todayJ[0], todayJ[1], todayJ[2]);
              closePopup();
            } else if (act === 'clear') {
              hiddenInput.value = '';
              displayInput.value = '';
              closePopup();
            } else {
              closePopup();
            }
          }
        });
      }

      inputs.forEach(function (inp) {
        if (inp.dataset.fakJdpReady) return;
        inp.dataset.fakJdpReady = '1';

        var display = document.createElement('input');
        display.type = 'text';
        display.readOnly = true;
        display.className = 'fak-jalali-display';
        display.placeholder = 'انتخاب تاریخ شمسی';
        display.autocomplete = 'off';

        var g = parseGregorian(inp.value);
        if (g) {
          var j = g2j(g[0], g[1], g[2]);
          display.value = formatJalaliLabel(j[0], j[1], j[2]);
        }

        inp.type = 'hidden';
        inp.insertAdjacentElement('afterend', display);

        display.addEventListener('click', function (e) {
          e.stopPropagation();
          openPopup(inp, display);
        });
      });

      document.addEventListener('click', function (e) {
        if (activePopup && !activePopup.contains(e.target)) {
          closePopup();
        }
      });
    }
    initJalaliDatepickers();

    /* ---------- شمارنده سفارش‌های انتخاب‌شده ---------- */
    var selectedBadge = document.getElementById('faktorak-selected-count');
    function syncSelectedCount() {
      if (!selectedBadge) return;
      var count = form.querySelectorAll('input[name="order_ids[]"]:checked').length;
      if (count > 0) {
        selectedBadge.textContent = toFaDigits(count) + ' سفارش انتخاب شده';
        selectedBadge.hidden = false;
      } else {
        selectedBadge.hidden = true;
      }
    }
    form.addEventListener('change', function (e) {
      if (e.target && (e.target.name === 'order_ids[]' || e.target.id === 'faktorak-select-all')) {
        syncSelectedCount();
      }
    });
    syncSelectedCount();

    bindExportFieldControls(form, fieldGrid);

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

  function bindExportFieldControls(form, fieldGrid) {
    const prefsBlock = form.querySelector('.fak-field-prefs-autosave');
    const modeRadios = form.querySelectorAll('input[name="export_field_mode"]');
    const fieldChecks = form.querySelectorAll('input[name="export_fields[]"]');

    let savedCustom = [];
    if (prefsBlock) {
      try {
        const parsed = JSON.parse(prefsBlock.getAttribute('data-saved-custom') || '[]');
        if (Array.isArray(parsed) && parsed.length) {
          savedCustom = parsed;
        }
      } catch (e) {}
    }
    if (!savedCustom.length) {
      savedCustom = Array.prototype.map.call(
        form.querySelectorAll('input[name="export_fields[]"]:checked'),
        function (cb) { return cb.value; }
      );
    }
    if (prefsBlock) {
      prefsBlock._savedCustomFields = savedCustom;
    }

    function syncPreviewColumns() {
      const customRadio = form.querySelector('input[name="export_field_mode"][value="custom"]');
      const custom = customRadio ? customRadio.checked : false;
      const checkedKeys = {};
      fieldChecks.forEach(function (cb) {
        if (cb.checked) checkedKeys[cb.value] = true;
      });
      form.querySelectorAll('[data-export-col]').forEach(function (cell) {
        const colKey = cell.getAttribute('data-export-col');
        let visible = !custom;
        if (custom) {
          visible = colKey === 'full_name' ? Boolean(checkedKeys.first_name || checkedKeys.last_name) : Boolean(checkedKeys[colKey]);
        }
        cell.hidden = !visible;
      });
    }

    function syncFieldMode() {
      const customRadio = form.querySelector('input[name="export_field_mode"][value="custom"]');
      const custom = customRadio ? customRadio.checked : false;
      if (fieldGrid) fieldGrid.setAttribute('aria-disabled', custom ? 'false' : 'true');
      fieldChecks.forEach(function (cb) {
        cb.checked = custom ? (savedCustom.indexOf(cb.value) !== -1) : true;
        cb.disabled = !custom;
      });
      syncPreviewColumns();
    }

    modeRadios.forEach(function (r) { r.addEventListener('change', syncFieldMode); });
    fieldChecks.forEach(function (cb) {
      cb.addEventListener('change', function () {
        savedCustom = Array.prototype.map.call(
          form.querySelectorAll('input[name="export_fields[]"]:checked'),
          function (item) { return item.value; }
        );
        if (prefsBlock) {
          prefsBlock._savedCustomFields = savedCustom;
        }
        syncPreviewColumns();
      });
    });
    syncFieldMode();
  }

  /* ---------- خروجی کاربران ---------- */
  function initUserExport() {
    const form = document.getElementById('faktorak-user-export-form');
    if (!form) return;

    const formatInput = document.getElementById('faktorak_user_export_format');
    const selectAll = document.getElementById('faktorak-user-select-all');
    const fieldGrid = document.getElementById('faktorak-user-field-grid');

    bindExportFieldControls(form, fieldGrid);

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

  /* ---------- ذخیره خودکار «موارد داخل خروجی» (سفارشات + کاربران) ---------- */
  function initFieldPrefsAutosave() {
    const blocks = document.querySelectorAll('.fak-field-prefs-autosave');
    if (!blocks.length) return;

    blocks.forEach(function (block) {
      const ajaxAction = block.getAttribute('data-ajax-action');
      const nonce = block.getAttribute('data-ajax-nonce');
      const ajaxUrl = (window.faktorakExportAdmin && window.faktorakExportAdmin.ajaxUrl) || null;
      const statusEl = block.querySelector('.fak-field-prefs-status');
      if (!ajaxAction || !nonce || !ajaxUrl) return;

      let saveTimer = null;

      function setStatus(text) {
        if (!statusEl) return;
        if (text) {
          statusEl.textContent = text;
          statusEl.classList.add('is-visible');
          clearTimeout(setStatus._t);
          setStatus._t = setTimeout(function () {
            statusEl.classList.remove('is-visible');
          }, 1800);
        } else {
          statusEl.classList.remove('is-visible');
        }
      }

      function save() {
        const modeInput = block.querySelector('input[name="export_field_mode"]:checked');
        const mode = modeInput ? modeInput.value : 'all';
        const fields = (mode === 'custom')
          ? Array.prototype.map.call(
              block.querySelectorAll('input[name="export_fields[]"]:checked'),
              function (cb) { return cb.value; }
            )
          : (Array.isArray(block._savedCustomFields) ? block._savedCustomFields : []);

        const body = new URLSearchParams();
        body.set('action', ajaxAction);
        body.set('nonce', nonce);
        body.set('mode', mode === 'custom' ? 'custom' : 'all');
        fields.forEach(function (f) { body.append('fields[]', f); });

        setStatus('در حال ذخیره…');
        fetch(ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
          .then(function (res) { return res.json(); })
          .then(function (json) { setStatus(json && json.success ? 'ذخیره شد' : 'ذخیره نشد'); })
          .catch(function () { setStatus('ذخیره نشد'); });
      }

      function scheduleSave() {
        clearTimeout(saveTimer);
        saveTimer = setTimeout(save, 400);
      }

      block.addEventListener('change', function (e) {
        if (e.target.matches('input[name="export_field_mode"]') || e.target.matches('input[name="export_fields[]"]')) {
          scheduleSave();
        }
      });
    });
  }

  function init() {
    initOrderExport();
    initUserExport();
    initFieldPrefsAutosave();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
