/* ==========================================================================
   Uptimer — dashboard.js
   Overview page: KPIs, response chart, slowest monitors, monitor list, incidents, SSL.
   ========================================================================== */
(function () {
  'use strict';

  var UT = window.UT;
  if (!UT) return;
  var esc = UT.esc;
  var DB = UT.DB;

  var ICON_ARROW = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>';
  var ICON_XCIRCLE = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg>';
  var ICON_ALERT = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>';
  var ICON_CHECKCIRCLE = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m8.5 12.2 2.4 2.4 4.6-4.9"/></svg>';

  var state = {
    range: DB.getRange(),
    filter: 'all',
    group: '',
    query: '',
    openMenu: null,
    respView: 'chart'
  };

  UT.shell.init({
    page: 'overview',
    crumbs: [{ label: DB.getWorkspace().name, href: UT.url('dashboard') }, { label: 'Overview' }]
  });

  /* ---------- Small helpers ---------- */
  function sample(values, n) {
    if (values.length <= n) return values.slice();
    var out = [];
    for (var i = 0; i < n; i++) out.push(values[Math.round((i * (values.length - 1)) / (n - 1))]);
    return out;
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

  /* ---------- Greeting ---------- */
  function renderGreeting() {
    var user = DB.getUser();
    var hour = Number(new Date().toLocaleTimeString('en-US', { hour: 'numeric', hourCycle: 'h23' }).slice(0, 2));
    var greet = hour < 12 ? 'Good morning' : hour < 18 ? 'Good afternoon' : 'Good evening';
    UT.$('#greeting').textContent = greet + ', ' + (String(user.name).trim().split(/\s+/)[0] || 'there');
    var today = new Date();
    UT.$('#todayLabel').textContent = today.toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric' });
  }

  /* ---------- Banner ---------- */
  function renderBanner() {
    var host = UT.$('#dashBanner');
    var active = DB.activeIncidents();
    var scheduler = DB.getScheduler();
    if (!scheduler.running && DB.getMonitors().length) {
      host.innerHTML = '<div class="app-banner app-banner--degraded">' +
        '<span class="app-banner__icon">' + ICON_ALERT + '</span>' +
        '<span class="app-banner__text"><strong>Checks aren’t running.</strong> ' +
          (scheduler.lastRunAt ? 'The last run was ' + esc(UT.timeAgo(scheduler.lastRunAt * 1000)) + '. ' : '') +
          (DB.getUser().isAdmin ? 'Make sure cron runs <code>php artisan schedule:run</code> every minute.' : 'Ask the admin of this server to look into it.') + '</span>' +
      '</div>';
      return;
    }
    if (!active.length) { host.innerHTML = ''; return; }
    active.sort(function (a, b) {
      if (a.impact !== b.impact) return a.impact === 'down' ? -1 : 1;
      return b.startTs - a.startTs;
    });
    var inc = active[0];
    var down = inc.impact === 'down';
    var more = active.length > 1 ? ' <span style="color:var(--text-2)">+' + (active.length - 1) + ' more ongoing</span>' : '';
    host.innerHTML =
      '<a class="app-banner app-banner--' + (down ? 'down' : 'degraded') + '" href="' + UT.url('monitors/') + encodeURIComponent(inc.monitorId) + '">' +
        '<span class="app-banner__icon">' + (down ? ICON_XCIRCLE : ICON_ALERT) + '</span>' +
        '<span class="app-banner__text"><strong>' + esc(inc.monitorName) + (down ? ' is down' : ' is degraded') + '</strong> — ' + esc(inc.cause || inc.title) + '. ' +
          (down ? 'Failing' : 'Degraded') + ' for ' + esc(UT.fmtDuration(inc.durationMin)) + '.' + more + '</span>' +
        '<span class="app-banner__cta">View monitor ' + ICON_ARROW + '</span>' +
      '</a>';
  }

  /* ---------- KPIs ---------- */
  function renderKpis() {
    var host = UT.$('#kpiGrid');
    var R = UT.RANGES[state.range];
    var ov = DB.overall(false);
    var prev = DB.overall(true);
    var monitors = DB.getMonitors();
    var active = monitors.filter(function (m) { return !m.paused; });
    var pausedCount = monitors.length - active.length;
    var activeInc = DB.activeIncidents();
    var downMonitorCount = monitors.filter(function (m) { return m.status === 'down'; }).length;
    var degMonitorCount = monitors.filter(function (m) { return m.status === 'degraded'; }).length;
    var upMonitorCount = monitors.filter(function (m) { return m.status === 'up'; }).length;
    var downInc = activeInc.filter(function (i) { return i.impact === 'down'; }).length;
    var degInc = activeInc.filter(function (i) { return i.impact === 'degraded'; }).length;

    /* 1 — Overall uptime (hero figure) */
    var upHTML;
    if (ov.activeCount > 0) {
      var du = prev.uptime != null && ov.uptime != null ? ov.uptime - prev.uptime : null;
      upHTML =
        '<div class="kpi kpi--hero">' +
          '<div class="kpi__label">Overall uptime</div>' +
          '<div class="kpi__main"><div class="kpi__value">' + esc(UT.fmtUptime(ov.uptime)) + '</div></div>' +
          '<div class="kpi__foot">' + deltaPill(du, 2, '%', true, 0.005) +
            '<span>across ' + ov.activeCount + ' active monitor' + (ov.activeCount === 1 ? '' : 's') + '</span></div>' +
        '</div>';
    } else {
      upHTML =
        '<div class="kpi kpi--hero"><div class="kpi__label">Overall uptime</div><div class="kpi__main"><div class="kpi__value">—</div></div>' +
        '<div class="kpi__foot"><span>No active monitors right now</span></div></div>';
    }

    /* 2 — Avg response time */
    var avgDiff = (ov.avgMs != null && prev.avgMs != null) ? ((ov.avgMs - prev.avgMs) / prev.avgMs) * 100 : null;
    var sparkVals = sample(ov.buckets.map(function (b) { return b.avgMs; }).filter(function (v) { return v != null; }), 12);
    var avgHTML =
      '<div class="kpi">' +
        '<div class="kpi__label">Avg response time</div>' +
        '<div class="kpi__main">' +
          '<div class="kpi__value">' + (ov.avgMs != null ? Math.round(ov.avgMs).toLocaleString('en-US') + '<small>ms</small>' : '—') + '</div>' +
          '<div class="kpi__spark" id="kpiSpark"></div>' +
        '</div>' +
        '<div class="kpi__foot">' + deltaPill(avgDiff, 1, '%', false, 0.5) + (avgDiff == null ? '' : '<span>vs ' + esc(R.prev) + '</span>') + '</div>' +
      '</div>';

    /* 3 — Active incidents */
    var incCls = activeInc.length ? (downInc ? ' kpi--alert' : ' kpi--warn') : '';
    var incFoot = activeInc.length
      ? '<span>' + downInc + ' outage' + (downInc === 1 ? '' : 's') + ' · ' + degInc + ' degraded</span>'
      : '<span>Everything looks quiet</span>';
    var incHTML =
      '<div class="kpi' + incCls + '">' +
        '<div class="kpi__label">Active incidents</div>' +
        '<div class="kpi__main"><div class="kpi__value">' + activeInc.length + '</div></div>' +
        '<div class="kpi__foot">' + (activeInc.length ? '<span class="kpi__delta kpi__delta--' + (downInc ? 'bad' : 'flat') + '">' + (downInc ? ICON_XCIRCLE : ICON_ALERT) + '<span>' + (downInc ? 'Action needed' : 'Monitoring') + '</span></span>' : '') + incFoot + '</div>' +
      '</div>';

    /* 4 — Monitors up */
    var monFoot = '<span>' + degMonitorCount + ' degraded · ' + downMonitorCount + ' down · ' + pausedCount + ' paused</span>';
    var monHTML =
      '<div class="kpi">' +
        '<div class="kpi__label">Monitors up</div>' +
        '<div class="kpi__main"><div class="kpi__value">' + upMonitorCount + '<small>of ' + monitors.length + '</small></div></div>' +
        '<div class="kpi__foot">' + monFoot + '</div>' +
      '</div>';

    host.innerHTML = upHTML + avgHTML + incHTML + monHTML;
    var sparkHost = UT.$('#kpiSpark');
    if (sparkHost && sparkVals.length > 1) UT.charts.sparkline(sparkHost, sparkVals, { width: 112, height: 36 });
  }

  /* ---------- Response time chart ---------- */
  function renderChart() {
    var R = UT.RANGES[state.range];
    var ov = DB.overall(false);
    var chartHost = UT.$('#respChart');
    var tableHost = UT.$('#respTable');
    var toggle = UT.$('#respToggle');
    var valid = ov.series.filter(function (p) { return p.ms != null; });
    var peak = valid.length ? Math.max.apply(null, valid.map(function (p) { return p.ms; })) : null;

    UT.$('#respSub').textContent = 'Average across all active monitors · ' + R.label.toLowerCase();
    UT.$('#respStat').innerHTML = valid.length
      ? '<strong>' + esc(UT.fmtMs(ov.avgMs)) + ' avg</strong><span>Peak ' + esc(UT.fmtMs(peak)) + '</span><span>' + valid.length + ' data points</span>'
      : '<span>No response data yet</span>';

    var isTable = state.respView === 'table';
    toggle.setAttribute('aria-pressed', String(isTable));
    toggle.innerHTML = isTable ? UT.icon('chart') + 'Chart view' : UT.icon('table') + 'Table view';

    if (isTable) {
      chartHost.hidden = true;
      tableHost.hidden = false;
      var rows = ov.series.slice().reverse().map(function (p) {
        var d = new Date(p.t);
        var time = d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) + ', ' + d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
        return {
          time: time,
          ms: p.ms == null ? (p.status === 'none' ? '—' : 'No response') : UT.fmtMs(p.ms),
          status: UT.statusPill(p.status, true)
        };
      });
      buildTable(tableHost, [
        { key: 'time', label: 'Time' },
        { key: 'ms', label: 'Avg response', num: true },
        { key: 'status', label: 'Status', html: true }
      ], rows);
    } else {
      tableHost.hidden = true;
      chartHost.hidden = false;
      if (!ov.activeCount || !valid.length) {
        chartHost.innerHTML = '<div class="chart-empty" style="height:280px">' + (ov.activeCount ? 'Response times appear here after the first checks.' : 'Add or resume a monitor to see response times.') + '</div>';
      } else {
        UT.charts.lineChart(chartHost, {
          points: ov.series,
          rangeKey: state.range,
          height: 292,
          avgMs: ov.avgMs,
          ariaLabel: 'Average response time over the ' + R.label.toLowerCase()
        });
      }
    }
  }

  /* ---------- Slowest monitors ---------- */
  function renderSlowest() {
    var R = UT.RANGES[state.range];
    UT.$('#slowestSub').textContent = 'Average response · ' + R.label.toLowerCase();
    var items = DB.getMonitors()
      .filter(function (m) { return !m.paused; })
      .map(function (m) { return { label: m.name, ms: DB.getAvgMs(m) }; })
      .filter(function (it) { return it.ms != null; })
      .sort(function (a, b) { return b.ms - a.ms; })
      .slice(0, 8);
    UT.charts.hBars(UT.$('#slowestBars'), items, { emptyText: 'No active monitors right now.' });
  }

  /* ---------- Monitors list ---------- */
  /* Names are trimmed, so no group can have this one. */
  var NO_GROUP = ' none';

  function isInGroup(m) { return !state.group || (m.group || NO_GROUP) === state.group; }

  function getFilteredMonitors(monitors) {
    var q = state.query.trim().toLowerCase();
    return monitors.filter(function (m) {
      if (state.filter !== 'all' && m.status !== state.filter) return false;
      if (!isInGroup(m)) return false;
      if (!q) return true;
      return (m.name + ' ' + m.host + ' ' + m.url + ' ' + (m.group || '')).toLowerCase().indexOf(q) !== -1;
    });
  }

  /* Only worth showing once there is more than one choice. */
  function renderGroupFilter(monitors) {
    var select = UT.$('#groupFilter');
    var groups = monitors.map(function (m) { return m.group; })
      .filter(function (g, i, all) { return g && all.indexOf(g) === i; })
      .sort(function (a, b) { return a.localeCompare(b); });
    var options = groups.map(function (g) { return [g, g]; });
    if (monitors.some(function (m) { return !m.group; })) options.push([NO_GROUP, 'No group']);
    if (!options.some(function (o) { return o[0] === state.group; })) state.group = '';

    var signature = JSON.stringify(options);
    if (select.getAttribute('data-options') !== signature) {
      select.innerHTML = [['', 'All groups']].concat(options).map(function (o) {
        return '<option value="' + esc(o[0]) + '">' + esc(o[1]) + '</option>';
      }).join('');
      select.setAttribute('data-options', signature);
    }
    select.value = state.group;
    select.hidden = options.length < 2;
  }

  function rowHTML(m, R) {
    var up = DB.getUptime(m);
    var avg = DB.getAvgMs(m);
    var open = state.openMenu === m.id;
    var idAttr = esc(m.id);
    return '<div class="monitor-row" data-id="' + idAttr + '">' +
      '<a class="mr-main" href="' + UT.url('monitors/') + encodeURIComponent(m.id) + '">' +
        '<span class="tile tile--' + esc(m.hue) + '" aria-hidden="true">' + esc(m.tile) + '</span>' +
        '<span class="mr-name"><strong>' + esc(m.name) + '</strong><small>' + esc(m.host) + '</small></span>' +
      '</a>' +
      '<div class="mr-status">' + UT.statusPill(m.status) + (m.pausedUntil ? '<small>Until ' + esc(UT.fmtUntil(m.pausedUntil)) + '</small>' : '') + '</div>' +
      '<div class="mr-uptime">' +
        '<span class="mr-pct">' + esc(UT.fmtUptime(up)) + '</span>' +
        '<div class="mr-strip" data-strip-for="' + idAttr + '"></div>' +
      '</div>' +
      '<div class="mr-ms">' + (avg == null ? '—' : esc(UT.fmtMs(avg))) + '</div>' +
      '<button class="icon-btn mr-menu" type="button" data-menu="' + idAttr + '" aria-label="Actions for ' + esc(m.name) + '" aria-haspopup="menu" aria-expanded="' + String(open) + '">' + UT.icon('more') + '</button>' +
      (open ? menuHTML(m) : '') +
    '</div>';
  }

  function menuHTML(m) {
    return '<div class="row-menu" role="menu" data-menu-for="' + esc(m.id) + '">' +
      '<a role="menuitem" href="' + UT.url('monitors/') + encodeURIComponent(m.id) + '">' + UT.icon('external') + 'View details</a>' +
      '<button role="menuitem" type="button" data-action="toggle-pause">' + UT.icon(m.paused ? 'play' : 'pause') + (m.paused ? 'Resume monitoring' : 'Pause monitoring…') + '</button>' +
      (m.paused ? '' : '<button role="menuitem" type="button" data-action="check">' + UT.icon('refresh') + 'Check now</button>') +
      '<button role="menuitem" type="button" data-action="edit">' + UT.icon('edit') + 'Edit monitor</button>' +
      '<button role="menuitem" type="button" data-action="duplicate">' + UT.icon('layers') + 'Duplicate</button>' +
      '<button role="menuitem" type="button" data-action="copy">' + UT.icon('copy') + 'Copy URL</button>' +
      '<div class="row-menu__divider"></div>' +
      '<button role="menuitem" type="button" class="is-danger" data-action="delete">' + UT.icon('trash') + 'Delete monitor</button>' +
    '</div>';
  }

  function renderMonitors() {
    var monitors = DB.getMonitors();
    var R = UT.RANGES[state.range];
    renderGroupFilter(monitors);
    var filtered = getFilteredMonitors(monitors);
    var inGroup = monitors.filter(isInGroup);
    var listEl = UT.$('#monitorList');

    /* counts */
    var counts = { all: inGroup.length, up: 0, degraded: 0, down: 0, paused: 0 };
    inGroup.forEach(function (m) { counts[m.status] = (counts[m.status] || 0) + 1; });
    var filters = [['all', 'All'], ['up', 'Up'], ['degraded', 'Degraded'], ['down', 'Down'], ['paused', 'Paused']];
    if (counts.pending) filters.push(['pending', 'Checking']);
    UT.$('#statusFilters').innerHTML = filters.map(function (f) {
      return '<button class="filter-chip' + (state.filter === f[0] ? ' is-active' : '') + '" type="button" data-filter="' + f[0] + '" aria-pressed="' + String(state.filter === f[0]) + '">' +
        f[1] + ' <b>' + counts[f[0]] + '</b></button>';
    }).join('');

    UT.$('#monitorCount').textContent = String(monitors.length);
    UT.$('#uptimeColLabel').textContent = 'Uptime · ' + R.label.toLowerCase();

    if (!monitors.length) {
      listEl.innerHTML =
        '<div class="monitors-empty">' +
          '<span class="monitors-empty__icon">' + UT.icon('monitor') + '</span>' +
          '<strong>No monitors yet</strong>' +
          '<p>Add your first endpoint and Uptimer will start checking it right away.</p>' +
          '<button class="btn btn-dark btn-sm" type="button" data-new-monitor>' + UT.icon('plus') + 'Add your first monitor</button>' +
        '</div>';
      UT.$('#monitorsFoot').innerHTML = '';
      return;
    }

    if (!filtered.length) {
      listEl.innerHTML =
        '<div class="monitors-empty">' +
          '<span class="monitors-empty__icon">' + UT.icon('search') + '</span>' +
          '<strong>No monitors match</strong>' +
          '<p>Try a different search term or clear the filters to see everything again.</p>' +
          '<button class="btn btn-outline btn-sm" type="button" id="clearFilters">Clear filters</button>' +
        '</div>';
      UT.$('#monitorsFoot').innerHTML = '';
      return;
    }

    listEl.innerHTML = filtered.map(function (m) { return rowHTML(m, R); }).join('');

    var map = {};
    monitors.forEach(function (m) { map[m.id] = m; });
    UT.$$('[data-strip-for]', listEl).forEach(function (el) {
      var m = map[el.getAttribute('data-strip-for')];
      if (!m) return;
      UT.charts.barStrip(el, DB.getBuckets(m), {
        variant: 'mini',
        rangeKey: state.range,
        label: m.name + ' uptime over the ' + R.label.toLowerCase()
      });
    });

    var foot = UT.$('#monitorsFoot');
    foot.innerHTML = '<span>Showing ' + filtered.length + ' of ' + monitors.length + ' monitor' + (monitors.length === 1 ? '' : 's') + '</span>' +
      '<span>Hover or focus a strip and use ← → to inspect</span>';
  }

  /* ---------- Recent incidents ---------- */
  function renderRecentIncidents() {
    var host = UT.$('#recentIncidents');
    var items = DB.allIncidents().slice(0, 3);
    if (!items.length) {
      host.innerHTML = '<div class="monitors-empty" style="padding:24px 10px 26px"><span class="monitors-empty__icon">' + UT.icon('checkCircle') + '</span><strong>No incidents yet</strong><p>When a monitor changes state, you’ll see it here.</p></div>';
      return;
    }
    host.innerHTML = items.map(function (inc) {
      var ongoing = inc.ongoing && !inc.recovered;
      var kind = ongoing ? inc.impact : 'resolved';
      var icon = kind === 'down' ? ICON_XCIRCLE : kind === 'degraded' ? ICON_ALERT : ICON_CHECKCIRCLE;
      var detail = ongoing
        ? inc.monitorName + ' · Ongoing for ' + UT.fmtDuration(inc.durationMin)
        : inc.monitorName + ' · Resolved in ' + UT.fmtDuration(inc.durationMin) + ' · ' + UT.timeAgo(inc.endTs);
      return '<a class="incident-mini" href="' + UT.url('monitors/') + encodeURIComponent(inc.monitorId) + '">' +
        '<span class="incident-mini__icon incident-mini__icon--' + kind + '">' + icon + '</span>' +
        '<span class="incident-mini__body"><strong>' + esc(inc.title) + '</strong><small>' + esc(detail) + '</small></span>' +
        '<span class="incident-mini__time">' + (ongoing ? esc(UT.timeAgo(inc.startTs)) : inc.ongoing ? 'Recovered' : 'Resolved') + '</span>' +
      '</a>';
    }).join('');
  }

  /* ---------- SSL certificates ---------- */
  function sslText(days) {
    return days < 0 ? 'Expired' : days + (days === 1 ? ' day left' : ' days left');
  }

  function renderCerts() {
    var host = UT.$('#certList');
    var monitors = DB.getMonitors().filter(function (m) { return m.sslDays != null; }).sort(function (a, b) { return a.sslDays - b.sslDays; }).slice(0, 4);
    if (!monitors.length) {
      host.innerHTML = '<p style="font-size:13px;color:var(--text-3)">No certificates to watch yet.</p>';
      return;
    }
    host.innerHTML = monitors.map(function (m) {
      var warn = m.sslDays <= 30;
      var pct = Math.max(4, Math.min(100, Math.round((m.sslDays / 120) * 100)));
      var expires = new Date(m.sslExpires);
      return '<div class="cert-row">' +
        '<div class="cert-row__top">' +
          '<span class="cert-row__name">' + esc(m.name) + '<small>' + esc(m.host) + '</small></span>' +
          '<span class="cert-row__days' + (warn ? ' is-warn' : '') + '">' + (warn ? UT.icon('alert') : '') + sslText(m.sslDays) + '</span>' +
        '</div>' +
        '<div class="meter' + (warn ? ' meter--warn' : '') + '" role="img" aria-label="Certificate for ' + esc(m.host) + ' expires in ' + m.sslDays + ' days"><i style="width:' + pct + '%"></i></div>' +
        '<div class="cert-row__meta"><span>' + esc(m.sslIssuer || 'Certificate') + '</span><span>Expires ' + esc(expires.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })) + '</span></div>' +
      '</div>';
    }).join('');
  }

  /* ---------- Full render ---------- */
  function renderAll() {
    state.range = DB.getRange();
    UT.$$('#rangeControl button').forEach(function (b) {
      var on = b.getAttribute('data-range') === state.range;
      b.setAttribute('aria-pressed', String(on));
      b.classList.toggle('is-active', on);
    });
    renderBanner();
    renderKpis();
    renderChart();
    renderSlowest();
    renderMonitors();
    renderRecentIncidents();
    renderCerts();
  }

  /* ---------- Events ---------- */
  UT.$$('#rangeControl button').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var r = btn.getAttribute('data-range');
      if (!UT.RANGES[r] || r === state.range) return;
      state.range = r;
      state.openMenu = null;
      UT.$$('#rangeControl button').forEach(function (b) { b.classList.toggle('is-active', b === btn); });
      DB.load(r).then(renderAll).catch(function (err) { renderAll(); UT.showError(err); });
    });
  });

  UT.$('#monitorSearch').addEventListener('input', UT.debounce(function (e) {
    state.query = e.target.value;
    state.openMenu = null;
    renderMonitors();
  }, 90));

  UT.$('#statusFilters').addEventListener('click', function (e) {
    var chip = e.target.closest('[data-filter]');
    if (!chip) return;
    state.filter = chip.getAttribute('data-filter');
    state.openMenu = null;
    renderMonitors();
  });

  UT.$('#groupFilter').addEventListener('change', function (e) {
    state.group = e.target.value;
    state.openMenu = null;
    renderMonitors();
  });

  UT.$('#respToggle').addEventListener('click', function () {
    state.respView = state.respView === 'table' ? 'chart' : 'table';
    renderChart();
  });

  UT.$('#monitorList').addEventListener('click', function (e) {
    var clear = e.target.closest('#clearFilters');
    if (clear) {
      state.filter = 'all';
      state.group = '';
      state.query = '';
      UT.$('#monitorSearch').value = '';
      renderMonitors();
      return;
    }

    var menuBtn = e.target.closest('[data-menu]');
    if (menuBtn) {
      e.preventDefault();
      var mid = menuBtn.getAttribute('data-menu');
      state.openMenu = state.openMenu === mid ? null : mid;
      renderMonitors();
      var again = UT.$('#monitorList [data-menu="' + mid + '"]');
      if (again && state.openMenu === mid) again.focus();
      return;
    }

    var actionEl = e.target.closest('[data-action]');
    if (!actionEl) return;
    var row = actionEl.closest('.monitor-row');
    if (!row) return;
    var id = row.getAttribute('data-id');
    var m = DB.getMonitor(id);
    if (!m) return;
    var action = actionEl.getAttribute('data-action');

    if (action === 'toggle-pause') {
      state.openMenu = null;
      renderMonitors();
      if (!m.paused) {
        UT.shell.openPauseDialog(m);
        return;
      }
      DB.setPaused(id, false).then(function () {
        UT.toast(m.name + ' monitoring resumed.', { type: 'info' });
      }).catch(UT.showError);
    } else if (action === 'check') {
      state.openMenu = null;
      renderMonitors();
      UT.toast('Checking ' + m.name + '…', { type: 'info' });
      UT.shell.checkNow(m);
    } else if (action === 'duplicate') {
      state.openMenu = null;
      renderMonitors();
      UT.shell.openMonitorDialog(m, true);
    } else if (action === 'edit') {
      state.openMenu = null;
      renderMonitors();
      UT.shell.openMonitorDialog(m);
    } else if (action === 'copy') {
      state.openMenu = null;
      renderMonitors();
      UT.copyText(m.url).then(function () {
        UT.toast('URL copied to clipboard.', { type: 'info' });
      }).catch(function () {
        UT.toast('Couldn’t copy automatically — ' + m.url, { type: 'error' });
      });
    } else if (action === 'delete') {
      state.openMenu = null;
      renderMonitors();
      UT.shell.confirm({
        title: 'Delete ' + m.name + '?',
        text: 'This removes its uptime history, alerts and incident records. This can’t be undone.',
        confirmLabel: 'Delete monitor',
        onConfirm: function () {
          DB.deleteMonitor(id).then(function () {
            UT.toast(m.name + ' deleted.', { type: 'info' });
          }).catch(UT.showError);
        }
      });
    }
  });

  document.addEventListener('click', function (e) {
    if (!state.openMenu) return;
    if (e.target.closest('.row-menu') || e.target.closest('[data-menu]')) return;
    state.openMenu = null;
    renderMonitors();
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && state.openMenu) {
      state.openMenu = null;
      renderMonitors();
    }
  });

  document.addEventListener('uptimer:monitors-changed', function () {
    state.openMenu = null;
    renderAll();
  });

  document.addEventListener('visibilitychange', function () {
    // keep the page tidy if it is left open across midnight
    if (!document.hidden) renderGreeting();
  });

  renderGreeting();
  renderAll();
})();
