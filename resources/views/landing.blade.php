<!DOCTYPE html>
<html lang="en">
<x-head title="Uptimer — Know the moment your site goes down" :css="['marketing']" description="Uptimer is a free, open-source uptime monitor you host yourself. It checks your sites and APIs, alerts you when something breaks, and keeps a public status page up to date." index />
<body class="page-marketing">
  <a class="skip-link" href="#main">Skip to content</a>

  <!-- Announcement -->
  <div class="announce">
    <div class="container announce__inner">
      <span class="announce__tag">Open source</span>
      <span class="announce__text">Uptimer is free to use, host and change.</span>
      <a class="announce__link" href="{{ config('uptimer.repository') }}">View the code on GitHub
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
      </a>
    </div>
  </div>

  <!-- Header -->
  <header class="site-header" id="siteHeader">
    <div class="container site-header__inner">
      <x-brand />
      <nav class="nav" aria-label="Primary">
        <a class="nav__link" href="#features">Features</a>
        <a class="nav__link" href="#how">How it works</a>
        <a class="nav__link" href="#install">Install</a>
        <a class="nav__link" href="{{ config('uptimer.repository') }}">GitHub</a>
      </nav>
      <div class="nav__actions">
        <a class="btn btn-ghost btn-sm" href="{{ route('login') }}">Log in</a>
        <a class="btn btn-dark btn-sm" href="#install">Install Uptimer
          <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
        </a>
      </div>
      <button class="nav-toggle" id="navToggle" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="mobileNav">
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/></svg>
      </button>
    </div>
    <div class="mobile-nav" id="mobileNav" hidden>
      <a href="#features">Features</a>
      <a href="#how">How it works</a>
      <a href="#install">Install</a>
      <a href="{{ config('uptimer.repository') }}">GitHub</a>
      <div class="mobile-nav__actions">
        <a class="btn btn-outline btn-block" href="{{ route('login') }}">Log in</a>
        <a class="btn btn-dark btn-block" href="#install">Install Uptimer</a>
      </div>
    </div>
  </header>

  <main id="main">
    <!-- Hero -->
    <section class="hero">
      <div class="hero__bg" aria-hidden="true">
        <div class="hero__dots"></div>
        <div class="hero__glow"></div>
      </div>
      <div class="container hero__inner">
        <div class="hero__copy">
          <a class="hero__badge" href="{{ config('uptimer.repository') }}">
            <span class="live-dot" aria-hidden="true"></span>
            <span>Open source</span>
            <span class="hero__badge-sep" aria-hidden="true"></span>
            <span class="hero__badge-muted">Self-hosted</span>
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
          </a>
          <h1 class="hero__title">
            Your site goes down.<br>
            <span class="hero__title-line"><em class="serif">You’ll know</em> <span class="hl">first.</span></span>
          </h1>
          <p class="hero__sub">Uptimer is a free uptime monitor you run on your own server. It checks your sites and APIs, alerts you when something breaks, and keeps a public status page up to date.</p>
          <div class="hero__cta">
            <a class="btn btn-dark btn-lg" href="#install">Install Uptimer
              <svg class="icon icon--shift" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
            </a>
            <a class="btn btn-outline btn-lg" href="{{ route('dashboard') }}">
              <span class="hero__play" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M7 4.5v15a1 1 0 0 0 1.52.85l12-7.5a1 1 0 0 0 0-1.7l-12-7.5A1 1 0 0 0 7 4.5z"/></svg></span>
              Open the dashboard
            </a>
          </div>
          <ul class="hero__trust">
            <li><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg> No paid version</li>
            <li><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg> Runs on your server</li>
            <li><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg> Your data stays with you</li>
          </ul>
        </div>

        <!-- Product console preview -->
        <div class="hero__visual">
          <div class="console on-dark" role="img" aria-label="Example of the Uptimer dashboard: overall uptime, a response time chart and monitor statuses.">
            <div class="console__bar">
              <div class="console__dots" aria-hidden="true"><i></i><i></i><i></i></div>
              <span class="console__path">my-workspace / overview</span>
              <span class="console__live"><i class="live-dot live-dot--lime" aria-hidden="true"></i> Example</span>
            </div>
            <div class="console__body">
              <div class="console__head">
                <div>
                  <div class="console__label">Overall uptime · last 90 days</div>
                  <div class="console__value">99.99<span>%</span></div>
                </div>
                <div class="console__delta">
                  <span class="console__delta-pill">
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M8 7h9v9"/></svg>
                    +0.02%
                  </span>
                  <small>vs previous 90 days</small>
                </div>
              </div>

              <div class="console__strip" id="heroStrip" aria-hidden="true"></div>

              <div class="console__chart">
                <div class="console__chart-head">
                  <div><span class="console__label">Response time</span> <strong>182 ms</strong> <small>avg</small></div>
                  <div class="console__legend"><i></i> Avg response</div>
                </div>
                <svg viewBox="0 0 520 130" preserveAspectRatio="none" aria-hidden="true">
                  <defs>
                    <linearGradient id="heroFill" x1="0" y1="0" x2="0" y2="1">
                      <stop offset="0" stop-color="#4d9df0" stop-opacity="0.32"/>
                      <stop offset="1" stop-color="#4d9df0" stop-opacity="0"/>
                    </linearGradient>
                  </defs>
                  <line x1="0" y1="24" x2="520" y2="24" stroke="rgba(255,255,255,.07)" stroke-width="1" vector-effect="non-scaling-stroke"/>
                  <line x1="0" y1="66" x2="520" y2="66" stroke="rgba(255,255,255,.07)" stroke-width="1" vector-effect="non-scaling-stroke"/>
                  <line x1="0" y1="108" x2="520" y2="108" stroke="rgba(255,255,255,.07)" stroke-width="1" vector-effect="non-scaling-stroke"/>
                  <path d="M0,92 C20,86 28,74 46,80 S72,94 92,78 S118,62 138,72 S164,82 184,64 S210,52 232,62 S256,74 276,60 S300,84 322,90 S346,96 366,70 S392,58 412,66 S438,48 458,54 S484,44 504,40 S516,42 520,38 L520,130 L0,130 Z" fill="url(#heroFill)"/>
                  <path d="M0,92 C20,86 28,74 46,80 S72,94 92,78 S118,62 138,72 S164,82 184,64 S210,52 232,62 S256,74 276,60 S300,84 322,90 S346,96 366,70 S392,58 412,66 S438,48 458,54 S484,44 504,40 S516,42 520,38" fill="none" stroke="#5aa6f5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>
                </svg>
                <div class="console__xaxis" aria-hidden="true">@foreach ([90, 68, 45, 23] as $daysAgo)<span data-days-ago="{{ $daysAgo }}">{{ now()->subDays($daysAgo)->format('M j') }}</span>@endforeach<span>Today</span></div>
              </div>

              <div class="console__rows">
                <div class="crow">
                  <span class="crow__tile">M</span>
                  <span class="crow__name"><strong>Main API</strong><small>api.example.com/health</small></span>
                  <span class="crow__status crow__status--up"><i></i>Operational</span>
                  <span class="crow__ms">118 ms</span>
                </div>
                <div class="crow">
                  <span class="crow__tile">C</span>
                  <span class="crow__name"><strong>Checkout API</strong><small>api.example.com/checkout</small></span>
                  <span class="crow__status crow__status--degraded"><i></i>Degraded</span>
                  <span class="crow__ms">2,480 ms</span>
                </div>
                <div class="crow">
                  <span class="crow__tile">D</span>
                  <span class="crow__name"><strong>Docs search</strong><small>docs.example.com/api/search</small></span>
                  <span class="crow__status crow__status--down"><i></i>Down</span>
                  <span class="crow__ms">Timeout</span>
                </div>
              </div>
            </div>
          </div>

          <div class="float-card float-card--probe" aria-hidden="true">
            <span class="float-card__icon float-card__icon--lime">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="8" x="2" y="2" rx="2"/><rect width="20" height="8" x="2" y="14" rx="2"/><path d="M6 6h.01"/><path d="M6 18h.01"/></svg>
            </span>
            <span><strong>Running on your server</strong><small>Next check in 24s</small></span>
          </div>

          <div class="float-card float-card--alert" aria-hidden="true">
            <span class="float-card__icon float-card__icon--crit">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
            </span>
            <span class="float-card__body">
              <strong>Docs search is down</strong>
              <small>Alerted <b>#incidents</b> via Slack &amp; email</small>
            </span>
            <span class="float-card__time">now</span>
          </div>
        </div>
      </div>
    </section>

    <!-- Features bento -->
    <section class="section features" id="features">
      <div class="container">
        <div class="section-head">
          <div class="section-head__text">
            <span class="eyebrow">Features</span>
            <h2 class="section-title">Downtime doesn’t wait.<br><span class="serif">Neither should you.</span></h2>
          </div>
          <p class="section-lead">From the first failed ping to the post-incident review, Uptimer handles the boring parts of staying up — so you can get back to building.</p>
        </div>

        <div class="bento">
          <!-- Uptime -->
          <article class="bento__card bento__card--uptime on-dark">
            <div class="bento__top">
              <span class="bento__icon bento__icon--lime">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
              </span>
              <span class="bento__kicker">Uptime</span>
            </div>
            <h3>Uptime you can read at a glance.</h3>
            <p>Ninety days of history for every monitor, compressed into one honest strip. Hover any bar to see exactly what happened.</p>
            <div class="bento-strips" aria-hidden="true">
              <div class="bento-strip">
                <span class="bento-strip__name">Main API</span>
                <div class="bento-strip__bars" data-strip="clean"></div>
                <span class="bento-strip__pct">100%</span>
              </div>
              <div class="bento-strip">
                <span class="bento-strip__name">Checkout API</span>
                <div class="bento-strip__bars" data-strip="degraded"></div>
                <span class="bento-strip__pct">99.99%</span>
              </div>
              <div class="bento-strip">
                <span class="bento-strip__name">Dashboard</span>
                <div class="bento-strip__bars" data-strip="clean"></div>
                <span class="bento-strip__pct">100%</span>
              </div>
              <div class="bento-strip">
                <span class="bento-strip__name">Webhooks</span>
                <div class="bento-strip__bars" data-strip="clean"></div>
                <span class="bento-strip__pct">100%</span>
              </div>
              <div class="bento-strip">
                <span class="bento-strip__name">CDN &amp; assets</span>
                <div class="bento-strip__bars" data-strip="down"></div>
                <span class="bento-strip__pct">99.98%</span>
              </div>
            </div>
          </article>

          <!-- Alerts -->
          <article class="bento__card bento__card--alerts">
            <div class="bento__top">
              <span class="bento__icon bento__icon--ink">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
              </span>
              <span class="bento__kicker">Alerting</span>
            </div>
            <h3>Alerts that reach a human, fast.</h3>
            <p>Route incidents to Slack, email, SMS, PagerDuty or your own webhook. Escalate until someone acknowledges.</p>
            <div class="notify-stack" aria-hidden="true">
              <div class="notify notify--back">
                <span class="notify__tile notify__tile--mail">
                  <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                </span>
                <div class="notify__body">
                  <div class="notify__meta"><span>Email · ops@example.com</span><span>8s</span></div>
                  <strong>Docs search is down</strong>
                </div>
              </div>
              <div class="notify notify--front">
                <span class="notify__tile notify__tile--slack">#</span>
                <div class="notify__body">
                  <div class="notify__meta"><span>Slack · #incidents</span><span>just now</span></div>
                  <strong>Checkout API is degraded</strong>
                  <p>2,480 ms average over the last 2 checks.</p>
                  <div class="notify__foot">
                    <span class="notify__pill notify__pill--warn">Degraded</span>
                    <span class="notify__ack">Acknowledged</span>
                  </div>
                </div>
              </div>
            </div>
            <div class="channel-row" aria-hidden="true">
              <span class="channel-chip"><i class="ch ch--slack">#</i>Slack</span>
              <span class="channel-chip"><i class="ch ch--mail">@</i>Email</span>
              <span class="channel-chip"><i class="ch ch--sms">SMS</i>SMS</span>
              <span class="channel-chip"><i class="ch ch--hook">{ }</i>Webhook</span>
              <span class="channel-chip"><i class="ch ch--pd">PD</i>PagerDuty</span>
            </div>
          </article>

          <!-- Self-hosted -->
          <article class="bento__card bento__card--host">
            <div class="bento__top">
              <span class="bento__icon bento__icon--soft">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="8" x="2" y="2" rx="2"/><rect width="20" height="8" x="2" y="14" rx="2"/><path d="M6 6h.01"/><path d="M6 18h.01"/></svg>
              </span>
              <span class="bento__kicker">Self-hosted</span>
            </div>
            <h3>Your server does the checking.</h3>
            <p>Checks run from the machine you install Uptimer on, and the results are stored there too. That includes services only your network can reach.</p>
            <div class="host-map" aria-hidden="true">
              <span class="host-map__server"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="8" x="2" y="2" rx="2"/><rect width="20" height="8" x="2" y="14" rx="2"/><path d="M6 6h.01"/><path d="M6 18h.01"/></svg>Your server</span>
              <ul class="host-map__targets">
                <li><i></i>example.com <b>74 ms</b></li>
                <li><i></i>api.example.com <b>118 ms</b></li>
                <li><i></i>nas.home.lan <b>4 ms</b></li>
              </ul>
            </div>
          </article>

          <!-- Status pages -->
          <article class="bento__card bento__card--status">
            <div class="bento__top">
              <span class="bento__icon bento__icon--lime">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m8.5 12 2.4 2.4 4.6-4.9"/></svg>
              </span>
              <span class="bento__kicker">Status pages</span>
            </div>
            <h3>Status pages that earn trust.</h3>
            <p>Give people one place to check when something breaks. The page updates as incidents unfold, on your own domain.</p>
            <div class="mini-status" aria-hidden="true">
              <div class="mini-status__top">
                <span class="mini-status__url"><i></i>status.example.com</span>
                <span class="mini-status__pill">All systems operational</span>
              </div>
              <div class="mini-status__row">
                <span>Main API</span>
                <div class="mini-status__bars"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
                <b>100%</b>
              </div>
              <div class="mini-status__row">
                <span>Checkout</span>
                <div class="mini-status__bars"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
                <b>100%</b>
              </div>
              <div class="mini-status__row">
                <span>Dashboard</span>
                <div class="mini-status__bars"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i class="warn"></i><i></i><i></i><i></i><i></i><i></i></div>
                <b>99.99%</b>
              </div>
            </div>
          </article>

          <!-- Insight -->
          <article class="bento__card bento__card--insight">
            <div class="bento__top">
              <span class="bento__icon bento__icon--soft">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="m19 9-5 5-4-4-3 3"/></svg>
              </span>
              <span class="bento__kicker">Response analytics</span>
            </div>
            <h3>Know why, not just when.</h3>
            <p>P50, P95 and P99 response times for every monitor. Spot the slowdown before it becomes an outage.</p>
            <div class="mini-insight" aria-hidden="true">
              <div class="mini-insight__chart">
                <svg viewBox="0 0 300 96" preserveAspectRatio="none">
                  <defs>
                    <linearGradient id="insightFill" x1="0" y1="0" x2="0" y2="1">
                      <stop offset="0" stop-color="#257de0" stop-opacity=".22"/>
                      <stop offset="1" stop-color="#257de0" stop-opacity="0"/>
                    </linearGradient>
                  </defs>
                  <line x1="0" y1="24" x2="300" y2="24" stroke="#E8EDE8" stroke-width="1" vector-effect="non-scaling-stroke"/>
                  <line x1="0" y1="52" x2="300" y2="52" stroke="#E8EDE8" stroke-width="1" vector-effect="non-scaling-stroke"/>
                  <line x1="0" y1="80" x2="300" y2="80" stroke="#D5DCD6" stroke-width="1" vector-effect="non-scaling-stroke"/>
                  <path d="M0,64 C18,60 24,48 40,54 S64,66 82,52 S104,40 122,48 S142,60 160,46 S186,30 204,40 S224,70 244,62 S266,36 282,44 S294,38 300,34 L300,96 L0,96 Z" fill="url(#insightFill)"/>
                  <path d="M0,64 C18,60 24,48 40,54 S64,66 82,52 S104,40 122,48 S142,60 160,46 S186,30 204,40 S224,70 244,62 S266,36 282,44 S294,38 300,34" fill="none" stroke="#257de0" stroke-width="2" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
                  <line x1="190" y1="8" x2="190" y2="90" stroke="#6B7773" stroke-width="1.5" stroke-dasharray="6 4" vector-effect="non-scaling-stroke"/>
                </svg>
              </div>
              <div class="mini-insight__chips">
                <span><small>P50</small><strong>142 ms</strong></span>
                <span><small>P95</small><strong>318 ms</strong></span>
                <span><small>P99</small><strong>512 ms</strong></span>
              </div>
            </div>
          </article>
        </div>

        <ul class="feature-row">
          <li class="feature-mini">
            <span class="feature-mini__icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg></span>
            <div><strong>SSL expiry warnings</strong><p>Get warned 30, 14 and 7 days before a certificate lapses.</p></div>
          </li>
          <li class="feature-mini">
            <span class="feature-mini__icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m4 17 6-6-6-6"/><path d="M12 19h8"/></svg></span>
            <div><strong>REST API</strong><p>Create monitors and read results from your own scripts.</p></div>
          </li>
          <li class="feature-mini">
            <span class="feature-mini__icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
            <div><strong>Sign-up you control</strong><p>Keep your install private, or let other people register.</p></div>
          </li>
          <li class="feature-mini">
            <span class="feature-mini__icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M7 16h.01"/><path d="M12 16v-5"/><path d="M17 16V7"/></svg></span>
            <div><strong>Limits per account</strong><p>Cap how much each person can use when you share an install.</p></div>
          </li>
        </ul>
      </div>
    </section>

    <!-- How it works -->
    <section class="section how" id="how">
      <div class="container">
        <div class="how__head">
          <span class="eyebrow">How it works</span>
          <h2 class="section-title">From install to first alert<br>in <span class="serif">three steps.</span></h2>
          <p class="section-lead">Run it on one machine, add your URLs, and leave it to keep watch.</p>
        </div>
        <ol class="steps">
          <li class="step">
            <div class="step__top"><span class="step__num">01</span></div>
            <h3>Start it on your server</h3>
            <p>A small VPS, a home server or a spare computer will do, as long as it stays on.</p>
            <div class="step__demo">
              <div class="cmd-mock"><span>$</span> docker compose up -d</div>
              <div class="url-mock__chips">
                <span class="chip">1 machine</span>
                <span class="chip">No outside account</span>
              </div>
            </div>
          </li>
          <li class="step">
            <div class="step__top"><span class="step__num">02</span></div>
            <h3>Point it at a URL</h3>
            <p>Add any website or API. Choose how often to check it and where alerts should go.</p>
            <div class="step__demo">
              <div class="url-mock">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <span>api.example.com/health</span>
                <b>Add monitor</b>
              </div>
              <div class="url-mock__chips">
                <span class="chip">Every 60 seconds</span>
                <span class="chip">Slack + email</span>
              </div>
            </div>
          </li>
          <li class="step">
            <div class="step__top"><span class="step__num">03</span></div>
            <h3>You hear about it first</h3>
            <p>If checks fail or slow down, Uptimer sends an alert, opens an incident and updates your status page.</p>
            <div class="step__demo">
              <div class="alert-mock">
                <span class="alert-mock__icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg></span>
                <span class="alert-mock__text"><strong>#incidents · Checkout API is slow</strong><small>Alert sent · Status page updated</small></span>
                <span class="alert-mock__time">now</span>
              </div>
            </div>
          </li>
        </ol>
      </div>
    </section>

    <!-- Inside a check -->
    <section class="try" id="try">
      <div class="container">
        <div class="try__panel on-dark">
          <div class="try__copy">
            <span class="eyebrow eyebrow--light">Inside a check</span>
            <h2 class="section-title">Follow a check.<br><span class="serif">Step by step.</span></h2>
            <p class="try__lead">Type any URL to see the steps of a check, from DNS lookup to the final response.</p>
            <form class="try__form" id="tryForm" novalidate>
              <div class="try__input">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>
                <label class="sr-only" for="tryUrl">URL to check</label>
                <input id="tryUrl" name="url" type="text" inputmode="url" autocomplete="off" spellcheck="false" value="https://example.com/health" placeholder="your-site.com/health">
              </div>
              <button class="btn btn-lime btn-lg" type="submit" id="tryBtn"><span class="btn-label">Run check</span>
                <svg class="icon icon--shift" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
              </button>
            </form>
            <p class="try__error" id="tryError" role="alert" hidden></p>
            <p class="try__note">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
              This is a simulation with made-up timings. Your URL isn’t contacted.
            </p>
          </div>

          <div class="probe-card" id="probeCard">
            <div class="probe-card__head">
              <div class="probe-card__url">
                <span class="probe-card__lock" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>
                <span id="probeUrl">https://example.com/health</span>
              </div>
              <span class="probe-card__status" id="probeStatus"><i class="live-dot live-dot--lime" aria-hidden="true"></i> Ready</span>
            </div>
            <div class="probe-list" id="probeList" aria-live="polite"></div>
            <div class="probe-result" id="probeResult">
              <span class="probe-result__icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>
              <span class="probe-result__text"><strong id="probeResultTitle">Simulation finished</strong><small id="probeResultSub">Waiting for your check…</small></span>
              <span class="probe-result__score"><small>Total</small><strong id="probeScore">—</strong></span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Install -->
    <section class="section install" id="install">
      <div class="container install__grid">
        <div class="install__copy">
          <span class="eyebrow">Install</span>
          <h2 class="section-title">Run your own.<br><span class="serif">Keep it yours.</span></h2>
          <p class="section-lead">Download the latest version to a machine that stays on, start it, and open it in your browser. Every feature is included.</p>
          <h3 class="install__sub">What you need</h3>
          <ul class="install__needs">
            <li><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>A server or computer that is always on</li>
            <li><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>PHP 8.4 or newer with cron, or Docker</li>
            <li><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>A domain name, if you want a public status page</li>
          </ul>
        </div>
        <div class="install__panel on-dark">
          <div class="install__bar">
            <span>Terminal</span>
            <button class="install__copy-btn" type="button" id="installCopy"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg><span class="btn-label">Copy</span></button>
          </div>
          <pre class="install__code" tabindex="0" aria-label="Install commands"><code id="installCode"><span class="c"># Get the latest version</span>
