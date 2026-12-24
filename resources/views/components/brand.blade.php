@props(['dark' => false])
<a {{ $attributes->class(['brand', 'brand--dark' => $dark]) }} href="{{ route('home') }}" aria-label="Uptimer home">
  <svg class="brand-mark" viewBox="0 0 32 32" aria-hidden="true"><rect width="32" height="32" rx="9" fill="{{ $dark ? '#C8F169' : '#0B1A13' }}"/><path d="M5 17h5.2l2.6-7.2 4.1 14.2 3.1-9.2 1.9 2.2H27" fill="none" stroke="{{ $dark ? '#0B1A13' : '#C8F169' }}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
  <span>uptimer</span>@unless ($dark)<span class="brand-dot" aria-hidden="true"></span>@endunless
</a>
