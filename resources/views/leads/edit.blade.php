<x-app-layout>
    <x-slot:title>Edit Lead</x-slot:title>

    <div class="max-w-2xl mx-auto">
        <a href="{{ route('leads.show', $lead) }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-4">
            ← Back to Lead
        </a>

        <div class="card p-6">
            <h2 class="text-lg font-bold text-gray-800 mb-6"><x-icon name="edit" class="h-4 w-4 inline" /> Edit Lead — {{ $lead->name }}</h2>

            <form method="POST" action="{{ route('leads.update', $lead) }}">
                @csrf
                @method('PUT')

                <div class="space-y-4">
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Name <span class="text-red-500">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name', $lead->name) }}"
                               class="input-field @error('name') border-red-500 @enderror" required>
                        @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="phone" class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                            <input type="tel" name="phone" id="phone" value="{{ old('phone', $lead->phone) }}"
                                   class="input-field @error('phone') border-red-500 @enderror" maxlength="10">
                            @error('phone') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                            <input type="email" name="email" id="email" value="{{ old('email', $lead->email) }}"
                                   class="input-field @error('email') border-red-500 @enderror">
                            @error('email') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="city" class="block text-sm font-medium text-gray-700 mb-1">City</label>
                            <input type="text" name="city" id="city" value="{{ old('city', $lead->city) }}" class="input-field">
                        </div>
                        <div>
                            <label for="state" class="block text-sm font-medium text-gray-700 mb-1">State</label>
                            <input type="text" name="state" id="state" value="{{ old('state', $lead->state) }}" class="input-field">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="pipeline_stage_id" class="block text-sm font-medium text-gray-700 mb-1">Stage</label>
                            <select name="pipeline_stage_id" id="pipeline_stage_id" class="input-field">
                                @foreach($stages as $stage)
                                    <option value="{{ $stage->id }}" {{ $lead->pipeline_stage_id == $stage->id ? 'selected' : '' }}>
                                        {{ $stage->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="priority" class="block text-sm font-medium text-gray-700 mb-1">Priority</label>
                            <select name="priority" id="priority" class="input-field">
                                @foreach(['normal' => '<x-icon name="circle" class="h-4 w-4 inline" /> Normal', 'hot' => '<x-icon name="circle" class="h-4 w-4 inline" /> Hot', 'warm' => '<x-icon name="circle" class="h-4 w-4 inline" /> Warm', 'cold' => '<x-icon name="circle" class="h-4 w-4 inline" /> Cold'] as $val => $label)
                                    <option value="{{ $val }}" {{ $lead->priority === $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="deal_value" class="block text-sm font-medium text-gray-700 mb-1">Deal Value (₹)</label>
                            <input type="number" name="deal_value" id="deal_value" value="{{ old('deal_value', $lead->deal_value) }}"
                                   class="input-field" min="0" step="100">
                        </div>
                        @if(auth()->user()->role !== 'agent')
                        <div>
                            <label for="assigned_to" class="block text-sm font-medium text-gray-700 mb-1">Assign To</label>
                            <select name="assigned_to" id="assigned_to" class="input-field">
                                <option value="">Unassigned</option>
                                @foreach($teamMembers as $member)
                                    <option value="{{ $member->id }}" {{ $lead->assigned_to == $member->id ? 'selected' : '' }}>
                                        {{ $member->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                    </div>

                    <!-- Tags -->
                    <div x-data="{ tags: @js($lead->tags ?? []), newTag: '' }">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tags</label>
                        <div class="flex flex-wrap gap-2 mb-2">
                            <template x-for="(tag, index) in tags" :key="index">
                                <span class="badge badge-blue flex items-center gap-1">
                                    <span x-text="tag"></span>
                                    <button type="button" @click="tags.splice(index, 1)" class="text-blue-400 hover:text-blue-600">&times;</button>
                                    <input type="hidden" name="tags[]" :value="tag">
                                </span>
                            </template>
                        </div>
                        <div class="flex gap-2">
                            <input type="text" x-model="newTag" @keydown.enter.prevent="if(newTag.trim()) { tags.push(newTag.trim()); newTag = ''; }"
                                   class="input-field flex-1" placeholder="Type a tag and press Enter">
                            <button type="button" @click="if(newTag.trim()) { tags.push(newTag.trim()); newTag = ''; }"
                                    class="btn-secondary btn-sm">Add</button>
                        </div>
                    </div>

                    <div>
                        <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                        <textarea name="notes" id="notes" rows="3" class="input-field">{{ old('notes', $lead->notes) }}</textarea>
                    </div>

                    <!-- Lost Reason (show if on lost stage) -->
                    @if($lead->stage && $lead->stage->is_lost)
                        <div>
                            <label for="lost_reason" class="block text-sm font-medium text-gray-700 mb-1">Lost Reason</label>
                            <input type="text" name="lost_reason" id="lost_reason" value="{{ old('lost_reason', $lead->lost_reason) }}"
                                   class="input-field" placeholder="e.g., Budget too low, Chose competitor">
                        </div>
                    @endif
                </div>

                <div class="flex items-center justify-between mt-6 pt-6 border-t border-gray-100">
                    <div class="flex items-center gap-3">
                        <button type="submit" class="btn-primary">Update Lead</button>
                        <a href="{{ route('leads.show', $lead) }}" class="btn-secondary">Cancel</a>
                    </div>
                    @if(auth()->user()->role !== 'agent')
                    <button type="submit" form="delete-lead-form" class="text-sm text-red-500 hover:text-red-700"><x-icon name="trash" class="h-4 w-4 inline" /> Delete</button>
                    @endif
                </div>
            </form>
            @if(auth()->user()->role !== 'agent')
            <form id="delete-lead-form" method="POST" action="{{ route('leads.destroy', $lead) }}"
                  onsubmit="return confirm('Are you sure you want to delete this lead?')">
                @csrf @method('DELETE')
            </form>
            @endif
        </div>
    </div>
</x-app-layout>