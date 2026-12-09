<x-app-layout>
    <x-slot:title>Create Widget</x-slot:title>

    <a href="{{ route('widgets.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-4">
        ← Back to Widgets
    </a>

    <div class="max-w-2xl mx-auto" x-data="widgetBuilder('{{ $type }}')">
        <div class="card p-6">
            <h2 class="text-lg font-bold text-gray-800 mb-4">
                <x-icon name="image" class="h-4 w-4 inline" /> Create {{ str_replace('_', ' ', ucfirst($type)) }}
            </h2>

            <!-- Type Selection -->
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">Widget Type</label>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                    @foreach(['entry_popup' => '<x-icon name="sparkles" class="h-4 w-4 inline" /> Entry Popup', 'exit_popup' => '<x-icon name="arrow-right" class="h-4 w-4 inline" /> Exit Popup', 'floating_button' => '<x-icon name="message-circle" class="h-4 w-4 inline" /> Floating', 'slide_in_bar' => '<x-icon name="megaphone" class="h-4 w-4 inline" /> Slide Bar'] as $t => $label)
                        <a href="{{ route('widgets.create', ['type' => $t]) }}"
                           class="p-3 border-2 rounded-xl text-center text-sm transition-colors
                                  {{ $type === $t ? 'border-blue-500 bg-blue-50 text-blue-700' : 'border-gray-200 hover:border-gray-300' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            <form method="POST" action="{{ route('widgets.store') }}">
                @csrf
                <input type="hidden" name="type" value="{{ $type }}">

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Widget Name</label>
                        <input type="text" name="name" x-model="name" class="input-field"
                               placeholder="e.g., Welcome Offer Popup" required>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Headline</label>
                        <input type="text" x-model="config.headline" class="input-field"
                               placeholder="<x-icon name="sparkles" class="h-4 w-4 inline" /> Welcome!">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <textarea x-model="config.description" class="input-field" rows="2"
                                  placeholder="Get 20% OFF on your first order!"></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Submit Button Text</label>
                        <input type="text" x-model="config.submit_text" class="input-field">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Thank You Message</label>
                        <input type="text" x-model="config.thank_you_message" class="input-field">
                    </div>

                    <!-- Fields -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Form Fields</label>
                        <div class="space-y-2 mb-2">
                            <template x-for="(field, index) in config.fields" :key="index">
                                <div class="flex items-center gap-2 bg-gray-50 rounded-lg p-2">
                                    <input type="text" x-model="field.label" class="input-field text-sm py-1.5 flex-1" placeholder="Label">
                                    <select x-model="field.type" class="input-field text-sm py-1.5 w-24">
                                        <option value="text">Text</option>
                                        <option value="phone">Phone</option>
                                        <option value="email">Email</option>
                                    </select>
                                    <label class="flex items-center gap-1 text-xs whitespace-nowrap">
                                        <input type="checkbox" x-model="field.required" class="rounded text-blue-600">
                                        Req
                                    </label>
                                    <button type="button" @click="config.fields.splice(index, 1)" class="text-red-400 hover:text-red-600"><x-icon name="x" class="h-4 w-4" /></button>
                                </div>
                            </template>
                        </div>
                        <button type="button" @click="config.fields.push({name: 'field_' + Date.now(), label: 'New Field', type: 'text', placeholder: '', required: false})"
                                class="text-xs text-blue-600 hover:text-blue-800">+ Add Field</button>
                    </div>

                    <!-- Colors -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        <div>
                            <label class="text-xs text-gray-500">Button Color</label>
                            <input type="color" x-model="config.button_color" class="w-full h-10 rounded-lg cursor-pointer">
                        </div>
                        <div>
                            <label class="text-xs text-gray-500">BG Color</label>
                            <input type="color" x-model="config.background_color" class="w-full h-10 rounded-lg cursor-pointer">
                        </div>
                        <div>
                            <label class="text-xs text-gray-500">Text Color</label>
                            <input type="color" x-model="config.text_color" class="w-full h-10 rounded-lg cursor-pointer">
                        </div>
                        <div>
                            <label class="text-xs text-gray-500">Btn Text</label>
                            <input type="color" x-model="config.button_text_color" class="w-full h-10 rounded-lg cursor-pointer">
                        </div>
                    </div>

                    <!-- Trigger Settings -->
                    <div class="bg-gray-50 rounded-xl p-4">
                        <h4 class="text-sm font-semibold text-gray-700 mb-3"><x-icon name="bolt" class="h-4 w-4 inline" /> Trigger Settings</h4>

                        @if($type === 'entry_popup')
                            <div class="mb-3">
                                <label class="text-xs text-gray-500">Show after (seconds)</label>
                                <input type="number" x-model="trigger.delay_seconds" class="input-field text-sm py-1.5" min="0" max="60">
                            </div>
                        @endif

                        <div class="mb-3">
                            <label class="text-xs text-gray-500">Show Frequency</label>
                            <select x-model="trigger.show_frequency" class="input-field text-sm py-1.5">
                                <option value="once_per_session">Once per session</option>
                                <option value="once_per_day">Once per day</option>
                                <option value="once_ever">Once ever</option>
                                <option value="always">Every page load</option>
                            </select>
                        </div>

                        <label class="flex items-center gap-2 text-sm text-gray-600">
                            <input type="checkbox" x-model="trigger.show_on_mobile" class="rounded text-blue-600">
                            Show on mobile devices
                        </label>
                    </div>
                </div>

                <!-- Hidden JSON -->
                <input type="hidden" name="config" :value="JSON.stringify(config)">
                <input type="hidden" name="trigger_settings" :value="JSON.stringify(trigger)">

                <div class="mt-6 pt-4 border-t flex gap-3">
                    <button type="submit" class="btn-primary">Create Widget</button>
                    <a href="{{ route('widgets.index') }}" class="btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        function widgetBuilder(type) {
            const defaultConfigs = {
                entry_popup: {
                    headline: 'Welcome!', description: 'Get 20% OFF on your first order!',
                    submit_text: 'Claim Offer ', thank_you_message: 'Thank you! We\'ll contact you soon.',
                    background_color: '#FFFFFF', text_color: '#1F2937',
                    button_color: '#3B82F6', button_text_color: '#FFFFFF',
                    fields: [
                        { name: 'name', label: 'Name', type: 'text', placeholder: 'Your name', required: true },
                        { name: 'phone', label: 'Phone', type: 'phone', placeholder: '9876543210', required: true },
                    ]
                },
                exit_popup: {
                    headline: 'Wait!', description: 'Before you go... Get a FREE consultation worth ₹2,999!',
                    submit_text: 'Yes, I Want It!', thank_you_message: 'Great! We\'ll call you soon.',
                    background_color: '#FFFFFF', text_color: '#1F2937',
                    button_color: '#EF4444', button_text_color: '#FFFFFF',
                    fields: [
                        { name: 'name', label: 'Name', type: 'text', placeholder: 'Your name', required: true },
                        { name: 'phone', label: 'Phone', type: 'phone', placeholder: '9876543210', required: true },
                    ]
                },
                floating_button: {
                    headline: 'Need Help?', description: 'Chat with our team',
                    submit_text: 'Send', thank_you_message: 'We\'ll get back to you!',
                    background_color: '#FFFFFF', text_color: '#1F2937',
                    button_color: '#10B981', button_text_color: '#FFFFFF',
                    fields: [
                        { name: 'name', label: 'Name', type: 'text', placeholder: 'Your name', required: true },
                        { name: 'phone', label: 'Phone', type: 'phone', placeholder: '9876543210', required: true },
                        { name: 'message', label: 'Message', type: 'text', placeholder: 'How can we help?', required: false },
                    ]
                },
                slide_in_bar: {
                    headline: 'Book a Free Call', description: '',
                    submit_text: 'Book Now', thank_you_message: 'We\'ll call you!',
                    background_color: '#1F2937', text_color: '#FFFFFF',
                    button_color: '#3B82F6', button_text_color: '#FFFFFF',
                    fields: [
                        { name: 'name', label: 'Name', type: 'text', placeholder: 'Name', required: true },
                        { name: 'phone', label: 'Phone', type: 'phone', placeholder: 'Phone', required: true },
                    ]
                }
            };

            const defaultTriggers = {
                entry_popup: { trigger_type: 'time_delay', delay_seconds: 3, show_frequency: 'once_per_session', show_on_mobile: true },
                exit_popup: { trigger_type: 'exit_intent', delay_seconds: 0, show_frequency: 'once_per_session', show_on_mobile: true },
                floating_button: { trigger_type: 'immediate', delay_seconds: 0, show_frequency: 'always', show_on_mobile: true },
                slide_in_bar: { trigger_type: 'scroll_percent', scroll_percent: 50, show_frequency: 'once_per_session', show_on_mobile: true },
            };

            return {
                name: '',
                config: defaultConfigs[type] || defaultConfigs.entry_popup,
                trigger: defaultTriggers[type] || defaultTriggers.entry_popup,
            }
        }
    </script>
    @endpush
</x-app-layout>