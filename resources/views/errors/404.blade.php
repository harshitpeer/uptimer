<!DOCTYPE html>
<html lang="en">
<x-head title="Page not found — Uptimer" :css="['marketing']" />
<body class="page-marketing">
  <main id="main">
    <section class="notfound">
      <div class="container notfound__inner">
        <svg class="notfound__art" viewBox="0 0 460 196" role="img" aria-label="A flatlining heartbeat monitor showing 404">
          <defs>
            <pattern id="nfDots" width="20" height="20" patternUnits="userSpaceOnUse">
              <circle cx="2" cy="2" r="1.2" fill="#0E1F17" opacity=".16"/>
            </pattern>
            <radialGradient id="nfGlow" cx="0.7" cy="0.2" r="0.8">
              <stop offset="0" stop-color="#C8F169" stop-opacity=".55"/>
              <stop offset="1" stop-color="#C8F169" stop-opacity="0"/>
            </radialGradient>
          </defs>
          <rect x="1" y="1" width="458" height="194" rx="28" fill="#fff" stroke="#E4E1D6"/>
          <rect x="1" y="1" width="458" height="194" rx="28" fill="url(#nfGlow)"/>
          <rect x="1" y="1" width="458" height="194" rx="28" fill="url(#nfDots)"/>
          <rect x="26" y="24" width="112" height="26" rx="13" fill="#F7F5EF" stroke="#E4E1D6"/>
          <circle cx="41" cy="37" r="4" fill="#DC3C3D"/>
          <text x="52" y="41" font-family="'JetBrains Mono', monospace" font-size="10.5" font-weight="500" letter-spacing="1.2" fill="#4F5F58">PAGE NOT FOUND</text>
          <text x="230" y="122" text-anchor="middle" font-family="'Instrument Sans', sans-serif" font-size="104" font-weight="650" letter-spacing="-7" fill="#0E1F17">404</text>
          <path d="M64 166 H146 L162 166 L174 152 L190 180 L206 134 L224 178 L238 166 H320 L332 166 L342 154 L352 168 L362 150 L372 164 H398" fill="none" stroke="#0E1F17" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
          <circle cx="206" cy="134" r="6.5" fill="#C8F169" stroke="#0E1F17" stroke-width="2.6"/>
        </svg>
        <h1>Looks like this page <span class="serif">flatlined.</span></h1>
        <p>The page you’re looking for moved, vanished or never existed. If it were one of your endpoints, we’d have pinged you by now.</p>
        <div class="notfound__actions">
          <a class="btn btn-dark btn-lg" href="{{ url('/') }}">Back to Uptimer
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
          </a>
          
        </div>
      </div>
    </section>
  </main>
</body>
</html>
