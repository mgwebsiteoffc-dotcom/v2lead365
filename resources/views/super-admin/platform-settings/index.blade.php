<x-super-admin-layout>
    <x-slot:title>Platform settings</x-slot:title>

    <div class="max-w-5xl">
        <div class="mb-6">
            <h2 class="flex items-center gap-2 text-xl font-bold text-white"><x-icon name="settings" class="h-5 w-5 text-gray-400" /> Platform settings</h2>
            <p class="mt-1 text-sm text-gray-400">
                Platform-wide credentials: the Meta app every organisation signs in with (WhatsApp Business number, Facebook Pages and lead-form sync,
                click-to-WhatsApp ads) and the AI providers behind drafting, qualification, replies and call analysis. Organisation admins never see these
                values — they only click "Connect with Meta", and AI simply works when a provider key is present.
            </p>
        </div>

        @if(session('error'))
            <div class="mb-6 p-4 bg-red-900/30 border border-red-800 rounded-lg text-red-300 text-sm">{{ session('error') }}</div>
        @endif
        @unless($envWritable)
            <div class="mb-6 p-4 bg-red-900/30 border border-red-800 rounded-lg text-red-300 text-sm">
                The <code class="font-mono">.env</code> file is not writable by the web server. Make it writable (or set the values in the server environment) before saving.
            </div>
        @endunless

        @if(session('success'))
            <div class="mb-6 p-4 bg-emerald-900/30 border border-emerald-800 rounded-lg text-emerald-300 text-sm">{{ session('success') }}</div>
        @endif

        {{-- Readiness --}}
        <div class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-3">
            @php
                $checks = [
                    ['Meta app', filled($settings['app_id']) && $settings['app_secret_set'], 'Needed for every Facebook login and for the Cloud API.'],
                    ['Embedded Signup', $embedded['enabled'], 'Needs the App ID and the Embedded Signup configuration id.'],
                    ['AI providers', $ai['availability']['gemini'] || $ai['availability']['openrouter'] || $ai['availability']['openai'], 'At least one of Gemini, OpenRouter or ChatGPT (OpenAI) must have a key.'],
                ];
            @endphp
            @foreach ($checks as [$label, $ok, $hint])
                <div class="rounded-xl border p-4 {{ $ok ? 'border-emerald-800 bg-emerald-900/20' : 'border-amber-800 bg-amber-900/20' }}">
                    <p class="flex items-center gap-2 text-sm font-semibold {{ $ok ? 'text-emerald-300' : 'text-amber-300' }}">
                        <x-icon :name="$ok ? 'check-circle' : 'alert-triangle'" class="h-4 w-4" /> {{ $label }}
                    </p>
                    <p class="mt-1 text-xs text-gray-400">{{ $hint }}</p>
                </div>
            @endforeach
        </div>

        {{-- AI providers --}}
        <form method="POST" action="{{ route('super.platform-settings.update-ai') }}" class="space-y-6 mb-8">
            @csrf
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold text-white">AI providers — Gemini, OpenRouter &amp; ChatGPT</h3>
                        <p class="mt-1 text-xs text-gray-400">Add any one or more keys. Hot-lead drafts, AI qualification, WhatsApp auto-replies, knowledge-base answers and call intelligence use the first provider below that has a key.</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium {{ $ai['availability']['gemini'] || $ai['availability']['openrouter'] || $ai['availability']['openai'] ? 'bg-emerald-900/40 text-emerald-300' : 'bg-amber-900/40 text-amber-300' }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $ai['availability']['gemini'] || $ai['availability']['openrouter'] || $ai['availability']['openai'] ? 'bg-emerald-400' : 'bg-amber-400' }}"></span>
                        {{ $ai['availability']['gemini'] || $ai['availability']['openrouter'] || $ai['availability']['openai'] ? 'AI enabled' : 'AI not enabled' }}
                    </span>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
                    @php
                        $providers = [
                            'gemini' => ['Google Gemini', 'gemini_key_set', 'gemini_api_key', 'AI Studio → Get API key', [
                                ['gemini_generation_model', 'gemini_generation_model', 'Chat / generation model', 'gemini-3.8-flash'],
                                ['gemini_embedding_model', 'gemini_embedding_model', 'Embedding model (knowledge base)', 'gemini-embedding-001'],
                            ]],
                            'openrouter' => ['OpenRouter', 'openrouter_key_set', 'openrouter_api_key', 'openrouter.ai → Keys', [
                                ['openrouter_model', 'openrouter_model', 'Default model', 'openai/gpt-4o-mini'],
                            ]],
                            'openai' => ['ChatGPT (OpenAI)', 'openai_key_set', 'openai_api_key', 'platform.openai.com → API keys', [
                                ['openai_model', 'openai_model', 'Chat model', 'gpt-4o-mini'],
                                ['openai_transcription_model', 'openai_transcription_model', 'Transcription model (call intelligence)', 'whisper-1'],
                            ]],
                        ];
                    @endphp
                    @foreach ($providers as $key => [$label, $setKey, $secretField, $where, $modelFields])
                        <div class="rounded-lg border p-4 {{ $ai[$setKey] ? 'border-emerald-800 bg-emerald-900/10' : 'border-gray-700 bg-gray-900/40' }}">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-white">{{ $label }}</p>
                                <span class="text-[11px] font-medium {{ $ai[$setKey] ? 'text-emerald-300' : 'text-gray-500' }}">{{ $ai[$setKey] ? 'Key saved' : 'No key' }}</span>
                            </div>
                            <p class="mt-1 text-[11px] text-gray-500">{{ $where }}</p>

                            <label class="block text-xs text-gray-400 mt-3 mb-1" for="{{ $secretField }}">API key</label>
                            <input type="password" id="{{ $secretField }}" name="{{ $secretField }}" value="" placeholder="{{ $ai[$setKey] ? 'Saved — type a new key to replace it' : 'Paste the key' }}"
                                   class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white font-mono">

                            @foreach ($modelFields as [$field, $aiKey, $modelLabel, $placeholder])
                                <label class="block text-xs text-gray-400 mt-3 mb-1" for="{{ $field }}">{{ $modelLabel }}</label>
                                <input type="text" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $ai[$aiKey]) }}" placeholder="{{ $placeholder }}"
                                       class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white font-mono">
                            @endforeach

                            <button type="submit" form="ai-test-{{ $key }}" class="mt-4 w-full px-3 py-2 border border-gray-600 hover:bg-gray-700 text-gray-200 text-xs font-medium rounded-lg inline-flex items-center justify-center gap-2">
                                <x-icon name="sync" class="h-4 w-4" /> Test {{ $label }}
                            </button>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3 border-t border-gray-700 pt-4">
                    <div>
                        <label class="block text-xs text-gray-400 mb-1" for="chat_provider">Preferred AI provider</label>
                        <select id="chat_provider" name="chat_provider" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                            <option value="gemini" @selected($ai['chat_provider'] === 'gemini')>Gemini</option>
                            <option value="openrouter" @selected($ai['chat_provider'] === 'openrouter')>OpenRouter</option>
                            <option value="openai" @selected($ai['chat_provider'] === 'openai')>ChatGPT (OpenAI)</option>
                        </select>
                        <p class="mt-1 text-[11px] text-gray-500">If it has no key, the next provider with a key is used.</p>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1" for="transcription_provider">Call transcription</label>
                        <select id="transcription_provider" name="transcription_provider" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                            <option value="auto" @selected($ai['transcription_provider'] === 'auto')>Auto (Gemini, then ChatGPT)</option>
                            <option value="gemini" @selected($ai['transcription_provider'] === 'gemini')>Gemini</option>
                            <option value="openai" @selected($ai['transcription_provider'] === 'openai')>ChatGPT (OpenAI Whisper)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1" for="support_url">"Contact Lead365" link <span class="text-gray-500">(shown when AI is off)</span></label>
                        <input type="url" id="support_url" name="support_url" value="{{ old('support_url', $ai['support_url']) }}" placeholder="https://lead365.in/pricing"
                               class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white font-mono">
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-3 border-t border-gray-700 pt-4">
                    <button type="submit" class="px-5 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg">Save AI providers</button>
                    <span class="text-xs text-gray-500">Keys are stored in the server's .env file, never in the database, and are never shown again after saving.</span>
                </div>
            </div>
        </form>

        @foreach (['gemini', 'openrouter', 'openai'] as $probe)
            <form id="ai-test-{{ $probe }}" method="POST" action="{{ route('super.platform-settings.test-ai') }}" class="hidden">
                @csrf
                <input type="hidden" name="provider" value="{{ $probe }}">
            </form>
        @endforeach

        <form method="POST" action="{{ route('super.platform-settings.update-meta') }}" class="space-y-6">
            @csrf

            {{-- 1. App credentials --}}
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                <h3 class="text-base font-semibold text-white">1. Meta app credentials</h3>
                <p class="mt-1 text-xs text-gray-400">Meta App Dashboard → App settings → Basic. The same app must have the WhatsApp, Facebook Login for Business and Webhooks products.</p>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs text-gray-400 mb-1" for="app_id">App ID</label>
                        <input type="text" id="app_id" name="app_id" value="{{ old('app_id', $settings['app_id']) }}" placeholder="1234567890123456"
                               class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white font-mono">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1" for="app_secret">App secret</label>
                        <input type="password" id="app_secret" name="app_secret" value="" placeholder="{{ $settings['app_secret_set'] ? 'Saved — type a new secret to replace it' : 'Paste the app secret' }}"
                               class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white font-mono">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1" for="api_url">Graph API URL</label>
                        <input type="url" id="api_url" name="api_url" value="{{ old('api_url', $settings['api_url']) }}"
                               class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white font-mono">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1" for="api_version">Graph API version</label>
                        <input type="text" id="api_version" name="api_version" value="{{ old('api_version', $settings['api_version']) }}" placeholder="v21.0"
                               class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white font-mono">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs text-gray-400 mb-1" for="verify_token">Webhook verify token</label>
                        <input type="text" id="verify_token" name="verify_token" value="{{ old('verify_token', $settings['verify_token']) }}" placeholder="Any long random string"
                               class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white font-mono">
                        <p class="mt-1 text-xs text-gray-500">Entered twice in the App Dashboard: WhatsApp → Configuration (webhook) and Webhooks → Customer Callback URL.</p>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-3 border-t border-gray-700 pt-4">
                    <button type="submit" class="px-5 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg">Save settings</button>
                    <button type="submit" form="test-form" class="px-4 py-2 border border-gray-600 hover:bg-gray-700 text-gray-200 text-sm font-medium rounded-lg inline-flex items-center gap-2">
                        <x-icon name="sync" class="h-4 w-4" /> Test connection
                    </button>
                    <span class="text-xs text-gray-500">Saving reloads the configuration immediately — no server restart needed.</span>
                </div>
            </div>

            {{-- 2. Embedded Signup --}}
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                <h3 class="text-base font-semibold text-white">2. Embedded Signup — "Connect with Meta"</h3>
                <p class="mt-1 text-xs text-gray-400">Meta App Dashboard → WhatsApp → Configuration. Create a configuration that asks for the permissions below and copy its Configuration ID here.</p>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs text-gray-400 mb-1" for="embedded_config_id">Embedded Signup configuration ID</label>
                        <input type="text" id="embedded_config_id" name="embedded_config_id" value="{{ old('embedded_config_id', $settings['embedded_config_id']) }}" placeholder="688359331005476"
                               class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white font-mono">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1" for="login_config_id">Facebook Login for Business configuration ID <span class="text-gray-500">(only if the app uses it)</span></label>
                        <input type="text" id="login_config_id" name="login_config_id" value="{{ old('login_config_id', $settings['login_config_id']) }}" placeholder="Optional"
                               class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white font-mono">
                    </div>
                </div>

                <div class="mt-4 rounded-lg bg-gray-900/60 border border-gray-700 p-4 text-xs text-gray-400">
                    <p class="font-semibold text-gray-300">The Embedded Signup configuration must include</p>
                    <ul class="mt-2 space-y-1">
                        <li><span class="font-mono text-gray-300">whatsapp_business_management</span>, <span class="font-mono text-gray-300">whatsapp_business_messaging</span>, <span class="font-mono text-gray-300">business_management</span> — register the number and receive chats</li>
                        <li><span class="font-mono text-gray-300">pages_show_list</span>, <span class="font-mono text-gray-300">leads_retrieval</span>, <span class="font-mono text-gray-300">pages_manage_metadata</span> — Facebook Pages and lead-form sync</li>
                        <li><span class="font-mono text-gray-300">pages_manage_ads</span> or <span class="font-mono text-gray-300">ads_management</span>, <span class="font-mono text-gray-300">ads_read</span> — create, pause and report on WhatsApp ads</li>
                    </ul>
                    <p class="mt-3 text-gray-500">Advanced access and business verification are required on the app for the Pages, leads and ads permissions.</p>
                </div>

                <div class="mt-4">
                    <label class="block text-xs text-gray-400 mb-1" for="embedded_scopes">Extra scopes for the Embedded Signup <span class="text-gray-500">(optional, normally empty)</span></label>
                    <input type="text" id="embedded_scopes" name="embedded_scopes" value="{{ old('embedded_scopes', $settings['embedded_scopes']) }}" placeholder="Leave empty to use the configuration's permissions"
                           class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white font-mono">
                </div>
            </div>

            {{-- 3. Facebook Login permissions --}}
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                <h3 class="text-base font-semibold text-white">3. Facebook Login permissions (Connect Facebook Page)</h3>
                <p class="mt-1 text-xs text-gray-400">Used when an organisation connects only a Facebook Page. Page permissions are always requested; these add WhatsApp and ads permissions to the same login.</p>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs text-gray-400 mb-1" for="whatsapp_scopes">WhatsApp permissions</label>
                        <input type="text" id="whatsapp_scopes" name="whatsapp_scopes" value="{{ old('whatsapp_scopes', $settings['whatsapp_scopes']) }}" placeholder="whatsapp_business_management,whatsapp_business_messaging"
                               class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white font-mono">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1" for="ads_scopes">Ads permissions <span class="text-gray-500">(only once approved on the app)</span></label>
                        <input type="text" id="ads_scopes" name="ads_scopes" value="{{ old('ads_scopes', $settings['ads_scopes']) }}" placeholder="ads_management"
                               class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white font-mono">
                        <p class="mt-1 text-xs text-gray-500">A permission the app does not have makes Facebook reject the whole login with "Invalid Scopes".</p>
                    </div>
                </div>
            </div>

            {{-- 4. Webhooks --}}
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                <h3 class="text-base font-semibold text-white">4. Webhooks on the Meta app</h3>
                <p class="mt-1 text-xs text-gray-400">Enter these in the App Dashboard once. Lead365 subscribes each Page and each WhatsApp number to them automatically.</p>
                <dl class="mt-4 grid grid-cols-1 gap-4 text-xs sm:grid-cols-2">
                    <div>
                        <dt class="text-gray-400">WhatsApp → Configuration → Callback URL <span class="text-gray-500">(fields: messages, message_status)</span></dt>
                        <dd class="mt-1 break-all rounded-lg bg-gray-900 border border-gray-700 px-3 py-2 font-mono text-gray-200">{{ $webhookUrl }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-400">Webhooks → Customer Callback URL <span class="text-gray-500">(field: leadgen)</span></dt>
                        <dd class="mt-1 break-all rounded-lg bg-gray-900 border border-gray-700 px-3 py-2 font-mono text-gray-200">{{ $metaWebhookUrl }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-gray-400">Verify token for both</dt>
                        <dd class="mt-1 rounded-lg bg-gray-900 border border-gray-700 px-3 py-2 font-mono {{ $settings['verify_token'] ? 'text-gray-200' : 'text-amber-400' }}">{{ $settings['verify_token'] ?: 'Not set yet' }}</dd>
                    </div>
                </dl>
            </div>
        </form>

        {{-- Separate form so "Test connection" does not submit (and validate) the settings form --}}
        <form id="test-form" method="POST" action="{{ route('super.platform-settings.test-meta') }}" class="hidden">
            @csrf
        </form>
    </div>
</x-super-admin-layout>
