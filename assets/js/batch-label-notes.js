(function () {
  'use strict';

  var config = window.faktorakBatchLabelNotes || {};
  var timers = new WeakMap();
  var queues = new WeakMap();

  function setStatus(field, text, state) {
    var editor = field.closest('.faktorak-batch-note-editor');
    var status = editor ? editor.querySelector('[data-faktorak-label-note-status]') : null;
    if (!status) { return; }
    status.textContent = text;
    status.setAttribute('data-state', state || '');
  }

  function updatePreview(field) {
    var item = field.closest('.faktorak-batch-item');
    var row = item ? item.querySelector('[data-faktorak-label-note-row]') : null;
    var preview = item ? item.querySelector('[data-faktorak-label-note-preview]') : null;
    var value = field.value.trim();
    if (preview) { preview.textContent = value; }
    if (row) { row.hidden = value === ''; }
  }

  function send(field) {
    var value = field.value.trim();
    if (field.getAttribute('data-last-saved') === value) {
      return Promise.resolve();
    }

    setStatus(field, 'در حال ذخیره…', 'saving');
    var body = new URLSearchParams();
    body.set('action', 'faktorak_save_shipping_label_note');
    body.set('nonce', config.nonce || '');
    body.set('order_id', field.getAttribute('data-order-id') || '');
    body.set('note', value);

    return fetch(config.ajaxUrl || '', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString()
    }).then(function (response) {
      if (!response.ok) { throw new Error('request_failed'); }
      return response.json();
    }).then(function (result) {
      if (!result || !result.success) { throw new Error('save_failed'); }
      field.setAttribute('data-last-saved', value);
      setStatus(field, 'ذخیره شد', 'saved');
    }).catch(function (error) {
      setStatus(field, 'ذخیره نشد', 'error');
      throw error;
    });
  }

  function queueSave(field) {
    var previous = queues.get(field) || Promise.resolve();
    var next = previous.catch(function () {}).then(function () { return send(field); });
    queues.set(field, next);
    return next;
  }

  function init() {
    var fields = Array.prototype.slice.call(document.querySelectorAll('[data-faktorak-label-note]'));
    fields.forEach(function (field) {
      field.setAttribute('data-last-saved', field.value.trim());
      updatePreview(field);
      field.addEventListener('input', function () {
        updatePreview(field);
        setStatus(field, 'ذخیره نشده', 'dirty');
        var timer = timers.get(field);
        if (timer) { window.clearTimeout(timer); }
        timers.set(field, window.setTimeout(function () { queueSave(field).catch(function () {}); }, 650));
      });
      field.addEventListener('blur', function () {
        var timer = timers.get(field);
        if (timer) { window.clearTimeout(timer); }
        queueSave(field).catch(function () {});
      });
    });

    var printButton = document.querySelector('[data-faktorak-batch-label-print]');
    if (!printButton) { return; }
    printButton.addEventListener('click', function () {
      printButton.disabled = true;
      var original = printButton.textContent;
      printButton.textContent = 'ذخیره و آماده‌سازی…';
      fields.forEach(function (field) {
        var timer = timers.get(field);
        if (timer) { window.clearTimeout(timer); }
      });
      Promise.all(fields.map(queueSave)).then(function () {
        printButton.textContent = original;
        printButton.disabled = false;
        window.print();
      }).catch(function () {
        printButton.textContent = original;
        printButton.disabled = false;
        window.alert('ذخیره توضیحات یک یا چند برچسب انجام نشد. دوباره تلاش کنید.');
      });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
