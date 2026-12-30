<!DOCTYPE html>
<html lang="en" class="h-full bg-gray-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') - {{ config('app.name') }}</title>
    {{-- Compiled Tailwind (same design tokens as the app); the site's CSP blocks CDN scripts. --}}
    @vite('resources/css/app.css')
</head>
<body class="app-shell h-full">
<div class="flex min-h-full flex-col justify-center py-12 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <div class="text-center">
            <span class="inline-flex items-center gap-2 text-3xl font-bold text-emerald-600">
                <x-icon name="whatsapp" class="h-8 w-8" /> Whatify
            </span>
        </div>
        <h2 class="mt-6 text-center text-2xl font-bold text-gray-900">@yield('heading')</h2>
        <p class="mt-2 text-center text-sm text-gray-600">@yield('subheading')</p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white py-8 px-4 shadow sm:rounded-lg sm:px-10">
            @if($errors->any())
                <div class="mb-4 rounded-md bg-red-50 p-4">
                    <ul class="list-disc list-inside text-sm text-red-700">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </div>
</div>
</body>
</html>