<aside class="auth__aside on-dark" aria-label="About Uptimer">
      <div class="auth__aside-bg" aria-hidden="true"></div>
      <div class="auth__aside-top">
        <x-brand dark />
        <span class="auth__aside-pill"><span class="live-dot live-dot--lime" aria-hidden="true"></span> Open source</span>
      </div>

      <div class="auth__aside-body">
        <h2 class="auth__aside-title">Downtime is loud. <em class="serif">Let it be our job</em> to hear it first.</h2>
        <p class="auth__aside-sub">One calm dashboard for every site, API and incident, running on a server you control.</p>

        <div class="auth-preview" aria-hidden="true">
          <div class="auth-preview__card">
            <div class="auth-preview__head">
              <span>Example monitors</span>
              <span class="auth-preview__badge">99.99% uptime</span>
            </div>
            <div class="auth-preview__row">
              <span class="auth-preview__name">Main API</span>
              <span class="auth-preview__strip"></span>
              <span class="auth-preview__state"><i></i>118 ms</span>
            </div>
            <div class="auth-preview__row auth-preview__row--warn">
              <span class="auth-preview__name">Checkout API</span>
              <span class="auth-preview__strip"></span>
              <span class="auth-preview__state"><i></i>Degraded</span>
            </div>
            <div class="auth-preview__row">
              <span class="auth-preview__name">Dashboard</span>
              <span class="auth-preview__strip"></span>
              <span class="auth-preview__state"><i></i>142 ms</span>
            </div>
            <div class="auth-preview__row auth-preview__row--down">
              <span class="auth-preview__name">Docs search</span>
              <span class="auth-preview__strip"></span>
              <span class="auth-preview__state"><i></i>Down</span>
            </div>
          </div>
          <div class="auth-preview__toast">
            <span class="auth-preview__toast-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>
            <span><strong>Alert delivered to #incidents</strong><small>After 3 failed checks in a row</small></span>
          </div>
        </div>
      </div>

      <div class="auth__aside-note">
        <strong>Free and open source</strong>
        <p>Uptimer is built in the open for anyone to use. <a href="{{ config('uptimer.repository') }}">View the code on GitHub</a>.</p>
      </div>
    </aside>
