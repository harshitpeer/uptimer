@php($name = $subscriber->workspace->name)
<!DOCTYPE html>
<html lang="en">
<x-head :title="$name.' status updates'" :css="['marketing']" />
<body class="page-status">
  <main class="status-main">
    <div class="container status-container" style="max-width:520px;text-align:center;padding-top:80px">
      @if ($state === 'confirmed')
        <h1 style="font-size:28px">You’re on the list</h1>
        <p style="margin:10px 0 22px;color:var(--text-2)">We’ll email {{ $subscriber->email }} whenever {{ $name }} posts an incident update.</p>
      @elseif ($state === 'leaving')
        <h1 style="font-size:28px">Stop getting updates?</h1>
        <p style="margin:10px 0 22px;color:var(--text-2)">{{ $subscriber->email }} won’t hear about {{ $name }} incidents any more.</p>
        <form method="POST" action="{{ route('subscribers.unsubscribe', $subscriber->token) }}" style="margin-bottom:12px">
          <button class="btn btn-dark" type="submit">Unsubscribe</button>
        </form>
      @else
        <h1 style="font-size:28px">You’re unsubscribed</h1>
        <p style="margin:10px 0 22px;color:var(--text-2)">You won’t get any more emails about {{ $name }}.</p>
      @endif
      <a class="btn btn-outline" href="{{ $subscriber->workspace->statusUrl() }}">View status page</a>
    </div>
  </main>
</body>
</html>
