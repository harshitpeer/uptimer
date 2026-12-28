<x-layouts.auth title="Create your account" aside="auth.aside-register">
        <div class="auth__head">
          <span class="eyebrow">Create your account</span>
          <h1 class="auth__title">Start monitoring in <span class="serif">under a minute.</span></h1>
          <p class="auth__sub">Uptimer is free and open source. Your account lives on this server only.</p>
        </div>

        <x-google-login creates-accounts />

        <form class="auth__form" method="POST" action="{{ route('register') }}" novalidate>
          @csrf
          <input type="hidden" name="timezone" id="timezone">
          <div class="form-row-auth">
          <div @class(['field', 'has-error' => $errors->has('name')])>
            <label for="regName">Full name</label>
            <div class="input-wrap">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
              <input class="input" id="regName" name="name" type="text" placeholder="Your full name" autocomplete="name" value="{{ old('name') }}" aria-describedby="regNameError">
            </div>
            <span class="field__error" id="regNameError">{{ $errors->first('name') }}</span>
          </div>

          <div @class(['field', 'has-error' => $errors->has('email')])>
            <label for="regEmail">Email address</label>
            <div class="input-wrap">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
              <input class="input" id="regEmail" name="email" type="email" placeholder="you@example.com" autocomplete="email" value="{{ old('email') }}" aria-describedby="regEmailError">
            </div>
            <span class="field__error" id="regEmailError">{{ $errors->first('email') }}</span>
          </div>
          </div>

          <div @class(['field', 'has-error' => $errors->has('password')])>
            <label for="password">Password</label>
            <div class="input-wrap input-wrap--action">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              <input class="input" id="password" name="password" type="password" placeholder="At least 8 characters" autocomplete="new-password" aria-describedby="regPasswordError pwMeter">
              <button class="input-action" type="button" data-toggle-password="password" aria-label="Show password">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
            <div class="pw-meter" id="pwMeter" data-level="0">
              <div class="pw-meter__bars" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
              <span class="pw-meter__label" id="pwLabel">8+ characters</span>
            </div>
            <span class="field__error" id="regPasswordError">{{ $errors->first('password') }}</span>
          </div>

          <div @class(['field auth__terms', 'has-error' => $errors->has('terms')])>
            <label class="check">
              <input type="checkbox" id="regTerms" name="terms" value="1">
              <span class="check__box"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span>
              <span>I understand that this server’s admin runs it and can see what I monitor.</span>
            </label>
            <span class="field__error" id="regTermsError">Tick the box to create your account.</span>
          </div>

          <button class="btn btn-dark btn-lg btn-block" type="submit" id="registerSubmit">
            <span class="btn-label">Create account</span>
            <svg class="icon icon--shift" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
          </button>
        </form>

        <p class="auth__switch">Already have an account? <a class="link-underline" href="{{ route('login') }}">Log in</a></p>
</x-layouts.auth>
