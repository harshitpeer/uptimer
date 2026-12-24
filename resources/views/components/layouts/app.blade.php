@props(['title', 'page', 'data', 'scripts', 'source' => 'app/shell', 'live' => true, 'contentClass' => ''])
<!DOCTYPE html>
<html lang="en">
<x-head :title="$title.' — Uptimer'" :css="['app']" theme-color="#F4F5F1" />
<body class="app-body" data-page="{{ $page }}" data-base="{{ url('') }}" data-source="{{ $source }}" @if ($live) data-live @endif @if (session('flash')) data-flash="{{ session('flash') }}" @endif>
  <a class="skip-link" href="#main">Skip to content</a>
  <div class="app">
    <div class="sidebar-overlay" data-sidebar-close></div>
    <aside class="sidebar" id="sidebar" aria-label="Main navigation"></aside>
    <div class="app-main">
      <header class="topbar" id="topbar"></header>
      <main class="app-content {{ $contentClass }}" id="main">
        {{ $slot }}
      </main>
    </div>
  </div>
  {{ $dialogs ?? '' }}
  <form id="logoutForm" method="POST" action="{{ route('logout') }}" hidden>@csrf</form>
  <script type="application/json" id="uptimerData">@json($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE)</script>
  <x-assets :js="['core', 'store', 'charts', 'shell', ...$scripts]" />
</body>
</html>
