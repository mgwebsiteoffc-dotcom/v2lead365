<!-- Mobile Overlay -->
<div x-show="sidebarOpen" x-cloak class="fixed inset-0 bg-black/50 z-40 lg:hidden" @click="sidebarOpen = false"></div>

<aside id="app-sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-gray-800 border-r border-gray-700 transform transition-transform lg:translate-x-0"
       :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
    <div class="flex items-center gap-2 px-6 py-4 border-b border-gray-700">
        <div class="w-8 h-8 bg-red-600 rounded-lg flex items-center justify-center">
            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
            </svg>
        </div>
        <span class="text-lg font-bold text-white">Lead365</span>
        <span class="text-xs bg-red-600 text-white px-1.5 py-0.5 rounded ml-1">ADMIN</span>

        <button @click="sidebarOpen = false" class="ml-auto lg:hidden text-gray-400">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <nav class="px-4 py-4 space-y-1 overflow-y-auto h-[calc(100vh-8rem)]">
        @php
           $items = [
    ['route' => 'super.dashboard', 'icon' => 'chart', 'label' => 'Dashboard'],
    ['route' => 'super.organizations.index', 'icon' => 'building', 'label' => 'Organizations'],
    ['route' => 'super.plans.index', 'icon' => 'package', 'label' => 'Plans'],
    ['route' => 'super.addons.index', 'icon' => 'grid', 'label' => 'Add-ons'],
    ['route' => 'super.industries.index', 'icon' => 'layers', 'label' => 'Industries & fields'],
    ['route' => 'super.invoices.index', 'icon' => 'file-text', 'label' => 'Invoices'],
    ['route' => 'super.signup-automations.index', 'icon' => 'phone', 'label' => 'Signup WhatsApp'],
    ['route' => 'super.whatsapp-automation.index', 'icon' => 'wallet', 'label' => 'WhatsApp & Wallets'],
    ['route' => 'super.platform-settings.index', 'icon' => 'settings', 'label' => 'Platform settings'],
    ['route' => 'super.website-stories.index', 'icon' => 'star', 'label' => 'Clients & stories'],
    ['route' => 'super.blog.index', 'icon' => 'edit', 'label' => 'Blog'],
    ['route' => 'super.support.index', 'icon' => 'ticket', 'label' => 'Support'],
    ['route' => 'super.announcements.index', 'icon' => 'megaphone', 'label' => 'Announcements'],
    ['route' => 'super.logs.index', 'icon' => 'file-text', 'label' => 'Logs'],
];
        @endphp

        @foreach($items as $item)
            <a href="{{ route($item['route']) }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors
                      {{ request()->routeIs($item['route'] . '*')
                         ? 'bg-gray-700 text-white'
                         : 'text-gray-400 hover:bg-gray-700/50 hover:text-white' }}">
                <x-icon :name="$item['icon']" class="h-5 w-5" />
                {{ $item['label'] }}
            </a>
        @endforeach
    </nav>

    <div class="absolute bottom-0 left-0 right-0 border-t border-gray-700 p-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('super.profile.edit') }}" class="flex items-center gap-3 flex-1 min-w-0" title="My profile">
                <img src="{{ $superAdmin->avatar_url }}" class="w-8 h-8 rounded-full" alt="">
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-200 truncate">{{ $superAdmin->name }}</p>
                    <p class="text-xs text-gray-500">{{ ucfirst($superAdmin->role) }}</p>
                </div>
            </a>
            <form method="POST" action="{{ route('super.logout') }}">
                @csrf
                <button class="text-gray-500 hover:text-red-400" title="Logout"><x-icon name="arrow-right" class="h-4 w-4" /></button>
            </form>
        </div>
    </div>
</aside>