curl -fLO {{ config('uptimer.repository') }}/releases/latest/download/uptimer.zip
unzip uptimer.zip
cd uptimer

<span class="c"># Start Uptimer</span>
docker compose up -d

<span class="c"># Create your admin account</span>
docker compose exec uptimer php artisan uptimer:admin</code></pre>
          <p class="install__after">Then open <b>http://localhost:3000</b> and log in. On cPanel or a plain PHP server, or want a specific version? <a class="link-underline" href="{{ config('uptimer.repository') }}#install" style="color:inherit">Follow the README</a>.</p>
        </div>
      </div>
      <div class="container">
        <div class="install__shared">
          <div>
            <h3>Don’t want to host it?</h3>
            <p>You can register on an install someone else runs, if they have sign-up turned on. They decide how much each account can use.</p>
          </div>
          <a class="btn btn-outline" href="{{ route('register') }}">Create an account</a>
        </div>
      </div>
    </section>

    <!-- FAQ -->
    <section class="section faq-section" id="faq">
      <div class="container">
        <div class="faq-layout">
          <div class="faq-layout__intro">
            <span class="eyebrow">FAQ</span>
            <h2 class="section-title">Questions,<br><span class="serif">answered.</span></h2>
            <p class="section-lead">What to know before you install Uptimer.</p>
            <a class="link-arrow" href="{{ config('uptimer.repository') }}/issues">Ask a question on GitHub
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
            </a>
          </div>
          <div class="faq">
            <details class="faq__item" open>
              <summary>Is Uptimer really free?<span class="faq__icon" aria-hidden="true"></span></summary>
              <div class="faq__answer"><p>Yes. It is open source, there is no paid version, and no feature is held back. The only cost is the machine you run it on.</p></div>
            </details>
            <details class="faq__item">
              <summary>What do I need to run it?<span class="faq__icon" aria-hidden="true"></span></summary>
              <div class="faq__answer"><p>Any PHP 8.4 host with cron will do, including cPanel shared hosting. So will a machine that runs Docker, such as a small VPS or a home server. If you can, keep it separate from the sites it watches, so a single outage doesn’t take down both.</p></div>
            </details>
            <details class="faq__item">
              <summary>Does it check from more than one location?<span class="faq__icon" aria-hidden="true"></span></summary>
              <div class="faq__answer"><p>No. Every check runs from the server you install it on, and response times are measured from there. If that server loses its own connection, your monitors can look down until it is back.</p></div>
            </details>
            <details class="faq__item">
              <summary>Do I have to let other people sign up?<span class="faq__icon" aria-hidden="true"></span></summary>
              <div class="faq__answer"><p>No. Whoever runs the install decides whether registration is open. If you do open it, you can limit how much each account can use.</p></div>
            </details>
            <details class="faq__item">
              <summary>Can it monitor APIs as well as websites?<span class="faq__icon" aria-hidden="true"></span></summary>
              <div class="faq__answer"><p>Yes. Uptimer can watch any HTTP or HTTPS address. It records the status code, the response time and when the TLS certificate expires.</p></div>
            </details>
            <details class="faq__item">
              <summary>Can I use my own domain for the status page?<span class="faq__icon" aria-hidden="true"></span></summary>
              <div class="faq__answer"><p>Yes. Your install serves the status page, so point a domain such as <span class="mono">status.example.com</span> at your server.</p></div>
            </details>
          </div>
        </div>
      </div>
    </section>

    <!-- Final CTA -->
    <section class="cta">
      <div class="container">
        <div class="cta__panel on-dark">
          <div class="cta__glow" aria-hidden="true"></div>
          <div class="cta__dots" aria-hidden="true"></div>
          <svg class="cta__pulse" viewBox="0 0 900 200" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 120 H250 L285 120 L310 70 L340 168 L372 34 L404 148 L432 104 L458 120 H620 L648 120 L668 92 L690 142 L712 76 L734 122 H900" fill="none" stroke="currentColor" stroke-width="2"/>
          </svg>
          <h2 class="cta__title">Stay up. <em class="serif">Sleep well.</em></h2>
          <p>Host Uptimer yourself, or log in to this one.</p>
          <div class="cta__actions">
            <a class="btn btn-lime btn-lg" href="#install">Install Uptimer
              <svg class="icon icon--shift" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
            </a>
            <a class="btn btn-outline-light btn-lg" href="{{ route('dashboard') }}">Open the dashboard</a>
          </div>
        </div>
      </div>
    </section>
  </main>

  <!-- Footer -->
  <footer class="site-footer">
    <div class="container">
      <div class="footer__grid">
        <div class="footer__brand">
          <x-brand />
          <p>A free, open-source uptime monitor you host yourself.</p>
          <a class="footer__status" href="{{ config('uptimer.repository') }}">View on GitHub
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 7h10v10"/><path d="M7 17 17 7"/></svg>
          </a>
        </div>
        <div class="footer__col">
          <h4>Project</h4>
          <ul>
            <li><a href="#features">Features</a></li>
            <li><a href="#install">Install</a></li>
            <li><a href="{{ config('uptimer.repository') }}">Source code</a></li>
            <li><a href="{{ config('uptimer.repository') }}/issues">Report a problem</a></li>
          </ul>
        </div>
        <div class="footer__col">
          <h4>App</h4>
          <ul>
            <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
          </ul>
        </div>
        <div class="footer__col">
          <h4>Account</h4>
          <ul>
            <li><a href="{{ route('register') }}">Create account</a></li>
            <li><a href="{{ route('login') }}">Log in</a></li>
          </ul>
        </div>
      </div>
      <div class="footer__bottom">
        <span>Uptimer is free, open-source software.</span>
        <span class="footer__made">Made for people who sleep with their phone on silent. <span class="mono">v1.0</span></span>
      </div>
    </div>
  </footer>
  <x-assets :js="['core', 'public']" />
</body>
</html>
