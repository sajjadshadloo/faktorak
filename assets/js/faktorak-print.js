(function () {
  function init() {
    document.querySelectorAll('[data-faktorak-print]').forEach(function (el) {
      el.addEventListener('click', function (e) {
        e.preventDefault();
        window.print();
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
