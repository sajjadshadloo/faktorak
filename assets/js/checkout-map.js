/* global L */
/**
 * نقشهٔ انتخاب لوکیشن در صفحهٔ تسویه‌حساب.
 *
 * نکات مهم پیاده‌سازی:
 * - ووکامرس هنگام تغییر روش ارسال بخشی از فرم را دوباره رندر می‌کند (updated_checkout).
 *   بنابراین فقط به DOMContentLoaded تکیه نمی‌کنیم و بعد از هر رندر دوباره init می‌شود.
 * - لیفلت اگر در کانتینر مخفی یا تازه‌رندرشده ساخته شود تایل‌ها را ناقص می‌کشد؛
 *   invalidateSize() این را جبران می‌کند (علت اصلی گزارش «نقشه لود نمی‌شود»).
 * - لوکیشن فقط با کلیک روی دکمهٔ «ثبت» نهایی می‌شود، نه با هر کلیک روی نقشه.
 * - بعد از ثبت، آدرس تقریبی فقط «نمایش» داده می‌شود و فیلدهای فرم دست‌نخورده
 *   می‌مانند؛ این یک تأییدیه برای مشتری است تا اشتباه بودن نقطه را ببیند.
 */
(function () {
  'use strict';

  var cfg = window.faktorakCheckoutMap || {};
  var i18n = cfg.i18n || {};

  // وضعیت نقشهٔ فعال. با هر رندر دوباره از صفر ساخته می‌شود.
  var state = null;

  function t(key, fallback) {
    return typeof i18n[key] === 'string' && i18n[key] !== '' ? i18n[key] : fallback;
  }

  /** مختصات را به رشتهٔ «lat,lng» با دقت ۶ رقم اعشار (حدود ۱۰ سانتی‌متر) تبدیل می‌کند. */
  function formatLatLng(latlng) {
    return latlng.lat.toFixed(6) + ',' + latlng.lng.toFixed(6);
  }

  /** رشتهٔ ذخیره‌شده را به latlng برمی‌گرداند؛ در صورت نامعتبر بودن null. */
  function parseLatLng(value) {
    if (typeof value !== 'string' || value === '') return null;

    var parts = value.split(',');
    if (parts.length !== 2) return null;

    var lat = parseFloat(parts[0]);
    var lng = parseFloat(parts[1]);
    if (isNaN(lat) || isNaN(lng)) return null;
    if (lat < -90 || lat > 90 || lng < -180 || lng > 180) return null;

    return { lat: lat, lng: lng };
  }

  function setStatus(el, message, kind) {
    if (!el) return;
    el.textContent = message;
    el.className = 'fb-map-status is-' + kind;
  }

  /** کادر آدرس تقریبی را نمایش می‌دهد یا پنهان می‌کند. */
  function setAddress(text) {
    if (!state || !state.addressEl) return;

    if (!text) {
      state.addressEl.textContent = '';
      state.addressEl.hidden = true;
      return;
    }

    state.addressEl.textContent = text;
    state.addressEl.hidden = false;
  }

  /** فرم کلاسیک تسویه‌حساب ووکامرس را پیدا می‌کند. */
  function getCheckoutForm() {
    return document.querySelector('form.checkout, form.woocommerce-checkout');
  }

  /**
   * تضمین می‌کند یک فیلد مختصات داخل خود فرم Checkout وجود داشته باشد.
   *
   * در حالت شورت‌کد، ویجت نقشه ممکن است در المنتور کنار فرم (نه داخل آن)
   * رندر شود. در آن حالت یک فیلد همگام‌شده داخل فرم می‌سازیم تا مختصات همراه
   * درخواست ثبت سفارش ارسال شود.
   */
  function ensureCheckoutFormInput(sourceInput) {
    var form = getCheckoutForm();
    if (!form) return null;

    if (sourceInput && form.contains(sourceInput)) {
      return sourceInput;
    }

    var formInput = form.querySelector(
      'input[name="checkout_latlng"][data-faktorak-checkout-input="1"]'
    );

    if (!formInput) {
      formInput = document.createElement('input');
      formInput.type = 'hidden';
      formInput.name = 'checkout_latlng';
      formInput.setAttribute('data-faktorak-checkout-input', '1');
      form.appendChild(formInput);
    }

    if (sourceInput && sourceInput.value && !formInput.value) {
      formInput.value = sourceInput.value;
    }

    return formInput;
  }

  /** مقدار مختصات را هم در نقشه و هم در فیلد داخل فرم Checkout می‌نویسد. */
  function setLocationValue(value) {
    if (!state) return;

    if (state.input) {
      state.input.value = value;
    }

    state.formInput = ensureCheckoutFormInput(state.input) || state.formInput;
    if (state.formInput && state.formInput !== state.input) {
      state.formInput.value = value;
    }
  }

  /** آخرین مقدار نقشه را پیش از ارسال/بازرندر به فرم Checkout منتقل می‌کند. */
  function syncLocationToCheckoutForm() {
    var sourceInput = state && state.input
      ? state.input
      : document.getElementById('checkout_latlng');
    if (!sourceInput) return;

    var formInput = ensureCheckoutFormInput(sourceInput);

    if (formInput && sourceInput && formInput !== sourceInput) {
      formInput.value = sourceInput.value;
    }

    if (state) {
      state.formInput = formInput || state.formInput;
    }
  }

  /**
   * آدرس تقریبی نقطهٔ ثبت‌شده را از Nominatim می‌گیرد و نمایش می‌دهد.
   *
   * صرفاً نمایشی است: هیچ فیلدی از فرم پر یا تغییر داده نمی‌شود. اگر سرویس
   * در دسترس نبود بی‌سروصدا رد می‌شود، چون ثبت لوکیشن به آن وابسته نیست.
   */
  function showApproximateAddress(latlng) {
    if (!state || !state.addressEl) return;

    // هر درخواست یک شناسه می‌گیرد تا پاسخ کُند مربوط به نقطهٔ قبلی نادیده گرفته شود.
    var requestId = ++state.geocodeSeq;

    setAddress(t('addressLoading', 'در حال دریافت آدرس تقریبی...'));

    reverseName(latlng).then(function (name) {
      if (!state || requestId !== state.geocodeSeq) return;
      setAddress(name ? t('addressPrefix', 'آدرس تقریبی: ') + name : '');
    });
  }

  /**
   * نام آدرس یک نقطه را از Nominatim می‌گیرد. همیشه Promise برمی‌گرداند؛
   * اگر سرویس در دسترس نباشد، رشتهٔ خالی می‌دهد و ثبت لوکیشن به آن وابسته نیست.
   */
  function reverseName(latlng) {
    if (!state || !window.fetch || !L.Control || !L.Control.Geocoder || !L.Control.Geocoder.nominatim) {
      return Promise.resolve('');
    }

    var geocoder = state.reverseGeocoder;
    if (!geocoder) {
      // reverse() پارامترهایش را از reverseQueryParams می‌خواند، نه
      // geocodingQueryParams؛ بدون این، آدرس انگلیسی برمی‌گردد.
      geocoder = L.Control.Geocoder.nominatim({
        reverseQueryParams: { 'accept-language': 'fa' },
      });
      state.reverseGeocoder = geocoder;
    }

    // در نسخهٔ ۳ افزونهٔ geocoder، reverse() یک Promise برمی‌گرداند (نه callback).
    // آرگومان دوم مقیاس CRS است و خود افزونه آن را به zoom تبدیل می‌کند.
    var scale = state.map.options.crs.scale(18);
    var result;

    try {
      result = geocoder.reverse(latlng, scale);
    } catch (err) {
      return Promise.resolve('');
    }

    if (!result || typeof result.then !== 'function') {
      return Promise.resolve('');
    }

    return result
      .then(function (results) {
        return results && results[0] && results[0].name ? results[0].name : '';
      })
      .catch(function () {
        return '';
      });
  }

  /** فیلدهای آدرس فرم: آدرس صورتحساب و، اگر ارسال جداست، آدرس ارسال. */
  function getAddressFields() {
    var form = getCheckoutForm();
    if (!form) return [];

    var fields = [];
    var billing = form.querySelector('#billing_address_1');
    if (billing) fields.push(billing);

    var shipping = form.querySelector('#shipping_address_1');
    var shipToDiff = form.querySelector('#ship-to-different-address-checkbox');
    if (shipping && (!shipToDiff || shipToDiff.checked)) fields.push(shipping);

    return fields;
  }

  /**
   * آدرس نقطهٔ ثبت‌شده را در فیلد آدرس می‌نویسد. فقط با کلیک کاربر اجرا می‌شود.
   * اگر کاربر در این میان نقطهٔ دیگری انتخاب کند، پاسخ قدیمی نوشته نمی‌شود.
   */
  function fillAddressFromMap() {
    if (!state || !state.input) return;

    var latlng = parseLatLng(state.input.value);
    if (!latlng) return;

    var fields = getAddressFields();
    if (!fields.length) {
      setStatus(state.statusEl, t('noField', 'فیلد آدرس در این صفحه پیدا نشد.'), 'pending');
      return;
    }

    var seq = state.geocodeSeq;
    setStatus(state.statusEl, t('filling', 'در حال گرفتن آدرس از نقشه...'), 'pending');

    reverseName(latlng).then(function (name) {
      if (!state || seq !== state.geocodeSeq) return;

      if (!name) {
        setStatus(state.statusEl, t('fillEmpty', 'برای این نقطه آدرسی پیدا نشد. آدرس را دستی بنویسید.'), 'pending');
        return;
      }

      fields.forEach(function (el) {
        el.value = name;
        el.dispatchEvent(new Event('change', { bubbles: true }));
      });
      setStatus(state.statusEl, t('fillDone', 'آدرس در فیلد آدرس نوشته شد. پلاک و واحد را خودتان اضافه کنید.'), 'confirmed');
    });
  }

  /**
   * انتخاب موقت کاربر (هنوز ثبت نشده). دکمهٔ ثبت را فعال می‌کند.
   */
  function selectLocation(latlng) {
    if (!state) return;

    if (state.marker) {
      state.marker.setLatLng(latlng);
    } else {
      state.marker = L.marker(latlng, { draggable: true }).addTo(state.map);
      state.marker.on('dragend', function () {
        selectLocation(state.marker.getLatLng());
      });
    }

    state.pending = latlng;

    if (state.confirmBtn) {
      state.confirmBtn.disabled = false;
    }
    if (state.fillBtn) {
      state.fillBtn.disabled = true;
    }

    // انتخاب جدید یعنی ثبت قبلی دیگر معتبر نیست.
    setLocationValue('');
    // آدرسِ نقطهٔ قبلی نباید کنار انتخاب جدید بماند.
    state.geocodeSeq++;
    setAddress('');
    setStatus(state.statusEl, t('selected', 'مکان انتخاب شد. برای نهایی کردن، دکمهٔ ثبت را بزنید.'), 'pending');
  }

  /**
   * ثبت نهایی: مقدار در اینپوت مخفی نوشته می‌شود تا همراه فرم ارسال شود.
   *
   * @param {boolean} [skipGeocode] برای بازیابی مقدار ذخیره‌شده هنگام لود صفحه.
   */
  function confirmLocation(skipGeocode) {
    if (!state || !state.pending || (!state.input && !state.formInput)) return;

    setLocationValue(formatLatLng(state.pending));

    if (state.confirmBtn) {
      state.confirmBtn.disabled = true;
    }
    if (state.fillBtn) {
      state.fillBtn.disabled = false;
    }
    setStatus(state.statusEl, t('confirmed', 'مکان شما ثبت شد ✓'), 'confirmed');

    if (!skipGeocode) {
      showApproximateAddress(state.pending);
    }
  }

  /**
   * ساخت نقشه روی کانتینر. اگر قبلاً روی همین المنت ساخته شده باشد، فقط اندازه را تازه می‌کند.
   */
  function initMap() {
    var container = document.getElementById('fb-map');
    if (!container) return;

    // همان کانتینر قبلی است و نقشه هنوز زنده است → فقط رفع مشکل اندازه.
    if (state && state.container === container && state.map) {
      syncLocationToCheckoutForm();
      state.map.invalidateSize();
      return;
    }

    // کانتینر عوض شده (رندر دوبارهٔ ووکامرس) → نقشهٔ قدیمی را آزاد کن.
    if (state && state.map) {
      state.map.remove();
      state = null;
    }

    if (typeof L === 'undefined') return;

    var input = document.getElementById('checkout_latlng');
    var formInput = ensureCheckoutFormInput(input);
    var defaultCenter = [
      typeof cfg.defaultLat === 'number' ? cfg.defaultLat : 35.6892,
      typeof cfg.defaultLng === 'number' ? cfg.defaultLng : 51.389,
    ];
    var defaultZoom = typeof cfg.defaultZoom === 'number' ? cfg.defaultZoom : 13;

    var map = L.map(container).setView(defaultCenter, defaultZoom);

    L.tileLayer(cfg.tileUrl || 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: cfg.tileAttribution || '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);

    state = {
      container: container,
      map: map,
      marker: null,
      pending: null,
      input: input,
      formInput: formInput,
      statusEl: document.getElementById('fb-map-status'),
      confirmBtn: document.getElementById('fb-map-confirm'),
      fillBtn: document.getElementById('fb-map-fill-address'),
      addressEl: document.getElementById('fb-map-address'),
      reverseGeocoder: null,
      geocodeSeq: 0,
    };

    map.on('click', function (e) {
      selectLocation(e.latlng);
    });

    if (state.confirmBtn) {
      state.confirmBtn.disabled = true;
      state.confirmBtn.addEventListener('click', function (e) {
        e.preventDefault();
        confirmLocation();
      });
    }

    if (state.fillBtn) {
      state.fillBtn.disabled = true;
      state.fillBtn.addEventListener('click', function (e) {
        e.preventDefault();
        fillAddressFromMap();
      });
    }

    // جستجوی آدرس
    if (L.Control && L.Control.Geocoder) {
      L.Control.geocoder({
        collapsed: false,
        defaultMarkGeocode: false,
        placeholder: t('searchPlaceholder', 'جستجو شهر یا آدرس...'),
        errorMessage: t('searchError', 'هیچ نتیجه‌ای پیدا نشد'),
        geocoder: L.Control.Geocoder.nominatim({
          geocodingQueryParams: { 'accept-language': 'fa', countrycodes: 'ir' },
        }),
      })
        .on('markgeocode', function (e) {
          map.setView(e.geocode.center, 16);
          selectLocation(e.geocode.center);
        })
        .addTo(map);
    }

    // مکان فعلی کاربر
    if (L.control && L.control.locate) {
      L.control
        .locate({
          position: 'topleft',
          flyTo: true,
          keepCurrentZoomLevel: false,
          strings: { title: t('locateTitle', 'مکان فعلی من') },
        })
        .addTo(map);
    }

    // اگر قبلاً لوکیشنی ثبت شده بود، بازیابی‌اش کن تا با رفرش یا خطای فرم پاک نشود.
    var savedValue = input && input.value
      ? input.value
      : (formInput ? formInput.value : '');
    var saved = parseLatLng(savedValue);
    if (saved) {
      map.setView(saved, 16);
      selectLocation(saved);
      // بدون درخواست شبکه: مقدار از قبل ثبت شده و نیازی به تأیید دوباره نیست.
      confirmLocation(true);
    }

    // کانتینر ممکن است هنوز در حال چیدمان باشد؛ بعد از رندر اندازه را تازه کن.
    requestAnimationFrame(function () {
      map.invalidateSize();
    });
    map.whenReady(function () {
      setTimeout(function () {
        map.invalidateSize();
      }, 200);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMap);
  } else {
    initMap();
  }

  // ووکامرس بعد از هر آپدیت AJAX چک‌اوت این رویداد را می‌زند.
  if (window.jQuery) {
    window.jQuery(document.body).on('updated_checkout', function () {
      initMap();
      syncLocationToCheckoutForm();
    });
  }

  // پیش از اینکه ووکامرس داده‌های فرم را سریال کند، مقدار شورت‌کد بیرونی را
  // داخل فرم قرار می‌دهیم. capture باعث می‌شود این کار قبل از هندلر ووکامرس انجام شود.
  document.addEventListener('submit', function (event) {
    if (
      event.target &&
      event.target.matches &&
      event.target.matches('form.checkout, form.woocommerce-checkout')
    ) {
      syncLocationToCheckoutForm();
    }
  }, true);

  // اگر نقشه در ابتدا مخفی بوده (مثلاً داخل آکاردئون)، با تغییر اندازهٔ پنجره درست شود.
  window.addEventListener('resize', function () {
    if (state && state.map) {
      state.map.invalidateSize();
    }
  });
})();
