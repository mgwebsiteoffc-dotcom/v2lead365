<x-super-admin-layout>
    <x-slot:title>Add-ons</x-slot:title>

    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-xl font-bold text-white"><x-icon name="package" class="h-4 w-4 inline" /> Add-ons marketplace</h2>
            <p class="text-sm text-gray-400">Paid extras customers buy on top of any plan. Plans can also include add-ons in their package (Plans → edit → Add-ons included).</p>
        </div>
        <a href="{{ route('super.addons.create') }}" class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-medium">+ New Add-on</a>
    </div>

    @if(session('success'))
        <div class="mb-6 p-3 rounded-xl bg-green-900/30 border border-green-800 text-sm text-green-300">{{ session('success') }}</div>
    @endif

    <div class="bg-gray-800 border border-gray-700 rounded-xl overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs text-gray-400 border-b border-gray-700">
                    <th class="p-4">Add-on</th>
                    <th class="p-4">Price</th>
                    <th class="p-4">Included in plans</th>
                    <th class="p-4">Organisations</th>
                    <th class="p-4">Status</th>
                    <th class="p-4"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-700/50">
                @forelse($addons as $addon)
                    @php
                        $plansIncluding = \App\Models\SubscriptionPlan::orderBy('sort_order')->get()->filter(fn ($p) => $p->includesAddon($addon->key) || (is_array($p->integrations) && in_array($addon->key, $p->integrations, true)));
                        $granted = \App\Models\Organization::whereRaw("JSON_UNQUOTE(JSON_EXTRACT(settings, '$.addons.\"{$addon->key}\".enabled')) = 'true'")->count();
                    @endphp
                    <tr class="hover:bg-gray-700/30">
                        <td class="p-4">
                            <p class="font-medium text-gray-100"><x-icon name="{{ $addon->icon }}" class="h-4 w-4 inline text-gray-400" /> {{ $addon->name }} @if($addon->popular)<span class="ml-1 px-1.5 py-0.5 text-[10px] rounded-full bg-amber-900/50 text-amber-300 align-middle">Popular</span>@endif</p>
                            <p class="text-xs text-gray-500">key: {{ $addon->key }} · {{ $addon->periodLabel() }}@if($addon->gates_module) · unlocks {{ config("leadflow.modules.{$addon->gates_module}.label", $addon->gates_module) }}@endif</p>
                        </td>
                        <td class="p-4 text-gray-300">{{ $addon->priceLabel() }}</td>
                        <td class="p-4">
                            @if($plansIncluding->isEmpty())
                                <span class="text-xs text-gray-500">None — sold separately</span>
                            @else
                                <div class="flex flex-wrap gap-1">
                                    @foreach($plansIncluding as $plan)
                                        <a href="{{ route('super.plans.edit', $plan) }}" class="px-2 py-0.5 text-xs rounded-full bg-gray-700 text-gray-300 hover:bg-gray-600">{{ $plan->name }}</a>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td class="p-4 text-gray-300">{{ $granted }}</td>
                        <td class="p-4">
                            <span class="px-2 py-0.5 text-xs rounded-full {{ $addon->status === 'live' ? 'bg-green-900/50 text-green-400' : 'bg-gray-700 text-gray-400' }}">{{ $addon->status === 'live' ? 'Live' : 'Hidden' }}</span>
                        </td>
                        <td class="p-4">
                            <div class="flex items-center gap-2 justify-end">
                                <a href="{{ route('super.addons.edit', $addon) }}" class="text-xs text-blue-400 hover:text-blue-300 px-2"><x-icon name="edit" class="h-4 w-4 inline" /> Edit</a>
                                <form method="POST" action="{{ route('super.addons.toggle', $addon) }}">
                                    @csrf @method('PATCH')
                                    <button class="text-xs {{ $addon->status === 'live' ? 'text-orange-400' : 'text-green-400' }} px-2">{{ $addon->status === 'live' ? 'Hide' : 'Show' }}</button>
                                </form>
                                <form method="POST" action="{{ route('super.addons.destroy', $addon) }}" onsubmit="return confirm('Delete this add-on from the catalogue?')">
                                    @csrf @method('DELETE')
                                    <button class="text-xs text-red-400 hover:text-red-300 px-2"><x-icon name="trash" class="h-4 w-4 inline" /></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-8 text-center text-gray-500">No add-ons yet. <a href="{{ route('super.addons.create') }}" class="text-blue-400 hover:underline">Create the first one</a> or run <code class="text-xs">php artisan db:seed --class=AddonSeeder</code>.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p class="mt-4 text-xs text-gray-500">To give an organisation an add-on without a purchase (e.g. after an offline payment), open <a href="{{ route('super.organizations.index') }}" class="text-blue-400 hover:underline">Organizations → the organisation → Add-ons</a>.</p>
</x-super-admin-layout>
