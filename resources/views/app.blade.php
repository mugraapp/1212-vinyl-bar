<!DOCTYPE html>
<html lang="mk">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="1212 Vinyl Bar · Плочи, DJ школа, кафе, коктели и деликатеси. Секој ден од 12 до 20 часот.">
        <meta name="theme-color" content="#120d0a">
        <meta property="og:site_name" content="1212 Vinyl Bar">
        <meta property="og:image" content="{{ asset('images/og.jpg') }}">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        @if (request()->is('admin', 'admin/*', 'login'))
            {{-- The admin installs as a home-screen app so phones can get notifications. --}}
            <link rel="manifest" href="/manifest.webmanifest">
            <link rel="apple-touch-icon" href="/images/apple-touch-icon.png">
            <meta name="apple-mobile-web-app-capable" content="yes">
            <meta name="mobile-web-app-capable" content="yes">
            <meta name="apple-mobile-web-app-title" content="1212">
            <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        @endif
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @inertiaHead
    </head>
    <body class="antialiased">
        @inertia
    </body>
</html>
