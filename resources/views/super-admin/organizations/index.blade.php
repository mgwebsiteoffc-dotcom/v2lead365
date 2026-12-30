<x-super-admin-layout>
    <x-slot:title>Organizations</x-slot:title>

    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl font-bold text-white">Organizations</h2>
            <p class="text-sm text-gray-400 mt-1">Workspaces on Lead365 — plan, add-ons, usage and team.</p>
        </div>
        <a href="{{ route('super.organizations.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-medium">
            <x-icon name="plus" class="w-4 h-4" /> New Organization
        </a>
    </div>

    {{-- Add-on requests waiting for the team --}}
    @if ($pendingRequests->isNotEmpty())
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 bg-amber-900/20 border border-amber-700/50 rounded-xl px-4 py-3 text-sm">
            <p class="flex items-center gap-2 text-amber-200">
                <x-icon name="bell" class="w-4 h-4" />
                <strong>{{ $pendingRequests->count() }}</strong> organization{{ $pendingRequests->count() > 1 ? 's' : '' }} asked for an add-on and are waiting for it to be switched on.
            </p>
            <a href="{{ route('super.organizations.index', ['addon' => 'requested']) }}" class="inline-flex items-center gap-1 font-medium text-amber-300 hover:text-white">
                Show requests <x-icon name="arrow-right" class="w-3.5 h-3.5" />
            </a>
        </div>
    @endif

    {{-- Filters --}}
    <form method="GET" action="{{ route('super.organizations.index') }}" class="bg-gray-800 border border-gray-700 rounded-xl p-4 mb-6 flex flex-wrap items-center gap-3">
        <input type="text" name="search" value="{{ request('search') }}"
               class="flex-1 min-w-[200px] px-4 py-2 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400 text-sm"
               placeholder="Search by name, email, phone or city">
        <select name="plan" class="px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm">
            <option value="">All plans</option>
            @foreach (\App\Models\SubscriptionPlan::orderBy('sort_order')->pluck('name', 'plan_key') as $plan => $planName)
                <option value="{{ $plan }}" {{ request('plan') === $plan ? 'selected' : '' }}>{{ $planName }}</option>
            @endforeach
        </select>
        <select name="status" class="px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm">
            <option value="">Active and inactive</option>
            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active only</option>
            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive only</option>
        </select>
        <select name="addon" class="px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm">
            <option value="">Add-ons: all</option>
            <option value="requested" {{ request('addon') === 'requested' ? 'selected' : '' }}>Any add-on: requested, not enabled</option>
            @foreach(($addonCatalog ?? \App\Support\AddonCatalog::all()) as $key => $addon)
                <option value="{{ $key }}" {{ request('addon') === $key ? 'selected' : '' }}>{{ $addon['label'] ?? $key }}: enabled</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-medium">Filter</button>
        @if (request('search') || request('plan') || request('status') || request('addon'))
            <a href="{{ route('super.organizations.index') }}" class="text-sm text-gray-400 hover:text-gray-200">Clear</a>
        @endif
    </form>

    {{-- Table --}}
    <div class="bg-gray-800 border border-gray-700 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-gray-700">
                    <tr class="text-left text-gray-400">
                        <th class="py-3 px-4 font-medium">Organization</th>
                        <th class="py-3 px-4 font-medium">Plan</th>
                        <th class="py-3 px-4 font-medium">WhatsApp Ads</th>
                        <th class="py-3 px-4 font-medium">Leads</th>
                        <th class="py-3 px-4 font-medium">Users</th>
                        <th class="py-3 px-4 font-medium">Status</th>
                        <th class="py-3 px-4 text-right font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/50">
                    @forelse ($organizations as $org)
                        <tr class="hover:bg-gray-700/30">
                            <td class="py-3 px-4">
                                <a href="{{ route('super.organizations.show', $org) }}" class="hover:text-blue-400">
                                    <p class="font-medium text-gray-200">{{ $org->name }}</p>
                                    <p class="text-xs text-gray-500">{{ $org->industry }} • {{ $org->city ?: '—' }}</p>
                                </a>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 text-xs rounded-full font-medium {{ match ($org->plan) {
                                    'business' => 'bg-orange-900/50 text-orange-300',
                                    'pro' => 'bg-purple-900/50 text-purple-300',
                                    'starter' => 'bg-blue-900/50 text-blue-300',
                                    default => 'bg-gray-700 text-gray-400',
                                } }}">{{ ucfirst($org->plan) }}</span>
                            </td>
                            <td class="py-3 px-4 text-xs">
                                @php
                                    $activeAddons = collect(array_keys($addonCatalog ?? \App\Support\AddonCatalog::all()))->filter(fn ($key) => $org->hasAddon($key));
                                    $requestedAddons = collect(array_keys($addonCatalog ?? \App\Support\AddonCatalog::all()))->filter(fn ($key) => $org->addonRequestedAt($key) && !$org->hasAddon($key));
                                @endphp
                                @if ($activeAddons->isNotEmpty())
                                    <a href="{{ route('super.organizations.show', $org) }}#addons" class="inline-flex items-center gap-1.5 text-emerald-400 hover:text-emerald-300"><span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>{{ $activeAddons->map(fn ($key) => ($addonCatalog ?? \App\Support\AddonCatalog::all())[$key]['label'] ?? $key)->implode(', ') }}</a>
                                @elseif ($requestedAddons->isNotEmpty())
                                    <a href="{{ route('super.organizations.show', $org) }}#addons" class="inline-flex items-center gap-1.5 text-amber-400 hover:text-amber-300"><span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>Requested: {{ $requestedAddons->map(fn ($key) => ($addonCatalog ?? \App\Support\AddonCatalog::all())[$key]['label'] ?? $key)->implode(', ') }}</a>
                                @else
                                    <span class="text-gray-500">None</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-gray-300">{{ number_format($org->leads_count) }}</td>
                            <td class="py-3 px-4 text-gray-300">{{ $org->users_count }}</td>
                            <td class="py-3 px-4 text-xs {{ $org->is_active ? 'text-emerald-400' : 'text-red-400' }}">{{ $org->is_active ? 'Active' : 'Inactive' }}</td>
                            <td class="py-3 px-4">
                                <div class="flex items-center justify-end gap-3 text-xs">
                                    <a href="{{ route('super.organizations.show', $org) }}" class="text-blue-400 hover:text-blue-300">View</a>
                                    <form method="POST" action="{{ route('super.organizations.impersonate', $org) }}">
                                        @csrf
                                        <button type="submit" class="text-yellow-400 hover:text-yellow-300">Login as</button>
                                    </form>
                                    <form method="POST" action="{{ route('super.organizations.toggle', $org) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="{{ $org->is_active ? 'text-red-400 hover:text-red-300' : 'text-emerald-400 hover:text-emerald-300' }}">{{ $org->is_active ? 'Deactivate' : 'Activate' }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-gray-500">No organizations match these filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($organizations->hasPages())
            <div class="px-4 py-3 border-t border-gray-700">{{ $organizations->links() }}</div>
        @endif
    </div>
</x-super-admin-layout>
