<x-app-layout>
    <x-slot:title>Leads</x-slot:title>

    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl font-bold text-gray-800"><x-icon name="users" class="h-4 w-4 inline" /> All Leads</h2>
            <p class="text-gray-500 text-sm">{{ $leads->total() }} total leads</p>
        </div>
        <div class="flex items-center gap-2">
            @if (Route::has('leads.hot'))
                <a href="{{ route('leads.hot') }}" class="btn-secondary btn-sm flex items-center gap-1">
                    <x-icon name="flame" class="h-4 w-4 inline text-orange-500" /> Hot leads
                </a>
            @endif
            @if(in_array(auth()->user()?->role, ['admin', 'manager'], true))
                <a href="{{ route('leads.export') }}" class="btn-secondary btn-sm flex items-center gap-1">
                    <x-icon name="upload" class="h-4 w-4 inline" /> Export
                </a>
            @endif
            @if(in_array(auth()->user()?->role, ['admin', 'manager'], true))
                <a href="{{ route('leads.import') }}" class="btn-secondary btn-sm flex items-center gap-1">
                    <x-icon name="download" class="h-4 w-4 inline" /> Import
                </a>
            @endif
            <a href="{{ route('leads.create') }}" class="btn-primary btn-sm flex items-center gap-1">
                <x-icon name="plus" class="h-4 w-4 inline" /> Add Lead
            </a>
        </div>
    </div>

    <!-- Filters -->
    <div class="card p-4 mb-6" x-data="{ showFilters: {{ count(array_filter($filters ?? [])) > 0 ? 'true' : 'false' }} }">
        <form method="GET" action="{{ route('leads.index') }}">
            <!-- Search Bar -->
            <div class="flex flex-col md:flex-row gap-3">
                <div class="flex-1 relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input type="text"
                           name="search"
                           value="{{ $filters['search'] ?? '' }}"
                           placeholder="Search by name, phone, email, city..."
                           class="input-field pl-10 pr-4">
                </div>
                <button type="button" @click="showFilters = !showFilters"
                        class="btn-secondary btn-sm flex items-center gap-1">
                    <x-icon name="chevron-down" class="h-4 w-4 inline" /> Filters
                    @if(count(array_filter($filters ?? [])) > 0)
                        <span class="w-5 h-5 bg-blue-600 text-white text-xs rounded-full flex items-center justify-center">
                            {{ count(array_filter($filters ?? [])) }}
                        </span>
                    @endif
                </button>
                <button type="submit" class="btn-primary btn-sm">Search</button>
            </div>

            <!-- Advanced Filters -->
            <div x-show="showFilters" x-transition class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-4 pt-4 border-t border-gray-100">
                <!-- Source -->
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Source</label>
                    <select name="source" class="input-field text-sm">
                        <option value="">All Sources</option>
                        @foreach($sources as $key => $label)
                            <option value="{{ $key }}" {{ ($filters['source'] ?? '') === $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Stage -->
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Stage</label>
                    <select name="stage_id" class="input-field text-sm">
                        <option value="">All Stages</option>
                        @foreach($stages as $stage)
                            <option value="{{ $stage->id }}" {{ ($filters['stage_id'] ?? '') == $stage->id ? 'selected' : '' }}>
                                {{ $stage->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Priority -->
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Priority</label>
                    <select name="priority" class="input-field text-sm">
                        <option value="">All Priorities</option>
                        <option value="hot" {{ ($filters['priority'] ?? '') === 'hot' ? 'selected' : '' }}> Hot</option>
                        <option value="warm" {{ ($filters['priority'] ?? '') === 'warm' ? 'selected' : '' }}> Warm</option>
                        <option value="cold" {{ ($filters['priority'] ?? '') === 'cold' ? 'selected' : '' }}> Cold</option>
                        <option value="normal" {{ ($filters['priority'] ?? '') === 'normal' ? 'selected' : '' }}> Normal</option>
                    </select>
                </div>

                <!-- Assigned To -->
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Assigned To</label>
                    <select name="assigned_to" class="input-field text-sm">
                        <option value="">{{ !empty($restrictToSelf) ? 'My + Unassigned' : 'All Team' }}</option>
                        <option value="unassigned" {{ ($filters['assigned_to'] ?? '') === 'unassigned' ? 'selected' : '' }}>Unassigned</option>
                        @foreach($teamMembers as $member)
                            <option value="{{ $member->id }}" {{ ($filters['assigned_to'] ?? '') == $member->id ? 'selected' : '' }}>
                                {{ $member->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Tag -->
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Tag</label>
                    <input type="text" name="tag" value="{{ $filters['tag'] ?? '' }}" placeholder="whatsapp, hot, diwali-offer" class="input-field text-sm">
                </div>

                <!-- UTM source -->
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">UTM source</label>
                    <input type="text" name="utm_source" value="{{ $filters['utm_source'] ?? '' }}" placeholder="facebook, google" class="input-field text-sm">
                </div>

                <!-- UTM campaign -->
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">UTM campaign</label>
                    <input type="text" name="utm_campaign" value="{{ $filters['utm_campaign'] ?? '' }}" placeholder="diwali_2026" class="input-field text-sm">
                </div>

                <!-- Date From -->
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">From Date</label>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="input-field text-sm">
                </div>

                <!-- Date To -->
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">To Date</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="input-field text-sm">
                </div>

                <div class="col-span-2 flex items-end gap-2">
                    <button type="submit" class="btn-primary btn-sm flex-1">Apply Filters</button>
                    <a href="{{ route('leads.index') }}" class="btn-secondary btn-sm">Clear</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Leads Table -->
    <div class="card overflow-hidden" x-data="leadsList()">
        <!-- Bulk Actions Bar -->
        <div x-show="selectedLeads.length > 0" x-transition
             class="bg-blue-50 border-b border-blue-100 px-4 py-3 flex items-center justify-between">
            <span class="text-sm text-blue-700 font-medium">
                <span x-text="selectedLeads.length"></span> lead(s) selected
            </span>
            <div class="flex items-center gap-2">
                <form method="POST" action="{{ route('leads.bulk-action') }}" x-ref="bulkForm">
                    @csrf
                    <template x-for="id in selectedLeads" :key="id">
                        <input type="hidden" name="lead_ids[]" :value="id">
                    </template>

                    <!-- Move Stage -->
                    <select name="pipeline_stage_id" class="text-sm border-gray-300 rounded-lg mr-1"
                            @change="if($el.value) { $refs.bulkForm.querySelector('[name=action]').value = 'move_stage'; $refs.bulkForm.submit(); }">
                        <option value="">Move to Stage...</option>
                        @foreach($stages as $stage)
                            <option value="{{ $stage->id }}">{{ $stage->name }}</option>
                        @endforeach
                    </select>

                    @if(auth()->user()->role !== 'agent')
                    <!-- Assign -->
                    <select name="assigned_to" class="text-sm border-gray-300 rounded-lg mr-1"
                            @change="if($el.value) { $refs.bulkForm.querySelector('[name=action]').value = 'assign'; $refs.bulkForm.submit(); }">
                        <option value="">Assign to...</option>
                        @foreach($teamMembers as $member)
                            <option value="{{ $member->id }}">{{ $member->name }}</option>
                        @endforeach
                    </select>
                    @endif

                    <input type="hidden" name="action" value="">

                    @if(auth()->user()->role !== 'agent')
                    <button type="submit" @click="$refs.bulkForm.querySelector('[name=action]').value = 'delete'"
                            onclick="return confirm('Are you sure you want to delete selected leads?')"
                            class="text-sm text-red-600 hover:text-red-800 font-medium ml-2">
                        <x-icon name="trash" class="h-4 w-4 inline" /> Delete
                    </button>
                    @endif
                </form>
            </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="py-3 px-4 text-left">
                            <input type="checkbox" @change="toggleAll($event)" class="rounded border-gray-300 text-blue-600">
                        </th>
                        <th class="py-3 px-4 text-left font-medium text-gray-600">
                            <a href="{{ route('leads.index', array_merge($filters, ['sort' => 'name', 'direction' => ($filters['sort'] ?? '') === 'name' && ($filters['direction'] ?? '') === 'asc' ? 'desc' : 'asc'])) }}"
                               class="hover:text-gray-800 flex items-center gap-1">
                                Name
                                @if(($filters['sort'] ?? '') === 'name')
                                    <span>{{ ($filters['direction'] ?? '') === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </a>
                        </th>
                        <th class="py-3 px-4 text-left font-medium text-gray-600 hidden md:table-cell">Phone</th>
                        <th class="py-3 px-4 text-left font-medium text-gray-600 hidden lg:table-cell">Source</th>
                        <th class="py-3 px-4 text-left font-medium text-gray-600">Stage</th>
                        <th class="py-3 px-4 text-left font-medium text-gray-600 hidden lg:table-cell">Priority</th>
                        <th class="py-3 px-4 text-left font-medium text-gray-600 hidden xl:table-cell">
                            <a href="{{ route('leads.index', array_merge($filters, ['sort' => 'deal_value', 'direction' => ($filters['sort'] ?? '') === 'deal_value' && ($filters['direction'] ?? '') === 'asc' ? 'desc' : 'asc'])) }}"
                               class="hover:text-gray-800 flex items-center gap-1">
                                Value
                                @if(($filters['sort'] ?? '') === 'deal_value')
                                    <span>{{ ($filters['direction'] ?? '') === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </a>
                        </th>
                        <th class="py-3 px-4 text-left font-medium text-gray-600 hidden lg:table-cell">Assigned</th>
                        <th class="py-3 px-4 text-left font-medium text-gray-600 hidden md:table-cell">
                            <a href="{{ route('leads.index', array_merge($filters, ['sort' => 'created_at', 'direction' => ($filters['sort'] ?? '') === 'created_at' && ($filters['direction'] ?? '') === 'asc' ? 'desc' : 'asc'])) }}"
                               class="hover:text-gray-800 flex items-center gap-1">
                                Date
                                @if(($filters['sort'] ?? 'created_at') === 'created_at')
                                    <span>{{ ($filters['direction'] ?? 'desc') === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </a>
                        </th>
                        <th class="py-3 px-4 text-right font-medium text-gray-600">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($leads as $lead)
                        <tr class="border-b border-gray-50 hover:bg-gray-50 transition-colors">
                            <td class="py-3 px-4">
                                <input type="checkbox" value="{{ $lead->id }}"
                                       x-model="selectedLeads"
                                       class="rounded border-gray-300 text-blue-600">
                            </td>
                            <td class="py-3 px-4">
                                <a href="{{ route('leads.show', $lead) }}" class="flex items-center gap-3 hover:text-blue-600">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-semibold text-white flex-shrink-0"
                                         style="background-color: {{ $lead->stage?->color ?? '#6B7280' }}">
                                        {{ strtoupper(substr($lead->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <p class="font-medium text-gray-800">{{ $lead->name }}</p>
                                        @if($lead->email)
                                            <p class="text-xs text-gray-400">{{ $lead->email }}</p>
                                        @endif
                                    </div>
                                </a>
                            </td>
                            <td class="py-3 px-4 text-gray-600 hidden md:table-cell">
                                @if($lead->phone)
                                    <a href="tel:{{ $lead->phone }}" class="hover:text-blue-600">{{ $lead->phone }}</a>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 hidden lg:table-cell">
                                <span class="badge badge-gray text-xs">{{ $lead->source_icon }} {{ $lead->source_label }}</span>
                                @if(!empty($lead->tags))
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @foreach(array_slice($lead->tags, 0, 2) as $tag)
                                            <a href="{{ route('leads.index', array_merge(request()->query(), ['tag' => $tag])) }}" class="rounded-md bg-violet-50 px-1.5 py-0.5 text-[10px] font-medium text-violet-700 hover:bg-violet-100" title="Filter by tag {{ $tag }}">{{ $tag }}</a>
                                        @endforeach
                                        @if(count($lead->tags) > 2)
                                            <span class="text-[10px] text-gray-400">+{{ count($lead->tags) - 2 }}</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium"
                                      style="background-color: {{ $lead->stage?->color ?? '#6B7280' }}15; color: {{ $lead->stage?->color ?? '#6B7280' }}">
                                    {{ $lead->stage?->name ?? '—' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 hidden lg:table-cell">
                                @php
                                    $priorityConfig = match($lead->priority) {
                                        'hot' => ['circle', 'Hot', 'badge-red'],
                                        'warm' => ['circle', 'Warm', 'badge-orange'],
                                        'cold' => ['circle', 'Cold', 'badge-blue'],
                                        default => ['circle', 'Normal', 'badge-gray'],
                                    };
                                @endphp
                                <span class="badge {{ $priorityConfig[2] }} text-xs">
                                    <x-icon :name="$priorityConfig[0]" class="h-3 w-3" /> {{ $priorityConfig[1] }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-gray-600 hidden xl:table-cell">
                                {{ $lead->formatted_deal_value }}
                            </td>
                            <td class="py-3 px-4 hidden lg:table-cell">
                                @if($lead->assignedUser)
                                    <div class="flex items-center gap-1">
                                        <img src="{{ $lead->assignedUser->avatar_url }}" class="w-5 h-5 rounded-full" alt="">
                                        <span class="text-xs text-gray-600">{{ $lead->assignedUser->name }}</span>
                                    </div>
                                @else
                                    <span class="text-gray-300 text-xs">Unassigned</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-gray-400 text-xs hidden md:table-cell">
                                {{ $lead->created_at->diffForHumans() }}
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    @if($lead->phone)
                                        <a href="https://wa.me/91{{ $lead->phone }}" target="_blank"
                                           class="w-7 h-7 flex items-center justify-center rounded-lg hover:bg-green-50 text-green-600" title="WhatsApp">
                                            <x-icon name="message-circle" class="h-4 w-4" />
                                        </a>
                                        <a href="tel:{{ $lead->phone }}"
                                           class="w-7 h-7 flex items-center justify-center rounded-lg hover:bg-blue-50 text-blue-600" title="Call">
                                            <x-icon name="phone" class="h-4 w-4" />
                                        </a>
                                    @endif
                                    <a href="{{ route('leads.show', $lead) }}"
                                       class="w-7 h-7 flex items-center justify-center rounded-lg hover:bg-gray-100 text-gray-500" title="View">
                                        <x-icon name="eye" class="h-4 w-4 inline" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-6">
                                <x-empty-state
                                    icon="inbox"
                                    title="No leads found"
                                    :message="count(array_filter($filters ?? [])) > 0 ? 'Try adjusting your filters.' : 'Start by adding your first lead.'">
                                    <div class="mt-5">
                                        @if(count(array_filter($filters ?? [])) > 0)
                                            <a href="{{ route('leads.index') }}" class="btn-secondary btn-sm">Clear filters</a>
                                        @else
                                            <a href="{{ route('leads.create') }}" class="btn-primary btn-sm">+ Add Lead</a>
                                        @endif
                                    </div>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($leads->hasPages())
            <div class="px-4 py-3 border-t border-gray-100">
                {{ $leads->links() }}
            </div>
        @endif
    </div>

    @push('scripts')
    <script>
        function leadsList() {
            return {
                selectedLeads: [],
                toggleAll(event) {
                    if (event.target.checked) {
                        this.selectedLeads = @json($leads->pluck('id')->map(fn($id) => (string)$id));
                    } else {
                        this.selectedLeads = [];
                    }
                }
            }
        }
    </script>
    @endpush
</x-app-layout>