@props(['title' => 'Welcome', 'noindex' => false])

@php
    $pageTitle = isset($title) ? trim((string) $title) : 'Welcome';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }} - Lead365 CRM</title>
    @if($noindex)
        <meta name="robots" content="noindex, nofollow">
    @endif

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="app-shell min-h-screen bg-slate-100 font-sans antialiased text-gray-800">
    <main class="flex min-h-screen items-center justify-center px-4 py-8 sm:py-10">
        <div class="w-full max-w-5xl">
            {{ $slot }}
        </div>
    </main>

    @stack('scripts')
</body>
</html>
