<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title', $siteName)</title>
        <link rel="icon" href="{{ asset('images/brand/favicon.png') }}">
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-canvas text-navy antialiased">
        @yield('content')
        <x-error-popup />
        <x-confirm-popup />
    </body>
</html>
