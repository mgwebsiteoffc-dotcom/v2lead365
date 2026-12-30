{{-- Pick a related lead by typing a name or phone (no long dropdown to scroll). Submits `lead_id` like a normal select. --}}
@props(['leads', 'selected' => null, 'noneLabel' => 'No lead', 'withPhone' => true])
@php
    $selected = $leads->firstWhere('id', $selected);
    $options = $leads->map(fn ($l) => ['id' => (string) $l->id, 'name' => $l->name, 'phone' => (string) ($l->phone ?? '')])->values();
@endphp
<div x-data="{ open: false, q: '', picked: {{ $selected ? \Illuminate\Support\Js::from(['id' => (string) $selected->id, 'name' => $selected->name, 'phone' => (string) $selected->phone]) : 'null' }}, leads: {{ \Illuminate\Support\Js::from($options) }} }"
     @click.away="open = false" class="relative">
    <input type="hidden" name="lead_id" :value="picked ? picked.id : ''">
    <button type="button" @click="open = !open; $nextTick(() => $refs.search && $refs.search.focus())"
            class="input-field flex w-full items-center justify-between gap-2 text-left">
        <span class="truncate" x-show="picked" x-text="picked ? picked.name + (picked.phone && {{ $withPhone ? 'true' : 'false' }} ? ' · ' + picked.phone : '') : ''"></span>
        <span class="truncate text-gray-400" x-show="! picked" x-cloak>{{ $noneLabel }}</span>
        <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-gray-400" />
    </button>

    <div x-show="open" x-cloak class="absolute left-0 right-0 z-20 mt-1 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-lg">
        <input type="text" x-ref="search" x-model="q" placeholder="Type a name or phone number…" autocomplete="off"
               class="w-full border-b border-gray-100 px-3 py-2 text-sm focus:outline-none focus:ring-0" @keydown.escape.window="open = false">
        <div class="max-h-56 overflow-y-auto py-1">
            <button type="button" @click="picked = null; open = false; q = ''; $dispatch('lead-picked', null)"
                    class="flex w-full items-center px-3 py-2 text-left text-sm text-gray-500 hover:bg-gray-50">{{ $noneLabel }}</button>
            <template x-for="lead in leads.filter(l => !q || (l.name + ' ' + l.phone).toLowerCase().includes(q.toLowerCase()))" :key="lead.id">
                <button type="button" @click="picked = lead; open = false; q = ''; $dispatch('lead-picked', lead)"
                        class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-gray-50"
                        :class="picked && picked.id === lead.id ? 'bg-blue-50 text-blue-700' : 'text-gray-700'">
                    <span class="truncate" x-text="lead.name"></span>
                    @if($withPhone)<span class="shrink-0 text-xs text-gray-400" x-text="lead.phone"></span>@endif
                </button>
            </template>
            <p x-show="q && ! leads.some(l => (l.name + ' ' + l.phone).toLowerCase().includes(q.toLowerCase()))" x-cloak class="px-3 py-2 text-xs text-gray-400">No lead matches “<span x-text="q"></span>”.</p>
        </div>
    </div>
</div>
