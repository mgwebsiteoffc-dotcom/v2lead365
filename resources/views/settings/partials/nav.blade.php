@php
    $isAdmin = auth()->user()?->isAdmin();
    $tabs = [['settings.index', 'Profile', 'user']];
    if ($isAdmin) {
        $tabs[] = ['settings.team', 'Team', 'users'];
        $tabs[] = ['settings.fields', 'Business fields', 'layers'];
        $tabs[] = ['settings.access', 'Team access', 'shield-check'];
        $tabs[] = ['settings.billing', 'Billing', 'wallet'];
    }
@endphp
<div class="flex gap-2 mb-6 overflow-x-auto">
    @foreach ($tabs as [$route, $label, $icon])
        <a href="{{ route($route) }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors
                  {{ request()->routeIs($route) ? 'bg-blue-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200' }}">
            <x-icon :name="$icon" class="h-4 w-4" />
            {{ $label }}
        </a>
    @endforeach
</div>
