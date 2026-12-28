# Changelog

What changed in each version. The section for a version becomes the text of its GitHub release.

## 1.4.0

### New

- **Update from the browser.** When a newer version is out, admins see a notice on the Overview and Admin pages with an "Update now" button. Installs made with Docker or Git get instructions instead.
- **Check for updates.** A button on the Admin page looks for a new version right away, instead of once a day.
- **Manage groups.** Rename, merge and delete groups under Settings → Workspace. When you delete a group, its monitors are kept and you choose where they go.
- **Log in with Google.** Existing accounts are matched by email address, and new people get an account while sign-up is open. It appears once you add a Google client ID and secret; the README has the steps.
- **See every monitor.** Admins get a list of all monitors on the server, with whose they are, under Admin → Monitors.
- **Verify email addresses.** With open sign-up, admins can require members to confirm their address before using Uptimer. It’s off by default, and needs working email.

### Changed

- **Groups are optional.** A monitor no longer needs a group, and a status page without groups is one plain list. Existing monitors keep theirs. New workspaces start without the three example groups.
- **Slow means 3 seconds.** New workspaces mark a monitor as degraded when it takes longer than 3000 ms, up from 1000 ms, and new monitors use that unless you set their own value. Existing workspaces keep their setting, which you can change under Settings → Notifications.
- **Clearer response charts.** The alert threshold line shows once responses get near it, so a high threshold no longer flattens the chart.
- **API:** `group` is `null` for a monitor without a group, and a monitor created without one no longer lands in "Web & apps". Sending an empty `group` removes a monitor from its group.

## 1.3.0

### New

- **Filter by group.** Show one group at a time in the monitor list on the overview.
- **Duplicate a monitor.** Start a new monitor from the settings of an existing one.
- **Check now.** Run a check right away instead of waiting for the next one.
- **Pause for a set time.** Pause for 1 hour, 4 hours or until tomorrow morning, and monitoring resumes by itself. The API accepts an `until` time too.

### Improved

- The Group field is now a clear list with a "New group" option, and explains what groups are for.
- Group names that differ only in capitals no longer create a second group when you add one in the app.
