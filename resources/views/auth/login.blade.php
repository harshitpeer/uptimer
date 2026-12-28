<x-layouts.auth title="Log in" aside="auth.aside-login">
        <div class="auth__head">
          <span class="eyebrow">Welcome back</span>
          <h1 class="auth__title">Log in to <span class="serif">Uptimer.</span></h1>
          <p class="auth__sub">See what’s up, what’s down, and what changed while you were away.</p>
        </div>

        @if ($needsSetup)
        <div class="auth__demo">
          <div class="auth__demo-copy">
            <strong>No accounts yet</strong>
            <span>Create the first one on the server: <code>php artisan uptimer:install</code></span>
          </div>
        </div>
        @endif

        <x-google-login :creates-accounts="$registrationOpen" />

        <form class="auth__form" method="POST" action="{{ route('login') }}" novalidate>
          @csrf
          <div @class(['field', 'has-error' => $errors->has('email')])>
            <label for="loginEmail">Email address</label>
            <div class="input-wrap">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
              <input class="input" id="loginEmail" name="email" type="email" placeholder="you@example.com" autocomplete="email" value="{{ old('email') }}" autofocus aria-describedby="loginEmailError">
            </div>
            <span class="field__error" id="loginEmailError">{{ $errors->first('email') }}</span>
          </div>

          <div @class(['field', 'has-error' => $errors->has('password')])>
            <label for="loginPassword">Password
              <a class="auth__forgot" href="{{ route('password.request') }}">Forgot password?</a>
            </label>
            <div class="input-wrap input-wrap--action">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              <input class="input" id="loginPassword" name="password" type="password" placeholder="Enter your password" autocomplete="current-password" aria-describedby="loginPasswordError">
              <button class="input-action" type="button" data-toggle-password="loginPassword" aria-label="Show password">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
            <span class="field__error" id="loginPasswordError">{{ $errors->first('password') }}</span>
          </div>

          <label class="check auth__remember">
            <input type="checkbox" name="remember" value="1" checked>
            <span class="check__box"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span>
            <span>Keep me signed in on this device</span>
          </label>

          <button class="btn btn-dark btn-lg btn-block" type="submit" id="loginSubmit">
            <span class="btn-label">Log in to dashboard</span>
            <svg class="icon icon--shift" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
          </button>
        </form>

        @if ($registrationOpen)
        <p class="auth__switch">New to Uptimer? <a class="link-underline" href="{{ route('register') }}">Create an account</a></p>
        @endif
</x-layouts.auth>
