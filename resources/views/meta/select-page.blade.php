<x-app-layout>
    <x-slot:title>Select Facebook Pages & Forms</x-slot:title>

    <div class="max-w-3xl mx-auto">
        <a href="{{ route('meta.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-4">
            ← Back
        </a>

        <div class="card p-6">
            <div class="text-center mb-6">
                <div class="w-14 h-14 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-3">
                    <svg class="w-7 h-7 text-blue-600" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                    </svg>
                </div>
                <h2 class="text-xl font-bold text-gray-800">Select Pages & Lead Forms</h2>
                <p class="text-gray-500 text-sm mt-1">
                    Pick one or more Pages (from any Business Manager) and the lead forms to sync from each.
                    All leads land in this CRM account.
                </p>
                <p class="text-xs mt-2 {{ $capacity === 0 ? 'text-red-600' : 'text-gray-400' }}">
                    @if($pagesLimit === -1)
                        Your plan allows unlimited Facebook Pages.
                    @else
                        Your plan allows up to {{ $pagesLimit }} Facebook Page(s) · {{ $connected->count() }} connected.
                    @endif
                </p>
            </div>

            @if($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg p-3 mb-4">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('meta.save-page') }}"
                  x-data="pageSelector({{ \Illuminate\Support\Js::from([
                      'capacity' => $capacity,
                      'connected' => array_values(array_filter(array_column($pages, 'id'), fn ($id) => $connected->has($id))),
                  ]) }})">
                @csrf

                <div class="bg-blue-50 border border-blue-100 rounded-lg p-3 mb-4">
                    <p class="text-xs text-blue-700">
                        <x-icon name="lightbulb" class="h-4 w-4 inline" /> For each ticked Page, choose specific forms — or leave all of that Page's forms unticked to sync from ALL of its forms.
                        Already connected Pages are pre-ticked; submitting refreshes their access and saves the form choice.
                    </p>
                </div>

                <div class="space-y-3 mb-6">
                    @foreach($pages as $page)
                        @php
                            $pid = $page['id'];
                            $existing = $connected->get($pid);
                            $forms = $pagesForms[$pid] ?? [];
                            $preselected = $existing?->selected_form_ids ?? [];
                        @endphp
                        <div class="border-2 rounded-xl transition-colors"
                             :class="selected.includes('{{ $pid }}') ? 'border-blue-500 bg-blue-50/40' : 'border-gray-200'"
                             data-page="{{ $pid }}">
                            <label class="flex items-center gap-3 p-4 cursor-pointer">
                                <input type="checkbox" name="pages[]" value="{{ $pid }}" x-model="selected"
                                       :disabled="!selected.includes('{{ $pid }}') && !canSelectMore()"
                                       class="rounded text-blue-600 w-5 h-5">
                                <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center text-blue-600 font-bold shrink-0">
                                    {{ strtoupper(substr($page['name'] ?? 'P', 0, 1)) }}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="font-medium text-gray-800 truncate">{{ $page['name'] }}</p>
                                    <p class="text-xs text-gray-400 truncate">
                                        @if(!empty($page['business_name']))<x-icon name="building" class="h-4 w-4 inline" /> {{ $page['business_name'] }} • @endif
                                        {{ $page['category'] ?? '' }} • ID: {{ $pid }}
                                    </p>
                                </div>
                                @if($existing)
                                    <span class="badge badge-green text-xs">Connected</span>
                                @endif
                                <span class="text-xs text-gray-400 whitespace-nowrap">{{ count($forms) }} forms</span>
                            </label>

                            <div x-show="selected.includes('{{ $pid }}')" x-cloak class="px-4 pb-4">
                                @if(count($forms) > 0)
                                    <div class="flex items-center justify-between mb-2">
                                        <p class="text-xs font-semibold text-gray-600">Lead forms for this Page</p>
                                        <button type="button" @click="toggleAll($el.closest('[data-page]'))"
                                                class="text-xs text-blue-600 hover:underline">Select / deselect all</button>
                                    </div>
                                @endif
                                <div class="space-y-2">
                                    @forelse($forms as $form)
                                        <label class="cursor-pointer block">
                                            <div class="flex items-center gap-3 p-3 border border-gray-200 bg-white rounded-xl hover:border-blue-300 transition-colors">
                                                <input type="checkbox" name="forms[{{ $pid }}][]" value="{{ $form['id'] }}"
                                                       {{ in_array($form['id'], $preselected, true) ? 'checked' : '' }}
                                                       class="rounded text-blue-600" data-form>
                                                <div class="flex-1 min-w-0">
                                                    <p class="font-medium text-gray-800 text-sm truncate">{{ $form['name'] ?? 'Unnamed Form' }}</p>
                                                    <div class="flex flex-wrap items-center gap-2 text-xs text-gray-400 mt-0.5">
                                                        <span>ID: {{ $form['id'] }}</span>
                                                        <span class="px-1.5 py-0.5 rounded {{ ($form['status'] ?? '') === 'ACTIVE' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                                                            {{ ucfirst(strtolower($form['status'] ?? 'unknown')) }}
                                                        </span>
                                                        @if(isset($form['leads_count']))
                                                            <span><x-icon name="download" class="h-4 w-4 inline" /> {{ number_format($form['leads_count']) }} total leads</span>
                                                        @endif
                                                        @if(isset($form['created_time']))
                                                            <span><x-icon name="calendar" class="h-4 w-4 inline" /> {{ \Carbon\Carbon::parse($form['created_time'])->format('d M Y') }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </label>
                                    @empty
                                        <div class="text-center py-4 text-gray-400 text-sm">
                                            <p>No lead forms found on this Page.</p>
                                            <p class="text-xs mt-1">New forms are picked up automatically once you create Lead Ad campaigns.</p>
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <p class="text-xs text-gray-500 mb-3 text-center">
                    <span x-text="selected.length"></span> Page(s) selected
                    <template x-if="capacity !== null">
                        <span> · <span x-text="Math.max(0, capacity - newCount())"></span> new slot(s) left on your plan</span>
                    </template>
                </p>

                <button type="submit" :disabled="selected.length === 0"
                        class="w-full py-3 bg-blue-600 hover:bg-blue-700 disabled:bg-gray-300 text-white
                               font-semibold rounded-xl transition-colors flex items-center justify-center gap-2">
                    <span x-show="selected.length > 0">Connect Selected Pages & Start Syncing</span>
                    <span x-show="selected.length === 0">Select at least one Page</span>
                </button>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        function pageSelector(cfg) {
            return {
                capacity: cfg.capacity,          // new Pages still allowed by the plan (null = unlimited)
                connected: cfg.connected,        // Page ids already connected
                selected: [...cfg.connected],

                newCount() {
                    return this.selected.filter(id => !this.connected.includes(id)).length;
                },

                canSelectMore() {
                    return this.capacity === null || this.newCount() < this.capacity;
                },

                toggleAll(card) {
                    const boxes = card.querySelectorAll('input[data-form]');
                    const allOn = Array.from(boxes).every(b => b.checked);
                    boxes.forEach(b => b.checked = !allOn);
                }
            }
        }
    </script>
    @endpush
</x-app-layout>
