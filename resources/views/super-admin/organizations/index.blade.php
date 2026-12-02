<x-super-admin-layout>
    <x-slot:title>Organizations</x-slot:title>

    @php
        $planBadge = fn (string $plan) => match ($plan) {
            'business' => 'bg-orange-900/50 text-orange-300 ring-orange-700/40',
            'pro' => 'bg-purple-900/50 text-purple-300 ring-purple-700/40',
            'starter' => 'bg-blue-900/50 text-blue-300 ring-blue-700/40',
            default => 'bg-gray-700 text-gray-300 ring-gray-600/40',
        };
        $addonBadge = function ($org) {
            if ($org->hasWhatsappAds()) {
                return $org->addonEnabled('whatsapp_ads')
                    ? ['Active add-on', 'bg-emerald-900/50 text-emerald-300 ring-emerald-700/40']
                    : ['In plan', 'bg-emerald-900/50 text-emerald-300 ring-emerald-700/40'];
            }
            if ($org->addonRequestedAt('whatsapp_ads')) {
                return ['Requested', 'bg-amber-900/50 text-amber-300 ring-amber-700/40'];
            }

            return ['Not enabled', 'bg-gray-700/60 text-gray-400 ring-gray-600/40'];
        };
    @endphp

    {{-- Page header --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-white">Organizations</h2>
            <p class="mt-1 text-sm text-gray-400">Every workspace on Lead365 — plan, add-ons, usage and team.</p>
        </div>
        <a href="{{ route('super.organizations.create') }}" class="inline-flex items-center justify-center gap-2 self-start rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-500 sm:self-auto">
            <x-icon name="plus" class="h-4 w-4" /> New Organization
        </a>
    </div>

    {{-- Summary tiles --}}
    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([
            ['building', 'Total organizations', $stats['total'], 'text-blue-300 bg-blue-900/40'],
            ['shield-check', 'Active', $stats['active'], 'text-emerald-300 bg-emerald-900/40'],
            ['star', 'On a paid plan', $stats['paid'], 'text-purple-300 bg-purple-900/40'],
            ['megaphone', 'WhatsApp Ads add-on', $stats['whatsapp_ads'], 'text-amber-300 bg-amber-900/40'],
        ] as [$tileIcon, $tileLabel, $tileValue, $tileTone])
            <div class="flex items-center gap-4 rounded-xl border border-gray-700 bg-gray-800 p-4">
                <span class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-lg {{ $tileTone }}">
                    <x-icon :name="$tileIcon" class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-2xl font-bold leading-none text-white">{{ number_format($tileValue) }}</p>
                    <p class="mt-1.5 truncate text-xs text-gray-400">{{ $tileLabel }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Pending add-on requests --}}
    @if ($pendingRequests->isNotEmpty())
        <div class="mb-6 rounded-xl border border-amber-700/50 bg-amber-900/10">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-800/40 px-5 py-3">
                <div class="flex items-center gap-2">
                    <x-icon name="bell" class="h-4 w-4 text-amber-300" />
                    <h3 class="text-sm font-semibold text-amber-200">Add-on requests waiting for action</h3>
                    <span class="rounded-full bg-amber-700/40 px-2 py-0.5 text-xs font-semibold text-amber-100">{{ $stats['pending_requests'] }}</span>
                </div>
                <p class="text-xs text-amber-300/80">Enable from the organization page once payment is confirmed.</p>
            </div>
            <ul class="divide-y divide-amber-800/30">
                @foreach ($pendingRequests as $org)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-lg bg-amber-800/40 text-amber-200">
                                <x-icon name="megaphone" class="h-4 w-4" />
                            </span>
                            <div class="min-w-0">
                                <a href="{{ route('super.organizations.show', $org) }}#addons" class="block truncate text-sm font-semibold text-white hover:text-blue-300">{{ $org->name }}</a>
                                <p class="text-xs text-gray-400">
                                    WhatsApp Ads · ₹{{ number_format((float) config('leadflow.addons.whatsapp_ads.price', 1999)) }}/month
                                    · requested {{ \Illuminate\Support\Carbon::parse($org->addonRequestedAt('whatsapp_ads'))->diffForHumans() }}
                                </p>
                            </div>
                        </div>
                        <a href="{{ route('super.organizations.show', $org) }}#addons" class="inline-flex items-center gap-1.5 rounded-lg bg-amber-600/80 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-600">
                            Review <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Filters --}}
    <div class="mb-6 rounded-xl border border-gray-700 bg-gray-800 p-4">
        <form method="GET" action="{{ route('super.organizations.index') }}" class="flex flex-wrap items-center gap-3">
            <div class="relative min-w-[220px] flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500" />
                <input type="text" name="search" value="{{ request('search') }}"
                       class="w-full rounded-xl border border-gray-600 bg-gray-700 py-2 pl-9 pr-3 text-sm text-white placeholder-gray-500 focus:border-blue-500 focus:outline-none"
                       placeholder="Search org name, email, phone or city">
            </div>
            <select name="plan" class="rounded-xl border border-gray-600 bg-gray-700 px-3 py-2 text-sm text-gray-300 focus:border-blue-500 focus:outline-none">
                <option value="">All Plans</option>
                @foreach (\App\Models\SubscriptionPlan::orderBy('sort_order')->pluck('name', 'plan_key') as $plan => $planName)
                    <option value="{{ $plan }}" {{ request('plan') === $plan ? 'selected' : '' }}>{{ $planName }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-xl border border-gray-600 bg-gray-700 px-3 py-2 text-sm text-gray-300 focus:border-blue-500 focus:outline-none">
                <option value="">All Status</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
            <select name="addon" class="rounded-xl border border-gray-600 bg-gray-700 px-3 py-2 text-sm text-gray-300 focus:border-blue-500 focus:outline-none">
                <option value="">WhatsApp Ads: any</option>
                <option value="whatsapp_ads" {{ request('addon') === 'whatsapp_ads' ? 'selected' : '' }}>WhatsApp Ads enabled</option>
                <option value="requested" {{ request('addon') === 'requested' ? 'selected' : '' }}>Add-on requested (pending)</option>
            </select>
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-500">
                <x-icon name="filter" class="h-4 w-4" /> Apply
            </button>
            @if (request('search') || request('plan') || request('status') || request('addon'))
                <a href="{{ route('super.organizations.index') }}" class="text-xs font-medium text-gray-400 hover:text-gray-200">Clear filters</a>
            @endif
        </form>
    </div>

    {{-- Table --}}
    <div class="overflow-hidden rounded-xl border border-gray-700 bg-gray-800">
        <div class="flex items-center justify-between border-b border-gray-700 px-5 py-3">
            <div class="flex items-center gap-2">
                <x-icon name="table" class="h-4 w-4 text-gray-500" />
                <h3 class="text-sm font-semibold text-white">All organizations</h3>
                <span class="rounded-full bg-gray-700 px-2 py-0.5 text-xs text-gray-300">{{ $organizations->total() }}</span>
            </div>
            <span class="text-xs text-gray-500">Plan and add-on changes are logged</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-gray-700 bg-gray-900/20">
                    <tr class="text-left text-xs uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-3 font-medium">Organization</th>
                        <th class="px-4 py-3 font-medium">Plan</th>
                        <th class="px-4 py-3 font-medium">WhatsApp Ads</th>
                        <th class="px-4 py-3 font-medium">Leads</th>
                        <th class="px-4 py-3 font-medium">Users</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium">Created</th>
                        <th class="px-5 py-3 text-right font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/50">
                    @forelse ($organizations as $org)
                        @php
                            [$addonText, $addonTone] = $addonBadge($org);
                            $initials = collect(preg_split('/\s+/', trim((string) $org->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                        @endphp
                        <tr class="transition hover:bg-gray-700/30">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-blue-600 to-purple-600 text-xs font-bold text-white">{{ $initials ?: '?' }}</span>
                                    <a href="{{ route('super.organizations.show', $org) }}" class="min-w-0 hover:text-blue-300">
                                        <p class="truncate font-medium text-gray-100">{{ $org->name }}</p>
                                        <p class="truncate text-xs text-gray-500">{{ $org->industry }} · {{ $org->city ?: '—' }}</p>
                                    </a>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $planBadge((string) $org->plan) }}">{{ ucfirst($org->plan) }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $addonTone }}">
                                    <x-icon name="megaphone" class="h-3 w-3" /> {{ $addonText }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-300">{{ number_format($org->leads_count) }}</td>
                            <td class="px-4 py-3 text-gray-300">{{ $org->users_count }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1.5 text-xs {{ $org->is_active ? 'text-emerald-300' : 'text-red-300' }}">
                                    <span class="h-2 w-2 rounded-full {{ $org->is_active ? 'bg-emerald-400' : 'bg-red-500' }}"></span>
                                    {{ $org->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ $org->created_at->format('d M Y') }}</td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('super.organizations.show', $org) }}" title="View"
                                       class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-gray-400 hover:bg-gray-700 hover:text-blue-300">
                                        <x-icon name="eye" class="h-4 w-4" />
                                    </a>
                                    <form method="POST" action="{{ route('super.organizations.impersonate', $org) }}">
                                        @csrf
                                        <button type="submit" title="Login as this organization's admin"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-gray-400 hover:bg-gray-700 hover:text-yellow-300">
                                            <x-icon name="log-in" class="h-4 w-4" />
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('super.organizations.toggle', $org) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" title="{{ $org->is_active ? 'Deactivate' : 'Activate' }}"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg {{ $org->is_active ? 'text-gray-400 hover:bg-red-900/40 hover:text-red-300' : 'text-gray-400 hover:bg-emerald-900/40 hover:text-emerald-300' }}">
                                            <x-icon name="power" class="h-4 w-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-14 text-center">
                                <x-icon name="building" class="mx-auto h-8 w-8 text-gray-600" />
                                <p class="mt-2 text-sm text-gray-500">No organizations match these filters.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($organizations->hasPages())
            <div class="border-t border-gray-700 px-5 py-3">{{ $organizations->links() }}</div>
        @endif
    </div>
</x-super-admin-layout>
