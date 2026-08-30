(function () {
  // فالبک برای مرورگرهایی که Clipboard API ندارند یا اجازه‌اش را نمی‌دهند.
  function legacyCopy(text, onDone, onFail) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.top = '-1000px';
    document.body.appendChild(ta);
    ta.select();
    var okCopy = false;
    try { okCopy = document.execCommand('copy'); } catch (err) { okCopy = false; }
    document.body.removeChild(ta);
    if (okCopy) { onDone(); } else { onFail(); }
  }

  function init() {
    document.querySelectorAll('[data-faktorak-print]').forEach(function (el) {
      el.addEventListener('click', function (e) {
        e.preventDefault();
        window.print();
      });
    });

    document.querySelectorAll('[data-faktorak-copy]').forEach(function (el) {
      el.addEventListener('click', function (e) {
        e.preventDefault();
        var url = el.getAttribute('data-faktorak-copy') || '';
        if (!url) { return; }

        var label = el.getAttribute('data-faktorak-copy-label');
        if (label === null) {
          label = el.textContent;
          el.setAttribute('data-faktorak-copy-label', label);
        }

        var restore = function () {
          setTimeout(function () { el.textContent = label; }, 2000);
        };

        // بازخورد باید راست باشد: فقط وقتی «کپی شد» را نشان بده که واقعاً کپی شده.
        var onDone = function () {
          el.textContent = el.getAttribute('data-faktorak-copy-done') || label;
          restore();
        };
        var onFail = function () {
          el.textContent = el.getAttribute('data-faktorak-copy-fail') || label;
          restore();
          window.prompt('لینک پرداخت:', url);
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(url).then(onDone, function () { legacyCopy(url, onDone, onFail); });
        } else {
          legacyCopy(url, onDone, onFail);
        }
      });
    });

    if (document.body && document.body.getAttribute('data-faktorak-auto-print') === '1') {
      if (document.readyState === 'complete') {
        setTimeout(function () { window.print(); }, 500);
      } else {
        window.addEventListener('load', function () {
          setTimeout(function () { window.print(); }, 500);
        });
      }
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
