/* ==========================================================================
   Uptimer — update.js
   The notice about a new version, and updating from it. Admins only.
   ========================================================================== */
(function () {
  'use strict';

  var UT = window.UT;
  if (!UT) return;

  var POLL_MS = 3000;
  var SLOW_MS = 5 * 60000;
  var DISMISSED_KEY = 'uptimer.dismissed-update';

  var checkButton = UT.$('#checkUpdates');
  if (checkButton) checkButton.addEventListener('click', function () {
    UT.busy(checkButton, UT.api('POST', 'app/admin/update/check')).then(function (result) {
      if (result.available) window.location.reload();
      else UT.toast('You have the latest version.', { type: 'success' });
    }).catch(UT.showError);
  });

  var notice = UT.$('#updateNotice');
  if (!notice) return;

  var version = notice.getAttribute('data-version');
  var status = notice.getAttribute('data-status');
  var isUnderway = status === 'waiting' || status === 'running';

  function say(title, text) {
    UT.$('#updateTitle').textContent = title;
    UT.$('#updateText').textContent = text;
  }

  function showFailure(error) {
    notice.classList.remove('is-updating');
    UT.$('#updateActions').hidden = false;
    var button = UT.$('#updateNow .btn-label');
    if (button) button.textContent = 'Try again';
    say('The update to ' + version + ' didn’t go through.', error + ' Your current version is still installed.');
  }

  /* While files are replaced the server answers with errors, so those only mean "not yet". */
  function follow() {
    var startedAt = Date.now();
    notice.classList.add('is-updating');
    UT.$('#updateActions').hidden = true;
    say('Updating to ' + version + '…', 'It starts within a minute. Checks pause briefly, and this page reloads when it’s done.');

    (function poll() {
      setTimeout(function () {
        UT.api('GET', 'app/admin/update').then(function (now) {
          if (now.version === version && !now.status) {
            UT.flash.set('Uptimer is now on version ' + version + '.');
            window.location.reload();
            return true;
          }
          if (now.status === 'failed') { showFailure(now.error); return true; }
          if (!now.status) { showFailure('It stopped without saying why. Look in storage/logs on your server.'); return true; }
        }).catch(function () {}).then(function (isOver) {
          if (isOver) return;
          if (Date.now() - startedAt > SLOW_MS) {
            say('Still updating to ' + version + '…', 'This is taking longer than usual. If it doesn’t end, run “php artisan uptimer:update” on your server to see why.');
          }
          poll();
        });
      }, POLL_MS);
    })();
  }

  var dismissed = null;
  try { dismissed = localStorage.getItem(DISMISSED_KEY); } catch (e) {}
  if (!notice.hasAttribute('data-dismissible') || isUnderway || dismissed !== version) notice.hidden = false;

  var dismissButton = UT.$('#updateDismiss');
  if (dismissButton) dismissButton.addEventListener('click', function () {
    try { localStorage.setItem(DISMISSED_KEY, version); } catch (e) {}
    notice.hidden = true;
  });

  var updateButton = UT.$('#updateNow');
  if (updateButton) updateButton.addEventListener('click', function () {
    var needsBackup = notice.hasAttribute('data-needs-backup');
    UT.shell.confirm({
      title: 'Update to Uptimer ' + version + '?',
      text: 'Checks and this site pause for a moment while the files are replaced. ' + (needsBackup
        ? 'Uptimer can’t back up this type of database itself, so make a backup before you go on.'
        : 'Your files, settings and database are backed up first.'),
      confirmLabel: needsBackup ? 'I have a backup, update' : 'Update now',
      danger: false,
      onConfirm: function () {
        UT.busy(updateButton, UT.api('POST', 'app/admin/update', { backed_up: needsBackup })).then(follow).catch(UT.showError);
      }
    });
  });

  if (isUnderway) follow();
  else if (status === 'failed') showFailure(notice.getAttribute('data-error'));
})();
