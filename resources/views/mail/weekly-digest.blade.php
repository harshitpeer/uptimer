@extends('mail.layout')

@section('content')
<h1 style="margin:0 0 8px;font-size:21px;line-height:1.3">Your week in uptime</h1>
<p style="margin:0 0 18px;color:#4f5f58">{{ $workspace }} had {{ $incidents === 0 ? 'no incidents' : $incidents.' '.str('incident')->plural($incidents) }} in the last 7 days.</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px">
@foreach ($rows as $row)
  <tr>
    <td style="padding:9px 0;border-top:1px solid #eef0ec">{{ $row['name'] }}</td>
    <td align="right" style="padding:9px 0;border-top:1px solid #eef0ec;color:#4f5f58">{{ $row['avgMs'] === null ? '' : number_format($row['avgMs']).' ms' }}</td>
    <td align="right" style="padding:9px 0;border-top:1px solid #eef0ec;font-weight:600">{{ $row['uptime'] === null ? 'No data' : rtrim(rtrim(number_format($row['uptime'], 2), '0'), '.').'%' }}</td>
  </tr>
@endforeach
</table>
<p style="margin:20px 0 0"><a href="{{ route('dashboard') }}" style="display:inline-block;padding:11px 18px;border-radius:10px;background:#0b1a13;color:#fff;font-weight:600;text-decoration:none">Open Uptimer</a></p>
@endsection
