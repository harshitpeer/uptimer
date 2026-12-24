@props(['title', 'aside'])
<!DOCTYPE html>
<html lang="en">
<x-head :title="$title.' — Uptimer'" :css="['auth']" />
<body class="auth-body" @if (session('flash')) data-flash="{{ session('flash') }}" @endif>
  <a class="skip-link" href="#main">Skip to content</a>
  <div class="auth">
    <section class="auth__main" id="main">
      <div class="auth__top"><x-brand /></div>
      <div class="auth__content">
        {{ $slot }}
      </div>
      <p class="auth__legal">Uptimer is free, open-source software.</p>
    </section>
    @include($aside)
  </div>
  <x-assets :js="['core', 'auth']" />
</body>
</html>
