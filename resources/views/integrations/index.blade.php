<x-app-layout>
    <x-slot:title>Integrations</x-slot:title>

    <div class="mb-6">
        <h2 class="flex items-center gap-2 text-xl font-bold text-gray-800"><x-icon name="plug" class="h-5 w-5 text-gray-400" /> Integrations &amp; API</h2>
        <p class="text-gray-500 text-sm">Connect LeadFlow with Zapier, Pabbly, and other tools via REST API</p>
    </div>

    @php
        $planOrg = auth()->user()->organization;
        $has = fn (string $key) => $planOrg->hasIntegration($key);
        $upgradeUrl = auth()->user()->role === 'admin' ? route('billing.index') : null;
    @endphp

    <!-- Show new token once -->
    @if(session('new_token'))
        <div class="card p-4 mb-6 bg-green-50 border-green-200">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-green-100 text-green-600"><x-icon name="key" class="h-5 w-5" /></span>
                <div class="flex-1">
                    <p class="font-semibold text-green-800 mb-1">API Token Created! Copy it now — it won't be shown again.</p>
                    <div class="flex gap-2" x-data="{ copied: false }">
                        <code class="flex-1 bg-green-100 text-green-900 px-3 py-2 rounded-lg text-sm font-mono break-all" id="new-token">
                            {{ session('new_token') }}
                        </code>
                        <button @click="navigator.clipboard.writeText(document.getElementById('new-token').textContent.trim()); copied = true; setTimeout(() => copied = false, 3000)"
                                class="btn-primary btn-sm whitespace-nowrap">
                            <span x-show="!copied"><x-icon name="file-text" class="h-4 w-4 inline" /> Copy</span>
                            <span x-show="copied"><x-icon name="check-circle" class="h-4 w-4 inline" /> Copied!</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Integration Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="card p-5 text-center hover:shadow-md transition-shadow">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-gray-50 text-gray-500"><x-icon name="whatsapp" class="h-6 w-6" /></div>
            <h3 class="text-base font-semibold text-gray-800">Whatify</h3>
            <p class="text-xs text-gray-500 mt-1 mb-3">Send WhatsApp template messages & use them in automations</p>
            <div class="text-xs bg-gray-50 rounded-lg p-2 font-mono text-gray-600 text-left mb-3">
                Auth: X-API-Key
            </div>
            @if($has('whatify'))
            <a href="{{ route('whatify.index') }}" class="btn-primary btn-sm text-xs">
                Connect Whatify →
            </a>
            @else
            <span class="badge badge-gray text-xs"><x-icon name="lock" class="h-4 w-4 inline" /> Not in your plan</span>
            @if($upgradeUrl)<a href="{{ $upgradeUrl }}" class="block text-xs text-blue-600 hover:underline mt-2">Upgrade plan →</a>@endif
            @endif
        </div>

        <div class="card p-5 text-center hover:shadow-md transition-shadow">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-gray-50 text-gray-500"><x-icon name="message-circle" class="h-6 w-6" /></div>
            <h3 class="text-base font-semibold text-gray-800">AiSensy</h3>
            <p class="text-xs text-gray-500 mt-1 mb-3">Send WhatsApp campaign templates & use them in automations</p>
            <div class="text-xs bg-gray-50 rounded-lg p-2 font-mono text-gray-600 text-left mb-3">
                Auth: apiKey (body)
            </div>
            @if($has('aisensy'))
            <a href="{{ route('aisensy.index') }}" class="btn-primary btn-sm text-xs">
                Connect AiSensy →
            </a>
            @else
            <span class="badge badge-gray text-xs"><x-icon name="lock" class="h-4 w-4 inline" /> Not in your plan</span>
            @if($upgradeUrl)<a href="{{ $upgradeUrl }}" class="block text-xs text-blue-600 hover:underline mt-2">Upgrade plan →</a>@endif
            @endif
        </div>

        <div class="card p-5 text-center hover:shadow-md transition-shadow">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-gray-50 text-gray-500"><x-icon name="facebook" class="h-6 w-6" /></div>
            <h3 class="text-base font-semibold text-gray-800">Meta (Facebook)</h3>
            <p class="text-xs text-gray-500 mt-1 mb-3">Capture Facebook &amp; Instagram lead forms, send conversions via CAPI and map stage events</p>
            <div class="text-xs bg-gray-50 rounded-lg p-2 font-mono text-gray-600 text-left mb-3">
                Auth: Facebook login
            </div>
            @if($has('meta'))
            <a href="{{ route('meta.index') }}" class="btn-primary btn-sm text-xs">
                Connect Meta →
            </a>
            @else
            <span class="badge badge-gray text-xs"><x-icon name="lock" class="h-4 w-4 inline" /> Not in your plan</span>
            @if($upgradeUrl)<a href="{{ $upgradeUrl }}" class="block text-xs text-blue-600 hover:underline mt-2">Upgrade plan →</a>@endif
            @endif
        </div>

        <div class="card p-5 text-center hover:shadow-md transition-shadow">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-gray-50 text-gray-500"><x-icon name="smartphone" class="h-6 w-6" /></div>
            <h3 class="text-base font-semibold text-gray-800">WhatsApp Business number</h3>
            <p class="text-xs text-gray-500 mt-1 mb-3">Your own WhatsApp API number for click-to-WhatsApp ads, tracked links and chats — linked in the same step as your Facebook Page</p>
            <div class="text-xs bg-gray-50 rounded-lg p-2 font-mono text-gray-600 text-left mb-3">
                Auth: Facebook login / Embedded Signup
            </div>
            <a href="{{ route('whatsapp-business.index') }}" class="btn-primary btn-sm text-xs">
                Manage numbers →
            </a>
        </div>

        <div class="card p-5 text-center hover:shadow-md transition-shadow">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-gray-50 text-gray-500"><x-icon name="search" class="h-6 w-6" /></div>
            <h3 class="text-base font-semibold text-gray-800">Google Ads</h3>
            <p class="text-xs text-gray-500 mt-1 mb-3">Capture Google lead form leads and send offline conversions back to Google Ads</p>
            <div class="text-xs bg-gray-50 rounded-lg p-2 font-mono text-gray-600 text-left mb-3">
                Auth: Google login
            </div>
            @if($has('google_ads'))
            <a href="{{ route('google-ads.index') }}" class="btn-primary btn-sm text-xs">
                Connect Google Ads →
            </a>
            @else
            <span class="badge badge-gray text-xs"><x-icon name="lock" class="h-4 w-4 inline" /> Not in your plan</span>
            @if($upgradeUrl)<a href="{{ $upgradeUrl }}" class="block text-xs text-blue-600 hover:underline mt-2">Upgrade plan →</a>@endif
            @endif
        </div>

        <div class="card p-5 text-center hover:shadow-md transition-shadow">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-gray-50 text-gray-500"><x-icon name="building" class="h-6 w-6" /></div>
            <h3 class="text-base font-semibold text-gray-800">MagicBricks</h3>
            <p class="text-xs text-gray-500 mt-1 mb-3">Receive MagicBricks property enquiries directly as leads</p>
            <div class="text-xs bg-gray-50 rounded-lg p-2 font-mono text-gray-600 text-left mb-3">
                Auth: Webhook URL + Secret
            </div>
            @if($has('magicbricks'))
            <a href="{{ route('portal.show', 'magicbricks') }}" class="btn-primary btn-sm text-xs">
                Connect MagicBricks →
            </a>
            @else
            <span class="badge badge-gray text-xs"><x-icon name="lock" class="h-4 w-4 inline" /> Not in your plan</span>
            @if($upgradeUrl)<a href="{{ $upgradeUrl }}" class="block text-xs text-blue-600 hover:underline mt-2">Upgrade plan →</a>@endif
            @endif
        </div>

        <div class="card p-5 text-center hover:shadow-md transition-shadow">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-gray-50 text-gray-500"><x-icon name="map-pin" class="h-6 w-6" /></div>
            <h3 class="text-base font-semibold text-gray-800">JustDial</h3>
            <p class="text-xs text-gray-500 mt-1 mb-3">Receive JustDial enquiries directly as leads</p>
            <div class="text-xs bg-gray-50 rounded-lg p-2 font-mono text-gray-600 text-left mb-3">
                Auth: Lead API URL + Secret
            </div>
            @if($has('justdial'))
            <a href="{{ route('portal.show', 'justdial') }}" class="btn-primary btn-sm text-xs">
                Connect JustDial →
            </a>
            @else
            <span class="badge badge-gray text-xs"><x-icon name="lock" class="h-4 w-4 inline" /> Not in your plan</span>
            @if($upgradeUrl)<a href="{{ $upgradeUrl }}" class="block text-xs text-blue-600 hover:underline mt-2">Upgrade plan →</a>@endif
            @endif
        </div>

        <div class="card p-5 text-center hover:shadow-md transition-shadow">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-gray-50 text-gray-500"><x-icon name="bolt" class="h-6 w-6" /></div>
            <h3 class="text-base font-semibold text-gray-800">Zapier</h3>
            <p class="text-xs text-gray-500 mt-1 mb-3">Connect with 5,000+ apps via Zapier</p>
            <div class="text-xs bg-gray-50 rounded-lg p-2 font-mono text-gray-600 text-left mb-3">
                Base URL: {{ url('/api/v1') }}
            </div>
            @if($has('api'))
            <a href="https://zapier.com" target="_blank" class="btn-primary btn-sm text-xs">
                Open Zapier →
            </a>
            @else
            <span class="badge badge-gray text-xs"><x-icon name="lock" class="h-4 w-4 inline" /> Not in your plan</span>
            @endif
        </div>

        <div class="card p-5 text-center hover:shadow-md transition-shadow">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-gray-50 text-gray-500"><x-icon name="link" class="h-6 w-6" /></div>
            <h3 class="text-base font-semibold text-gray-800">Pabbly Connect</h3>
            <p class="text-xs text-gray-500 mt-1 mb-3">Auto-send leads from any source to LeadFlow</p>
            <div class="text-xs bg-gray-50 rounded-lg p-2 font-mono text-gray-600 text-left mb-3">
                Webhook: {{ url('/api/v1/pabbly/webhook') }}
            </div>
            @if($has('api'))
            <a href="https://pabbly.com/connect" target="_blank" class="btn-primary btn-sm text-xs">
                Open Pabbly →
            </a>
            @else
            <span class="badge badge-gray text-xs"><x-icon name="lock" class="h-4 w-4 inline" /> Not in your plan</span>
            @endif
        </div>

        <div class="card p-5 text-center hover:shadow-md transition-shadow">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-gray-50 text-gray-500"><x-icon name="key" class="h-6 w-6" /></div>
            <h3 class="text-base font-semibold text-gray-800">REST API</h3>
            <p class="text-xs text-gray-500 mt-1 mb-3">Full CRUD API for custom integrations</p>
            <div class="text-xs bg-gray-50 rounded-lg p-2 font-mono text-gray-600 text-left mb-3">
                Auth: Bearer Token
            </div>
            @if($has('api'))
            <a href="#api-docs" class="btn-secondary btn-sm text-xs">View Docs</a>
            @else
            <span class="badge badge-gray text-xs"><x-icon name="lock" class="h-4 w-4 inline" /> Not in your plan</span>
            @endif
        </div>
    </div>

    @if($has('api'))
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- API Tokens -->
        <div class="card">
            <div class="p-4 border-b border-gray-100 flex items-center justify-between">
                <h3 class="flex items-center gap-2 text-base font-semibold text-gray-800"><x-icon name="key" class="h-4 w-4 text-gray-400" /> API Tokens</h3>
                <button onclick="document.getElementById('create-token-form').classList.toggle('hidden')"
                        class="btn-primary btn-sm text-xs">+ New Token</button>
            </div>

            <!-- Create Token Form -->
            <div id="create-token-form" class="hidden p-4 bg-gray-50 border-b border-gray-100">
                <form method="POST" action="{{ route('api-tokens.store') }}" class="flex gap-2">
                    @csrf
                    <input type="text" name="name" class="input-field flex-1 text-sm py-2"
                           placeholder="Token name (e.g., Zapier, Pabbly)" required>
                    <button type="submit" class="btn-primary btn-sm text-xs whitespace-nowrap">Create</button>
                </form>
            </div>

            <div class="divide-y divide-gray-50">
                @forelse($tokens as $token)
                    <div class="p-4 flex items-center justify-between">
                        <div>
                            <p class="font-medium text-gray-800 text-sm">{{ $token->name }}</p>
                            <div class="flex items-center gap-3 text-xs text-gray-400 mt-0.5">
                                <span>lf_••••••••{{ substr($token->token, -4) }}</span>
                                <span class="badge {{ $token->is_active ? 'badge-green' : 'badge-red' }} text-xs">{{ $token->is_active ? 'Active' : 'Revoked' }}</span>
                                @if($token->last_used_at)
                                    <span>Used {{ $token->last_used_at->diffForHumans() }}</span>
                                @else
                                    <span>Never used</span>
                                @endif
                            </div>
                        </div>
                        @if($token->is_active)
                            <form method="POST" action="{{ route('api-tokens.destroy', $token) }}"
                                  onsubmit="return confirm('Revoke this token?')">
                                @csrf @method('DELETE')
                                <button class="text-xs text-red-500 hover:text-red-700">Revoke</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="p-6 text-center text-gray-400 text-sm">
                        No API tokens yet. Create one to start integrating.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Webhooks -->
        <div class="card">
            <div class="p-4 border-b border-gray-100 flex items-center justify-between">
                <h3 class="flex items-center gap-2 text-base font-semibold text-gray-800"><x-icon name="link" class="h-4 w-4 text-gray-400" /> Outgoing Webhooks</h3>
                <button onclick="document.getElementById('create-webhook-form').classList.toggle('hidden')"
                        class="btn-primary btn-sm text-xs">+ Add Webhook</button>
            </div>

            <!-- Create Webhook Form -->
            <div id="create-webhook-form" class="hidden p-4 bg-gray-50 border-b border-gray-100">
                <form method="POST" action="{{ route('api-tokens.store-webhook') }}">
                    @csrf
                    <div class="space-y-3">
                        <input type="text" name="name" class="input-field text-sm py-2"
                               placeholder="Webhook name" required>
                        <input type="url" name="url" class="input-field text-sm py-2"
                               placeholder="https://hooks.zapier.com/..." required>
                        <div>
                            <p class="text-xs text-gray-600 mb-1.5 font-medium">Events to listen:</p>
                            <div class="grid grid-cols-2 gap-1.5">
                                @foreach($availableEvents as $event => $label)
                                    <label class="flex items-center gap-1.5 text-xs text-gray-600 cursor-pointer">
                                        <input type="checkbox" name="events[]" value="{{ $event }}"
                                               class="rounded text-blue-600">
                                        {{ $label }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <button type="submit" class="btn-primary btn-sm text-xs w-full">Create Webhook</button>
                    </div>
                </form>
            </div>

            <div class="divide-y divide-gray-50">
                @forelse($webhooks as $webhook)
                    <div class="p-4">
                        <div class="flex items-start justify-between">
                            <div>
                                <div class="flex items-center gap-2">
                                    <p class="font-medium text-gray-800 text-sm">{{ $webhook->name }}</p>
                                    <span class="badge {{ $webhook->is_active ? 'badge-green' : 'badge-gray' }} text-xs">
                                        {{ $webhook->is_active ? 'Active' : 'Paused' }}
                                    </span>
                                </div>
                                <p class="text-xs text-gray-400 mt-0.5 truncate max-w-xs">{{ $webhook->url }}</p>
                                <div class="flex flex-wrap gap-1 mt-1">
                                    @foreach($webhook->events as $event)
                                        <span class="text-xs bg-blue-50 text-blue-600 px-1.5 py-0.5 rounded">{{ $event }}</span>
                                    @endforeach
                                </div>
                                <div class="flex items-center gap-3 text-xs text-gray-400 mt-1">
                                    <span><x-icon name="check-circle" class="h-4 w-4 inline" /> {{ $webhook->success_count }}</span>
                                    <span><x-icon name="x-circle" class="h-4 w-4 inline" /> {{ $webhook->failure_count }}</span>
                                    <span>{{ $webhook->success_rate }}% success</span>
                                    @if($webhook->last_triggered_at)
                                        <span>Last: {{ $webhook->last_triggered_at->diffForHumans() }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex items-center gap-1 flex-shrink-0 ml-2">
                                <form method="POST" action="{{ route('api-tokens.test-webhook', $webhook) }}">
                                    @csrf
                                    <button class="text-xs text-blue-500 hover:text-blue-700 px-1">Test</button>
                                </form>
                                <form method="POST" action="{{ route('api-tokens.toggle-webhook', $webhook) }}">
                                    @csrf @method('PATCH')
                                    <button class="text-xs {{ $webhook->is_active ? 'text-orange-500' : 'text-green-500' }} px-1">
                                        <x-icon :name=\"$webhook->is_active ? 'toggle-on' : 'toggle-off'\" class="h-5 w-5" />
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('api-tokens.destroy-webhook', $webhook) }}"
                                      onsubmit="return confirm('Delete webhook?')">
                                    @csrf @method('DELETE')
                                    <button class="text-xs text-red-400 px-1"><x-icon name="trash" class="h-4 w-4 inline" /></button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-gray-400 text-sm">
                        No webhooks configured. Add one to send lead data to Zapier or other tools.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- API Docs -->
    <div class="card p-6 mt-6" id="api-docs">
        <h3 class="font-semibold text-gray-800 mb-4"><x-icon name="book-open" class="h-4 w-4 inline" /> API Quick Reference</h3>

        <div class="space-y-4">
            @php
                $endpoints = [
                    ['method' => 'GET', 'path' => '/api/v1/ping', 'desc' => 'Test connection', 'color' => 'green'],
                    ['method' => 'GET', 'path' => '/api/v1/organization', 'desc' => 'Get org details & stats', 'color' => 'green'],
                    ['method' => 'GET', 'path' => '/api/v1/leads', 'desc' => 'List leads (supports ?search, ?source, ?stage_id, ?priority)', 'color' => 'green'],
                    ['method' => 'POST', 'path' => '/api/v1/leads', 'desc' => 'Create a new lead', 'color' => 'blue'],
                    ['method' => 'GET', 'path' => '/api/v1/leads/{id}', 'desc' => 'Get lead details', 'color' => 'green'],
                    ['method' => 'PUT', 'path' => '/api/v1/leads/{id}', 'desc' => 'Update a lead', 'color' => 'orange'],
                    ['method' => 'DELETE', 'path' => '/api/v1/leads/{id}', 'desc' => 'Delete a lead', 'color' => 'red'],
                    ['method' => 'GET', 'path' => '/api/v1/stages', 'desc' => 'Get pipeline stages', 'color' => 'green'],
                    ['method' => 'GET', 'path' => '/api/v1/forms', 'desc' => 'Get lead forms', 'color' => 'green'],
                    ['method' => 'GET', 'path' => '/api/v1/zapier/leads/new', 'desc' => 'Zapier: Trigger - New Lead', 'color' => 'green'],
                    ['method' => 'GET', 'path' => '/api/v1/zapier/leads/won', 'desc' => 'Zapier: Trigger - Won Lead', 'color' => 'green'],
                    ['method' => 'POST', 'path' => '/api/v1/zapier/leads/create', 'desc' => 'Zapier: Action - Create Lead', 'color' => 'blue'],
                    ['method' => 'POST', 'path' => '/api/v1/pabbly/webhook', 'desc' => 'Pabbly: Receive any data → Create Lead', 'color' => 'blue'],
                ];
            @endphp

            <div class="bg-gray-900 rounded-xl p-4 text-sm font-mono">
                <p class="text-gray-400 mb-2"># Authentication</p>
                <p class="text-green-400">curl {{ url('/api/v1/ping') }} \</p>
                <p class="text-green-400 ml-4">-H "Authorization: Bearer lf_your_token"</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-100">
                            <th class="text-left py-2 text-gray-500 font-medium w-16">Method</th>
                            <th class="text-left py-2 text-gray-500 font-medium">Endpoint</th>
                            <th class="text-left py-2 text-gray-500 font-medium">Description</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @foreach($endpoints as $ep)
                            <tr>
                                <td class="py-2">
                                    <span class="text-xs font-bold px-2 py-0.5 rounded
                                        {{ match($ep['color']) {
                                            'green' => 'bg-green-100 text-green-700',
                                            'blue' => 'bg-blue-100 text-blue-700',
                                            'orange' => 'bg-orange-100 text-orange-700',
                                            'red' => 'bg-red-100 text-red-700',
                                            default => 'bg-gray-100 text-gray-700',
                                        } }}">
                                        {{ $ep['method'] }}
                                    </span>
                                </td>
                                <td class="py-2 font-mono text-xs text-gray-700">{{ $ep['path'] }}</td>
                                <td class="py-2 text-xs text-gray-500">{{ $ep['desc'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="bg-gray-900 rounded-xl p-4 text-sm font-mono">
                <p class="text-gray-400 mb-2"># Create a lead via API</p>
                <p class="text-green-400">curl -X POST {{ url('/api/v1/leads') }} \</p>
                <p class="text-green-400 ml-4">-H "Authorization: Bearer lf_your_token" \</p>
                <p class="text-green-400 ml-4">-H "Content-Type: application/json" \</p>
                <p class="text-green-400 ml-4">-d '{"name":"Rajesh Kumar","phone":"9876543210","source":"api"}'</p>
            </div>

            <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 text-sm">
                <h4 class="font-semibold text-blue-800 mb-2"><x-icon name="link" class="h-4 w-4 inline" /> Zapier Setup Guide</h4>
                <ol class="list-decimal list-inside space-y-1 text-blue-700 text-xs">
                    <li>Create a new Zap in Zapier</li>
                    <li>Choose "Webhooks by Zapier" as trigger OR use LeadFlow as a custom app</li>
                    <li>For action: Select "Webhooks by Zapier" → POST</li>
                    <li>URL: <code class="bg-blue-100 px-1 rounded">{{ url('/api/v1/leads') }}</code></li>
                    <li>Header: <code class="bg-blue-100 px-1 rounded">Authorization: Bearer lf_your_token</code></li>
                    <li>Data: Map your trigger fields to name, phone, email, etc.</li>
                </ol>
            </div>

            <div class="bg-purple-50 border border-purple-100 rounded-xl p-4 text-sm">
                <h4 class="font-semibold text-purple-800 mb-2"><x-icon name="link" class="h-4 w-4 inline" /> Pabbly Connect Setup Guide</h4>
                <ol class="list-decimal list-inside space-y-1 text-purple-700 text-xs">
                    <li>Create a new workflow in Pabbly Connect</li>
                    <li>Select your trigger app (e.g., Facebook Lead Ads, Google Sheets, etc.)</li>
                    <li>For action: Select "HTTP / SOAP" → HTTP</li>
                    <li>Method: POST, URL: <code class="bg-purple-100 px-1 rounded">{{ url('/api/v1/pabbly/webhook') }}</code></li>
                    <li>Add header: <code class="bg-purple-100 px-1 rounded">Authorization: Bearer lf_your_token</code></li>
                    <li>Map fields: name, phone, email, city, etc.</li>
                </ol>
            </div>
        </div>
    </div>
    @else
        <div class="card p-6 text-center text-sm text-gray-500">
            <x-icon name="lock" class="h-4 w-4 inline" /> API tokens, outgoing webhooks and the REST API are not included in your current plan.
            @if($upgradeUrl) <a href="{{ $upgradeUrl }}" class="text-blue-600 hover:underline">Upgrade plan →</a> @endif
        </div>
    @endif
</x-app-layout>