<aside class="auth__aside on-dark" aria-label="Why Uptimer">
      <div class="auth__aside-bg" aria-hidden="true"></div>
      <div class="auth__aside-top">
        <x-brand dark />
        <span class="auth__aside-pill"><span class="live-dot live-dot--lime" aria-hidden="true"></span> Open source</span>
      </div>

      <div class="auth__aside-body">
        <h2 class="auth__aside-title">Know first. <em class="serif">Fix fast.</em> Get back to bed.</h2>
        <p class="auth__aside-sub">Add the sites and APIs you care about, and hear about problems before anyone has to tell you.</p>

        <ul class="auth-benefits">
          <li>
            <span class="auth-benefits__check"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span>
            Checks as often as every 30 seconds
          </li>
          <li>
            <span class="auth-benefits__check"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span>
            Alerts by email, Slack, SMS or webhook
          </li>
          <li>
            <span class="auth-benefits__check"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span>
            Public status pages that update themselves
          </li>
          <li>
            <span class="auth-benefits__check"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span>
            Every feature included, with nothing to buy
          </li>
        </ul>
      </div>

      <div class="auth__aside-note">
        <strong>Sharing this server</strong>
        <p>The admin decides whether sign-up is open and how much each account can use. Need more room? <a href="{{ config('uptimer.repository') }}">Host your own copy</a>.</p>
      </div>
    </aside>
