<!-- Mobile Overlay -->
<div x-show="sidebarOpen" x-transition:enter="transition-opacity ease-linear duration-300"
     x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
     x-transition:leave="transition-opacity ease-linear duration-300"
     x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
     class="fixed inset-0 bg-gray-900/50 z-40 lg:hidden" @click="sidebarOpen = false">
</div>

<!-- Sidebar -->
<aside class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-gray-200 transform transition-transform duration-300 ease-in-out lg:translate-x-0"
       :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">

    <!-- Logo -->
    <div class="flex items-center gap-2 px-6 py-4 border-b border-gray-100">
        <div class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center">
            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
            </svg>
        </div>
        <span class="text-lg font-bold text-gray-800">Lead365</span>

        <!-- Close button (mobile) -->
        <button @click="sidebarOpen = false" class="ml-auto lg:hidden text-gray-400 hover:text-gray-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Navigation -->
    <nav class="px-4 py-4 space-y-1 overflow-y-auto h-[calc(100vh-8rem)]">
        @php
            $currentUser = auth()->user();

            // Sidebar is driven by the module catalog: only live modules the member can access appear.
            $navGroups = [];
            foreach (config('leadflow.modules', []) as $key => $module) {
                if (!is_array($module) || ($module['status'] ?? 'live') !== 'live' || empty($module['nav']) || !$currentUser->canAccessModule((string) $key)) {
                    continue;
                }
                $navGroups[$module['group'] ?? 'operations'][] = [
                    'route' => $module['nav'][0],
                    'icon' => (string) ($module['icon'] ?? 'grid'),
                    'label' => (string) $module['nav'][1],
                    'also' => $key === 'integrations' ? ['meta.*', 'capi.*', 'stage-events.*', 'google-ads.*', 'google-conversions.*', 'portal.*', 'whatify.*', 'aisensy.*'] : [],
                    'addon' => $key === 'whatsapp-ads' && !$currentUser->organization?->hasWhatsappAds(),
                ];
            }
            $groupLabels = ['sales' => 'Sales', 'operations' => 'Work', 'hr' => 'Team & HR'];

            $bottomItems = [
                ['route' => 'settings.index', 'icon' => 'settings', 'label' => 'Settings', 'also' => ['settings.*']],
                ['route' => 'support.index', 'icon' => 'message', 'label' => 'Support', 'also' => []],
            ];
            if ($currentUser->isManager()) {
                $bottomItems[] = ['route' => 'wallet.index', 'icon' => 'wallet', 'label' => 'Wallet', 'also' => []];
            }
        @endphp

        <a href="{{ route('dashboard') }}"
           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors
                  {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
            <x-icon name="dashboard" class="w-5 h-5" />
            Dashboard
        </a>

        @foreach ($groupLabels as $group => $heading)
            @if (!empty($navGroups[$group]))
                <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 mb-2 mt-6">{{ $heading }}</div>

                @foreach ($navGroups[$group] as $item)
                    <a href="{{ Route::has($item['route']) ? route($item['route']) : '#' }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors
                              {{ (request()->routeIs($item['route'] . '*') || request()->routeIs(...($item['also'] ?? [])))
                                 ? 'bg-blue-50 text-blue-700'
                                 : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
                        <x-icon :name="$item['icon']" class="w-5 h-5" />
                        {{ $item['label'] }}
                        @if (!empty($item['addon']))
                            <span class="ml-auto rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-700 ring-1 ring-inset ring-amber-200">Add-on</span>
                        @endif
                    </a>
                @endforeach
            @endif
        @endforeach

        <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 mb-2 mt-6">Settings</div>

        @foreach ($bottomItems as $item)
            <a href="{{ Route::has($item['route']) ? route($item['route']) : '#' }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors
                      {{ (request()->routeIs($item['route'] . '*') || request()->routeIs(...($item['also'] ?? [])))
                         ? 'bg-blue-50 text-blue-700'
                         : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
                <x-icon :name="$item['icon']" class="w-5 h-5" />
                {{ $item['label'] }}
            </a>
        @endforeach
    </nav>

    <!-- Organization Info -->
    <div class="absolute bottom-0 left-0 right-0 border-t border-gray-100 p-4 bg-white">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center text-blue-600 font-semibold text-sm">
                {{ isset($currentOrganization) ? strtoupper(substr($currentOrganization->name, 0, 1)) : 'O' }}
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-700 truncate">
                    {{ isset($currentOrganization) ? $currentOrganization->name : 'Organization' }}
                </p>
                <p class="text-xs text-gray-400 capitalize">
                    {{ isset($currentOrganization) ? $currentOrganization->plan : 'free' }} plan
                </p>
            </div>
        </div>
    </div>
</aside>