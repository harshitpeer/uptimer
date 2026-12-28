<x-layouts.app title="Settings" page="settings" :data="$data" :live="false" :scripts="['settings']">
        <div class="page-head">
          <div class="page-head__title">
            <div class="page-head__eyebrow">Workspace</div>
            <h1>Settings</h1>
            <p>Manage your profile, workspace, alerts, usage and API access.</p>
          </div>
        </div>

        <div class="settings-layout">
          <nav class="settings-nav" id="settingsNav" aria-label="Settings sections">
            <button type="button" data-tab="profile" class="is-active" aria-pressed="true">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
              Profile
            </button>
            <button type="button" data-tab="workspace" aria-pressed="false">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83z"/><path d="m22 12.5-9.17 4.16a2 2 0 0 1-1.66 0L2 12.5"/><path d="m22 17.5-9.17 4.16a2 2 0 0 1-1.66 0L2 17.5"/></svg>
              Workspace
            </button>
            <button type="button" data-tab="notifications" aria-pressed="false">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
              Notifications
            </button>
            <button type="button" data-tab="usage" aria-pressed="false">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M8 17v-4"/><path d="M13 17V8"/><path d="M18 17v-6"/></svg>
              Usage
            </button>
            <button type="button" data-tab="api" aria-pressed="false">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15.5 7.5 2.3 2.3a1 1 0 0 0 1.4 0l2.1-2.1a1 1 0 0 0 0-1.4L19 4"/><path d="m21 2-9.6 9.6"/><circle cx="7.5" cy="15.5" r="5.5"/></svg>
              API
            </button>
          </nav>

          <div class="settings-panels">
            <!-- Profile -->
            <section class="settings-panel" data-panel="profile" aria-label="Profile settings">
              <div class="panel-card">
                <div class="panel-card__head">
                  <h2>Profile</h2>
                  <p>Your name and email.</p>
                </div>
                <div class="panel-card__body">
                  <div class="profile-row">
                    <span class="profile-avatar" id="profileAvatar" aria-hidden="true"></span>
                    <div>
                      <strong id="profileDisplayName"></strong>
                      <small id="profileDisplayEmail"></small>
                    </div>
                  </div>
                  <form id="profileForm" data-save="app/settings/profile" data-saved="Profile updated." novalidate>
                    <div class="form-grid">
                      <div class="field">
                        <label for="setName">Full name</label>
                        <input class="input" id="setName" name="name" type="text" autocomplete="name" maxlength="60" value="{{ $user->name }}">
                      </div>
                      <div class="field">
                        <label for="setEmail">Email address</label>
                        <input class="input" id="setEmail" name="email" type="email" autocomplete="email" value="{{ $user->email }}">
                      </div>
                      <div class="field">
                        <label for="setRole">Role</label>
                        <input class="input" id="setRole" type="text" value="{{ ucfirst($user->role->value) }}" disabled>
                      </div>
                      @if ($user->hasPassword())
                      <div class="field full" id="emailConfirm" hidden>
                        <label for="setCurrentPassword">Current password <small>Needed to change your email</small></label>
                        <input class="input" id="setCurrentPassword" name="current_password" type="password" autocomplete="current-password">
                      </div>
                      @endif
                    </div>
                    <div class="panel-foot">
                      <button class="btn btn-dark" type="submit"><span class="btn-label">Save changes</span></button>
                    </div>
                  </form>
                </div>
              </div>

              <div class="panel-card" style="margin-top:16px">
                <div class="panel-card__head">
                  <h2>Password</h2>
                  <p>{{ $user->hasPassword() ? 'Changing it signs you out everywhere else.' : 'You log in with Google. Set a password if you want to log in without it too.' }}</p>
                </div>
                <div class="panel-card__body">
                  <form data-save="app/settings/password" data-saved="{{ $user->hasPassword() ? 'Password changed.' : 'Password set.' }}" {{ $user->hasPassword() ? 'data-clear' : 'data-reload' }} novalidate>
                    <div class="form-grid">
                      @if ($user->hasPassword())
                      <div class="field">
                        <label for="pwCurrent">Current password</label>
                        <input class="input" id="pwCurrent" name="current_password" type="password" autocomplete="current-password">
                      </div>
                      @endif
                      <div class="field">
                        <label for="pwNew">New password</label>
                        <input class="input" id="pwNew" name="password" type="password" autocomplete="new-password" placeholder="8+ characters, a letter and a number">
                      </div>
                    </div>
                    <div class="panel-foot">
                      <button class="btn btn-dark" type="submit"><span class="btn-label">{{ $user->hasPassword() ? 'Change password' : 'Set password' }}</span></button>
                    </div>
                  </form>
                </div>
              </div>

              <div class="panel-card danger-zone" style="margin-top:16px">
                <div class="panel-card__head">
                  <h2>Delete account</h2>
                  <p>Removes your account, workspaces, monitors and history for good. This can’t be undone.</p>
                </div>
                <div class="panel-card__body">
                  <form class="danger-row" id="deleteForm" novalidate>
                    @if ($user->hasPassword())
                    <input class="input" name="current_password" type="password" autocomplete="current-password" placeholder="Current password" aria-label="Current password" style="max-width:280px">
                    @endif
                    <button class="btn btn-danger-ghost" type="submit">Delete my account</button>
                  </form>
                </div>
              </div>
            </section>

            <!-- Workspace -->
            <section class="settings-panel" data-panel="workspace" aria-label="Workspace settings" hidden>
              <div class="panel-card" style="margin-bottom:16px">
                <div class="panel-card__head">
                  <h2>Workspace</h2>
                  <p>Defaults that apply to everyone in this workspace.</p>
                </div>
                <div class="panel-card__body">
                  <form id="workspaceForm" data-save="app/settings/workspace" data-saved="Workspace settings saved." novalidate>
                    <div class="form-grid">
                      <div class="field">
                        <label for="setWsName">Workspace name</label>
                        <input class="input" id="setWsName" name="name" type="text" maxlength="40" autocomplete="organization" value="{{ $workspace->name }}">
                      </div>
                      <div class="field">
                        <label for="setWsSlug">Status page address</label>
                        <div class="slug-input">
                          <span class="slug-prefix">/status/</span>
                          <input class="input" id="setWsSlug" name="slug" type="text" maxlength="30" spellcheck="false" autocomplete="off" value="{{ $workspace->slug }}">
                        </div>
                      </div>
                      <div class="field">
                        <label for="setWsInterval">Default check interval</label>
                        <select class="select" id="setWsInterval" name="default_interval">
                          @foreach ($data['intervals'] as $interval)
                            <option value="{{ $interval['value'] }}" @selected($interval['value'] === $workspace->default_interval)>{{ $interval['label'] }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div class="field">
                        <label for="setWsTimezone">Weekly digest timezone <small>Sent Monday at 8 AM</small></label>
                        <select class="select" id="setWsTimezone" name="timezone" data-timezones>
                          <option value="{{ $workspace->timezone }}">{{ str_replace('_', ' ', $workspace->timezone) }}</option>
                        </select>
                      </div>
                    </div>
                    <div class="form-grid" style="margin-top:16px">
                      <div class="field full">
                        <label for="setWsDomain">Your own domain for the status page <small>Optional</small></label>
                        <input class="input" id="setWsDomain" name="status_domain" type="text" spellcheck="false" autocomplete="off" placeholder="status.example.com" value="{{ $workspace->status_domain }}">
                      </div>
                    </div>
                    <div class="setting-toggle" style="border-bottom:0;padding-bottom:0;margin-top:4px">
                      <div><strong>Publish the status page</strong><p>While this is off, only you can open it.</p></div>
                      <label class="switch"><input type="checkbox" name="status_page_enabled" @checked($workspace->status_page_enabled)><span class="switch__track"></span><span class="sr-only">Publish the status page</span></label>
                    </div>
                    <div class="panel-foot">
                      <button class="btn btn-dark" type="submit"><span class="btn-label">Save workspace</span></button>
                    </div>
                  </form>
                </div>
              </div>

              <div class="panel-card" style="margin-bottom:16px">
                <div class="panel-card__head">
                  <h2>Groups</h2>
                  <p>Monitors in a group are listed together on your status page. To add a group, choose “New group” when you add or edit a monitor.</p>
                </div>
                <div class="panel-card__body" id="groupList"></div>
              </div>

              <div class="panel-card danger-zone">
                <div class="panel-card__head">
                  <h2>Danger zone</h2>
                  <p>This can’t be undone.</p>
                </div>
                <div class="panel-card__body">
                  <div class="danger-row">
                    <div>
                      <strong>Clear monitoring history</strong>
                      <p>Deletes every check, chart and incident. Your monitors, integrations and settings stay as they are.</p>
                    </div>
                    <button class="btn btn-danger-ghost" type="button" data-confirm="Clear all monitoring history?" data-text="This deletes every check, chart and incident in this workspace. It can’t be undone." data-label="Clear history" data-method="DELETE" data-path="app/settings/history" data-done="History cleared.">Clear history</button>
                  </div>
                  @if (count($data['workspaces']) > 1)
                  <div class="danger-row" style="margin-top:16px">
                    <div>
                      <strong>Delete this workspace</strong>
                      <p>Deletes {{ $workspace->name }} with its monitors, history, integrations and status page.</p>
                    </div>
                    <button class="btn btn-danger-ghost" type="button" data-confirm="Delete {{ $workspace->name }}?" data-text="Its monitors, history, integrations and status page are removed for good. Your other workspaces aren’t affected." data-label="Delete workspace" data-method="DELETE" data-path="app/workspaces/{{ $workspace->id }}" data-done="{{ $workspace->name }} deleted.">Delete workspace</button>
                  </div>
                  @endif
                </div>
              </div>
            </section>

            <!-- Notifications -->
            <section class="settings-panel" data-panel="notifications" aria-label="Notification settings" hidden>
              <div class="panel-card">
                <div class="panel-card__head">
                  <h2>Notifications</h2>
                  <p>Choose how Uptimer reaches you when something changes.</p>
                </div>
                <div class="panel-card__body">
                  <form data-save="app/settings/notifications" data-saved="Notification preferences saved." novalidate>
                    <div class="setting-toggle">
                      <div><strong>Email alerts</strong><p>Outages, recoveries and certificate warnings by email.</p></div>
                      <label class="switch"><input type="checkbox" name="notify_email" @checked($workspace->notify_email)><span class="switch__track"></span><span class="sr-only">Email alerts</span></label>
                    </div>
                    <div class="setting-toggle">
                      <div><strong>Slack alerts</strong><p>Post alerts to the Slack channel connected under Integrations.</p></div>
                      <label class="switch"><input type="checkbox" name="notify_slack" @checked($workspace->notify_slack)><span class="switch__track"></span><span class="sr-only">Slack alerts</span></label>
                    </div>
                    <div class="setting-toggle">
                      <div><strong>SMS alerts</strong><p>Text the on-call engineer for outages and escalations only.</p></div>
                      <label class="switch"><input type="checkbox" name="notify_sms" @checked($workspace->notify_sms)><span class="switch__track"></span><span class="sr-only">SMS alerts</span></label>
                    </div>
                    <div class="setting-toggle" style="border-bottom:0;padding-bottom:16px">
                      <div><strong>Weekly uptime digest</strong><p>A Monday-morning summary of uptime, latency and incidents.</p></div>
                      <label class="switch"><input type="checkbox" name="weekly_digest" @checked($workspace->weekly_digest)><span class="switch__track"></span><span class="sr-only">Weekly uptime digest</span></label>
                    </div>
                    <div class="form-grid" style="margin-top:4px">
                      <div class="field">
                        <label for="setNotifyRetries">Re-alert if unacknowledged</label>
                        <select class="select" id="setNotifyRetries" name="realert_after_minutes">
                          @foreach ([1, 2, 3, 5, 10, 15] as $minutes)
                            <option value="{{ $minutes }}" @selected($minutes === $workspace->realert_after_minutes)>After {{ $minutes }} {{ str('minute')->plural($minutes) }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div class="field">
                        <label for="setNotifyThreshold">Degraded latency threshold <small>milliseconds</small></label>
                        <input class="input" id="setNotifyThreshold" name="degraded_threshold_ms" type="number" min="100" max="10000" step="50" inputmode="numeric" value="{{ $workspace->degraded_threshold_ms }}">
                      </div>
                    </div>
                    <div class="panel-foot">
                      <button class="btn btn-dark" type="submit"><span class="btn-label">Save preferences</span></button>
                    </div>
                  </form>
                </div>
              </div>
            </section>

            <!-- Usage -->
            <section class="settings-panel" data-panel="usage" aria-label="Usage and limits" hidden>
              <div class="panel-card">
                <div class="panel-card__head">
                  <h2>Usage and limits</h2>
                  <p>The admin of this server sets these limits for every account.</p>
                </div>
                <div class="panel-card__body">
                  <div class="usage-top">
                    <span>Monitors in this workspace</span>
                    <strong id="usageText">—</strong>
                  </div>
                  <div class="usage-bar" role="img" id="usageBarWrap" aria-label="Monitors used"><i id="usageBar" style="width:0%"></i></div>
                  <div class="usage-rows">
                    <div class="kv"><span>Your workspaces</span><strong id="usageWorkspaces">—</strong></div>
                    <div class="kv"><span>Checks per day</span><strong id="usageChecks">—</strong></div>
                    <div class="kv"><span>Shortest check interval</span><strong id="usageInterval">—</strong></div>
                    <div class="kv"><span>History kept</span><strong id="usageHistory">—</strong></div>
                  </div>
                  <p class="usage-note">Need a higher limit? Ask the admin of this server, or <a class="link-underline" href="{{ config('uptimer.repository') }}">host your own copy</a> and set your own.</p>
                </div>
              </div>
            </section>

            <!-- API -->
            <section class="settings-panel" data-panel="api" aria-label="API settings" hidden>
              <div class="panel-card">
                <div class="panel-card__head">
                  <h2>API access</h2>
                  <p>Manage monitors, pull metrics and receive events programmatically.</p>
                </div>
                <div class="panel-card__body">
                  <div class="field">
                    <label for="apiKeyInput">Live API key <small>Keep this secret</small></label>
                    <div class="api-key-row">
                      <input class="input" id="apiKeyInput" type="text" readonly spellcheck="false" autocomplete="off" aria-label="Live API key" value="{{ $maskedKey }}">
                      <button class="btn btn-outline" type="button" id="apiKeyToggle" aria-pressed="false">Show</button>
                      <button class="btn btn-outline" type="button" id="apiKeyCopy">
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
                        Copy
                      </button>
                      <button class="btn btn-ghost" type="button" id="apiKeyRegen">Regenerate</button>
                    </div>
                  </div>

                  <div class="code-block" id="apiCurl"><button class="code-copy" type="button" id="apiCurlCopy"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>Copy</button><code id="apiCurlCode"></code></div>
                </div>
              </div>
            </section>
          </div>
        </div>

        <x-slot:dialogs>
          <dialog class="modal modal--sm" id="groupDialog" aria-labelledby="groupTitle">
            <form class="modal__form" id="groupForm" novalidate>
              <div class="modal__head">
                <div><h2 class="modal__title" id="groupTitle"></h2><p class="modal__sub" id="groupHelp"></p></div>
                <button class="icon-btn" type="button" data-close-dialog aria-label="Close dialog"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="M18 6 6 18"/></svg></button>
              </div>
              <div class="modal__body">
                <div class="field" id="groupNameField">
                  <label for="groupName">Group name</label>
                  <input class="input" id="groupName" type="text" maxlength="40" autocomplete="off">
                </div>
                <div class="field" id="groupTargetField">
                  <label for="groupTarget" id="groupTargetLabel"></label>
                  <select class="select" id="groupTarget"></select>
                </div>
                <p class="form-error" id="groupError" role="alert" hidden></p>
              </div>
              <div class="modal__foot">
                <button class="btn btn-ghost" type="button" data-close-dialog>Cancel</button>
                <button class="btn" type="submit" id="groupSubmit"><span class="btn-label"></span></button>
              </div>
            </form>
          </dialog>
        </x-slot:dialogs>
</x-layouts.app>
