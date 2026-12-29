<x-app-layout>
    <x-slot:title>Add New Lead</x-slot:title>

    <div class="max-w-2xl mx-auto">
        <!-- Back -->
        <a href="{{ route('leads.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-4">
            ← Back to Leads
        </a>

        <div class="card p-6">
            <h2 class="text-lg font-bold text-gray-800 mb-6"><x-icon name="plus" class="h-4 w-4 inline" /> Add New Lead</h2>

            <form method="POST" action="{{ route('leads.store') }}">
                @csrf

                <div class="space-y-4">
                    <!-- Name -->
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Name <span class="text-red-500">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}"
                               class="input-field @error('name') border-red-500 @enderror"
                               placeholder="Rajesh Kumar" required>
                        @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Phone & Email (side by side) -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="phone" class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                            <input type="tel" name="phone" id="phone" value="{{ old('phone') }}"
                                   class="input-field @error('phone') border-red-500 @enderror"
                                   placeholder="9876543210" maxlength="10">
                            @error('phone') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                            <input type="email" name="email" id="email" value="{{ old('email') }}"
                                   class="input-field @error('email') border-red-500 @enderror"
                                   placeholder="rajesh@example.com">
                            @error('email') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <!-- City & State -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="city" class="block text-sm font-medium text-gray-700 mb-1">City</label>
                            <input type="text" name="city" id="city" value="{{ old('city') }}"
                                   class="input-field" placeholder="Mumbai">
                        </div>
                        <div>
                            <label for="state" class="block text-sm font-medium text-gray-700 mb-1">State</label>
                            <input type="text" name="state" id="state" value="{{ old('state') }}"
                                   class="input-field" placeholder="Maharashtra">
                        </div>
                    </div>

                    <!-- Stage & Priority -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="pipeline_stage_id" class="block text-sm font-medium text-gray-700 mb-1">Stage</label>
                            <select name="pipeline_stage_id" id="pipeline_stage_id" class="input-field">
                                @foreach($stages as $stage)
                                    <option value="{{ $stage->id }}" {{ $stage->is_default ? 'selected' : '' }}>
                                        {{ $stage->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="priority" class="block text-sm font-medium text-gray-700 mb-1">Priority</label>
                            <select name="priority" id="priority" class="input-field">
                                <option value="normal"> Normal</option>
                                <option value="hot"> Hot</option>
                                <option value="warm"> Warm</option>
                                <option value="cold"> Cold</option>
                            </select>
                        </div>
                    </div>

                    <!-- Deal Value & Assigned To -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="deal_value" class="block text-sm font-medium text-gray-700 mb-1">Deal Value (₹)</label>
                            <input type="number" name="deal_value" id="deal_value" value="{{ old('deal_value') }}"
                                   class="input-field" placeholder="50000" min="0" step="100">
                        </div>
                        @if(auth()->user()->role !== 'agent')
                        <div>
                            <label for="assigned_to" class="block text-sm font-medium text-gray-700 mb-1">Assign To</label>
                            <select name="assigned_to" id="assigned_to" class="input-field">
                                <option value="">Unassigned</option>
                                @foreach($teamMembers as $member)
                                    <option value="{{ $member->id }}" {{ $member->id === auth()->id() ? 'selected' : '' }}>
                                        {{ $member->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                    </div>

                    <!-- Source -->
                    <div>
                        <label for="source" class="block text-sm font-medium text-gray-700 mb-1">Source</label>
                        <select name="source" id="source" class="input-field">
                            <option value="manual"> Manual Entry</option>
                            <option value="meta_ad"> Meta Ad</option>
                            <option value="lead_form"> Lead Form</option>
                            <option value="other"> Other</option>
                        </select>
                    </div>

                    <!-- Tags -->
                    <div x-data="{ tags: [], newTag: '' }">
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

                    @include('leads.partials.business-fields')

                    <!-- Notes -->
                    <div>
                        <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                        <textarea name="notes" id="notes" rows="3" class="input-field" placeholder="Any additional notes about this lead...">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <!-- Buttons -->
                <div class="flex items-center gap-3 mt-6 pt-6 border-t border-gray-100">
                    <button type="submit" class="btn-primary">Save Lead</button>
                    <a href="{{ route('leads.index') }}" class="btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>