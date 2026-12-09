<x-app-layout>
    <x-slot:title>Meta Conversions API</x-slot:title>

    <x-integration-tabs group="meta" />

    <div class="mb-6">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center text-xl"><x-icon name="target" class="h-7 w-7" /></div>
            <div>
                <h2 class="text-xl font-bold text-gray-800">Meta Conversions API (CAPI)</h2>
                <p class="text-sm text-gray-500">Send conversion signals to Meta for better ad optimization</p>
            </div>
        </div>
    </div>

    <!-- What is CAPI Banner -->
    @if(!$pixelSetting || !$pixelSetting->capi_enabled)
        <div class="card p-6 mb-6 bg-gradient-to-r from-blue-50 to-indigo-50 border-blue-100">
            <div class="flex flex-col md:flex-row gap-4">
                <div class="flex-1">
                    <h3 class="font-bold text-blue-900 mb-2"><x-icon name="rocket" class="h-4 w-4 inline" /> Why Enable Conversions API?</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 text-sm text-blue-700">
                        @foreach([
                            ['wallet', 'Lower cost per lead by 20-40%'],
                            ['target', 'Better audience targeting quality'],
                            ['chart', 'Bypass iOS14 tracking restrictions'],
                            ['sync', 'Auto-send signals when lead progresses'],
                            ['chart', 'Tell Meta which leads became customers'],
                            ['shield-check', 'Works even with ad blockers'],
                        ] as [$icon, $benefit])
                            <div class="flex items-center gap-2">
                                <span>{{ $icon }}</span>
                                <span>{{ $benefit }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="flex-shrink-0 flex items-center">
                    <div class="text-center">
                        <p class="text-4xl font-bold text-blue-800">40%</p>
                        <p class="text-sm text-blue-600">Avg CPL reduction</p>
                    </div>
                </div>
            </div>
        </div>
    @endif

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
            <!-- Pixel Configuration -->
            <div class="card p-6">
                <h3 class="font-semibold text-gray-800 mb-4"><x-icon name="settings" class="h-4 w-4 inline" /> Pixel Configuration</h3>

                <form method="POST" action="{{ route('capi.save-settings') }}">
                    @csrf

                    <!-- Enable Toggle -->
                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-xl mb-4">
                        <div>
                            <p class="font-medium text-gray-700">Enable Conversions API</p>
                            <p class="text-xs text-gray-400 mt-0.5">Automatically send events to Meta when leads progress</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="capi_enabled" value="1" class="sr-only peer"
                                   {{ ($pixelSetting?->capi_enabled) ? 'checked' : '' }}>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>

                    <div class="space-y-4">
                        <!-- Pixel ID -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Meta Pixel ID
                                <a href="https://business.facebook.com/events_manager" target="_blank" class="text-blue-500 text-xs ml-1">Find it →</a>
                            </label>
                            <input type="text" name="pixel_id" value="{{ $pixelSetting?->pixel_id }}"
                                   class="input-field" placeholder="123456789012345">
                            <p class="text-xs text-gray-400 mt-0.5">Found in Meta Events Manager</p>
                        </div>

                        <!-- Dataset ID (alternative to pixel) -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Dataset ID (optional)
                                <span class="text-xs text-gray-400">Use this OR Pixel ID</span>
                            </label>
                            <input type="text" name="dataset_id" value="{{ $pixelSetting?->dataset_id }}"
                                   class="input-field" placeholder="987654321098765">
                        </div>

                        <!-- Access Token -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                CAPI Access Token
                                <a href="https://developers.facebook.com/docs/marketing-api/conversions-api/get-started" target="_blank" class="text-blue-500 text-xs ml-1">How to get →</a>
                            </label>
                            <input type="password" name="access_token"
                                   class="input-field"
                                   placeholder="{{ $pixelSetting?->access_token ? '••••••••••••••••' : 'Paste your access token here' }}">
                            @if($pixelSetting?->access_token)
                                <p class="text-xs text-green-600 mt-0.5"><x-icon name="check" class="h-4 w-4 inline" /> Token saved (leave blank to keep existing)</p>
                            @else
                                <p class="text-xs text-gray-400 mt-0.5">Generate from Meta Events Manager → Settings → Conversions API</p>
                            @endif
                        </div>

                        <!-- Test Event Code -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Test Event Code
                                <span class="text-xs text-gray-400">(optional — for testing only)</span>
                            </label>
                            <input type="text" name="test_event_code" value="{{ $pixelSetting?->test_event_code }}"
                                   class="input-field" placeholder="TEST12345">
                            <p class="text-xs text-gray-400 mt-0.5">Found in Events Manager → Test Events tab. Remove before going live.</p>
                        </div>

                        <!-- Dedup -->
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                            <div>
                                <p class="text-sm font-medium text-gray-700">Event Deduplication</p>
                                <p class="text-xs text-gray-400">Prevent duplicate events within 24 hours</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="dedup_enabled" value="1" class="sr-only peer"
                                       {{ ($pixelSetting?->dedup_enabled ?? true) ? 'checked' : '' }}>
                                <div class="w-11 h-6 bg-gray-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                            </label>
                        </div>
                    </div>

                    <div class="mt-4 pt-4 border-t flex gap-3">
                        <button type="submit" class="btn-primary btn-sm">Save Settings</button>
                        @if($pixelSetting && $pixelSetting->pixel_id)
                            <button type="button" id="test-capi-btn"
                                    class="btn-secondary btn-sm flex items-center gap-1">
                                <x-icon name="sliders" class="h-4 w-4 inline" /> Test Connection
                            </button>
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
                                @foreach(['hot' => '<x-icon name="circle" class="h-4 w-4 inline" /> Hot', 'warm' => '<x-icon name="circle" class="h-4 w-4 inline" /> Warm', 'cold' => '<x-icon name="circle" class="h-4 w-4 inline" /> Cold'] as $val => $label)
                                    <option value="{{ $val }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3 mb-4 text-xs text-yellow-700">
                        <x-icon name="alert-triangle" class="h-4 w-4 inline" /> This will send events for all matching leads. Use filters to target specific groups. Events are deduplicated (same event won't be sent twice within 24h).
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
                    <button id="test-capi-btn-2" class="w-full btn-sm btn-secondary text-xs">
                        <x-icon name="sliders" class="h-4 w-4 inline" /> Send Test Event
                    </button>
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
                <h3 class="font-semibold text-gray-800 mb-3"><x-icon name="book-open" class="h-4 w-4 inline" /> Setup Guide</h3>
                <ol class="space-y-3 text-xs text-gray-600">
                    <li class="flex gap-2">
                        <span class="w-5 h-5 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center font-bold flex-shrink-0 text-xs">1</span>
                        <span>Go to <a href="https://business.facebook.com/events_manager" target="_blank" class="text-blue-500 underline">Meta Events Manager</a></span>
                    </li>
                    <li class="flex gap-2">
                        <span class="w-5 h-5 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center font-bold flex-shrink-0 text-xs">2</span>
                        <span>Select your Pixel → Settings</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="w-5 h-5 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center font-bold flex-shrink-0 text-xs">3</span>
                        <span>Under "Conversions API" → Generate Access Token</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="w-5 h-5 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center font-bold flex-shrink-0 text-xs">4</span>
                        <span>Copy your Pixel ID and Access Token here</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="w-5 h-5 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center font-bold flex-shrink-0 text-xs">5</span>
                        <span>Enable CAPI and test with Test Event Code</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="w-5 h-5 bg-green-100 text-green-600 rounded-full flex items-center justify-center font-bold flex-shrink-0 text-xs"><x-icon name="check" class="h-4 w-4" /></span>
                        <span>Events auto-fire as leads progress through pipeline!</span>
                    </li>
                </ol>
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
        // Test CAPI button
        ['test-capi-btn', 'test-capi-btn-2'].forEach(id => {
            const btn = document.getElementById(id);
            if (btn) {
                btn.addEventListener('click', async function() {
                    btn.textContent = 'Testing...';
                    btn.disabled = true;

                    try {
                        const response = await fetch('{{ route("capi.test") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json',
                            },
                        });

                        const data = await response.json();

                        const resultDiv = document.getElementById('test-result');
                        if (resultDiv) {
                            resultDiv.className = `mt-3 p-3 rounded-lg text-sm ${data.success ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-red-50 text-red-700 border border-red-200'}`;
                            resultDiv.textContent = data.message;
                            resultDiv.classList.remove('hidden');
                        } else {
                            alert(data.message);
                        }
                    } catch (err) {
                        alert('Network error. Please try again.');
                    } finally {
                        btn.textContent = 'Test Connection';
                        btn.disabled = false;
                    }
                });
            }
        });
    </script>
    @endpush
</x-app-layout>