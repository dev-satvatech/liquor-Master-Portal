<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ config('app.name') }} is coming soon.">
    <title>Coming soon · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}?v={{ filemtime(public_path('css/fonts.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/frontend.css') }}?v={{ filemtime(public_path('css/frontend.css')) }}">
</head>
<body>
    <main class="soon">
        <img class="soon__logo" src="{{ asset(config('portal.logo')) }}" alt="">
        <h1 class="soon__title">Coming soon</h1>
        <p class="soon__text">The {{ config('app.name') }} website is on its way. Please check back later.</p>
    </main>

    <footer class="footer">© {{ now()->year }} {{ config('app.name') }}</footer>
</body>
</html>
