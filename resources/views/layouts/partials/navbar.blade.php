@if(session('impersonating_from'))
    <div class="bg-yellow-500 text-yellow-900 text-sm py-2 px-4 flex items-center justify-between">
        <span><x-icon name="users" class="h-4 w-4 inline" /> You are impersonating this organization. <strong>Be careful with changes.</strong></span>
        <a href="{{ route('super.stop-impersonate') }}" class="font-bold underline hover:text-yellow-800">
            ← Return to Admin Panel
        </a>
    </div>
@endif
<header class="bg-white border-b border-gray-200 sticky top-0 z-30">
    <div class="flex items-center justify-between gap-4 px-4 sm:px-6 xl:px-8 h-14">
        <!-- Left: Hamburger + Title (min-w-0 so a long module name truncates instead of pushing the actions) -->
        <div class="flex min-w-0 items-center gap-3">
            <button @click="sidebarOpen = !sidebarOpen" class="lg:hidden text-gray-500 hover:text-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
            <span class="truncate text-base font-semibold tracking-tight text-gray-800">
                {{ $navTitle ?? ($title ?? 'Lead365') }}
            </span>
        </div>

        <!-- Right: Actions (never shrink: stable position on every page) -->
        <div class="flex shrink-0 items-center gap-3">
            <!-- Global search (Ctrl+K) -->
            <button type="button" @click="$dispatch('command-palette-open')"
                    class="hidden items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm text-gray-400 transition-colors hover:border-gray-300 hover:text-gray-600 md:inline-flex">
                <x-icon name="search" class="h-4 w-4" />
                <span>Search</span>
                <kbd class="rounded border border-gray-200 bg-gray-50 px-1.5 py-0.5 text-[10px] font-semibold text-gray-400" x-text="/Mac|iPhone|iPad/.test(navigator.platform) ? '⌘ K' : 'Ctrl K'">Ctrl K</kbd>
            </button>

            <!-- Quick actions -->
            @php
                $quickActions = [];
                $quick = [
                    ['leads.create', 'Add lead', 'users', 'leads', []],
                    ['tasks.create', 'Add task', 'check-circle', 'tasks', []],
                    ['meetings.create', 'Schedule meeting', 'clock', 'meetings', []],
                    ['forms.create', 'Create form', 'form', 'forms', ['admin', 'manager']],
                    ['leads.import', 'Import leads', 'upload', 'leads', ['admin', 'manager']],
                ];
                foreach ($quick as [$qRoute, $qLabel, $qIcon, $qModule, $qRoles]) {
                    if (Route::has($qRoute) && auth()->user()->canAccessModule($qModule) && (!$qRoles || in_array(auth()->user()->role, $qRoles, true))) {
                        $quickActions[] = ['route' => $qRoute, 'label' => $qLabel, 'icon' => $qIcon];
                    }
                }
            @endphp
            @if ($quickActions)
                <div x-data="{ open: false }" class="relative shrink-0" @click.away="open = false" @keydown.escape.window="open = false" @pageshow.window="open = false">
                    <button type="button" @click="open = !open" aria-haspopup="menu" :aria-expanded="open ? 'true' : 'false'"
                            class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg bg-blue-600 px-3 py-1.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
                        <x-icon name="plus" class="h-4 w-4" />
                        <span class="hidden sm:inline">Quick add</span>
                    </button>
                    <div x-show="open" x-cloak style="display: none" x-transition
                         role="menu" class="absolute right-0 z-50 mt-2 w-56 origin-top-right rounded-xl border border-gray-200 bg-white py-1 shadow-lg">
                        <p class="px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">Quick add</p>
                        @foreach ($quickActions as $qa)
                            <a href="{{ route($qa['route']) }}" class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                <x-icon :name="$qa['icon']" class="h-4 w-4 text-gray-400" />
                                {{ $qa['label'] }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <a href="{{ route('help-center.index') }}" title="Help center" aria-label="Help center" class="text-gray-500 transition-colors hover:text-gray-700">
                <x-icon name="life-buoy" class="h-5 w-5" />
            </a>

            <!-- Notifications -->
            <div x-data="{ open: false }" class="relative shrink-0" @click.away="open = false" @keydown.escape.window="open = false" @pageshow.window="open = false">
                <button type="button" @click="open = !open" aria-label="Notifications" :aria-expanded="open ? 'true' : 'false'" class="relative text-gray-500 hover:text-gray-700">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    @php $unreadCount = auth()->user()->unreadNotifications()->count(); @endphp
                    @if($unreadCount > 0)
                        <span class="absolute -top-1 -right-1 w-4 h-4 bg-red-500 rounded-full text-white text-[10px] flex items-center justify-center">
                            {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                        </span>
                    @endif
                </button>

                <div x-show="open" x-cloak style="display: none" x-transition
                     class="absolute right-0 z-50 mt-2 w-80 origin-top-right rounded-xl border border-gray-200 bg-white shadow-lg max-h-96 overflow-y-auto">
                    <div class="p-3 border-b border-gray-100 flex items-center justify-between">
                        <h4 class="font-semibold text-gray-800 text-sm">Notifications</h4>
                        @if($unreadCount > 0)
                            <form method="POST" action="{{ route('notifications.mark-read') }}">
                                @csrf
                                <button class="text-xs text-blue-600 hover:underline">Mark all read</button>
                            </form>
                        @endif
                    </div>

                    @php $notifications = auth()->user()->notifications()->take(20)->get(); @endphp

                    @forelse($notifications as $notification)
                        @php
                            $notifUrl = '#';
                            if (isset($notification->data['lead_id'])) {
                                $notifUrl = route('leads.show', $notification->data['lead_id']);
                            } elseif (isset($notification->data['ticket_id'])) {
                                $notifUrl = route('support.show', $notification->data['ticket_id']);
                            }
                        @endphp
                        <a href="{{ $notifUrl }}"
                           class="block px-3 py-2.5 hover:bg-gray-50 border-b border-gray-50 {{ $notification->read_at ? '' : 'bg-blue-50' }}">
                            <div class="flex items-start gap-2">
                                <span class="text-lg"><x-icon :name="\Illuminate\Support\Str::isAscii($notification->data['source_icon'] ?: 'bell') ? $notification->data['source_icon'] ?? 'bell' : 'bell'" class="h-5 w-5" /></span>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm text-gray-800 truncate">{{ $notification->data['message'] ?? 'New notification' }}</p>
                                    <p class="text-xs text-gray-400 mt-0.5">{{ $notification->created_at->diffForHumans() }}</p>
                                </div>
                                @if(!$notification->read_at)
                                    <span class="w-2 h-2 bg-blue-500 rounded-full flex-shrink-0 mt-1.5"></span>
                                @endif
                            </div>
                        </a>
                    @empty
                        <div class="p-6 text-center text-gray-400 text-sm">
                            <p>No notifications yet</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- User Dropdown -->
            <div x-data="{ open: false }" class="relative shrink-0" @click.away="open = false" @keydown.escape.window="open = false" @pageshow.window="open = false">
                <button type="button" @click="open = !open" aria-haspopup="menu" :aria-expanded="open ? 'true' : 'false'" class="flex items-center gap-2 text-sm">
                    <img src="{{ auth()->user()->avatar_url ?? '' }}"
                         alt="{{ auth()->user()->name ?? '' }}"
                         class="w-8 h-8 rounded-full object-cover border-2 border-gray-200">
                    <span class="hidden md:inline text-gray-700 font-medium">
                        {{ auth()->user()->name ?? 'User' }}
                    </span>
                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>

                <div x-show="open" x-cloak style="display: none"
                     x-transition:enter="transition ease-out duration-100"
                     x-transition:enter-start="transform opacity-0 scale-95"
                     x-transition:enter-end="transform opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-75"
                     x-transition:leave-start="transform opacity-100 scale-100"
                     x-transition:leave-end="transform opacity-0 scale-95"
                     class="absolute right-0 z-50 mt-2 w-48 origin-top-right rounded-xl border border-gray-200 bg-white py-1 shadow-lg">
                    <a href="{{ route('settings.index') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Settings</a>
                    @if($pwaEligible ?? false)
                        <button type="button" x-cloak x-show="$store.pwa.canInstall"
                                @click="open = false; $store.pwa.install()"
                                class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                            Install app
                        </button>
                    @endif
                    <hr class="my-1">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                            Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>