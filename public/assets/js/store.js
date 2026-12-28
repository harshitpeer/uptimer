/* ==========================================================================
   Uptimer — store.js
   Holds what the server sent for this page, and sends changes back.
   ========================================================================== */
(function () {
  'use strict';

  var UT = window.UT;
  var state = UT.data;
  var source = document.body.getAttribute('data-source');

  var RANGES = {
    '24h': { key: '24h', label: 'Last 24 hours', short: '24h', ms: 86400000, bucketMs: 3600000, pointMs: 1800000, prev: 'previous day' },
    '7d': { key: '7d', label: 'Last 7 days', short: '7d', ms: 7 * 86400000, bucketMs: 6 * 3600000, pointMs: 2 * 3600000, prev: 'previous week' },
    '30d': { key: '30d', label: 'Last 30 days', short: '30d', ms: 30 * 86400000, bucketMs: 86400000, pointMs: 8 * 3600000, prev: 'previous 30 days' },
    '90d': { key: '90d', label: 'Last 90 days', short: '90d', ms: 90 * 86400000, bucketMs: 86400000, pointMs: 86400000, prev: 'previous 90 days' }
  };
  var CHANNEL_ICONS = { email: 'mail', slack: 'slackHash', sms: 'message', webhook: 'webhook', pagerduty: 'bell' };

  /* ---------- Incidents ---------- */
  function hydrateIncident(inc) {
    return Object.assign({}, inc, {
      durationMin: ((inc.endTs || Date.now()) - inc.startTs) / 60000,
      endTs: inc.endTs || Date.now()
    });
  }

  function allIncidents() { return (state.incidents || []).map(hydrateIncident); }

  /* Still happening, as opposed to recovered and being watched. */
  function activeIncidents() {
    return allIncidents().filter(function (i) { return i.ongoing && !i.recovered; });
  }

  /* ---------- Monitors ---------- */
  function decorate(m) {
    var incidents = allIncidents().filter(function (i) { return i.monitorId === m.id; });
    return Object.assign({}, m, {
      incidents: incidents,
      ongoingIncident: m.paused ? null : incidents.filter(function (i) { return i.ongoing; })[0] || null
    });
  }

  function getMonitors() { return (state.monitors || []).map(decorate); }
  function getMonitor(id) { return getMonitors().filter(function (m) { return m.id === id; })[0] || null; }

  /* ---------- Metrics: rows arrive as [uptime, average ms, status] ---------- */
  function metrics(m) { return (state.metrics && state.metrics.monitors[m.id]) || null; }

  function expand(rows, sizeMs) {
    var start = state.metrics.start * 1000, now = Date.now();
    return rows.map(function (row, i) {
      var from = start + i * sizeMs, to = from + sizeMs;
      return {
        start: from, end: to, t: i === rows.length - 1 ? now : from + sizeMs / 2,
        uptime: row[0], avgMs: row[1], ms: row[1], status: row[2]
      };
    });
  }

  function getBuckets(m) {
    var d = metrics(m);
    return d ? expand(d.buckets, RANGES[state.metrics.range].bucketMs) : [];
  }

  function getSeries(m) {
    var d = metrics(m);
    return d ? expand(d.points, RANGES[state.metrics.range].pointMs) : [];
  }

  function mean(values) {
    var known = values.filter(function (v) { return v != null; });
    return known.length ? known.reduce(function (a, b) { return a + b; }, 0) / known.length : null;
  }

  function worst(statuses) {
    return ['down', 'degraded', 'up'].filter(function (s) { return statuses.indexOf(s) !== -1; })[0] || 'none';
  }

  function combine(lists) {
    if (!lists.length) return [];
    return lists[0].map(function (first, i) {
      var column = lists.map(function (list) { return list[i]; });
      var avg = mean(column.map(function (c) { return c.avgMs; }));
      return Object.assign({}, first, {
        uptime: mean(column.map(function (c) { return c.uptime; })),
        avgMs: avg, ms: avg == null ? null : Math.round(avg),
        status: worst(column.map(function (c) { return c.status; }))
      });
    });
  }

  /* Every monitor counts equally, however often it is checked. */
  function overall(prev) {
    var active = getMonitors().filter(function (m) { return !m.paused && metrics(m); });
    var totals = active.map(function (m) { return prev ? metrics(m).previous : metrics(m); });
    return {
      activeCount: active.length,
      uptime: mean(totals.map(function (t) { return t.uptime; })),
      avgMs: mean(totals.map(function (t) { return t.avgMs; })),
      series: prev ? [] : combine(active.map(getSeries)),
      buckets: prev ? [] : combine(active.map(getBuckets))
    };
  }

  /* ---------- Loading and saving ---------- */
  var requested = 0;

  function load(range) {
    var id = ++requested;
    var wanted = range || (state.metrics && state.metrics.range);
    return UT.api('GET', source + (wanted && state.metrics ? '?range=' + wanted : '')).then(function (fresh) {
      if (id !== requested) return; // a newer request has overtaken this one
      Object.assign(state, fresh);
    });
  }

  function changed(detail) {
    return load().then(function () {
      document.dispatchEvent(new CustomEvent('uptimer:monitors-changed', { detail: detail || {} }));
    });
  }

  function mutate(method, path, body, detail) {
    return UT.api(method, path, body).then(function (result) {
      if (detail && detail.leaving) return result;
      return changed(detail).then(function () { return result; });
    });
  }

  function monitorPath(id) { return 'app/monitors/' + encodeURIComponent(id); }

  /* ---------- Live updates ---------- */
  function isBusy() {
    return document.hidden || document.querySelector('dialog[open], .row-menu, details.inc-post[open]') ||
      (/^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName) && !document.activeElement.hasAttribute('data-allow-refresh')) ||
      document.querySelector('.chart-wrap:hover, .strip-wrap:hover');
  }

  if (source && document.body.hasAttribute('data-live')) {
    setInterval(function () {
      if (!isBusy()) changed({ action: 'tick' }).catch(function () { /* the next tick tries again */ });
    }, 30000);
  }

  UT.RANGES = RANGES;
  UT.RANGE_ORDER = ['24h', '7d', '30d', '90d'];
  UT.channel = function (id) {
    var known = (state.channels || []).filter(function (c) { return c.id === id; })[0];
    return { label: known ? known.label : id, icon: CHANNEL_ICONS[id] || 'bell' };
  };

  UT.DB = {
    getMonitors: getMonitors,
    getMonitor: getMonitor,
    getSeries: getSeries,
    getBuckets: getBuckets,
    getUptime: function (m, prev) { var d = metrics(m); return d ? (prev ? d.previous.uptime : d.uptime) : null; },
    getAvgMs: function (m, prev) { var d = metrics(m); return d ? (prev ? d.previous.avgMs : d.avgMs) : null; },
    getRange: function () { return state.metrics.range; },
    getProfile: function () { return state.profile; },
    recentChecks: function () { return state.checks || []; },
    overall: overall,
    allIncidents: allIncidents,
    activeIncidents: activeIncidents,
    getUser: function () { return state.user; },
    getWorkspace: function () { return state.workspace; },
    getWorkspaces: function () { return state.workspaces; },
    getLimits: function () { return state.limits; },
    getChannels: function () { return state.channels; },
    getGroups: function () { return state.groups; },
    getIntervals: function () { return state.intervals; },
    getScheduler: function () { return state.scheduler; },
    usage: function () {
      var checks = 0;
      state.monitors.forEach(function (m) { if (!m.paused) checks += Math.round(86400 / Math.max(m.interval, state.limits.minIntervalSec)); });
      var limit = state.limits.monitors;
      return { used: state.monitors.length, limit: limit, pct: Math.min(100, Math.round((state.monitors.length / limit) * 100)), checksPerDay: checks };
    },
    load: load,
    refresh: changed,
    addMonitor: function (data) { return mutate('POST', 'app/monitors', data, { action: 'created' }); },
    updateMonitor: function (id, data) { return mutate('PATCH', monitorPath(id), data, { id: id, action: 'updated' }); },
    setPaused: function (id, paused, until) { return mutate('PUT', monitorPath(id) + '/paused', { paused: paused, until: until ? new Date(until).toISOString() : null }, { id: id, action: 'paused' }); },
    checkNow: function (id) { return mutate('POST', monitorPath(id) + '/check', undefined, { id: id, action: 'checked' }); },
    deleteMonitor: function (id, leaving) { return mutate('DELETE', monitorPath(id), undefined, { id: id, action: 'deleted', leaving: leaving }); },
    acknowledge: function (id) { return mutate('POST', 'app/incidents/' + encodeURIComponent(id) + '/acknowledge'); },
    postUpdate: function (id, status, body) { return mutate('POST', 'app/incidents/' + encodeURIComponent(id) + '/updates', { status: status, body: body }); }
  };
})();
