<x-app-layout>
    <x-slot:title>Manage Pipeline Stages</x-slot:title>

    <div class="max-w-3xl mx-auto">
        <a href="{{ route('pipeline.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-4">
            ← Back to Pipeline
        </a>

        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-xl font-bold text-gray-800"><x-icon name="settings" class="h-4 w-4 inline" /> Manage Pipeline Stages</h2>
                <p class="text-gray-500 text-sm">Add, edit, reorder, or remove stages</p>
            </div>
        </div>

        <!-- Current Stages -->
        <div class="card mb-6" x-data="stageManager()">
            <div class="p-4 border-b border-gray-100">
                <h3 class="font-semibold text-gray-800">Current Stages</h3>
                <p class="text-xs text-gray-400 mt-0.5">Drag to reorder stages</p>
            </div>

            <div id="stages-list" class="divide-y divide-gray-50">
                @foreach($stages as $stage)
                    <div class="stage-item flex items-center gap-4 p-4 hover:bg-gray-50"
                         data-stage-id="{{ $stage->id }}"
                         x-data="{ editing: false }">

                        <!-- Drag Handle -->
                        <span class="drag-handle cursor-grab text-gray-300 hover:text-gray-500">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8h16M4 16h16"/>
                            </svg>
                        </span>

                        <!-- Color Dot -->
                        <div class="w-4 h-4 rounded-full flex-shrink-0" style="background-color: {{ $stage->color }}"></div>

                        <!-- View Mode -->
                        <div x-show="!editing" class="flex-1 flex items-center justify-between">
                            <div>
                                <span class="font-medium text-gray-800">{{ $stage->name }}</span>
                                @if($stage->is_won)
                                    <span class="ml-2 badge badge-green text-xs">Won Stage</span>
                                @elseif($stage->is_lost)
                                    <span class="ml-2 badge badge-red text-xs">Lost Stage</span>
                                @elseif($stage->is_default)
                                    <span class="ml-2 badge badge-blue text-xs">Default</span>
                                @endif
                                <span class="ml-2 text-xs text-gray-400">{{ $stage->leads_count }} leads</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button @click="editing = true" class="text-xs text-blue-600 hover:text-blue-800">Edit</button>
                                @if(!$stage->is_default && $stages->count() > 2)
                                    <button @click="deleteStage({{ $stage->id }}, '{{ $stage->name }}', {{ $stage->leads_count }})"
                                            class="text-xs text-red-500 hover:text-red-700">Delete</button>
                                @endif
                            </div>
                        </div>

                        <!-- Edit Mode -->
                        <div x-show="editing" x-cloak class="flex-1">
                            <form method="POST" action="{{ route('pipeline.stages.update', $stage) }}" class="flex items-center gap-3">
                                @csrf @method('PUT')
                                <input type="color" name="color" value="{{ $stage->color }}" class="w-8 h-8 rounded cursor-pointer">
                                <input type="text" name="name" value="{{ $stage->name }}" class="input-field text-sm py-1.5 flex-1" required>
                                <label class="flex items-center gap-1 text-xs text-gray-500">
                                    <input type="checkbox" name="is_won" value="1" {{ $stage->is_won ? 'checked' : '' }} class="rounded text-green-500">
                                    Won
                                </label>
                                <label class="flex items-center gap-1 text-xs text-gray-500">
                                    <input type="checkbox" name="is_lost" value="1" {{ $stage->is_lost ? 'checked' : '' }} class="rounded text-red-500">
                                    Lost
                                </label>
                                <button type="submit" class="btn-primary btn-sm text-xs">Save</button>
                                <button type="button" @click="editing = false" class="btn-secondary btn-sm text-xs">Cancel</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Add New Stage -->
        <div class="card p-6">
            <h3 class="font-semibold text-gray-800 mb-4"><x-icon name="plus" class="h-4 w-4 inline" /> Add New Stage</h3>
            <form method="POST" action="{{ route('pipeline.stages.add') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Color</label>
                    <input type="color" name="color" value="#8B5CF6" class="w-10 h-10 rounded cursor-pointer">
                </div>
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-xs text-gray-500 mb-1">Stage Name</label>
                    <input type="text" name="name" class="input-field" placeholder="e.g., Follow-up Done" required>
                </div>
                <label class="flex items-center gap-1 text-xs text-gray-500 pb-2.5">
                    <input type="checkbox" name="is_won" value="1" class="rounded text-green-500">
                    Won Stage
                </label>
                <label class="flex items-center gap-1 text-xs text-gray-500 pb-2.5">
                    <input type="checkbox" name="is_lost" value="1" class="rounded text-red-500">
                    Lost Stage
                </label>
                <button type="submit" class="btn-primary">Add Stage</button>
            </form>
        </div>

        <!-- Delete Confirmation Modal -->
        <div id="delete-stage-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center"
             x-data="deleteStageModal()" x-show="isOpen" x-cloak>
            <div class="fixed inset-0 bg-gray-900/50" @click="close()"></div>
            <div class="relative bg-white rounded-2xl shadow-xl p-6 max-w-sm w-full mx-4 z-10">
                <h3 class="text-base font-semibold text-gray-800 mb-2">Delete Stage</h3>
                <p class="text-sm text-gray-600 mb-4">
                    Are you sure you want to delete "<span x-text="stageName" class="font-medium"></span>"?
                    <template x-if="leadsCount > 0">
                        <span class="text-red-600 font-medium">
                            This stage has <span x-text="leadsCount"></span> leads. Move them to:
                        </span>
                    </template>
                </p>
                <form :action="deleteUrl" method="POST">
                    @csrf @method('DELETE')
                    <select name="move_to_stage_id" class="input-field mb-4" required>
                        <option value="">Select stage...</option>
                        @foreach($stages as $stage)
                            <option value="{{ $stage->id }}">{{ $stage->name }}</option>
                        @endforeach
                    </select>
                    <div class="flex gap-2">
                        <button type="submit" class="btn-danger flex-1">Delete Stage</button>
                        <button type="button" @click="close()" class="btn-secondary flex-1">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
    <script>
        function stageManager() {
            return {
                init() {
                    const list = document.getElementById('stages-list');
                    if (list) {
                        new Sortable(list, {
                            animation: 200,
                            handle: '.drag-handle',
                            ghostClass: 'sortable-ghost',
                            onEnd: async function (evt) {
                                const items = list.querySelectorAll('.stage-item');
                                const stages = [];
                                items.forEach((item, index) => {
                                    stages.push({
                                        id: parseInt(item.dataset.stageId),
                                        position: index + 1,
                                    });
                                });

                                const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

                                try {
                                    await fetch('{{ route("pipeline.stages.reorder") }}', {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'X-CSRF-TOKEN': csrfToken,
                                            'Accept': 'application/json',
                                        },
                                        body: JSON.stringify({ stages }),
                                    });
                                } catch (error) {
                                    console.error('Failed to reorder:', error);
                                }
                            }
                        });
                    }
                },

                deleteStage(stageId, stageName, leadsCount) {
                    window.dispatchEvent(new CustomEvent('open-delete-stage', {
                        detail: { stageId, stageName, leadsCount }
                    }));
                }
            }
        }

        function deleteStageModal() {
            return {
                isOpen: false,
                stageId: null,
                stageName: '',
                leadsCount: 0,
                deleteUrl: '',

                init() {
                    window.addEventListener('open-delete-stage', (e) => {
                        this.stageId = e.detail.stageId;
                        this.stageName = e.detail.stageName;
                        this.leadsCount = e.detail.leadsCount;
                        this.deleteUrl = `/pipeline/stages/${e.detail.stageId}`;
                        this.isOpen = true;
                    });
                },

                close() {
                    this.isOpen = false;
                }
            }
        }
    </script>
    @endpush
</x-app-layout>