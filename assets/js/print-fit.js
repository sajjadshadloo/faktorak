/**
 * فاکتورک: چاپ رسید حرارتی روی برچسب با اندازهٔ ثابت.
 *
 * - رسید کوتاه: اگر کمی بلندتر از برچسب باشد، فقط کمی کوچک می‌شود تا در یک برگه جا شود.
 * - رسید بلند: به‌جای ریز کردن متن، اقلام بین چند برگه تقسیم می‌شود. هر برگه عنوان
 *   «ادامه» و شمارهٔ برگه دارد و جمع‌ها فقط پایان آخرین برگه می‌آیند.
 *
 * تنظیمات از window.faktorakPrintFit می‌آید:
 *   selector — انتخابگر هر رسید (.fak-thermal-receipt)
 *   widthMm  — عرض رسید به میلی‌متر
 *   heightMm — ارتفاع کاغذ به میلی‌متر
 *   strings  — متن‌ها: cont (ادامهٔ رسید)، page (برگه %1 از %2)
 */
(function () {
  'use strict';

  var cfg = window.faktorakPrintFit;
  if (!cfg || !cfg.selector) return;

  var PX_PER_MM = 96 / 25.4;
  var pageHeight = cfg.heightMm * PX_PER_MM;
  // تا این مقدار کوچک کردن را قبول داریم؛ کوچک‌تر از آن، تقسیم می‌کنیم.
  var MIN_SCALE = 0.9;
  var strings = cfg.strings || {};

  function setWidth(el, widthMm) {
    el.style.setProperty('width', widthMm + 'mm', 'important');
    el.style.setProperty('max-width', widthMm + 'mm', 'important');
  }

  function num(n) {
    return Number(n).toLocaleString('fa-IR', { useGrouping: false });
  }

  function outerH(el) {
    var cs = getComputedStyle(el);
    return el.getBoundingClientRect().height + parseFloat(cs.marginTop) + parseFloat(cs.marginBottom);
  }

  /** فضای قابل‌استفادهٔ داخل یک برگه (بدون حاشیهٔ داخلی خود رسید). */
  function innerHeight(el) {
    var cs = getComputedStyle(el);
    return pageHeight - parseFloat(cs.paddingTop) - parseFloat(cs.paddingBottom) - 2;
  }

  /** کوچک کردن ملایم تا رسید دقیقاً در ارتفاع کاغذ جا شود. */
  function fitOne(el) {
    el.style.zoom = '';
    setWidth(el, cfg.widthMm);

    var max = pageHeight - 2;
    var h = el.getBoundingClientRect().height;
    if (h <= max) return;

    var scale = max / h;
    // چند بار تکرار می‌کنیم، چون با کوچک شدن متن خطوط کمتری می‌شکنند.
    for (var i = 0; i < 4; i++) {
      el.style.zoom = scale;
      // عرض را به نسبت زوم بزرگ می‌کنیم تا عرض تصویری رسید همان cfg.widthMm بماند.
      setWidth(el, cfg.widthMm / scale);
      h = el.getBoundingClientRect().height;
      if (h <= max) break;
      scale = scale * max / h;
    }
  }

  function fitAll() {
    var nodes = document.querySelectorAll(cfg.selector);
    for (var i = 0; i < nodes.length; i++) fitOne(nodes[i]);
  }

  /** ردیف‌های جدول اقلام را بین چند برگه پخش می‌کند. اگر لازم نباشد، false برمی‌گرداند. */
  function splitReceipt(el) {
    if (el.getAttribute('data-fak-split')) return false;
    el.setAttribute('data-fak-split', '1');

    var header = el.querySelector('.fak-thermal-header');
    var buyer = el.querySelector('.fak-thermal-buyer');
    var table = el.querySelector('.fak-thermal-items');
    if (!header || !buyer || !table) return false;

    setWidth(el, cfg.widthMm);
    el.style.zoom = '';

    // اگر با کوچک کردن ملایم جا می‌شود، تقسیم نمی‌کنیم.
    var total = el.getBoundingClientRect().height;
    if (total * MIN_SCALE <= pageHeight - 2) return false;

    var rows = Array.prototype.slice.call(table.querySelectorAll('tbody tr'));
    if (rows.length < 2) return false;

    var thead = table.querySelector('thead');
    var rowH = rows.map(function (r) { return r.getBoundingClientRect().height; });
    var theadH = thead ? thead.getBoundingClientRect().height : 0;
    var tail = [];
    for (var n = table.nextElementSibling; n; n = n.nextElementSibling) tail.push(n);
    var tailH = tail.reduce(function (sum, t) { return sum + outerH(t); }, 0);

    // ارتفاع نوار «ادامه» و شمارهٔ برگه را با نمونهٔ واقعی می‌سنجیم.
    var contProbe = makeCont(1, 2, header);
    el.insertBefore(contProbe, table);
    var contH = outerH(contProbe);
    el.removeChild(contProbe);
    var pageNoProbe = makePageNo(1, 2);
    el.appendChild(pageNoProbe);
    var pageNoH = outerH(pageNoProbe);
    el.removeChild(pageNoProbe);

    var avail = innerHeight(el) - pageNoH;
    var pages = [];
    var cur = { rows: [], tail: false };
    var used = outerH(header) + outerH(buyer) + theadH + 6;

    rows.forEach(function (row, i) {
      if (used + rowH[i] > avail && cur.rows.length) {
        pages.push(cur);
        cur = { rows: [], tail: false };
        used = contH + theadH + 6;
      }
      cur.rows.push(i);
      used += rowH[i];
    });
    if (used + tailH > avail) {
      // جمع‌ها در این برگه جا نمی‌شوند؛ برگهٔ جدا (فقط با نوار ادامه).
      pages.push(cur);
      cur = { rows: [], tail: true, onlyTail: true };
    } else {
      cur.tail = true;
    }
    pages.push(cur);

    if (pages.length < 2) return false;

    var pristine = el.cloneNode(true);
    var count = pages.length;
    var parent = el.parentNode;

    pages.forEach(function (page, k) {
      var node = pristine.cloneNode(true);
      buildPage(node, page, k, count);
      parent.insertBefore(node, el);
    });
    parent.removeChild(el);

    return true;
  }

  /** یک برگه را از روی نسخهٔ کامل رسید می‌سازد: فقط ردیف‌های همین برگه و بخش‌های لازم می‌مانند. */
  function buildPage(node, page, k, count) {
    var header = node.querySelector('.fak-thermal-header');
    var buyer = node.querySelector('.fak-thermal-buyer');
    var table = node.querySelector('.fak-thermal-items');

    var tail = [];
    for (var t = table.nextElementSibling; t; t = t.nextElementSibling) tail.push(t);

    if (k > 0) {
      // برگه‌های بعدی: به‌جای سربرگ و خریدار، فقط نوار «ادامه».
      node.insertBefore(makeCont(k + 1, count, header), header);
      node.removeChild(header);
      node.removeChild(buyer);
    }

    if (page.onlyTail) {
      node.removeChild(table);
    } else {
      var all = table.querySelectorAll('tbody tr');
      for (var r = all.length - 1; r >= 0; r--) {
        if (page.rows.indexOf(r) === -1) all[r].parentNode.removeChild(all[r]);
      }
    }

    // جمع‌ها و یادداشت‌ها فقط در آخرین برگه می‌آیند.
    if (!page.tail) {
      tail.forEach(function (x) { node.removeChild(x); });
    }

    node.appendChild(makePageNo(k + 1, count));
  }

  function makeCont(n, total, header) {
    var meta = header ? header.querySelector('.fak-thermal-meta') : null;
    var shop = header ? header.querySelector('.fak-thermal-shop') : null;
    var div = document.createElement('div');
    div.className = 'fak-thermal-cont';
    var title = (strings.cont || 'ادامهٔ رسید') + (shop ? ' — ' + shop.textContent.trim() : '');
    div.textContent = title;
    if (meta) {
      var small = document.createElement('div');
      small.className = 'fak-thermal-cont-meta';
      small.textContent = meta.textContent.replace(/\s+/g, ' ').trim();
      div.appendChild(small);
    }
    return div;
  }

  function makePageNo(n, total) {
    var div = document.createElement('div');
    div.className = 'fak-thermal-pageno';
    div.textContent = (strings.page || 'برگه %1 از %2').replace('%1', num(n)).replace('%2', num(total));
    return div;
  }

  function run() {
    var nodes = Array.prototype.slice.call(document.querySelectorAll(cfg.selector));
    nodes.forEach(splitReceipt);
    fitAll();
  }

  var loaded = new Promise(function (resolve) {
    if (document.readyState === 'complete') resolve();
    else window.addEventListener('load', resolve);
  });
  var fonts = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();

  // تقسیم باید بعد از لود شدن فونت انجام شود تا ارتفاع‌ها دقیق باشند.
  Promise.all([loaded, fonts]).then(run);
  window.addEventListener('beforeprint', fitAll);
})();
