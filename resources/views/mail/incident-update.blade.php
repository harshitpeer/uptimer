@extends('mail.layout')

@section('content')
<p style="margin:0 0 6px;font-size:13px;font-weight:600;color:#4f5f58">{{ $update->status->value }} · {{ $update->incident->monitor->name }}</p>
<h1 style="margin:0 0 8px;font-size:21px;line-height:1.3">{{ $update->incident->title }}</h1>
<p style="margin:0 0 20px;color:#4f5f58">{{ $update->body }}</p>
<p style="margin:0"><a href="{{ $subscriber->workspace->statusUrl() }}" style="display:inline-block;padding:11px 18px;border-radius:10px;background:#0b1a13;color:#fff;font-weight:600;text-decoration:none">View status page</a></p>
@endsection

@section('footer')
You get this because you subscribed to {{ $subscriber->workspace->name }} status updates. <a href="{{ $unsubscribeUrl }}" style="color:#4f5f58">Unsubscribe</a>
@endsection
