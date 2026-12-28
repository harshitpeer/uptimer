/* ==========================================================================
   Uptimer — status.js
   Public status page, drawn from what the server sent.
   ========================================================================== */
(function () {
  'use strict';
  var UT = window.UT;
  if (!UT || !UT.DB) return;

  var esc = UT.esc;
  var now = Date.now();
  var name = UT.data.name;

  var monitors = UT.DB.getMonitors();
  var allIncidents = UT.DB.allIncidents();
  var ongoing = allIncidents.filter(function (i) { return i.ongoing; });
  var resolved = allIncidents.filter(function (i) { return i.status === 'resolved'; });

  function fmtFullDate(ts) {
    return UT.fmtDate(ts, { month: 'short', day: 'numeric', year: 'numeric' });
  }

  /* ---------- Hero banner ---------- */
  function renderHero() {
    var host = UT.$('#statusHero');
    var downCount = monitors.filter(function (m) { return m.status === 'down'; }).length;
    var degCount = monitors.filter(function (m) { return m.status === 'degraded'; }).length;
    var kind, icon, title, desc;
    if (downCount > 0) {
      kind = 'down'; icon = 'xCircle'; title = 'Partial outage';
      desc = downCount === 1 ? 'One service is currently unavailable.' : downCount + ' services are currently unavailable.';
      if (degCount > 0) desc += ' Others are running slower than normal.';
      desc += ' We’re on it — see the updates below.';
    } else if (degCount > 0) {
      kind = 'degraded'; icon = 'alert'; title = 'Degraded performance';
      desc = degCount === 1 ? 'One service is responding slower than normal.' : degCount + ' services are responding slower than normal.';
      desc += ' We’re investigating — see the updates below.';
    } else {
      kind = 'good'; icon = 'checkCircle'; title = 'All systems operational';
      desc = monitors.length ? 'All ' + name + ' services are running normally. No incidents to report.' : 'Nothing is being monitored here yet.';
    }
    host.innerHTML =
      '<div class="status-hero__top">' +
        '<h1>' + esc(name) + ' Status</h1>' +
        '<span class="status-hero__updated">Updated ' + esc(UT.fmtTime(now)) + '</span>' +
      '</div>' +
      '<div class="status-banner status-banner--' + kind + '" role="status">' +
        '<span class="status-banner__icon">' + UT.icon(icon) + '</span>' +
        '<div><strong>' + esc(title) + '</strong><p>' + esc(desc) + '</p></div>' +
      '</div>';
  }

  /* ---------- Active incidents ---------- */
  function timelineHTML(updates) {
    var sorted = updates.slice().sort(function (a, b) { return b.ts - a.ts; });
    return '<div class="timeline">' + sorted.map(function (u) {
      return '<div class="timeline__item">' +
        '<div class="timeline__head"><strong>' + esc(u.status) + '</strong><time datetime="' + new Date(u.ts).toISOString() + '">' + esc(UT.timeAgo(u.ts, now)) + ' · ' + esc(UT.fmtTime(u.ts)) + '</time></div>' +
        '<p>' + esc(u.text) + '</p>' +
      '</div>';
    }).join('') + '</div>';
  }

  function renderActive() {
    var host = UT.$('#activeIncidents');
    if (!ongoing.length) { host.innerHTML = ''; return; }
    host.innerHTML = ongoing.map(function (inc) {
      var pillCls = inc.recovered ? 'info' : inc.impact === 'down' ? 'down' : 'degraded';
      var pillIcon = inc.recovered ? 'eye' : inc.impact === 'down' ? 'xCircle' : 'alert';
      var label = inc.recovered ? 'Monitoring' : inc.impact === 'down' ? 'Major outage' : 'Degraded performance';
      return '<article class="incident-panel incident-panel--' + inc.impact + '">' +
        '<div class="incident-panel__head">' +
          '<h3>' + esc(inc.title) + '</h3>' +
          '<span class="status status--' + pillCls + '">' + UT.icon(pillIcon) + esc(label) + '</span>' +
        '</div>' +
        '<div class="incident-panel__meta">' +
          '<span>' + esc(inc.monitorName) + ' · ' + esc(inc.monitorHost) + '</span>' +
          '<span>Started ' + esc(fmtFullDate(inc.startTs)) + ' at ' + esc(UT.fmtTime(inc.startTs)) + '</span>' +
          '<span>' + (inc.recovered ? 'Recovered after ' : 'Ongoing for ') + esc(UT.fmtDuration(inc.durationMin)) + '</span>' +
        '</div>' +
        '<p class="incident-panel__summary">' + esc(inc.summary) + '</p>' +
        timelineHTML(inc.updates) +
      '</article>';
    }).join('');
  }

  /* ---------- Components ---------- */
  function renderComponents() {
    var host = UT.$('#componentsList');
    host.innerHTML = '';
    if (!monitors.length) {
      var empty = document.createElement('p');
      empty.className = 'status-empty';
      empty.textContent = 'No components are being monitored right now.';
      host.appendChild(empty);
      return;
    }
    var groups = [];
    monitors.forEach(function (m) { if (m.group && groups.indexOf(m.group) === -1) groups.push(m.group); });
    // Monitors without a group come last, and need a heading only next to others.
    var hasGroups = groups.length > 0;
    groups.push(null);

    groups.forEach(function (groupName) {
      var members = monitors.filter(function (m) { return m.group === groupName; });
      if (!members.length) return;
      var group = document.createElement('div');
      group.className = 'comp-group';
      if (hasGroups) {
        var label = document.createElement('div');
        label.className = 'comp-group__label';
        label.textContent = groupName || 'Other';
        group.appendChild(label);
      }

      members.forEach(function (m) {
        var row = document.createElement('div');
        row.className = 'comp-row';

        var nameWrap = document.createElement('div');
        nameWrap.className = 'comp-row__name';
        var strong = document.createElement('strong');
        strong.textContent = m.name;
        var small = document.createElement('small');
        small.textContent = m.host;
        nameWrap.appendChild(strong); nameWrap.appendChild(small);

        var stripWrap = document.createElement('div');
        stripWrap.className = 'comp-row__strip';

        var pillWrap = document.createElement('div');
        pillWrap.className = 'comp-row__status';
        pillWrap.innerHTML = UT.statusPill(m.status, true);

        row.appendChild(nameWrap); row.appendChild(stripWrap); row.appendChild(pillWrap);
        group.appendChild(row);

        UT.charts.barStrip(stripWrap, UT.DB.getBuckets(m), {
          variant: 'status',
          rangeKey: '90d',
          label: m.name + ' uptime over the last 90 days'
        });
      });
      host.appendChild(group);
    });
  }

  /* ---------- Past incidents ---------- */
  function renderHistory() {
    var host = UT.$('#historyList');
    if (!resolved.length) {
      host.innerHTML = '<div class="status-history__empty">No incidents in the last 90 days. Long may it last.</div>';
      return;
    }
    host.innerHTML = resolved.map(function (inc) {
      var iconCls = inc.impact === 'down' ? 'down' : 'degraded';
      var icon = inc.impact === 'down' ? 'xCircle' : 'alert';
      return '<details class="history-item">' +
        '<summary>' +
          '<span class="history-item__icon history-item__icon--' + iconCls + '">' + UT.icon(icon) + '</span>' +
          '<span class="history-item__main">' +
            '<strong>' + esc(inc.title) + '</strong>' +
            '<small>' + esc(inc.monitorName) + ' · ' + esc(fmtFullDate(inc.startTs)) + ' · Resolved in ' + esc(UT.fmtDuration(inc.durationMin)) + '</small>' +
          '</span>' +
          '<svg class="history-item__chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>' +
        '</summary>' +
        '<div class="history-item__body">' + timelineHTML(inc.updates) + '</div>' +
      '</details>';
    }).join('');
  }

  /* ---------- Subscribe dialog ---------- */
  var dialog = UT.$('#subscribeDialog');
  if (dialog) {
    var form = UT.$('#subscribeForm');
    var success = UT.$('#subscribeSuccess');
    var emailField = UT.$('#subEmailField');
    var emailInput = UT.$('#subEmail');
    var emailEcho = UT.$('#subEmailEcho');

    function resetDialog() {
      form.hidden = false;
      success.hidden = true;
      emailField.classList.remove('has-error');
      emailInput.removeAttribute('aria-invalid');
      emailInput.value = '';
    }

    UT.$$('[data-subscribe]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        resetDialog();
        if (typeof dialog.showModal === 'function') dialog.showModal();
        else dialog.setAttribute('open', '');
        setTimeout(function () { emailInput.focus(); }, 60);
      });
    });

    UT.$$('[data-close-dialog]', dialog).forEach(function (btn) {
      btn.addEventListener('click', function () { dialog.close(); });
    });

    dialog.addEventListener('click', function (e) {
      if (e.target === dialog) dialog.close();
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var val = emailInput.value.trim();
      var ok = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(val);
      if (!ok) {
        emailField.classList.add('has-error');
        emailInput.setAttribute('aria-invalid', 'true');
        emailInput.focus();
        return;
      }
      emailField.classList.remove('has-error');
      emailInput.removeAttribute('aria-invalid');
      UT.busy(form.querySelector('button[type="submit"]'), UT.api('POST', form.getAttribute('data-path'), { email: val })).then(function () {
        emailEcho.textContent = val;
        form.hidden = true;
        success.hidden = false;
        success.querySelector('button').focus();
      }).catch(UT.showError);
    });

    emailInput.addEventListener('input', function () {
      emailField.classList.remove('has-error');
      emailInput.removeAttribute('aria-invalid');
    });
  }

  renderHero();
  renderActive();
  renderComponents();
  renderHistory();

  // Keep a page that is left open up to date.
  setInterval(function () {
    if (!document.hidden && !document.querySelector('dialog[open], details[open]')) window.location.reload();
  }, 60000);
})();
