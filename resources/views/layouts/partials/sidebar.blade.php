{{-- Left menu: "All modules" on top, then only the pages of the module you are in. --}}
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

    @php
        $currentUser = auth()->user();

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
                $currentModule = ['key' => (string) $key, 'label' => (string) $module['nav'][1], 'icon' => (string) ($module['icon'] ?? 'grid')];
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
                $moduleMenu[] = ['route' => (string) config('leadflow.modules.' . $currentModule['key'] . '.nav.0'), 'label' => 'Overview', 'icon' => $currentModule['icon']];
            }
        }

        $bottomItems = [
            ['route' => 'settings.index', 'icon' => 'settings', 'label' => 'Settings', 'also' => ['settings.*']],
            ['route' => 'support.index', 'icon' => 'message', 'label' => 'Support', 'also' => []],
        ];
        if ($currentUser->isManager()) {
            $bottomItems[] = ['route' => 'wallet.index', 'icon' => 'wallet', 'label' => 'Wallet', 'also' => []];
        }
    @endphp

    <!-- Navigation -->
    <nav class="flex-1 overflow-y-auto px-3 py-3">
        {{-- Always here: back to every module --}}
        <a href="{{ route('dashboard') }}"
           class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition-colors
                  {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">
            <span class="flex h-9 w-9 items-center justify-center rounded-xl {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600' }}">
                <x-icon name="grid" class="h-5 w-5" />
            </span>
            <span class="text-sm font-semibold">All modules</span>
        </a>

        @if ($currentModule)
            {{-- The module you are inside --}}
            <div class="mb-2 mt-5 flex items-center gap-3 px-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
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
                              {{ $itemActive ? 'bg-blue-50 font-semibold text-blue-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
                        <x-icon :name="$item['icon']" class="h-4 w-4 shrink-0 {{ $itemActive ? 'text-blue-600' : 'text-gray-400' }}" />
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
