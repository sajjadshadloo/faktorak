/**
 * فاکتورک: بخش‌های صفحهٔ تنظیمات جمع‌شونده می‌شوند (آکاردئون).
 *
 * فقط با جاوااسکریپت اضافه می‌شود؛ HTML صفحه را تغییر نمی‌دهد. برای حذف: این فایل،
 * settings-accordion.css و بلوک enqueue آن در includes/functions.php را پاک کنید.
 *
 * - هر بخش یک خط خلاصهٔ وضعیت دارد و فقط با کلیک باز می‌شود. یک بخش باز می‌ماند.
 * - بخش باز در آدرس صفحه (#fak-sec-2) نگه داشته می‌شود، پس لینک و رفرش درست کار می‌کنند.
 */
(function () {
  'use strict';

  var form = document.querySelector('.fak-settings-form');
  if (!form) return;

  var sections = Array.prototype.slice.call(form.querySelectorAll('.fak-settings-section'));
  if (!sections.length) return;

  function field(suffix) {
    return form.querySelector('[name$="[' + suffix + ']"]');
  }

  function checkedLabel(suffix) {
    var input = form.querySelector('[name$="[' + suffix + ']"]:checked');
    var title = input && input.closest('label') ? input.closest('label').querySelector('.fak-template-title strong') : null;
    return title ? title.textContent.trim() : '';
  }

  function selectedText(suffix) {
    var select = field(suffix);
    return select && select.options[select.selectedIndex] ? select.options[select.selectedIndex].text.trim() : '';
  }

  /** خلاصهٔ هر بخش، از مقدارهای فعلی فرم. ترتیب = ترتیب بخش‌ها در صفحه. */
  var summarizers = [
    function () {
      var name = field('sender_name');
      var phone = field('sender_phone');
      return [name && name.value.trim(), phone && phone.value.trim()].filter(Boolean).join(' · ') || 'هنوز پر نشده';
    },
    function () {
      var parts = [checkedLabel('invoice_template'), selectedText('thermal_paper') && 'رسید ' + selectedText('thermal_paper').replace(/\s*\(.*?\)\s*/g, '')];
      return parts.filter(Boolean).join('، ');
    },
    function (section) {
      var on = section.querySelectorAll('.fak-switch input[type="checkbox"]:checked').length;
      return on ? Number(on).toLocaleString('fa-IR') + ' مورد فعال' : 'همه خاموش';
    },
    function () {
      var mode = form.querySelector('[name$="[print_field_mode]"]:checked');
      return mode && mode.value === 'selected' ? 'فقط موارد انتخاب‌شده' : 'همهٔ موارد';
    },
  ];

  var items = sections.map(function (section, index) {
    var heading = section.querySelector('.fak-section-heading');
    if (!heading) return null;

    // همهٔ محتوای بخش (جز عنوان) داخل یک جعبه می‌رود تا بسته‌شدنش ساده باشد.
    var body = document.createElement('div');
    body.className = 'fak-acc-body';
    body.id = 'fak-sec-body-' + (index + 1);
    Array.prototype.slice.call(section.children).forEach(function (child) {
      if (child !== heading) body.appendChild(child);
    });
    section.appendChild(body);

    var textBox = heading.querySelector('div');
    var summary = document.createElement('p');
    summary.className = 'fak-acc-summary';
    textBox.appendChild(summary);

    var chevron = document.createElement('span');
    chevron.className = 'fak-acc-chevron';
    chevron.setAttribute('aria-hidden', 'true');
    heading.appendChild(chevron);

    section.classList.add('fak-acc');
    section.id = section.id || 'fak-sec-' + (index + 1);
    heading.setAttribute('role', 'button');
    heading.setAttribute('tabindex', '0');
    heading.setAttribute('aria-controls', body.id);

    return { section: section, heading: heading, summary: summary, index: index };
  }).filter(Boolean);

  function refreshSummaries() {
    items.forEach(function (it) {
      var fn = summarizers[it.index];
      it.summary.textContent = fn ? fn(it.section) : '';
    });
  }

  function setOpen(target, writeHash) {
    items.forEach(function (it) {
      var open = it === target;
      it.section.classList.toggle('is-open', open);
      it.heading.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    if (target && writeHash && window.history && history.replaceState) {
      history.replaceState(null, '', '#fak-sec-' + (target.index + 1));
    }
  }

  items.forEach(function (it) {
    function toggle() {
      var isOpen = it.section.classList.contains('is-open');
      // بستن بخش باز هم مجاز است؛ همهٔ بخش‌ها می‌توانند بسته باشند.
      if (isOpen) {
        it.section.classList.remove('is-open');
        it.heading.setAttribute('aria-expanded', 'false');
      } else {
        setOpen(it, true);
      }
    }
    it.heading.addEventListener('click', toggle);
    it.heading.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        toggle();
      }
    });
  });

  // فیلد نامعتبر داخل بخش بسته: بخش را باز کن تا پیام خطا دیده شود.
  form.addEventListener('invalid', function (e) {
    var owner = items.filter(function (it) { return it.section.contains(e.target); })[0];
    if (owner && !owner.section.classList.contains('is-open')) setOpen(owner, false);
  }, true);

  form.addEventListener('input', refreshSummaries);
  form.addEventListener('change', refreshSummaries);

  refreshSummaries();

  var fromHash = /^#fak-sec-(\d+)$/.exec(window.location.hash || '');
  var initial = fromHash ? items.filter(function (it) { return it.index + 1 === parseInt(fromHash[1], 10); })[0] : null;
  setOpen(initial || items[0], false);

  /* کارت «شورت‌کدهای آماده» در ستون کناری: همان ظاهر و رفتار، ولی مستقل از بخش‌های اصلی
     (باز و بسته شدنش بخش‌های دیگر را نمی‌بندد). پیش‌فرض بسته است. */
  var codesCard = form.querySelector('.fak-shortcodes-card');
  var codesTitle = codesCard && codesCard.querySelector('.fak-card-title');
  if (codesTitle) {
    var rest = Array.prototype.slice.call(codesCard.children).filter(function (c) { return c !== codesTitle; });

    var codesHeading = document.createElement('div');
    codesHeading.className = 'fak-section-heading';
    var codesText = document.createElement('div');
    var codesSummary = document.createElement('p');
    codesSummary.className = 'fak-acc-summary';
    var codesCount = codesCard.querySelectorAll('.fak-shortcode-card').length;
    codesSummary.textContent = Number(codesCount).toLocaleString('fa-IR') + ' شورت‌کد آماده';
    var codesChevron = document.createElement('span');
    codesChevron.className = 'fak-acc-chevron';
    codesChevron.setAttribute('aria-hidden', 'true');

    codesText.appendChild(codesTitle);
    codesText.appendChild(codesSummary);
    codesHeading.appendChild(codesText);
    codesHeading.appendChild(codesChevron);

    var codesBody = document.createElement('div');
    codesBody.className = 'fak-acc-body';
    codesBody.id = 'fak-shortcodes-body';
    rest.forEach(function (c) { codesBody.appendChild(c); });

    codesCard.appendChild(codesHeading);
    codesCard.appendChild(codesBody);
    codesCard.classList.add('fak-acc');
    codesHeading.setAttribute('role', 'button');
    codesHeading.setAttribute('tabindex', '0');
    codesHeading.setAttribute('aria-controls', codesBody.id);
    codesHeading.setAttribute('aria-expanded', 'false');

    var toggleCodes = function () {
      var open = codesCard.classList.toggle('is-open');
      codesHeading.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    codesHeading.addEventListener('click', toggleCodes);
    codesHeading.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        toggleCodes();
      }
    });
  }
})();
