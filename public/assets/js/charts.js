/* ==========================================================================
   Uptimer — charts.js
   Dependency-free SVG + DOM charts with hover/keyboard layers and table twins.
   - lineChart: single-series response time (area wash, crosshair tooltip)
   - barStrip: uptime history bars with roving pointer/keyboard inspector
   - sparkline, hBars
   ========================================================================== */
(function () {
  'use strict';

  var UT = window.UT;
  var NS = 'http://www.w3.org/2000/svg';

  function svgEl(tag, attrs) {
    var el = document.createElementNS(NS, tag);
    if (attrs) Object.keys(attrs).forEach(function (k) { el.setAttribute(k, attrs[k]); });
    return el;
  }

  function clamp(v, lo, hi) { return Math.min(hi, Math.max(lo, v)); }

  function niceStep(raw) {
    if (!(raw > 0)) return 1;
    var exp = Math.floor(Math.log10(raw));
    var f = raw / Math.pow(10, exp);
    var nf = f <= 1 ? 1 : f <= 2 ? 2 : f <= 2.5 ? 2.5 : f <= 5 ? 5 : 10;
    return nf * Math.pow(10, exp);
  }

  function niceScale(maxValue) {
    var top;
    if (!(maxValue > 0)) { top = 100; }
    else {
      var step = niceStep((maxValue * 1.06) / 5);
      top = Math.ceil((maxValue * 1.06) / step) * step;
    }
    var step2 = niceStep(top / 5);
    // recompute step after rounding top so ticks divide evenly
    top = Math.ceil((top - 1e-9) / step2) * step2;
    var ticks = [];
    for (var v = 0; v <= top + 1e-9; v += step2) ticks.push(Math.round(v * 100) / 100);
    if (ticks[ticks.length - 1] < top - 1e-9) ticks.push(top);
    return { max: top, ticks: ticks };
  }

  function tickLabel(v) {
    if (v >= 10000) return (v / 1000) + 'k';
    if (!Number.isInteger(v)) return String(v);
    return v.toLocaleString('en-US');
  }

  function fmtBucketRange(b, R) {
    var s = new Date(b.start), e = new Date(b.end);
    var dur = b.end - b.start;
    var day = function (d) { return d.toLocaleDateString('en-US', { timeZone: UT.tz, month: 'short', day: 'numeric' }); };
    var hm = function (d) { return d.toLocaleTimeString('en-US', { timeZone: UT.tz, hour: 'numeric', minute: '2-digit' }); };
    var h = function (d) { return d.toLocaleTimeString('en-US', { timeZone: UT.tz, hour: 'numeric' }); };
    var sameDay = day(s) === day(new Date(b.end - 1000));
    if (dur <= 3600000) {
      return sameDay ? day(s) + ' · ' + hm(s) + ' – ' + hm(e) : day(s) + ' ' + hm(s) + ' – ' + day(e) + ' ' + hm(e);
    }
    if (dur <= 12 * 3600000) {
      if (sameDay) return day(s) + ' · ' + h(s) + ' – ' + h(e);
      // End is exclusive; show the last included hour instead of midnight
      var eShow = new Date(b.end - 1000);
      return day(s) + ' ' + h(s) + ' – ' + day(eShow) + ' ' + h(eShow);
    }
    var eDay = new Date(b.end - 1000);
    return day(s) + ' – ' + day(eDay);
  }

  function xTickLabel(t, rangeKey) {
    var d = new Date(t);
    if (rangeKey === '24h') return d.toLocaleTimeString('en-US', { timeZone: UT.tz, hour: 'numeric' });
    if (rangeKey === '7d') {
      return d.toLocaleDateString('en-US', { timeZone: UT.tz, weekday: 'short' }) + ' ' + d.toLocaleDateString('en-US', { timeZone: UT.tz, day: 'numeric' });
    }
    if (rangeKey === '365d') {
      return d.toLocaleDateString('en-US', { timeZone: UT.tz, month: 'short' });
    }
    return d.toLocaleDateString('en-US', { timeZone: UT.tz, month: 'short', day: 'numeric' });
  }

  /* ======================================================================
     LINE CHART
     ====================================================================== */
  function lineChart(container, opts) {
    if (!container) return;
    opts = opts || {};
    var points = opts.points || [];
    var rangeKey = opts.rangeKey || '90d';
    var threshold = opts.threshold || null;

    function draw() {
      if (container._chartRO) { /* keep observer, rebuild only contents */ }
      var W = Math.floor(container.clientWidth);
      if (W < 40) return;

      var narrow = W < 480;
      var H = opts.height || 296;
      if (W < 480 && !opts.height) H = 248;
      var m = { top: 28, right: narrow ? 64 : 74, bottom: 30, left: narrow ? 40 : 48 };
      var plotW = Math.max(40, W - m.left - m.right);
      var plotH = Math.max(40, H - m.top - m.bottom);
      var baseY = m.top + plotH;
      var n = points.length;

      container.innerHTML = '';
      var wrap = document.createElement('div');
      wrap.className = 'chart-wrap';
      wrap.style.height = H + 'px';

      var valid = points.filter(function (p) { return p.ms != null; });
      if (!valid.length) {
        var empty = document.createElement('div');
        empty.className = 'chart-empty';
        empty.textContent = opts.emptyText || 'No response data in this period';
        container.appendChild(empty);
        return;
      }

      var dataMax = 0;
      valid.forEach(function (p) { if (p.ms > dataMax) dataMax = p.ms; });
      var scaleInput = dataMax;
      if (threshold && threshold.value) scaleInput = Math.max(scaleInput, threshold.value);
      var scale = niceScale(scaleInput);
      var top = scale.max;

      var xAt = function (i) { return m.left + (n <= 1 ? plotW / 2 : (i / (n - 1)) * plotW); };
      var yAt = function (v) { return m.top + plotH - (v / top) * plotH; };

      var svg = svgEl('svg', {
        class: 'lc-svg', width: W, height: H, viewBox: '0 0 ' + W + ' ' + H,
        role: 'img', 'aria-hidden': 'true', focusable: 'false'
      });

      /* --- grid + y ticks --- */
      var gGrid = svgEl('g', { class: 'lc-grid' });
      scale.ticks.forEach(function (tick) {
        var y = Math.round(yAt(tick)) + 0.5;
        gGrid.appendChild(svgEl('line', {
          x1: m.left, x2: m.left + plotW, y1: y, y2: y,
          class: tick === 0 ? 'lc-base' : 'lc-grid-line', 'stroke-width': 1
        }));
        var lbl = svgEl('text', {
          x: m.left - 10, y: y + 3.5, 'text-anchor': 'end', class: 'lc-tick'
        });
        lbl.textContent = tickLabel(tick);
        gGrid.appendChild(lbl);
      });
      svg.appendChild(gGrid);

      /* --- x ticks --- */
      var gX = svgEl('g', { class: 'lc-xaxis' });
      var tickCount = narrow ? 3 : W < 760 ? 4 : 5;
      var seen = {};
      for (var ti = 0; ti < tickCount; ti++) {
        var idx = Math.round((ti / (tickCount - 1)) * (n - 1));
        if (seen[idx]) continue;
        seen[idx] = true;
        var tx = xAt(idx);
        var anchor = ti === 0 ? 'start' : ti === tickCount - 1 ? 'end' : 'middle';
        if (narrow && ti === 0) anchor = 'start';
        var xl = svgEl('text', {
          x: tx, y: H - 8, 'text-anchor': anchor, class: 'lc-tick'
        });
        xl.textContent = xTickLabel(points[idx].t, rangeKey);
        gX.appendChild(xl);
      }
      svg.appendChild(gX);

      /* --- threshold reference line --- */
      if (threshold && threshold.value && threshold.value <= top) {
        var ty = Math.round(yAt(threshold.value)) + 0.5;
        svg.appendChild(svgEl('line', {
          x1: m.left, x2: m.left + plotW, y1: ty, y2: ty,
          class: 'lc-threshold', 'stroke-width': 1.5, 'stroke-dasharray': '6 4'
        }));
        var tl = svgEl('text', {
          x: m.left + plotW - 4,
          y: ty - 7 < m.top + 6 ? ty + 15 : ty - 7,
          'text-anchor': 'end', class: 'lc-threshold-label'
        });
        tl.textContent = (threshold.label || 'Alert threshold') + ' · ' + UT.fmtMs(threshold.value);
        svg.appendChild(tl);
      }

      /* --- build segments (null = downtime gap) --- */
      var segments = [];
      var cur = [];
      for (var i = 0; i < n; i++) {
        if (points[i].ms == null) {
          if (cur.length) { segments.push(cur); cur = []; }
        } else {
          cur.push({ x: xAt(i), y: yAt(points[i].ms), i: i });
        }
      }
      if (cur.length) segments.push(cur);

      function smooth(coords) {
        if (coords.length === 1) return 'M' + coords[0].x + ',' + coords[0].y;
        var d = 'M' + coords[0].x.toFixed(2) + ',' + coords[0].y.toFixed(2);
        for (var k = 0; k < coords.length - 1; k++) {
          var p0 = coords[k - 1] || coords[k];
          var p1 = coords[k];
          var p2 = coords[k + 1];
          var p3 = coords[k + 2] || p2;
          var c1x = p1.x + (p2.x - p0.x) / 6;
          var c1y = p1.y + (p2.y - p0.y) / 6;
          var c2x = p2.x - (p3.x - p1.x) / 6;
          var c2y = p2.y - (p3.y - p1.y) / 6;
          // keep control points inside plot vertically to avoid odd bulges
          c1y = clamp(c1y, m.top - 6, baseY);
          c2y = clamp(c2y, m.top - 6, baseY);
          d += 'C' + c1x.toFixed(2) + ',' + c1y.toFixed(2) + ' ' + c2x.toFixed(2) + ',' + c2y.toFixed(2) + ' ' + p2.x.toFixed(2) + ',' + p2.y.toFixed(2);
        }
        return d;
      }

      var gArea = svgEl('g', { class: 'lc-areas' });
      var gLine = svgEl('g', { class: 'lc-lines' });

      segments.forEach(function (seg) {
        if (seg.length < 2) return;
        var lineD = smooth(seg);
        var areaD = lineD + 'L' + seg[seg.length - 1].x.toFixed(2) + ',' + baseY + 'L' + seg[0].x.toFixed(2) + ',' + baseY + 'Z';
        gArea.appendChild(svgEl('path', { d: areaD, class: 'lc-area' }));
        gLine.appendChild(svgEl('path', {
          d: lineD, class: 'lc-line', 'stroke-width': 2, 'stroke-linecap': 'round', 'stroke-linejoin': 'round'
        }));
      });
      svg.appendChild(gArea);
      svg.appendChild(gLine);

      /* --- isolated valid points + downtime markers --- */
      var gMarks = svgEl('g', { class: 'lc-marks' });
      segments.forEach(function (seg) {
        if (seg.length === 1) {
          gMarks.appendChild(svgEl('circle', { cx: seg[0].x, cy: seg[0].y, r: 2.6, class: 'lc-line-dot' }));
        }
      });
      var downCount = 0;
      for (var di = 0; di < n; di++) {
        if (points[di].ms == null && points[di].status === 'down') {
          downCount++;
          gMarks.appendChild(svgEl('circle', {
            cx: xAt(di), cy: baseY, r: 3.4, class: 'lc-down-mark', 'stroke-width': 2
          }));
        }
      }
      svg.appendChild(gMarks);

      /* --- end marker + direct label --- */
      var lastValid = null;
      for (var li = n - 1; li >= 0; li--) { if (points[li].ms != null) { lastValid = li; break; } }
      if (lastValid != null) {
        var ex = xAt(lastValid), ey = clamp(yAt(points[lastValid].ms), m.top + 4, baseY - 4);
        var gEnd = svgEl('g', { class: 'lc-end' });
        gEnd.appendChild(svgEl('circle', { cx: ex, cy: ey, r: 4.5, class: 'lc-end-dot', 'stroke-width': 2 }));
        var endLabel = svgEl('text', {
          x: m.left + plotW + 10, y: ey + 4, class: 'lc-end-label'
        });
        endLabel.textContent = UT.fmtMs(points[lastValid].ms);
        gEnd.appendChild(endLabel);
        svg.appendChild(gEnd);
      }

      /* --- hover layer (SVG) --- */
      var cross = svgEl('line', {
        x1: 0, x2: 0, y1: m.top, y2: baseY, class: 'lc-cross', 'stroke-width': 1, visibility: 'hidden'
      });
      var hoverDot = svgEl('circle', { cx: 0, cy: 0, r: 4.5, class: 'lc-hover-dot', 'stroke-width': 2, visibility: 'hidden' });
      svg.appendChild(cross);
      svg.appendChild(hoverDot);

      wrap.appendChild(svg);

      /* --- tooltip (DOM, textContent only) --- */
      var tip = document.createElement('div');
      tip.className = 'chart-tip';
      tip.hidden = true;
      var tipTime = document.createElement('div'); tipTime.className = 'chart-tip__time';
      var tipRow = document.createElement('div'); tipRow.className = 'chart-tip__row';
      var tipKey = document.createElement('span'); tipKey.className = 'chart-tip__key';
      var tipVal = document.createElement('strong'); tipVal.className = 'chart-tip__val';
      var tipLabel = document.createElement('span'); tipLabel.className = 'chart-tip__label';
      tipLabel.textContent = 'Avg response';
      tipRow.appendChild(tipKey); tipRow.appendChild(tipVal); tipRow.appendChild(tipLabel);
      var tipMeta = document.createElement('div'); tipMeta.className = 'chart-tip__meta';
      var tipDot = document.createElement('span'); tipDot.className = 'chart-tip__dot';
      var tipStatus = document.createElement('span');
      tipMeta.appendChild(tipDot); tipMeta.appendChild(tipStatus);
      tip.appendChild(tipTime); tip.appendChild(tipRow); tip.appendChild(tipMeta);
      wrap.appendChild(tip);

      /* --- keyboard / pointer hit layer --- */
      var hit = document.createElement('div');
      hit.className = 'chart-hit';
      hit.tabIndex = 0;
      hit.setAttribute('role', 'img');
      var peak = Math.max.apply(null, valid.map(function (p) { return p.ms; }));
      var summary = (opts.ariaLabel || 'Response time chart') + '. Average ' + UT.fmtMs(opts.avgMs) + ', peak ' + UT.fmtMs(peak) +
        (downCount ? ', ' + downCount + ' failed check' + (downCount === 1 ? '' : 's') : '') +
        '. Use left and right arrow keys to inspect data points.';
      hit.setAttribute('aria-label', summary);
      hit.style.left = m.left + 'px';
      hit.style.top = m.top + 'px';
      hit.style.width = plotW + 'px';
      hit.style.height = plotH + 'px';
      wrap.appendChild(hit);
      container.appendChild(wrap);

      var activeIndex = -1;

      function showAt(i) {
        i = clamp(i, 0, n - 1);
        activeIndex = i;
        var p = points[i];
        var px = xAt(i);
        cross.setAttribute('x1', px); cross.setAttribute('x2', px);
        cross.setAttribute('visibility', 'visible');

        var dotY = p.ms == null ? baseY : yAt(p.ms);
        hoverDot.setAttribute('cx', px);
        hoverDot.setAttribute('cy', dotY);
        hoverDot.setAttribute('class', 'lc-hover-dot' + (p.status === 'down' && p.ms == null ? ' is-down' : ''));
        hoverDot.setAttribute('visibility', 'visible');

        var when = new Date(p.t);
        var timeStr;
        if (rangeKey === '24h') timeStr = when.toLocaleTimeString('en-US', { timeZone: UT.tz, hour: 'numeric', minute: '2-digit' }) + ' · ' + when.toLocaleDateString('en-US', { timeZone: UT.tz, month: 'short', day: 'numeric' });
        else timeStr = when.toLocaleDateString('en-US', { timeZone: UT.tz, weekday: 'short', month: 'short', day: 'numeric' }) + ' · ' + when.toLocaleTimeString('en-US', { timeZone: UT.tz, hour: 'numeric', minute: '2-digit' });
        tipTime.textContent = timeStr;
        tipLabel.hidden = p.ms == null;
        if (p.status === 'none') {
          tipVal.textContent = 'No data';
          tipDot.className = 'chart-tip__dot';
          tipStatus.textContent = 'No checks were made';
        } else if (p.ms == null) {
          tipVal.textContent = 'No response';
          tipDot.className = 'chart-tip__dot is-down';
          tipStatus.textContent = 'Down';
        } else if (p.status === 'down') {
          tipVal.textContent = UT.fmtMs(p.ms);
          tipDot.className = 'chart-tip__dot is-down';
          tipStatus.textContent = 'Some checks failed';
        } else if (p.status === 'degraded') {
          tipVal.textContent = UT.fmtMs(p.ms);
          tipDot.className = 'chart-tip__dot is-degraded';
          tipStatus.textContent = 'Degraded performance';
        } else {
          tipVal.textContent = UT.fmtMs(p.ms);
          tipDot.className = 'chart-tip__dot is-up';
          tipStatus.textContent = 'Operational';
        }

        tip.hidden = false;
        var tw = tip.offsetWidth, th = tip.offsetHeight;
        var left = px + 14;
        if (left + tw > W - 6) left = px - 14 - tw;
        left = clamp(left, 4, Math.max(4, W - tw - 4));
        var topPx = clamp(dotY - th - 12, 4, Math.max(4, H - th - 4));
        if (p.ms == null) topPx = clamp(baseY - th - 22, 4, Math.max(4, H - th - 4));
        tip.style.left = left + 'px';
        tip.style.top = topPx + 'px';
      }

      function hide() {
        activeIndex = -1;
        cross.setAttribute('visibility', 'hidden');
        hoverDot.setAttribute('visibility', 'hidden');
        tip.hidden = true;
      }

      function nearestIndex(clientX) {
        var rect = wrap.getBoundingClientRect();
        var x = clientX - rect.left;
        return Math.round(clamp((x - m.left) / plotW, 0, 1) * (n - 1));
      }

      hit.addEventListener('pointermove', function (e) { showAt(nearestIndex(e.clientX)); });
      hit.addEventListener('pointerdown', function (e) { showAt(nearestIndex(e.clientX)); });
      hit.addEventListener('pointerleave', function () {
        if (document.activeElement !== hit) hide();
      });
      hit.addEventListener('focus', function () {
        showAt(activeIndex >= 0 ? activeIndex : n - 1);
      });
      hit.addEventListener('blur', hide);
      hit.addEventListener('keydown', function (e) {
        var k = e.key;
        if (k === 'ArrowLeft' || k === 'ArrowRight') {
          e.preventDefault();
          var cur = activeIndex < 0 ? n - 1 : activeIndex;
          showAt(cur + (k === 'ArrowRight' ? 1 : -1));
        } else if (k === 'Home') { e.preventDefault(); showAt(0); }
        else if (k === 'End') { e.preventDefault(); showAt(n - 1); }
        else if (k === 'Escape') { hide(); }
      });
    }

    if (container._chartRO) container._chartRO.disconnect();
    draw();
    var raf = null;
    var lastW = container.clientWidth;
    if (window.ResizeObserver) {
      var ro = new ResizeObserver(function () {
        var w = container.clientWidth;
        if (w === lastW) return;
        lastW = w;
        cancelAnimationFrame(raf);
        raf = requestAnimationFrame(draw);
      });
      ro.observe(container);
      container._chartRO = ro;
    }
  }

  /* ======================================================================
     SPARKLINE
     ====================================================================== */
  function sparkline(container, values, opts) {
    if (!container) return;
    opts = opts || {};
    var vals = (values || []).map(function (v, i) { return { v: v, i: i }; }).filter(function (d) { return d.v != null; });
    container.innerHTML = '';
    if (vals.length < 2) return;
    var W = opts.width || 132, H = opts.height || 38, pad = 5;
    var min = Math.min.apply(null, vals.map(function (d) { return d.v; }));
    var max = Math.max.apply(null, vals.map(function (d) { return d.v; }));
    var span = max - min || 1;
    var coords = vals.map(function (d, k) {
      return {
        x: pad + (k / (vals.length - 1)) * (W - pad * 2),
        y: H - pad - ((d.v - min) / span) * (H - pad * 2)
      };
    });
    var d = 'M' + coords[0].x.toFixed(1) + ',' + coords[0].y.toFixed(1);
    for (var i = 0; i < coords.length - 1; i++) {
      var p0 = coords[i - 1] || coords[i], p1 = coords[i], p2 = coords[i + 1], p3 = coords[i + 2] || p2;
      var c1x = p1.x + (p2.x - p0.x) / 6, c1y = p1.y + (p2.y - p0.y) / 6;
      var c2x = p2.x - (p3.x - p1.x) / 6, c2y = p2.y - (p3.y - p1.y) / 6;
      d += 'C' + c1x.toFixed(1) + ',' + c1y.toFixed(1) + ' ' + c2x.toFixed(1) + ',' + c2y.toFixed(1) + ' ' + p2.x.toFixed(1) + ',' + p2.y.toFixed(1);
    }
    var last = coords[coords.length - 1];
    var svg = svgEl('svg', { class: 'spark', width: W, height: H, viewBox: '0 0 ' + W + ' ' + H, 'aria-hidden': 'true', focusable: 'false' });
    svg.appendChild(svgEl('path', { d: d, class: 'spark__line', 'stroke-width': 1.75, 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }));
    svg.appendChild(svgEl('circle', { cx: last.x, cy: last.y, r: 3.6, class: 'spark__dot', 'stroke-width': 2 }));
    container.appendChild(svg);
  }

  /* ======================================================================
     BAR STRIP (uptime history)
     ====================================================================== */
  var STATUS_TEXT = { up: 'Operational', degraded: 'Degraded performance', down: 'Downtime', none: 'No data' };

  function barStrip(container, buckets, opts) {
    if (!container) return;
    opts = opts || {};
    var R = (UT.RANGES && UT.RANGES[opts.rangeKey]) || { bucketMs: 86400000, key: opts.rangeKey || '90d' };
    var variant = opts.variant || 'mini';
    var n = buckets.length;
    container.innerHTML = '';
    if (!n) return;

    var wrap = document.createElement('div');
    wrap.className = 'strip-wrap strip-wrap--' + variant;

    var strip = document.createElement('div');
    strip.className = 'strip strip--' + variant;
    strip.tabIndex = 0;
    strip.setAttribute('role', 'img');

    var upCount = 0, degCount = 0, downCount = 0, totalUptime = 0, measured = 0;
    var bars = [];
    buckets.forEach(function (b, i) {
      if (b.uptime != null) { totalUptime += b.uptime; measured++; }
      if (b.status === 'up') upCount++;
      else if (b.status === 'degraded') degCount++;
      else if (b.status === 'down') downCount++;
      var bar = document.createElement('span');
      bar.className = 'strip-bar strip-bar--' + (b.status || 'none');
      var fill = document.createElement('i');
      bar.appendChild(fill);
      bars.push(bar);
      strip.appendChild(bar);
    });
    var avg = measured ? totalUptime / measured : null;
    var summary = (opts.label || 'Uptime history') + ': ' + UT.fmtUptime(avg) + ' average across ' + measured + ' intervals with data. ' +
      (downCount ? downCount + ' downtime interval' + (downCount === 1 ? '' : 's') + '. ' : '') +
      (degCount ? degCount + ' degraded interval' + (degCount === 1 ? '' : 's') + '. ' : '') +
      'Use left and right arrow keys to inspect.';
    strip.setAttribute('aria-label', summary);

    var tip = document.createElement('div');
    tip.className = 'strip-tip';
    tip.hidden = true;
    tip.innerHTML = '<div class="strip-tip__head"></div>' +
      '<div class="strip-tip__status"><i class="strip-tip__dot"></i><span class="strip-tip__label"></span></div>' +
      '<div class="strip-tip__row"><span>Uptime</span><strong class="strip-tip__u"></strong></div>' +
      '<div class="strip-tip__row"><span>Avg response</span><strong class="strip-tip__ms"></strong></div>';
    var tipHead = tip.querySelector('.strip-tip__head');
    var tipDot = tip.querySelector('.strip-tip__dot');
    var tipLabel = tip.querySelector('.strip-tip__label');
    var tipU = tip.querySelector('.strip-tip__u');
    var tipMs = tip.querySelector('.strip-tip__ms');

    wrap.appendChild(strip);
    wrap.appendChild(tip);
    if (opts.axis) {
      var axis = document.createElement('div');
      axis.className = 'strip-axis';
      var a1 = document.createElement('span'); a1.textContent = opts.startLabel || '';
      var a2 = document.createElement('span'); a2.textContent = opts.midLabel || '';
      var a3 = document.createElement('span'); a3.textContent = opts.endLabel || 'Today';
      axis.appendChild(a1); axis.appendChild(a2); axis.appendChild(a3);
      wrap.appendChild(axis);
    }
    container.appendChild(wrap);

    var active = -1;
    var visible = false;

    function paint(i) {
      if (active >= 0 && bars[active]) bars[active].classList.remove('is-active');
      active = i;
      var b = buckets[i];
      if (active >= 0 && bars[active]) bars[active].classList.add('is-active');
      tipHead.textContent = fmtBucketRange(b, R);
      var st = b.status || 'none';
      tipDot.className = 'strip-tip__dot strip-tip__dot--' + st;
      tipLabel.textContent = STATUS_TEXT[st] || st;
      tipU.textContent = UT.fmtUptime(b.uptime);
      tipMs.textContent = b.avgMs == null ? '—' : UT.fmtMs(b.avgMs);
      tip.hidden = false;
      visible = true;

      var wrapRect = wrap.getBoundingClientRect();
      var barRect = bars[i].getBoundingClientRect();
      var tw = tip.offsetWidth, th = tip.offsetHeight;
      var barCenter = barRect.left + barRect.width / 2;
      // Center on the bar, but keep the tooltip inside the viewport.
      var viewportCenter = clamp(barCenter, tw / 2 + 8, Math.max(tw / 2 + 8, window.innerWidth - tw / 2 - 8));
      tip.style.left = (viewportCenter - wrapRect.left) + 'px';

      var above = wrapRect.top - th - 14 > 6;
      tip.classList.toggle('is-below', !above);
    }

    function clearTip() {
      if (active >= 0 && bars[active]) bars[active].classList.remove('is-active');
      active = -1;
      visible = false;
      tip.hidden = true;
    }

    strip.addEventListener('pointermove', function (e) {
      var best = 0, bestD = Infinity;
      for (var i = 0; i < bars.length; i++) {
        var r = bars[i].getBoundingClientRect();
        var d = Math.abs(r.left + r.width / 2 - e.clientX);
        if (d < bestD) { bestD = d; best = i; }
      }
      if (best !== active || !visible) paint(best);
    });
    strip.addEventListener('pointerdown', function (e) {
      var best = 0, bestD = Infinity;
      for (var i = 0; i < bars.length; i++) {
        var r = bars[i].getBoundingClientRect();
        var d = Math.abs(r.left + r.width / 2 - e.clientX);
        if (d < bestD) { bestD = d; best = i; }
      }
      paint(best);
    });
    strip.addEventListener('pointerleave', function () {
      if (document.activeElement !== strip) clearTip();
    });
    strip.addEventListener('focus', function () {
      paint(active >= 0 ? active : n - 1);
    });
    strip.addEventListener('blur', clearTip);
    strip.addEventListener('keydown', function (e) {
      var k = e.key;
      if (k === 'ArrowLeft' || k === 'ArrowRight') {
        e.preventDefault();
        var cur = active < 0 ? n - 1 : active;
        paint(clamp(cur + (k === 'ArrowRight' ? 1 : -1), 0, n - 1));
      } else if (k === 'Home') { e.preventDefault(); paint(0); }
      else if (k === 'End') { e.preventDefault(); paint(n - 1); }
      else if (k === 'Escape') { clearTip(); }
    });
  }

  /* ======================================================================
     HORIZONTAL BARS
     items: [{ label, ms }]
     ====================================================================== */
  function hBars(container, items, opts) {
    if (!container) return;
    opts = opts || {};
    container.innerHTML = '';
    if (!items || !items.length) {
      var empty = document.createElement('p');
      empty.className = 'hbars-empty';
      empty.textContent = opts.emptyText || 'No data in this period.';
      container.appendChild(empty);
      return;
    }
    var max = Math.max.apply(null, items.map(function (r) { return r.ms; })) || 1;
    var list = document.createElement('div');
    list.className = 'hbars';
    items.forEach(function (r) {
      var row = document.createElement('div');
      row.className = 'hbar-row';
      row.tabIndex = 0;
      row.setAttribute('role', 'img');
      row.setAttribute('aria-label', r.label + ': ' + UT.fmtMs(r.ms) + ' average response');
      var label = document.createElement('span');
      label.className = 'hbar-label';
      label.textContent = r.label;
      var track = document.createElement('span');
      track.className = 'hbar-track';
      var fill = document.createElement('i');
      fill.className = 'hbar-fill';
      fill.style.width = 'calc((100% - 64px) * ' + (Math.max(0.04, r.ms / max)).toFixed(4) + ')';
      var val = document.createElement('span');
      val.className = 'hbar-val';
      val.textContent = UT.fmtMs(r.ms);
      track.appendChild(fill);
      track.appendChild(val);
      row.appendChild(label);
      row.appendChild(track);
      row.title = r.label + ': ' + UT.fmtMs(r.ms) + ' average';
      list.appendChild(row);
    });
    container.appendChild(list);
  }

  UT.charts = {
    lineChart: lineChart,
    sparkline: sparkline,
    barStrip: barStrip,
    hBars: hBars,
    fmtBucketRange: fmtBucketRange,
    xTickLabel: xTickLabel
  };
})();
