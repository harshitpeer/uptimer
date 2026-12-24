/* ==========================================================================
   Uptimer — incidents.js
   Incident history page: summary tiles, filters, grouped timeline.
   ========================================================================== */
(function () {
  'use strict';

  var UT = window.UT;
  if (!UT) return;
  var esc = UT.esc;
  var DB = UT.DB;

  UT.shell.init({
    page: 'incidents',
    crumbs: [{ label: DB.getWorkspace().name, href: UT.url('dashboard') }, { label: 'Incidents' }]
  });

  var state = { filter: 'all' };
  var now = Date.now();

  function titleCaseMonth(ts) {
    return new Date(ts).toLocaleDateString('en-US', { timeZone: UT.tz, month: 'long', year: 'numeric' });
  }

  function preciseDuration(minutes) {
    var sec = Math.round(minutes * 60);
    if (sec < 60) return sec + 's';
    var m = Math.floor(sec / 60), s = sec % 60;
    if (m < 60) return m + 'm' + (s ? ' ' + s + 's' : '');
    var h = Math.floor(m / 60);
    return h + 'h ' + (m % 60) + 'm';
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

  /* Acknowledge, and tell people what is going on */
  function actionsHTML(inc) {
    var statuses = ['Investigating', 'Identified', 'Monitoring'].concat(inc.recovered ? ['Resolved'] : []);
    return '<details class="inc-post">' +
      '<summary class="btn btn-outline btn-sm">' + UT.icon('edit') + 'Post an update</summary>' +
      '<form data-post novalidate>' +
        '<select class="select" name="status" aria-label="Status">' + statuses.map(function (s) { return '<option>' + s + '</option>'; }).join('') + '</select>' +
        '<textarea class="textarea" name="body" maxlength="2000" aria-label="Update" placeholder="What do you know so far? Subscribers get this by email."></textarea>' +
        '<button class="btn btn-dark btn-sm" type="submit">Post update</button>' +
      '</form>' +
    '</details>' +
    (inc.acknowledgedBy || inc.recovered ? '' : '<button class="btn btn-dark btn-sm inc-ack" type="button" data-ack>' + UT.icon('check') + 'Acknowledge</button>');
  }

  function cardHTML(inc) {
    var ongoing = inc.status === 'ongoing';
    var watching = ongoing && inc.recovered;
    var iconKind = watching ? 'resolved' : ongoing ? inc.impact : 'resolved';
    var icon = iconKind === 'down' ? 'xCircle' : iconKind === 'degraded' ? 'alert' : 'checkCircle';
    var pillCls = watching ? 'info' : ongoing ? (inc.impact === 'down' ? 'down' : 'degraded') : 'up';
    var pillIcon = watching ? 'eye' : ongoing ? (inc.impact === 'down' ? 'xCircle' : 'alert') : 'checkCircle';
    var pillLabel = watching ? 'Monitoring' : ongoing ? 'Ongoing' : 'Resolved';
    var impactLabel = inc.impact === 'down' ? 'Outage' : 'Degraded performance';
    var meta = '<a class="inc-card__monitor" href="' + UT.url('monitors/') + encodeURIComponent(inc.monitorId) + '">' + esc(inc.monitorName) + '</a>' +
      '<span>' + esc(impactLabel) + '</span>' +
      '<span>' + esc(UT.fmtDate(inc.startTs, { month: 'short', day: 'numeric' })) + ' at ' + esc(UT.fmtTime(inc.startTs)) + '</span>' +
      '<span>' + (watching ? 'Recovered after ' + esc(UT.fmtDuration(inc.durationMin)) : ongoing ? 'Ongoing for ' + esc(UT.fmtDuration(inc.durationMin)) : 'Resolved in ' + esc(UT.fmtDuration(inc.durationMin))) + '</span>' +
      (inc.cause ? '<span>Cause: ' + esc(inc.cause) + '</span>' : '') +
      (inc.acknowledgedBy ? '<span>Acknowledged by ' + esc(inc.acknowledgedBy) + '</span>' : '');

    var updates;
    if (ongoing) {
      updates = timelineHTML(inc) + actionsHTML(inc);
    } else {
      updates = '<details class="inc-updates">' +
        '<summary>View update history (' + inc.updates.length + ') ' +
          '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>' +
        '</summary>' +
        '<div class="inc-updates__body">' + timelineHTML(inc) + '</div>' +
      '</details>';
    }

    return '<article class="inc-card inc-card--' + (ongoing ? 'ongoing' : 'resolved') + ' inc-card--' + inc.impact + '" data-id="' + esc(inc.id) + '">' +
      '<div class="inc-card__head">' +
        '<div class="inc-card__title-wrap">' +
          '<span class="inc-card__icon inc-card__icon--' + iconKind + '" aria-hidden="true">' + UT.icon(icon) + '</span>' +
          '<div><h3>' + esc(inc.title) + '</h3><div class="inc-card__meta">' + meta + '</div></div>' +
        '</div>' +
        '<span class="status status--' + pillCls + '">' + UT.icon(pillIcon) + pillLabel + '</span>' +
      '</div>' +
      '<p class="inc-card__summary">' + esc(inc.summary) + '</p>' +
      updates +
    '</article>';
  }

  function renderStats(all) {
    var ongoing = all.filter(function (i) { return i.ongoing && !i.recovered; });
    var resolved = all.filter(function (i) { return i.status === 'resolved'; });
    var outages = ongoing.filter(function (i) { return i.impact === 'down'; }).length;
    var degraded = ongoing.length - outages;
    var mttrText = '—';
    if (resolved.length) {
      var totalMin = resolved.reduce(function (sum, i) { return sum + i.durationMin; }, 0);
      mttrText = preciseDuration(totalMin / resolved.length);
    }
    var monitorCount = new Set(resolved.map(function (i) { return i.monitorId; })).size;
    var host = UT.$('#incStats');
    host.innerHTML =
      '<div class="kpi' + (ongoing.length ? (outages ? ' kpi--alert' : ' kpi--warn') : '') + '">' +
        '<div class="kpi__label">Ongoing incidents</div>' +
        '<div class="kpi__main"><div class="kpi__value">' + ongoing.length + '</div></div>' +
        '<div class="kpi__foot">' + (ongoing.length ? '<span>' + outages + ' outage' + (outages === 1 ? '' : 's') + ' · ' + degraded + ' degraded</span>' : '<span>Nothing active right now</span>') + '</div>' +
      '</div>' +
      '<div class="kpi">' +
        '<div class="kpi__label">Resolved incidents</div>' +
        '<div class="kpi__main"><div class="kpi__value">' + resolved.length + '</div></div>' +
        '<div class="kpi__foot"><span>Across ' + monitorCount + ' monitor' + (monitorCount === 1 ? '' : 's') + ' in the last 90 days</span></div>' +
      '</div>' +
      '<div class="kpi">' +
        '<div class="kpi__label">Mean time to resolve</div>' +
        '<div class="kpi__main"><div class="kpi__value">' + esc(mttrText) + '</div></div>' +
        '<div class="kpi__foot"><span>Average across ' + resolved.length + ' resolved incident' + (resolved.length === 1 ? '' : 's') + '</span></div>' +
      '</div>';
  }

  function renderFilters(all) {
    var counts = {
      all: all.length,
      ongoing: all.filter(function (i) { return i.status === 'ongoing'; }).length,
      resolved: all.filter(function (i) { return i.status === 'resolved'; }).length
    };
    var defs = [['all', 'All'], ['ongoing', 'Ongoing'], ['resolved', 'Resolved']];
    UT.$('#incFilters').innerHTML = defs.map(function (d) {
      return '<button class="filter-chip' + (state.filter === d[0] ? ' is-active' : '') + '" type="button" data-filter="' + d[0] + '" aria-pressed="' + String(state.filter === d[0]) + '">' +
        d[1] + ' <b>' + counts[d[0]] + '</b></button>';
    }).join('');
  }

  function renderList(all) {
    var host = UT.$('#incList');
    var list = all.filter(function (i) {
      if (state.filter === 'ongoing') return i.status === 'ongoing';
      if (state.filter === 'resolved') return i.status === 'resolved';
      return true;
    });
    if (!list.length) {
      host.innerHTML = '<div class="card" style="padding:48px 24px;text-align:center">' +
        '<div class="monitors-empty" style="padding:0">' +
          '<span class="monitors-empty__icon">' + UT.icon('checkCircle') + '</span>' +
          '<strong>' + (all.length ? 'No ' + state.filter + ' incidents' : 'No incidents yet') + '</strong>' +
          '<p>' + (all.length ? 'Try a different filter to see the rest of your incident history.' : 'When a monitor changes state, the full timeline will appear here.') + '</p>' +
        '</div>' +
      '</div>';
      return;
    }

    var html = '';
    var ongoing = list.filter(function (i) { return i.status === 'ongoing'; });
    if (ongoing.length) {
      html += '<div class="inc-group"><div class="inc-group__title">Ongoing <b>' + ongoing.length + '</b></div>' + ongoing.map(cardHTML).join('') + '</div>';
    }

    var resolved = list.filter(function (i) { return i.status === 'resolved'; });
    if (resolved.length) {
      var groups = [];
      var map = {};
      resolved.forEach(function (inc) {
        var key = titleCaseMonth(inc.startTs);
        if (!map[key]) { map[key] = []; groups.push(key); }
        map[key].push(inc);
      });
      groups.forEach(function (g) {
        html += '<div class="inc-group"><div class="inc-group__title">' + esc(g) + ' <b>' + map[g].length + '</b></div>' + map[g].map(cardHTML).join('') + '</div>';
      });
    }
    host.innerHTML = html;
  }

  function renderAll() {
    now = Date.now();
    var all = DB.allIncidents();
    renderStats(all);
    renderFilters(all);
    renderList(all);
  }

  UT.$('#incFilters').addEventListener('click', function (e) {
    var chip = e.target.closest('[data-filter]');
    if (!chip) return;
    state.filter = chip.getAttribute('data-filter');
    renderAll();
  });

  function incidentOf(el) { return el.closest('.inc-card').getAttribute('data-id'); }

  UT.$('#incList').addEventListener('click', function (e) {
    var ack = e.target.closest('[data-ack]');
    if (!ack) return;
    UT.busy(ack, DB.acknowledge(incidentOf(ack))).then(function () {
      UT.toast('Acknowledged. Reminders and escalations have stopped.');
    }).catch(UT.showError);
  });

  UT.$('#incList').addEventListener('submit', function (e) {
    e.preventDefault();
    var form = e.target;
    var body = form.elements.body;
    if (!body.value.trim()) { body.focus(); return; }
    UT.busy(form.querySelector('button'), DB.postUpdate(incidentOf(form), form.elements.status.value, body.value.trim())).then(function () {
      UT.toast('Update posted.');
    }).catch(UT.showError);
  });

  document.addEventListener('uptimer:monitors-changed', renderAll);

  renderAll();
})();
