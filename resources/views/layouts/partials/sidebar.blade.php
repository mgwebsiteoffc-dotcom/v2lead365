{{-- Enterprise left navigation: workspace, every module with its features, and the user at the bottom. --}}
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

    @php
        $currentUser = auth()->user();

        // Modules are groups of related features. Only the features this member can use appear.
        $modules = [];
        $activeGroup = null;
        foreach ((array) config('leadflow.menu_groups', []) as $groupId => $group) {
            $features = [];
            foreach ((array) ($group['modules'] ?? []) as $key) {
                $module = config("leadflow.modules.{$key}");
                if (!is_array($module) || ($module['status'] ?? 'live') !== 'live' || empty($module['nav']) || !$currentUser->canAccessModule((string) $key)) {
                    continue;
                }
                $features[] = [
                    'key' => (string) $key,
                    'route' => (string) $module['nav'][0],
                    'icon' => (string) ($module['icon'] ?? 'grid'),
                    'label' => (string) $module['nav'][1],
                ];
            }
            if ($features) {
                $modules[] = ['id' => (string) $groupId, 'label' => (string) $group['label'], 'icon' => (string) ($group['icon'] ?? 'grid'), 'features' => $features];
            }
        }

        // Which module is open? Any of its features can be the current page.
        foreach ($modules as $module) {
            foreach ($module['features'] as $feature) {
                $prefix = explode('.', $feature['route'])[0];
                $also = $feature['key'] === 'integrations' ? ['meta.*', 'capi.*', 'stage-events.*', 'google-ads.*', 'google-conversions.*', 'portal.*', 'whatify.*', 'aisensy.*'] : [];
                if (request()->routeIs($feature['route']) || request()->routeIs($prefix . '.*') || ($also && request()->routeIs(...$also))) {
                    $activeGroup = $module['id'];
                    break 2;
                }
            }
        }

        $bottomItems = [
            ['route' => 'settings.index', 'icon' => 'settings', 'label' => 'Settings', 'also' => ['settings.*']],
            ['route' => 'support.index', 'icon' => 'life-buoy', 'label' => 'Help & support', 'also' => []],
        ];
        if ($currentUser->isAdmin()) {
            $bottomItems[] = ['route' => 'dashboard', 'icon' => 'sliders', 'label' => 'Manage modules', 'params' => ['manage' => 1]];
        }
        if ($currentUser->isManager()) {
            $bottomItems[] = ['route' => 'wallet.index', 'icon' => 'wallet', 'label' => 'Wallet', 'also' => []];
        }
    @endphp

    <!-- Workspace -->
    <div class="relative shrink-0 border-b border-gray-100" x-data="{ open: false }" @click.away="open = false">
        <button type="button" @click="open = !open" class="flex h-16 w-full items-center gap-2.5 px-4 text-left">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-600">
                <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-bold text-gray-800">{{ $currentOrganization->name ?? 'Lead365' }}</p>
                <p class="truncate text-[11px] capitalize text-gray-400">{{ $currentOrganization->plan ?? 'free' }} plan</p>
            </div>
            <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-gray-400" />
        </button>

        <div x-show="open" x-transition
             class="absolute left-3 right-3 top-[60px] z-50 rounded-xl border border-gray-100 bg-white py-1 shadow-lg">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                <x-icon name="grid" class="h-4 w-4 text-gray-400" /> All modules
            </a>
            <a href="{{ route('settings.index') }}" class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                <x-icon name="settings" class="h-4 w-4 text-gray-400" /> Workspace settings
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-2.5 px-3 py-2 text-left text-sm text-red-600 hover:bg-red-50">
                    <x-icon name="log-in" class="h-4 w-4" /> Sign out
                </button>
            </form>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 overflow-y-auto px-2 py-3">
        <a href="{{ route('dashboard') }}"
           class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors
                  {{ request()->routeIs('dashboard') ? 'bg-blue-50 font-semibold text-blue-700' : 'text-gray-700 hover:bg-gray-100' }}">
            <x-icon name="grid" class="h-4 w-4 {{ request()->routeIs('dashboard') ? 'text-blue-600' : 'text-gray-400' }}" />
            Home
        </a>

        @foreach ($modules as $module)
            <div class="mt-3" x-data="{ open: {{ $activeGroup === $module['id'] ? 'true' : 'false' }} }">
                <button type="button" @click="open = !open"
                        class="flex w-full items-center gap-2 rounded-lg px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-gray-400 transition-colors hover:text-gray-700">
                    {{ $module['label'] }}
                    <span class="ml-auto transition-transform duration-200" :class="open ? 'rotate-180' : ''">
                        <x-icon name="chevron-down" class="h-3.5 w-3.5" />
                    </span>
                </button>

                <div x-show="open" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" class="mt-0.5 space-y-0.5">
                    @foreach ($module['features'] as $feature)
                        @php
                            $featureActive = request()->routeIs($feature['route']) || request()->routeIs(explode('.', $feature['route'])[0] . '.*');
                        @endphp
                        <a href="{{ route($feature['route']) }}"
                           class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition-colors
                                  {{ $featureActive ? 'bg-blue-50 font-semibold text-blue-700' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                            <x-icon :name="$feature['icon']" class="h-4 w-4 shrink-0 {{ $featureActive ? 'text-blue-600' : 'text-gray-400' }}" />
                            <span class="truncate">{{ $feature['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    <!-- Bottom links + user -->
    <div class="shrink-0 border-t border-gray-100 p-2">
        @foreach ($bottomItems as $item)
            @php $bottomActive = request()->routeIs($item['route'] . '*') || request()->routeIs(...($item['also'] ?? [])); @endphp
            <a href="{{ Route::has($item['route']) ? route($item['route'], $item['params'] ?? []) : '#' }}"
               class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition-colors
                      {{ $bottomActive ? 'bg-blue-50 font-semibold text-blue-700' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                <x-icon :name="$item['icon']" class="h-4 w-4 shrink-0 {{ $bottomActive ? 'text-blue-600' : 'text-gray-400' }}" />
                {{ $item['label'] }}
            </a>
        @endforeach

        <div class="mt-2 flex items-center gap-2.5 rounded-xl bg-gray-50 px-3 py-2.5">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-100 text-sm font-semibold text-blue-600">
                {{ strtoupper(substr($currentUser->name ?? 'U', 0, 1)) }}
            </div>
            <div class="min-w-0 flex-1">
                <p class="truncate text-xs font-semibold text-gray-800">{{ $currentUser->name }}</p>
                <p class="truncate text-[11px] capitalize text-gray-400">{{ $currentUser->role }}</p>
            </div>
        </div>
    </div>
</aside>
