<x-app-layout>
    <x-slot:title>Meta Integration</x-slot:title>

    <div class="max-w-4xl mx-auto">
        <x-integration-tabs group="meta" />
        <div class="mb-6">
            <h2 class="flex items-center gap-2 text-xl font-bold text-gray-800"><x-icon name="facebook" class="h-5 w-5 text-gray-400" /> Meta Integration</h2>
            <p class="text-gray-500 text-sm">One Meta app connection: Facebook Pages and lead forms (lead sync), your WhatsApp Business number (chats, click-to-WhatsApp ads) and ads management</p>
        </div>

        @if($integrations->isNotEmpty())
            <!-- ============= CONNECTED STATE ============= -->

            <!-- Overview -->
            <div class="card p-5 mb-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="font-semibold text-gray-800">{{ $integrations->count() }} Facebook Page{{ $integrations->count() > 1 ? 's' : '' }} connected</h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            @if($pagesLimit === -1)
                                Your plan allows unlimited Pages.
                            @else
                                Plan limit: {{ $integrations->count() }} of {{ $pagesLimit }} Page(s) used.
                                @unless($canAddMore) Upgrade your plan to connect more. @endunless
                            @endif
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @if ($embedded['enabled'])
                            <a href="{{ route('whatsapp-business.embedded-signup') }}" class="btn-primary btn-sm inline-flex items-center" title="One login for the WhatsApp number, your Pages and ads management"><x-icon name="facebook" class="mr-2 h-4 w-4" /> Connect with Meta</a>
                        @endif
                        @if($canAddMore)
                            <a href="{{ route('meta.connect') }}" class="{{ $embedded['enabled'] ? 'btn-secondary' : 'btn-primary' }} btn-sm"><x-icon name="plus" class="h-4 w-4 inline" /> Add more Pages</a>
                        @endif
                        <a href="{{ route('meta.connect') }}" class="btn-secondary btn-sm" title="Re-authorise Facebook to refresh Page access or change a Page's forms"><x-icon name="key" class="h-4 w-4 inline" /> Reconnect / refresh access</a>
                        @if($integrations->count() > 1)
                            <form method="POST" action="{{ route('meta.quick-sync') }}">
                                @csrf
                                <button type="submit" class="btn-secondary btn-sm"><x-icon name="sync" class="h-4 w-4 inline" /> Quick Sync all Pages</button>
                            </form>
                            <form method="POST" action="{{ route('meta.disconnect') }}"
                                  onsubmit="return confirm('Disconnect ALL Facebook Pages?')">
                                @csrf
                                <input type="hidden" name="all" value="1">
                                <button type="submit" class="btn-sm text-red-600 border border-red-200 rounded-xl px-3 py-1.5 hover:bg-red-50 font-medium"><x-icon name="bolt" class="h-4 w-4 inline" /> Disconnect all</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

            {{-- WhatsApp Business number linked through the same Facebook login --}}
            @php
                $waDigits = preg_replace('/\D+/', '', (string) ($whatsappPrimary?->phone_number ?? '')) ?? '';
                $waLabel = strlen($waDigits) >= 8 ? '+' . $waDigits : ($whatsappPrimary?->display_name ?: '');
                $waConnected = $whatsappPrimary && in_array($whatsappPrimary->status, ['connected', 'active'], true);
            @endphp
            @if (Route::has('whatsapp-business.index'))
            <div class="card p-5 mb-6 {{ $waConnected ? 'border-emerald-200' : 'border-amber-200' }}">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl {{ $waConnected ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600' }}">
                            <x-icon name="whatsapp" class="h-5 w-5" />
                        </div>
                        <div>
                            <p class="font-semibold text-gray-800">WhatsApp Business number</p>
                            @if ($waConnected)
                                <p class="text-xs text-gray-500 mt-0.5">
                                    <span class="font-medium text-emerald-700">{{ $waLabel }}</span> linked — click-to-WhatsApp ads, tracked links and inbound chats use this number.
                                    @if ($whatsappCount > 1) · {{ $whatsappCount }} numbers connected @endif
                                </p>
                            @elseif ($whatsappPrimary)
                                <p class="text-xs text-gray-500 mt-0.5">{{ $waLabel ?: 'A number' }} found, but Meta has not confirmed registration / webhook yet. Press “Retry setup”.</p>
                            @else
                                <p class="text-xs text-gray-500 mt-0.5">Not linked yet. Connecting a Page normally links it automatically; if Facebook did not ask for WhatsApp permissions, connect it here.</p>
                            @endif
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @if (! $waConnected)
                            <a href="{{ route('meta.connect') }}" class="btn-secondary btn-sm" title="Re-authorise Facebook — the login now also asks for the WhatsApp permissions">Reconnect with WhatsApp permissions</a>
                        @endif
                        @if (! $waConnected && $embedded['enabled'])
                            <a href="{{ route('whatsapp-business.embedded-signup') }}" class="btn-primary btn-sm inline-flex items-center"><x-icon name="facebook" class="mr-2 h-4 w-4" /> Connect WhatsApp number</a>
                        @endif
                        <a href="{{ route('whatsapp-business.index') }}" class="btn-secondary btn-sm">{{ $waConnected ? 'Manage number' : ($embedded['enabled'] ? 'All number options' : 'Connect WhatsApp number') }}</a>
                    </div>
                </div>
            </div>
            @endif

            @foreach($integrations as $integration)
                @php $leadForms = $integration->available_forms ?? []; @endphp

                <!-- ============= PAGE CARD ============= -->
                <div class="card p-6 mb-6" x-data="{ formsOpen: {{ $integrations->count() === 1 ? 'true' : 'false' }} }">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 text-blue-600" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                            </svg>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-800">{{ $integration->page_name }}</h3>
                                <p class="text-sm text-gray-500">Page ID: {{ $integration->page_id }}</p>
                            </div>
                        </div>
                        <span class="badge badge-green"><x-icon name="check-circle" class="h-4 w-4 inline" /> Connected</span>
                    </div>

                    <!-- Stats -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-4 text-sm">
                        <div class="bg-gray-50 rounded-lg p-3">
                            <p class="text-xs text-gray-500">Total Synced</p>
                            <p class="font-bold text-gray-700">{{ number_format($integration->total_leads_synced) }}</p>
                        </div>
                        <div class="bg-gray-50 rounded-lg p-3">
                            <p class="text-xs text-gray-500">Last Synced</p>
                            <p class="font-medium text-gray-700">{{ $integration->last_sync_at?->diffForHumans() ?? 'Never' }}</p>
                        </div>
                        <div class="bg-gray-50 rounded-lg p-3">
                            <p class="text-xs text-gray-500">Selected Forms</p>
                            <p class="font-medium text-gray-700">{{ count($integration->selected_form_ids ?? []) ?: 'All' }} <span class="text-gray-400 text-xs">of {{ count($leadForms) }}</span></p>
                        </div>
                        <div class="bg-gray-50 rounded-lg p-3">
                            <p class="text-xs text-gray-500">Token Expires</p>
                            <p class="font-medium text-gray-700">{{ $integration->token_expires_at?->format('d M Y') ?? '—' }}</p>
                        </div>
                    </div>

                    <!-- Page actions -->
                    <div class="flex flex-wrap gap-2 mt-4">
                        <form method="POST" action="{{ route('meta.quick-sync') }}">
                            @csrf
                            <input type="hidden" name="integration_id" value="{{ $integration->id }}">
                            <button type="submit" class="btn-primary btn-sm"><x-icon name="sync" class="h-4 w-4 inline" /> Quick Sync (Last 24h)</button>
                        </form>
                        <form method="POST" action="{{ route('meta.refresh-forms') }}">
                            @csrf
                            <input type="hidden" name="integration_id" value="{{ $integration->id }}">
                            <button type="submit" class="btn-secondary btn-sm"><x-icon name="sync" class="h-4 w-4 inline" /> Refresh Forms</button>
                        </form>
                        <form method="POST" action="{{ route('meta.resubscribe') }}">
                            @csrf
                            <input type="hidden" name="integration_id" value="{{ $integration->id }}">
                            <button type="submit" class="btn-secondary btn-sm"><x-icon name="target" class="h-4 w-4 inline" /> Enable real-time sync</button>
                        </form>
                        <button type="button" @click="formsOpen = !formsOpen" class="btn-secondary btn-sm">
                            <x-icon name="file-text" class="h-4 w-4 inline" /> <span x-text="formsOpen ? 'Hide forms' : 'Choose forms'"></span>
                        </button>
                        <form method="POST" action="{{ route('meta.disconnect') }}"
                              onsubmit="return confirm('Disconnect {{ addslashes($integration->page_name) }}? Leads already imported stay in your CRM.')">
                            @csrf
                            <input type="hidden" name="integration_id" value="{{ $integration->id }}">
                            <button type="submit" class="btn-sm text-red-600 border border-red-200 rounded-xl px-3 py-1.5 hover:bg-red-50 font-medium">
                                <x-icon name="bolt" class="h-4 w-4 inline" /> Disconnect this Page
                            </button>
                        </form>
                    </div>

                    <!-- Form selection for this Page -->
                    <div x-show="formsOpen" x-cloak class="mt-5 pt-5 border-t border-gray-100">
                        <div class="flex items-center justify-between mb-3">
                            <h4 class="font-semibold text-gray-800 text-sm"><x-icon name="file-text" class="h-4 w-4 inline" /> Lead Forms</h4>
                            <span class="text-xs text-gray-400">{{ count($leadForms) }} forms found</span>
                        </div>

                        <form method="POST" action="{{ route('meta.update-forms') }}">
                            @csrf
                            <input type="hidden" name="integration_id" value="{{ $integration->id }}">

                            <div class="bg-blue-50 border border-blue-100 rounded-lg p-3 mb-4">
                                <p class="text-xs text-blue-700">
                                    <x-icon name="lightbulb" class="h-4 w-4 inline" /> Select which forms of this Page to sync. Leave all unchecked to sync from ALL of its forms.
                                </p>
                            </div>

                            <div class="space-y-2 mb-4">
                                @forelse($leadForms as $form)
                                    @php $isExplicitlySelected = in_array($form['id'] ?? '', $integration->selected_form_ids ?? []); @endphp
                                    <label class="cursor-pointer block">
                                        <div class="flex items-center gap-3 p-3 border rounded-xl transition-colors
                                                    {{ $isExplicitlySelected ? 'border-blue-300 bg-blue-50' : 'border-gray-200 hover:border-gray-300' }}">
                                            <input type="checkbox" name="selected_forms[]" value="{{ $form['id'] }}"
                                                   {{ $isExplicitlySelected ? 'checked' : '' }}
                                                   class="rounded text-blue-600">
                                            <div class="flex-1">
                                                <p class="font-medium text-gray-800 text-sm">{{ $form['name'] ?? 'Unnamed' }}</p>
                                                <div class="flex flex-wrap items-center gap-2 text-xs text-gray-400 mt-0.5">
                                                    <span class="px-1.5 py-0.5 rounded {{ ($form['status'] ?? '') === 'ACTIVE' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                                                        {{ ucfirst(strtolower($form['status'] ?? 'unknown')) }}
                                                    </span>
                                                    @if(isset($form['leads_count']))
                                                        <span><x-icon name="download" class="h-4 w-4 inline" /> {{ number_format($form['leads_count']) }} leads</span>
                                                    @endif
                                                    @if(isset($form['created_time']))
                                                        <span><x-icon name="calendar" class="h-4 w-4 inline" /> {{ \Carbon\Carbon::parse($form['created_time'])->format('d M Y') }}</span>
                                                    @endif
                                                    <span class="font-mono">{{ $form['id'] ?? '' }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </label>
                                @empty
                                    <div class="text-center py-6 text-gray-400 text-sm">
                                        No lead forms found. Create Lead Ad campaigns in Meta Ads Manager first.
                                    </div>
                                @endforelse
                            </div>

                            <button type="submit" class="btn-primary btn-sm"><x-icon name="database" class="h-4 w-4 inline" /> Update Form Selection</button>
                        </form>
                    </div>
                </div>
            @endforeach

            <!-- ============= DATE RANGE SYNC ============= -->
            <div class="card p-6 mb-6" x-data="dateRangeSync()">
                <h3 class="font-semibold text-gray-800 mb-1"><x-icon name="calendar" class="h-4 w-4 inline" /> Sync Leads by Date Range</h3>
                <p class="text-sm text-gray-500 mb-4">Pull leads from Meta for a specific date range. Great for importing historical leads.</p>

                <form method="POST" action="{{ route('meta.sync') }}">
                    @csrf

                    @if($integrations->count() > 1)
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Facebook Page</label>
                            <select name="integration_id" x-model="pageId" class="input-field">
                                <option value="">All connected Pages (uses each Page's selected forms)</option>
                                @foreach($integrations as $integration)
                                    <option value="{{ $integration->id }}">{{ $integration->page_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <input type="hidden" name="integration_id" value="{{ $integrations->first()->id }}" x-init="pageId = '{{ $integrations->first()->id }}'">
                    @endif

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
                            <input type="date" name="date_from" x-model="dateFrom"
                                   class="input-field" max="{{ now()->format('Y-m-d') }}">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
                            <input type="date" name="date_to" x-model="dateTo"
                                   class="input-field" max="{{ now()->format('Y-m-d') }}">
                        </div>
                    </div>

                    <!-- Form filter (optional, only when a single Page is chosen) -->
                    <div class="mb-4" x-show="pageId" x-cloak>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Sync from specific forms <span class="text-gray-400">(optional — leave empty for the Page's selected forms)</span>
                        </label>
                        @foreach($integrations as $integration)
                            <div x-show="pageId == '{{ $integration->id }}'" x-cloak
                                 class="grid grid-cols-1 md:grid-cols-2 gap-2 max-h-40 overflow-y-auto border border-gray-200 rounded-xl p-3">
                                @forelse($integration->available_forms ?? [] as $form)
                                    <label class="flex items-center gap-2 text-sm text-gray-600 cursor-pointer hover:bg-gray-50 p-1 rounded">
                                        <input type="checkbox" name="form_ids[]" value="{{ $form['id'] }}"
                                               :disabled="pageId != '{{ $integration->id }}'"
                                               class="rounded text-blue-600">
                                        {{ $form['name'] ?? $form['id'] }}
                                    </label>
                                @empty
                                    <p class="text-xs text-gray-400">No forms loaded for this Page.</p>
                                @endforelse
                            </div>
                        @endforeach
                    </div>

                    <!-- Limit -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Max leads to fetch <span class="text-gray-400">(per form)</span>
                        </label>
                        <select name="limit" class="input-field w-48">
                            <option value="50">50 leads</option>
                            <option value="100">100 leads</option>
                            <option value="250">250 leads</option>
                            <option value="500" selected>500 leads</option>
                            <option value="1000">1,000 leads (max)</option>
                        </select>
                    </div>

                    <!-- Quick date buttons -->
                    <div class="flex flex-wrap gap-2 mb-4">
                        <button type="button" @click="setRange('today')" class="btn-secondary btn-sm text-xs">Today</button>
                        <button type="button" @click="setRange('yesterday')" class="btn-secondary btn-sm text-xs">Yesterday</button>
                        <button type="button" @click="setRange('7days')" class="btn-secondary btn-sm text-xs">Last 7 Days</button>
                        <button type="button" @click="setRange('30days')" class="btn-secondary btn-sm text-xs">Last 30 Days</button>
                        <button type="button" @click="setRange('90days')" class="btn-secondary btn-sm text-xs">Last 90 Days</button>
                        <button type="button" @click="setRange('thismonth')" class="btn-secondary btn-sm text-xs">This Month</button>
                        <button type="button" @click="setRange('lastmonth')" class="btn-secondary btn-sm text-xs">Last Month</button>
                    </div>

                    <div class="flex items-center gap-3">
                        <button type="submit" class="btn-primary flex items-center gap-2">
                            <x-icon name="download" class="h-4 w-4 inline" /> Fetch & Sync Leads
                        </button>
                        <p class="text-xs text-gray-400">
                            Duplicates will be automatically skipped
                        </p>
                    </div>
                </form>
            </div>

            <!-- ============= SYNC HISTORY ============= -->
            @if($syncLogs->isNotEmpty())
                <div class="card mb-6">
                    <div class="p-4 border-b border-gray-100">
                        <h3 class="font-semibold text-gray-800"><x-icon name="chart" class="h-4 w-4 inline" /> Sync History</h3>
                    </div>
                    <div class="divide-y divide-gray-50">
                        @foreach($syncLogs as $log)
                            <div class="p-4 flex items-center justify-between">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="{{ match($log->status) { 'completed' => 'text-green-500', 'failed' => 'text-red-500', 'running' => 'text-blue-500', default => 'text-gray-400' } }}">
                                            <x-icon :name="match($log->status) { 'completed' => 'check-circle', 'failed' => 'x-circle', 'running' => 'sync', default => 'clock' }" class="h-4 w-4 inline" />
                                        </span>
                                        <span class="text-sm font-medium text-gray-800">
                                            {{ ucfirst($log->type) }} sync
                                        </span>
                                        @if($integrations->count() > 1 && $log->integration)
                                            <span class="badge badge-blue text-xs">{{ $log->integration->page_name }}</span>
                                        @endif
                                        <span class="badge badge-gray text-xs">{{ $log->formatted_duration }}</span>
                                    </div>
                                    <div class="text-xs text-gray-400 mt-0.5">
                                        {{ $log->created_at->format('d M Y, h:i A') }}
                                        @if($log->date_from)
                                            · {{ $log->date_from->format('d M') }} — {{ $log->date_to?->format('d M') }}
                                        @endif
                                        @if($log->form_ids)
                                            · {{ count($log->form_ids) }} form(s)
                                        @endif
                                    </div>
                                    @if($log->error_message)
                                        <p class="text-xs text-red-500 mt-0.5">{{ $log->error_message }}</p>
                                    @endif
                                </div>
                                <div class="text-right text-xs">
                                    <p class="text-gray-600">
                                        <span class="font-semibold text-green-600">+{{ $log->leads_created }}</span> new
                                        @if($log->leads_updated > 0)
                                            · <span class="text-blue-600">{{ $log->leads_updated }}</span> updated
                                        @endif
                                        @if($log->leads_skipped > 0)
                                            · <span class="text-gray-400">{{ $log->leads_skipped }}</span> skipped
                                        @endif
                                    </p>
                                    <p class="text-gray-400">{{ $log->leads_fetched }} fetched</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- ============= HOW IT WORKS ============= -->
            <div class="card p-6">
                <h3 class="font-semibold text-gray-800 mb-3"><x-icon name="info" class="h-4 w-4 inline" /> How Lead Sync Works</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-gray-600">
                    <div class="flex items-start gap-3">
                        <span class="text-green-500 mt-0.5"><x-icon name="check" class="h-4 w-4" /></span>
                        <span><strong>Real-time:</strong> New leads from selected forms are automatically synced via webhook within seconds</span>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="text-green-500 mt-0.5"><x-icon name="check" class="h-4 w-4" /></span>
                        <span><strong>Date range:</strong> Pull historical leads from any date range using the sync tool above</span>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="text-green-500 mt-0.5"><x-icon name="check" class="h-4 w-4" /></span>
                        <span><strong>Form filtering:</strong> Only sync leads from forms you've selected — ignore test forms</span>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="text-green-500 mt-0.5"><x-icon name="check" class="h-4 w-4" /></span>
                        <span><strong>Deduplication:</strong> Duplicate leads (same Meta Lead ID) are automatically skipped</span>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="text-green-500 mt-0.5"><x-icon name="check" class="h-4 w-4" /></span>
                        <span><strong>Campaign tracking:</strong> Campaign name, ad set, ad name are captured automatically</span>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="text-green-500 mt-0.5"><x-icon name="check" class="h-4 w-4" /></span>
                        <span><strong>Quick sync:</strong> One-click sync for last 24 hours of leads</span>
                    </div>
                </div>
            </div>

        @else
            <!-- ============= NOT CONNECTED STATE ============= -->
            <div class="card p-8 text-center">
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">
                    <x-icon name="facebook" class="h-7 w-7" />
                </div>

                <h3 class="text-base font-semibold text-gray-800 mb-2">Connect Your Facebook Page</h3>
                <p class="text-gray-500 text-sm mb-6 max-w-md mx-auto">
                    Auto-sync leads from your Facebook and Instagram Lead Ads. Select specific forms and import historical leads.
                    The same Facebook login also links your WhatsApp Business number (WABA) for click-to-WhatsApp ads and chats.
                </p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-8 max-w-lg mx-auto text-left">
                    @foreach([
                        'Select which ad forms to sync',
                        'Import leads by date range',
                        'Real-time webhook sync',
                        'Automatic deduplication',
                        'Campaign & ad tracking',
                        'Links your WhatsApp Business number too',
                        '2-minute setup',
                    ] as $benefit)
                        <div class="flex items-center gap-2 text-sm text-gray-600">
                            <x-icon name="check-circle" class="h-4 w-4 shrink-0 text-green-600" />
                            <span>{{ $benefit }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center justify-center gap-3">
                    @if ($embedded['enabled'])
                        <a href="{{ route('whatsapp-business.embedded-signup') }}"
                           class="inline-flex items-center gap-2 px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl transition-colors"
                           title="Meta Embedded Signup: WhatsApp Business number + Facebook Pages + ads management in one login">
                            <x-icon name="facebook" class="h-5 w-5" />
                            Connect with Meta
                        </a>
                        <a href="{{ route('meta.connect') }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl border border-gray-200 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                            Connect Facebook Pages only
                        </a>
                    @else
                        <a href="{{ route('meta.connect') }}"
                           class="inline-flex items-center gap-2 px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl transition-colors">
                            <x-icon name="facebook" class="h-5 w-5" />
                            Connect Facebook Page
                        </a>
                    @endif
                </div>

                <div class="mx-auto mt-6 grid max-w-2xl grid-cols-1 gap-3 text-left sm:grid-cols-3">
                    @foreach ($permissionGroups as $group)
                        @php $groupIcon = ['whatsapp' => 'whatsapp', 'leads' => 'facebook', 'ads' => 'megaphone'][$group['key']] ?? 'check-circle'; @endphp
                        <div class="rounded-xl border border-gray-200 p-3">
                            <x-icon :name="$groupIcon" class="h-5 w-5 text-blue-600" />
                            <p class="mt-2 text-sm font-semibold text-gray-800">{{ $group['title'] }}</p>
                            <p class="mt-0.5 text-xs leading-5 text-gray-500">{{ $group['detail'] }}</p>
                        </div>
                    @endforeach
                </div>

                <p class="text-xs text-gray-400 mt-4">
                    Permissions: Pages and lead retrieval, WhatsApp Business management and messaging, ads management. Only what you approve on the Facebook screen is granted.
                </p>
            </div>
        @endif
    </div>

    @push('scripts')
    <script>
        function dateRangeSync() {
            return {
                pageId: '',
                dateFrom: '{{ now()->subDays(7)->format("Y-m-d") }}',
                dateTo: '{{ now()->format("Y-m-d") }}',

                setRange(range) {
                    const today = new Date();
                    const format = (d) => d.toISOString().split('T')[0];

                    switch (range) {
                        case 'today':
                            this.dateFrom = format(today);
                            this.dateTo = format(today);
                            break;
                        case 'yesterday':
                            const yesterday = new Date(today);
                            yesterday.setDate(yesterday.getDate() - 1);
                            this.dateFrom = format(yesterday);
                            this.dateTo = format(yesterday);
                            break;
                        case '7days':
                            const d7 = new Date(today);
                            d7.setDate(d7.getDate() - 7);
                            this.dateFrom = format(d7);
                            this.dateTo = format(today);
                            break;
                        case '30days':
                            const d30 = new Date(today);
                            d30.setDate(d30.getDate() - 30);
                            this.dateFrom = format(d30);
                            this.dateTo = format(today);
                            break;
                        case '90days':
                            const d90 = new Date(today);
                            d90.setDate(d90.getDate() - 90);
                            this.dateFrom = format(d90);
                            this.dateTo = format(today);
                            break;
                        case 'thismonth':
                            const thisMonth = new Date(today.getFullYear(), today.getMonth(), 1);
                            this.dateFrom = format(thisMonth);
                            this.dateTo = format(today);
                            break;
                        case 'lastmonth':
                            const lastMonthStart = new Date(today.getFullYear(), today.getMonth() - 1, 1);
                            const lastMonthEnd = new Date(today.getFullYear(), today.getMonth(), 0);
                            this.dateFrom = format(lastMonthStart);
                            this.dateTo = format(lastMonthEnd);
                            break;
                    }
                }
            }
        }
    </script>
    @endpush
</x-app-layout>