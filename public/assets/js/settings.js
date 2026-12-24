/* ==========================================================================
   Uptimer — settings.js
   Shared by Settings and Admin: tabs, forms that save as JSON, API key,
   and the actions that need confirming.
   ========================================================================== */
(function () {
  'use strict';

  var UT = window.UT;
  var esc = UT.esc;
  var DB = UT.DB;
  var page = document.body.getAttribute('data-page');

  function crumbs() {
    return [{ label: DB.getWorkspace().name, href: UT.url('dashboard') }, { label: page === 'admin' ? 'Admin' : 'Settings' }];
  }

  UT.shell.init({ page: page, crumbs: crumbs() });

  /* ---------- Tabs ---------- */
  var nav = UT.$('#settingsNav');

  function activate(tab, updateHash) {
    var buttons = UT.$$('button[data-tab]', nav);
    if (!buttons.some(function (b) { return b.getAttribute('data-tab') === tab; })) tab = buttons[0].getAttribute('data-tab');
    buttons.forEach(function (b) {
      var on = b.getAttribute('data-tab') === tab;
      b.classList.toggle('is-active', on);
      b.setAttribute('aria-pressed', String(on));
      // On small screens the tabs scroll sideways, so bring the open one into view.
      if (on) nav.scrollLeft += b.getBoundingClientRect().left - nav.getBoundingClientRect().left - 16;
    });
    UT.$$('.settings-panel').forEach(function (p) { p.hidden = p.getAttribute('data-panel') !== tab; });
    if (updateHash) history.replaceState(null, '', '#' + tab);
  }

  nav.addEventListener('click', function (e) {
    var btn = e.target.closest('button[data-tab]');
    if (btn) activate(btn.getAttribute('data-tab'), true);
  });
  window.addEventListener('hashchange', function () { activate(location.hash.slice(1), false); });

  /* ---------- Timezones: the server fills in the saved one, we add the rest ---------- */
  var zones = Intl.supportedValuesOf ? Intl.supportedValuesOf('timeZone') : [];
  UT.$$('select[data-timezones]').forEach(function (select) {
    var current = select.value;
    ['UTC'].concat(zones).forEach(function (zone) {
      if (zone !== current) select.add(new Option(zone.replace(/_/g, ' '), zone));
    });
  });

  /* ---------- Forms ---------- */
  function values(form) {
    var out = {};
    Array.prototype.forEach.call(form.elements, function (el) {
      if (el.name) out[el.name] = el.type === 'checkbox' ? el.checked : el.type === 'password' ? el.value : el.value.trim();
    });
    return out;
  }

  UT.$$('form[data-save]').forEach(function (form) {
    form.addEventListener('input', function (e) { e.target.removeAttribute('aria-invalid'); });
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      UT.busy(form.querySelector('[type="submit"]'), UT.api('PUT', form.getAttribute('data-save'), values(form)).then(function () { return DB.refresh(); })).then(function () {
        UT.toast(form.getAttribute('data-saved'));
        if (form.hasAttribute('data-clear')) form.reset();
        UT.shell.refreshChrome(crumbs());
        document.dispatchEvent(new CustomEvent('uptimer:saved'));
      }).catch(function (err) {
        (err.fields || []).forEach(function (name, i) {
          var el = form.elements[name];
          if (!el) return;
          el.setAttribute('aria-invalid', 'true');
          if (i === 0) el.focus();
        });
        UT.showError(err);
      });
    });
  });

  var slug = UT.$('#setWsSlug');
  if (slug) slug.addEventListener('input', function () {
    var clean = slug.value.toLowerCase().replace(/[^a-z0-9-]/g, '-').replace(/-{2,}/g, '-').replace(/^-+/, '');
    if (slug.value !== clean) slug.value = clean;
  });

  /* ---------- Actions that need confirming ---------- */
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-confirm]');
    if (!btn) return;
    UT.shell.confirm({
      title: btn.getAttribute('data-confirm'),
      text: btn.getAttribute('data-text'),
      confirmLabel: btn.getAttribute('data-label'),
      danger: !btn.hasAttribute('data-safe'),
      onConfirm: function () {
        var body = btn.getAttribute('data-body');
        UT.busy(btn, UT.api(btn.getAttribute('data-method'), btn.getAttribute('data-path'), body ? JSON.parse(body) : undefined)).then(function () {
          UT.flash.set(btn.getAttribute('data-done'));
          window.location.reload();
        }).catch(UT.showError);
      }
    });
  });

  if (page === 'settings') {
    /* ---------- Profile ---------- */
    var email = UT.$('#setEmail');
    var toggleConfirm = function () {
      UT.$('#emailConfirm').hidden = email.value.trim().toLowerCase() === DB.getUser().email;
    };
    email.addEventListener('input', toggleConfirm);

    var renderProfile = function () {
      var u = DB.getUser();
      UT.$('#profileAvatar').textContent = UT.initials(u.name);
      UT.$('#profileDisplayName').textContent = u.name;
      UT.$('#profileDisplayEmail').textContent = u.email;
      UT.$('#setCurrentPassword').value = '';
      toggleConfirm();
    };

    /* ---------- Usage ---------- */
    var renderUsage = function () {
      var u = DB.usage();
      UT.$('#usageText').textContent = u.used + ' of ' + u.limit;
      UT.$('#usageBar').style.width = u.pct + '%';
      UT.$('#usageBarWrap').setAttribute('aria-label', u.used + ' of ' + u.limit + ' monitors used');
      UT.$('#usageWorkspaces').textContent = DB.getWorkspaces().length + ' of ' + DB.getLimits().workspaces;
      UT.$('#usageChecks').textContent = UT.fmtNum(u.checksPerDay);
      UT.$('#usageInterval').textContent = DB.getLimits().minIntervalSec + ' seconds';
      UT.$('#usageHistory').textContent = DB.getLimits().historyDays + ' days';
    };

    /* ---------- API key: only leaves the server when asked for ---------- */
    var keyInput = UT.$('#apiKeyInput');
    var keyToggle = UT.$('#apiKeyToggle');
    var masked = keyInput.value;
    var key = null;
    var shown = false;

    var renderKey = function () {
      keyInput.value = shown ? key : masked;
      keyToggle.textContent = shown ? 'Hide' : 'Show';
      keyToggle.setAttribute('aria-pressed', String(shown));
      UT.$('#apiCurlCode').innerHTML = curl(shown ? key : 'YOUR_API_KEY', true);
    };
    var useKey = function (fresh) {
      key = fresh;
      masked = key.slice(0, 8) + '••••••••••••' + key.slice(-4);
      return key;
    };
    var fetchKey = function () {
      return key ? Promise.resolve(key) : UT.api('GET', 'app/settings/api-key').then(function (r) { return useKey(r.key); });
    };
    var copy = function (text, done) {
      UT.copyText(text).then(function () { UT.toast(done, { type: 'info' }); })
        .catch(function () { UT.toast('Couldn’t copy automatically. Select the text and copy it.', { type: 'error' }); });
    };
    var curl = function (k, html) {
      var comment = function (t) { return html ? '<span class="c">' + t + '</span>' : t; };
      var auth = '"Authorization: Bearer ' + (html ? esc(k) : k) + '"';
      if (html) auth = '<span class="g">' + auth + '</span>';
      auth += ' \\\n  -H ' + (html ? '<span class="g">' : '') + '"X-Workspace: ' + DB.getWorkspace().id + '"' + (html ? '</span>' : '');
      var root = location.origin + new URL(UT.url('api/v1/monitors'), location.href).pathname;
      return comment('# List your monitors') + '\ncurl ' + root + ' \\\n  -H ' + auth + '\n\n' +
        comment('# Create a monitor') + '\ncurl -X POST ' + root + ' \\\n  -H ' + auth + ' \\\n' +
        '  -H "Content-Type: application/json" \\\n' +
        '  -d \'{"name":"My API","url":"https://api.example.com/health","interval":60}\'';
    };

    keyToggle.addEventListener('click', function () {
      if (shown) { shown = false; renderKey(); return; }
      fetchKey().then(function () { shown = true; renderKey(); }).catch(UT.showError);
    });
    UT.$('#apiKeyCopy').addEventListener('click', function () {
      fetchKey().then(function (k) { copy(k, 'API key copied to clipboard.'); }).catch(UT.showError);
    });
    UT.$('#apiCurlCopy').addEventListener('click', function () {
      copy(curl(shown ? key : 'YOUR_API_KEY', false), 'cURL snippet copied to clipboard.');
    });
    UT.$('#apiKeyRegen').addEventListener('click', function () {
      UT.shell.confirm({
        title: 'Regenerate API key?',
        text: 'Your current key stops working immediately. Any scripts or integrations using it will need the new key.',
        confirmLabel: 'Regenerate key',
        onConfirm: function () {
          UT.api('POST', 'app/settings/api-key').then(function (r) {
            useKey(r.key);
            shown = true;
            renderKey();
            UT.toast('API key regenerated. Update your scripts and integrations.', { type: 'info' });
          }).catch(UT.showError);
        }
      });
    });

    /* ---------- Delete account ---------- */
    UT.$('#deleteForm').addEventListener('submit', function (e) {
      e.preventDefault();
      var form = e.target;
      UT.busy(form.querySelector('button'), UT.api('DELETE', 'app/settings/account', values(form))).then(function () {
        window.location.href = UT.url('login');
      }).catch(UT.showError);
    });

    document.addEventListener('uptimer:saved', renderProfile);
    document.addEventListener('uptimer:monitors-changed', renderUsage);
    renderProfile();
    renderUsage();
    renderKey();
  }

  activate(location.hash.slice(1), false);
})();
