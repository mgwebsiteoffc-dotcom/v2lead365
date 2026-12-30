<x-super-admin-layout>
    <x-slot:title>Plans</x-slot:title>

    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-xl font-bold text-white"><x-icon name="package" class="h-4 w-4 inline" /> Plans</h2>
            <p class="text-sm text-gray-400">Pricing, usage limits and which integrations each plan unlocks</p>
        </div>
        <a href="{{ route('super.plans.create') }}" class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-medium">+ New Plan</a>
    </div>

    <div class="bg-gray-800 border border-gray-700 rounded-xl overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs text-gray-400 border-b border-gray-700">
                    <th class="p-4">Plan</th>
                    <th class="p-4">Price (mo / yr)</th>
                    <th class="p-4">Limits (leads · users · forms · widgets)</th>
                    <th class="p-4">Integrations</th>
                    <th class="p-4">Add-ons</th>
                    <th class="p-4">Orgs</th>
                    <th class="p-4">Trial</th>
                    <th class="p-4">Status</th>
                    <th class="p-4"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-700/50">
                @forelse($plans as $plan)
                    @php $fmt = fn ($n) => $n === -1 ? '∞' : number_format($n); @endphp
                    <tr class="hover:bg-gray-700/30">
                        <td class="p-4">
                            <p class="font-medium text-gray-100">{{ $plan->name }}</p>
                            <p class="text-xs text-gray-500">key: {{ $plan->plan_key }} · slug: {{ $plan->slug }}</p>
                        </td>
                        <td class="p-4 text-gray-300">₹{{ number_format($plan->monthly_price) }} / ₹{{ number_format($plan->annual_price) }}</td>
                        <td class="p-4 text-gray-300">{{ $fmt($plan->leads_limit) }} · {{ $fmt($plan->users_limit) }} · {{ $fmt($plan->forms_limit) }} · {{ $fmt($plan->widgets_limit) }} · {{ $fmt($plan->meta_pages_limit ?? 1) }} FB pages</td>
                        <td class="p-4">
                            @if($plan->integrations === null)
                                <span class="text-xs text-gray-400">All (not restricted)</span>
                            @elseif(count($plan->integrations) === 0)
                                <span class="text-xs text-gray-500">None</span>
                            @else
                                <div class="flex flex-wrap gap-1">
                                    @foreach($plan->integrations as $key)
                                        <span class="px-2 py-0.5 text-xs rounded-full bg-gray-700 text-gray-300" title="{{ $catalog[$key]['label'] ?? $key }}"><x-icon :name="$catalog[$key]['icon'] ?? 'plug'" class="h-4 w-4 inline" /> {{ \Illuminate\Support\Str::headline($key) }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td class="p-4">
                            @if($plan->includedAddons() === [])
                                <span class="text-xs text-gray-500">None</span>
                            @else
                                <div class="flex flex-wrap gap-1">
                                    @foreach($plan->includedAddons() as $key)
                                        <span class="px-2 py-0.5 text-xs rounded-full bg-gray-700 text-gray-300" title="{{ $addonCatalog[$key]['label'] ?? $key }}"><x-icon :name="$addonCatalog[$key]['icon'] ?? 'package'" class="h-3 w-3 inline" /> {{ $addonCatalog[$key]['label'] ?? $key }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td class="p-4 text-gray-300">{{ $orgCounts[$plan->plan_key] ?? 0 }}</td>
                        <td class="p-4">
                            @if($plan->trial_enabled)
                                <span class="px-2 py-0.5 text-xs rounded-full bg-purple-900/50 text-purple-300">{{ $plan->trial_price_label }} · {{ $plan->trial_days }}d</span>
                            @else
                                <span class="text-xs text-gray-500">Off</span>
                            @endif
                        </td>
                        <td class="p-4">
                            <span class="px-2 py-0.5 text-xs rounded-full {{ $plan->is_active ? 'bg-green-900/50 text-green-400' : 'bg-gray-700 text-gray-400' }}">{{ $plan->is_active ? 'Visible' : 'Hidden' }}</span>
                        </td>
                        <td class="p-4">
                            <div class="flex items-center gap-2 justify-end">
                                <a href="{{ route('super.plans.edit', $plan) }}" class="text-xs text-blue-400 hover:text-blue-300 px-2"><x-icon name="edit" class="h-4 w-4 inline" /> Edit</a>
                                <form method="POST" action="{{ route('super.plans.toggle-trial', $plan) }}">
                                    @csrf @method('PATCH')
                                    <button class="text-xs {{ $plan->trial_enabled ? 'text-orange-400' : 'text-purple-400' }} px-2"><x-icon name="ticket" class="h-4 w-4 inline" /> {{ $plan->trial_enabled ? 'Trial off': 'Trial on' }}</button>
                                </form>
                                <form method="POST" action="{{ route('super.plans.toggle', $plan) }}">
                                    @csrf @method('PATCH')
                                    <button class="text-xs {{ $plan->is_active ? 'text-orange-400' : 'text-green-400' }} px-2">{{ $plan->is_active ? 'Hide': 'Show' }}</button>
                                </form>
                                <form method="POST" action="{{ route('super.plans.destroy', $plan) }}" onsubmit="return confirm('Delete plan {{ $plan->name }}?')">
                                    @csrf @method('DELETE')
                                    <button class="text-xs text-red-400 hover:text-red-300 px-2"><x-icon name="trash" class="h-4 w-4 inline" /></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="p-8 text-center text-gray-500">No plans yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-super-admin-layout>
