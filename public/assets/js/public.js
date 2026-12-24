/* ==========================================================================
   Uptimer — public.js
   Landing page interactions. No dependencies beyond core.js.
   ========================================================================== */
(function () {
  'use strict';

  var UT = window.UT;
  if (!UT) return;

  var ICON_MENU = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/></svg>';
  var ICON_X = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="M18 6 6 18"/></svg>';

  /* ---------- Header scroll state ---------- */
  var header = UT.$('#siteHeader');
  if (header) {
    var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 6); };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  /* ---------- Mobile nav ---------- */
  var navToggle = UT.$('#navToggle');
  var mobileNav = UT.$('#mobileNav');
  if (navToggle && mobileNav) {
    var setNav = function (open) {
      mobileNav.hidden = !open;
      navToggle.setAttribute('aria-expanded', String(open));
      navToggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
      navToggle.innerHTML = open ? ICON_X : ICON_MENU;
    };
    navToggle.addEventListener('click', function () { setNav(mobileNav.hidden); });
    mobileNav.addEventListener('click', function (e) { if (e.target.closest('a')) setNav(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !mobileNav.hidden) { setNav(false); navToggle.focus(); } });
    window.addEventListener('resize', function () { if (window.innerWidth > 960 && !mobileNav.hidden) setNav(false); });
    setNav(false);
  }

  /* ---------- Sample chart dates, in the visitor's timezone ---------- */
  UT.$$('[data-days-ago]').forEach(function (el) {
    el.textContent = UT.fmtDate(Date.now() - el.getAttribute('data-days-ago') * 86400000, { month: 'short', day: 'numeric' });
  });

  /* ---------- Hero uptime strip ---------- */
  var heroStrip = UT.$('#heroStrip');
  if (heroStrip) {
    for (var i = 0; i < 64; i++) {
      var el = document.createElement('i');
      if (i === 46) el.className = 'is-degraded';
      if (i === 23) el.className = 'is-down';
      heroStrip.appendChild(el);
    }
  }

  /* ---------- Bento uptime strips ---------- */
  UT.$$('[data-strip]').forEach(function (host) {
    var type = host.getAttribute('data-strip');
    var n = 56;
    var frag = document.createDocumentFragment();
    for (var k = 0; k < n; k++) {
      var bar = document.createElement('i');
      if (type === 'degraded' && k === 41) bar.className = 'is-degraded';
      if (type === 'down' && k === 24) bar.className = 'is-down';
      frag.appendChild(bar);
    }
    host.appendChild(frag);
  });

  /* ---------- FAQ single-open behavior ---------- */
  UT.$$('.faq').forEach(function (faq) {
    var items = UT.$$('details', faq);
    items.forEach(function (item) {
      item.addEventListener('toggle', function () {
        if (!item.open) return;
        items.forEach(function (other) { if (other !== item && other.open) other.open = false; });
      });
    });
  });

  /* ---------- Try it live ---------- */
  var tryForm = UT.$('#tryForm');
  if (tryForm) {
    var STEPS = [
      { code: 'DNS', label: 'Look up address', base: 6, spread: 5 },
      { code: 'TCP', label: 'Connect', base: 14, spread: 7 },
      { code: 'TLS', label: 'Secure connection', base: 24, spread: 9 },
      { code: 'GET', label: 'Wait for response', base: 58, spread: 26 },
      { code: 'END', label: 'Download', base: 5, spread: 4 }
    ];
    var input = UT.$('#tryUrl');
    var btn = UT.$('#tryBtn');
    var errEl = UT.$('#tryError');
    var listEl = UT.$('#probeList');
    var statusEl = UT.$('#probeStatus');
    var resultEl = UT.$('#probeResult');
    var resTitle = UT.$('#probeResultTitle');
    var resSub = UT.$('#probeResultSub');
    var scoreEl = UT.$('#probeScore');
    var probeUrlEl = UT.$('#probeUrl');
    var timers = [];
    var running = false;
    var autoRan = false;

    var ICON_CLOCK = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>';
    var ICON_SPIN = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-6.22-8.56"/></svg>';
    var ICON_CHECK = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m8.5 12.2 2.4 2.4 4.6-4.9"/></svg>';

    var rows = STEPS.map(function (p) {
      var row = document.createElement('div');
      row.className = 'probe-row';
      var code = document.createElement('span'); code.className = 'probe-row__code'; code.textContent = p.code;
      var label = document.createElement('span'); label.className = 'probe-row__label'; label.textContent = p.label;
      var bar = document.createElement('span'); bar.className = 'probe-row__bar';
      var fill = document.createElement('i'); bar.appendChild(fill);
      var ms = document.createElement('span'); ms.className = 'probe-row__ms'; ms.textContent = '—';
      var state = document.createElement('span'); state.className = 'probe-row__state'; state.innerHTML = ICON_CLOCK;
      row.appendChild(code); row.appendChild(label); row.appendChild(bar); row.appendChild(ms); row.appendChild(state);
      listEl.appendChild(row);
      return { row: row, fill: fill, ms: ms, state: state };
    });

    function clearTimers() { timers.forEach(clearTimeout); timers = []; }
    function later(fn, ms) { timers.push(setTimeout(fn, ms)); }

    function hashStr(str) {
      var h = 2166136261;
      for (var i = 0; i < str.length; i++) { h ^= str.charCodeAt(i); h = Math.imul(h, 16777619); }
      return h >>> 0;
    }

    function setStatus(kind, text) {
      statusEl.classList.toggle('is-checking', kind === 'checking');
      var dotClass = kind === 'checking' ? 'live-dot' : 'live-dot live-dot--lime';
      statusEl.innerHTML = '<i class="' + dotClass + '" aria-hidden="true"></i> ';
      statusEl.appendChild(document.createTextNode(text));
    }

    function resetRows() {
      rows.forEach(function (r) {
        r.row.classList.remove('is-checking', 'is-done', 'is-focus');
        r.fill.style.width = '0%';
        r.ms.textContent = '—';
        r.state.innerHTML = ICON_CLOCK;
      });
    }

    function runCheck() {
      if (running) return;
      var url = UT.normalizeUrl(input.value);
      if (!url) {
        input.setAttribute('aria-invalid', 'true');
        errEl.textContent = 'That doesn’t look like a valid URL. Try something like example.com/health.';
        errEl.hidden = false;
        input.focus();
        return;
      }
      input.removeAttribute('aria-invalid');
      errEl.hidden = true;
      clearTimers();
      running = true;
      var parsed = new URL(url);
      var display = parsed.hostname + (parsed.pathname === '/' ? '' : parsed.pathname);
      probeUrlEl.textContent = display;

      resetRows();
      resultEl.classList.remove('is-visible');
      btn.classList.add('is-loading');
      btn.disabled = true;
      btn.querySelector('.btn-label').textContent = 'Checking…';
      setStatus('checking', 'Checking…');

      var seed = hashStr(url);
      var latencies = STEPS.map(function (p, i) {
        var r = ((seed >>> ((i * 5) % 24)) & 255) / 255;
        return Math.round(p.base + r * p.spread * 2.4 + ((i * 7) % 11));
      });
      var done = 0;

      rows.forEach(function (r, i) {
        var startAt = 90 + i * 420;
        var dur = 380;
        later(function () {
          r.row.classList.add('is-checking', 'is-focus');
          r.state.innerHTML = ICON_SPIN;
          r.ms.textContent = '…';
        }, startAt);
        later(function () {
          r.row.classList.remove('is-checking');
          r.row.classList.add('is-done');
          var ms = latencies[i];
          r.fill.style.width = Math.max(6, Math.min(100, Math.round((ms / 130) * 100))) + '%';
          r.ms.textContent = ms + ' ms';
          r.state.innerHTML = ICON_CHECK;
          done++;
          if (done === rows.length) {
            var total = latencies.reduce(function (a, b) { return a + b; }, 0);
            running = false;
            btn.classList.remove('is-loading');
            btn.disabled = false;
            btn.querySelector('.btn-label').textContent = 'Run again';
            setStatus('done', 'Simulated');
            resTitle.textContent = 'Simulation finished';
            resSub.textContent = 'Made-up timings, not a real result';
            scoreEl.textContent = total + ' ms';
            resultEl.classList.add('is-visible');
            later(function () { rows.forEach(function (rr) { rr.row.classList.remove('is-focus'); }); }, 650);
          }
        }, startAt + dur);
      });
    }

    tryForm.addEventListener('submit', function (e) { e.preventDefault(); runCheck(); });
    input.addEventListener('input', function () {
      input.removeAttribute('aria-invalid');
      errEl.hidden = true;
    });

    // Auto-run once when the probe card scrolls into view
    if ('IntersectionObserver' in window) {
      var pio = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (en.isIntersecting && !autoRan) {
            autoRan = true;
            pio.disconnect();
            later(runCheck, 260);
          }
        });
      }, { threshold: 0.3 });
      pio.observe(resultEl);
    } else {
      later(runCheck, 500);
    }
  }

  /* ---------- Copy install commands ---------- */
  var installCopy = UT.$('#installCopy');
  if (installCopy) {
    installCopy.addEventListener('click', function () {
      UT.copyText(UT.$('#installCode').textContent).then(function () {
        UT.toast('Install commands copied.', { type: 'info' });
      }).catch(function () {
        UT.toast('Couldn’t copy automatically. Select the commands and copy them.', { type: 'error' });
      });
    });
  }
})();
