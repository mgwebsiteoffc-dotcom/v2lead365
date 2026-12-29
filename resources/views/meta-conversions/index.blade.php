<x-app-layout>
    <x-slot:title>Meta Conversions API</x-slot:title>

    <x-integration-tabs group="meta" />

    <div class="mb-6">
        <div class="flex items-center gap-3">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-100"><x-icon name="target" class="h-6 w-6" /></div>
            <div>
                <h2 class="page-title">Meta Conversions API (CAPI)</h2>
                <p class="text-sm text-gray-500">Send lead and sale signals from your CRM to Meta so ads find more people like your customers.</p>
            </div>
        </div>
    </div>

    @php
        $hasDataset = filled($pixelSetting?->dataset_id) || filled($pixelSetting?->pixel_id);
        $hasToken = filled($pixelSetting?->access_token);
        $isEnabled = (bool) $pixelSetting?->capi_enabled;
        $isTested = (bool) ($isTested ?? false);
        $stepsDone = ($hasDataset ? 1 : 0) + ($hasToken ? 1 : 0) + ($isEnabled ? 1 : 0) + ($isTested ? 1 : 0);
    @endphp

    <!-- Guided setup: 4 steps, each lights up as the admin completes it -->
    <div class="card p-5 mb-6{{ $stepsDone === 4 ? ' bg-green-50/60 border-green-200' : '' }}">
        <div class="flex items-center justify-between gap-4 mb-4">
            <div>
                <h3 class="font-semibold text-gray-800">
                    @if($stepsDone === 4)
                        <x-icon name="check-circle" class="h-5 w-5 inline text-green-600" /> You're connected — events are flowing to Meta
                    @elseif($stepsDone === 0)
                        <x-icon name="rocket" class="h-5 w-5 inline text-blue-600" /> Set up in 4 quick steps
                    @else
                        <x-icon name="rocket" class="h-5 w-5 inline text-blue-600" /> Setup: {{ $stepsDone }} of 4 done
                    @endif
                </h3>
                <p class="text-xs text-gray-500 mt-0.5">
                    Meta's 2026 best practice is to run the <strong>Meta Pixel on your website and the Conversions API from your CRM together</strong> —
                    both send the same <code>event_id</code> so Meta counts each conversion once. No coding needed here: paste two values and switch it on.
                </p>
            </div>
            <span class="text-2xl font-bold {{ $stepsDone === 4 ? 'text-green-600' : 'text-blue-600' }}">{{ $stepsDone }}/4</span>
        </div>

        <ol class="grid grid-cols-1 md:grid-cols-4 gap-3">
            @foreach([
                ['done' => $hasDataset, 'title' => '1 · Dataset ID', 'body' => $hasDataset ? 'Saved: ' . ($pixelSetting->dataset_id ?: $pixelSetting->pixel_id) : 'Copy the number from Events Manager → your Dataset → Settings.'],
                ['done' => $hasToken, 'title' => '2 · Access token', 'body' => $hasToken ? 'Token saved (encrypted).' : 'Events Manager → Dataset → Conversions API → Generate access token.'],
                ['done' => $isEnabled, 'title' => '3 · Switch on', 'body' => $isEnabled ? 'Events fire automatically as leads move stages.' : 'Tick "Enable Conversions API" and save.'],
                ['done' => $isTested, 'title' => '4 · Test & go live', 'body' => $isTested ? 'A test event was accepted by Meta.' : 'Add a Test Event Code, click Send test event, then remove the code.'],
            ] as $step)
                <li class="rounded-xl border p-3 {{ $step['done'] ? 'border-green-200 bg-white' : 'border-gray-200 bg-gray-50' }}">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center flex-shrink-0 {{ $step['done'] ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-500' }}">
                            @if($step['done'])
                                <x-icon name="check" class="h-3.5 w-3.5" />
                            @endif
                        </span>
                        <span class="text-sm font-semibold {{ $step['done'] ? 'text-gray-800' : 'text-gray-600' }}">{{ $step['title'] }}</span>
                    </div>
                    <p class="text-xs text-gray-500 leading-relaxed">{{ $step['body'] }}</p>
                </li>
            @endforeach
        </ol>

        @if($isEnabled && $hasToken && !$isTested)
            <p class="mt-3 text-xs text-amber-700"><x-icon name="alert-triangle" class="h-4 w-4 inline" />
                Not tested yet. Paste a <strong>Test Event Code</strong> (Events Manager → Test Events) in the form below and click <strong>Send test event</strong> — it works even with no leads yet.
            </p>
        @endif
    </div>

    <!-- Stats (if enabled) -->
    @if($pixelSetting && $pixelSetting->capi_enabled)
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="card p-4">
                <p class="text-2xl font-bold text-gray-800">{{ number_format($stats['total']) }}</p>
                <p class="text-sm text-gray-500">Total Events</p>
            </div>
            <div class="card p-4">
                <p class="text-2xl font-bold text-green-600">{{ number_format($stats['sent']) }}</p>
                <p class="text-sm text-gray-500">Sent to Meta</p>
            </div>
            <div class="card p-4">
                <p class="text-2xl font-bold text-red-500">{{ number_format($stats['failed']) }}</p>
                <p class="text-sm text-gray-500">Failed</p>
            </div>
            <div class="card p-4">
                <p class="text-2xl font-bold text-blue-600">{{ $stats['success_rate'] }}%</p>
                <p class="text-sm text-gray-500">Success Rate</p>
            </div>
        </div>

        <!-- Events by type -->
        @if(!empty($stats['by_event']))
            <div class="card p-5 mb-6">
                <h3 class="font-semibold text-gray-800 mb-3"><x-icon name="chart" class="h-4 w-4 inline" /> Events Sent (All Time)</h3>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    @foreach($stats['by_event'] as $eventName => $count)
                        @php $stdEvent = $standardEvents[$eventName] ?? null; @endphp
                        <div class="bg-gray-50 rounded-lg p-3 text-center">
                            <div class="text-2xl mb-1"><x-icon :name="$stdEvent['icon'] ?? 'chart'" class="h-6 w-6" /></div>
                            <p class="text-lg font-bold text-gray-800">{{ number_format($count) }}</p>
                            <p class="text-xs text-gray-500">{{ $eventName }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Settings Form -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Connection settings -->
            <div class="card p-6">
                <h3 class="font-semibold text-gray-800 mb-1"><x-icon name="settings" class="h-4 w-4 inline" /> Connection settings</h3>
                <p class="text-xs text-gray-500 mb-4">Both values come from the same place: <a href="https://business.facebook.com/events_manager" target="_blank" rel="noopener" class="text-blue-600 hover:underline">Meta Events Manager → your Dataset</a>. Need a Dataset first? Create one and choose "Connect via Conversions API".</p>

                <form method="POST" action="{{ route('capi.save-settings') }}">
                    @csrf

                    <!-- Enable Toggle -->
                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-xl mb-4">
                        <div>
                            <p class="font-medium text-gray-700">Enable Conversions API</p>
                            <p class="text-xs text-gray-500 mt-0.5">Sends a signal to Meta every time a lead moves to a mapped stage. Keep your Meta Pixel on the website too — they work as a pair.</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="capi_enabled" value="1" class="sr-only peer"
                                   {{ ($pixelSetting?->capi_enabled) ? 'checked' : '' }}>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>

                    <div class="space-y-4">
                        <!-- Dataset ID (primary) -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Dataset ID <span class="text-red-500">*</span>
                                <a href="https://business.facebook.com/events_manager" target="_blank" rel="noopener" class="text-blue-500 text-xs ml-1">Where is it? →</a>
                            </label>
                            <input type="text" name="dataset_id" value="{{ $pixelSetting?->dataset_id }}"
                                   class="input-field" placeholder="e.g. 123456789012345" inputmode="numeric">
                            <p class="text-xs text-gray-500 mt-0.5">The long number at the top of your Dataset in Events Manager. If you only have a Pixel ID, paste it in the field below instead.</p>
                        </div>

                        <!-- Pixel ID (legacy / alternative) -->
                        <details class="group">
                            <summary class="cursor-pointer text-sm text-gray-600 hover:text-gray-800 select-none">I only have a Pixel ID (older setups)</summary>
                            <div class="mt-3">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Meta Pixel ID <span class="text-xs text-gray-400">(optional — used when no Dataset ID is set)</span></label>
                                <input type="text" name="pixel_id" value="{{ $pixelSetting?->pixel_id }}"
                                       class="input-field" placeholder="123456789012345" inputmode="numeric">
                            </div>
                        </details>

                        <!-- Access Token -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Access token <span class="text-red-500">*</span>
                                <a href="https://developers.facebook.com/docs/marketing-api/conversions-api/get-started" target="_blank" rel="noopener" class="text-blue-500 text-xs ml-1">How to generate →</a>
                            </label>
                            <input type="password" name="access_token" autocomplete="new-password"
                                   class="input-field font-mono text-sm"
                                   placeholder="{{ $pixelSetting?->access_token ? '•••••••••••••••• (saved — leave blank to keep)' : 'Paste the access token you generated' }}">
                            @if($pixelSetting?->access_token)
                                <p class="text-xs text-green-700 mt-0.5"><x-icon name="check" class="h-4 w-4 inline" /> Token saved (stored encrypted). Leave blank to keep the existing one.</p>
                            @else
                                <p class="text-xs text-gray-500 mt-0.5">In Events Manager: Dataset → Settings → Conversions API → <em>Generate access token</em>. Copy the whole string.</p>
                            @endif
                        </div>

                        <!-- Test Event Code -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Test event code <span class="text-xs text-gray-400">(only while testing)</span>
                            </label>
                            <input type="text" name="test_event_code" value="{{ $pixelSetting?->test_event_code }}"
                                   class="input-field" placeholder="TEST12345">
                            <p class="text-xs text-gray-500 mt-0.5">Events Manager → <strong>Test Events</strong> tab → copy the code, click <strong>Send test event</strong> below, and watch it appear there. <strong>Remove the code before going live</strong> — while it's set, real events are routed to the test tab only.</p>
                        </div>

                        <!-- Dedup -->
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                            <div>
                                <p class="text-sm font-medium text-gray-700">Deduplicate events</p>
                                <p class="text-xs text-gray-500">Meta merges identical events (same <code>event_id</code>) from the Pixel and this API within 48 hours, so a conversion is never counted twice. Recommended: on.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="dedup_enabled" value="1" class="sr-only peer"
                                       {{ ($pixelSetting?->dedup_enabled ?? true) ? 'checked' : '' }}>
                                <div class="w-11 h-6 bg-gray-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                            </label>
                        </div>
                    </div>

                    <div class="mt-4 pt-4 border-t flex flex-wrap items-center gap-3">
                        <button type="submit" class="btn-primary btn-sm">Save settings</button>
                        <button type="button" id="test-capi-btn"
                                class="btn-secondary btn-sm flex items-center gap-1">
                            <x-icon name="sliders" class="h-4 w-4 inline" /> Send test event
                        </button>
                        @if($pixelSetting && !$pixelSetting->capi_enabled)
                            <span class="text-xs text-gray-400">Tip: save first, then send a test event.</span>
                        @endif
                    </div>

                    <!-- Test Result -->
                    <div id="test-result" class="hidden mt-3 p-3 rounded-lg text-sm"></div>
                </form>
            </div>

            <!-- Per-page Pixel overrides (only when several Pages are connected) -->
            @if($pages->count() > 1)
                <div class="card p-6">
                    <h3 class="font-semibold text-gray-800 mb-1"><x-icon name="facebook" class="h-4 w-4 inline" /> Pixel per Facebook Page <span class="text-xs font-normal text-gray-400">(optional)</span></h3>
                    <p class="text-sm text-gray-500 mb-4">
                        By default every Page uses the Pixel configured above. If a Page's ads run on a different Pixel / Dataset,
                        set it here — leads from that Page will send their conversion events to it. Leave blank to keep using the default.
                        Event mapping, dedup and the on/off switch stay shared.
                    </p>

                    <div class="space-y-3">
                        @foreach($pages as $page)
                            @php $override = $pagePixels->get($page->id); @endphp
                            <div class="border border-gray-200 rounded-xl" x-data="{ open: false }">
                                <button type="button" @click="open = !open" class="w-full flex items-center justify-between p-3 text-left">
                                    <div>
                                        <p class="font-medium text-gray-800 text-sm">{{ $page->page_name }}</p>
                                        <p class="text-xs text-gray-400">Page ID: {{ $page->page_id }}</p>
                                    </div>
                                    @if($override)
                                        <span class="badge badge-blue text-xs">Own Pixel: {{ $override->dataset_id ?: $override->pixel_id ?: 'custom token' }}</span>
                                    @else
                                        <span class="badge badge-gray text-xs">Default Pixel</span>
                                    @endif
                                </button>

                                <div x-show="open" x-cloak class="p-3 border-t border-gray-100">
                                    <form method="POST" action="{{ route('capi.page-pixel.save', $page->id) }}">
                                        @csrf
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                            <div>
                                                <label class="block text-xs font-medium text-gray-600 mb-1">Pixel ID</label>
                                                <input type="text" name="pixel_id" value="{{ $override?->pixel_id }}" class="input-field" placeholder="Use default">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-gray-600 mb-1">Dataset ID</label>
                                                <input type="text" name="dataset_id" value="{{ $override?->dataset_id }}" class="input-field" placeholder="Use default">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-gray-600 mb-1">Access Token</label>
                                                <input type="password" name="access_token" class="input-field" autocomplete="off"
                                                       placeholder="{{ $override?->access_token ? '•••••• (saved — leave blank to keep)' : 'Use default token' }}">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-gray-600 mb-1">Test Event Code</label>
                                                <input type="text" name="test_event_code" value="{{ $override?->test_event_code }}" class="input-field" placeholder="Use default">
                                            </div>
                                        </div>
                                        <button type="submit" class="btn-primary btn-sm mt-3"><x-icon name="database" class="h-4 w-4 inline" /> Save for this Page</button>
                                    </form>
                                    @if($override)
                                        <form method="POST" action="{{ route('capi.page-pixel.delete', $page->id) }}" class="mt-2"
                                              onsubmit="return confirm('Use the default Pixel for this Page?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-secondary btn-sm">Use default Pixel</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Stage → Event Mapping -->
            <div class="card p-6">
                <h3 class="font-semibold text-gray-800 mb-1"><x-icon name="map-pin" class="h-4 w-4 inline" /> Stage → Event Mapping</h3>
                <p class="text-sm text-gray-500 mb-4">
                    Configure which Meta event fires when a lead moves to each stage. This is the same mapping as the
                    <a href="{{ route('stage-events.index') }}" class="text-blue-600 hover:underline">Stage Events page</a>.
                </p>

                <form method="POST" action="{{ route('stage-events.save') }}">
                    @csrf

                    <div class="space-y-2">
                        @foreach($stages as $stage)
                            <div class="flex flex-wrap items-center gap-3 p-3 bg-gray-50 rounded-lg">
                                <input type="hidden" name="stages[{{ $loop->index }}][id]" value="{{ $stage->id }}">

                                <div class="flex items-center gap-2 flex-1 min-w-[8rem]">
                                    <div class="w-3 h-3 rounded-full flex-shrink-0" style="background-color: {{ $stage->color }}"></div>
                                    <span class="text-sm text-gray-700">{{ $stage->name }}</span>
                                    @if($stage->is_won)
                                        <span class="text-xs text-green-600">Won</span>
                                    @endif
                                    @if($stage->is_lost)
                                        <span class="text-xs text-red-500">Lost</span>
                                    @endif
                                </div>

                                <label class="flex items-center gap-1.5 flex-shrink-0 cursor-pointer">
                                    <input type="checkbox" name="stages[{{ $loop->index }}][meta_event_enabled]" value="1"
                                           {{ $stage->meta_event_enabled ? 'checked' : '' }}
                                           class="rounded text-blue-600 w-4 h-4">
                                    <span class="text-xs text-gray-500">Active</span>
                                </label>

                                <select name="stages[{{ $loop->index }}][meta_event_name]" class="input-field text-xs py-1 w-48">
                                    @foreach($stage->is_lost ? \App\Models\PipelineStage::getLostStageMetaEventOptions() : $metaEvents as $value => $label)
                                        <option value="{{ $value }}" title="{{ $label }}" {{ $stage->meta_event_name === $value ? 'selected' : '' }}>
                                            {{ \Illuminate\Support\Str::before($label, ' (') }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </div>

                    <p class="text-xs text-gray-400 mt-3">
                        Lost stages are optional: leave them as "No Event", or map them to the custom
                        <code>LeadLost</code> / <code>LeadSpam</code> events. Tick <strong>Active</strong> for an event to be sent.
                    </p>

                    <div class="mt-4 pt-4 border-t">
                        <button type="submit" class="btn-primary btn-sm">Save Stage Mapping</button>
                    </div>
                </form>
            </div>

            <!-- Bulk Retargeting -->
            <div class="card p-6">
                <h3 class="font-semibold text-gray-800 mb-1"><x-icon name="upload" class="h-4 w-4 inline" /> Bulk Send Events</h3>
                <p class="text-sm text-gray-500 mb-4">Send conversion events in bulk for existing leads (e.g., re-upload your customer list to Meta)</p>

                <form method="POST" action="{{ route('capi.bulk-send') }}">
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-4">
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Event to Send</label>
                            <select name="event_name" class="input-field text-sm py-2" required>
                                @foreach($standardEvents as $eventName => $eventInfo)
                                    <option value="{{ $eventName }}">{{ $eventName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Filter: Stage</label>
                            <select name="filter_stage_id" class="input-field text-sm py-2">
                                <option value="">All Stages</option>
                                @foreach($stages as $stage)
                                    <option value="{{ $stage->id }}">{{ $stage->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Filter: Source</label>
                            <select name="filter_source" class="input-field text-sm py-2">
                                <option value="">All Sources</option>
                                @foreach(['meta_ad' => 'Meta Ad', 'lead_form' => 'Lead Form', 'manual' => 'Manual', 'import' => 'Imported'] as $val => $label)
                                    <option value="{{ $val }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Filter: Priority</label>
                            <select name="filter_priority" class="input-field text-sm py-2">
                                <option value="">All Priorities</option>
                                @foreach(['hot' => 'Hot', 'warm' => 'Warm', 'cold' => 'Cold'] as $val => $label)
                                    <option value="{{ $val }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3 mb-4 text-xs text-yellow-700">
                        <x-icon name="alert-triangle" class="h-4 w-4 inline" /> This will send events for all matching leads. Use filters to target specific groups. Leads whose last update is more than 7 days old are skipped (Meta rejects older events). Events are deduplicated (same event won't be sent twice within 24h).
                    </div>

                    <button type="submit" class="btn-primary btn-sm"
                            onclick="return confirm('Send bulk events to Meta? This will fire immediately.')">
                        <x-icon name="upload" class="h-4 w-4 inline" /> Send Bulk Events
                    </button>
                </form>
            </div>
        </div>

        <!-- Right Sidebar -->
        <div class="space-y-6">
            <!-- Quick Actions -->
            <div class="card p-5">
                <h3 class="font-semibold text-gray-800 mb-3"><x-icon name="bolt" class="h-4 w-4 inline" /> Quick Actions</h3>
                <div class="space-y-2">
                    @if($stats['failed'] > 0)
                        <form method="POST" action="{{ route('capi.retry-failed') }}">
                            @csrf
                            <button class="w-full btn-sm bg-red-50 text-red-700 border border-red-200 rounded-xl px-3 py-2 text-xs font-medium hover:bg-red-100">
                                <x-icon name="sync" class="h-4 w-4 inline" /> Retry {{ $stats['failed'] }} Failed Events
                            </button>
                        </form>
                    @endif
                    <a href="#test-capi-btn" class="w-full btn-sm btn-secondary text-xs inline-flex items-center justify-center"
                       onclick="event.preventDefault(); document.getElementById('test-capi-btn')?.scrollIntoView({behavior:'smooth', block:'center'}); setTimeout(() => document.getElementById('test-capi-btn')?.focus(), 400);">
                        <x-icon name="sliders" class="h-4 w-4 inline" /> Send a test event
                    </a>
                </div>
            </div>

            <!-- Recent Events -->
            <div class="card">
                <div class="p-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="font-semibold text-gray-800 text-sm"><x-icon name="file-text" class="h-4 w-4 inline" /> Recent Events</h3>
                </div>
                <div class="divide-y divide-gray-50 max-h-96 overflow-y-auto">
                    @forelse($recentEvents as $event)
                        <div class="p-3">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-sm"><x-icon :name="$standardEvents[$event->event_name]['icon'] ?? 'chart'" class="h-4 w-4 inline" /></span>
                                        <span class="text-xs font-medium text-gray-700">{{ $event->event_name }}</span>
                                    </div>
                                    @if($event->lead)
                                        <a href="{{ route('leads.show', $event->lead) }}" class="text-xs text-gray-400 hover:text-blue-500">
                                            {{ $event->lead->name }}
                                        </a>
                                    @endif
                                </div>
                                <div class="text-right">
                                    {!! $event->status_badge !!}
                                    <p class="text-xs text-gray-400 mt-0.5">{{ $event->created_at->diffForHumans() }}</p>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-gray-400 text-sm">No events yet</div>
                    @endforelse
                </div>
            </div>

            <!-- Setup Guide -->
            <div class="card p-5">
                <h3 class="font-semibold text-gray-800 mb-3"><x-icon name="book-open" class="h-4 w-4 inline" /> How it works</h3>
                <ol class="space-y-3 text-xs text-gray-600">
                    <li class="flex gap-2">
                        <span class="w-5 h-5 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center font-bold flex-shrink-0 text-xs">1</span>
                        <span><strong>Pixel + API together.</strong> Keep the Meta Pixel on your landing pages. When the Pixel and this API both send an event with the same <code>event_id</code>, Meta counts it once.</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="w-5 h-5 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center font-bold flex-shrink-0 text-xs">2</span>
                        <span><strong>Every stage change = one event.</strong> Map stages below (e.g. New → <code>Lead</code>, Demo booked → <code>Schedule</code>, Won → <code>Purchase</code>). The event is sent the moment the lead moves, with that real timestamp.</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="w-5 h-5 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center font-bold flex-shrink-0 text-xs">3</span>
                        <span><strong>Best match quality.</strong> Leads from Meta lead ads are matched by their Meta lead ID. For every other lead we send a hashed email, phone, name, city, country and the Facebook click/browser IDs captured on your form — the more of these a lead has, the higher its Event Match Quality in Events Manager.</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="w-5 h-5 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center font-bold flex-shrink-0 text-xs">4</span>
                        <span><strong>7-day rule.</strong> Meta only accepts events up to 7 days old. Events are sent instantly, so this only matters for retries and bulk uploads of old leads — those are skipped automatically.</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="w-5 h-5 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center font-bold flex-shrink-0 text-xs">5</span>
                        <span><strong>Check quality.</strong> Events Manager → your Dataset → <em>Diagnostics</em> shows Event Match Quality. Aim for 6+; add email/phone fields to your forms if it is lower.</span>
                    </li>
                </ol>
            </div>

            <!-- Good to know -->
            <div class="card p-5">
                <h3 class="font-semibold text-gray-800 mb-2"><x-icon name="shield-check" class="h-4 w-4 inline" /> Good to know</h3>
                <ul class="space-y-2 text-xs text-gray-600">
                    <li class="flex gap-2"><x-icon name="check" class="h-4 w-4 text-green-600 flex-shrink-0 mt-0.5" /><span>Use a <strong>System User token</strong> with <code>ads_management</code> on the Dataset — it never expires, unlike a User token.</span></li>
                    <li class="flex gap-2"><x-icon name="check" class="h-4 w-4 text-green-600 flex-shrink-0 mt-0.5" /><span>Running ads for a different brand or Page? Set a Pixel per Page under <em>Pixel per Facebook Page</em>.</span></li>
                    <li class="flex gap-2"><x-icon name="check" class="h-4 w-4 text-green-600 flex-shrink-0 mt-0.5" /><span>Optimising for <em>conversion leads</em> (people who reach a later stage) needs roughly 200 leads/month with 1–40% reaching that stage within 28 days.</span></li>
                    <li class="flex gap-2"><x-icon name="check" class="h-4 w-4 text-green-600 flex-shrink-0 mt-0.5" /><span>Click-to-WhatsApp ad leads are sent as <code>business_messaging</code> events with the WhatsApp thread ID.</span></li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Send Event from Lead Detail (Modal trigger in Lead show page) -->
    <div id="send-event-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50" x-data="{ open: false }">
        <div class="bg-white rounded-2xl p-6 max-w-md w-full mx-4">
            <h3 class="font-bold text-gray-800 mb-3">Send Conversion Event</h3>
            <form method="POST" action="{{ route('capi.send-event') }}">
                @csrf
                <input type="hidden" name="lead_id" id="modal-lead-id">
                <select name="event_name" class="input-field mb-3">
                    @foreach($standardEvents as $eventName => $info)
                        <option value="{{ $eventName }}">{{ $eventName }}</option>
                    @endforeach
                </select>
                <input type="number" name="value" class="input-field mb-3" placeholder="Deal value (optional)">
                <div class="flex gap-2">
                    <button type="submit" class="btn-primary flex-1">Send to Meta</button>
                    <button type="button" onclick="document.getElementById('send-event-modal').classList.add('hidden')"
                            class="btn-secondary flex-1">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        // Send test event (works before any lead exists — uses a synthetic test user)
        (() => {
            const btn = document.getElementById('test-capi-btn');
            if (!btn) return;
            const original = btn.innerHTML;
            const resultDiv = () => document.getElementById('test-result');

            const show = (ok, message) => {
                const el = resultDiv();
                if (el) {
                    el.className = `mt-3 p-3 rounded-lg text-sm ${ok ? 'bg-green-50 text-green-800 border border-green-200' : 'bg-red-50 text-red-700 border border-red-200'}`;
                    el.textContent = message;
                    el.classList.remove('hidden');
                } else {
                    alert(message);
                }
            };

            btn.addEventListener('click', async () => {
                btn.disabled = true;
                btn.innerHTML = '<svg class="h-4 w-4 inline animate-spin" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z"/></svg> Sending…';

                try {
                    const response = await fetch('{{ route("capi.test") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ test_event_code: document.querySelector('[name="test_event_code"]')?.value ?? '' }),
                    });

                    const data = await response.json();
                    show(!!data.success, data.message);
                } catch (err) {
                    show(false, 'Network error — please try again.');
                } finally {
                    btn.disabled = false;
                    btn.innerHTML = original;
                }
            });
        })();
    </script>
    @endpush
</x-app-layout>