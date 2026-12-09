<x-app-layout>
    <x-slot:title>Edit Widget</x-slot:title>

    <a href="{{ route('widgets.show', $widget) }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-4">← Back</a>

    <div class="max-w-2xl mx-auto" x-data="widgetEditor(@js($widget->config), @js($widget->trigger_settings))">
        <div class="card p-6">
            <h2 class="text-lg font-bold text-gray-800 mb-4"><x-icon name="edit" class="h-4 w-4 inline" /> Edit Widget — {{ $widget->name }}</h2>
            <form method="POST" action="{{ route('widgets.update', $widget) }}">
                @csrf @method('PUT')

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Widget Name</label>
                        <input type="text" name="name" value="{{ $widget->name }}" class="input-field" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Headline</label>
                        <input type="text" x-model="config.headline" class="input-field">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <textarea x-model="config.description" class="input-field" rows="2"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Submit Button Text</label>
                        <input type="text" x-model="config.submit_text" class="input-field">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Thank You Message</label>
                        <input type="text" x-model="config.thank_you_message" class="input-field">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Fields</label>
                        <div class="space-y-2 mb-2">
                            <template x-for="(field, i) in config.fields" :key="i">
                                <div class="flex items-center gap-2 bg-gray-50 rounded-lg p-2">
                                    <input type="text" x-model="field.label" class="input-field text-sm py-1.5 flex-1">
                                    <select x-model="field.type" class="input-field text-sm py-1.5 w-24">
                                        <option value="text">Text</option>
                                        <option value="phone">Phone</option>
                                        <option value="email">Email</option>
                                    </select>
                                    <label class="flex items-center gap-1 text-xs"><input type="checkbox" x-model="field.required" class="rounded"> Req</label>
                                    <button type="button" @click="config.fields.splice(i, 1)" class="text-red-400"><x-icon name="x" class="h-4 w-4" /></button>
                                </div>
                            </template>
                        </div>
                        <button type="button" @click="config.fields.push({name:'f_'+Date.now(),label:'Field',type:'text',placeholder:'',required:false})" class="text-xs text-blue-600">+ Add</button>
                    </div>

                    <div class="grid grid-cols-4 gap-3">
                        <div><label class="text-xs text-gray-500">Button</label><input type="color" x-model="config.button_color" class="w-full h-10 rounded-lg"></div>
                        <div><label class="text-xs text-gray-500">BG</label><input type="color" x-model="config.background_color" class="w-full h-10 rounded-lg"></div>
                        <div><label class="text-xs text-gray-500">Text</label><input type="color" x-model="config.text_color" class="w-full h-10 rounded-lg"></div>
                        <div><label class="text-xs text-gray-500">Btn Text</label><input type="color" x-model="config.button_text_color" class="w-full h-10 rounded-lg"></div>
                    </div>

                    <div class="bg-gray-50 rounded-xl p-4">
                        <h4 class="text-sm font-semibold text-gray-700 mb-2">Trigger</h4>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="text-xs text-gray-500">Delay (seconds)</label>
                                <input type="number" x-model="trigger.delay_seconds" class="input-field text-sm py-1.5" min="0">
                            </div>
                            <div>
                                <label class="text-xs text-gray-500">Frequency</label>
                                <select x-model="trigger.show_frequency" class="input-field text-sm py-1.5">
                                    <option value="once_per_session">Once/session</option>
                                    <option value="once_per_day">Once/day</option>
                                    <option value="once_ever">Once ever</option>
                                    <option value="always">Always</option>
                                </select>
                            </div>
                        </div>
                        <label class="flex items-center gap-2 text-sm mt-2"><input type="checkbox" x-model="trigger.show_on_mobile" class="rounded"> Show on mobile</label>
                    </div>
                </div>

                <input type="hidden" name="config" :value="JSON.stringify(config)">
                <input type="hidden" name="trigger_settings" :value="JSON.stringify(trigger)">

                <div class="mt-6 pt-4 border-t flex justify-between">
                    <div class="flex gap-3">
                        <button type="submit" class="btn-primary">Save Changes</button>
                        <a href="{{ route('widgets.show', $widget) }}" class="btn-secondary">Cancel</a>
                    </div>
                </div>
            </form>

            <form method="POST" action="{{ route('widgets.destroy', $widget) }}" onsubmit="return confirm('Delete?')" class="mt-3 text-right">
                @csrf @method('DELETE')
                <button type="submit" class="text-sm text-red-500"><x-icon name="trash" class="h-4 w-4 inline" /> Delete</button>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        function widgetEditor(config, trigger) {
            return { config: config || {}, trigger: trigger || {} }
        }
    </script>
    @endpush
</x-app-layout>