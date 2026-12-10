<x-app-layout>
    <x-slot:title>Whatify Integration</x-slot:title>

    <x-integration-tabs group="whatsapp" />

    <div class="mb-6">
        <div class="flex items-center gap-3">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-green-100"><x-icon name="whatsapp" class="h-6 w-6" /></div>
            <div>
                <h2 class="text-xl font-bold text-gray-800">Whatify Integration</h2>
                <p class="text-sm text-gray-500">Send approved WhatsApp template messages via Whatify</p>
            </div>
        </div>
    </div>

    <div x-data="whatifyPage(@js($templates), @js($templatesError))" x-cloak>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Settings -->
            <div class="lg:col-span-2 space-y-6">
                <div class="card p-6">
                    <h3 class="font-semibold text-gray-800 mb-4"><x-icon name="settings" class="h-4 w-4 inline" /> API Connection</h3>

                    <form method="POST" action="{{ route('whatify.save-settings') }}">
                        @csrf

                        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-xl mb-4">
                            <div>
                                <p class="font-medium text-gray-700">Enable Whatify</p>
                                <p class="text-xs text-gray-400 mt-0.5">Allow automations and manual sends to use Whatify templates</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="is_active" value="1" class="sr-only peer"
                                       {{ ($setting?->is_active ?? true) ? 'checked' : '' }}>
                                <div class="w-11 h-6 bg-gray-200 peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                            </label>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Whatify X-API-Key
                                    <a href="https://whatify.in/api-docs" target="_blank" rel="noopener" class="text-blue-500 text-xs ml-1">API docs →</a>
                                </label>
                                <input type="password" name="api_key"
                                       class="input-field"
                                       placeholder="{{ $setting?->api_key ? '••••••••••••••••' : 'wfy_your_api_key_here' }}">
                                @if($setting?->api_key)
                                    <p class="text-xs text-green-600 mt-0.5"><x-icon name="check" class="h-4 w-4 inline" /> Key saved (leave blank to keep existing)</p>
                                @else
                                    <p class="text-xs text-gray-400 mt-0.5">Get your key from your Whatify dashboard</p>
                                @endif
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Default Template
                                    <span class="text-xs text-gray-400">(used by automations if none is chosen)</span>
                                </label>
                                <select name="default_template" class="input-field">
                                    <option value="">— None —</option>
                                    <template x-for="t in templates" :key="t.name">
                                        <option :value="t.name" x-text="t.name" :selected="t.name === '{{ $setting?->default_template }}'"></option>
                                    </template>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4 pt-4 border-t flex gap-3">
                            <button type="submit" class="btn-primary btn-sm">Save Settings</button>
                            @if($setting?->api_key)
                                <button type="button" @click="testConnection()" :disabled="testing"
                                        class="btn-secondary btn-sm flex items-center gap-1">
                                    <span x-show="!testing"><x-icon name="sliders" class="h-4 w-4 inline" /> Test Connection</span>
                                    <span x-show="testing"><x-icon name="sync" class="h-4 w-4 inline" /> Testing...</span>
                                </button>
                            @endif
                        </div>

                        <div x-show="testResult" x-cloak
                             class="mt-3 p-3 rounded-lg text-sm"
                             :class="testResult?.success ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-red-50 text-red-700 border border-red-200'"
                             x-text="testResult?.message"></div>
                    </form>
                </div>

                <!-- Templates -->
                <div class="card p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-semibold text-gray-800"><x-icon name="file-text" class="h-4 w-4 inline" /> Approved Templates</h3>
                        <button type="button" @click="refreshTemplates()" :disabled="refreshing"
                                class="text-xs text-blue-600 hover:text-blue-800 font-medium px-2 py-1 bg-blue-50 rounded-lg">
                            <span x-show="!refreshing"><x-icon name="sync" class="h-4 w-4 inline" /> Refresh</span>
                            <span x-show="refreshing"><x-icon name="sync" class="h-4 w-4 inline" /> Refreshing...</span>
                        </button>
                    </div>

                    <div x-show="templatesError" x-cloak class="mb-3 p-3 rounded-lg text-sm bg-orange-50 text-orange-700 border border-orange-200" x-text="templatesError"></div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-3" x-show="templates.length > 0">
                        <template x-for="t in templates" :key="t.name">
                            <div class="border border-gray-200 rounded-xl p-3">
                                <div class="flex items-center justify-between mb-1">
                                    <p class="font-medium text-gray-800 text-sm" x-text="t.name"></p>
                                    <span class="text-xs px-2 py-0.5 rounded-full font-medium"
                                          :class="{
                                              'bg-green-100 text-green-700': t.status === 'approved',
                                              'bg-yellow-100 text-yellow-700': t.status === 'pending',
                                              'bg-red-100 text-red-700': t.status === 'rejected',
                                          }"
                                          x-text="t.status"></span>
                                </div>
                                <p class="text-xs text-gray-400 mb-2" x-text="t.category + (t.language ? ' · ' + t.language : '')"></p>
                                <p class="text-xs text-gray-600 bg-gray-50 rounded-lg p-2 mb-2" x-show="t.body" x-text="t.body"></p>
                                <button type="button" @click="useTemplate(t)" x-show="t.status === 'approved'"
                                        class="text-xs text-blue-600 hover:text-blue-800 font-medium">
                                    Use in Test Send ↓
                                </button>
                            </div>
                        </template>
                    </div>

                    <div x-show="templates.length === 0 && !templatesError" class="text-center py-6 bg-gray-50 rounded-xl border-2 border-dashed border-gray-200">
                        <p class="text-gray-500 text-sm">No templates yet</p>
                        <p class="text-xs text-gray-400 mt-1">Save your API key above, then create a template on Whatify</p>
                    </div>

                    <div class="mt-4 p-4 bg-blue-50 border border-blue-100 rounded-xl">
                        <p class="text-sm text-blue-800 font-medium mb-1">Need a different template?</p>
                        <p class="text-xs text-blue-600 mb-2">Create it on Whatify. Once it's approved, click "Refresh" above and it will appear here. Note: templates with dynamic button variables aren't supported — only static buttons are sent as-is.</p>
                        <a href="https://whatify.in" target="_blank" rel="noopener" class="btn-primary btn-sm text-xs">
                            + Create Template on Whatify →
                        </a>
                    </div>
                </div>

                <!-- Test Send -->
                <div class="card p-6" id="test-send">
                    <h3 class="font-semibold text-gray-800 mb-1"><x-icon name="sliders" class="h-4 w-4 inline" /> Test Send</h3>
                    <p class="text-sm text-gray-500 mb-4">Send an approved template to any phone number to verify everything works</p>

                    <div class="space-y-3">
                        <div>
                            <label class="text-xs text-gray-500 font-medium">Template</label>
                            <select x-model="sendForm.template_name" class="input-field text-sm py-2">
                                <option value="">Select an approved template...</option>
                                <template x-for="t in approvedTemplates" :key="t.name">
                                    <option :value="t.name" x-text="t.name"></option>
                                </template>
                            </select>
                        </div>

                        <div x-show="selectedTemplate" class="p-2 bg-gray-50 rounded-lg text-xs text-gray-600" x-cloak>
                            <p x-show="selectedTemplate?.body" x-text="selectedTemplate?.body"></p>
                            <p class="mt-1 text-gray-400" x-text="bodyVarCount > 0 ? 'Needs ' + bodyVarCount + ' body variable(s) in order' : 'No body variables needed'"></p>
                        </div>

                        <div>
                            <label class="text-xs text-gray-500 font-medium">Phone (with country code)</label>
                            <input type="text" x-model="sendForm.phone" class="input-field text-sm py-2" placeholder="919876543210">
                        </div>
                        <div>
                            <label class="text-xs text-gray-500 font-medium">Body Variables <span class="text-gray-400">(comma-separated, in order)</span></label>
                            <input type="text" x-model="sendForm.body_params_text" class="input-field text-sm py-2" placeholder="John, ORD-1234">
                        </div>
                        <div x-show="headerVarNeeded" x-cloak>
                            <label class="text-xs text-gray-500 font-medium">Header Variable</label>
                            <input type="text" x-model="sendForm.header_param" class="input-field text-sm py-2" placeholder="Value for header @{{1}}">
                        </div>
                        <button type="button" @click="sendTest()" :disabled="sending || !sendForm.template_name || !sendForm.phone"
                                class="btn-primary btn-sm text-xs" :class="{ 'opacity-50 cursor-not-allowed': sending || !sendForm.template_name || !sendForm.phone }">
                            <span x-show="!sending"><x-icon name="upload" class="h-4 w-4 inline" /> Send Test Message</span>
                            <span x-show="sending"><x-icon name="sync" class="h-4 w-4 inline" /> Sending...</span>
                        </button>

                        <div x-show="sendResult" x-cloak
                             class="p-3 rounded-lg text-sm"
                             :class="sendResult?.success ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-red-50 text-red-700 border border-red-200'"
                             x-text="sendResult?.message"></div>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                @if($balance !== null)
                    <div class="card p-5 text-center">
                        <p class="text-xs text-gray-500 mb-1"><x-icon name="wallet" class="h-4 w-4 inline" /> Wallet Balance</p>
                        <p class="text-2xl font-bold text-gray-800">{{ number_format($balance, 2) }}</p>
                        @if($balance < 10)
                            <p class="text-xs text-orange-500 mt-1">Low balance — sends may fail with insufficient balance errors</p>
                        @endif
                    </div>
                @endif

                <div class="card p-5">
                    <h3 class="font-semibold text-gray-800 mb-3"><x-icon name="workflow" class="h-4 w-4 inline" /> Use in Automations</h3>
                    <p class="text-xs text-gray-500 mb-3">
                        Once connected, add a "Send Whatify Template" action to any automation to message leads automatically as they move through your pipeline.
                    </p>
                    <a href="{{ route('automations.index') }}" class="btn-secondary btn-sm text-xs w-full text-center block">
                        Go to Automations →
                    </a>
                </div>

                <div class="card p-5">
                    <h3 class="font-semibold text-gray-800 mb-3"><x-icon name="book-open" class="h-4 w-4 inline" /> Setup Guide</h3>
                    <ol class="space-y-3 text-xs text-gray-600">
                        <li class="flex gap-2">
                            <span class="w-5 h-5 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center font-bold flex-shrink-0 text-xs">1</span>
                            <span>Sign up at <a href="https://whatify.in" target="_blank" rel="noopener" class="text-blue-500 underline">whatify.in</a> and generate an X-API-Key</span>
                        </li>
                        <li class="flex gap-2">
                            <span class="w-5 h-5 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center font-bold flex-shrink-0 text-xs">2</span>
                            <span>Paste the key above and click Save Settings</span>
                        </li>
                        <li class="flex gap-2">
                            <span class="w-5 h-5 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center font-bold flex-shrink-0 text-xs">3</span>
                            <span>Click Test Connection to confirm it's working</span>
                        </li>
                        <li class="flex gap-2">
                            <span class="w-5 h-5 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center font-bold flex-shrink-0 text-xs">4</span>
                            <span>Approved templates show up automatically below</span>
                        </li>
                        <li class="flex gap-2">
                            <span class="w-5 h-5 bg-green-100 text-green-600 rounded-full flex items-center justify-center font-bold flex-shrink-0 text-xs"><x-icon name="check" class="h-4 w-4" /></span>
                            <span>Use them in a Test Send or in an Automation action</span>
                        </li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function whatifyPage(initialTemplates, initialError) {
            return {
                templates: initialTemplates || [],
                templatesError: initialError || null,
                testing: false,
                testResult: null,
                refreshing: false,
                sending: false,
                sendResult: null,
                sendForm: { template_name: '', phone: '', body_params_text: '', header_param: '' },

                get approvedTemplates() {
                    return this.templates.filter(t => t.status === 'approved');
                },

                get selectedTemplate() {
                    return this.templates.find(t => t.name === this.sendForm.template_name) || null;
                },

                countPlaceholders(text) {
                    if (!text) return 0;
                    const matches = String(text).match(/\{\{\d+\}\}/g);
                    return matches ? new Set(matches).size : 0;
                },

                get bodyVarCount() {
                    return this.countPlaceholders(this.selectedTemplate?.body);
                },

                get headerVarNeeded() {
                    return this.countPlaceholders(this.selectedTemplate?.header) > 0;
                },

                useTemplate(t) {
                    this.sendForm.template_name = t.name;
                    document.getElementById('test-send')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                },

                async testConnection() {
                    this.testing = true;
                    this.testResult = null;
                    try {
                        const response = await fetch('{{ route("whatify.test") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json',
                            },
                        });
                        this.testResult = await response.json();
                    } catch (err) {
                        this.testResult = { success: false, message: 'Network error. Please try again.' };
                    } finally {
                        this.testing = false;
                    }
                },

                async refreshTemplates() {
                    this.refreshing = true;
                    try {
                        const response = await fetch('{{ route("whatify.templates") }}', {
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json',
                            },
                        });
                        const data = await response.json();
                        if (data.success) {
                            this.templates = data.templates;
                            this.templatesError = null;
                        } else {
                            this.templatesError = data.message;
                        }
                    } catch (err) {
                        this.templatesError = 'Network error. Please try again.';
                    } finally {
                        this.refreshing = false;
                    }
                },

                async sendTest() {
                    this.sending = true;
                    this.sendResult = null;
                    const bodyParams = this.sendForm.body_params_text
                        ? this.sendForm.body_params_text.split(',').map(s => s.trim()).filter(s => s.length)
                        : [];

                    try {
                        const response = await fetch('{{ route("whatify.send") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({
                                phone: this.sendForm.phone,
                                template_name: this.sendForm.template_name,
                                body_params: bodyParams,
                                header_params: this.sendForm.header_param ? [this.sendForm.header_param] : [],
                            }),
                        });
                        this.sendResult = await response.json();
                    } catch (err) {
                        this.sendResult = { success: false, message: 'Network error. Please try again.' };
                    } finally {
                        this.sending = false;
                    }
                },
            }
        }
    </script>
    @endpush
</x-app-layout>
