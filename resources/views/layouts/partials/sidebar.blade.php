{{-- Left menu: every module as an icon tile (icon above its name), grouped by area. --}}
<!-- Mobile Overlay -->
<div x-show="sidebarOpen" x-transition:enter="transition-opacity ease-linear duration-300"
     x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
     x-transition:leave="transition-opacity ease-linear duration-300"
     x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
     class="fixed inset-0 bg-gray-900/50 z-40 lg:hidden" @click="sidebarOpen = false">
</div>

<!-- Sidebar -->
<aside class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-gray-200 bg-white transform transition-transform duration-300 ease-in-out lg:translate-x-0"
       :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">

    <!-- Logo -->
    <div class="flex h-16 shrink-0 items-center gap-2.5 border-b border-gray-100 px-4">
        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-600">
            <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
            </svg>
        </div>
        <span class="text-lg font-bold text-gray-800">Lead365</span>

        <!-- Close button (mobile) -->
        <button @click="sidebarOpen = false" class="ml-auto text-gray-400 hover:text-gray-600 lg:hidden">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav flex-1 overflow-y-auto px-3 py-3">
        @php
            $currentUser = auth()->user();

            // Only live modules this member can access appear, grouped by config('leadflow.menu_groups').
            $menuGroups = [];
            foreach ((array) config('leadflow.menu_groups', []) as $group) {
                $items = [];
                foreach ($group['modules'] ?? [] as $key) {
                    $module = config("leadflow.modules.{$key}");
                    if (!is_array($module) || ($module['status'] ?? 'live') !== 'live' || empty($module['nav']) || !$currentUser->canAccessModule((string) $key)) {
                        continue;
                    }
                    $items[] = [
                        'route' => $module['nav'][0],
                        'icon' => (string) ($module['icon'] ?? 'grid'),
                        'label' => (string) $module['nav'][1],
                        'also' => $key === 'integrations' ? ['meta.*', 'capi.*', 'stage-events.*', 'google-ads.*', 'google-conversions.*', 'portal.*', 'whatify.*', 'aisensy.*'] : [],
                        'addon' => $key === 'whatsapp-ads' && !$currentUser->organization?->hasWhatsappAds(),
                    ];
                }
                if ($items) {
                    $menuGroups[] = ['label' => (string) $group['label'], 'items' => $items];
                }
            }
            $itemActive = fn (array $item): bool => request()->routeIs($item['route'] . '*') || request()->routeIs(...($item['also'] ?? []));

            $bottomItems = [
                ['route' => 'settings.index', 'icon' => 'settings', 'label' => 'Settings', 'also' => ['settings.*']],
                ['route' => 'support.index', 'icon' => 'message', 'label' => 'Support', 'also' => []],
            ];
            if ($currentUser->isManager()) {
                $bottomItems[] = ['route' => 'wallet.index', 'icon' => 'wallet', 'label' => 'Wallet', 'also' => []];
            }
        @endphp

        {{-- Dashboard: the one full-width tile at the top --}}
        <a href="{{ route('dashboard') }}"
           class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition-colors
                  {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">
            <span class="flex h-9 w-9 items-center justify-center rounded-xl {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600' }}">
                <x-icon name="dashboard" class="h-5 w-5" />
            </span>
            <span class="text-sm font-semibold">Dashboard</span>
        </a>

        @foreach ($menuGroups as $group)
            <p class="mb-1.5 mt-4 px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">{{ $group['label'] }}</p>
            <div class="grid grid-cols-2 gap-1">
                @foreach ($group['items'] as $item)
                    @php $active = $itemActive($item); @endphp
                    <a href="{{ Route::has($item['route']) ? route($item['route']) : '#' }}"
                       class="group flex flex-col items-center rounded-xl px-1.5 py-2 text-center transition-colors
                              {{ $active ? 'bg-blue-50' : 'hover:bg-gray-50' }}">
                        <span class="relative flex h-9 w-9 items-center justify-center rounded-xl transition-colors
                              {{ $active ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600 group-hover:bg-gray-200 group-hover:text-gray-800' }}">
                            <x-icon :name="$item['icon']" class="h-5 w-5" />
                            @if (!empty($item['addon']))
                                <span class="absolute -right-0.5 -top-0.5 h-2 w-2 rounded-full bg-amber-400 ring-2 ring-white" title="Paid add-on"></span>
                            @endif
                        </span>
                        <span class="mt-1.5 block min-h-[28px] text-[11px] font-medium leading-tight
                              {{ $active ? 'text-blue-700' : 'text-gray-600 group-hover:text-gray-900' }}">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        @endforeach

        <div class="mt-4 border-t border-gray-100 pt-3">
            <div class="grid grid-cols-2 gap-1">
                @foreach ($bottomItems as $item)
                    @php $bottomActive = request()->routeIs($item['route'] . '*') || request()->routeIs(...($item['also'] ?? [])); @endphp
                    <a href="{{ Route::has($item['route']) ? route($item['route']) : '#' }}"
                       class="group flex flex-col items-center rounded-xl px-1.5 py-2 text-center transition-colors
                              {{ $bottomActive ? 'bg-blue-50' : 'hover:bg-gray-50' }}">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl transition-colors
                              {{ $bottomActive ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600 group-hover:bg-gray-200 group-hover:text-gray-800' }}">
                            <x-icon :name="$item['icon']" class="h-5 w-5" />
                        </span>
                        <span class="mt-1.5 block min-h-[28px] text-[11px] font-medium leading-tight
                              {{ $bottomActive ? 'text-blue-700' : 'text-gray-600 group-hover:text-gray-900' }}">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </nav>

    <!-- Organization Info -->
    <div class="shrink-0 border-t border-gray-100 bg-white p-3">
        <div class="flex items-center gap-2.5">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-100 text-sm font-semibold text-blue-600">
                {{ isset($currentOrganization) ? strtoupper(substr($currentOrganization->name, 0, 1)) : 'O' }}
            </div>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-gray-700">
                    {{ isset($currentOrganization) ? $currentOrganization->name : 'Organization' }}
                </p>
                <p class="text-xs capitalize text-gray-400">
                    {{ isset($currentOrganization) ? $currentOrganization->plan : 'free' }} plan
                </p>
            </div>
        </div>
    </div>
</aside>
