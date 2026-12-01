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