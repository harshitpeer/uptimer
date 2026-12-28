@props(['update', 'dismissible' => false])
@if ($update)
        <section class="app-banner app-banner--update" id="updateNotice" aria-label="New version" aria-live="polite"
          data-version="{{ $update['release']->version }}" data-status="{{ $update['status'] }}" data-error="{{ $update['error'] }}"
          @if ($update['needs_backup']) data-needs-backup @endif @if ($dismissible) data-dismissible hidden @endif>
          <span class="app-banner__icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5"/><path d="m5 12 7-7 7 7"/></svg></span>
          <span class="app-banner__text"><strong id="updateTitle">Uptimer {{ $update['release']->version }} is available.</strong>
            <span id="updateText">You have {{ config('uptimer.version') }}. {{ $update['instructions'] }}</span>
          </span>
          <span class="app-banner__actions" id="updateActions">
            <a class="app-banner__cta" href="{{ $update['release']->notesUrl }}" target="_blank" rel="noopener">What’s new</a>
            @if (! $update['instructions'])
              <button class="btn btn-dark" type="button" id="updateNow"><span class="btn-label">Update now</span></button>
            @endif
            @if ($dismissible)
              <button class="icon-btn" type="button" id="updateDismiss" aria-label="Hide until the next version" title="Hide until the next version"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
            @endif
          </span>
        </section>
@endif
