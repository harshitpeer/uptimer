<x-layouts.auth title="Reset your password" aside="auth.aside-login">
        <div class="auth__head">
          <span class="eyebrow">Forgot password</span>
          <h1 class="auth__title">Let’s get you <span class="serif">back in.</span></h1>
          <p class="auth__sub">Enter your email and we’ll send you a link to choose a new password.</p>
        </div>

        <form class="auth__form" method="POST" action="{{ route('password.email') }}" novalidate>
          @csrf
          <div @class(['field', 'has-error' => $errors->has('email')])>
            <label for="email">Email address</label>
            <input class="input" id="email" name="email" type="email" autocomplete="email" placeholder="you@example.com" value="{{ old('email') }}" autofocus>
            <span class="field__error">{{ $errors->first('email') }}</span>
          </div>
          <button class="btn btn-dark btn-lg btn-block" type="submit"><span class="btn-label">Send reset link</span></button>
        </form>

        <p class="auth__switch"><a class="link-underline" href="{{ route('login') }}">Back to log in</a></p>
</x-layouts.auth>
