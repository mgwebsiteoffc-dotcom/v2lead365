<x-app-layout>
    <x-slot:title>Edit Form</x-slot:title>

    <a href="{{ route('forms.show', $form) }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-4">
        ← Back to Form
    </a>

    <div class="max-w-2xl mx-auto">
        <div class="card p-6" x-data="formBuilder(@js($form->fields), @js($fieldTypes))">
            <h2 class="text-lg font-bold text-gray-800 mb-4"><x-icon name="edit" class="h-4 w-4 inline" /> Edit Form — {{ $form->name }}</h2>

            <form method="POST" action="{{ route('forms.update', $form) }}">
                @csrf @method('PUT')

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Form Name</label>
                        <input type="text" name="name" value="{{ $form->name }}" class="input-field" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Title</label>
                        <input type="text" name="title" value="{{ $form->title }}" class="input-field">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <textarea name="description" class="input-field" rows="2">{{ $form->description }}</textarea>
                    </div>

                    <!-- Fields Builder (same as create) -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Form Fields</label>
                        <div class="space-y-2 mb-3">
                            <template x-for="(field, index) in fields" :key="field.id">
                                <div class="bg-gray-50 border border-gray-200 rounded-xl p-3">
                                    <div class="flex items-center justify-between mb-2">
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs text-gray-400" x-text="fieldTypes[field.type]?.icon"></span>
                                            <span class="text-sm font-medium" x-text="field.label"></span>
                                            <span x-show="field.required" class="text-red-500 text-xs">*</span>
                                        </div>
                                        <div class="flex gap-1">
                                            <button type="button" @click="editField(index)" class="text-xs text-blue-600">Edit</button>
                                            <button type="button" @click="removeField(index)" class="text-xs text-red-500"><x-icon name="x" class="h-4 w-4" /></button>
                                        </div>
                                    </div>
                                    <div x-show="editingIndex === index" x-transition class="mt-2 pt-2 border-t space-y-2">
                                        <div class="grid grid-cols-2 gap-2">
                                            <input type="text" x-model="field.label" class="input-field text-sm py-1.5" placeholder="Label">
                                            <select x-model="field.type" class="input-field text-sm py-1.5">
                                                <template x-for="(info, tk) in fieldTypes" :key="tk">
                                                    <option :value="tk" x-text="info.label"></option>
                                                </template>
                                            </select>
                                        </div>
                                        <input type="text" x-model="field.placeholder" class="input-field text-sm py-1.5" placeholder="Placeholder">
                                        <template x-if="field.type === 'select' || field.type === 'radio'">
                                            <textarea class="input-field text-sm py-1.5" rows="3" placeholder="Options (one per line)"
                                                      x-model="field._optionsText"
                                                      @input="field.options = $el.value.split('\n').filter(o => o.trim())"
                                                      x-init="field._optionsText = (field.options || []).join('\n')"></textarea>
                                        </template>
                                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="field.required" class="rounded"> Required</label>
                                        <button type="button" @click="editingIndex = null" class="text-xs text-blue-600">Done</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <div class="flex flex-wrap gap-1">
                            <template x-for="(info, tk) in fieldTypes" :key="tk">
                                <button type="button" @click="addField(tk)" class="px-2 py-1 text-xs bg-gray-100 hover:bg-gray-200 rounded-lg" x-text="info.label"></button>
                            </template>
                        </div>
                    </div>
                    <input type="hidden" name="fields" :value="JSON.stringify(fields)">

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="text-xs text-gray-500">Button Color</label>
                            <input type="color" name="button_color" value="{{ $form->button_color }}" class="w-full h-10 rounded-lg">
                        </div>
                        <div>
                            <label class="text-xs text-gray-500">BG Color</label>
                            <input type="color" name="background_color" value="{{ $form->background_color }}" class="w-full h-10 rounded-lg">
                        </div>
                        <div>
                            <label class="text-xs text-gray-500">Text Color</label>
                            <input type="color" name="text_color" value="{{ $form->text_color }}" class="w-full h-10 rounded-lg">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Submit Button Text</label>
                        <input type="text" name="submit_button_text" value="{{ $form->submit_button_text }}" class="input-field">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Thank You Message</label>
                        <input type="text" name="thank_you_message" value="{{ $form->thank_you_message }}" class="input-field">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Redirect URL</label>
                        <input type="url" name="redirect_url" value="{{ $form->redirect_url }}" class="input-field" placeholder="https://...">
                    </div>
                </div>

                <div class="flex items-center justify-between mt-6 pt-4 border-t">
                    <div class="flex gap-3">
                        <button type="submit" class="btn-primary">Save Changes</button>
                        <a href="{{ route('forms.show', $form) }}" class="btn-secondary">Cancel</a>
                    </div>
                </div>
            </form>

            <form method="POST" action="{{ route('forms.destroy', $form) }}" class="text-right mt-3" onsubmit="return confirm('Delete this form?')">
                @csrf @method('DELETE')
                <button type="submit" class="text-sm text-red-500 hover:text-red-700"><x-icon name="trash" class="h-4 w-4 inline" /> Delete</button>
            </form>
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
                        id: crypto.randomUUID(), type, name: type + '_' + Date.now(),
                        label: info?.label || 'New Field', placeholder: '', required: false, width: 'full',
                        options: (type === 'select' || type === 'radio') ? ['Option 1', 'Option 2'] : undefined,
                        _optionsText: (type === 'select' || type === 'radio') ? 'Option 1\nOption 2' : '',
                    });
                    this.editingIndex = this.fields.length - 1;
                },
                removeField(index) { this.fields.splice(index, 1); if (this.editingIndex === index) this.editingIndex = null; },
                editField(index) { this.editingIndex = this.editingIndex === index ? null : index; },
            }
        }
    </script>
    @endpush
</x-app-layout>