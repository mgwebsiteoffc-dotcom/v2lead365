<x-super-admin-layout>
    <x-slot:title>Ticket: {{ $ticket->ticket_number }}</x-slot:title>

    <a href="{{ route('super.support.index') }}" class="text-sm text-gray-400 hover:text-gray-200 mb-4 inline-block">← Back to Tickets</a>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Thread -->
        <div class="lg:col-span-2 space-y-4">
            <!-- Original Ticket -->
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                <div class="flex items-start justify-between mb-3">
                    <div>
                        <h2 class="text-lg font-bold text-white">{{ $ticket->subject }}</h2>
                        <p class="text-xs text-gray-500">
                            {{ $ticket->ticket_number }} · {{ $ticket->user?->name }} · {{ $ticket->organization?->name }}
                            · {{ $ticket->created_at->format('d M Y, h:i A') }}
                        </p>
                    </div>
                </div>
                <div class="text-gray-300 text-sm whitespace-pre-wrap">{{ $ticket->description }}</div>
            </div>

            <!-- Replies -->
            @foreach($ticket->replies as $reply)
                <div class="bg-gray-800 border border-{{ $reply->replier_type === 'App\\Models\\SuperAdmin' ? 'blue-700' : 'gray-700' }} rounded-xl p-5 {{ $reply->is_internal_note ? 'bg-yellow-900/20 border-yellow-800' : '' }}">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-2">
                            @if($reply->is_internal_note)
                                <span class="text-xs bg-yellow-900/50 text-yellow-300 px-2 py-0.5 rounded">Internal Note</span>
                            @endif
                            <span class="text-sm font-medium {{ $reply->replier_type === 'App\\Models\\SuperAdmin' ? 'text-blue-400' : 'text-gray-300' }}">
                                {{ $reply->replier?->name ?? 'Unknown' }}
                                @if($reply->replier_type === 'App\\Models\\SuperAdmin')
                                    <span class="text-xs text-blue-500 ml-1">Staff</span>
                                @endif
                            </span>
                        </div>
                        <span class="text-xs text-gray-500">{{ $reply->created_at->diffForHumans() }}</span>
                    </div>
                    <div class="text-gray-300 text-sm whitespace-pre-wrap">{{ $reply->message }}</div>
                </div>
            @endforeach

            <!-- Reply Form -->
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                <h3 class="font-semibold text-white mb-3"><x-icon name="message-circle" class="h-4 w-4 inline" /> Reply</h3>
                <form method="POST" action="{{ route('super.support.reply', $ticket) }}">
                    @csrf
                    <textarea name="message" rows="4" class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400 mb-3" placeholder="Type your reply..." required></textarea>
                    <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2 text-sm text-gray-400">
                            <input type="checkbox" name="is_internal_note" value="1" class="rounded bg-gray-700 border-gray-600 text-yellow-600">
                            Internal note (not visible to customer)
                        </label>
                        <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-medium">Send Reply</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-4">
            <!-- Status -->
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-5">
                <h3 class="font-semibold text-white mb-3">Status</h3>
                <form method="POST" action="{{ route('super.support.update-status', $ticket) }}">
                    @csrf @method('PATCH')
                    <select name="status" onchange="this.form.submit()" class="w-full px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm">
                        @foreach(['open', 'in_progress', 'waiting', 'resolved', 'closed'] as $s)
                            <option value="{{ $s }}" {{ $ticket->status === $s ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <!-- Assign -->
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-5">
                <h3 class="font-semibold text-white mb-3">Assign To</h3>
                <form method="POST" action="{{ route('super.support.assign', $ticket) }}">
                    @csrf @method('PATCH')
                    <select name="assigned_admin_id" onchange="this.form.submit()" class="w-full px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm">
                        <option value="">Unassigned</option>
                        @foreach($admins as $admin)
                            <option value="{{ $admin->id }}" {{ $ticket->assigned_admin_id == $admin->id ? 'selected' : '' }}>{{ $admin->name }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <!-- Info -->
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-5">
                <h3 class="font-semibold text-white mb-3">Details</h3>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-gray-500">Priority</span><span class="text-gray-300 capitalize">{{ $ticket->priority }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Category</span><span class="text-gray-300 capitalize">{{ str_replace('_', ' ', $ticket->category) }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Organization</span>
                        <a href="{{ route('super.organizations.show', $ticket->organization) }}" class="text-blue-400 hover:underline">{{ $ticket->organization?->name }}</a>
                    </div>
                    <div class="flex justify-between"><span class="text-gray-500">Created By</span><span class="text-gray-300">{{ $ticket->user?->name }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Created</span><span class="text-gray-300">{{ $ticket->created_at->format('d M Y') }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Replies</span><span class="text-gray-300">{{ $ticket->replies->count() }}</span></div>
                </div>
            </div>
        </div>
    </div>
</x-super-admin-layout>