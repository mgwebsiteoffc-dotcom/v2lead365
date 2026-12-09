@php
    // Installable-app (PWA) support is offered to org users only - not to a
    // super admin who is impersonating an organization.
    $pwaEligible = auth()->check()
        && in_array(auth()->user()->role, ['admin', 'manager', 'agent'], true)
        && ! session('impersonating_from');
@endphp
@php
    // The dashboard is the all-modules screen, so it has no left menu.
    $launcher = request()->routeIs('dashboard');

    // The header shows the module you are inside (e.g. Lead Management); the page title stays in the page.
    $navTitle = $title ?? 'Lead365';
    foreach ((array) config('leadflow.menu_groups', []) as $group) {
        foreach ((array) ($group['modules'] ?? []) as $key) {
            $module = config("leadflow.modules.{$key}");
            if (!is_array($module) || empty($module['nav'])) {
                continue;
            }
            $route = (string) $module['nav'][0];
            $prefix = explode('.', $route)[0];
            $also = $key === 'integrations' ? ['meta.*', 'capi.*', 'stage-events.*', 'google-ads.*', 'google-conversions.*', 'portal.*', 'whatify.*', 'aisensy.*'] : [];
            if (request()->routeIs($route) || request()->routeIs($prefix . '.*') || ($also && request()->routeIs(...$also))) {
                $navTitle = (string) $group['label'];
                break 2;
            }
        }
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} - Lead365 CRM</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

    @if($pwaEligible)
        @include('layouts.partials.pwa-head')
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="font-sans antialiased bg-gray-50" x-data="{ sidebarOpen: false }">

    <div class="min-h-screen flex">
        {{-- The dashboard is the all-modules screen: no left menu there. --}}
        @unless($launcher)
            @include('layouts.partials.sidebar')
        @endunless

        <!-- Main Content -->
        <div class="flex-1 min-w-0 flex flex-col min-h-screen {{ $launcher ? '' : 'lg:ml-64' }}">
            <!-- Top Navbar -->
            @include('layouts.partials.navbar')

            <!-- Page Content -->
            <main class="flex-1 min-w-0 p-4 lg:p-6">
                @if($pwaEligible)
                    @include('layouts.partials.pwa-install')
                @endif

                <!-- Flash Messages -->
                @if(session('success'))
                    <div class="mb-4 p-4 bg-green-50 border border-green-200 rounded-lg text-green-700 text-sm"
                         x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm"
                         x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)">
                        {{ session('error') }}
                    </div>
                @endif

                @if(session('warning'))
                    <div class="mb-4 p-4 bg-amber-50 border border-amber-200 rounded-lg text-amber-800 text-sm">
                        {{ session('warning') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg text-sm">
                        <ul class="list-disc list-inside text-red-700">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
