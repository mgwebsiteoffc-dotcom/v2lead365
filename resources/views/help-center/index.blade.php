<x-app-layout>
    <x-slot:title>Help center</x-slot:title>

    <div class="mb-6">
        <h2 class="page-title flex items-center gap-2"><x-icon name="life-buoy" class="h-5 w-5 text-blue-600" /> Help center</h2>
        <p class="text-sm text-gray-500">How to use every part of Lead365: what it is for, and how to add, edit and manage it.</p>
    </div>

    <div x-data="{ q: '', match(text) { const words = this.q.trim().toLowerCase().split(/\s+/).filter(Boolean); return words.every((w) => text.includes(w)); } }">
        <label for="help-search" class="sr-only">Search the help center</label>
        <div class="relative mb-6 max-w-xl">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
            <input id="help-search" x-model="q" type="search" autocomplete="off"
                   placeholder="Search, for example: add lead, invoice, staff leave"
                   class="input-field w-full pl-9">
        </div>

        <div x-ref="results">
            @forelse ($groups as $group)
                <section class="mb-8">
                    <div class="mb-3">
                        <h3 class="text-sm font-bold uppercase tracking-wider text-gray-500">{{ $group['label'] }}</h3>
                        @if ($group['description'] !== '')
                            <p class="text-sm text-gray-400">{{ $group['description'] }}</p>
                        @endif
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($group['articles'] as $item)
                            <a href="{{ route('help-center.show', $item['slug']) }}"
                               data-article data-search="{{ $item['search'] }}"
                               x-show="!q.trim() || match($el.dataset.search)" x-cloak
                               class="card flex flex-col gap-2 p-4 transition hover:border-blue-300 hover:shadow-sm">
                                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                                    <x-icon :name="$item['icon']" class="h-4 w-4" />
                                </span>
                                <span class="font-semibold text-gray-800">{{ $item['title'] }}</span>
                                <span class="text-sm text-gray-500">{{ $item['summary'] }}</span>
                                <span class="mt-auto pt-2 text-xs font-semibold text-blue-600">Open guide →</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @empty
                <div class="card p-6 text-sm text-gray-500">No guides are available for your account yet.</div>
            @endforelse
        </div>

        @if (! empty($comingSoon))
            <section class="mb-8" x-show="!q.trim()" x-cloak>
                <div class="mb-3">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-gray-500">Coming soon</h3>
                    <p class="text-sm text-gray-400">These are planned. There is no guide yet because they are not switched on for your account.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($comingSoon as $item)
                        <div class="card flex flex-col gap-2 p-4 opacity-80">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-gray-100 text-gray-500">
                                <x-icon :name="$item['icon']" class="h-4 w-4" />
                            </span>
                            <span class="font-semibold text-gray-700">{{ $item['label'] }}</span>
                            <span class="text-sm text-gray-500">{{ $item['description'] }}</span>
                            <span class="mt-auto pt-2 text-xs font-semibold text-gray-400">Coming soon</span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <p x-show="q.trim() !== '' && $refs.results && [...$refs.results.querySelectorAll('[data-article]')].every(el => el.style.display === 'none')" x-cloak
           class="card p-6 text-sm text-gray-500">No guide matches “<span x-text="q"></span>”. Try a shorter word, or raise a ticket below.</p>

        <div class="card mt-2 flex flex-col gap-3 p-6 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-semibold text-gray-800">Still stuck?</p>
                <p class="text-sm text-gray-500">Raise a ticket and the Lead365 team will reply in the same thread.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('support.create') }}" class="btn-primary btn-sm">Raise a ticket</a>
                <a href="{{ route('support.index') }}" class="btn-secondary btn-sm">My tickets</a>
            </div>
        </div>
    </div>
</x-app-layout>
