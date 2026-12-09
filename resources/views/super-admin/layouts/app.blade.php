<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} — Lead365 Admin</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-gray-900 text-gray-100" x-data="{ sidebarOpen: false }">

<div class="min-h-screen flex">
    <!-- Sidebar -->
    <aside class="fixed inset-y-0 left-0 z-50 w-64 bg-gray-800 border-r border-gray-700 transform transition-transform lg:translate-x-0"
           :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
        <div class="flex items-center gap-2 px-6 py-4 border-b border-gray-700">
            <div class="w-8 h-8 bg-red-600 rounded-lg flex items-center justify-center">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
            </div>
            <span class="text-lg font-bold text-white">Lead365</span>
            <span class="text-xs bg-red-600 text-white px-1.5 py-0.5 rounded ml-1">ADMIN</span>
        </div>

        <nav class="px-4 py-4 space-y-1 overflow-y-auto">
            @php
                $items = [
                    ['route' => 'super.dashboard', 'icon' => 'dashboard', 'label' => 'Dashboard'],
                    ['route' => 'super.organizations.index', 'icon' => 'building', 'label' => 'Organizations'],
                    ['route' => 'super.modules.index', 'icon' => 'sliders', 'label' => 'Modules'],
                    ['route' => 'super.support.index', 'icon' => 'inbox', 'label' => 'Support Tickets'],
                    ['route' => 'super.announcements.index', 'icon' => 'megaphone', 'label' => 'Announcements'],
                    ['route' => 'super.logs.index', 'icon' => 'database', 'label' => 'System Logs'],
                ];
            @endphp

            @foreach($items as $item)
                <a href="{{ route($item['route']) }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors
                          {{ request()->routeIs($item['route'] . '*')
                             ? 'bg-gray-700 text-white'
                             : 'text-gray-400 hover:bg-gray-700/50 hover:text-white' }}">
                    <x-icon :name="$item['icon']" class="w-5 h-5" />
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="absolute bottom-0 left-0 right-0 border-t border-gray-700 p-4">
            <div class="flex items-center gap-3">
                <img src="{{ $superAdmin->avatar_url }}" class="w-8 h-8 rounded-full" alt="">
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-200 truncate">{{ $superAdmin->name }}</p>
                    <p class="text-xs text-gray-500">{{ ucfirst($superAdmin->role) }}</p>
                </div>
                <form method="POST" action="{{ route('super.logout') }}">
                    @csrf
                    <button class="text-gray-500 hover:text-red-400" title="Logout"><x-icon name="arrow-right" class="h-4 w-4" /></button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Content -->
    <div class="flex-1 lg:ml-64">
        <!-- Top bar -->
        <header class="bg-gray-800 border-b border-gray-700 sticky top-0 z-30 px-6 py-3 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <button @click="sidebarOpen = !sidebarOpen" class="lg:hidden text-gray-400">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <h1 class="text-lg font-semibold text-white">{{ $title ?? 'Dashboard' }}</h1>
            </div>
            <div class="text-xs text-gray-500">
                {{ now()->format('d M Y, h:i A') }} IST
            </div>
        </header>

        <main class="p-6">
            @if(session('success'))
                <div class="mb-4 p-4 bg-green-900/30 border border-green-800 rounded-lg text-green-300 text-sm">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="mb-4 p-4 bg-red-900/30 border border-red-800 rounded-lg text-red-300 text-sm">
                    @foreach($errors->all() as $error) <p>{{ $error }}</p> @endforeach
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>
</div>

@stack('scripts')
</body>
</html>