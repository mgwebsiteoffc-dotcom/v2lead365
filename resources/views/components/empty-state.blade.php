{{-- One empty state for the whole app: same icon size, text and spacing everywhere. --}}
@props(['icon' => 'inbox', 'title' => '', 'message' => null, 'action' => null, 'actionLabel' => null, 'actionIcon' => null])
<div class="flex flex-col items-center justify-center px-6 py-14 text-center">
    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-50 text-gray-400">
        <x-icon :name="$icon" class="h-7 w-7" />
    </span>
    <h3 class="mt-4 text-base font-semibold text-gray-800">{{ $title }}</h3>
    @if ($message)
        <p class="mt-1 max-w-md text-sm text-gray-500">{{ $message }}</p>
    @endif
    @if ($action && $actionLabel)
        <a href="{{ $action }}" class="btn-primary btn-sm mt-5 inline-flex items-center gap-1.5">
            @if ($actionIcon)
                <x-icon :name="$actionIcon" class="h-4 w-4" />
            @endif
            {{ $actionLabel }}
        </a>
    @endif
    {{ $slot }}
</div>
