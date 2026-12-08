@php
    $actionUrl = $actionUrl ?? null;
    $actionLabel = $actionLabel ?? null;
    $actionIcon = $actionIcon ?? 'plus';
    $backUrl = $backUrl ?? null;
@endphp
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div class="min-w-0">
        @if ($backUrl)
            <a href="{{ $backUrl }}" class="mb-1 inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-800">
                <x-icon name="arrow-right" class="h-4 w-4 rotate-180" /> Back
            </a>
        @endif
        <h2 class="flex items-center gap-2 text-2xl font-bold tracking-tight text-gray-900">
            @if (!empty($icon))<span class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-50 text-blue-600"><x-icon :name="$icon" class="h-5 w-5" /></span>@endif
            {{ $title }}
        </h2>
        @if (!empty($subtitle))
            <p class="mt-1 text-sm text-gray-500">{{ $subtitle }}</p>
        @endif
    </div>
    @if ($actionUrl && $actionLabel)
        <a href="{{ $actionUrl }}" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
            <x-icon :name="$actionIcon" class="h-4 w-4" /> {{ $actionLabel }}
        </a>
    @endif
</div>
