<x-app-layout>
    <x-slot:title>Create Form</x-slot:title>

    <a href="{{ route('forms.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-4">
        ← Back to Forms
    </a>

    <div x-data="formBuilder(@js($defaultFields), @js($fieldTypes))" class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- Left: Builder -->
        <div class="space-y-6">
            <div class="card p-6">
                <h2 class="text-lg font-bold text-gray-800 mb-4"><x-icon name="file-text" class="h-4 w-4 inline" /> Create Lead Form</h2>

                <!-- Template Selection -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Start from template</label>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach($templates as $key => $tpl)
                            <a href="{{ route('forms.create', ['template' => $key]) }}"
                               class="p-3 border-2 rounded-xl text-center text-sm transition-colors
                                      {{ $template === $key ? 'border-blue-500 bg-blue-50 text-blue-700' : 'border-gray-200 hover:border-gray-300' }}">
                                {{ $tpl['name'] }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <form method="POST" action="{{ route('forms.store') }}">
                    @csrf

                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Form Name <span class="text-red-500">*</span></label>
                            <input type="text" name="name" value="{{ old('name') }}" class="input-field"
                                   placeholder="e.g., Contact Form, Property Enquiry" required>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Form Title</label>
                            <input type="text" name="title" value="{{ old('title') }}" class="input-field"
                                   placeholder="e.g., Get a Free Quote">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                            <textarea name="description" class="input-field" rows="2"
                                      placeholder="Brief description shown above the form">{{ old('description') }}</textarea>
                        </div>

                        <!-- Fields Builder -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Form Fields</label>

                            <div id="fields-list" class="space-y-2 mb-3">
                                <template x-for="(field, index) in fields" :key="field.id">
                                    <div class="bg-gray-50 border border-gray-200 rounded-xl p-3">
                                        <div class="flex items-center justify-between mb-2">
                                            <div class="flex items-center gap-2">
                                                <span class="cursor-grab text-gray-300"><x-icon name="menu" class="h-4 w-4" /></span>
                                                <span class="text-xs text-gray-400" x-text="fieldTypes[field.type]?.icon || ''"></span>
                                                <span class="text-sm font-medium text-gray-700" x-text="field.label"></span>
                                                <span x-show="field.required" class="text-red-500 text-xs">*</span>
                                            </div>
                                            <div class="flex items-center gap-1">
                                                <button type="button" @click="editField(index)" class="text-xs text-blue-600 hover:text-blue-800">Edit</button>
                                                <button type="button" @click="removeField(index)" class="text-xs text-red-500 hover:text-red-700"><x-icon name="x" class="h-4 w-4" /></button>
                                            </div>
                                        </div>

                                        <!-- Inline Edit -->
                                        <div x-show="editingIndex === index" x-transition class="mt-2 pt-2 border-t border-gray-200 space-y-2">
                                            <div class="grid grid-cols-2 gap-2">
                                                <div>
                                                    <label class="text-xs text-gray-500">Label</label>
                                                    <input type="text" x-model="field.label" class="input-field text-sm py-1.5">
                                                </div>
                                                <div>
                                                    <label class="text-xs text-gray-500">Type</label>
                                                    <select x-model="field.type" class="input-field text-sm py-1.5">
                                                        <template x-for="(info, typeKey) in fieldTypes" :key="typeKey">
                                                            <option :value="typeKey" x-text="info.label"></option>
                                                        </template>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="grid grid-cols-2 gap-2">
                                                <div>
                                                    <label class="text-xs text-gray-500">Placeholder</label>
                                                    <input type="text" x-model="field.placeholder" class="input-field text-sm py-1.5">
                                                </div>
                                                <div>
                                                    <label class="text-xs text-gray-500">Width</label>
                                                    <select x-model="field.width" class="input-field text-sm py-1.5">
                                                        <option value="full">Full Width</option>
                                                        <option value="half">Half Width</option>
                                                    </select>
                                                </div>
                                            </div>

                                            <!-- Options for select/radio -->
                                            <template x-if="field.type === 'select' || field.type === 'radio'">
                                                <div>
                                                    <label class="text-xs text-gray-500">Options (one per line)</label>
                                                    <textarea class="input-field text-sm py-1.5" rows="3"
                                                              x-model="field._optionsText"
                                                              @input="field.options = $el.value.split('\n').filter(o => o.trim())"
                                                              x-init="field._optionsText = (field.options || []).join('\n')"></textarea>
                                                </div>
                                            </template>

                                            <label class="flex items-center gap-2 text-sm text-gray-600">
                                                <input type="checkbox" x-model="field.required" class="rounded text-blue-600">
                                                Required field
                                            </label>

                                            <button type="button" @click="editingIndex = null" class="text-xs text-blue-600">Done editing</button>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- Add Field Button -->
                            <div class="flex flex-wrap gap-1">
                                <template x-for="(info, typeKey) in fieldTypes" :key="typeKey">
                                    <button type="button" @click="addField(typeKey)"
                                            class="px-2 py-1 text-xs bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-lg transition-colors"
                                            x-text="info.label">
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- Hidden JSON field -->
                        <input type="hidden" name="fields" :value="JSON.stringify(fields)">

                        <!-- Styling -->
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">Button Color</label>
                                <input type="color" name="button_color" value="#3B82F6" class="w-full h-10 rounded-lg cursor-pointer">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">BG Color</label>
                                <input type="color" name="background_color" value="#FFFFFF" class="w-full h-10 rounded-lg cursor-pointer">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">Text Color</label>
                                <input type="color" name="text_color" value="#1F2937" class="w-full h-10 rounded-lg cursor-pointer">
                            </div>
                        </div>

                        <!-- After Submit -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Submit Button Text</label>
                            <input type="text" name="submit_button_text" value="Submit" class="input-field">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Thank You Message</label>
                            <input type="text" name="thank_you_message"
                                   value="Thank you! We'll get back to you soon."
                                   class="input-field">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Redirect URL (optional)</label>
                            <input type="url" name="redirect_url" class="input-field"
                                   placeholder="https://yoursite.com/thank-you">
                        </div>
                    </div>

                    <div class="mt-6 pt-4 border-t border-gray-100 flex gap-3">
                        <button type="submit" class="btn-primary">Create Form</button>
                        <a href="{{ route('forms.index') }}" class="btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Right: Live Preview -->
        <div class="lg:sticky lg:top-24 lg:self-start">
            <div class="card p-6">
                <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-4"><x-icon name="smartphone" class="h-4 w-4 inline" /> Live Preview</h3>
                <div class="bg-gray-50 rounded-xl p-6 border border-gray-200 min-h-[400px]">
                    @include('forms.partials.preview')
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function formBuilder(initialFields, fieldTypes) {
            return {
                fields: initialFields || [],
                fieldTypes: fieldTypes,
                editingIndex: null,

                addField(type) {
                    const info = this.fieldTypes[type];
                    this.fields.push({
                        id: crypto.randomUUID(),
                        type: type,
                        name: type + '_' + Date.now(),
                        label: info?.label || 'New Field',
                        placeholder: '',
                        required: false,
                        width: 'full',
                        options: (type === 'select' || type === 'radio') ? ['Option 1', 'Option 2'] : undefined,
                        _optionsText: (type === 'select' || type === 'radio') ? 'Option 1\nOption 2' : '',
                    });
                    this.editingIndex = this.fields.length - 1;
                },

                removeField(index) {
                    this.fields.splice(index, 1);
                    if (this.editingIndex === index) this.editingIndex = null;
                },

                editField(index) {
                    this.editingIndex = this.editingIndex === index ? null : index;
                },
            }
        }
    </script>
    @endpush
</x-app-layout>