<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title inertia>{{ config('app.name', 'AnatoLab') }}</title>

    {{-- The two faces every page renders above the fold: Inter (UI, body text)
         and Fraunces (headings). Without a preload the browser discovers them
         only after app.css has downloaded and parsed. Spectral (long-form prose)
         is left to be discovered normally. `crossorigin` is required: fonts are
         always fetched in CORS mode, and a preload without it is fetched twice. --}}
    <link rel="preload" href="{{ Vite::asset('resources/fonts/inter-latin-var.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ Vite::asset('resources/fonts/fraunces-latin-var.woff2') }}" as="font" type="font/woff2" crossorigin>

    @vite(['resources/css/app.css', 'resources/js/app.ts'])
    @inertiaHead
</head>
<body class="min-h-screen antialiased">
    @inertia
</body>
</html>
