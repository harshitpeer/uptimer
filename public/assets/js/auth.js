/* ==========================================================================
   Uptimer — auth.js
   Small helpers for the sign-in pages. Every form also works without this.
   ========================================================================== */
(function () {
  'use strict';

  var UT = window.UT;

  UT.$$('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('data-toggle-password'));
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.innerHTML = UT.icon(show ? 'eyeOff' : 'eye');
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      btn.setAttribute('aria-pressed', String(show));
    });
  });

  var flash = UT.flash.pop();
  if (flash) setTimeout(function () { UT.toast(flash.message, { type: flash.type, duration: 6000 }); }, 220);

  UT.$$('.auth__form').forEach(function (form) {
    form.addEventListener('input', function (e) {
      var field = e.target.closest('.field');
      if (field) field.classList.remove('has-error');
      e.target.removeAttribute('aria-invalid');
    });
    form.addEventListener('submit', function () {
      var btn = form.querySelector('[type="submit"]');
      btn.classList.add('is-loading');
      btn.disabled = true;
    });
  });
  window.addEventListener('pageshow', function () {
    UT.$$('.auth__form [type="submit"]').forEach(function (b) { b.classList.remove('is-loading'); b.disabled = false; });
  });

  var zone = UT.$('#timezone');
  if (zone) try { zone.value = Intl.DateTimeFormat().resolvedOptions().timeZone; } catch (e) {}

  var google = UT.$('#googleLogin');
  if (google) try { google.href += '?timezone=' + encodeURIComponent(Intl.DateTimeFormat().resolvedOptions().timeZone); } catch (e) {}

  /* ---------- Password strength ---------- */
  var meter = UT.$('#pwMeter');
  if (meter) {
    var password = UT.$('#password');
    var LABELS = ['8+ characters', 'Weak', 'Fair', 'Good', 'Strong'];
    var strength = function (v) {
      if (!v) return 0;
      var kinds = [/[a-z]/, /[A-Z]/, /\d/, /[^A-Za-z0-9]/].filter(function (re) { return re.test(v); }).length;
      if (v.length < 8 || kinds < 2) return 1;
      if ((kinds === 4 && v.length >= 10) || (kinds === 3 && v.length >= 12)) return 4;
      return kinds >= 3 && v.length >= 10 ? 3 : 2;
    };
    password.addEventListener('input', function () {
      var level = strength(password.value);
      meter.setAttribute('data-level', String(level));
      UT.$('#pwLabel').textContent = LABELS[level];
    });
  }
})();
