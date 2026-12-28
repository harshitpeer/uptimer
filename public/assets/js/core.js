/* ==========================================================================
   Uptimer — core.js
   Shared utilities, icons, session, toasts. No dependencies.
   ========================================================================== */
(function () {
  'use strict';

  var UT = (window.UT = window.UT || {});

  /* ---------- DOM helpers ---------- */
  UT.$ = function (sel, root) { return (root || document).querySelector(sel); };
  UT.$$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

  UT.esc = function (value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  };

  UT.debounce = function (fn, ms) {
    var t;
    return function () {
      var args = arguments, ctx = this;
      clearTimeout(t);
      t = setTimeout(function () { fn.apply(ctx, args); }, ms);
    };
  };

  UT.reducedMotion = function () {
    return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  };

  /* ---------- Icons (Lucide-style, 24px grid) ---------- */
  var ICONS = {
    pulse: '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
    check: '<path d="M20 6 9 17l-5-5"/>',
    checkCircle: '<circle cx="12" cy="12" r="10"/><path d="m8.5 12.2 2.4 2.4 4.6-4.9"/>',
    xCircle: '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>',
    alert: '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
    alertCircle: '<circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/>',
    info: '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
    pause: '<rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/>',
    pauseCircle: '<circle cx="12" cy="12" r="10"/><path d="M10 9v6"/><path d="M14 9v6"/>',
    play: '<path d="M7 4.5v15a1 1 0 0 0 1.52.85l12-7.5a1 1 0 0 0 0-1.7l-12-7.5A1 1 0 0 0 7 4.5z" fill="currentColor" stroke="none"/>',
    x: '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
    chevronDown: '<path d="m6 9 6 6 6-6"/>',
    chevronRight: '<path d="m9 18 6-6-6-6"/>',
    chevronLeft: '<path d="m15 18-6-6 6-6"/>',
    arrowRight: '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
    arrowLeft: '<path d="M19 12H5"/><path d="m12 19-7-7 7-7"/>',
    arrowUpRight: '<path d="M7 7h10v10"/><path d="M7 17 17 7"/>',
    plus: '<path d="M5 12h14"/><path d="M12 5v14"/>',
    minus: '<path d="M5 12h14"/>',
    search: '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
    bell: '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
    menu: '<path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/>',
    external: '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
    more: '<circle cx="12" cy="12" r="1.25"/><circle cx="19" cy="12" r="1.25"/><circle cx="5" cy="12" r="1.25"/>',
    trash: '<path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M10 11v6"/><path d="M14 11v6"/>',
    edit: '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
    globe: '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
    clock: '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
    mail: '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
    message: '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
    copy: '<rect width="14" height="14" x="8" y="8" rx="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>',
    logout: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
    settings: '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>',
    grid: '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
    monitor: '<rect width="20" height="14" x="2" y="3" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/>',
    shield: '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>',
    zap: '<path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/>',
    table: '<path d="M12 3v18"/><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M3 15h18"/>',
    chart: '<path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="m19 9-5 5-4-4-3 3"/>',
    lock: '<rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
    eye: '<path d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0"/><circle cx="12" cy="12" r="3"/>',
    eyeOff: '<path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.53 13.53 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="m2 2 20 20"/>',
    slack: '<rect x="9" y="2.5" width="4" height="9.5" rx="2"/><rect x="12" y="9" width="9.5" height="4" rx="2"/><rect x="11" y="12" width="4" height="9.5" rx="2"/><rect x="2.5" y="11" width="9.5" height="4" rx="2"/>',
    webhook: '<path d="M18 16.98h-5.99c-1.1 0-1.95.94-2.48 1.9A4 4 0 0 1 2 17c.01-.7.2-1.4.57-2"/><path d="m6 17 3.13-5.78c.53-.97.1-2.18-.5-3.1a4 4 0 1 1 6.89-4.06"/><path d="m12 6 3.13 5.73C15.66 12.7 16.9 13 18 13a4 4 0 0 1 0 8"/>',
    refresh: '<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/>',
    users: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    key: '<path d="m15.5 7.5 2.3 2.3a1 1 0 0 0 1.4 0l2.1-2.1a1 1 0 0 0 0-1.4L19 4"/><path d="m21 2-9.6 9.6"/><circle cx="7.5" cy="15.5" r="5.5"/>',
    creditCard: '<rect width="20" height="14" x="2" y="5" rx="2"/><path d="M2 10h20"/>',
    server: '<rect width="20" height="8" x="2" y="2" rx="2"/><rect width="20" height="8" x="2" y="14" rx="2"/><path d="M6 6h.01"/><path d="M6 18h.01"/>',
    code: '<path d="m16 18 6-6-6-6"/><path d="m8 6-6 6 6 6"/>',
    terminal: '<path d="m4 17 6-6-6-6"/><path d="M12 19h8"/>',
    star: '<path d="M11.5 2.7a.55.55 0 0 1 1 0l2.5 5.1 5.6.8a.55.55 0 0 1 .3.94l-4.05 4 .95 5.6a.55.55 0 0 1-.8.58L12 17l-5 2.72a.55.55 0 0 1-.8-.58l.95-5.6-4.05-4a.55.55 0 0 1 .3-.94l5.6-.8z" fill="currentColor" stroke="none"/>',
    quote: '<path d="M10 11H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v6c0 2.5-1.5 4-4 4.5"/><path d="M20 11h-4a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v6c0 2.5-1.5 4-4 4.5"/>',
    filter: '<path d="M3 5h18l-7 8.5V19l-4 2v-7.5z"/>',
    wifi: '<path d="M12 20h.01"/><path d="M2 8.82a15 15 0 0 1 20 0"/><path d="M5 12.86a10 10 0 0 1 14 0"/><path d="M8.5 16.43a5 5 0 0 1 7 0"/>',
    activity: '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
    layers: '<path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83z"/><path d="m22 12.5-9.17 4.16a2 2 0 0 1-1.66 0L2 12.5"/><path d="m22 17.5-9.17 4.16a2 2 0 0 1-1.66 0L2 17.5"/>',
    slackHash: '<path d="M9 3v18"/><path d="M15 3v18"/><path d="M3 9h18"/><path d="M3 15h18"/>',
    github: '<path d="M12 .5C5.65.5.5 5.65.5 12c0 5.08 3.29 9.39 7.86 10.91.58.11.79-.25.79-.56 0-.28-.01-1.02-.02-2-3.2.69-3.88-1.54-3.88-1.54-.52-1.33-1.28-1.68-1.28-1.68-1.04-.71.08-.7.08-.7 1.15.08 1.76 1.18 1.76 1.18 1.03 1.76 2.7 1.25 3.35.96.1-.75.4-1.25.73-1.54-2.55-.29-5.24-1.28-5.24-5.68 0-1.26.45-2.28 1.18-3.09-.12-.29-.51-1.46.11-3.05 0 0 .96-.31 3.15 1.18a10.9 10.9 0 0 1 5.74 0c2.18-1.49 3.14-1.18 3.14-1.18.63 1.59.23 2.76.12 3.05.73.81 1.18 1.83 1.18 3.09 0 4.41-2.69 5.38-5.25 5.67.41.36.78 1.06.78 2.14 0 1.55-.01 2.8-.01 3.18 0 .31.21.68.8.56A11.51 11.51 0 0 0 23.5 12C23.5 5.65 18.35.5 12 .5z" fill="currentColor" stroke="none"/>',
    google: '<path fill="#4285F4" stroke="none" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.51h6.47a5.53 5.53 0 0 1-2.4 3.63v3h3.88c2.27-2.09 3.54-5.17 3.54-8.87z"/><path fill="#34A853" stroke="none" d="M12 24c3.24 0 5.95-1.08 7.94-2.91l-3.88-3c-1.08.72-2.45 1.15-4.06 1.15-3.13 0-5.78-2.11-6.73-4.96H1.27v3.09A12 12 0 0 0 12 24z"/><path fill="#FBBC05" stroke="none" d="M5.27 14.28A7.2 7.2 0 0 1 4.89 12c0-.79.14-1.56.38-2.28V6.63H1.27A12 12 0 0 0 0 12c0 1.94.46 3.77 1.27 5.37l4-3.09z"/><path fill="#EA4335" stroke="none" d="M12 4.75c1.76 0 3.34.61 4.59 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.27 6.63l4 3.09C6.22 6.86 8.87 4.75 12 4.75z"/>'
  };

  UT.icon = function (name, cls) {
    var inner = ICONS[name] || '';
    return '<svg class="icon' + (cls ? ' ' + cls : '') + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' + inner + '</svg>';
  };

  /* Brand mark */
  UT.brandMark = function (opts) {
    opts = opts || {};
    var tile = opts.tile || '#0B1A13';
    var stroke = opts.stroke || '#C8F169';
    return '<svg class="brand-mark" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><rect width="32" height="32" rx="9" fill="' + tile + '"/><path d="M5 17h5.2l2.6-7.2 4.1 14.2 3.1-9.2 1.9 2.2H27" fill="none" stroke="' + stroke + '" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
  };

  /* ---------- Formatting ---------- */
  UT.fmtMs = function (ms) {
    if (ms == null || isNaN(ms)) return '—';
    return Math.round(ms).toLocaleString('en-US') + ' ms';
  };

  UT.fmtCompactMs = function (ms) {
    if (ms == null) return '—';
    if (ms >= 1000) return (ms / 1000).toFixed(ms >= 10000 ? 0 : 1).replace(/\.0$/, '') + ' s';
    return Math.round(ms) + ' ms';
  };

  UT.fmtNum = function (n) { return Math.round(n).toLocaleString('en-US'); };

  UT.fmtCompact = function (n) {
    if (n == null) return '—';
    if (n >= 1e6) return (n / 1e6).toFixed(n >= 1e7 ? 0 : 1).replace(/\.0$/, '') + 'M';
    if (n >= 1e4) return (n / 1e3).toFixed(n >= 1e5 ? 0 : 1).replace(/\.0$/, '') + 'k';
    return Math.round(n).toLocaleString('en-US');
  };

  UT.fmtUptime = function (pct) {
    if (pct == null || isNaN(pct)) return '—';
    if (pct >= 99.9995) return '100%';
    if (pct <= 0) return '0%';
    if (pct >= 99.995) return pct.toFixed(3).replace(/0+$/, '').replace(/\.$/, '') + '%';
    return pct.toFixed(pct >= 99 ? 2 : 1).replace(/0+$/, '').replace(/\.$/, '') + '%';
  };

  UT.fmtDuration = function (mins) {
    if (mins == null || isNaN(mins)) return '—';
    if (mins < 1) return Math.max(1, Math.round(mins * 60)) + 's';
    var totalMin = Math.round(mins);
    var d = Math.floor(totalMin / 1440);
    var h = Math.floor((totalMin % 1440) / 60);
    var m = totalMin % 60;
    if (d > 0) return d + 'd ' + (h ? h + 'h' : '').trim();
    if (h > 0) return h + 'h' + (m ? ' ' + m + 'm' : '');
    return m + 'm';
  };

  UT.timeAgo = function (ts, now) {
    now = now || Date.now();
    var s = Math.max(0, (now - ts) / 1000);
    if (s < 45) return 'just now';
    if (s < 3600) return Math.max(1, Math.round(s / 60)) + ' min ago';
    if (s < 86400) { var h = Math.round(s / 3600); return h + (h === 1 ? ' hour ago' : ' hours ago'); }
    var d = Math.round(s / 86400);
    return d + (d === 1 ? ' day ago' : ' days ago');
  };

  /* Dates and times are always shown in the browser's own timezone. */
  UT.fmtDate = function (ts, opts) {
    return new Date(ts).toLocaleDateString('en-US', opts || { month: 'short', day: 'numeric', year: 'numeric' });
  };

  UT.fmtTime = function (ts) {
    return new Date(ts).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
  };

  /* A moment ahead: only the time if it is today, with the date otherwise. */
  UT.fmtUntil = function (ts) {
    var isToday = new Date(ts).toDateString() === new Date().toDateString();
    return (isToday ? '' : UT.fmtDate(ts, { month: 'short', day: 'numeric' }) + ', ') + UT.fmtTime(ts);
  };

  UT.initials = function (name) {
    var parts = String(name || '').trim().split(/\s+/).filter(Boolean);
    if (!parts.length) return 'U';
    return parts.slice(0, 2).map(function (p) { return p[0].toUpperCase(); }).join('');
  };

  /* ---------- Page data and server calls ---------- */
  var dataEl = document.getElementById('uptimerData');
  UT.data = dataEl ? JSON.parse(dataEl.textContent) : {};
  UT.base = document.body.getAttribute('data-base') || '';
  UT.url = function (path) { return UT.base + '/' + path; };

  /* Resolves with the JSON answer. Rejects with an Error that is fit to show. */
  UT.api = function (method, path, body) {
    var token = document.querySelector('meta[name="csrf-token"]');
    // Keeps this tab on the workspace it was opened in, even after another tab switches.
    var workspace = UT.data.workspace ? { 'X-Workspace': String(UT.data.workspace.id) } : {};
    return fetch(UT.url(path), {
      method: method,
      credentials: 'same-origin',
      headers: Object.assign({
        'Accept': 'application/json', 'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': token ? token.content : ''
      }, workspace),
      body: body === undefined ? undefined : JSON.stringify(body)
    }).catch(function () {
      throw new Error('Couldn’t reach the server. Check your connection and try again.');
    }).then(function (res) {
      // Logged out, or the email address needs confirming: the page itself leads to the right place.
      if (res.status === 401 || res.status === 409 || res.status === 419) {
        window.location.reload();
        return new Promise(function () {});
      }
      if (res.status === 204) return null;
      return res.json().catch(function () { return {}; }).then(function (json) {
        if (res.ok) return json;
        var fields = json.errors ? Object.keys(json.errors) : [];
        var err = new Error(
          fields.length ? json.errors[fields[0]][0]
            : res.status === 429 ? 'Too many tries. Wait a minute and try again.'
            : res.status === 422 && json.message ? json.message
            : 'Something went wrong on the server. Try again.'
        );
        err.fields = fields;
        throw err;
      });
    });
  };

  UT.showError = function (err) { UT.toast(err.message, { type: 'error' }); };

  /* Runs a promise while a button shows that it is busy. */
  UT.busy = function (btn, promise) {
    btn.disabled = true;
    btn.classList.add('is-loading');
    return promise.finally(function () { btn.disabled = false; btn.classList.remove('is-loading'); });
  };

  /* A message left by the previous page. */
  UT.flash = {
    set: function (message, type) {
      try { sessionStorage.setItem('uptimer.flash', JSON.stringify({ message: message, type: type || 'success' })); } catch (e) {}
    },
    pop: function () {
      var sent = document.body.getAttribute('data-flash');
      if (sent) { document.body.removeAttribute('data-flash'); return { message: sent, type: 'info' }; }
      try {
        var raw = sessionStorage.getItem('uptimer.flash');
        sessionStorage.removeItem('uptimer.flash');
        return raw ? JSON.parse(raw) : null;
      } catch (e) { return null; }
    }
  };

  /* ---------- Clipboard ---------- */
  UT.copyText = function (text) {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(text);
    }
    return new Promise(function (resolve, reject) {
      try {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        var ok = document.execCommand('copy');
        document.body.removeChild(ta);
        ok ? resolve() : reject(new Error('copy failed'));
      } catch (err) { reject(err); }
    });
  };

  /* ---------- Toasts ---------- */
  /* An open dialog covers, and blocks clicks on, everything outside it. So the
     toasts live inside it while it is open, and in the browser's top layer. */
  function placeToasts(host) {
    var dialogs = UT.$$('dialog[open]');
    var parent = dialogs[dialogs.length - 1] || document.body;
    if (host.parentNode !== parent) parent.appendChild(host);
    if (host.showPopover && !host.matches(':popover-open')) host.showPopover();
  }

  // "close" doesn't bubble, but it can be captured.
  document.addEventListener('close', function () {
    var host = document.getElementById('toastHost');
    if (host) placeToasts(host);
  }, true);

  UT.toast = function (message, opts) {
    opts = opts || {};
    var type = opts.type || 'success';
    var host = document.getElementById('toastHost');
    if (!host) {
      host = document.createElement('div');
      host.id = 'toastHost';
      host.className = 'toast-host';
      host.setAttribute('aria-live', 'polite');
      host.setAttribute('popover', 'manual');
    }
    placeToasts(host);
    var el = document.createElement('div');
    el.className = 'toast toast--' + type;
    el.setAttribute('role', 'status');
    var ico = type === 'error' ? 'alertCircle' : type === 'info' ? 'info' : 'checkCircle';
    el.innerHTML = '<span class="toast__ico">' + UT.icon(ico) + '</span><div class="toast__msg"></div>' +
      (opts.actionLabel ? '<button class="toast__action" type="button"></button>' : '') +
      '<button class="toast__x" type="button" aria-label="Dismiss notification">' + UT.icon('x') + '</button>';
    el.querySelector('.toast__msg').textContent = message;
    if (opts.actionLabel) {
      var act = el.querySelector('.toast__action');
      act.textContent = opts.actionLabel;
      act.style.cssText = 'color:#C8F169;font-weight:600;font-size:13px;padding:6px 8px;border-radius:8px;white-space:nowrap;';
      act.addEventListener('click', function () { dismiss(); if (opts.onAction) opts.onAction(); });
    }
    var timer;
    function dismiss() {
      clearTimeout(timer);
      el.classList.remove('is-in');
      setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 260);
    }
    el.querySelector('.toast__x').addEventListener('click', dismiss);
    host.appendChild(el);
    requestAnimationFrame(function () { el.classList.add('is-in'); });
    timer = setTimeout(dismiss, opts.duration || 4200);
    return dismiss;
  };

  /* ---------- Status meta ---------- */
  UT.STATUS = {
    up: { label: 'Up', long: 'Operational', icon: 'checkCircle', cls: 'up' },
    degraded: { label: 'Degraded', long: 'Degraded performance', icon: 'alert', cls: 'degraded' },
    down: { label: 'Down', long: 'Major outage', icon: 'xCircle', cls: 'down' },
    pending: { label: 'Checking…', long: 'Waiting for first check', icon: 'clock', cls: 'neutral' },
    none: { label: 'No data', long: 'No data', icon: 'minus', cls: 'neutral' },
    paused: { label: 'Paused', long: 'Paused', icon: 'pauseCircle', cls: 'paused' }
  };

  UT.statusPill = function (status, long) {
    var meta = UT.STATUS[status] || UT.STATUS.paused;
    return '<span class="status status--' + meta.cls + '">' + UT.icon(meta.icon) + (long ? meta.long : meta.label) + '</span>';
  };

  UT.statusIcon = function (status) {
    var meta = UT.STATUS[status] || UT.STATUS.paused;
    return UT.icon(meta.icon);
  };

  /* ---------- URL validation ---------- */
  UT.normalizeUrl = function (raw) {
    var v = String(raw || '').trim();
    if (!v) return null;
    if (!/^[a-zA-Z][a-zA-Z0-9+.-]*:\/\//.test(v)) v = 'https://' + v;
    try {
      var u = new URL(v);
      if (u.protocol !== 'http:' && u.protocol !== 'https:') return null;
      if (!u.hostname) return null;
      if (/\s/.test(u.hostname)) return null;
      return u.href;
    } catch (e) { return null; }
  };
})();
