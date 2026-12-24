@props(['title', 'css', 'description' => null, 'themeColor' => '#F7F5EF', 'index' => false])
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $title }}</title>
@if ($description)
  <meta name="description" content="{{ $description }}">
@endif
@unless ($index)
  <meta name="robots" content="noindex">
@endunless
  <meta name="theme-color" content="{{ $themeColor }}">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <link rel="icon" type="image/svg+xml" href="{{ asset('assets/favicon.svg') }}">
  <x-assets :css="['fonts', 'base', ...$css]" />
</head>
