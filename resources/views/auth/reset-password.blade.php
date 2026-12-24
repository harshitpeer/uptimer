<x-layouts.auth title="Choose a new password" aside="auth.aside-login">
        <div class="auth__head">
          <span class="eyebrow">Almost there</span>
          <h1 class="auth__title">Choose a new <span class="serif">password.</span></h1>
        </div>

        <form class="auth__form" method="POST" action="{{ route('password.update') }}" novalidate>
          @csrf
          <input type="hidden" name="token" value="{{ $token }}">
          <div @class(['field', 'has-error' => $errors->has('email')])>
            <label for="email">Email address</label>
            <input class="input" id="email" name="email" type="email" autocomplete="email" placeholder="you@example.com" value="{{ old('email', $email) }}">
            <span class="field__error">{{ $errors->first('email') }}</span>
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

          <button class="btn btn-dark btn-lg btn-block" type="submit"><span class="btn-label">Save new password</span></button>
        </form>
</x-layouts.auth>
