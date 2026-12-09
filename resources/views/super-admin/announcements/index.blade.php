<x-super-admin-layout>
    <x-slot:title>Announcements</x-slot:title>

    <!-- Create Announcement -->
    <div class="bg-gray-800 border border-gray-700 rounded-xl p-6 mb-6">
        <h3 class="font-semibold text-white mb-4"><x-icon name="megaphone" class="h-4 w-4 inline" /> Create Announcement</h3>
        <form method="POST" action="{{ route('super.announcements.store') }}">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Title</label>
                    <input type="text" name="title" class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400" placeholder="Announcement title" required>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Type</label>
                        <select name="type" class="w-full px-3 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-gray-300">
                            <option value="info"> Info</option>
                            <option value="success"> Success</option>
                            <option value="warning"> Warning</option>
                            <option value="danger"> Danger</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Target</label>
                        <select name="target" class="w-full px-3 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-gray-300">
                            <option value="all">All Users</option>
                            @foreach(\App\Models\SubscriptionPlan::orderBy('sort_order')->pluck('name', 'plan_key') as $planKey => $planName)
                                <option value="{{ $planKey }}">{{ $planName }} Plan</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Dismissible</label>
                        <select name="is_dismissible" class="w-full px-3 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-gray-300">
                            <option value="1">Yes</option>
                            <option value="0">No</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-300 mb-1">Content</label>
                <textarea name="content" rows="3" class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400" placeholder="Announcement message..." required></textarea>
            </div>
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Start Date (optional)</label>
                    <input type="datetime-local" name="starts_at" class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-gray-300">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">End Date (optional)</label>
                    <input type="datetime-local" name="ends_at" class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-gray-300">
                </div>
            </div>
            <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-medium">Create Announcement</button>
        </form>
    </div>

    <!-- Announcements List -->
    <div class="bg-gray-800 border border-gray-700 rounded-xl overflow-hidden">
        <div class="p-4 border-b border-gray-700">
            <h3 class="font-semibold text-white"><x-icon name="file-text" class="h-4 w-4 inline" /> All Announcements ({{ $announcements->total() }})</h3>
        </div>

        <div class="divide-y divide-gray-700/50">
            @forelse($announcements as $ann)
                <div class="p-4 flex items-start justify-between hover:bg-gray-700/30">
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-sm"><x-icon :name="match($ann->type) { 'info' => 'info', 'success' => 'check-circle', 'warning' => 'alert-triangle', 'danger' => 'bell', default => 'megaphone' }" class="h-4 w-4 inline" /></span>
                            <h4 class="font-medium text-gray-200">{{ $ann->title }}</h4>
                            <span class="px-2 py-0.5 text-xs rounded-full {{ $ann->is_active ? 'bg-green-900/50 text-green-400' : 'bg-gray-700 text-gray-400' }}">
                                {{ $ann->is_active ? 'Active' : 'Inactive' }}
                            </span>
                            <span class="px-2 py-0.5 text-xs rounded-full bg-gray-700 text-gray-400">
                                {{ ucfirst($ann->target) }}
                            </span>
                        </div>
                        <p class="text-sm text-gray-400">{{ $ann->content }}</p>
                        <p class="text-xs text-gray-500 mt-1">
                            Created {{ $ann->created_at->diffForHumans() }}
                            @if($ann->starts_at) · Starts: {{ $ann->starts_at->format('d M Y') }} @endif
                            @if($ann->ends_at) · Ends: {{ $ann->ends_at->format('d M Y') }} @endif
                        </p>
                    </div>
                    <div class="flex items-center gap-2 ml-4 flex-shrink-0">
                        <form method="POST" action="{{ route('super.announcements.toggle', $ann) }}">
                            @csrf @method('PATCH')
                            <button class="text-xs {{ $ann->is_active ? 'text-orange-400' : 'text-green-400' }} hover:opacity-80 px-2">
                                {{ $ann->is_active ? 'Pause': 'Activate' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('super.announcements.destroy', $ann) }}" onsubmit="return confirm('Delete?')">
                            @csrf @method('DELETE')
                            <button class="text-xs text-red-400 hover:text-red-300 px-2"><x-icon name="trash" class="h-4 w-4 inline" /></button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-gray-500">No announcements yet.</div>
            @endforelse
        </div>

        @if($announcements->hasPages())
            <div class="p-4 border-t border-gray-700">{{ $announcements->links() }}</div>
        @endif
    </div>
</x-super-admin-layout>