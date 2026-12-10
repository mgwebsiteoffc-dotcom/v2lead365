<x-app-layout>
    <x-slot:title>AiSensy Integration</x-slot:title>

    <x-integration-tabs group="whatsapp" />

    <div class="mb-6">
        <div class="flex items-center gap-3">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-green-100"><x-icon name="message-circle" class="h-6 w-6" /></div>
            <div>
                <h2 class="text-xl font-bold text-gray-800">AiSensy Integration</h2>
                <p class="text-sm text-gray-500">Send approved WhatsApp templates through AiSensy API Campaigns</p>
            </div>
        </div>
    </div>

    <div x-data="aisensyPage({
            campaigns: @js(collect($setting?->campaigns ?? [])->map(fn ($c) => is_array($c) ? $c : ['name' => $c, 'status' => null, 'type' => 'API'])->values()),
            defaultCampaign: @js($setting?->default_campaign),
            hasCredentials: @js((bool) ($setting?->api_key && $setting?->project_id)),
         })" x-cloak>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Settings -->
            <div class="lg:col-span-2 space-y-6">
                <div class="card p-6">
                    <h3 class="font-semibold text-gray-800 mb-4"><x-icon name="settings" class="h-4 w-4 inline" /> API Connection</h3>

                    <form method="POST" action="{{ route('aisensy.save-settings') }}">
                        @csrf

                        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-xl mb-4">
                            <div>
                                <p class="font-medium text-gray-700">Enable AiSensy</p>
                                <p class="text-xs text-gray-400 mt-0.5">Allow automations and manual sends to use AiSensy campaigns</p>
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
                                    AiSensy API Key
                                    <a href="https://aisensy.stoplight.io/docs/project-api" target="_blank" rel="noopener" class="text-blue-500 text-xs ml-1">API docs →</a>
                                </label>
                                <input type="password" name="api_key" class="input-field"
                                       placeholder="{{ $setting?->api_key ? '••••••••••••••••' : 'Paste your AiSensy API key' }}">
                                @if($setting?->api_key)
                                    <p class="text-xs text-green-600 mt-0.5"><x-icon name="check" class="h-4 w-4 inline" /> Key saved (leave blank to keep existing)</p>
                                @else
                                    <p class="text-xs text-gray-400 mt-0.5">Open your project on AiSensy → Manage → API Key</p>
                                @endif
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Project ID
                                </label>
                                <input type="text" name="project_id" class="input-field font-mono text-sm"
                                       value="{{ $setting?->project_id }}"
                                       placeholder="e.g. 6245d025fcb7966c46294618">
                                <p class="text-xs text-gray-400 mt-0.5">
                                    Open your project on <span class="font-medium">app.aisensy.com</span> and copy the ID from the URL —
                                    <span class="font-mono">app.aisensy.com/project/<span class="text-gray-600">&lt;project-id&gt;</span>/…</span>
                                </p>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block text-sm font-medium text-gray-700">
                                        Default Campaign <span class="text-xs text-gray-400">(used by automations if none is chosen)</span>
                                    </label>
                                    <button type="button" @click="refreshCampaigns()" :disabled="loadingCampaigns || !hasCredentials"
                                            class="text-xs text-blue-600 hover:underline disabled:text-gray-300 disabled:no-underline flex items-center gap-1">
                                        <span x-show="!loadingCampaigns"><x-icon name="sync" class="h-4 w-4 inline" /> Refresh campaigns</span>
                                        <span x-show="loadingCampaigns">Loading…</span>
                                    </button>
                                </div>
                                <select name="default_campaign" class="input-field" x-model="defaultCampaign">
                                    <option value="">— None —</option>
                                    <template x-for="c in campaigns" :key="c.name">
                                        <option :value="c.name" x-text="c.status ? `${c.name} (${c.status})` : c.name"></option>
                                    </template>
                                    <template x-if="defaultCampaign && !campaignNames.includes(defaultCampaign)">
                                        <option :value="defaultCampaign" x-text="`${defaultCampaign} (not in list)`"></option>
                                    </template>
                                </select>
                                <p x-show="campaignError" x-cloak class="text-xs text-red-500 mt-0.5" x-text="campaignError"></p>
                                <p x-show="!campaignError && !hasCredentials" class="text-xs text-gray-400 mt-0.5">
                                    Save your API key and Project ID, then refresh to pull your Live API campaigns.
                                </p>
                                <p x-show="!campaignError && hasCredentials" class="text-xs text-gray-400 mt-0.5">
                                    <span x-text="campaigns.length"></span> campaign(s) loaded. Campaigns are pulled from
                                    <span class="font-mono">GET /project/{id}/campaign/api</span>.
                                </p>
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

                <!-- Test Send -->
                <div class="card p-6" id="test-send">
                    <h3 class="font-semibold text-gray-800 mb-1"><x-icon name="sliders" class="h-4 w-4 inline" /> Test Send</h3>
                    <p class="text-sm text-gray-500 mb-4">Send a campaign template to any phone number to verify everything works</p>

                    <div class="space-y-3">
                        <div>
                            <label class="text-xs text-gray-500 font-medium">Campaign</label>
                            <select x-model="sendForm.campaign_name" class="input-field text-sm py-2">
                                <option value="">— Select a campaign —</option>
                                <template x-for="c in campaigns" :key="c.name">
                                    <option :value="c.name" x-text="c.status ? `${c.name} (${c.status})` : c.name"></option>
                                </template>
                            </select>
                            <template x-if="selectedCampaign?.template?.body">
                                <p class="text-xs text-gray-500 bg-gray-50 rounded-lg p-2 mt-1 whitespace-pre-line" x-text="selectedCampaign.template.body"></p>
                            </template>
                            <p x-show="selectedCampaign?.template?.param_count" class="text-xs text-gray-400 mt-1">
                                This template needs <span class="font-medium" x-text="selectedCampaign?.template?.param_count"></span> parameter(s), in order.
                            </p>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="text-xs text-gray-500 font-medium">Phone Number (with country code)</label>
                                <input type="text" x-model="sendForm.phone_number" class="input-field text-sm py-2" placeholder="919876543210">
                            </div>
                            <div>
                                <label class="text-xs text-gray-500 font-medium">User Name</label>
                                <input type="text" x-model="sendForm.user_name" class="input-field text-sm py-2" placeholder="Ashutosh">
                            </div>
                        </div>
                        <div>
                            <label class="text-xs text-gray-500 font-medium">Template Params <span class="text-gray-400">(comma-separated, in order → @{{1}}, @{{2}}, ...)</span></label>
                            <input type="text" x-model="sendForm.params_text" class="input-field text-sm py-2" placeholder="Ashutosh, ORD12345, ₹1,500">
                        </div>
                        <button type="button" @click="sendTest()" :disabled="sending || !sendForm.campaign_name || !sendForm.phone_number"
                                class="btn-primary btn-sm text-xs" :class="{ 'opacity-50 cursor-not-allowed': sending || !sendForm.campaign_name || !sendForm.phone_number }">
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
                <div class="card p-5">
                    <h3 class="font-semibold text-gray-800 mb-3"><x-icon name="workflow" class="h-4 w-4 inline" /> Use in Automations</h3>
                    <p class="text-xs text-gray-500 mb-3">
                        Once connected, add a "Send AiSensy Campaign" action to any automation to message leads automatically as they move through your pipeline.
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
                            <span>Verify your WhatsApp Business API and get a template <b>approved</b> in AiSensy</span>
                        </li>
                        <li class="flex gap-2">
                            <span class="w-5 h-5 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center font-bold flex-shrink-0 text-xs">2</span>
                            <span>Create an <b>API Campaign</b> for that template and set it <b>Live</b></span>
                        </li>
                        <li class="flex gap-2">
                            <span class="w-5 h-5 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center font-bold flex-shrink-0 text-xs">3</span>
                            <span>From <b>Manage → API Key</b> copy the key, and copy the <b>Project ID</b> from the project URL</span>
                        </li>
                        <li class="flex gap-2">
                            <span class="w-5 h-5 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center font-bold flex-shrink-0 text-xs">4</span>
                            <span>Paste both above and Save — campaigns load automatically</span>
                        </li>
                        <li class="flex gap-2">
                            <span class="w-5 h-5 bg-green-100 text-green-600 rounded-full flex items-center justify-center font-bold flex-shrink-0 text-xs"><x-icon name="check" class="h-4 w-4" /></span>
                            <span>Run a Test Send, then use the campaign in an Automation action</span>
                        </li>
                    </ol>
                </div>

                <div class="card p-5 text-xs text-gray-500">
                    <p class="font-medium text-gray-700 mb-1">Endpoint</p>
                    <p class="font-mono break-all">POST https://apis.aisensy.com/project-apis/v1/project/{id}/campaign/api/send</p>
                    <p class="mt-2">Auth header: <span class="font-mono">X-AiSensy-Project-API-Pwd</span>.</p>
                    <p class="mt-1">Params map positionally: <span class="font-mono">template_params[0] → @{{1}}</span>.</p>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function aisensyPage(config) {
            return {
                campaigns: config.campaigns || [],
                defaultCampaign: config.defaultCampaign || '',
                hasCredentials: config.hasCredentials || false,
                loadingCampaigns: false,
                campaignError: '',
                testing: false,
                testResult: null,
                sending: false,
                sendResult: null,
                sendForm: { campaign_name: '', phone_number: '', user_name: '', params_text: '' },

                get campaignNames() {
                    return this.campaigns.map(c => c.name);
                },

                get selectedCampaign() {
                    return this.campaigns.find(c => c.name === this.sendForm.campaign_name) || null;
                },

                async refreshCampaigns() {
                    this.loadingCampaigns = true;
                    this.campaignError = '';
                    try {
                        const response = await fetch('{{ route("aisensy.campaigns") }}', {
                            headers: { 'Accept': 'application/json' },
                        });
                        const data = await response.json();
                        if (data.success) {
                            this.campaigns = data.campaigns || [];
                        } else {
                            this.campaignError = data.message || 'Could not load campaigns.';
                        }
                    } catch (err) {
                        this.campaignError = 'Network error while loading campaigns.';
                    } finally {
                        this.loadingCampaigns = false;
                    }
                },

                async testConnection() {
                    this.testing = true;
                    this.testResult = null;
                    try {
                        const response = await fetch('{{ route("aisensy.test") }}', {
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

                async sendTest() {
                    this.sending = true;
                    this.sendResult = null;
                    const params = this.sendForm.params_text
                        ? this.sendForm.params_text.split(',').map(s => s.trim()).filter(s => s.length)
                        : [];

                    try {
                        const response = await fetch('{{ route("aisensy.send") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({
                                campaign_name: this.sendForm.campaign_name,
                                phone_number: this.sendForm.phone_number,
                                user_name: this.sendForm.user_name,
                                template_params: params,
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
