@php
    // Installable-app (PWA) support is offered to org users only - not to a
    // super admin who is impersonating an organization.
    $pwaEligible = auth()->check()
        && in_array(auth()->user()->role, ['admin', 'manager', 'agent'], true)
        && ! session('impersonating_from');
@endphp
@php
    // Everything searchable in the command palette (Ctrl+K).
    $commandItems = [['route' => 'dashboard', 'label' => 'Home', 'icon' => 'grid', 'group' => 'Home', 'search' => 'home all modules']];
    foreach ((array) config('leadflow.menu_groups', []) as $group) {
        foreach ((array) ($group['modules'] ?? []) as $key) {
            $module = config("leadflow.modules.{$key}");
            if (!is_array($module) || ($module['status'] ?? 'live') !== 'live' || empty($module['nav']) || !auth()->user()->canAccessModule((string) $key)) {
                continue;
            }
            $commandItems[] = [
                'route' => (string) $module['nav'][0],
                'label' => (string) $module['nav'][1],
                'icon' => (string) ($module['icon'] ?? 'grid'),
                'group' => (string) $group['label'],
                'search' => strtolower($group['label'] . ' ' . $module['nav'][1]),
            ];
        }
    }

    $commandItems[] = ['route' => 'help-center.index', 'label' => 'Help center', 'icon' => 'life-buoy', 'group' => 'Help', 'search' => 'help center guide how to use support ticket faq'];

    // Wallets are not modules, so they are added to the palette explicitly for the roles that can top up.
    if (auth()->user()->isManager()) {
        $commandItems[] = ['route' => 'ai-wallet.index', 'label' => 'AI Wallet', 'icon' => 'sparkles', 'group' => 'Billing', 'search' => 'ai wallet credits balance top up recharge'];
        $commandItems[] = ['route' => 'wallet.index', 'label' => 'WhatsApp Wallet', 'icon' => 'wallet', 'group' => 'Billing', 'search' => 'whatsapp wallet balance top up recharge messages'];
    }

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
<body class="app-shell sidebar-pre-init font-sans antialiased bg-gray-50 text-gray-800" x-data="{ sidebarOpen: false }" x-init="$el.classList.remove('sidebar-pre-init')">

    <div class="min-h-screen flex">
        <!-- Sidebar -->
        @include('layouts.partials.sidebar')

        <!-- Main Content -->
        <div class="flex-1 min-w-0 flex flex-col min-h-screen lg:ml-72">
            <!-- Top Navbar -->
            @include('layouts.partials.navbar')

            <!-- Page Content -->
            <main class="flex-1 min-w-0 p-4 sm:p-6 xl:p-8">
                @if($pwaEligible)
                    @include('layouts.partials.pwa-install')
                @endif

                <!-- Flash Messages -->
                @if(session('success'))
                    <div class="alert alert-success" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)">
                        <x-icon name="check-circle" class="h-4 w-4 text-green-600" />
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-error" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 8000)">
                        <x-icon name="x-circle" class="h-4 w-4 text-red-600" />
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if(session('warning'))
                    <div class="alert alert-warning">
                        <x-icon name="alert-triangle" class="h-4 w-4 text-amber-600" />
                        <span>{{ session('warning') }}</span>
                    </div>
                @endif

                @if(session('info'))
                    <div class="alert alert-info">
                        <x-icon name="info" class="h-4 w-4 text-blue-600" />
                        <span>{{ session('info') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-error">
                        <x-icon name="x-circle" class="h-4 w-4 text-red-600" />
                        <div>
                            @foreach($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Command palette: search every module and page (Ctrl+K) --}}
    {{-- Closed on every page show: browser back/forward cache can restore this page with the palette still open. --}}
    <div x-data="{ open: false, q: '' }"
         @command-palette-open.window="open = true; q = ''; $nextTick(() => $refs.search.focus())"
         @keydown.ctrl.k.window.prevent="open = true; q = ''; $nextTick(() => $refs.search.focus())"
         @keydown.meta.k.window.prevent="open = true; q = ''; $nextTick(() => $refs.search.focus())"
         @keydown.escape.window="open = false"
         @pageshow.window="open = false"
         @beforeunload.window="open = false">
        <div x-show="open" x-cloak style="display: none" x-transition.opacity class="fixed inset-0 z-[60] bg-gray-900/40" @click="open = false"></div>
        <div x-show="open" x-cloak style="display: none" x-transition
             class="fixed left-1/2 top-24 z-[70] w-[92vw] max-w-lg -translate-x-1/2 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl">
            <div class="flex items-center gap-2 border-b border-gray-100 px-4 py-3">
                <x-icon name="search" class="h-4 w-4 text-gray-400" />
                <input x-ref="search" x-model="q" type="text" placeholder="Search modules and pages..."
                       class="w-full bg-transparent text-sm text-gray-800 outline-none placeholder:text-gray-400">
                <kbd class="rounded border border-gray-200 bg-gray-50 px-1.5 py-0.5 text-[10px] font-semibold text-gray-400">ESC</kbd>
            </div>
            <div class="max-h-80 overflow-y-auto p-2">
                @foreach ($commandItems as $item)
                    <a href="{{ route($item['route']) }}" data-search="{{ $item['search'] }}" @click="open = false"
                       x-show="!q || $el.dataset.search.toLowerCase().includes(q.toLowerCase())"
                       class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                        <x-icon :name="$item['icon']" class="h-4 w-4 text-gray-400" />
                        <span class="truncate">{{ $item['label'] }}</span>
                        <span class="ml-auto text-[11px] text-gray-400">{{ $item['group'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    @include('layouts.partials.help-button')

    @stack('scripts')
</body>
</html>
