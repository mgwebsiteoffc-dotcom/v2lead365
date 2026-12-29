@php
    $pageTitle = isset($title) ? trim((string) $title) : 'Welcome';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="ld-auth-root">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }} - Lead365 CRM</title>
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="manifest" href="/site.webmanifest">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/css/marketing.css', 'resources/js/marketing.js'])
    @stack('styles')
</head>
<body class="app-shell ld-auth-body font-sans antialiased bg-slate-50 text-gray-800">

    @include('website.partials.navbar')

    <main class="pt-16 min-h-screen flex items-center justify-center px-4 py-16">
        <div class="w-full max-w-md">
            {{ $slot }}
        </div>
    </main>

    @include('website.partials.footer')

    @stack('scripts')
</body>
</html>
