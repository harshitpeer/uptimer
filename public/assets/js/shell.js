/* ==========================================================================
   Uptimer — shell.js
   App chrome shared by every signed-in page: sidebar, topbar, command palette,
   notifications, add/edit monitor dialog, confirm dialog.
   ========================================================================== */
(function () {
  'use strict';

  var UT = window.UT;
  if (!UT || !UT.DB) return;

  var esc = UT.esc;
  var instance = { page: 'overview', crumbs: [], editingId: null, pickedGroup: '', palette: null, confirmCb: null, pausing: null, bound: false };

  /* Names are trimmed, so no group can have this one. */
  var NEW_GROUP = ' new';

  function monitorNav() {
    return [
      { id: 'overview', label: 'Overview', href: UT.url('dashboard'), icon: 'grid' },
      { id: 'monitors', label: 'Monitors', href: UT.url('dashboard#monitors'), icon: 'monitor', count: 'monitors' },
      { id: 'incidents', label: 'Incidents', href: UT.url('incidents'), icon: 'alert', count: 'incidents' },
      { id: 'status', label: 'Status page', href: DB().getWorkspace().statusUrl, icon: 'shield', ext: true }
    ];
  }

  function workspaceNav() {
    var items = [
      { id: 'integrations', label: 'Integrations', href: UT.url('integrations'), icon: 'layers' },
      { id: 'settings', label: 'Settings', href: UT.url('settings'), icon: 'settings' }
    ];
    if (DB().getUser().isAdmin) items.push({ id: 'admin', label: 'Admin', href: UT.url('admin'), icon: 'server' });
    return items;
  }
  var ICON_ARROW = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>';
  var ICON_CHEV = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>';

  /* ======================================================================
     Sidebar
     ====================================================================== */
  function sideLink(item) {
    var active = item.id === instance.page;
    var count = '';
    if (item.count === 'monitors') count = '<span class="side-count" data-count-monitors></span>';
    if (item.count === 'incidents') count = '<span class="side-count side-count--alert" data-count-incidents hidden></span>';
    var ext = item.ext ? '<svg class="icon side-link__ext" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 7h10v10"/><path d="M7 17 17 7"/></svg>' : '';
    return '<a class="side-link' + (active ? ' is-active' : '') + '" href="' + esc(item.href) + '"' + (item.ext ? ' target="_blank" rel="noopener"' : '') + (active ? ' aria-current="page"' : '') + '>' +
      UT.icon(item.icon) + '<span>' + item.label + '</span>' + count + ext + '</a>';
  }

  function usageHTML() {
    var u = DB().usage();
    return '<div class="side-usage">' +
      '<div class="side-usage__top"><span>Monitors</span><b data-usage-text>' + u.used + ' of ' + u.limit + '</b></div>' +
      '<div class="side-usage__meter"><i data-usage-bar style="width:' + u.pct + '%"></i></div>' +
      '<div class="side-usage__nums"><span>Limit set by admin</span><a href="' + UT.url('settings#usage') + '">Details</a></div>' +
    '</div>';
  }

  function workspaceListHTML(current) {
    var all = DB().getWorkspaces();
    var limit = DB().getLimits().workspaces;
    return '<div class="workspace-menu__label">Workspaces</div>' +
      '<div class="workspace-menu__list">' + all.map(function (w) {
        var on = w.id === current.id;
        return '<button type="button" data-open-workspace="' + w.id + '"' + (on ? ' aria-current="true"' : '') + '>' +
          '<span class="workspace-menu__tile" aria-hidden="true">' + esc(w.name.trim().charAt(0).toUpperCase()) + '</span>' +
          '<span class="workspace-menu__name">' + esc(w.name) + '</span>' + (on ? UT.icon('check') : '') + '</button>';
      }).join('') + '</div>' +
      (all.length < limit
        ? '<button type="button" data-new-workspace>' + UT.icon('plus') + 'New workspace</button>'
        : '<p class="workspace-menu__note">' + all.length + ' of ' + limit + ' used. The admin sets this limit.</p>') +
      '<div class="workspace-menu__divider"></div>';
  }

  function renderSidebar() {
    var sidebar = UT.$('#sidebar');
    if (!sidebar) return;
    var ws = DB().getWorkspace();
    var user = DB().getUser();
    var wsLetter = (ws.name || 'A').trim().charAt(0).toUpperCase() || 'A';
    sidebar.innerHTML =
      '<div class="sidebar__head">' +
        '<a class="brand brand--dark" href="' + UT.url('dashboard') + '" aria-label="Uptimer home">' +
          '<svg class="brand-mark" viewBox="0 0 32 32" aria-hidden="true"><rect width="32" height="32" rx="9" fill="#C8F169"/><path d="M5 17h5.2l2.6-7.2 4.1 14.2 3.1-9.2 1.9 2.2H27" fill="none" stroke="#0B1A13" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>' +
          '<span>uptimer</span>' +
        '</a>' +
        '<button class="icon-btn icon-btn--dark sidebar__close" type="button" data-sidebar-close aria-label="Close navigation">' + UT.icon('x') + '</button>' +
      '</div>' +
      '<div class="workspace-wrap">' +
        '<button class="workspace" type="button" id="workspaceBtn" aria-haspopup="true" aria-expanded="false">' +
          '<span class="workspace__avatar" aria-hidden="true">' + esc(wsLetter) + '</span>' +
          '<span class="workspace__text"><strong>' + esc(ws.name) + '</strong><small>Self-hosted</small></span>' +
          UT.icon('chevronDown', 'workspace__chev') +
        '</button>' +
        '<div class="workspace-menu" id="workspaceMenu" hidden>' +
          workspaceListHTML(ws) +
          '<a href="' + UT.url('settings') + '">' + UT.icon('settings') + 'Workspace settings</a>' +
          '<a href="' + UT.url('settings#usage') + '">' + UT.icon('chart') + 'Usage &amp; limits</a>' +
          '<a href="' + esc(ws.statusUrl) + '" target="_blank" rel="noopener">' + UT.icon('external') + 'View public status</a>' +
        '</div>' +
      '</div>' +
      '<nav class="side-nav" aria-label="App navigation">' +
        '<span class="side-label">Monitor</span>' +
        monitorNav().map(sideLink).join('') +
        '<span class="side-label">Workspace</span>' +
        workspaceNav().map(sideLink).join('') +
      '</nav>' +
      usageHTML() +
      '<div class="side-user">' +
        '<span class="side-user__avatar" data-user-initials aria-hidden="true">' + esc(UT.initials(user.name)) + '</span>' +
        '<div class="side-user__text"><strong data-user-name>' + esc(user.name) + '</strong><small data-user-email>' + esc(user.email) + '</small></div>' +
        '<button class="icon-btn icon-btn--dark" type="button" id="logoutBtn" aria-label="Log out" title="Log out">' + UT.icon('logout') + '</button>' +
      '</div>';
  }

  function DB() { return UT.DB; }

  /* ======================================================================
     Topbar
     ====================================================================== */
  function crumbsHTML(crumbs) {
    var parts = [];
    crumbs.forEach(function (c, i) {
      var last = i === crumbs.length - 1;
      if (i) parts.push('<span class="crumbs__sep" aria-hidden="true">' + UT.icon('chevronRight') + '</span>');
      if (last) parts.push('<strong aria-current="page">' + esc(c.label) + '</strong>');
      else if (c.href) parts.push('<a href="' + esc(c.href) + '">' + esc(c.label) + '</a>');
      else parts.push('<span>' + esc(c.label) + '</span>');
    });
    return parts.join('');
  }

  function renderTopbar() {
    var topbar = UT.$('#topbar');
    if (!topbar) return;
    var isMac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent || '');
    topbar.innerHTML =
      '<div class="topbar__left">' +
        '<button class="icon-btn topbar__menu" type="button" data-sidebar-open aria-label="Open navigation">' + UT.icon('menu') + '</button>' +
        '<nav class="crumbs" aria-label="Breadcrumb">' + crumbsHTML(instance.crumbs) + '</nav>' +
      '</div>' +
      '<div class="topbar__right">' +
        '<button class="search-trigger" type="button" id="searchTrigger" aria-label="Search monitors and pages">' + UT.icon('search') + '<span>Search monitors…</span><kbd>' + (isMac ? '⌘K' : 'Ctrl K') + '</kbd></button>' +
        '<button class="icon-btn has-dot" type="button" id="bellBtn" aria-label="Notifications" aria-haspopup="true" aria-expanded="false">' + UT.icon('bell') + '<i class="bell-dot" id="bellDot" hidden></i></button>' +
        '<button class="btn btn-dark btn-sm topbar__new" type="button" data-new-monitor>' + UT.icon('plus') + '<span class="topbar__new-label">New monitor</span></button>' +
      '</div>';
  }

  /* Which incidents were on screen when "Mark all read" was pressed. */
  function activeMarker() { return DB().activeIncidents().map(function (i) { return i.id; }).sort().join(','); }
  function readMarker() { try { return localStorage.getItem('uptimer.notif.read'); } catch (e) { return null; } }

  function updateCounts() {
    var monitors = DB().getMonitors();
    var activeInc = DB().activeIncidents().length;

    var mc = UT.$('[data-count-monitors]');
    if (mc) mc.textContent = String(monitors.length);

    var ic = UT.$('[data-count-incidents]');
    if (ic) {
      ic.textContent = String(activeInc);
      ic.hidden = activeInc === 0;
    }

    var u = DB().usage();
    UT.$$('[data-usage-bar]').forEach(function (el) { el.style.width = u.pct + '%'; });
    UT.$$('[data-usage-text]').forEach(function (el) { el.textContent = u.used + ' of ' + u.limit; });

    var dot = UT.$('#bellDot');
    if (dot) {
      dot.hidden = !activeInc || readMarker() === activeMarker();
    }
  }

  /* ======================================================================
     Overlays
     ====================================================================== */
  function ensureOverlays() {
    if (UT.$('#monitorDialog')) return;

    var intervalOpts = DB().getIntervals().map(function (o) { return '<option value="' + o.value + '">' + esc(o.label) + '</option>'; }).join('');

    var html =
      /* Notifications */
      '<div class="notif-pop" id="notifPop" hidden role="dialog" aria-label="Notifications">' +
        '<div class="notif-pop__head"><strong>Notifications</strong><button type="button" id="notifReadAll">Mark all read</button></div>' +
        '<div id="notifList"></div>' +
        '<div class="notif-pop__foot"><a class="link-underline" href="' + UT.url('incidents') + '">See every incident</a></div>' +
      '</div>' +

      /* Command palette */
      '<dialog class="cmd" id="cmdPalette" aria-label="Command menu">' +
        '<div class="cmd__search">' + UT.icon('search') +
          '<input id="cmdInput" type="text" placeholder="Jump to a monitor or page…" autocomplete="off" spellcheck="false" aria-label="Search monitors and pages" aria-controls="cmdList">' +
          '<kbd>ESC</kbd>' +
        '</div>' +
        '<div class="cmd__list" id="cmdList" role="listbox" aria-label="Results"></div>' +
        '<div class="cmd__foot"><span><kbd>↑</kbd><kbd>↓</kbd> navigate</span><span><kbd>↵</kbd> open</span><span><kbd>esc</kbd> close</span></div>' +
      '</dialog>' +

      /* Add / edit monitor */
      '<dialog class="modal" id="monitorDialog" aria-labelledby="monitorDialogTitle">' +
        '<form class="modal__form" id="monitorForm" novalidate>' +
          '<div class="modal__head">' +
            '<div class="modal__title-row">' +
              '<span class="modal__icon modal__icon--ink" aria-hidden="true">' + UT.icon('pulse') + '</span>' +
              '<div><h2 class="modal__title" id="monitorDialogTitle">Add a monitor</h2><p class="modal__sub" id="monitorDialogSub">Uptimer starts checking as soon as you save.</p></div>' +
            '</div>' +
            '<button class="icon-btn" type="button" data-close-dialog aria-label="Close dialog">' + UT.icon('x') + '</button>' +
          '</div>' +
          '<div class="modal__body">' +
            '<div class="field" id="mfNameField">' +
              '<label for="mfName">Display name</label>' +
              '<input class="input" id="mfName" name="name" type="text" placeholder="e.g. Checkout API" maxlength="60" autocomplete="off">' +
            '</div>' +
            '<div class="field" id="mfUrlField">' +
              '<label for="mfUrl">URL to monitor</label>' +
              '<input class="input" id="mfUrl" name="url" type="text" inputmode="url" placeholder="https://api.example.com/health" autocomplete="off" spellcheck="false">' +
            '</div>' +
            '<div class="form-row">' +
              '<div class="field"><label for="mfGroup" id="mfGroupLabel">Group</label>' +
                '<select class="select" id="mfGroup" name="group" aria-describedby="mfGroupHint"></select>' +
                '<div class="input-wrap input-wrap--action input-wrap--plain" id="mfNewGroupWrap" hidden>' +
                  '<input class="input" id="mfNewGroup" type="text" placeholder="e.g. Payments" maxlength="40" autocomplete="off" aria-label="New group name" aria-describedby="mfGroupHint">' +
                  '<button class="input-action" type="button" id="mfNewGroupCancel" aria-label="Back to the list of groups" title="Back to the list of groups">' + UT.icon('x') + '</button>' +
                '</div>' +
                '<p class="field__hint" id="mfGroupHint">Optional. Monitors in a group are listed together on your status page.</p>' +
              '</div>' +
              '<div class="field"><label for="mfInterval">Check interval</label><select class="select" id="mfInterval" name="interval">' + intervalOpts + '</select></div>' +
            '</div>' +
            '<div class="field">' +
              '<span class="field__label" id="mfChannelsLabel">Alert channels <small>Who gets woken up</small></span>' +
              '<div class="picks" id="mfChannels" role="group" aria-labelledby="mfChannelsLabel"></div>' +
            '</div>' +
            '<div class="form-row">' +
              '<div class="field"><label for="mfThreshold">Slow above <small>milliseconds</small></label><input class="input" id="mfThreshold" type="number" min="100" max="10000" inputmode="numeric"></div>' +
              '<div class="field"><span class="field__label">Status page</span><label class="check" style="min-height:44px;align-items:center"><input type="checkbox" id="mfPublic"><span class="check__box">' + UT.icon('check') + '</span><span>Show this monitor</span></label></div>' +
            '</div>' +
            '<p class="form-error" id="monitorFormError" role="alert" hidden></p>' +
          '</div>' +
          '<div class="modal__foot">' +
            '<button class="btn btn-ghost" type="button" data-close-dialog>Cancel</button>' +
            '<button class="btn btn-dark" type="submit" id="monitorSubmit"><span class="btn-label">Create monitor</span></button>' +
          '</div>' +
        '</form>' +
      '</dialog>' +

      /* Confirm */
      '<dialog class="modal modal--sm" id="confirmDialog" aria-labelledby="confirmTitle">' +
        '<div class="modal__head">' +
          '<div class="modal__title-row">' +
            '<span class="modal__icon modal__icon--danger" aria-hidden="true" id="confirmIcon">' + UT.icon('alert') + '</span>' +
            '<div><h2 class="modal__title" id="confirmTitle">Are you sure?</h2></div>' +
          '</div>' +
          '<button class="icon-btn" type="button" data-close-dialog aria-label="Close dialog">' + UT.icon('x') + '</button>' +
        '</div>' +
        '<div class="modal__body modal__body--confirm"><p class="confirm-text" id="confirmText"></p></div>' +
        '<div class="modal__foot">' +
          '<button class="btn btn-ghost" type="button" data-close-dialog>Cancel</button>' +
          '<button class="btn btn-danger" type="button" id="confirmOk"><span class="btn-label">Delete</span></button>' +
        '</div>' +
      '</dialog>' +

      /* Pause */
      '<dialog class="modal modal--sm" id="pauseDialog" aria-labelledby="pauseTitle">' +
        '<div class="modal__head">' +
          '<div class="modal__title-row">' +
            '<span class="modal__icon modal__icon--ink" aria-hidden="true">' + UT.icon('pause') + '</span>' +
            '<div><h2 class="modal__title" id="pauseTitle">Pause monitoring</h2><p class="modal__sub">No checks or alerts until it resumes.</p></div>' +
          '</div>' +
          '<button class="icon-btn" type="button" data-close-dialog aria-label="Close dialog">' + UT.icon('x') + '</button>' +
        '</div>' +
        '<div class="modal__body"><div class="pause-options" id="pauseOptions"></div></div>' +
      '</dialog>' +

      /* New workspace */
      '<dialog class="modal modal--sm" id="workspaceDialog" aria-labelledby="workspaceDialogTitle">' +
        '<form class="modal__form" id="workspaceDialogForm" novalidate>' +
          '<div class="modal__head">' +
            '<div class="modal__title-row">' +
              '<span class="modal__icon modal__icon--ink" aria-hidden="true">' + UT.icon('layers') + '</span>' +
              '<div><h2 class="modal__title" id="workspaceDialogTitle">New workspace</h2><p class="modal__sub">It gets its own monitors, integrations and status page.</p></div>' +
            '</div>' +
            '<button class="icon-btn" type="button" data-close-dialog aria-label="Close dialog">' + UT.icon('x') + '</button>' +
          '</div>' +
          '<div class="modal__body">' +
            '<div class="field"><label for="newWsName">Workspace name</label><input class="input" id="newWsName" name="name" type="text" maxlength="40" autocomplete="off"></div>' +
            '<p class="form-error" id="workspaceFormError" role="alert" hidden></p>' +
          '</div>' +
          '<div class="modal__foot">' +
            '<button class="btn btn-ghost" type="button" data-close-dialog>Cancel</button>' +
            '<button class="btn btn-dark" type="submit"><span class="btn-label">Create workspace</span></button>' +
          '</div>' +
        '</form>' +
      '</dialog>';

    var holder = document.createElement('div');
    holder.innerHTML = html;
    while (holder.firstChild) document.body.appendChild(holder.firstChild);

    bindOverlayEvents();
  }

  function bindOverlayEvents() {
    /* Close buttons + backdrop clicks (delegated, works after re-renders) */
    var pressedOn = null;
    document.addEventListener('pointerdown', function (e) { pressedOn = e.target; });
    document.addEventListener('click', function (e) {
      var closer = e.target.closest('[data-close-dialog]');
      if (closer) {
        var d = closer.closest('dialog');
        if (d && d.open) d.close();
        return;
      }
      if (e.target && e.target.tagName === 'DIALOG' && e.target.open && pressedOn === e.target) {
        // click on backdrop closes, but not a drag that started inside, like selecting text
        e.target.close();
      }
    });

    /* Monitor form */
    var form = UT.$('#monitorForm');
    var nameEl = UT.$('#mfName');
    var urlEl = UT.$('#mfUrl');
    var errEl = UT.$('#monitorFormError');

    nameEl.addEventListener('input', function () { nameEl.removeAttribute('aria-invalid'); errEl.hidden = true; });
    urlEl.addEventListener('input', function () { urlEl.removeAttribute('aria-invalid'); errEl.hidden = true; });

    var groupEl = UT.$('#mfGroup');
    var newGroupEl = UT.$('#mfNewGroup');
    var keepExistingGroup = function () {
      errEl.hidden = true;
      showNewGroup(false);
      groupEl.focus();
    };

    groupEl.addEventListener('change', function () {
      if (groupEl.value === NEW_GROUP) {
        showNewGroup(true);
        newGroupEl.focus();
      } else {
        instance.pickedGroup = groupEl.value;
      }
    });
    newGroupEl.addEventListener('input', function () { newGroupEl.removeAttribute('aria-invalid'); errEl.hidden = true; });
    newGroupEl.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        // Leaves the new name, not the whole dialog.
        e.preventDefault();
        e.stopPropagation();
        keepExistingGroup();
      }
    });
    UT.$('#mfNewGroupCancel').addEventListener('click', keepExistingGroup);

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var name = nameEl.value.trim();
      var rawUrl = urlEl.value.trim();
      var url = UT.normalizeUrl(rawUrl);
      var addsGroup = !UT.$('#mfNewGroupWrap').hidden;
      var group = addsGroup ? matchGroup(newGroupEl.value.trim()) : groupEl.value;
      var interval = parseInt(UT.$('#mfInterval').value, 10) || 60;
      var channels = UT.$$('#mfChannels input[name="channels"]:checked').map(function (i) { return i.value; });

      var firstBad = null;
      var messages = [];
      if (name.length < 2) {
        nameEl.setAttribute('aria-invalid', 'true');
        messages.push('Give your monitor a name.');
        firstBad = firstBad || nameEl;
      }
      if (!url) {
        urlEl.setAttribute('aria-invalid', 'true');
        messages.push('Enter a valid URL, like https://example.com/health.');
        firstBad = firstBad || urlEl;
      }
      if (addsGroup && !group) {
        newGroupEl.setAttribute('aria-invalid', 'true');
        messages.push('Name the new group, or choose one from the list.');
        firstBad = firstBad || newGroupEl;
      }
      if (messages.length) {
        errEl.innerHTML = UT.icon('alertCircle');
        errEl.appendChild(document.createTextNode(' ' + messages[0]));
        errEl.hidden = false;
        if (firstBad) firstBad.focus();
        return;
      }

      var threshold = parseInt(UT.$('#mfThreshold').value, 10);
      var payload = {
        name: name, url: url, group: group || null, interval: interval, channels: channels,
        threshold_ms: isNaN(threshold) ? null : threshold, is_public: UT.$('#mfPublic').checked
      };
      var id = instance.editingId;
      UT.busy(UT.$('#monitorSubmit'), id ? DB().updateMonitor(id, payload) : DB().addMonitor(payload)).then(function () {
        var dlg = UT.$('#monitorDialog');
        if (dlg.open) dlg.close();
        UT.toast(id ? name + ' updated.' : name + ' is now being monitored.', { type: 'success' });
      }).catch(function (err) {
        errEl.innerHTML = UT.icon('alertCircle');
        errEl.appendChild(document.createTextNode(' ' + err.message));
        errEl.hidden = false;
      });
    });

    /* New workspace form */
    UT.$('#workspaceDialogForm').addEventListener('submit', function (e) {
      e.preventDefault();
      var input = UT.$('#newWsName');
      var name = input.value.trim();
      var error = UT.$('#workspaceFormError');
      var fail = function (message) {
        input.setAttribute('aria-invalid', 'true');
        error.innerHTML = UT.icon('alertCircle');
        error.appendChild(document.createTextNode(' ' + message));
        error.hidden = false;
        input.focus();
      };
      if (name.length < 2) { fail('Give your workspace a name of at least 2 characters.'); return; }
      UT.busy(e.target.querySelector('[type="submit"]'), UT.api('POST', 'app/workspaces', { name: name })).then(function () {
        UT.flash.set(name + ' is ready.');
        window.location.href = UT.url('dashboard');
      }).catch(function (err) { fail(err.message); });
    });

    /* Confirm dialog */
    var okBtn = UT.$('#confirmOk');
    okBtn.addEventListener('click', function () {
      var cb = instance.confirmCb;
      instance.confirmCb = null;
      var dlg = UT.$('#confirmDialog');
      if (dlg.open) dlg.close();
      if (typeof cb === 'function') cb();
    });
    UT.$('#confirmDialog').addEventListener('close', function () { instance.confirmCb = null; });

    /* Pause dialog */
    UT.$('#pauseOptions').addEventListener('click', function (e) {
      var option = e.target.closest('[data-until]');
      if (!option) return;
      var monitor = instance.pausing;
      var until = Number(option.getAttribute('data-until')) || null;
      UT.busy(option, DB().setPaused(monitor.id, true, until)).then(function () {
        UT.$('#pauseDialog').close();
        UT.toast(monitor.name + (until ? ' paused until ' + UT.fmtUntil(until) + '.' : ' monitoring paused.'), { type: 'info' });
      }).catch(UT.showError);
    });

    /* Command palette */
    bindPalette();
  }

  /* ======================================================================
     Monitor dialog
     ====================================================================== */
  /* Swaps the group list for a text box, and back to the last group picked. */
  function showNewGroup(on) {
    UT.$('#mfGroup').hidden = on;
    UT.$('#mfNewGroupWrap').hidden = !on;
    UT.$('#mfGroupLabel').htmlFor = on ? 'mfNewGroup' : 'mfGroup';
    UT.$('#mfNewGroup').value = '';
    UT.$('#mfNewGroup').removeAttribute('aria-invalid');
    if (!on) UT.$('#mfGroup').value = instance.pickedGroup;
  }

  /* Reuses a group that differs only by case, so "core api" joins "Core API". */
  function matchGroup(name) {
    return DB().getGroups().find(function (g) { return g.toLowerCase() === name.toLowerCase(); }) || name;
  }

  /* A copy starts from an existing monitor's settings but is saved as a new one. */
  function openMonitorDialog(monitor, isCopy) {
    ensureOverlays();
    var dlg = UT.$('#monitorDialog');
    var form = UT.$('#monitorForm');
    var errEl = UT.$('#monitorFormError');
    var ws = DB().getWorkspace();
    var isEdit = !!monitor && !isCopy;
    instance.editingId = isEdit ? monitor.id : null;

    form.reset();
    errEl.hidden = true;
    UT.$('#mfName').removeAttribute('aria-invalid');
    UT.$('#mfUrl').removeAttribute('aria-invalid');

    UT.$('#monitorDialogTitle').textContent = isEdit ? 'Edit monitor' : isCopy ? 'Duplicate monitor' : 'Add a monitor';
    UT.$('#monitorDialogSub').textContent = isEdit ? 'Changes apply from the next check. Your history stays intact.' : isCopy ? 'Starts with the settings of ' + monitor.name + '. Change what’s different.' : 'Uptimer starts checking as soon as you save.';
    UT.$('#monitorSubmit .btn-label').textContent = isEdit ? 'Save changes' : 'Create monitor';

    UT.$('#mfName').value = !monitor ? '' : isCopy ? monitor.name.slice(0, 55) + ' copy' : monitor.name;
    UT.$('#mfUrl').value = monitor ? monitor.url : '';

    var groups = DB().getGroups();
    UT.$('#mfGroup').innerHTML = '<option value="">No group</option>' + groups.map(function (g) { return '<option value="' + esc(g) + '">' + esc(g) + '</option>'; }).join('') +
      '<hr><option value="' + NEW_GROUP + '">+ New group…</option>';
    instance.pickedGroup = (monitor && monitor.group) || '';
    showNewGroup(false);
    UT.$('#mfThreshold').value = monitor && monitor.thresholdMs ? monitor.thresholdMs : '';
    UT.$('#mfThreshold').placeholder = String(ws.thresholdMs);
    UT.$('#mfPublic').checked = monitor ? monitor.isPublic : true;

    var intervalSel = UT.$('#mfInterval');
    var wantInterval = monitor ? monitor.interval : (ws.defaultInterval || 60);
    intervalSel.value = String(wantInterval);
    if (intervalSel.value !== String(wantInterval)) {
      // Set through the API, or shorter than this server now allows.
      if (wantInterval >= DB().getLimits().minIntervalSec) intervalSel.add(new Option('Every ' + wantInterval + ' seconds', wantInterval, true, true));
      else intervalSel.selectedIndex = 0;
    }

    var connected = DB().getChannels();
    UT.$('#mfChannels').innerHTML = connected.map(function (c) {
      var on = !monitor || monitor.channels.indexOf(c.id) !== -1;
      return '<label class="pick"><input type="checkbox" name="channels" value="' + esc(c.id) + '"' + (on ? ' checked' : '') + '><span>' + esc(c.label) + '</span></label>';
    }).join('') || '<a class="link-underline" style="font-size:13px" href="' + UT.url('integrations') + '">Connect a channel first</a>';

    if (typeof dlg.showModal === 'function') dlg.showModal();
    else dlg.setAttribute('open', '');
    setTimeout(function () {
      UT.$('#mfName').focus();
      if (isCopy) UT.$('#mfName').select();
    }, 50);
  }

  /* ======================================================================
     Pausing and checking, shared by the overview and the monitor page
     ====================================================================== */
  function openPauseDialog(monitor) {
    ensureOverlays();
    instance.pausing = monitor;
    UT.$('#pauseTitle').textContent = 'Pause ' + monitor.name;

    var hour = 3600000;
    var tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    tomorrow.setHours(9, 0, 0, 0);
    var options = [
      ['For 1 hour', Date.now() + hour],
      ['For 4 hours', Date.now() + 4 * hour],
      ['Until tomorrow morning', tomorrow.getTime()],
      ['Until I resume it', null]
    ];
    UT.$('#pauseOptions').innerHTML = options.map(function (o) {
      return '<button class="pause-option" type="button" data-until="' + (o[1] || '') + '"><strong>' + o[0] + '</strong>' +
        '<span>' + (o[1] ? 'Resumes ' + esc(UT.fmtUntil(o[1])) : 'No end time') + '</span></button>';
    }).join('');
    UT.$('#pauseDialog').showModal();
  }

  function checkNow(monitor) {
    return DB().checkNow(monitor.id).then(function (result) {
      if (result.passed) UT.toast(monitor.name + ' responded in ' + UT.fmtMs(result.ms) + '.', { type: 'success' });
      else UT.toast(monitor.name + ' failed the check: ' + result.error + '.', { type: 'error' });
    }).catch(UT.showError);
  }

  function openWorkspaceDialog() {
    closeWsMenu();
    closeSidebar();
    UT.$('#workspaceDialogForm').reset();
    UT.$('#workspaceFormError').hidden = true;
    UT.$('#newWsName').removeAttribute('aria-invalid');
    UT.$('#workspaceDialog').showModal();
    UT.$('#newWsName').focus();
  }

  function switchWorkspace(btn) {
    if (btn.hasAttribute('aria-current')) { closeWsMenu(); return; }
    UT.busy(btn, UT.api('PUT', 'app/workspaces/' + btn.getAttribute('data-open-workspace') + '/open')).then(function () {
      window.location.href = UT.url('dashboard');
    }).catch(UT.showError);
  }

  /* ======================================================================
     Confirm dialog
     ====================================================================== */
  function confirmDialog(opts) {
    ensureOverlays();
    opts = opts || {};
    var dlg = UT.$('#confirmDialog');
    UT.$('#confirmTitle').textContent = opts.title || 'Are you sure?';
    UT.$('#confirmText').textContent = opts.text || '';
    var ok = UT.$('#confirmOk');
    ok.className = 'btn ' + (opts.danger === false ? 'btn-dark' : 'btn-danger');
    ok.querySelector('.btn-label').textContent = opts.confirmLabel || 'Confirm';
    var icon = UT.$('#confirmIcon');
    icon.className = 'modal__icon ' + (opts.danger === false ? 'modal__icon--ink' : 'modal__icon--danger');
    icon.innerHTML = UT.icon(opts.icon || (opts.danger === false ? 'info' : 'alert'));
    instance.confirmCb = opts.onConfirm || null;
    if (typeof dlg.showModal === 'function') dlg.showModal();
    else dlg.setAttribute('open', '');
    setTimeout(function () { ok.focus(); }, 50);
  }

  /* ======================================================================
     Notifications popover
     ====================================================================== */
  function renderNotif() {
    var list = UT.$('#notifList');
    if (!list) return;
    var incidents = DB().allIncidents();
    var ongoing = DB().activeIncidents();
    var recentResolved = incidents.filter(function (i) { return i.recovered || !i.ongoing; }).slice(0, 3);
    var items = ongoing.concat(recentResolved);
    list.innerHTML = '';
    if (!items.length) {
      var empty = document.createElement('div');
      empty.className = 'notif-item';
      empty.innerHTML = '<span class="notif-item__icon notif-item__icon--resolved">' + UT.icon('checkCircle') + '</span>' +
        '<div class="notif-item__body"><strong>All quiet — nothing to report</strong><small>We’ll ping you the moment a monitor changes state.</small></div>';
      list.appendChild(empty);
      return;
    }
    items.forEach(function (inc) {
      var isOngoing = inc.ongoing && !inc.recovered;
      var kind = isOngoing ? inc.impact : 'resolved';
      var icon = kind === 'down' ? 'xCircle' : kind === 'degraded' ? 'alert' : 'checkCircle';
      var title = isOngoing ? inc.monitorName + (inc.impact === 'down' ? ' is down' : ' is degraded') : inc.monitorName + ' recovered';
      var sub = inc.title + ' · ' + (isOngoing ? 'started ' + UT.timeAgo(inc.startTs) : 'recovered ' + UT.timeAgo(inc.endTs));
      var a = document.createElement('a');
      a.className = 'notif-item';
      a.href = UT.url('monitors/') + encodeURIComponent(inc.monitorId);
      a.innerHTML = '<span class="notif-item__icon notif-item__icon--' + kind + '">' + UT.icon(icon) + '</span>' +
        '<span class="notif-item__body"><strong></strong><small></small></span>' +
        '<span class="notif-item__time"></span>';
      a.querySelector('strong').textContent = title;
      a.querySelector('small').textContent = sub;
      a.querySelector('.notif-item__time').textContent = isOngoing ? UT.timeAgo(inc.startTs) : UT.timeAgo(inc.endTs);
      list.appendChild(a);
    });
  }

  function closeNotif() {
    var pop = UT.$('#notifPop');
    var bell = UT.$('#bellBtn');
    if (pop) pop.hidden = true;
    if (bell) bell.setAttribute('aria-expanded', 'false');
  }

  function toggleNotif() {
    var pop = UT.$('#notifPop');
    var bell = UT.$('#bellBtn');
    if (!pop || !bell) return;
    var open = pop.hidden;
    if (open) renderNotif();
    pop.hidden = !open;
    bell.setAttribute('aria-expanded', String(open));
  }

  /* ======================================================================
     Command palette
     ====================================================================== */
  function paletteData() {
    var items = [];
    DB().getMonitors().forEach(function (m) {
      items.push({
        group: 'Monitors', kind: 'monitor', label: m.name, sub: m.host,
        href: UT.url('monitors/') + encodeURIComponent(m.id), tile: m.tile, hue: m.hue, status: m.status,
        keywords: (m.name + ' ' + m.host + ' ' + (m.group || '')).toLowerCase()
      });
    });
    [
      { label: 'Overview', sub: 'Uptime dashboard', href: UT.url('dashboard'), icon: 'grid', keywords: 'overview dashboard home' },
      { label: 'Incidents', sub: 'Active and past incidents', href: UT.url('incidents'), icon: 'alert', keywords: 'incidents outages' },
      { label: 'Integrations', sub: 'Slack, PagerDuty, webhooks and more', href: UT.url('integrations'), icon: 'layers', keywords: 'integrations alerts channels' },
      { label: 'Settings', sub: 'Profile, workspace, notifications, usage, API', href: UT.url('settings'), icon: 'settings', keywords: 'settings profile usage limits api workspace' },
      { label: 'Public status page', sub: 'What your visitors see', href: DB().getWorkspace().statusUrl, icon: 'shield', keywords: 'status public page' }
    ].concat(DB().getUser().isAdmin ? [
      { label: 'Admin', sub: 'Sign-up, limits and people', href: UT.url('admin'), icon: 'server', keywords: 'admin server accounts users' }
    ] : []).forEach(function (p) {
      items.push({ group: 'Pages', kind: 'page', label: p.label, sub: p.sub, href: p.href, icon: p.icon, keywords: p.keywords });
    });
    items.push({ group: 'Actions', kind: 'action', label: 'Add a new monitor', sub: 'Start watching another endpoint', action: 'new', icon: 'plus', keywords: 'new add create monitor endpoint' });
    return items;
  }

  function bindPalette() {
    var dlg = UT.$('#cmdPalette');
    var input = UT.$('#cmdInput');
    var list = UT.$('#cmdList');
    var palette = { items: [], active: 0 };
    instance.palette = palette;

    function matches(item, q) {
      if (!q) return true;
      return q.split(/\s+/).every(function (tok) { return (item.label + ' ' + item.sub + ' ' + item.keywords).toLowerCase().indexOf(tok) !== -1; });
    }

    function paintActive(scroll) {
      UT.$$('.cmd__item', list).forEach(function (el) {
        var on = parseInt(el.getAttribute('data-index'), 10) === palette.active;
        el.classList.toggle('is-active', on);
        el.setAttribute('aria-selected', String(on));
        if (on && scroll) el.scrollIntoView({ block: 'nearest' });
      });
    }

    function render(query) {
      var q = (query || '').trim().toLowerCase();
      var all = paletteData().filter(function (it) { return matches(it, q); });
      palette.items = all;
      palette.active = 0;
      list.innerHTML = '';
      if (!all.length) {
        var e = document.createElement('div');
        e.className = 'cmd__empty';
        e.textContent = 'No monitors or pages match “' + query.trim() + '”.';
        list.appendChild(e);
        return;
      }
      var lastGroup = '';
      var frag = document.createDocumentFragment();
      all.forEach(function (it, idx) {
        if (it.group !== lastGroup) {
          lastGroup = it.group;
          var g = document.createElement('div');
          g.className = 'cmd__group';
          g.textContent = it.group;
          frag.appendChild(g);
        }
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'cmd__item';
        btn.setAttribute('data-index', String(idx));
        btn.setAttribute('role', 'option');
        btn.setAttribute('aria-selected', 'false');
        var iconHTML = it.kind === 'monitor'
          ? '<span class="tile tile--sm tile--' + esc(it.hue) + '">' + esc(it.tile) + '</span>'
          : '<span class="cmd__item__icon">' + UT.icon(it.icon) + '</span>';
        var metaHTML = it.kind === 'monitor'
          ? UT.statusPill(it.status)
          : '<span class="cmd__item__icon" style="background:transparent;width:22px;height:22px">' + ICON_ARROW + '</span>';
        btn.innerHTML = iconHTML + '<span class="cmd__item__text"><strong></strong><small></small></span><span class="cmd__item__meta">' + metaHTML + '</span>';
        btn.querySelector('strong').textContent = it.label;
        btn.querySelector('small').textContent = it.sub;
        frag.appendChild(btn);
      });
      list.appendChild(frag);
      paintActive(false);
    }

    function activate(item) {
      if (!item) return;
      if (dlg.open) dlg.close();
      if (item.action === 'new') {
        openMonitorDialog(null);
      } else if (item.href) {
        window.location.href = item.href;
      }
    }

    input.addEventListener('input', function () { render(input.value); });
    list.addEventListener('click', function (e) {
      var el = e.target.closest('.cmd__item');
      if (!el) return;
      activate(palette.items[parseInt(el.getAttribute('data-index'), 10)]);
    });
    list.addEventListener('pointermove', function (e) {
      var el = e.target.closest('.cmd__item');
      if (!el) return;
      var idx = parseInt(el.getAttribute('data-index'), 10);
      if (idx !== palette.active) { palette.active = idx; paintActive(false); }
    });
    input.addEventListener('keydown', function (e) {
      var n = palette.items.length;
      if (e.key === 'ArrowDown' && n) {
        e.preventDefault();
        palette.active = (palette.active + 1) % n;
        paintActive(true);
      } else if (e.key === 'ArrowUp' && n) {
        e.preventDefault();
        palette.active = (palette.active - 1 + n) % n;
        paintActive(true);
      } else if (e.key === 'Enter') {
        e.preventDefault();
        activate(palette.items[palette.active]);
      } else if (e.key === 'Escape') {
        dlg.close();
      }
    });
  }

  function openPalette() {
    ensureOverlays();
    var dlg = UT.$('#cmdPalette');
    var input = UT.$('#cmdInput');
    if (!dlg || dlg.open) return;
    input.value = '';
    input.dispatchEvent(new Event('input'));
    if (typeof dlg.showModal === 'function') dlg.showModal();
    else dlg.setAttribute('open', '');
    setTimeout(function () { input.focus(); }, 40);
  }

  /* ======================================================================
     Global bindings
     ====================================================================== */
  function closeSidebar() {
    var sidebar = UT.$('#sidebar');
    if (sidebar) sidebar.classList.remove('is-open');
    UT.$$('.sidebar-overlay').forEach(function (o) { o.classList.remove('is-open'); });
  }

  function closeWsMenu() {
    var menu = UT.$('#workspaceMenu');
    var btn = UT.$('#workspaceBtn');
    if (menu) menu.hidden = true;
    if (btn) btn.setAttribute('aria-expanded', 'false');
  }

  function bindGlobal() {
    if (instance.bound) return;
    instance.bound = true;

    document.addEventListener('click', function (e) {
      if (e.target.closest('[data-sidebar-open]')) {
        var sb = UT.$('#sidebar');
        if (sb) sb.classList.add('is-open');
        UT.$$('.sidebar-overlay').forEach(function (o) { o.classList.add('is-open'); });
        return;
      }
      if (e.target.closest('[data-sidebar-close]')) {
        closeSidebar();
        return;
      }
      if (e.target.closest('#workspaceBtn')) {
        var menu = UT.$('#workspaceMenu');
        var btn = UT.$('#workspaceBtn');
        if (menu && btn) {
          var open = menu.hidden;
          menu.hidden = !open;
          btn.setAttribute('aria-expanded', String(open));
        }
        return;
      }
      if (e.target.closest('[data-new-workspace]')) {
        openWorkspaceDialog();
        return;
      }
      var target = e.target.closest('[data-open-workspace]');
      if (target) {
        switchWorkspace(target);
        return;
      }
      if (!e.target.closest('.workspace-wrap')) closeWsMenu();

      if (e.target.closest('#logoutBtn')) {
        UT.$('#logoutForm').submit();
        return;
      }
      if (e.target.closest('#searchTrigger')) {
        openPalette();
        return;
      }
      if (e.target.closest('#bellBtn')) {
        e.stopPropagation();
        toggleNotif();
        return;
      }
      if (e.target.closest('[data-new-monitor]')) {
        openMonitorDialog(null);
        return;
      }
      if (e.target.closest('#notifReadAll')) {
        try { localStorage.setItem('uptimer.notif.read', activeMarker()); } catch (err) {}
        updateCounts();
        closeNotif();
        UT.toast('All notifications marked as read.', { type: 'info' });
        return;
      }
      if (!e.target.closest('#notifPop') && !e.target.closest('#bellBtn')) closeNotif();
    });

    document.addEventListener('keydown', function (e) {
      // Browsers and password managers send keydown without a key when they fill in a field.
      if (!e.key) return;
      var key = e.key.toLowerCase();
      if ((e.metaKey || e.ctrlKey) && key === 'k') {
        var openDlg = document.querySelector('dialog[open]');
        if (openDlg && openDlg.id !== 'cmdPalette') return;
        e.preventDefault();
        var cmd = UT.$('#cmdPalette');
        if (cmd && cmd.open) cmd.close();
        else openPalette();
        return;
      }
      if (key === 'escape') {
        closeSidebar();
        closeWsMenu();
        closeNotif();
      }
    });

    window.addEventListener('resize', function () {
      if (window.innerWidth > 1024) closeSidebar();
    });
  }

  /* ======================================================================
     Public API
     ====================================================================== */
  function init(opts) {
    opts = opts || {};
    instance.page = opts.page || document.body.getAttribute('data-page') || 'overview';
    instance.crumbs = opts.crumbs || [{ label: 'Overview' }];
    ensureOverlays();
    renderSidebar();
    renderTopbar();
    updateCounts();
    bindGlobal();
    if (!instance.countsBound) {
      instance.countsBound = true;
      document.addEventListener('uptimer:monitors-changed', updateCounts);
    }

    var flash = UT.flash.pop();
    if (flash) {
      setTimeout(function () { UT.toast(flash.message, { type: flash.type || 'success' }); }, 280);
    }
  }

  function refreshChrome(crumbs) {
    if (crumbs) instance.crumbs = crumbs;
    renderSidebar();
    renderTopbar();
    updateCounts();
  }

  UT.shell = {
    init: init,
    openMonitorDialog: openMonitorDialog,
    openPauseDialog: openPauseDialog,
    checkNow: checkNow,
    confirm: confirmDialog,
    refreshChrome: refreshChrome,
    refreshCounts: updateCounts,
    openPalette: openPalette,
    toast: function (m, o) { return UT.toast(m, o); }
  };
})();
