{{-- Module-wise left navigation (Zoho Creator style): workspace card on top, then a
     collapsible tree — one branch per module, each branch opens to its features. --}}
<!-- Mobile Overlay -->
<div x-show="sidebarOpen" x-cloak style="display: none" x-transition:enter="transition-opacity ease-linear duration-300"
     x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
     x-transition:leave="transition-opacity ease-linear duration-300"
     x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
     class="fixed inset-0 bg-gray-900/50 z-40 lg:hidden" @click="sidebarOpen = false">
</div>

<!-- Sidebar -->
<aside id="app-sidebar" class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col border-r border-gray-200 bg-white transform transition-transform duration-300 ease-in-out lg:translate-x-0"
       :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">

    @php
        $currentUser = auth()->user();

        // Every live module the member can open, keyed by module key.
        $accessible = [];
        foreach ((array) config('leadflow.modules', []) as $key => $module) {
            if (!is_array($module) || ($module['status'] ?? 'live') !== 'live' || empty($module['nav']) || !$currentUser->canAccessModule((string) $key)) {
                continue;
            }
            $accessible[(string) $key] = [
                'key' => (string) $key,
                'route' => (string) $module['nav'][0],
                'icon' => (string) ($module['icon'] ?? 'grid'),
                'label' => (string) $module['nav'][1],
                'except' => [],
            ];
        }
        // The Leads entry must not light up while the rep is on the Hot leads queue.
        if (isset($accessible['leads'])) {
            $accessible['leads']['except'] = ['leads.hot*'];
        }

        // Day-to-day pages from config('leadflow.quick_nav'). Custom pages (arrays) are
        // pinned to the top of their module's branch; module keys are ordinary entries.
        $pins = [];
        foreach ((array) config('leadflow.quick_nav', []) as $item) {
            if (!is_array($item) || empty($item['route']) || !Route::has($item['route'])) {
                continue;
            }
            if (!empty($item['module']) && !isset($accessible[$item['module']])) {
                continue;
            }
            $pins[] = [
                'key' => (string) ($item['key'] ?? $item['route']),
                'route' => (string) $item['route'],
                'icon' => (string) ($item['icon'] ?? 'grid'),
                'label' => (string) $item['label'],
                'match' => (array) ($item['match'] ?? []),
                'except' => [],
                'module' => (string) ($item['module'] ?? ''),
            ];
        }

        // Module tree: one branch per menu group, its features inside.
        $groupTone = ['sales' => 'text-blue-600', 'messaging' => 'text-emerald-600', 'work' => 'text-violet-600', 'capture' => 'text-amber-600', 'hr' => 'text-rose-600'];
        $tree = [];
        $placed = [];
        foreach ((array) config('leadflow.menu_groups', []) as $groupId => $group) {
            $keys = (array) ($group['modules'] ?? []);
            $features = [];
            foreach ($pins as $pin) {
                if ($pin['module'] !== '' && in_array($pin['module'], $keys, true)) {
                    $features[] = $pin;
                }
            }
            foreach ($keys as $key) {
                if (isset($accessible[$key])) {
                    $features[] = $accessible[$key];
                    $placed[$key] = true;
                }
            }
            if ($features) {
                $tree[] = [
                    'id' => (string) $groupId,
                    'label' => (string) $group['label'],
                    'description' => (string) ($group['description'] ?? ''),
                    'icon' => (string) ($group['icon'] ?? 'grid'),
                    'tone' => (string) ($groupTone[$groupId] ?? 'text-gray-600'),
                    'features' => $features,
                ];
            }
        }
        // Anything not listed in a group still needs a home.
        $rest = array_values(array_diff_key($accessible, $placed));
        foreach ($pins as $pin) {
            if ($pin['module'] === '' || !isset($accessible[$pin['module']])) {
                $rest = array_merge([$pin], $rest);
            }
        }
        if ($rest) {
            $tree[] = ['id' => 'more', 'label' => 'More tools', 'description' => '', 'icon' => 'grid', 'tone' => 'text-gray-600', 'features' => $rest];
        }

        $isActive = function (array $item): bool {
            foreach ($item['except'] ?? [] as $pattern) {
                if (request()->routeIs($pattern)) {
                    return false;
                }
            }
            if (!empty($item['match'])) {
                return request()->routeIs(...$item['match']);
            }
            $also = $item['key'] === 'integrations' ? ['meta.*', 'capi.*', 'stage-events.*', 'google-ads.*', 'google-conversions.*', 'portal.*', 'whatify.*', 'aisensy.*'] : [];

            return request()->routeIs($item['route'])
                || request()->routeIs(explode('.', $item['route'])[0] . '.*')
                || ($also && request()->routeIs(...$also));
        };
        $groupOpen = function (array $group) use ($isActive): bool {
            foreach ($group['features'] as $feature) {
                if ($isActive($feature)) {
                    return true;
                }
            }

            return false;
        };

        $bottomItems = [
            ['route' => 'settings.index', 'icon' => 'settings', 'label' => 'Settings', 'also' => ['settings.*']],
            ['route' => 'help-center.index', 'icon' => 'life-buoy', 'label' => 'Help center', 'also' => ['help-center.*', 'support.*']],
        ];
        if ($currentUser->isAdmin()) {
            $bottomItems[] = ['route' => 'dashboard', 'icon' => 'sliders', 'label' => 'Manage modules', 'params' => ['manage' => 1]];
        }
        if ($currentUser->isAdmin() || $currentUser->isManager()) {
            $bottomItems[] = ['route' => 'marketplace.index', 'icon' => 'package', 'label' => 'Add-ons marketplace', 'also' => []];
        }
        if ($currentUser->isManager()) {
            $bottomItems[] = ['route' => 'ai-wallet.index', 'icon' => 'sparkles', 'label' => 'AI wallet', 'also' => ['ai-wallet.*']];
            $bottomItems[] = ['route' => 'wallet.index', 'icon' => 'wallet', 'label' => 'WhatsApp wallet', 'also' => ['wallet.*']];
        }
    @endphp

    {{-- Workspace card --}}
    <div class="relative shrink-0 p-3" x-data="{ open: false }" @click.away="open = false">
        <button type="button" @click="open = !open"
                class="flex w-full flex-col items-center gap-3 rounded-2xl bg-gradient-to-br from-blue-600 via-blue-600 to-blue-500 px-4 pb-5 pt-5 text-center shadow-sm transition-shadow hover:shadow-md">
            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-white shadow-sm">
                <svg class="h-7 w-7 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
            </span>
            <span class="min-w-0 w-full">
                <span class="block truncate text-[15px] font-bold text-white">{{ $currentOrganization->name ?? 'Lead365' }}</span>
                <span class="block truncate text-[11px] font-medium capitalize tracking-wide text-blue-100">{{ $currentOrganization->plan ?? 'free' }} plan · switch</span>
            </span>
        </button>

        <div x-show="open" x-transition x-cloak style="display: none"
             class="absolute left-3 right-3 top-full z-50 mt-1 rounded-xl border border-gray-100 bg-white py-1 shadow-lg">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                <x-icon name="grid" class="h-4 w-4 text-gray-400" /> Home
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

    {{-- Module tree --}}
    <nav class="flex-1 overflow-y-auto px-4 pb-4 pt-2">
        {{-- Home: the only direct entry, drawn like a tree node --}}
        @php $homeActive = request()->routeIs('dashboard'); @endphp
        <a href="{{ route('dashboard') }}" title="Home"
           class="group flex w-full items-center gap-3 rounded-xl py-1.5 pl-4 pr-2 text-left transition-colors">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white shadow-sm ring-1 ring-gray-100 transition-colors {{ $homeActive ? 'bg-blue-600 ring-blue-600' : 'group-hover:ring-gray-200' }}">
                <x-icon name="grid" class="h-5 w-5 {{ $homeActive ? 'text-white' : 'text-gray-500' }}" />
            </span>
            <span class="truncate text-[13.5px] font-medium {{ $homeActive ? 'font-semibold text-blue-700' : 'text-gray-800' }}">Home</span>
        </a>

        <div class="relative mt-2">
            {{-- Dashed spine down the tree --}}
            <span class="pointer-events-none absolute bottom-6 left-[7px] top-3 border-l border-dashed border-gray-300" aria-hidden="true"></span>

            @foreach ($tree as $group)
                @php $open = $groupOpen($group); @endphp
                <div class="relative" x-data="{ open: {{ $open ? 'true' : 'false' }} }">
                    {{-- Branch header: expander on the spine, circular icon, label --}}
                    <button type="button" @click="open = !open" title="{{ $group['description'] }}"
                            class="group relative flex w-full items-center gap-3 rounded-xl py-1.5 pl-4 pr-2 text-left transition-colors">
                        <span class="absolute left-0 top-1/2 flex h-4 w-4 -translate-y-1/2 items-center justify-center bg-white text-gray-400 transition-transform duration-200 group-hover:text-gray-600 {{ $open ? 'text-blue-600' : '' }}"
                              :class="open ? 'rotate-0' : '-rotate-90'">
                            <x-icon name="play" class="h-3 w-3" />
                        </span>
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white shadow-sm ring-1 ring-gray-100 transition-shadow group-hover:shadow-md">
                                <x-icon :name="$group['icon']" class="h-5 w-5 {{ $group['tone'] }}" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[13.5px] font-medium text-gray-800">{{ $group['label'] }}</span>
                        </span>
                    </button>

                    {{-- Branch features --}}
                    <div x-show="open" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="ml-[60px] mr-1 border-l border-dashed border-gray-200 pl-3 pr-1 pb-2 pt-0.5">
                        <div class="space-y-0.5">
                            @foreach ($group['features'] as $feature)
                                @php $featureActive = $isActive($feature); @endphp
                                <a href="{{ route($feature['route']) }}"
                                   class="flex items-center gap-2.5 rounded-lg px-2 py-1.5 text-[13px] transition-colors
                                          {{ $featureActive ? 'bg-blue-50 font-semibold text-blue-700' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                                    <x-icon :name="$feature['icon']" class="h-4 w-4 shrink-0 {{ $featureActive ? 'text-blue-600' : 'text-gray-400' }}" />
                                    <span class="truncate">{{ $feature['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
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

        {{-- Add-ons sold in the marketplace that lock a module: show the entry locked, link to buy --}}
        @php
            $lockedAddons = [];
            foreach (\App\Support\AddonCatalog::all() as $key => $addon) {
                $module = $addon['gates_module'] ?? null;
                if ($module === null || $currentOrganization->hasAddon($key)) {
                    continue;
                }
                $moduleConfig = config("leadflow.modules.{$module}");
                if (!is_array($moduleConfig) || ($moduleConfig['status'] ?? 'live') !== 'live' || empty($moduleConfig['nav'])) {
                    continue;
                }
                $lockedAddons[] = [
                    'key' => $key,
                    'label' => (string) ($addon['label'] ?? $key),
                    'moduleLabel' => (string) $moduleConfig['nav'][1],
                    'icon' => (string) ($addon['icon'] ?? 'lock'),
                    'price' => '₹' . number_format((float) ($addon['price'] ?? 0)) . '/' . ($addon['period'] ?? 'month'),
                ];
            }
        @endphp
        @foreach ($lockedAddons as $locked)
            <a href="{{ route('marketplace.index') }}#{{ $locked['key'] }}" title="{{ $locked['label'] }} add-on · {{ $locked['price'] }} — buy to unlock"
               class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-gray-400 transition-colors hover:bg-amber-50 hover:text-amber-700">
                <x-icon :name="$locked['icon']" class="h-4 w-4 shrink-0" />
                <span class="truncate">{{ $locked['moduleLabel'] }}</span>
                <x-icon name="lock" class="ml-auto h-3.5 w-3.5 shrink-0" />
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
