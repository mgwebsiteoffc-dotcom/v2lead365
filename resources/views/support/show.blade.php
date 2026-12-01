<x-app-layout>
    <x-slot:title>{{ $ticket->ticket_number }}</x-slot:title>

    <a href="{{ route('support.index') }}" class="text-sm text-gray-400 hover:text-gray-600 mb-4 inline-block">← Back to Support</a>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-4">
            <!-- Original ticket -->
            <div class="card p-6">
                <div class="flex items-start justify-between gap-3 mb-2">
                    <h2 class="text-lg font-bold text-gray-800">{{ $ticket->subject }}</h2>
                    <span class="badge {{ $ticket->status_badge }} flex-shrink-0">{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</span>
                </div>
                <p class="text-xs text-gray-400 mb-4">
                    {{ $ticket->ticket_number }} · {{ ucfirst(str_replace('_', ' ', $ticket->category)) }}
                    · {{ ucfirst($ticket->priority) }} priority
                    · {{ $ticket->user?->name }}
                    · {{ $ticket->created_at->format('d M Y, h:i A') }}
                </p>
                <div class="text-sm text-gray-700 whitespace-pre-wrap">{{ $ticket->description }}</div>
            </div>

            <!-- Replies -->
            @foreach($ticket->publicReplies as $reply)
                @php $isStaff = $reply->replier_type === \App\Models\SuperAdmin::class; @endphp
                <div class="rounded-xl border p-5 {{ $isStaff ? 'bg-blue-50/50 border-blue-200' : 'bg-white border-gray-100 shadow-sm' }}">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm font-medium {{ $isStaff ? 'text-blue-700' : 'text-gray-700' }}">
                            {{ $reply->replier?->name ?? ($isStaff ? 'Support' : 'You') }}
                            @if($isStaff)<span class="badge badge-blue ml-1">Support</span>@endif
                        </span>
                        <span class="text-xs text-gray-400">{{ $reply->created_at->diffForHumans() }}</span>
                    </div>
                    <div class="text-sm text-gray-700 whitespace-pre-wrap">{{ $reply->message }}</div>
                </div>
            @endforeach

            <!-- Reply form -->
            @if($ticket->status === 'closed')
                <div class="card p-5 text-sm text-gray-500">
                    This ticket is closed.
                    <a href="{{ route('support.create') }}" class="text-blue-600 hover:underline">Open a new ticket</a> if you still need help.
                </div>
            @else
                <div class="card p-6">
                    <h3 class="font-semibold text-gray-800 mb-3">Reply</h3>
                    <form method="POST" action="{{ route('support.reply', $ticket) }}">
                        @csrf
                        <textarea name="message" rows="4" required maxlength="5000"
                                  class="input-field mb-3" placeholder="Type your reply..."></textarea>
                        <button type="submit" class="btn-primary btn-sm">Send Reply</button>
                    </form>
                </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="space-y-4">
            <div class="card p-5">
                <h3 class="font-semibold text-gray-800 mb-3 text-sm">Details</h3>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-gray-400">Status</dt><dd class="text-gray-700">{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-400">Priority</dt><dd class="text-gray-700 capitalize">{{ $ticket->priority }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-400">Category</dt><dd class="text-gray-700 capitalize">{{ str_replace('_', ' ', $ticket->category) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-400">Opened</dt><dd class="text-gray-700">{{ $ticket->created_at->format('d M Y') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-400">Assigned</dt><dd class="text-gray-700">{{ $ticket->assignedAdmin?->name ?? 'Support team' }}</dd></div>
                </dl>
            </div>

            @if(!$ticket->isClosed())
                <form method="POST" action="{{ route('support.close', $ticket) }}" class="card p-5">
                    @csrf @method('PATCH')
                    <p class="text-sm text-gray-600 mb-3">Issue sorted out?</p>
                    <button type="submit" class="btn-secondary btn-sm w-full">Mark as Resolved</button>
                </form>
            @elseif($ticket->status === 'resolved')
                <form method="POST" action="{{ route('support.reopen', $ticket) }}" class="card p-5">
                    @csrf @method('PATCH')
                    <p class="text-sm text-gray-600 mb-3">Still having trouble?</p>
                    <button type="submit" class="btn-secondary btn-sm w-full">Reopen Ticket</button>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
