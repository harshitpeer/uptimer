<x-layouts.auth title="Confirm your email" aside="auth.aside-login">
        <div class="auth__head">
          <span class="eyebrow">One more step</span>
          <h1 class="auth__title">Check your <span class="serif">inbox.</span></h1>
          <p class="auth__sub">Open the link we send to <strong>{{ $user->email }}</strong> to confirm that it’s yours. It works for an hour.</p>
        </div>

        <form class="auth__form" method="POST" action="{{ route('verification.send') }}">
          @csrf
          <button class="btn btn-dark btn-lg btn-block" type="submit"><span class="btn-label">Send a new link</span></button>
        </form>
        @if ($errors->has('email') && old('email') === null)
        <p class="auth__oauth-note" role="alert">{{ $errors->first('email') }}</p>
        @endif

        <details class="auth__more" @if (old('email') !== null) open @endif>
          <summary>Wrong address?</summary>
          <form class="auth__form" method="POST" action="{{ route('verification.update') }}" novalidate>
            @csrf
            @method('PUT')
            <div @class(['field', 'has-error' => $errors->has('email')])>
              <label for="email">Email address</label>
              <input class="input" id="email" name="email" type="email" autocomplete="email" value="{{ old('email', $user->email) }}">
              <span class="field__error">{{ $errors->first('email') }}</span>
            </div>
            @if ($user->hasPassword())
            <div @class(['field', 'has-error' => $errors->has('current_password')])>
              <label for="currentPassword">Current password</label>
              <input class="input" id="currentPassword" name="current_password" type="password" autocomplete="current-password">
              <span class="field__error">{{ $errors->first('current_password') }}</span>
            </div>
            @endif
            <button class="btn btn-outline btn-block" type="submit"><span class="btn-label">Change address and send link</span></button>
          </form>
        </details>

        <form class="auth__switch" method="POST" action="{{ route('logout') }}">
          @csrf
          <button class="link-underline" type="submit">Log out</button>
        </form>
</x-layouts.auth>
