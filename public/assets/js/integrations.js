/* ==========================================================================
   Uptimer — integrations.js
   Integration cards, their connect dialog, and the escalation policy.
   ========================================================================== */
(function () {
  'use strict';

  var UT = window.UT;
  var esc = UT.esc;
  var DB = UT.DB;

  UT.shell.init({
    page: 'integrations',
    crumbs: [{ label: DB.getWorkspace().name, href: UT.url('dashboard') }, { label: 'Integrations' }]
  });

  var CATS = [['all', 'All'], ['alerting', 'Alerting'], ['oncall', 'On-call'], ['automation', 'Automation']];
  var state = { filter: 'all', list: UT.data.integrations, policy: UT.data.policy, open: null };
  var dialog = UT.$('#intDialog');
  var form = UT.$('#intForm');
  var policyDialog = UT.$('#policyDialog');

  function find(id) { return state.list.filter(function (it) { return it.id === id; })[0]; }

  /* ---------- Cards ---------- */
  function renderGrid() {
    UT.$('#intFilters').innerHTML = CATS.map(function (c) {
      var count = state.list.filter(function (it) { return c[0] === 'all' || it.cat === c[0]; }).length;
      var on = state.filter === c[0];
      return '<button class="filter-chip' + (on ? ' is-active' : '') + '" type="button" data-filter="' + c[0] + '" aria-pressed="' + on + '">' + c[1] + ' <b>' + count + '</b></button>';
    }).join('');

    UT.$('#intGrid').innerHTML = state.list.filter(function (it) { return state.filter === 'all' || it.cat === state.filter; }).map(function (it) {
      var status = !it.connected ? '<span class="int-status int-status--off">Not connected</span>'
        : it.error ? '<span class="int-status int-status--error" title="' + esc(it.error) + '"><i aria-hidden="true"></i>Last alert failed</span>'
        : '<span class="int-status"><i aria-hidden="true"></i>Connected</span>';
      return '<article class="int-card' + (it.connected ? ' is-connected' : '') + '">' +
        '<div class="int-card__head">' +
          '<span class="int-tile" style="background:' + it.bg + ';color:' + it.fg + '" aria-hidden="true">' + esc(it.tile) + '</span>' +
          '<div class="int-card__title"><strong>' + esc(it.name) + '</strong><small>' + esc(CATS.filter(function (c) { return c[0] === it.cat; })[0][1]) + '</small></div>' +
        '</div>' +
        '<p class="int-card__desc">' + esc(it.desc) + '</p>' +
        '<div class="int-card__foot">' + status +
          '<button class="btn ' + (it.connected ? 'btn-ghost' : 'btn-outline') + ' btn-sm" type="button" data-open="' + it.id + '">' + (it.connected ? 'Manage' : 'Connect') + '</button>' +
        '</div>' +
      '</article>';
    }).join('');
  }

  /* The policy and the monitor dialog also depend on what is connected. */
  function applyList(list) {
    state.list = list;
    renderGrid();
    renderPolicy();
    return DB.refresh().catch(function () { /* it is saved; the next page load catches up */ });
  }

  /* ---------- Connect dialog ---------- */
  function fieldHTML(f) {
    var id = 'if-' + f.key;
    var control;
    if (f.options) {
      control = '<select class="select" id="' + id + '" name="' + f.key + '">' + Object.keys(f.options).map(function (k) {
        return '<option value="' + esc(k) + '"' + (k === f.value ? ' selected' : '') + '>' + esc(f.options[k]) + '</option>';
      }).join('') + '</select>';
    } else {
      var hint = f.secret && f.isSet ? 'Saved. Leave empty to keep it.' : f.placeholder;
      control = '<input class="input" id="' + id + '" name="' + f.key + '" type="' + (f.secret ? 'password' : 'text') + '" autocomplete="' + (f.secret ? 'new-password' : 'off') + '" spellcheck="false" placeholder="' + esc(hint) + '" value="' + esc(f.value) + '">';
    }
    return '<div class="field"><label for="' + id + '">' + esc(f.label) + '</label>' + control + '</div>';
  }

  function showError(message) {
    var el = UT.$('#intError');
    el.innerHTML = message ? UT.icon('alertCircle') : '';
    if (message) el.appendChild(document.createTextNode(' ' + message));
    el.hidden = !message;
  }

  function open(id) {
    var it = find(id);
    state.open = id;
    UT.$('#intTitle').textContent = (it.connected ? 'Manage ' : 'Connect ') + it.name;
    UT.$('#intHelp').textContent = it.help;
    UT.$('#intFields').innerHTML = it.fields.map(fieldHTML).join('');
    UT.$('#intSave .btn-label').textContent = it.connected ? 'Save changes' : 'Connect';
    UT.$('#intTest').hidden = UT.$('#intRemove').hidden = !it.connected;
    showError(it.error);
    if (!dialog.open) dialog.showModal();
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var it = find(state.open);
    var values = {};
    it.fields.forEach(function (f) { values[f.key] = form.elements[f.key].value.trim(); });
    showError('');
    UT.busy(UT.$('#intSave'), UT.api('PUT', 'app/integrations/' + it.id, values).then(applyList)).then(function () {
      UT.toast(it.connected ? it.name + ' updated.' : it.name + ' connected for every monitor. Send a test to be sure.');
      open(it.id);
    }).catch(function (err) { showError(err.message); });
  });

  UT.$('#intTest').addEventListener('click', function () {
    var it = find(state.open);
    showError('');
    UT.busy(this, UT.api('POST', 'app/integrations/' + it.id + '/test')).then(function () {
      it.error = null;
      renderGrid();
      UT.toast('Test alert sent to ' + it.name + '.');
    }).catch(function (err) { showError(err.message); });
  });

  UT.$('#intRemove').addEventListener('click', function () {
    var it = find(state.open);
    dialog.close();
    UT.shell.confirm({
      title: 'Disconnect ' + it.name + '?',
      text: 'Alerts stop going there, and its saved details are removed.',
      confirmLabel: 'Disconnect',
      onConfirm: function () {
        UT.api('DELETE', 'app/integrations/' + it.id).then(applyList).then(function () {
          UT.toast(it.name + ' disconnected.', { type: 'info' });
        }).catch(UT.showError);
      }
    });
  });

  /* ---------- Escalation policy ---------- */
  function names(channels) {
    return channels.map(function (id) { var it = find(id); return it ? it.name : id; }).join(', ');
  }

  function renderPolicy() {
    var ready = state.list.filter(function (it) { return it.connected; }).map(function (it) { return it.id; });
    var steps = [{ title: 'Alert the monitor’s own channels', text: 'Whatever is ticked on the monitor hears about it first.', when: 'Immediately' }]
      .concat(state.policy.map(function (s) {
        var missing = s.channels.filter(function (id) { return ready.indexOf(id) === -1; });
        return {
          title: 'Escalate to ' + names(s.channels),
          text: missing.length ? 'Skips ' + names(missing) + ' until connected.' : 'If nobody has acknowledged the outage.',
          when: 'After ' + s.after + ' min'
        };
      }));
    UT.$('#policyList').innerHTML = steps.map(function (s, i) {
      return '<div class="policy-step">' +
        '<span class="policy-step__num" aria-hidden="true">' + (i + 1) + '</span>' +
        '<div class="policy-step__body"><strong>' + esc(s.title) + '</strong><p>' + esc(s.text) + '</p></div>' +
        '<span class="policy-step__when">' + esc(s.when) + '</span>' +
      '</div>';
    }).join('');
  }

  function stepHTML(step, i) {
    return '<fieldset class="policy-edit" data-step>' +
      '<div class="policy-edit__head"><label for="ps-' + i + '">Step ' + (i + 2) + ', after</label>' +
        '<input class="input" id="ps-' + i + '" type="number" min="1" max="1440" value="' + step.after + '" inputmode="numeric"><span>minutes</span>' +
        '<button class="icon-btn" type="button" data-remove-step aria-label="Remove step ' + (i + 2) + '">' + UT.icon('trash') + '</button></div>' +
      '<div class="picks">' + state.list.filter(function (it) { return it.connected || step.channels.indexOf(it.id) !== -1; }).map(function (it) {
        return '<label class="pick"><input type="checkbox" value="' + it.id + '"' + (step.channels.indexOf(it.id) !== -1 ? ' checked' : '') + '><span>' + esc(it.name) + '</span></label>';
      }).join('') + '</div>' +
    '</fieldset>';
  }

  function readSteps() {
    return UT.$$('[data-step]', policyDialog).map(function (el) {
      return {
        after: parseInt(UT.$('input[type="number"]', el).value, 10),
        channels: UT.$$('input:checked', el).map(function (i) { return i.value; })
      };
    });
  }

  function drawSteps(steps) {
    UT.$('#policySteps').innerHTML = steps.map(stepHTML).join('') || '<p class="usage-note" style="margin:0">No later steps. Only the monitor’s own channels are alerted.</p>';
    UT.$('#policyAdd').hidden = steps.length >= 5;
  }

  UT.$('#policyEdit').addEventListener('click', function () { drawSteps(state.policy); policyDialog.showModal(); });
  UT.$('#policyAdd').addEventListener('click', function () {
    var steps = readSteps();
    var last = steps[steps.length - 1];
    drawSteps(steps.concat({ after: (last ? last.after || 0 : 0) + 5, channels: ['email'] }));
  });
  UT.$('#policySteps').addEventListener('click', function (e) {
    var remove = e.target.closest('[data-remove-step]');
    if (!remove) return;
    remove.closest('[data-step]').remove();
    drawSteps(readSteps());
  });
  UT.$('#policyForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var steps = readSteps();
    UT.busy(UT.$('#policySave'), UT.api('PUT', 'app/escalation-policy', { steps: steps })).then(function () {
      state.policy = steps.sort(function (a, b) { return a.after - b.after; });
      renderPolicy();
      policyDialog.close();
      UT.toast('Escalation policy saved.');
    }).catch(UT.showError);
  });

  /* ---------- Alert rules ---------- */
  function renderRules() {
    var r = UT.data.rules;
    var days = r.ssl_warning_days;
    UT.$('#rulesList').innerHTML = [
      ['Mark as down', r.failures_before_down + ' failed checks in a row'],
      ['Mark as degraded', 'Response > ' + DB.getWorkspace().thresholdMs.toLocaleString('en-US') + ' ms for ' + r.slow_before_degraded + ' checks'],
      ['SSL expiry warning', days.slice(0, -1).join(', ') + ' and ' + days[days.length - 1] + ' days before'],
      ['Recovery notice', 'First passing check'],
      ['Auto-resolve incident', r.resolve_after_minutes + ' min after recovery']
    ].map(function (row) {
      return '<div class="rule-row"><span>' + esc(row[0]) + '</span><strong>' + esc(row[1]) + '</strong></div>';
    }).join('');
  }

  UT.$('#intFilters').addEventListener('click', function (e) {
    var chip = e.target.closest('[data-filter]');
    if (!chip) return;
    state.filter = chip.getAttribute('data-filter');
    renderGrid();
  });

  UT.$('#intGrid').addEventListener('click', function (e) {
    var btn = e.target.closest('[data-open]');
    if (btn) open(btn.getAttribute('data-open'));
  });

  renderPolicy();
  renderRules();
  renderGrid();
})();
