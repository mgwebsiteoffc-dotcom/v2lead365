<div class="lead-card bg-white rounded-lg border border-gray-200 p-3 shadow-sm hover:shadow-md transition-shadow"
     data-lead-id="{{ $lead->id }}"
     @click="window.dispatchEvent(new CustomEvent('open-lead-modal', { detail: { leadId: {{ $lead->id }} } }))">
    <!-- Top Row: Name + Priority -->
    <div class="flex items-start justify-between mb-2">
        <div class="flex items-center gap-2 min-w-0">
            <div class="lead-avatar w-7 h-7 rounded-full flex-shrink-0 flex items-center justify-center text-xs font-semibold text-white"
                 style="background-color: {{ $stageColor ?? '#6B7280' }}">
                {{ strtoupper(substr($lead->name, 0, 1)) }}
            </div>
            <div class="min-w-0">
                <p class="font-medium text-gray-800 text-sm truncate">{{ $lead->name }}</p>
            </div>
        </div>
        <span class="flex-shrink-0 text-xs">
            @switch($lead->priority)
                @case('hot') <x-icon name="circle" class="h-4 w-4 inline" /> @break
                @case('warm') <x-icon name="circle" class="h-4 w-4 inline" /> @break
                @case('cold') <x-icon name="circle" class="h-4 w-4 inline" /> @break
                @default <x-icon name="circle" class="h-4 w-4 inline" />
            @endswitch
        </span>
    </div>

    <!-- Contact Info -->
    <div class="space-y-0.5 mb-2">
        @if($lead->phone)
            <p class="text-xs text-gray-500 flex items-center gap-1">
                <x-icon name="smartphone" class="h-4 w-4 inline" /> {{ $lead->phone }}
            </p>
        @endif
        @if($lead->email)
            <p class="text-xs text-gray-400 truncate flex items-center gap-1">
                <x-icon name="mail" class="h-4 w-4 inline" /> {{ $lead->email }}
            </p>
        @endif
        @if($lead->city)
            <p class="text-xs text-gray-400 flex items-center gap-1">
                <x-icon name="map-pin" class="h-4 w-4 inline" /> {{ $lead->city }}
            </p>
        @endif
    </div>

    <!-- Deal Value -->
    @if($lead->deal_value)
        <div class="mb-2">
            <span class="text-sm font-semibold text-gray-800">{{ $lead->formatted_deal_value }}</span>
        </div>
    @endif

    <!-- Tags -->
    @if($lead->tags && count($lead->tags) > 0)
        <div class="flex flex-wrap gap-1 mb-2">
            @foreach(array_slice($lead->tags, 0, 3) as $tag)
                <span class="px-1.5 py-0.5 bg-purple-50 text-purple-600 text-[10px] rounded font-medium">{{ $tag }}</span>
            @endforeach
            @if(count($lead->tags) > 3)
                <span class="text-[10px] text-gray-400">+{{ count($lead->tags) - 3 }}</span>
            @endif
        </div>
    @endif

    <!-- Bottom Row: Source + Time + Actions -->
    <div class="flex items-center justify-between pt-2 border-t border-gray-50">
        <div class="flex items-center gap-2">
            <span class="text-[10px] text-gray-400 bg-gray-50 px-1.5 py-0.5 rounded">
                {{ $lead->source_icon }} {{ $lead->source_label }}
            </span>
            <span class="text-[10px] text-gray-300">{{ $lead->created_at->diffForHumans(null, true) }}</span>
        </div>
        <div class="flex items-center gap-1" @click.stop>
            @if($lead->phone)
                <a href="https://wa.me/91{{ $lead->phone }}" target="_blank"
                   class="w-6 h-6 flex items-center justify-center rounded hover:bg-green-50 text-xs" title="WhatsApp"><x-icon name="message-circle" class="h-4 w-4" /></a>
                <a href="tel:{{ $lead->phone }}"
                   class="w-6 h-6 flex items-center justify-center rounded hover:bg-blue-50 text-xs" title="Call"><x-icon name="phone" class="h-4 w-4" /></a>
            @endif
            <a href="{{ route('leads.show', $lead) }}"
               class="w-6 h-6 flex items-center justify-center rounded hover:bg-gray-100 text-xs" title="View"><x-icon name="eye" class="h-4 w-4 inline" /></a>
        </div>
    </div>

    <!-- Assigned User -->
    @if($lead->assignedUser)
        <div class="flex items-center gap-1 mt-1.5">
            <img src="{{ $lead->assignedUser->avatar_url }}" class="w-4 h-4 rounded-full" alt="">
            <span class="text-[10px] text-gray-400">{{ $lead->assignedUser->name }}</span>
        </div>
    @endif
</div>