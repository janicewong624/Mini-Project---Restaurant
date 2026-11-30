/**
 * 報表用的小型圖表（純 SVG，不需要外部套件，離線也能用）：
 *   donut   圓環圖：滑鼠靠近 / 點擊 → 小框顯示標題、數量、金額、百分比
 *   hbars   橫向長條圖（Dashboard 前五名菜色）
 *   columns 直式長條圖（Sales by Day / Month / Year，y 軸 = gross sales）
 *
 * 用法：<div class="rc" data-chart="donut" data-config='{...json...}'></div>
 * （PHP 端用 chart_attrs() 產生 data-* 屬性，見 includes/report_helpers.php）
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

  /* ---------- 數字格式 ---------- */
  function money(v) { return 'RM ' + Number(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  function fmt(type, v) {
    v = Number(v) || 0;
    if (type === 'money') return money(v);
    if (type === 'pct')   return Number(v.toFixed(1)) + '%';
    return v.toLocaleString('en-US');
  }

  /* ---------- 小框（tooltip） ---------- */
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
    // 手機：點一下顯示
    node.addEventListener('click', function (e) { showTip(item, rows, e.clientX, e.clientY); e.stopPropagation(); });
  }
  document.addEventListener('click', hideTip);

  function empty(host, msg) { html('p', 'rc-empty', host, msg || 'No data in this period.'); }

  /* ---------- 圓環圖 ---------- */
  function donut(host, cfg) {
    var items = (cfg.items || []).filter(function (i) { return Number(i[cfg.valueKey]) > 0; });
    if (!items.length) return empty(host);

    var wrap = html('div', 'rc-donut', host);
    var size = 220, r = 78, sw = 38, c = 2 * Math.PI * r;
    var svg = el('svg', { viewBox: '0 0 ' + size + ' ' + size, class: 'rc-donut-svg', role: 'img', 'aria-label': cfg.title || 'Donut chart' }, wrap);
    el('circle', { cx: size / 2, cy: size / 2, r: r, fill: 'none', stroke: '#eee8dc', 'stroke-width': sw }, svg);

    var total = items.reduce(function (s, i) { return s + Number(i[cfg.valueKey]); }, 0);
    var gap = items.length > 1 ? 2 : 0, offset = 0, slices = [], legendRows = [];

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

      var li = html('li', 'rc-legend-row', legend);
      var sw1 = html('i', null, li); sw1.style.background = color;
      html('span', 'rc-legend-name', li, it.label);
      html('b', 'rc-legend-val', li, fmt(cfg.legendFmt || cfg.valueFmt || 'int', it[cfg.valueKey]) + '  ·  ' + fmt('pct', it.percent));

      function on()  { circle.classList.add('on');  li.classList.add('on'); }
      function off() { circle.classList.remove('on'); li.classList.remove('on'); }
      bindTip(circle, it, cfg.tip, on, off);
      bindTip(li, it, cfg.tip, on, off);
    });

    var ctr = el('text', { x: size / 2, y: size / 2 - 2, 'text-anchor': 'middle', class: 'rc-center-val' }, svg);
    ctr.textContent = fmt(cfg.valueFmt || 'int', total);
    ctr.style.fontSize = ctr.textContent.length > 12 ? '12px' : ctr.textContent.length > 9 ? '14px' : '17px';   // 數字長就縮小，才放得進圓心
    var ctr2 = el('text', { x: size / 2, y: size / 2 + 18, 'text-anchor': 'middle', class: 'rc-center-lbl' }, svg);
    ctr2.textContent = cfg.centerLabel || 'Total';
  }

  /* ---------- 橫向長條圖 ---------- */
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

  /* ---------- 直式長條圖（x = 日期 / 月 / 年，y = gross sales） ---------- */
  function niceMax(v) {
    if (v <= 0) return 10;
    var p = Math.pow(10, Math.floor(Math.log10(v))), n = v / p;
    var nice = n <= 1 ? 1 : n <= 2 ? 2 : n <= 2.5 ? 2.5 : n <= 5 ? 5 : 10;
    return nice * p;
  }
  function columns(host, cfg) {
    var items = cfg.items || [];
    if (!items.length) return empty(host, 'No sales in this period.');

    var W = Math.max(host.clientWidth || 700, 320), H = 320;
    var m = { l: 64, r: 14, t: 14, b: 54 };
    var iw = W - m.l - m.r, ih = H - m.t - m.b;
    var max = niceMax(Math.max.apply(null, items.map(function (i) { return Number(i[cfg.valueKey]); })));
    var svg = el('svg', { viewBox: '0 0 ' + W + ' ' + H, class: 'rc-col-svg', role: 'img', 'aria-label': cfg.title || 'Column chart' }, host);

    // y 軸格線
    for (var g = 0; g <= 5; g++) {
      var v = max / 5 * g, y = m.t + ih - ih * g / 5;
      el('line', { x1: m.l, x2: W - m.r, y1: y, y2: y, class: g === 0 ? 'rc-axis' : 'rc-grid' }, svg);
      var lab = el('text', { x: m.l - 8, y: y + 4, 'text-anchor': 'end', class: 'rc-tick' }, svg);
      lab.textContent = v >= 1000 ? Number((v / 1000).toFixed(1)) + 'k' : Number(v.toFixed(2));
    }
    var yt = el('text', { x: 14, y: m.t + ih / 2, 'text-anchor': 'middle', class: 'rc-axis-title', transform: 'rotate(-90 14 ' + (m.t + ih / 2) + ')' }, svg);
    yt.textContent = cfg.yTitle || 'Gross sales (RM)';

    var slot = iw / items.length, bw = Math.min(Math.max(slot * 0.62, 3), 56);
    var every = Math.ceil(items.length / Math.max(Math.floor(iw / 62), 1));   // x 標籤太擠就隔幾個顯示
    items.forEach(function (it, i) {
      var val = Number(it[cfg.valueKey]), h = max > 0 ? val / max * ih : 0;
      var x = m.l + slot * i + (slot - bw) / 2, y = m.t + ih - h;
      var hit = el('rect', { x: m.l + slot * i, y: m.t, width: slot, height: ih, fill: 'transparent', class: 'rc-hit' }, svg);
      var bar = el('rect', { x: x, y: y, width: bw, height: Math.max(h, val > 0 ? 1.5 : 0), rx: Math.min(4, bw / 2), class: 'rc-bar' }, svg);
      if (i % every === 0) {
        var t = el('text', { x: x + bw / 2, y: m.t + ih + 16, 'text-anchor': 'middle', class: 'rc-tick' }, svg);
        t.textContent = it.short || it.label;
      }
      bindTip(hit, it, cfg.tip, function () { bar.classList.add('on'); }, function () { bar.classList.remove('on'); });
    });
    var xt = el('text', { x: m.l + iw / 2, y: H - 8, 'text-anchor': 'middle', class: 'rc-axis-title' }, svg);
    xt.textContent = cfg.xTitle || 'Date';
  }

  var TYPES = { donut: donut, hbars: hbars, columns: columns };

  function render(host) {
    var cfg;
    try { cfg = JSON.parse(host.getAttribute('data-config') || '{}'); } catch (e) { return; }
    host.innerHTML = '';
    (TYPES[host.getAttribute('data-chart')] || function () {})(host, cfg);
  }
  function init() {
    var hosts = document.querySelectorAll('[data-chart]');
    Array.prototype.forEach.call(hosts, render);
    var timer;
    window.addEventListener('resize', function () {   // 直式長條圖要依寬度重畫
      clearTimeout(timer);
      timer = setTimeout(function () {
        Array.prototype.forEach.call(document.querySelectorAll('[data-chart="columns"]'), render);
      }, 150);
    });
    window.addEventListener('beforeprint', function () {
      Array.prototype.forEach.call(document.querySelectorAll('[data-chart="columns"]'), render);
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
