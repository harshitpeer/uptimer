@extends('mail.layout')

@section('content')
<p style="margin:0 0 14px"><span style="display:inline-block;width:44px;height:5px;border-radius:3px;background:{{ $alert->type->color() }}"></span></p>
<h1 style="margin:0 0 8px;font-size:21px;line-height:1.3">{{ $alert->title }}</h1>
<p style="margin:0 0 20px;color:#4f5f58">{{ $alert->body }}</p>
<p style="margin:0"><a href="{{ $alert->url }}" style="display:inline-block;padding:11px 18px;border-radius:10px;background:#0b1a13;color:#fff;font-weight:600;text-decoration:none">{{ $alert->type->isUrgent() && $alert->incidentId ? 'View and acknowledge' : 'Open Uptimer' }}</a></p>
@endsection
