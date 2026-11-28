<!DOCTYPE html>
<html lang="mk">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="1212 Vinyl Bar · Кафе, коктели, плочи и DJ школа. Секој ден од 12 до 20 часот.">
        <meta name="theme-color" content="#120d0a">
        <meta property="og:site_name" content="1212 Vinyl Bar">
        <meta property="og:image" content="{{ asset('images/og.jpg') }}">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @inertiaHead
    </head>
    <body class="antialiased">
        @inertia
    </body>
</html>
