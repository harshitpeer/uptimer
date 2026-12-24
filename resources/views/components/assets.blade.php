@props(['css' => [], 'js' => []])
@php($version = fn (string $file): string => asset("assets/{$file}").'?v='.filemtime(public_path("assets/{$file}")))
@foreach ($css as $name)
  <link rel="stylesheet" href="{{ $version("css/{$name}.css") }}">
@endforeach
@foreach ($js as $name)
  <script src="{{ $version("js/{$name}.js") }}" defer></script>
@endforeach
