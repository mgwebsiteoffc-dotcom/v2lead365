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
            $canManage = in_array($currentUser->role, ['admin', 'manager']);

            $navItems = [
                ['route' => 'dashboard', 'icon' => 'dashboard', 'label' => 'Dashboard'],
                ['route' => 'leads.index', 'icon' => 'users', 'label' => 'Leads'],
                ['route' => 'pipeline.index', 'icon' => 'pipeline', 'label' => 'Pipeline'],
                ['route' => 'calls.index', 'icon' => 'phone', 'label' => 'Call Tracking'],
                ['route' => 'follow-ups.index', 'icon' => 'clock', 'label' => 'Follow-ups'],
            ];

            if ($canManage) {
                $navItems[] = ['route' => 'forms.index', 'icon' => 'form', 'label' => 'Lead Forms'];
                $navItems[] = ['route' => 'widgets.index', 'icon' => 'puzzle', 'label' => 'Widgets'];
                $navItems[] = ['route' => 'whatsapp-click-links.index', 'icon' => 'whatsapp', 'label' => 'Click-to-WhatsApp Ads'];
                $navItems[] = ['route' => 'utm-tracker.index', 'icon' => 'target', 'label' => 'UTM Tracker'];
                // Paid add-on: without access the link opens a "restricted" screen with the price and a request button
                $navItems[] = ['route' => 'whatsapp-ads.index', 'icon' => 'megaphone', 'label' => 'WhatsApp Campaigns', 'badge' => ($currentUser->organization && !$currentUser->organization->hasWhatsappAds()) ? 'Add-on' : null];
                $navItems[] = ['route' => 'automations.index', 'icon' => 'bolt', 'label' => 'Automations'];
            }

            $bottomItems = [
                ['route' => 'settings.index', 'icon' => 'settings', 'label' => 'Settings'],
                ['route' => 'support.index', 'icon' => 'message', 'label' => 'Support'],
            ];

            if ($canManage) {
                $bottomItems[] = ['route' => 'wallet.index', 'icon' => 'wallet', 'label' => 'Wallet'];
                $bottomItems[] = ['route' => 'api-tokens.index', 'icon' => 'plug', 'label' => 'Integrations', 'also' => ['meta.*', 'capi.*', 'stage-events.*', 'google-ads.*', 'google-conversions.*', 'portal.*', 'whatify.*', 'aisensy.*', 'whatsapp-business.*']];
            }
        @endphp

        <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 mb-2">Main</div>

        @foreach($navItems as $item)
            <a href="{{ Route::has($item['route']) ? route($item['route']) : '#' }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors
                      {{ request()->routeIs($item['route'] . '*')
                         ? 'bg-blue-50 text-blue-700'
                         : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
                <x-icon :name="$item['icon']" class="w-5 h-5" />
                {{ $item['label'] }}
                @if (!empty($item['badge']))
                    <span class="ml-auto rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-700 ring-1 ring-inset ring-amber-200">{{ $item['badge'] }}</span>
                @endif
            </a>
        @endforeach

        <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 mb-2 mt-6">Settings</div>

        @foreach($bottomItems as $item)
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