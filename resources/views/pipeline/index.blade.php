<x-app-layout>
    <x-slot:title>Pipeline</x-slot:title>

    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-4">
        <div>
            <h2 class="text-xl font-bold text-gray-800"><x-icon name="workflow" class="h-4 w-4 inline" /> Pipeline View</h2>
            <p class="text-gray-500 text-sm">Drag and drop leads between stages</p>
        </div>
        <div class="flex items-center gap-2">
            @if(auth()->user()->role !== 'agent')
                <a href="{{ route('pipeline.stages') }}" class="btn-secondary btn-sm"><x-icon name="settings" class="h-4 w-4 inline" /> Manage Stages</a>
            @endif
            <a href="{{ route('leads.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4 inline" /> Add Lead</a>
        </div>
    </div>

    <!-- Filters Bar -->
    <div class="card p-3 mb-4" x-data="{ showFilters: false }">
        <form method="GET" action="{{ route('pipeline.index') }}" class="flex flex-wrap gap-2 items-center">
            <div class="relative flex-1 min-w-[200px]">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}"
                       placeholder="Search leads..." class="input-field pl-10 text-sm py-2">
            </div>

            <button type="button" @click="showFilters = !showFilters" class="btn-secondary btn-sm text-xs">
                <x-icon name="chevron-down" class="h-4 w-4 inline" /> Filters
            </button>
            <button type="submit" class="btn-primary btn-sm text-xs">Apply</button>
            @if(count(array_filter($filters)) > 0)
                <a href="{{ route('pipeline.index') }}" class="text-xs text-gray-500 hover:text-gray-700"><x-icon name="x" class="h-4 w-4 inline" /> Clear</a>
            @endif

            <div x-show="showFilters" x-transition class="w-full grid grid-cols-2 md:grid-cols-4 gap-2 mt-3 pt-3 border-t border-gray-100">
                <select name="source" class="input-field text-xs py-2">
                    <option value="">All Sources</option>
                    @foreach($sources as $key => $label)
                        <option value="{{ $key }}" {{ ($filters['source'] ?? '') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="priority" class="input-field text-xs py-2">
                    <option value="">All Priorities</option>
                    <option value="hot" {{ ($filters['priority'] ?? '') === 'hot' ? 'selected' : '' }}> Hot</option>
                    <option value="warm" {{ ($filters['priority'] ?? '') === 'warm' ? 'selected' : '' }}> Warm</option>
                    <option value="cold" {{ ($filters['priority'] ?? '') === 'cold' ? 'selected' : '' }}> Cold</option>
                </select>
                <select name="assigned_to" class="input-field text-xs py-2">
                    <option value="">{{ !empty($restrictToSelf) ? 'My + Unassigned' : 'All Team' }}</option>
                    <option value="unassigned" {{ ($filters['assigned_to'] ?? '') === 'unassigned' ? 'selected' : '' }}>Unassigned</option>
                    @foreach($teamMembers as $member)
                        <option value="{{ $member->id }}" {{ ($filters['assigned_to'] ?? '') == $member->id ? 'selected' : '' }}>{{ $member->name }}</option>
                    @endforeach
                </select>
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="input-field text-xs py-2" placeholder="From">
            </div>
        </form>
    </div>

    <!-- Summary Bar -->
    @php
        $totalLeads = array_sum($stageTotals);
        $totalValue = array_sum($stageValues);
    @endphp
    <div class="flex items-center gap-4 mb-4 text-sm text-gray-500 overflow-x-auto pb-1">
        <span class="font-medium text-gray-700">Total: {{ $totalLeads }} leads</span>
        <span>•</span>
        <span class="font-medium text-gray-700">Value: ₹{{ number_format($totalValue, 0) }}</span>
        <span>•</span>
        @foreach($stages as $stage)
            <span class="flex items-center gap-1 whitespace-nowrap">
                <span class="w-2 h-2 rounded-full" style="background-color: {{ $stage->color }}"></span>
                {{ $stage->name }}: {{ $stageTotals[$stage->id] ?? 0 }}
            </span>
        @endforeach
    </div>

    <!-- Kanban Board -->
    <div id="kanban-board" class="flex w-full max-w-full gap-4 overflow-x-scroll overflow-y-hidden pb-6 min-h-[calc(100vh-280px)]">
        @foreach($stages as $stage)
            <div class="kanban-column flex-shrink-0 w-[18rem] lg:w-80 flex flex-col bg-gray-50 rounded-xl border border-gray-200"
                 data-stage-id="{{ $stage->id }}">

                <!-- Column Header -->
                <div class="px-4 py-3 border-b border-gray-200 bg-white rounded-t-xl">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="w-3 h-3 rounded-full" style="background-color: {{ $stage->color }}"></div>
                            <h3 class="font-semibold text-gray-800 text-sm">{{ $stage->name }}</h3>
                            <span class="stage-count w-6 h-6 bg-gray-100 text-gray-600 text-xs rounded-full flex items-center justify-center font-medium"
                                  id="count-{{ $stage->id }}">
                                {{ $stageTotals[$stage->id] ?? 0 }}
                            </span>
                        </div>
                        @if($stage->is_won)
                            <span class="text-xs text-green-600 font-medium"><x-icon name="check-circle" class="h-4 w-4 inline" /> Won</span>
                        @elseif($stage->is_lost)
                            <span class="text-xs text-red-600 font-medium"><x-icon name="x-circle" class="h-4 w-4 inline" /> Lost</span>
                        @endif
                    </div>
                    <div class="stage-value text-xs text-gray-400 mt-1" id="value-{{ $stage->id }}">
                        ₹{{ number_format($stageValues[$stage->id] ?? 0, 0) }}
                    </div>
                </div>

                <!-- Cards Container (droppable) -->
                <div class="kanban-cards flex-1 p-2 space-y-2 overflow-y-auto min-h-[100px]"
                     id="stage-{{ $stage->id }}"
                     data-stage-id="{{ $stage->id }}">

                    @foreach($leads->get($stage->id, collect()) as $lead)
                        @include('pipeline.partials.lead-card', ['lead' => $lead, 'stageColor' => $stage->color])
                    @endforeach

                    @if(($leads->get($stage->id, collect()))->isEmpty())
                        <div class="empty-state text-center py-8 text-gray-300 text-sm">
                            <p>No leads</p>
                            <p class="text-xs mt-1">Drag leads here</p>
                        </div>
                    @endif

                    @if(($stageTotals[$stage->id] ?? 0) > $leads->get($stage->id, collect())->count())
                        <button type="button" class="load-more w-full text-xs text-blue-600 hover:bg-blue-50 rounded-lg py-2"
                                data-stage-id="{{ $stage->id }}">Load more</button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <!-- Lead Quick View Modal -->
    <!-- Lead Quick View Modal -->
    <div id="lead-modal"
         x-data="{
             isOpen: false,
             loading: false,
             lead: null,

             init() {
                 window.addEventListener('open-lead-modal', (e) => {
                     this.openModal(e.detail.leadId);
                 });
             },

             async openModal(leadId) {
                 this.isOpen = true;
                 this.loading = true;
                 this.lead = null;

                 try {
                     const response = await fetch(`/pipeline/lead-card/${leadId}`, {
                         headers: {
                             'X-Requested-With': 'XMLHttpRequest',
                             'Accept': 'application/json',
                         }
                     });
                     const data = await response.json();
                     if (data.success) {
                         this.lead = data.lead;
                     }
                 } catch (error) {
                     console.error('Failed to load lead:', error);
                 } finally {
                     this.loading = false;
                 }
             },

             close() {
                 this.isOpen = false;
                 this.lead = null;
             }
         }"
         x-show="isOpen"
         x-cloak
         class="fixed inset-0 z-50"></div>
    <!-- Toast Notification -->
    <div id="toast" class="fixed bottom-6 right-6 z-50 hidden">
        <div class="bg-gray-800 text-white px-4 py-3 rounded-xl shadow-lg flex items-center gap-2 text-sm">
            <span id="toast-message"></span>
        </div>
    </div>

    @push('styles')
    <style>
        .kanban-cards {
            max-height: calc(100vh - 340px);
        }

        .lead-card {
            cursor: grab;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .lead-card:active {
            cursor: grabbing;
        }

        .lead-card.dragging {
            opacity: 0.5;
            transform: rotate(2deg);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15);
        }

        .kanban-cards.drag-over {
            background-color: #EFF6FF;
            border: 2px dashed #3B82F6;
            border-radius: 0.75rem;
        }

        .sortable-ghost {
            opacity: 0.4;
        }

        .sortable-chosen {
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
        }

        /* Hide scrollbar but allow scrolling */
        .kanban-cards::-webkit-scrollbar {
            width: 4px;
        }

        .kanban-cards::-webkit-scrollbar-track {
            background: transparent;
        }

        .kanban-cards::-webkit-scrollbar-thumb {
            background-color: #d1d5db;
            border-radius: 20px;
        }

        #kanban-board::-webkit-scrollbar {
            height: 10px;
        }

        #kanban-board::-webkit-scrollbar-track {
            background: #f3f4f6;
            border-radius: 9999px;
        }

        #kanban-board::-webkit-scrollbar-thumb {
            background-color: #9ca3af;
            border: 2px solid #f3f4f6;
            border-radius: 9999px;
        }

        #kanban-board {
            scrollbar-color: #9ca3af #f3f4f6;
            scrollbar-gutter: stable;
        }
    </style>
    @endpush

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
    <script>
        // Lead Quick View Modal
        function leadModal() {
            return {
                isOpen: false,
                loading: false,
                lead: null,

                async open(leadId) {
                    this.isOpen = true;
                    this.loading = true;
                    this.lead = null;

                    try {
                        const response = await fetch(`/pipeline/lead-card/${leadId}`, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                            }
                        });
                        const data = await response.json();
                        if (data.success) {
                            this.lead = data.lead;
                        }
                    } catch (error) {
                        console.error('Failed to load lead:', error);
                    } finally {
                        this.loading = false;
                    }
                },

                close() {
                    this.isOpen = false;
                    this.lead = null;
                }
            }
        }

        // Toast notification
        function showToast(message, duration = 3000) {
            const toast = document.getElementById('toast');
            const toastMessage = document.getElementById('toast-message');
            toastMessage.textContent = message;
            toast.classList.remove('hidden');

            setTimeout(() => {
                toast.classList.add('hidden');
            }, duration);
        }

        // Initialize Kanban Drag & Drop
        document.addEventListener('DOMContentLoaded', function () {
            const columns = document.querySelectorAll('.kanban-cards');
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            columns.forEach(column => {
                new Sortable(column, {
                    group: 'kanban',
                    animation: 200,
                    ghostClass: 'sortable-ghost',
                    chosenClass: 'sortable-chosen',
                    dragClass: 'dragging',
                    handle: '.lead-card',
                    delay: 50,
                    delayOnTouchOnly: true,
                    touchStartThreshold: 5,

                    // When drag starts
                    onStart: function (evt) {
                        document.querySelectorAll('.empty-state').forEach(el => el.style.display = 'none');
                    },

                    // When item is moved to a different list
                    onEnd: async function (evt) {
                        const leadId = evt.item.dataset.leadId;
                        const newStageId = evt.to.dataset.stageId;
                        const oldStageId = evt.from.dataset.stageId;

                        if (newStageId === oldStageId) return;

                        try {
                            const response = await fetch('{{ route("pipeline.move-lead") }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                                body: JSON.stringify({
                                    lead_id: parseInt(leadId),
                                    stage_id: parseInt(newStageId),
                                }),
                            });

                            const data = await response.json();

                            if (data.success) {
                                showToast(' ' + data.message);

                                // Update stage counts
                                if (data.stage_counts) {
                                    Object.keys(data.stage_counts).forEach(stageId => {
                                        const countEl = document.getElementById(`count-${stageId}`);
                                        if (countEl) countEl.textContent = data.stage_counts[stageId];
                                    });
                                }

                                // Update stage values
                                if (data.stage_values) {
                                    Object.keys(data.stage_values).forEach(stageId => {
                                        const valueEl = document.getElementById(`value-${stageId}`);
                                        if (valueEl) valueEl.textContent = '₹' + Number(data.stage_values[stageId]).toLocaleString('en-IN');
                                    });
                                }

                                // Update card's stage color dot
                                const newStageColor = evt.to.closest('.kanban-column').querySelector('.rounded-full')?.style.backgroundColor;
                                const cardAvatar = evt.item.querySelector('.lead-avatar');
                                if (cardAvatar && newStageColor) {
                                    cardAvatar.style.backgroundColor = newStageColor;
                                }

                                // Show/hide empty states
                                updateEmptyStates();
                            } else {
                                showToast(' Failed to move lead');
                                // Revert the drag
                                evt.from.appendChild(evt.item);
                            }
                        } catch (error) {
                            console.error('Error moving lead:', error);
                            showToast(' Network error. Please try again.');
                            evt.from.appendChild(evt.item);
                        }
                    }
                });
            });

            // Load more cards for a column
            document.getElementById('kanban-board').addEventListener('click', async function (e) {
                const btn = e.target.closest('.load-more');
                if (!btn) return;

                const column = document.getElementById('stage-' + btn.dataset.stageId);
                const offset = column.querySelectorAll('.lead-card').length;
                const params = new URLSearchParams(window.location.search);
                params.set('offset', offset);

                btn.disabled = true;
                btn.textContent = 'Loading…';
                try {
                    const res = await fetch('/pipeline/stage-cards/' + btn.dataset.stageId + '?' + params.toString(), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const data = await res.json();
                    btn.insertAdjacentHTML('beforebegin', data.html);
                    if (data.has_more) {
                        btn.disabled = false;
                        btn.textContent = 'Load more';
                    } else {
                        btn.remove();
                    }
                } catch (err) {
                    btn.disabled = false;
                    btn.textContent = 'Retry';
                }
            });

            function updateEmptyStates() {
                document.querySelectorAll('.kanban-cards').forEach(column => {
                    const cards = column.querySelectorAll('.lead-card');
                    let emptyState = column.querySelector('.empty-state');

                    if (cards.length === 0) {
                        if (!emptyState) {
                            emptyState = document.createElement('div');
                            emptyState.className = 'empty-state text-center py-8 text-gray-300 text-sm';
                            emptyState.innerHTML = '<p>No leads</p><p class="text-xs mt-1">Drag leads here</p>';
                            column.appendChild(emptyState);
                        }
                        emptyState.style.display = 'block';
                    } else if (emptyState) {
                        emptyState.style.display = 'none';
                    }
                });
            }
        });
    </script>
    @endpush
</x-app-layout>
