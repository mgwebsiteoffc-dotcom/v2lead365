<a href="{{ route('inbox.index', array_merge(request()->query(), ['conversation_id' => $conv->id])) }}"
   class="flex items-start gap-3 p-3 border-b hover:bg-gray-50 cursor-pointer {{ $selectedConversationId == $conv->id ? 'bg-emerald-50 border-l-4 border-l-emerald-500' : '' }}"
   id="conv-{{ $conv->id }}">
    <div class="relative">
        <div class="h-10 w-10 rounded-full flex items-center justify-center text-sm font-bold flex-shrink-0 {{ $conv->status === 'open' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
            {{ strtoupper(substr($conv->contact?->name ?? $conv->contact?->phone ?? '?', 0, 1)) }}
        </div>
        <div class="absolute -top-1 -right-1 h-3 w-3 rounded-full bg-red-500 border-2 border-white {{ $conv->unread_count > 0 ? '' : 'hidden' }}" id="unread-{{ $conv->id }}"></div>
    </div>
    <div class="flex-1 min-w-0">
        <div class="flex justify-between items-start">
            <p class="text-sm font-medium text-gray-900 truncate">
                {{ $conv->contact?->name ?? $conv->contact?->phone ?? 'Unknown' }}
            </p>
            <span class="text-[10px] text-gray-400 flex-shrink-0">
                {{ $conv->last_message_at?->shortRelativeDiffForHumans() }}
            </span>
        </div>
        <p class="text-xs text-gray-500 truncate mt-0.5" id="lastMsg-{{ $conv->id }}">{{ $conv->last_message ?? 'No messages' }}</p>
        <div class="flex items-center gap-2 mt-1">
            @if($conv->assignedAgent)
                <span class="text-[10px] text-blue-500" id="assignedAgent-{{ $conv->id }}"><i class="fas fa-user mr-0.5"></i>{{ $conv->assignedAgent->name }}</span>
            @endif
        </div>
    </div>
</a>
