<!DOCTYPE html>
<html lang="en">
<x-head :title="$workspace->name.' Status'" :css="['marketing']" :description="'Live status of '.$workspace->name.' services: uptime, active incidents and incident history.'" :index="! $isPreview" />
<body class="page-status" data-base="{{ url('') }}">
  <a class="skip-link" href="#main">Skip to content</a>

  @if ($isPreview)
  <div class="status-ribbon">
    This is a preview. Only you can see this page.
    <a href="{{ route('settings') }}#workspace">Publish it →</a>
  </div>
  @endif

  <header class="status-header">
    <div class="container status-header__inner">
      <a class="status-brand" href="{{ url()->current() }}" aria-label="{{ $workspace->name }} status">
        <span class="status-brand__mark" aria-hidden="true">{{ mb_strtoupper(mb_substr($workspace->name, 0, 1)) }}</span>
        <span><strong>{{ $workspace->name }}</strong><small>Status</small></span>
      </a>
      <div class="status-header__actions">
        <span class="status-powered">Powered by
          <a href="{{ config('uptimer.repository') }}" aria-label="Uptimer home">
            <svg class="brand-mark" viewBox="0 0 32 32" aria-hidden="true"><rect width="32" height="32" rx="9" fill="#0B1A13"/><path d="M5 17h5.2l2.6-7.2 4.1 14.2 3.1-9.2 1.9 2.2H27" fill="none" stroke="#C8F169" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            uptimer
          </a>
        </span>
        <button class="btn btn-dark btn-sm" type="button" data-subscribe>
          <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
          Subscribe to updates
        </button>
      </div>
    </div>
  </header>

  <main id="main" class="status-main">
    <div class="container status-container">
      <section class="status-hero" id="statusHero" aria-live="polite"></section>
      <section id="activeIncidents" aria-label="Active incidents"></section>

      <section class="status-components" aria-labelledby="systemsTitle">
        <div class="status-components__head">
          <h2 id="systemsTitle">System status</h2>
          <span>Uptime over the last 90 days</span>
        </div>
        <div id="componentsList"></div>
      </section>

      <section class="status-history" aria-labelledby="historyTitle">
        <h2 id="historyTitle">Past incidents</h2>
        <div id="historyList"></div>
      </section>

      <footer class="status-footer">
        <span class="status-footer__powered">
          <svg class="brand-mark" viewBox="0 0 32 32" aria-hidden="true"><rect width="32" height="32" rx="9" fill="#0B1A13"/><path d="M5 17h5.2l2.6-7.2 4.1 14.2 3.1-9.2 1.9 2.2H27" fill="none" stroke="#C8F169" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
          Powered by <a href="{{ config('uptimer.repository') }}">Uptimer</a>
        </span>
        <button class="btn btn-ghost btn-sm" type="button" data-subscribe>Subscribe to updates</button>
      </footer>
    </div>
  </main>

  <!-- Subscribe dialog -->
  <dialog class="modal" id="subscribeDialog" aria-labelledby="subTitle">
    <div class="modal__head">
      <div>
        <h2 class="modal__title" id="subTitle">Subscribe to updates</h2>
        <p class="modal__sub">Get an email when {{ $workspace->name }} has an incident.</p>
      </div>
      <button class="icon-btn" type="button" data-close-dialog aria-label="Close dialog">
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="M18 6 6 18"/></svg>
      </button>
    </div>
    <div class="modal__body" style="padding-bottom:24px">
      <form class="subscribe-form" id="subscribeForm" data-path="status/{{ $workspace->slug }}/subscribe" novalidate>
        <div class="field" id="subEmailField">
          <label for="subEmail">Email address</label>
          <div class="input-wrap">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
            <input class="input" id="subEmail" name="email" type="email" placeholder="you@company.com" autocomplete="email">
          </div>
          <span class="field__error" id="subEmailError">Enter a valid email address.</span>
        </div>
        <button class="btn btn-dark btn-block" type="submit"><span class="btn-label">Subscribe to updates</span></button>
        <p style="font-size:12.5px;color:var(--text-3);text-align:center">No account needed. Unsubscribe in one click.</p>
      </form>
      <div class="subscribe-success" id="subscribeSuccess" hidden>
        <span class="subscribe-success__icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>
        <h3>Check your inbox</h3>
        <p>We’ve sent a link to <strong id="subEmailEcho"></strong>. Open it to confirm, and you’re on the list.</p>
        <button class="btn btn-outline" type="button" data-close-dialog>Done</button>
      </div>
    </div>
  </dialog>

  <script type="application/json" id="uptimerData">@json($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE)</script>
  <x-assets :js="['core', 'store', 'charts', 'status']" />
</body>
</html>
