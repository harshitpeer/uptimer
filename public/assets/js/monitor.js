/* ==========================================================================
   Uptimer — monitor.js
   Monitor detail page: KPIs, response chart, request timing, uptime history,
   incidents, SSL, configuration and recent checks.
   ========================================================================== */
(function () {
  'use strict';

  var UT = window.UT;
  if (!UT) return;
  var esc = UT.esc;
  var DB = UT.DB;

  var m = DB.getMonitor(UT.data.monitorId);
  var state = { range: DB.getRange(), chartView: 'chart', stripView: 'bars' };
  var root = UT.$('#monitorRoot');

  function crumbs() {
    return [{ label: 'Monitors', href: UT.url('dashboard#monitors') }, { label: m.name }];
  }

  UT.shell.init({ page: 'monitors', crumbs: crumbs() });

  /* ---------- Helpers ---------- */
  function sample(values, n) {
    if (values.length <= n) return values.slice();
    var out = [];
    for (var i = 0; i < n; i++) out.push(values[Math.round((i * (values.length - 1)) / (n - 1))]);
    return out;
  }

  function deltaPill(diff, decimals, unit, upIsGood, flatThreshold) {
    var th = flatThreshold == null ? 0.005 : flatThreshold;
    if (diff == null || isNaN(diff)) return '<span class="kpi__delta kpi__delta--flat"><span>Nothing to compare yet</span></span>';
    if (Math.abs(diff) < th) {
      return '<span class="kpi__delta kpi__delta--flat">' + UT.icon('minus') + '<span>No change</span></span>';
    }
    var good = upIsGood ? diff > 0 : diff < 0;
    var arrow = diff > 0 ? UT.icon('arrowUpRight') : UT.icon('arrowUpRight', 'kpi__arrow--down');
    return '<span class="kpi__delta kpi__delta--' + (good ? 'good' : 'bad') + '">' + arrow +
      '<span>' + (diff > 0 ? '+' : '−') + Math.abs(diff).toFixed(decimals) + unit + '</span></span>';
  }

  function bucketPill(status) {
    if (status === 'up') return '<span class="status status--up">' + UT.icon('checkCircle') + 'Operational</span>';
    if (status === 'degraded') return '<span class="status status--degraded">' + UT.icon('alert') + 'Degraded</span>';
    if (status === 'down') return '<span class="status status--down">' + UT.icon('xCircle') + 'Downtime</span>';
    return '<span class="status status--neutral">' + UT.icon('minus') + 'No data</span>';
  }

  function buildTable(host, columns, rows) {
    host.innerHTML = '';
    var wrap = document.createElement('div');
    wrap.className = 'table-wrap';
    var table = document.createElement('table');
    table.className = 'data-table';
    var thead = document.createElement('thead');
    var tr = document.createElement('tr');
    columns.forEach(function (c) {
      var th = document.createElement('th');
      th.scope = 'col';
      th.textContent = c.label;
      if (c.num) th.className = 'num';
      tr.appendChild(th);
    });
    thead.appendChild(tr);
    table.appendChild(thead);
    var tbody = document.createElement('tbody');
    rows.forEach(function (r) {
      var row = document.createElement('tr');
      columns.forEach(function (c) {
        var td = document.createElement('td');
        if (c.num) td.className = 'num';
        var v = r[c.key];
        if (c.html) td.innerHTML = v == null ? '—' : v;
        else td.textContent = v == null || v === '' ? '—' : String(v);
        row.appendChild(td);
      });
      tbody.appendChild(row);
    });
    table.appendChild(tbody);
    wrap.appendChild(table);
    host.appendChild(wrap);
  }

  /* What the average request spent its time on */
  function timingPhases() {
    var t = DB.getProfile().timings;
    return t ? Object.keys(t).map(function (label) { return { label: label, ms: t[label] }; }) : [];
  }

  function threshold() { return m.thresholdMs || DB.getWorkspace().thresholdMs; }

  function interval(m) {
    var s = m.interval;
    if (s >= 3600 && s % 3600 === 0) return s === 3600 ? 'hour' : (s / 3600) + ' hours';
    if (s >= 60 && s % 60 === 0) return s === 60 ? 'minute' : (s / 60) + ' minutes';
    return s + ' seconds';
  }

  function timelineHTML(inc) {
    var sorted = inc.updates.slice().sort(function (a, b) { return b.ts - a.ts; });
    return '<div class="inc-timeline">' + sorted.map(function (u) {
      return '<div class="inc-timeline__item">' +
        '<div class="inc-timeline__head"><strong>' + esc(u.status) + '</strong><time>' + esc(UT.timeAgo(u.ts, now)) + ' · ' + esc(UT.fmtTime(u.ts)) + '</time></div>' +
        '<p>' + esc(u.text) + '</p>' +
      '</div>';
    }).join('') + '</div>';
  }

  var now = Date.now();

  /* ---------- Templates ---------- */
  function headerHTML() {
    return '<div class="monitor-head">' +
      '<div class="monitor-head__main">' +
        '<a class="back-link" href="' + UT.url('dashboard#monitors') + '">' + UT.icon('arrowLeft') + 'All monitors</a>' +
        '<div class="monitor-title">' +
          '<span class="tile tile--lg tile--' + esc(m.hue) + '" aria-hidden="true">' + esc(m.tile) + '</span>' +
          '<h1>' + esc(m.name) + '</h1>' +
          UT.statusPill(m.status) +
          (m.pausedUntil ? '<span class="monitor-resumes">Resumes ' + esc(UT.fmtUntil(m.pausedUntil)) + '</span>' : '') +
        '</div>' +
        '<a class="monitor-url" href="' + esc(m.url) + '" target="_blank" rel="noopener noreferrer">' + esc(m.url) + UT.icon('external') + '</a>' +
      '</div>' +
      '<div class="monitor-actions">' +
        (m.paused ? '' : '<button class="btn btn-outline" type="button" data-action="check">' + UT.icon('refresh') + 'Check now</button>') +
        '<button class="btn btn-outline" type="button" data-action="toggle-pause">' + UT.icon(m.paused ? 'play' : 'pause') + (m.paused ? 'Resume monitoring' : 'Pause monitoring') + '</button>' +
        '<button class="btn btn-outline" type="button" data-action="edit">' + UT.icon('edit') + 'Edit monitor</button>' +
        '<button class="icon-btn icon-btn--bordered" type="button" data-action="duplicate" aria-label="Duplicate ' + esc(m.name) + '" title="Duplicate monitor">' + UT.icon('layers') + '</button>' +
        '<button class="icon-btn icon-btn--bordered" type="button" data-action="delete" aria-label="Delete ' + esc(m.name) + '" title="Delete monitor">' + UT.icon('trash') + '</button>' +
      '</div>' +
    '</div>';
  }

  function bannerHTML() {
    if (m.paused) {
      return '<div class="app-banner app-banner--info">' +
        '<span class="app-banner__icon">' + UT.icon('pauseCircle') + '</span>' +
        '<span class="app-banner__text"><strong>Monitoring is paused.</strong> Alerts are silenced and new checks are not being recorded for this endpoint.</span>' +
        '<button class="app-banner__cta" type="button" data-action="toggle-pause" style="background:none;border:0;cursor:pointer">Resume ' + UT.icon('arrowRight') + '</button>' +
      '</div>';
    }
    var inc = m.ongoingIncident;
    if (!inc) return '';
    if (inc.recovered) {
      return '<div class="app-banner app-banner--info">' +
        '<span class="app-banner__icon">' + UT.icon('checkCircle') + '</span>' +
        '<span class="app-banner__text"><strong>Checks are passing again.</strong> The incident closes once they have passed for 10 minutes.</span>' +
      '</div>';
    }
    var down = inc.impact === 'down';
    var latest = inc.updates.slice().sort(function (a, b) { return b.ts - a.ts; })[0];
    return '<div class="incident-banner incident-banner--' + (down ? 'down' : 'degraded') + '">' +
      '<span class="incident-banner__icon">' + UT.icon(down ? 'xCircle' : 'alert') + '</span>' +
      '<div class="incident-banner__body">' +
        '<div class="incident-banner__title">' + esc(inc.title) +
          '<span class="status status--' + (down ? 'down' : 'degraded') + '">' + UT.icon(down ? 'xCircle' : 'alert') + 'Ongoing · ' + esc(UT.fmtDuration(inc.durationMin)) + '</span>' +
        '</div>' +
        '<div class="incident-banner__meta">Started ' + esc(UT.fmtDate(inc.startTs, { month: 'short', day: 'numeric' })) + ' at ' + esc(UT.fmtTime(inc.startTs)) + ' · Cause: ' + esc(inc.cause || 'Under investigation') + (inc.acknowledgedBy ? ' · Acknowledged by ' + esc(inc.acknowledgedBy) : '') + '</div>' +
        (latest ? '<div class="incident-banner__latest"><strong>' + esc(latest.status) + ':</strong> ' + esc(latest.text) + '</div>' : '') +
      '</div>' +
      (inc.acknowledgedBy ? '' : '<button class="btn btn-dark btn-sm" type="button" data-action="acknowledge">Acknowledge</button>') +
      '<a class="incident-banner__cta" href="#incidents">View updates ' + UT.icon('chevronDown') + '</a>' +
    '</div>';
  }

  function renderKpis() {
    var R = UT.RANGES[state.range];
    var up = DB.getUptime(m);
    var prevUp = DB.getUptime(m, true);
    var avg = DB.getAvgMs(m);
    var prevAvg = DB.getAvgMs(m, true);
    var p95 = DB.getProfile().p95;
    var rangeStart = now - R.ms;
    var rangeInc = m.incidents.filter(function (i) { return i.endTs >= rangeStart && i.startTs <= now; });
    var resolvedCount = rangeInc.filter(function (i) { return !i.ongoing; }).length;

    var upHTML = '<div class="kpi kpi--hero">' +
      '<div class="kpi__label">Uptime · ' + esc(R.label.toLowerCase()) + '</div>' +
      '<div class="kpi__main"><div class="kpi__value">' + esc(UT.fmtUptime(up)) + '</div></div>' +
      '<div class="kpi__foot">' + deltaPill(up != null && prevUp != null ? up - prevUp : null, 2, '%', true, 0.005) + (up != null && prevUp != null ? '<span>vs ' + esc(R.prev) + '</span>' : '') + '</div>' +
    '</div>';

    var buckets = DB.getBuckets(m);
    var sparkVals = sample(buckets.map(function (b) { return b.avgMs; }).filter(function (v) { return v != null; }), 12);
    var avgDiff = (avg != null && prevAvg != null) ? ((avg - prevAvg) / prevAvg) * 100 : null;
    var avgHTML = '<div class="kpi">' +
      '<div class="kpi__label">Avg response time</div>' +
      '<div class="kpi__main">' +
        '<div class="kpi__value">' + (avg != null ? Math.round(avg).toLocaleString('en-US') + '<small>ms</small>' : '—') + '</div>' +
        '<div class="kpi__spark" id="detailSpark"></div>' +
      '</div>' +
      '<div class="kpi__foot">' + deltaPill(avgDiff, 1, '%', false, 0.5) + (avgDiff == null ? '' : '<span>vs ' + esc(R.prev) + '</span>') + '</div>' +
    '</div>';

    var p95HTML = '<div class="kpi">' +
      '<div class="kpi__label">P95 response time</div>' +
      '<div class="kpi__main"><div class="kpi__value">' + (p95 != null ? Math.round(p95).toLocaleString('en-US') + '<small>ms</small>' : '—') + '</div></div>' +
      '<div class="kpi__foot"><span>P50 ' + esc(UT.fmtMs(DB.getProfile().p50)) + ' · P99 ' + esc(UT.fmtMs(DB.getProfile().p99)) + '</span></div>' +
    '</div>';

    var incHTML = '<div class="kpi' + (m.ongoingIncident && !m.ongoingIncident.recovered ? (m.ongoingIncident.impact === 'down' ? ' kpi--alert' : ' kpi--warn') : '') + '">' +
      '<div class="kpi__label">Incidents · ' + esc(R.short) + '</div>' +
      '<div class="kpi__main"><div class="kpi__value">' + rangeInc.length + '</div></div>' +
      '<div class="kpi__foot">' + (m.ongoingIncident && !m.ongoingIncident.recovered ? '<span class="kpi__delta kpi__delta--' + (m.ongoingIncident.impact === 'down' ? 'bad' : 'flat') + '">' + UT.icon('alert') + '<span>1 ongoing</span></span>' : '') +
        '<span>' + resolvedCount + ' resolved in this period</span></div>' +
    '</div>';

    return upHTML + avgHTML + p95HTML + incHTML;
  }

  function chartGridHTML() {
    var R = UT.RANGES[state.range];
    return '<div class="grid-12">' +
      '<section class="card chart-card span-8" aria-labelledby="detailChartTitle">' +
        '<div class="card__head">' +
          '<div><h2 class="card__title" id="detailChartTitle">Response time</h2><p class="card__sub">Average of all checks · ' + esc(R.label.toLowerCase()) + '</p></div>' +
          '<div class="card__head-tools">' +
            '<button class="text-toggle" type="button" data-action="toggle-chart" aria-pressed="' + String(state.chartView === 'table') + '">' +
              (state.chartView === 'table' ? UT.icon('chart') + 'Chart view' : UT.icon('table') + 'Table view') +
            '</button>' +
          '</div>' +
        '</div>' +
        '<div class="card__body">' +
          '<div class="card__stat" id="detailStat"></div>' +
          '<div id="detailChart" ' + (state.chartView === 'table' ? 'hidden' : '') + '></div>' +
          '<div class="chart-table" id="detailTable" ' + (state.chartView === 'table' ? '' : 'hidden') + '></div>' +
        '</div>' +
      '</section>' +
      '<section class="card bars-card span-4" aria-labelledby="detailTimingTitle">' +
        '<div class="card__head">' +
          '<div><h2 class="card__title" id="detailTimingTitle">Request timing</h2><p class="card__sub">Where the average response goes</p></div>' +
        '</div>' +
        '<div class="card__body">' +
          '<div id="detailTiming"></div>' +
          '<div class="bars-foot"><i aria-hidden="true"></i><span>Checking every ' + interval(m) + '</span></div>' +
        '</div>' +
      '</section>' +
    '</div>';
  }

  function uptimeCardHTML() {
    var R = UT.RANGES[state.range];
    var up = DB.getUptime(m);
    var buckets = DB.getBuckets(m);
    var counts = { up: 0, degraded: 0, down: 0, none: 0 };
    buckets.forEach(function (b) { counts[b.status] = (counts[b.status] || 0) + 1; });
    var isTable = state.stripView === 'table';
    return '<section class="card uptime-card" style="margin-bottom:16px" aria-labelledby="uptimeTitle">' +
      '<div class="card__head">' +
        '<div><h2 class="card__title" id="uptimeTitle">Uptime history</h2><p class="card__sub">' + esc(R.label) + ' · ' + esc(UT.fmtUptime(up)) + ' uptime across ' + (buckets.length - counts.none) + ' intervals</p></div>' +
        '<div class="card__head-tools">' +
          '<button class="text-toggle" type="button" data-action="toggle-strip" aria-pressed="' + String(isTable) + '">' +
            (isTable ? UT.icon('chart') + 'Bar view' : UT.icon('table') + 'Table view') +
          '</button>' +
        '</div>' +
      '</div>' +
      '<div class="card__body">' +
        (isTable
          ? '<div class="ut-table" id="utTable"></div>'
          : '<div id="uptimeStrip"></div>' +
            '<div class="strip-legend">' +
              '<span><i class="swatch swatch--up"></i>Operational</span>' +
              '<span><i class="swatch swatch--degraded"></i>Degraded</span>' +
              '<span><i class="swatch swatch--down"></i>Downtime</span>' +
              '<span class="strip-legend__note">' + counts.up + ' up · ' + counts.degraded + ' degraded · ' + counts.down + ' down</span>' +
            '</div>') +
      '</div>' +
    '</section>';
  }

  function lowerGridHTML() {
    var R = UT.RANGES[state.range];
    var rangeStart = now - R.ms;
    var rangeInc = m.incidents.filter(function (i) { return i.endTs >= rangeStart && i.startTs <= now; });

    var incHTML = rangeInc.length
      ? rangeInc.map(function (inc) {
          var pill;
          if (inc.ongoing && inc.recovered) {
            pill = '<span class="status status--info">' + UT.icon('eye') + 'Monitoring</span>';
          } else if (inc.ongoing) {
            pill = inc.impact === 'down'
              ? '<span class="status status--down">' + UT.icon('xCircle') + 'Ongoing · Outage</span>'
              : '<span class="status status--degraded">' + UT.icon('alert') + 'Ongoing · Degraded</span>';
          } else {
            pill = '<span class="status status--up">' + UT.icon('checkCircle') + 'Resolved</span>';
          }
          return '<div class="inc-entry">' +
            '<div class="inc-entry__head"><strong>' + esc(inc.title) + '</strong>' + pill + '</div>' +
            '<div class="inc-entry__meta">' + esc(UT.fmtDate(inc.startTs, { month: 'short', day: 'numeric' })) + ' at ' + esc(UT.fmtTime(inc.startTs)) + ' · ' +
              (inc.ongoing && !inc.recovered ? 'Ongoing for ' + esc(UT.fmtDuration(inc.durationMin)) : (inc.ongoing ? 'Recovered after ' : 'Resolved in ') + esc(UT.fmtDuration(inc.durationMin))) + ' · ' +
              (inc.impact === 'down' ? 'Outage' : 'Degraded performance') + '</div>' +
            '<p class="inc-entry__summary">' + esc(inc.summary) + '</p>' +
            timelineHTML(inc) +
          '</div>';
        }).join('')
      : '<div class="monitors-empty" style="padding:26px 10px 24px">' +
          '<span class="monitors-empty__icon">' + UT.icon('checkCircle') + '</span>' +
          '<strong>No incidents in this period</strong>' +
          '<p>' + (m.status === 'pending' ? 'The first check runs within a minute.' : 'Everything has been responding normally. Long may it last.') + '</p>' +
        '</div>';

    var hasSsl = m.sslDays != null;
    var sslWarn = hasSsl && m.sslDays <= 30;
    var expires = new Date(m.sslExpires);
    var sslPct = Math.max(4, Math.min(100, Math.round((m.sslDays / 120) * 100)));
    var sslHTML = !hasSsl
      ? '<section class="card" aria-labelledby="sslTitle"><div class="card__head"><div><h2 class="card__title" id="sslTitle">SSL certificate</h2><p class="card__sub">' + esc(m.host) + '</p></div></div>' +
        '<div class="card__body"><p class="ssl-note" style="margin-top:0">' + (/^https:/i.test(m.url) ? 'Not read yet. Uptimer looks at the certificate shortly after you add a monitor, then once a day.' : 'This address uses plain HTTP, so there is no certificate to watch.') + '</p></div></section>'
      : '<section class="card" aria-labelledby="sslTitle">' +
      '<div class="card__head"><div><h2 class="card__title" id="sslTitle">SSL certificate</h2><p class="card__sub">' + esc(m.host) + '</p></div></div>' +
      '<div class="card__body">' +
        '<div class="ssl-head">' +
          '<span class="ssl-head__icon" aria-hidden="true">' + UT.icon('shield') + '</span>' +
          '<div><strong>' + esc(m.sslIssuer || 'TLS') + ' certificate</strong><small>Valid for ' + esc(m.host) + '</small></div>' +
        '</div>' +
        '<div class="ssl-days"><span>Expires ' + esc(expires.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })) + '</span>' +
          '<strong' + (sslWarn ? ' class="is-warn"' : '') + '>' + (m.sslDays < 0 ? 'Expired' : m.sslDays + (m.sslDays === 1 ? ' day left' : ' days left')) + '</strong></div>' +
        '<div class="meter' + (sslWarn ? ' meter--warn' : '') + '" role="img" aria-label="Certificate expires in ' + m.sslDays + ' days"><i style="width:' + sslPct + '%"></i></div>' +
        '<p class="ssl-note">' + (m.sslDays < 0 ? 'This certificate has expired, so browsers warn people away. Renew it with your provider.' : sslWarn ? 'Heads up — this certificate expires soon. Renew it with your provider to avoid a browser warning.' : 'We’ll remind you 30, 14 and 7 days before this certificate expires.') + '</p>' +
      '</div>' +
    '</section>';

    var channelChips = (m.channels || []).map(function (cid) {
      var c = UT.channel(cid);
      return '<span class="code-chip code-chip--channel">' + UT.icon(c.icon) + esc(c.label) + '</span>';
    }).join('') || '<span style="color:var(--text-3)">None</span>';

    var configHTML = '<section class="card" aria-labelledby="configTitle">' +
      '<div class="card__head"><div><h2 class="card__title" id="configTitle">Configuration</h2><p class="card__sub">How this monitor checks in</p></div></div>' +
      '<div class="card__body">' +
        '<div class="kv"><span>Check interval</span><strong>Every ' + interval(m) + '</strong></div>' +
        '<div class="kv"><span>Alert threshold</span><strong>' + esc(UT.fmtMs(threshold())) + '</strong></div>' +
        '<div class="kv"><span>Expected response</span><strong>HTTP 2xx or 3xx · within 10s</strong></div>' +
        '<div class="kv" style="align-items:flex-start"><span style="padding-top:4px">Alert channels</span><div class="chip-list">' + channelChips + '</div></div>' +
        '<div class="kv"><span>Group</span><strong>' + esc(m.group || 'No group') + '</strong></div>' +
      '</div>' +
    '</section>';

    return '<div class="grid-12">' +
      '<section class="card span-7" id="incidents" aria-labelledby="incidentsTitle" style="margin-bottom:0">' +
        '<div class="card__head"><div><h2 class="card__title" id="incidentsTitle">Incidents</h2><p class="card__sub">' + rangeInc.length + ' in the ' + esc(R.label.toLowerCase()) + '</p></div></div>' +
        '<div class="card__body" style="padding-top:14px">' + incHTML + '</div>' +
      '</section>' +
      '<div class="stack span-5">' + sslHTML + configHTML + '</div>' +
    '</div>';
  }

  function checksCardHTML() {
    return '<section class="card checks-card" aria-labelledby="checksTitle" style="margin-top:16px">' +
      '<div class="card__head"><div><h2 class="card__title" id="checksTitle">Recent checks</h2><p class="card__sub">' + (DB.recentChecks().length ? 'Newest first' : 'None yet. The first one runs within a minute.') + '</p></div></div>' +
      '<div class="card__body" style="padding:12px 8px 8px"><div id="checksTable"></div></div>' +
    '</section>';
  }

  /* ---------- Mount dynamic pieces ---------- */
  function mount() {
    var R = UT.RANGES[state.range];
    var series = DB.getSeries(m);
    var buckets = DB.getBuckets(m);
    var valid = series.filter(function (p) { return p.ms != null; });
    var avg = DB.getAvgMs(m);
    var peak = valid.length ? Math.max.apply(null, valid.map(function (p) { return p.ms; })) : null;

    /* stat line */
    var stat = UT.$('#detailStat');
    if (stat) {
      stat.innerHTML = valid.length
        ? '<strong>' + esc(UT.fmtMs(avg)) + ' avg</strong><span>Peak ' + esc(UT.fmtMs(peak)) + '</span><span>' + 'Alert at ' + esc(UT.fmtMs(threshold())) + '</span>'
        : '<span>No response data in this period</span>';
    }

    /* chart or table */
    if (state.chartView === 'table') {
      var rows = series.slice().reverse().map(function (p) {
        var d = new Date(p.t);
        return {
          time: d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) + ', ' + d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' }),
          ms: p.ms == null ? (p.status === 'none' ? '—' : 'No response') : UT.fmtMs(p.ms),
          status: UT.statusPill(p.status, true)
        };
      });
      buildTable(UT.$('#detailTable'), [
        { key: 'time', label: 'Time' },
        { key: 'ms', label: 'Response', num: true },
        { key: 'status', label: 'Status', html: true }
      ], rows);
    } else {
      UT.charts.lineChart(UT.$('#detailChart'), {
        points: series,
        rangeKey: state.range,
        height: 292,
        avgMs: avg,
        threshold: { value: threshold(), label: 'Alert threshold' },
        ariaLabel: m.name + ' response time over the ' + R.label.toLowerCase()
      });
    }

    /* request timing */
    UT.charts.hBars(UT.$('#detailTiming'), timingPhases(), { emptyText: 'No response data in this period.' });

    /* sparkline */
    var sparkHost = UT.$('#detailSpark');
    var sparkVals = sample(buckets.map(function (b) { return b.avgMs; }).filter(function (v) { return v != null; }), 12);
    if (sparkHost && sparkVals.length > 1) UT.charts.sparkline(sparkHost, sparkVals, { width: 112, height: 36 });

    /* uptime strip or table */
    if (state.stripView === 'table') {
      var tRows = buckets.slice().reverse().map(function (b) {
        return {
          when: UT.charts.fmtBucketRange(b, R),
          uptime: UT.fmtUptime(b.uptime),
          ms: b.avgMs == null ? '—' : UT.fmtMs(b.avgMs),
          status: bucketPill(b.status)
        };
      });
      buildTable(UT.$('#utTable'), [
        { key: 'when', label: 'Interval' },
        { key: 'status', label: 'Status', html: true },
        { key: 'uptime', label: 'Uptime', num: true },
        { key: 'ms', label: 'Avg response', num: true }
      ], tRows);
    } else {
      UT.charts.barStrip(UT.$('#uptimeStrip'), buckets, {
        variant: 'full',
        rangeKey: state.range,
        axis: true,
        startLabel: R.label.replace('Last ', '') + ' ago',
        endLabel: 'Now',
        label: m.name + ' uptime over the ' + R.label.toLowerCase()
      });
    }

    /* checks table */
    var checks = DB.recentChecks();
    buildTable(UT.$('#checksTable'), [
      { key: 'time', label: 'Time' },
      { key: 'status', label: 'Status', html: true },
      { key: 'ms', label: 'Response', num: true },
      { key: 'code', label: 'HTTP', num: true }
    ], checks.map(function (c) {
      return {
        time: UT.fmtTime(c.ts) + ' · ' + UT.timeAgo(c.ts, now),
        status: UT.statusPill(c.status),
        ms: c.ms == null ? c.error : UT.fmtMs(c.ms),
        code: c.code
      };
    }));
  }

  function toolbarHTML() {
    var R = UT.RANGES[state.range];
    return '<div class="detail-toolbar">' +
      '<span class="detail-toolbar__label">Showing <strong>' + esc(R.label.toLowerCase()) + '</strong></span>' +
      '<div class="segmented" id="detailRange" role="group" aria-label="Time range">' +
        UT.RANGE_ORDER.map(function (r) {
          return '<button type="button" data-range="' + r + '" aria-pressed="' + String(r === state.range) + '"' + (r === state.range ? ' class="is-active"' : '') + '>' + r + '</button>';
        }).join('') +
      '</div>' +
    '</div>';
  }

  function renderAll() {
    now = Date.now();
    state.range = DB.getRange();
    root.innerHTML =
      headerHTML() +
      bannerHTML() +
      toolbarHTML() +
      '<div class="kpi-grid" aria-label="Monitor metrics">' + renderKpis() + '</div>' +
      chartGridHTML() +
      uptimeCardHTML() +
      lowerGridHTML() +
      checksCardHTML();

    mount();
  }

  /* ---------- Events ---------- */
  root.addEventListener('click', function (e) {
    var rangeBtn = e.target.closest('[data-range]');
    if (rangeBtn) {
      var r = rangeBtn.getAttribute('data-range');
      if (!UT.RANGES[r] || r === state.range) return;
      UT.$$('#detailRange button').forEach(function (b) { b.classList.toggle('is-active', b === rangeBtn); });
      DB.load(r).then(renderAll).catch(function (err) { renderAll(); UT.showError(err); });
      return;
    }

    var act = e.target.closest('[data-action]');
    if (!act) return;
    var action = act.getAttribute('data-action');

    if (action === 'toggle-chart') {
      state.chartView = state.chartView === 'table' ? 'chart' : 'table';
      renderAll();
      var t1 = UT.$('[data-action="toggle-chart"]');
      if (t1) t1.focus();
    } else if (action === 'toggle-strip') {
      state.stripView = state.stripView === 'table' ? 'bars' : 'table';
      renderAll();
      var t2 = UT.$('[data-action="toggle-strip"]');
      if (t2) t2.focus();
    } else if (action === 'toggle-pause') {
      if (!m.paused) {
        UT.shell.openPauseDialog(m);
        return;
      }
      UT.busy(act, DB.setPaused(m.id, false)).then(function () {
        UT.toast(m.name + ' monitoring resumed.', { type: 'info' });
      }).catch(UT.showError);
    } else if (action === 'check') {
      UT.busy(act, UT.shell.checkNow(m));
    } else if (action === 'duplicate') {
      UT.shell.openMonitorDialog(m, true);
    } else if (action === 'acknowledge') {
      UT.busy(act, DB.acknowledge(m.ongoingIncident.id)).then(function () {
        UT.toast('Acknowledged. Reminders and escalations have stopped.');
      }).catch(UT.showError);
    } else if (action === 'edit') {
      UT.shell.openMonitorDialog(m);
    } else if (action === 'delete') {
      UT.shell.confirm({
        title: 'Delete ' + m.name + '?',
        text: 'This removes its uptime history, alerts and incident records. This can’t be undone.',
        confirmLabel: 'Delete monitor',
        onConfirm: function () {
          DB.deleteMonitor(m.id, true).then(function () {
            UT.flash.set(m.name + ' deleted.', 'info');
            window.location.href = UT.url('dashboard');
          }).catch(UT.showError);
        }
      });
    }
  });

  document.addEventListener('uptimer:monitors-changed', function () {
    var next = DB.getMonitor(m.id);
    if (!next) return;
    m = next;
    document.title = m.name + ' — Uptimer';
    UT.shell.refreshChrome(crumbs());
    renderAll();
  });

  renderAll();
})();
