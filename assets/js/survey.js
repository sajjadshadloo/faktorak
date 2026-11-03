/* Faktorak settings survey: sends only after the admin clicks "ارسال ناشناس". */
(function () {
  'use strict';
  var cfg = window.faktorakSurvey;
  var card = document.getElementById('fak-survey');
  if (!cfg || !card) { return; }

  var modal = card.querySelector('.fak-survey__modal');
  var dialog = modal.querySelector('.fak-survey__dialog');
  var form = modal.querySelector('.fak-survey__form');
  var msg = modal.querySelector('.fak-survey__msg');
  var submitBtn = form.querySelector('button[type="submit"]');
  var opener = null;

  // The modal lives under <body> so no admin wrapper can clip or stack over it.
  document.body.appendChild(modal);

  function post(action, data) {
    var body = new URLSearchParams();
    body.append('action', action);
    body.append('nonce', cfg.nonce);
    Object.keys(data || {}).forEach(function (k) {
      var v = data[k];
      if (Array.isArray(v)) { v.forEach(function (i) { body.append(k + '[]', i); }); } else { body.append(k, v); }
    });
    return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
      .then(function (r) { return r.json(); });
  }

  function say(text, kind) {
    msg.hidden = false;
    msg.textContent = text;
    msg.className = 'fak-survey__msg ' + (kind ? 'is-' + kind : '');
  }

  function openModal(trigger) {
    opener = trigger || null;
    modal.hidden = false;
    document.body.classList.add('fak-survey-lock');
    dialog.scrollTop = 0;
    dialog.focus({ preventScroll: true });
  }

  function closeModal() {
    modal.hidden = true;
    document.body.classList.remove('fak-survey-lock');
    if (card.hidden) { return; }
    if (opener && document.contains(opener)) { opener.focus(); }
  }

  Array.prototype.forEach.call(card.querySelectorAll('[data-fak-survey-open]'), function (btn) {
    btn.addEventListener('click', function () { openModal(btn); });
  });

  Array.prototype.forEach.call(modal.querySelectorAll('[data-fak-survey-close]'), function (btn) {
    btn.addEventListener('click', closeModal);
  });

  document.addEventListener('keydown', function (e) {
    if (modal.hidden) { return; }
    if (e.key === 'Escape') { e.preventDefault(); closeModal(); return; }
    if (e.key !== 'Tab') { return; }
    // Keep Tab inside the dialog.
    var items = dialog.querySelectorAll('button, input, textarea, [href]');
    var focusable = Array.prototype.filter.call(items, function (el) { return !el.disabled && el.offsetParent !== null; });
    if (!focusable.length) { return; }
    var first = focusable[0];
    var last = focusable[focusable.length - 1];
    if (e.shiftKey && (document.activeElement === first || document.activeElement === dialog)) {
      e.preventDefault(); last.focus();
    } else if (!e.shiftKey && document.activeElement === last) {
      e.preventDefault(); first.focus();
    }
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var reason = form.querySelector('input[name="reason"]:checked');
    if (!reason) { say(cfg.pickOne, 'error'); return; }
    var features = Array.prototype.map.call(form.querySelectorAll('input[name="feature[]"]:checked'), function (i) { return i.value; });
    if (features.length < cfg.minFeatures) { say(cfg.pickTwo, 'error'); return; }
    submitBtn.disabled = true;
    post('faktorak_survey_submit', { reason: reason.value, feature: features, note: form.elements.note.value })
      .then(function (res) {
        if (res && res.success) {
          modal.classList.add('is-done');
          card.hidden = true;
          say(cfg.thanks, 'ok');
        } else {
          submitBtn.disabled = false;
          say((res && res.data && res.data.message) || cfg.failed, 'error');
        }
      })
      .catch(function () { submitBtn.disabled = false; say(cfg.failed, 'error'); });
  });

  // The "×" on the bar hides the card and snoozes it; "بعداً" in the dialog only closes the dialog.
  Array.prototype.forEach.call(card.querySelectorAll('[data-fak-survey-dismiss]'), function (btn) {
    btn.addEventListener('click', function () {
      card.hidden = true;
      post('faktorak_survey_dismiss', {}).catch(function () {});
    });
  });
})();
