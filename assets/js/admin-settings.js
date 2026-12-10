/* global wp */
jQuery(function ($) {
  function bindMediaUploader(buttonSelector, inputSelector, title) {
    const $button = $(buttonSelector);
    const $input = $(inputSelector);

    if (!$button.length || !$input.length || typeof wp === 'undefined' || !wp.media) {
      return;
    }

    let frame;
    $button.on('click', function (e) {
      e.preventDefault();

      if (frame) {
        frame.open();
        return;
      }

      frame = wp.media({
        title: title,
        button: { text: 'انتخاب' },
        multiple: false,
      });

      frame.on('select', function () {
        const attachment = frame.state().get('selection').first().toJSON();
        if (attachment && attachment.url) {
          $input.val(attachment.url).trigger('change');
        }
      });

      frame.open();
    });
  }

  bindMediaUploader('#upload_logo_button', '#logo_url', 'انتخاب لوگو');
  bindMediaUploader('#upload_signature_button', '#signature_url', 'انتخاب امضا');

  /* پیش‌نمایش زنده لوگو و امضا پس از ورود لینک یا انتخاب از رسانه. */
  function bindMediaPreview(inputSelector, uploaderSelector, previewSelector, placeholder, alt) {
    const $input = $(inputSelector);
    const $uploader = $(uploaderSelector);
    const $preview = $(previewSelector);
    if (!$input.length || !$preview.length) return;

    function syncPreview() {
      const url = $.trim($input.val());
      $uploader.toggleClass('has-media', Boolean(url)).toggleClass('is-empty', !url);
      $preview.empty();
      if (url) {
        $('<img>', {
          src: url,
          alt: alt,
          class: 'fak-media-preview',
        }).on('error', function () {
          $(this).replaceWith($('<span>', {
            class: 'fak-media-preview-placeholder',
            text: 'تصویر قابل نمایش نیست',
          }));
        }).appendTo($preview);
      } else {
        $('<span>', {
          class: 'fak-media-preview-placeholder',
          text: placeholder,
        }).appendTo($preview);
      }
    }

    $input.on('input change', syncPreview);
  }

  bindMediaPreview('#logo_url', '.fak-logo-uploader', '.fak-logo-preview-wrap', 'پیش‌نمایش لوگو', 'لوگو');
  bindMediaPreview('#signature_url', '.fak-signature-uploader', '.fak-signature-preview-wrap', 'پیش‌نمایش امضا', 'امضا');

  /* جابه‌جایی بین خروجی سفارشات و کاربران مانند طرح پیشخوان. */
  $('.fak-export-switch [data-export-tab]').on('click', function () {
    const tab = $(this).attr('data-export-tab');
    $('.fak-export-switch [data-export-tab]')
      .removeClass('is-active')
      .attr('aria-selected', 'false');
    $(this).addClass('is-active').attr('aria-selected', 'true');
    $('.fak-export-panel')
      .removeClass('is-active')
      .attr('hidden', true);
    $('.fak-export-panel[data-export-panel="' + tab + '"]')
      .addClass('is-active')
      .removeAttr('hidden');
  });

  /* خلاصه وضعیتِ ستون کناری با تغییر سوییچ‌ها هم‌زمان می‌شود. */
  (function initSettingsSummary() {
    const $items = $('.fak-status-item[data-setting]');
    if (!$items.length) return;

    function syncSummary($item) {
      const key = $item.attr('data-setting');
      const enabled = $('#fak_' + key).is(':checked');
      $item.find('.fak-status-pill')
        .toggleClass('is-enabled', enabled)
        .toggleClass('is-disabled', !enabled)
        .text(enabled ? 'فعال' : 'غیرفعال');
    }

    $items.each(function () {
      const $item = $(this);
      const key = $item.attr('data-setting');
      $('#fak_' + key).on('change', function () { syncSummary($item); });
      syncSummary($item);
    });
  })();

  /* تنظیمات نحوه نمایش نقشه فقط وقتی خود قابلیت نقشه فعال است دیده شود. */
  (function initCheckoutMapDisplayMode() {
    const $toggle = $('#fak_enable_checkout_map');
    const $displayMode = $('#fak-checkout-map-display-mode');
    if (!$toggle.length || !$displayMode.length) return;

    function syncVisibility() {
      const isEnabled = $toggle.is(':checked');
      $displayMode.prop('hidden', !isEnabled).attr('aria-hidden', isEnabled ? 'false' : 'true');
    }

    $toggle.on('change', syncVisibility);
    syncVisibility();
  })();

  /* اطلاعات هویتی و تب چاپ فاکتور رسمی فقط در حالت فعال نمایش داده شوند. */
  (function initOfficialInvoiceSettings() {
    const $toggle = $('#fak_enable_official_invoice');
    const $identity = $('#fak-official-invoice-identity');
    const $officialParts = $('[data-requires-official]');
    if (!$toggle.length) return;

    function syncOfficialVisibility() {
      const enabled = $toggle.is(':checked');
      $identity.prop('hidden', !enabled);
      $officialParts.prop('hidden', !enabled);

      if (!enabled && $('.fak-print-fields-tab[data-tpl="official"]').hasClass('is-active')) {
        $('.fak-print-fields-tab[data-tpl="classic"]').trigger('click');
      }
    }

    $toggle.on('change', syncOfficialVisibility);
    syncOfficialVisibility();
  })();

  /* انتخاب یا ورود تصویر امضا، نمایش آن را خودکار فعال می‌کند. */
  $('#signature_url').on('change', function () {
    const hasSignature = $.trim($(this).val()) !== '';
    $('#fak_enable_signature').prop('checked', hasSignature);
    if (hasSignature) {
      $('#faktorak-print-fields .fak-print-fields-panel[data-tpl="classic"] input[value="signature"], #faktorak-print-fields .fak-print-fields-panel[data-tpl="modern"] input[value="signature"]').prop('checked', true);
    }
  });

  /* نمایش انتخابی فیلدهای چاپ (فاکتور/برچسب/رسید حرارتی) */
  (function initPrintFields() {
    const wrap = document.getElementById('faktorak-print-fields');
    if (!wrap) return;

    const modeRadios = wrap.querySelectorAll('input[name$="[print_field_mode]"]');
    const panels = wrap.querySelectorAll('.fak-print-fields-panel');
    const tabs = wrap.querySelectorAll('.fak-print-fields-tab');
    const fieldActionButtons = wrap.querySelectorAll('[data-fields-action]');

    panels.forEach(function (panel) {
      let saved = [];
      try {
        const parsed = JSON.parse(panel.getAttribute('data-saved-selected') || '[]');
        if (Array.isArray(parsed) && parsed.length) {
          saved = parsed;
        }
      } catch (e) {}
      if (!saved.length) {
        saved = Array.prototype.map.call(
          panel.querySelectorAll('input[type="checkbox"]:checked'),
          function (cb) { return cb.value; }
        );
      }
      panel._savedSelected = saved;

      panel.addEventListener('change', function (e) {
        if (!e.target || e.target.type !== 'checkbox') return;
        panel._savedSelected = Array.prototype.map.call(
          panel.querySelectorAll('input[type="checkbox"]:checked'),
          function (cb) { return cb.value; }
        );
      });
    });

    function syncFieldMode() {
      const selectedRadio = wrap.querySelector('input[name$="[print_field_mode]"]:checked');
      const isSelected = selectedRadio ? selectedRadio.value === 'selected' : false;
      panels.forEach(function (panel) {
        panel.setAttribute('aria-disabled', isSelected ? 'false' : 'true');
        const saved = Array.isArray(panel._savedSelected) ? panel._savedSelected : [];
        panel.querySelectorAll('input[type="checkbox"]').forEach(function (cb) {
          cb.checked = isSelected ? (saved.indexOf(cb.value) !== -1) : true;
          cb.disabled = !isSelected;
        });
      });
      fieldActionButtons.forEach(function (button) {
        button.disabled = !isSelected;
      });
    }
    modeRadios.forEach(function (r) { r.addEventListener('change', syncFieldMode); });
    syncFieldMode();

    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        const tplKey = tab.getAttribute('data-tpl');
        tabs.forEach(function (t) { t.classList.toggle('is-active', t === tab); });
        panels.forEach(function (panel) {
          panel.classList.toggle('is-active', panel.getAttribute('data-tpl') === tplKey);
        });
      });
    });

    fieldActionButtons.forEach(function (button) {
      button.addEventListener('click', function () {
        const panel = wrap.querySelector('.fak-print-fields-panel.is-active');
        if (!panel || button.disabled) return;

        const shouldCheck = button.getAttribute('data-fields-action') === 'all';
        panel.querySelectorAll('input[type="checkbox"]').forEach(function (cb) {
          cb.checked = shouldCheck;
        });
        panel._savedSelected = shouldCheck
          ? Array.prototype.map.call(panel.querySelectorAll('input[type="checkbox"]'), function (cb) { return cb.value; })
          : [];
      });
    });
  })();

  function toggleManualListMobileLayout() {
    const hasListTable = $('.faktorak-manual-wrap .faktorak-list-table').length > 0;
    if (!hasListTable) return;

    const isNarrow = window.innerWidth <= 980;
    const isTouch = window.matchMedia && window.matchMedia('(hover: none) and (pointer: coarse)').matches;
    $('body').toggleClass('faktorak-force-mobile-list', Boolean(isNarrow || isTouch));
  }

  let resizeTimer = null;
  $(window).on('resize orientationchange', function () {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(toggleManualListMobileLayout, 120);
  });
  toggleManualListMobileLayout();

  const $bulkForm = $('.faktorak-bulk-print-form');
  if ($bulkForm.length) {
    function updateBulkSelectedCount() {
      const selected = $bulkForm.find('.faktorak-bulk-item:checked').length;
      const $badge = $bulkForm.find('.faktorak-bulk-selected-count');
      if (selected > 0) {
        const fa = String(selected).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[Number(d)]; });
        $badge.text(fa + ' مورد انتخاب شده').prop('hidden', false);
      } else {
        $badge.text('').prop('hidden', true);
      }
    }
    updateBulkSelectedCount();

    $bulkForm.on('change', '.faktorak-bulk-check-all', function () {
      const checked = $(this).is(':checked');
      $bulkForm.find('.faktorak-bulk-item').prop('checked', checked);
      updateBulkSelectedCount();
    });

    $bulkForm.on('change', '.faktorak-bulk-item', function () {
      const total = $bulkForm.find('.faktorak-bulk-item').length;
      const selected = $bulkForm.find('.faktorak-bulk-item:checked').length;
      $bulkForm.find('.faktorak-bulk-check-all').prop('checked', total > 0 && total === selected);
      updateBulkSelectedCount();
    });

    $bulkForm.on('submit', function (e) {
      const selected = $bulkForm.find('.faktorak-bulk-item:checked').length;
      if (!selected) {
        e.preventDefault();
        window.alert('حداقل یک فاکتور را انتخاب کنید.');
      }
    });

    updateBulkSelectedCount();
  }

  $(document).on('click', '.fak-copy-btn', function (e) {
    e.preventDefault();

    const $button = $(this);
    const selector = $button.attr('data-target');
    const $input = selector ? $(selector) : $();
    if (!$input.length) return;

    const originalText = $button.text();
    $input.trigger('focus').trigger('select');
    $input[0].setSelectionRange(0, 99999);

    let ok = false;
    try {
      ok = document.execCommand('copy');
    } catch (err) {
      ok = false;
    }

    $button.text(ok ? 'کپی شد!' : 'کپی نشد');
    setTimeout(function () {
      $button.text(originalText);
    }, 1200);
  });

  function closeLinksModal($modal) {
    if (!$modal.length) return;
    $modal.attr('hidden', true).removeClass('is-open');
    $modal.find('.faktorak-delete-confirm').prop('hidden', true);
    $modal.find('.faktorak-delete-trigger').prop('hidden', false);
    if (!$('.faktorak-links-modal.is-open').length) {
      $('body').removeClass('faktorak-modal-open');
    }
  }

  $(document).on('click', '.faktorak-delete-trigger', function (e) {
    e.preventDefault();
    const $footer = $(this).closest('.faktorak-links-modal__footer');
    $(this).prop('hidden', true);
    $footer.find('.faktorak-delete-confirm').prop('hidden', false);
  });

  $(document).on('click', '.faktorak-delete-cancel', function (e) {
    e.preventDefault();
    const $footer = $(this).closest('.faktorak-links-modal__footer');
    $footer.find('.faktorak-delete-confirm').prop('hidden', true);
    $footer.find('.faktorak-delete-trigger').prop('hidden', false);
  });

  $('.faktorak-links-modal[data-auto-open="1"]').each(function () {
    const $modal = $(this);
    $modal.removeAttr('hidden').addClass('is-open');
    $('body').addClass('faktorak-modal-open');
    $modal.find('.faktorak-modal-close').trigger('focus');
  });

  $(document).on('click', '.faktorak-open-links-modal', function (e) {
    e.preventDefault();
    const selector = $(this).attr('data-modal-target');
    const $modal = selector ? $(selector) : $();
    if (!$modal.length) return;
    $modal.removeAttr('hidden').addClass('is-open');
    $('body').addClass('faktorak-modal-open');
  });

  $(document).on('click', '.faktorak-modal-close', function (e) {
    e.preventDefault();
    closeLinksModal($(this).closest('.faktorak-links-modal'));
  });

  $(document).on('click', '.faktorak-links-modal', function (e) {
    if (e.target === this) {
      closeLinksModal($(this));
    }
  });

  $(document).on('keydown', function (e) {
    if (e.key === 'Escape') {
      $('.faktorak-links-modal.is-open').each(function () {
        closeLinksModal($(this));
      });
    }
  });

  // دکمه «کپی شماره کارت» در تب پشتیبانی
  $(document).on('click', '[data-faktorak-copy]', function () {
    const button = this;
    const value = button.getAttribute('data-faktorak-copy') || '';
    const original = button.textContent;

    function done() {
      button.textContent = 'کپی شد';
      setTimeout(function () {
        button.textContent = original;
      }, 1600);
    }

    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(value).then(done);
    } else {
      const input = document.createElement('input');
      input.value = value;
      document.body.appendChild(input);
      input.select();
      document.execCommand('copy');
      document.body.removeChild(input);
      done();
    }
  });
});

jQuery(function ($) {
  if (window.innerWidth <= 782) {
    const activeTab = document.querySelector('.faktorak-admin-page .fak-tabs-nav a.active');
    if (activeTab && typeof activeTab.scrollIntoView === 'function') {
      activeTab.scrollIntoView({ inline: 'center', block: 'nearest' });
    }
  }
});
