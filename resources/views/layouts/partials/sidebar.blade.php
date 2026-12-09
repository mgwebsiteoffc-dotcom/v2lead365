{{-- Left menu: app launcher on top, then only the pages of the module you are in. --}}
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

        // Every module, grouped by area, for the app launcher.
        $menuGroups = [];
        $menuGroupOf = [];
        foreach ((array) config('leadflow.menu_groups', []) as $groupId => $group) {
            $items = [];
            foreach ((array) ($group['modules'] ?? []) as $key) {
                $module = config("leadflow.modules.{$key}");
                if (!is_array($module) || ($module['status'] ?? 'live') !== 'live' || empty($module['nav']) || !$currentUser->canAccessModule((string) $key)) {
                    continue;
                }
                $items[] = [
                    'key' => (string) $key,
                    'route' => $module['nav'][0],
                    'icon' => (string) ($module['icon'] ?? 'grid'),
                    'label' => (string) $module['nav'][1],
                ];
                $menuGroupOf[(string) $key] = (string) $groupId;
            }
            if ($items) {
                $menuGroups[] = ['id' => (string) $groupId, 'label' => (string) $group['label'], 'items' => $items];
            }
        }

        // Which module is open? Match its landing route, its route prefix, or its extra routes.
        $currentModule = null;
        foreach ((array) config('leadflow.modules', []) as $key => $module) {
            if (!is_array($module) || empty($module['nav'])) {
                continue;
            }
            $navRoute = (string) $module['nav'][0];
            $prefix = explode('.', $navRoute)[0];
            $also = $key === 'integrations' ? ['meta.*', 'capi.*', 'stage-events.*', 'google-ads.*', 'google-conversions.*', 'portal.*', 'whatify.*', 'aisensy.*'] : [];
            if (request()->routeIs($navRoute) || request()->routeIs($prefix . '.*') || ($also && request()->routeIs(...$also))) {
                $currentModule = ['key' => (string) $key, 'label' => (string) $module['nav'][1], 'icon' => (string) ($module['icon'] ?? 'grid'), 'route' => $navRoute];
                break;
            }
        }

        // The pages inside the open module (or just its landing page when it has only one).
        $moduleMenu = [];
        if ($currentModule) {
            foreach ((array) config('leadflow.module_menus.' . $currentModule['key'], []) as $item) {
                if (!Route::has($item['route'])) {
                    continue;
                }
                if (!empty($item['roles']) && !in_array((string) $currentUser->role, (array) $item['roles'], true)) {
                    continue;
                }
                $moduleMenu[] = $item;
            }
            if ($moduleMenu === []) {
                $moduleMenu[] = ['route' => $currentModule['route'], 'label' => 'Overview', 'icon' => $currentModule['icon']];
            }
        }

        $tones = [
            'sales' => 'bg-indigo-50 text-indigo-600',
            'messaging' => 'bg-emerald-50 text-emerald-600',
            'work' => 'bg-amber-50 text-amber-600',
            'capture' => 'bg-rose-50 text-rose-600',
            'hr' => 'bg-violet-50 text-violet-600',
        ];
        $moduleTone = $tones[$menuGroupOf[$currentModule['key'] ?? ''] ?? ''] ?? 'bg-sky-50 text-sky-600';

        $bottomItems = [
            ['route' => 'settings.index', 'icon' => 'settings', 'label' => 'Settings', 'also' => ['settings.*']],
            ['route' => 'support.index', 'icon' => 'message', 'label' => 'Support', 'also' => []],
        ];
        if ($currentUser->isManager()) {
            $bottomItems[] = ['route' => 'wallet.index', 'icon' => 'wallet', 'label' => 'Wallet', 'also' => []];
        }
    @endphp

    <!-- Logo + app launcher -->
    <div class="flex h-16 shrink-0 items-center gap-2 border-b border-gray-100 px-4">
        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-600">
            <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
            </svg>
        </div>
        <span class="text-lg font-bold text-gray-800">Lead365</span>

        <div class="relative ml-auto" x-data="{ open: false }">
            <button type="button" @click="open = !open" title="Switch module"
                    class="flex h-8 w-8 items-center justify-center rounded-lg text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-800">
                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                    <circle cx="5" cy="5" r="2"/><circle cx="12" cy="5" r="2"/><circle cx="19" cy="5" r="2"/>
                    <circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/>
                    <circle cx="5" cy="19" r="2"/><circle cx="12" cy="19" r="2"/><circle cx="19" cy="19" r="2"/>
                </svg>
            </button>

            {{-- App launcher: every module in one popover --}}
            <div x-show="open" @click.away="open = false" x-transition
                 class="absolute right-0 top-10 z-50 max-h-[70vh] w-60 overflow-y-auto rounded-xl border border-gray-100 bg-white p-2 shadow-lg">
                <p class="px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">All modules</p>
                @foreach ($menuGroups as $group)
                    <p class="px-2 pb-1 pt-2 text-[10px] font-semibold uppercase tracking-wider text-gray-300">{{ $group['label'] }}</p>
                    <div class="grid grid-cols-1 gap-0.5">
                        @foreach ($group['items'] as $item)
                            <a href="{{ route($item['route']) }}" class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                <x-icon :name="$item['icon']" class="h-3.5 w-3.5 text-gray-400" />
                                <span class="truncate">{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Close button (mobile) -->
        <button @click="sidebarOpen = false" class="text-gray-400 hover:text-gray-600 lg:hidden">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 overflow-y-auto px-3 py-3">
        {{-- Back to every module --}}
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-semibold text-gray-700 transition-colors hover:bg-gray-50">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gray-100 text-gray-600">
                <x-icon name="grid" class="h-4 w-4" />
            </span>
            All modules
        </a>

        @if ($currentModule)
            {{-- The module you are inside --}}
            <div class="mb-2 mt-4 flex items-center gap-3 px-2">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $moduleTone }}">
                    <x-icon :name="$currentModule['icon']" class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Module</p>
                    <p class="truncate text-sm font-bold text-gray-800">{{ $currentModule['label'] }}</p>
                </div>
            </div>

            <div class="space-y-0.5">
                @foreach ($moduleMenu as $item)
                    @php $itemActive = request()->routeIs($item['route'] . '*'); @endphp
                    <a href="{{ route($item['route']) }}"
                       class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition-colors
                              {{ $itemActive ? 'bg-blue-600 font-semibold text-white' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                        <x-icon :name="$item['icon']" class="h-4 w-4 shrink-0 {{ $itemActive ? 'text-white' : 'text-gray-400' }}" />
                        <span class="truncate">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        @endif

        <div class="mt-5 border-t border-gray-100 pt-3">
            @foreach ($bottomItems as $item)
                @php $bottomActive = request()->routeIs($item['route'] . '*') || request()->routeIs(...($item['also'] ?? [])); @endphp
                <a href="{{ Route::has($item['route']) ? route($item['route']) : '#' }}"
                   class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition-colors
                          {{ $bottomActive ? 'bg-blue-50 font-semibold text-blue-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
                    <x-icon :name="$item['icon']" class="h-4 w-4 shrink-0 {{ $bottomActive ? 'text-blue-600' : 'text-gray-400' }}" />
                    {{ $item['label'] }}
                </a>
            @endforeach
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
