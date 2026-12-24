@extends('mail.layout')

@section('content')
<h1 style="margin:0 0 8px;font-size:21px;line-height:1.3">Confirm your subscription</h1>
<p style="margin:0 0 20px;color:#4f5f58">Press the button and we’ll email you whenever {{ $subscriber->workspace->name }} posts an incident update.</p>
<p style="margin:0"><a href="{{ route('subscribers.confirm', $subscriber->token) }}" style="display:inline-block;padding:11px 18px;border-radius:10px;background:#0b1a13;color:#fff;font-weight:600;text-decoration:none">Confirm subscription</a></p>
@endsection

@section('footer', 'Didn’t ask for this? Ignore this email and you won’t hear from us again.')
