<x-layouts.app title="Admin" page="admin" :data="$data" :live="false" :scripts="['settings', 'update']">
        <div class="page-head">
          <div class="page-head__title">
            <div class="page-head__eyebrow">This server · Uptimer {{ config('uptimer.version') }}</div>
            <h1>Admin</h1>
            <p>Decide who can sign up and how much each account can use.</p>
          </div>
          @if ($canCheckForUpdates)
            <div class="page-head__tools">
              <button class="btn btn-outline btn-sm" type="button" id="checkUpdates"><span class="btn-label">Check for updates</span></button>
            </div>
          @endif
        </div>

        <x-update-notice :update="$update" />

        <div class="settings-layout">
          <nav class="settings-nav" id="settingsNav" aria-label="Admin sections">
            <button type="button" data-tab="limits" class="is-active" aria-pressed="true">Limits and access</button>
            <button type="button" data-tab="people" aria-pressed="false">People</button>
            <button type="button" data-tab="monitors" aria-pressed="false">Monitors</button>
          </nav>

          <div class="settings-panels">
            <section class="settings-panel" data-panel="limits" aria-label="Limits and access">
              <div class="panel-card">
                <div class="panel-card__head">
                  <h2>Limits and access</h2>
                  <p>These apply to every account on this server.</p>
                </div>
                <div class="panel-card__body">
                  <form data-save="app/admin/settings" data-saved="Server settings saved." novalidate>
                    <div class="setting-toggle">
                      <div><strong>Open sign-up</strong><p>Let anyone who can reach this server create an account.</p></div>
                      <label class="switch"><input type="checkbox" name="registration_open" @checked($settings['registration_open'])><span class="switch__track"></span><span class="sr-only">Open sign-up</span></label>
                    </div>
                    <div class="setting-toggle" id="verifyEmailRow" @if (! $settings['registration_open'] && ! $settings['verify_email']) hidden @endif>
                      <div><strong>Verify email addresses</strong><p>Members can’t use Uptimer until they open a link sent to their address. This includes members who joined earlier. Their monitors keep running.</p></div>
                      <label class="switch"><input type="checkbox" name="verify_email" @checked($settings['verify_email'])><span class="switch__track"></span><span class="sr-only">Verify email addresses</span></label>
                    </div>
                    <div class="setting-toggle">
                      <div><strong>Log in with Google</strong><p>@if ($google->isEnabled())New people can only join this way while sign-up is open.@else To turn this on, add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET to .env.@endif Redirect address for Google: <code>{{ $google->callbackUrl() }}</code></p></div>
                      <span class="chip">{{ $google->isEnabled() ? 'On' : 'Off' }}</span>
                    </div>
                    <div class="setting-toggle" style="border-bottom:0;padding-bottom:16px">
                      <div><strong>Let members monitor private addresses</strong><p>Such as 192.168.x.x or localhost. Admins always can. Leave this off if you don’t know everyone who signs up.</p></div>
                      <label class="switch"><input type="checkbox" name="allow_private_targets" @checked($settings['allow_private_targets'])><span class="switch__track"></span><span class="sr-only">Let members monitor private addresses</span></label>
                    </div>
                    <div class="form-grid" style="margin-top:4px">
                      <div class="field">
                        <label for="admWorkspaces">Workspaces per account</label>
                        <input class="input" id="admWorkspaces" name="workspace_limit" type="number" min="1" max="100" inputmode="numeric" value="{{ $settings['workspace_limit'] }}">
                      </div>
                      <div class="field">
                        <label for="admLimit">Monitors per workspace</label>
                        <input class="input" id="admLimit" name="monitor_limit" type="number" min="1" max="10000" inputmode="numeric" value="{{ $settings['monitor_limit'] }}">
                      </div>
                      <div class="field">
                        <label for="admInterval">Shortest check interval</label>
                        <select class="select" id="admInterval" name="min_interval">
                          @foreach (config('uptimer.intervals') as $seconds => $label)
                            <option value="{{ $seconds }}" @selected($seconds === $settings['min_interval'])>{{ $label }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div class="field">
                        <label for="admHistory">Keep history for <small>days</small></label>
                        <input class="input" id="admHistory" name="history_days" type="number" min="7" max="730" inputmode="numeric" value="{{ $settings['history_days'] }}">
                      </div>
                    </div>
                    <div class="panel-foot">
                      <button class="btn btn-dark" type="submit"><span class="btn-label">Save changes</span></button>
                    </div>
                  </form>
                </div>
              </div>
            </section>

            <section class="settings-panel" data-panel="people" aria-label="People" hidden>
              <div class="panel-card">
                <div class="panel-card__head">
                  <h2>People</h2>
                  <p>{{ $users->total() }} {{ str('account')->plural($users->total()) }} on this server.</p>
                </div>
                <div class="panel-card__body">
                  @foreach ($users as $person)
                    @php($monitorCount = $person->workspaces->sum('monitors_count'))
                    <div class="setting-toggle">
                      <div><strong>{{ $person->name }}</strong><p>{{ $person->email }} · {{ ucfirst($person->role->value) }} · {{ $person->workspaces->count() }} {{ str('workspace')->plural($person->workspaces->count()) }} · {{ $monitorCount }} {{ str('monitor')->plural($monitorCount) }}</p></div>
                      @if ($person->is(auth()->user()))
                        <span class="chip">You</span>
                      @else
                        <div style="display:flex;gap:8px;flex:none">
                          <button class="btn btn-outline btn-sm" type="button" data-safe
                            data-confirm="{{ $person->isAdmin() ? 'Remove admin rights from' : 'Make an admin of' }} {{ $person->name }}?"
                            data-text="{{ $person->isAdmin() ? 'They keep their account and monitors.' : 'Admins can change server settings, manage accounts and monitor private addresses.' }}"
                            data-label="{{ $person->isAdmin() ? 'Make member' : 'Make admin' }}"
                            data-method="PATCH" data-path="app/admin/users/{{ $person->id }}"
                            data-body="{{ json_encode(['role' => $person->isAdmin() ? 'member' : 'admin']) }}" data-done="{{ $person->name }} updated.">{{ $person->isAdmin() ? 'Make member' : 'Make admin' }}</button>
                          <button class="btn btn-danger-ghost btn-sm" type="button"
                            data-confirm="Delete {{ $person->name }}?" data-text="Their account, workspaces, monitors and history are removed for good."
                            data-label="Delete account" data-method="DELETE" data-path="app/admin/users/{{ $person->id }}" data-done="{{ $person->name }} deleted.">Delete</button>
                        </div>
                      @endif
                    </div>
                  @endforeach
                  @if ($users->hasPages())
                    <div class="panel-foot">
                      @if ($users->previousPageUrl())<a class="btn btn-outline" href="{{ $users->previousPageUrl() }}#people">Previous</a>@endif
                      @if ($users->nextPageUrl())<a class="btn btn-outline" href="{{ $users->nextPageUrl() }}#people">Next</a>@endif
                    </div>
                  @endif
                </div>
              </div>
            </section>

            <section class="settings-panel" data-panel="monitors" aria-label="Monitors" hidden>
              <div class="panel-card">
                <div class="panel-card__head">
                  <h2>Monitors</h2>
                  <p>{{ $monitors->total() }} {{ str('monitor')->plural($monitors->total()) }} across every account on this server, newest first.</p>
                </div>
                <div class="panel-card__body">
                  @forelse ($monitors as $monitor)
                    <div class="setting-toggle admin-monitor">
                      <div><strong>{{ $monitor->name }}</strong><p>{{ $monitor->url }}</p><p>{{ $monitor->workspace->users->map(fn ($owner) => "{$owner->name} ({$owner->email})")->join(', ') }} · {{ $monitor->workspace->name }}</p></div>
                      <span data-status-pill="{{ $monitor->displayStatus() }}"></span>
                    </div>
                  @empty
                    <p class="group-empty">Nobody has added a monitor yet.</p>
                  @endforelse
                  @if ($monitors->hasPages())
                    <div class="panel-foot">
                      @if ($monitors->previousPageUrl())<a class="btn btn-outline" href="{{ $monitors->previousPageUrl() }}#monitors">Previous</a>@endif
                      @if ($monitors->nextPageUrl())<a class="btn btn-outline" href="{{ $monitors->nextPageUrl() }}#monitors">Next</a>@endif
                    </div>
                  @endif
                </div>
              </div>
            </section>
          </div>
        </div>
</x-layouts.app>
