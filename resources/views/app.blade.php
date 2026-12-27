<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0F4F3C">
        <title inertia>{{ config('app.name', 'Sheikh Abubakar Gumi University') }}</title>
        <link rel="icon" type="image/png" href="/images/logo.png">
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.jsx'])
        @inertiaHead
    </head>
    <body class="antialiased">
        @if (config('university.demo'))
            <p class="no-print bg-gold-100 px-3 py-1.5 text-center text-xs font-semibold text-gold-ink lg:hidden">Demonstration: sample names, programmes and fees</p>
        @endif
        @inertia
        @if (config('university.demo'))
            <p class="no-print pointer-events-none fixed right-3 bottom-3 z-40 hidden rounded-full border border-gold-400 bg-white/95 px-3 py-1 text-xs font-semibold text-gold-ink shadow-sm lg:block">Demonstration: sample names, programmes and fees</p>
        @endif
    </body>
</html>
