<x-app-layout>
    <x-slot:title>Google Ads Integration</x-slot:title>

    <div class="max-w-4xl mx-auto">
        <x-integration-tabs group="google" />
        <div class="mb-6">
            <h2 class="text-xl font-bold text-gray-800"><x-icon name="search" class="h-4 w-4 inline" /> Google Ads Integration</h2>
            <p class="text-gray-500 text-sm">Connect your Google Ads account, pick your lead forms and capture leads in real time</p>
        </div>

        @if(!$integration)
            <!-- ============= NOT CONNECTED ============= -->
            <div class="card p-8 mb-6 text-center">
                <span class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-50 text-gray-400">
                    <x-icon name="search" class="h-7 w-7" />
                </span>
                <h3 class="text-base font-semibold text-gray-800 mb-1">Connect Google Ads</h3>
                <p class="text-sm text-gray-500 max-w-md mx-auto mb-5">
                    Sign in with the Google account that has access to your Google Ads account. We'll sync your
                    lead form assets and give you a webhook URL so new leads land in your CRM instantly.
                </p>
                @if($configured)
                    <a href="{{ route('google-ads.connect') }}" class="btn-primary inline-flex items-center gap-2">Connect with Google</a>
                @else
                    <p class="text-sm text-red-600">Google Ads is not configured on this server yet. Ask your administrator to set the Google Ads API credentials.</p>
                @endif
            </div>
        @else
            @php
                $accounts = $integration->accessible_accounts ?? [];
                $forms = $integration->available_forms ?? [];
            @endphp

            <!-- ============= CONNECTION CARD ============= -->
            <div class="card p-6 mb-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-4">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-500"><x-icon name="search" class="h-6 w-6" /></div>
                        <div>
                            <h3 class="font-semibold text-gray-800">{{ $integration->customer_name ?? 'No account selected' }}</h3>
                            <p class="text-sm text-gray-500">
                                {{ $integration->google_email }}
                                @if($integration->customer_id) · Customer ID {{ app(\App\Services\GoogleAdsService::class)->formatCustomerId($integration->customer_id) }} @endif
                            </p>
                        </div>
                    </div>
                    @if($integration->needsReauth())
                        <span class="badge badge-red"><x-icon name="alert-triangle" class="h-4 w-4 inline" /> Reconnect needed</span>
                    @else
                        <span class="badge badge-green"><x-icon name="check-circle" class="h-4 w-4 inline" /> Connected</span>
                    @endif
                </div>

                @if($integration->needsReauth())
                    <div class="mt-4 bg-red-50 border border-red-100 rounded-lg p-3 text-sm text-red-700">
                        {{ $integration->last_error ?? 'Google access expired.' }}
                        <a href="{{ route('google-ads.connect') }}" class="font-semibold underline">Reconnect Google</a>
                    </div>
                @endif

                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-4 text-sm">
                    <div class="bg-gray-50 rounded-lg p-3">
                        <p class="text-xs text-gray-500">Total Synced</p>
                        <p class="font-bold text-gray-700">{{ number_format($integration->total_leads_synced) }}</p>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-3">
                        <p class="text-xs text-gray-500">Last Webhook Lead</p>
                        <p class="font-medium text-gray-700">{{ $integration->last_webhook_at?->diffForHumans() ?? 'Never' }}</p>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-3">
                        <p class="text-xs text-gray-500">Last Pull Sync</p>
                        <p class="font-medium text-gray-700">{{ $integration->last_sync_at?->diffForHumans() ?? 'Never' }}</p>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-3">
                        <p class="text-xs text-gray-500">Selected Forms</p>
                        <p class="font-medium text-gray-700">{{ count($integration->selected_form_ids ?? []) ?: 'All' }}</p>
                    </div>
                </div>

                @if($integration->hasAccountSelected() && !$integration->needsReauth())
                    <div class="mt-4 bg-green-50 border border-green-100 rounded-lg p-3 text-sm text-green-700">
                        <x-icon name="circle" class="h-4 w-4 inline" /> Syncing automatically every 15 minutes. New leads from your Google Ads forms appear in your CRM with no further setup.
                    </div>
                @endif

                <div class="flex flex-wrap gap-2 mt-4">
                    @if($integration->hasAccountSelected())
                        <form method="POST" action="{{ route('google-ads.quick-sync') }}">@csrf
                            <button type="submit" class="btn-primary btn-sm"><x-icon name="sync" class="h-4 w-4 inline" /> Quick Sync (Last 24h)</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('google-ads.refresh') }}">@csrf
                        <button type="submit" class="btn-secondary btn-sm"><x-icon name="sync" class="h-4 w-4 inline" /> Refresh Accounts &amp; Forms</button>
                    </form>
                    <a href="{{ route('google-ads.connect') }}" class="btn-secondary btn-sm"><x-icon name="key" class="h-4 w-4 inline" /> Reconnect Google</a>
                    <form method="POST" action="{{ route('google-ads.disconnect') }}" onsubmit="return confirm('Disconnect Google Ads?')">@csrf
                        <button type="submit" class="btn-sm text-red-600 border border-red-200 rounded-xl px-3 py-1.5 hover:bg-red-50 font-medium"><x-icon name="bolt" class="h-4 w-4 inline" /> Disconnect</button>
                    </form>
                </div>
            </div>

            <!-- ============= ACCOUNT SELECTION ============= -->
            <div class="card p-6 mb-6">
                <h3 class="font-semibold text-gray-800 mb-1"><x-icon name="building" class="h-4 w-4 inline" /> Google Ads Account</h3>
                <p class="text-sm text-gray-500 mb-4">Choose the account whose lead forms and conversions this CRM should use.</p>

                <form method="POST" action="{{ route('google-ads.select-account') }}">
                    @csrf
                    <div class="space-y-2 mb-4">
                        @forelse($accounts as $acc)
                            <label class="cursor-pointer block">
                                <div class="flex items-center gap-3 p-3 border rounded-xl {{ $integration->customer_id === $acc['id'] ? 'border-blue-300 bg-blue-50' : 'border-gray-200 hover:border-gray-300' }}">
                                    <input type="radio" name="customer_id" value="{{ $acc['id'] }}" {{ $integration->customer_id === $acc['id'] ? 'checked' : '' }} class="text-blue-600">
                                    <div class="flex-1">
                                        <p class="font-medium text-gray-800 text-sm">{{ $acc['name'] }}</p>
                                        <p class="text-xs text-gray-400">
                                            {{ app(\App\Services\GoogleAdsService::class)->formatCustomerId($acc['id']) }}
                                            @if(!empty($acc['currency'])) · {{ $acc['currency'] }} @endif
                                            @if(!empty($acc['login_customer_id'])) · via manager account @endif
                                        </p>
                                    </div>
                                </div>
                            </label>
                        @empty
                            <div class="text-center py-6 text-gray-400 text-sm">No Google Ads accounts found for this Google login.</div>
                        @endforelse
                    </div>
                    @if(count($accounts))
                        <button type="submit" class="btn-primary btn-sm"><x-icon name="database" class="h-4 w-4 inline" /> Use This Account</button>
                    @endif
                </form>
            </div>

            @if($integration->hasAccountSelected())
                <!-- ============= LEAD CAPTURE: WEBHOOK ============= -->
                <details class="card p-6 mb-6" {{ $integration->webhook_verified_at ? 'open' : '' }}>
                    <summary class="cursor-pointer list-none flex items-center justify-between">
                        <span class="font-semibold text-gray-800"><x-icon name="bolt" class="h-4 w-4 inline" /> Advanced: instant delivery (optional)</span>
                        <span class="text-xs text-gray-400">Leads normally arrive within 15 minutes without this</span>
                    </summary>
                    <div class="mt-4" x-data="{ show: false }">
                    <div class="flex items-center justify-between mb-1">
                        <h3 class="font-medium text-gray-700 text-sm">Lead Form Webhook</h3>
                        @if($integration->webhook_verified_at)
                            <span class="badge badge-green"><x-icon name="check-circle" class="h-4 w-4 inline" /> Receiving data</span>
                        @else
                            <span class="badge badge-gray">Waiting for first test</span>
                        @endif
                    </div>
                    <p class="text-sm text-gray-500 mb-4">
                        In Google Ads open your lead form asset → <b>Lead delivery option → Webhook integration</b> and paste these two values,
                        then press <b>Send test data</b>.
                    </p>

                    <label class="block text-xs font-medium text-gray-500 mb-1">Webhook URL</label>
                    <div class="flex gap-2 mb-3">
                        <input type="text" readonly value="{{ $integration->webhookUrl() }}" id="g-webhook-url" class="input-field font-mono text-xs">
                        <button type="button" class="btn-secondary btn-sm" onclick="navigator.clipboard.writeText(document.getElementById('g-webhook-url').value)">Copy</button>
                    </div>

                    <label class="block text-xs font-medium text-gray-500 mb-1">Key</label>
                    <div class="flex gap-2 mb-4">
                        <input :type="show ? 'text' : 'password'" readonly value="{{ $webhookKey }}" id="g-webhook-key" class="input-field font-mono text-xs">
                        <button type="button" class="btn-secondary btn-sm" @click="show = !show" x-text="show ? 'Hide' : 'Show'"></button>
                        <button type="button" class="btn-secondary btn-sm" onclick="navigator.clipboard.writeText(document.getElementById('g-webhook-key').value)">Copy</button>
                    </div>

                    <form method="POST" action="{{ route('google-ads.regenerate-webhook') }}"
                          onsubmit="return confirm('Regenerating breaks the current webhook until you update it in Google Ads. Continue?')">
                        @csrf
                        <button type="submit" class="text-xs text-gray-500 underline">Regenerate URL &amp; key</button>
                    </form>
                </div>
                </details>

                <!-- ============= FORM SELECTION ============= -->
                <div class="card p-6 mb-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-semibold text-gray-800"><x-icon name="file-text" class="h-4 w-4 inline" /> Lead Form Assets</h3>
                        <span class="text-xs text-gray-400">{{ count($forms) }} forms found</span>
                    </div>

                    <form method="POST" action="{{ route('google-ads.update-forms') }}">
                        @csrf
                        <div class="bg-blue-50 border border-blue-100 rounded-lg p-3 mb-4">
                            <p class="text-xs text-blue-700"><x-icon name="lightbulb" class="h-4 w-4 inline" /> Leave all unchecked to accept leads from ALL forms. Check forms to only accept leads from those.</p>
                        </div>

                        <div class="space-y-2 mb-4">
                            @forelse($forms as $form)
                                @php $sel = in_array($form['id'], array_map('strval', $integration->selected_form_ids ?? []), true); @endphp
                                <label class="cursor-pointer block">
                                    <div class="flex items-center gap-3 p-3 border rounded-xl {{ $sel ? 'border-blue-300 bg-blue-50' : 'border-gray-200 hover:border-gray-300' }}">
                                        <input type="checkbox" name="selected_forms[]" value="{{ $form['id'] }}" {{ $sel ? 'checked' : '' }} class="rounded text-blue-600">
                                        <div class="flex-1">
                                            <p class="font-medium text-gray-800 text-sm">{{ $form['name'] }}</p>
                                            <p class="text-xs text-gray-400">
                                                @if(!empty($form['business_name'])) {{ $form['business_name'] }} · @endif
                                                @if(!empty($form['headline'])) {{ $form['headline'] }} · @endif
                                                <span class="font-mono">{{ $form['id'] }}</span>
                                            </p>
                                        </div>
                                    </div>
                                </label>
                            @empty
                                <div class="text-center py-6 text-gray-400 text-sm">No lead form assets found. Create a lead form asset in Google Ads, then press "Refresh Accounts &amp; Forms".</div>
                            @endforelse
                        </div>
                        @if(count($forms))
                            <button type="submit" class="btn-primary btn-sm"><x-icon name="database" class="h-4 w-4 inline" /> Update Form Selection</button>
                        @endif
                    </form>
                </div>

                <!-- ============= DATE RANGE SYNC ============= -->
                <div class="card p-6 mb-6">
                    <h3 class="font-semibold text-gray-800 mb-1"><x-icon name="calendar" class="h-4 w-4 inline" /> Import Leads by Date Range</h3>
                    <p class="text-sm text-gray-500 mb-4">Pull past submissions from Google Ads (e.g. leads received before the webhook was set up). Duplicates are skipped.</p>

                    <form method="POST" action="{{ route('google-ads.sync') }}">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
                                <input type="date" name="date_from" class="input-field" max="{{ now()->format('Y-m-d') }}" value="{{ now()->subDays(7)->format('Y-m-d') }}">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
                                <input type="date" name="date_to" class="input-field" max="{{ now()->format('Y-m-d') }}" value="{{ now()->format('Y-m-d') }}">
                            </div>
                        </div>
                        <button type="submit" class="btn-primary"><x-icon name="download" class="h-4 w-4 inline" /> Fetch &amp; Import Leads</button>
                    </form>
                </div>

                <!-- ============= OCI shortcut ============= -->
                <div class="card p-5 mb-6 flex items-center justify-between">
                    <div>
                        <h3 class="font-semibold text-gray-800"><x-icon name="target" class="h-4 w-4 inline" /> Server-side optimization</h3>
                        <p class="text-sm text-gray-500">Send qualified / won leads back to Google Ads (Offline Conversion Import).</p>
                    </div>
                    <a href="{{ route('google-conversions.index') }}" class="btn-secondary btn-sm">Set up conversions →</a>
                </div>
            @endif

            <!-- ============= SYNC HISTORY ============= -->
            @if($syncLogs->isNotEmpty())
                <div class="card mb-6">
                    <div class="p-4 border-b border-gray-100"><h3 class="font-semibold text-gray-800"><x-icon name="chart" class="h-4 w-4 inline" /> Sync History</h3></div>
                    <div class="divide-y divide-gray-50">
                        @foreach($syncLogs as $log)
                            <div class="p-4 flex items-center justify-between">
                                <div>
                                    <span class="text-sm font-medium text-gray-800">
                                        <x-icon :name="match($log->status) { 'completed' => 'check-circle', 'failed' => 'x-circle', 'running' => 'sync', default => 'clock' }" class="h-4 w-4 inline" />
                                        {{ ucfirst(str_replace('_', ' ', $log->type)) }}
                                    </span>
                                    <div class="text-xs text-gray-400 mt-0.5">{{ $log->created_at->format('d M Y, h:i A') }}</div>
                                    @if($log->error_message)<p class="text-xs text-red-500 mt-0.5">{{ $log->error_message }}</p>@endif
                                </div>
                                <div class="text-right text-xs text-gray-600">
                                    <span class="font-semibold text-green-600">+{{ $log->leads_created }}</span> new
                                    @if($log->leads_updated) · {{ $log->leads_updated }} existing @endif
                                    @if($log->leads_skipped) · {{ $log->leads_skipped }} skipped @endif
                                    <p class="text-gray-400">{{ $log->leads_fetched }} fetched</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif
    </div>
</x-app-layout>
