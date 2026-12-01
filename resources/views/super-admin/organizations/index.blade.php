<x-super-admin-layout>
    <x-slot:title>Organizations</x-slot:title>

    <div class="flex justify-end mb-4">
        <a href="{{ route('super.organizations.create') }}" class="px-4 py-2 bg-blue-600 text-white rounded-xl text-sm font-medium hover:bg-blue-700">➕ New Organization</a>
    </div>

    <!-- Filters -->
    <div class="bg-gray-800 border border-gray-700 rounded-xl p-4 mb-6">
        <form method="GET" action="{{ route('super.organizations.index') }}" class="flex flex-wrap gap-3">
            <input type="text" name="search" value="{{ request('search') }}"
                   class="flex-1 min-w-[200px] px-4 py-2 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400 text-sm"
                   placeholder="🔍 Search org name, email, phone...">
            <select name="plan" class="px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm">
                <option value="">All Plans</option>
                @foreach(\App\Models\SubscriptionPlan::orderBy('sort_order')->pluck('name', 'plan_key') as $plan => $planName)
                    <option value="{{ $plan }}" {{ request('plan') === $plan ? 'selected' : '' }}>{{ $planName }}</option>
                @endforeach
            </select>
            <select name="status" class="px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm">
                <option value="">All Status</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-xl text-sm font-medium hover:bg-blue-700">Filter</button>
        </form>
    </div>

    <!-- Table -->
    <div class="bg-gray-800 border border-gray-700 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-gray-700">
                    <tr>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Organization</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Plan</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Leads</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Users</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Status</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Created</th>
                        <th class="text-right py-3 px-4 text-gray-400 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/50">
                    @forelse($organizations as $org)
                        <tr class="hover:bg-gray-700/30">
                            <td class="py-3 px-4">
                                <a href="{{ route('super.organizations.show', $org) }}" class="hover:text-blue-400">
                                    <p class="font-medium text-gray-200">{{ $org->name }}</p>
                                    <p class="text-xs text-gray-500">{{ $org->industry }} • {{ $org->city ?? '—' }}</p>
                                </a>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 text-xs rounded-full font-medium
                                    {{ match($org->plan) {
                                        'business' => 'bg-orange-900/50 text-orange-300',
                                        'pro' => 'bg-purple-900/50 text-purple-300',
                                        'starter' => 'bg-blue-900/50 text-blue-300',
                                        default => 'bg-gray-700 text-gray-400',
                                    } }}">
                                    {{ ucfirst($org->plan) }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-gray-300">{{ number_format($org->leads_count) }}</td>
                            <td class="py-3 px-4 text-gray-300">{{ $org->users_count }}</td>
                            <td class="py-3 px-4">
                                <span class="w-2 h-2 inline-block rounded-full {{ $org->is_active ? 'bg-green-500' : 'bg-red-500' }}"></span>
                                <span class="text-gray-400 text-xs ml-1">{{ $org->is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td class="py-3 px-4 text-gray-500 text-xs">{{ $org->created_at->format('d M Y') }}</td>
                            <td class="py-3 px-4 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('super.organizations.show', $org) }}" class="text-blue-400 hover:text-blue-300 text-xs px-2">View</a>
                                    <form method="POST" action="{{ route('super.organizations.impersonate', $org) }}">
                                        @csrf
                                        <button class="text-yellow-400 hover:text-yellow-300 text-xs px-2" title="Login as this org">🎭</button>
                                    </form>
                                    <form method="POST" action="{{ route('super.organizations.toggle', $org) }}">
                                        @csrf @method('PATCH')
                                        <button class="text-xs px-2 {{ $org->is_active ? 'text-red-400' : 'text-green-400' }}">
                                            {{ $org->is_active ? '⏸️' : '▶️' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-gray-500">No organizations found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($organizations->hasPages())
            <div class="px-4 py-3 border-t border-gray-700">{{ $organizations->links() }}</div>
        @endif
    </div>
</x-super-admin-layout>