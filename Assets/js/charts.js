/**
 * Small SVG charts for the Dashboard and reports (no external library, works offline):
 *   donut    ring chart; hovering a slice shows a tooltip with label, quantity, amount and percentage
 *   hbars    horizontal bars (Dashboard top 5 menu items)
 *   columns  vertical bars (Sales by Day / Month / Year, y = gross sales); scrolls sideways when crowded
 *
 * Usage: <div class="rc" data-chart="donut" data-config='{...json...}'></div>
 * (PHP builds the data-* attributes with chart_attrs(), see includes/report_helpers.php)
 */
(function () {
  'use strict';

  var COLORS = ['#5c7465', '#d4a94f', '#c4795c', '#5b8fa8', '#8a6a99', '#b9a67a', '#8f9b4f', '#c46a7e', '#3f6f78', '#a8895a'];
  var NS = 'http://www.w3.org/2000/svg';

  function el(tag, attrs, parent) {
    var n = document.createElementNS(NS, tag);
    for (var k in attrs) n.setAttribute(k, attrs[k]);
    if (parent) parent.appendChild(n);
    return n;
  }
  function html(tag, cls, parent, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    if (parent) parent.appendChild(n);
    return n;
  }

  /* ---------- number formatting ---------- */
  function money(v) { return 'RM ' + Number(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  function fmt(type, v) {
    v = Number(v) || 0;
    if (type === 'money') return money(v);
    if (type === 'pct')   return Number(v.toFixed(1)) + '%';
    return v.toLocaleString('en-US');
  }

  /* ---------- tooltip ---------- */
  var tip;
  function getTip() {
    if (!tip) { tip = html('div', 'rc-tip', document.body); tip.setAttribute('role', 'tooltip'); }
    return tip;
  }
  function showTip(item, rows, x, y) {
    var t = getTip();
    t.innerHTML = '';
    html('strong', 'rc-tip-title', t, item.label);
    rows.forEach(function (r) {
      var line = html('div', 'rc-tip-row', t);
      html('span', null, line, r.label);
      html('b', null, line, fmt(r.fmt, item[r.key]));
    });
    t.style.display = 'block';
    moveTip(x, y);
  }
  function moveTip(x, y) {
    var t = getTip(), pad = 14, w = t.offsetWidth, h = t.offsetHeight;
    var left = x + pad, top = y + pad;
    if (left + w > window.innerWidth - 8)  left = x - w - pad;
    if (top + h > window.innerHeight - 8)  top = y - h - pad;
    t.style.left = Math.max(8, left) + window.pageXOffset + 'px';
    t.style.top  = Math.max(8, top) + window.pageYOffset + 'px';
  }
  function hideTip() { if (tip) tip.style.display = 'none'; }

  function bindTip(node, item, rows, onOn, onOff) {
    node.addEventListener('mouseenter', function (e) { showTip(item, rows, e.clientX, e.clientY); if (onOn) onOn(); });
    node.addEventListener('mousemove',  function (e) { moveTip(e.clientX, e.clientY); });
    node.addEventListener('mouseleave', function ()  { hideTip(); if (onOff) onOff(); });
    // Touch screens: tap to show
    node.addEventListener('click', function (e) { showTip(item, rows, e.clientX, e.clientY); e.stopPropagation(); });
  }
  document.addEventListener('click', hideTip);

  function empty(host, msg) { html('p', 'rc-empty', host, msg || 'No data in this period.'); }

  /* ---------- donut ---------- */
  function donut(host, cfg) {
    var items = (cfg.items || []).filter(function (i) { return Number(i[cfg.valueKey]) > 0; });
    if (!items.length) return empty(host);

    var wrap = html('div', 'rc-donut', host);
    var size = 220, r = 78, sw = 38, c = 2 * Math.PI * r;
    var svg = el('svg', { viewBox: '0 0 ' + size + ' ' + size, class: 'rc-donut-svg', role: 'img', 'aria-label': cfg.title || 'Donut chart' }, wrap);
    el('circle', { cx: size / 2, cy: size / 2, r: r, fill: 'none', stroke: '#eee8dc', 'stroke-width': sw }, svg);

    var total = items.reduce(function (s, i) { return s + Number(i[cfg.valueKey]); }, 0);
    var gap = items.length > 1 ? 2 : 0, offset = 0;

    var legend = html('ul', 'rc-legend', wrap);
    items.forEach(function (it, idx) {
      var color = COLORS[idx % COLORS.length];
      var len = Number(it[cfg.valueKey]) / total * c;
      var circle = el('circle', {
        cx: size / 2, cy: size / 2, r: r, fill: 'none', stroke: color, 'stroke-width': sw,
        'stroke-dasharray': Math.max(len - gap, 0.5) + ' ' + (c - Math.max(len - gap, 0.5)),
        'stroke-dashoffset': -offset, transform: 'rotate(-90 ' + size / 2 + ' ' + size / 2 + ')',
        class: 'rc-slice', tabindex: 0
      }, svg);
      offset += len;

      // Legend: name + percentage only; no tooltip here
      var li = html('li', 'rc-legend-row', legend);
      var dot = html('i', null, li); dot.style.background = color;
      html('span', 'rc-legend-name', li, it.label);
      html('b', 'rc-legend-val', li, fmt('pct', it.percent));

      function on()  { circle.classList.add('on');  li.classList.add('on'); }
      function off() { circle.classList.remove('on'); li.classList.remove('on'); }
      bindTip(circle, it, cfg.tip, on, off);                 // tooltip on the ring only
      li.addEventListener('mouseenter', on);                 // legend only highlights its slice
      li.addEventListener('mouseleave', off);
    });

    var ctr = el('text', { x: size / 2, y: size / 2 - 2, 'text-anchor': 'middle', class: 'rc-center-val' }, svg);
    ctr.textContent = fmt(cfg.valueFmt || 'int', total);
    ctr.style.fontSize = ctr.textContent.length > 12 ? '12px' : ctr.textContent.length > 9 ? '14px' : '17px';   // shrink long numbers to fit the hole
    var ctr2 = el('text', { x: size / 2, y: size / 2 + 18, 'text-anchor': 'middle', class: 'rc-center-lbl' }, svg);
    ctr2.textContent = cfg.centerLabel || 'Total';
  }

  /* ---------- horizontal bars ---------- */
  function hbars(host, cfg) {
    var items = cfg.items || [];
    if (!items.length) return empty(host);
    var max = Math.max.apply(null, items.map(function (i) { return Number(i[cfg.valueKey]); })) || 1;

    var list = html('div', 'rc-hbars', host);
    items.forEach(function (it, idx) {
      var row = html('div', 'rc-hbar', list);
      html('span', 'rc-hbar-name', row, it.label);
      var track = html('div', 'rc-hbar-track', row);
      var fill = html('span', 'rc-hbar-fill', track);
      fill.style.width = Math.max(Number(it[cfg.valueKey]) / max * 100, 2) + '%';
      fill.style.background = COLORS[idx % COLORS.length];
      html('b', 'rc-hbar-val', row, fmt(cfg.valueFmt || 'int', it[cfg.valueKey]));
      bindTip(row, it, cfg.tip, function () { row.classList.add('on'); }, function () { row.classList.remove('on'); });
    });
  }

  /* ---------- vertical bars (x = day / month / year, y = gross sales) ---------- */
  function niceMax(v) {
    if (v <= 0) return 10;
    var p = Math.pow(10, Math.floor(Math.log10(v))), n = v / p;
    var nice = n <= 1 ? 1 : n <= 2 ? 2 : n <= 2.5 ? 2.5 : n <= 5 ? 5 : 10;
    return nice * p;
  }

  /**
   * Every item gets its own slot and label. The y-axis is a separate fixed SVG and the bars sit in a
   * scrollable box, so with many items a horizontal scrollbar appears under the chart and the scale stays visible.
   * When printing there is no scrolling: the slots shrink to fit the page width.
   */
  function columns(host, cfg, printing) {
    var items = cfg.items || [];
    if (!items.length) return empty(host, 'No sales in this period.');

    var AXIS_W = 64, H = 300, MIN_SLOT = 38, PAD_R = 10;
    var m = { t: 14, b: 30 }, ih = H - m.t - m.b;
    var avail = Math.max((host.clientWidth || 700) - AXIS_W - PAD_R, 240);
    var slot = printing ? avail / items.length : Math.max(avail / items.length, MIN_SLOT);
    var plotW = slot * items.length, svgW = plotW + PAD_R;
    var max = niceMax(Math.max.apply(null, items.map(function (i) { return Number(i[cfg.valueKey]); })));

    var wrap = html('div', 'rc-colwrap', host);

    // Fixed y-axis: title + tick labels
    var yAxis = el('svg', { width: AXIS_W, height: H, class: 'rc-yaxis', 'aria-hidden': 'true' }, wrap);
    var yt = el('text', { x: 14, y: m.t + ih / 2, 'text-anchor': 'middle', class: 'rc-axis-title', transform: 'rotate(-90 14 ' + (m.t + ih / 2) + ')' }, yAxis);
    yt.textContent = cfg.yTitle || 'Gross sales (RM)';

    // Scrollable plot: grid lines, bars, x labels
    var scroller = html('div', 'rc-scroll', wrap);
    var svg = el('svg', { viewBox: '0 0 ' + svgW + ' ' + H, width: svgW, height: H, class: 'rc-col-svg', role: 'img', 'aria-label': cfg.title || 'Column chart' }, scroller);

    for (var g = 0; g <= 5; g++) {
      var v = max / 5 * g, y = m.t + ih - ih * g / 5;
      el('line', { x1: 0, x2: svgW, y1: y, y2: y, class: g === 0 ? 'rc-axis' : 'rc-grid' }, svg);
      var lab = el('text', { x: AXIS_W - 8, y: y + 4, 'text-anchor': 'end', class: 'rc-tick' }, yAxis);
      lab.textContent = v >= 1000 ? Number((v / 1000).toFixed(1)) + 'k' : Number(v.toFixed(2));
    }

    var bw = Math.min(Math.max(slot * 0.62, 3), 56);
    var every = printing ? Math.ceil(items.length / Math.max(Math.floor(avail / 40), 1)) : 1;   // only thin out labels when printing
    items.forEach(function (it, i) {
      var val = Number(it[cfg.valueKey]), h = max > 0 ? val / max * ih : 0;
      var x = slot * i + (slot - bw) / 2, y = m.t + ih - h;
      var hit = el('rect', { x: slot * i, y: m.t, width: slot, height: ih, fill: 'transparent', class: 'rc-hit' }, svg);
      var bar = el('rect', { x: x, y: y, width: bw, height: Math.max(h, val > 0 ? 1.5 : 0), rx: Math.min(4, bw / 2), class: 'rc-bar' }, svg);
      if (i % every === 0) {
        var t = el('text', { x: x + bw / 2, y: m.t + ih + 16, 'text-anchor': 'middle', class: 'rc-tick' }, svg);
        t.textContent = it.short || it.label;
      }
      bindTip(hit, it, cfg.tip, function () { bar.classList.add('on'); }, function () { bar.classList.remove('on'); });
    });

    html('p', 'rc-xtitle', host, cfg.xTitle || 'Date');
  }

  var TYPES = { donut: donut, hbars: hbars, columns: columns };

  function render(host, printing) {
    var cfg;
    try { cfg = JSON.parse(host.getAttribute('data-config') || '{}'); } catch (e) { return; }
    host.innerHTML = '';
    (TYPES[host.getAttribute('data-chart')] || function () {})(host, cfg, printing);
  }
  function renderColumns(printing) {
    Array.prototype.forEach.call(document.querySelectorAll('[data-chart="columns"]'), function (host) {
      host.classList.toggle('rc-print', !!printing);
      render(host, printing);
    });
  }
  function init() {
    Array.prototype.forEach.call(document.querySelectorAll('[data-chart]'), function (host) { render(host, false); });
    var timer;
    window.addEventListener('resize', function () {   // column slots depend on the width
      clearTimeout(timer);
      timer = setTimeout(function () { renderColumns(false); }, 150);
    });
    window.addEventListener('beforeprint', function () { renderColumns(true); });
    window.addEventListener('afterprint',  function () { renderColumns(false); });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
