<x-app-layout>
    <x-slot:title>Stage → Meta Event Mapping</x-slot:title>

    <x-integration-tabs group="meta" />

    <div class="mb-6">
        <div class="flex items-center gap-3 mb-2">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-100"><x-icon name="link" class="h-6 w-6" /></div>
            <div>
                <h2 class="page-title">Stage → Meta Event Mapping</h2>
                <p class="text-sm text-gray-500">Map your pipeline stages to Meta events for automatic ad optimization</p>
            </div>
        </div>
    </div>

    <!-- CAPI Status Banner -->
    @if(!$capiEnabled)
        <div class="card p-5 mb-6 bg-yellow-50 border-yellow-200">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="font-semibold text-yellow-800"><x-icon name="alert-triangle" class="h-4 w-4 inline" /> Conversions API is not enabled</h3>
                    <p class="text-sm text-yellow-600 mt-0.5">Enable CAPI first to send events to Meta.</p>
                </div>
                <a href="{{ route('capi.index') }}" class="btn-primary btn-sm">Setup CAPI →</a>
            </div>
        </div>
    @else
        <!-- Stats Banner -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="card p-4">
                <p class="text-2xl font-bold text-green-600">{{ number_format($totalSent) }}</p>
                <p class="text-sm text-gray-500">Events Sent</p>
            </div>
            <div class="card p-4">
                <p class="text-2xl font-bold text-red-500">{{ number_format($totalFailed) }}</p>
                <p class="text-sm text-gray-500">Failed</p>
            </div>
            <div class="card p-4">
                <p class="text-2xl font-bold text-blue-600">{{ $stages->where('meta_event_enabled', true)->count() }}</p>
                <p class="text-sm text-gray-500">Stages Mapped</p>
            </div>
            <div class="card p-4">
                <p class="text-2xl font-bold text-gray-600">{{ $stages->count() }}</p>
                <p class="text-sm text-gray-500">Total Stages</p>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: Mapping Form -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Visual Funnel -->
            <div class="card p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-gray-800"><x-icon name="chart" class="h-4 w-4 inline" /> Stage → Event Funnel</h3>
                    <div class="text-xs text-gray-400">
                        Events fire automatically when leads move between stages
                    </div>
                </div>

                <!-- How it works -->
                <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 mb-6">
                    <div class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/70 text-blue-700"><x-icon name="lightbulb" class="h-4 w-4" /></span>
                        <div class="text-sm text-blue-700">
                            <p class="font-semibold mb-1">How Stage-Event Sync Works:</p>
                            <ol class="list-decimal list-inside space-y-0.5 text-blue-600 text-xs">
                                <li>Lead moves from "New" → "Contacted" in your pipeline</li>
                                <li>Lead365 detects "Contacted" stage is mapped to "Contact" event</li>
                                <li>Lead365 sends "Contact" event to Meta via Conversions API</li>
                                <li>Meta uses this signal to optimize your ads for better leads</li>
                                <li>Your cost per lead drops as Meta learns your funnel <x-icon name="target" class="h-4 w-4" /></li>
                            </ol>
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('stage-events.save') }}" id="mapping-form">
                    @csrf

                    <div class="space-y-3">
                        @foreach($stages as $stage)
                            @php
                                $funnelData = collect($funnelStats)->firstWhere('stage_id', $stage->id);
                            @endphp
                            <div class="bg-gray-50 border border-gray-200 rounded-xl p-4 hover:bg-white transition-colors">
                                <div class="flex flex-col md:flex-row md:items-center gap-3">
                                    <!-- Stage Info -->
                                    <div class="flex items-center gap-3 md:w-48 flex-shrink-0">
                                        <div class="w-4 h-4 rounded-full flex-shrink-0" style="background-color: {{ $stage->color }}"></div>
                                        <div>
                                            <p class="font-medium text-gray-800 text-sm">{{ $stage->name }}</p>
                                            <p class="text-[10px] text-gray-400">
                                                {{ $funnelData['total_leads'] ?? 0 }} leads
                                                @if($stage->is_won) · <span class="text-green-600">Won</span> @endif
                                                @if($stage->is_lost) · <span class="text-red-500">Lost</span> @endif
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Arrow -->
                                    <div class="hidden md:flex items-center text-gray-300 px-2">→</div>

                                    <input type="hidden" name="stages[{{ $loop->index }}][id]" value="{{ $stage->id }}">

                                    <!-- Enable Toggle -->
                                    <label class="flex items-center gap-2 flex-shrink-0 cursor-pointer">
                                        <input type="checkbox" name="stages[{{ $loop->index }}][meta_event_enabled]" value="1"
                                               {{ $stage->meta_event_enabled ? 'checked' : '' }}
                                               class="rounded text-blue-600 w-4 h-4">
                                        <span class="text-xs text-gray-500">Active</span>
                                    </label>

                                    <!-- Event Selector -->
                                    <select name="stages[{{ $loop->index }}][meta_event_name]"
                                            class="input-field text-sm py-1.5 flex-1">
                                        @foreach($stage->is_lost ? \App\Models\PipelineStage::getLostStageMetaEventOptions() : $metaEvents as $value => $label)
                                            <option value="{{ $value }}"
                                                {{ $stage->meta_event_name === $value ? 'selected' : '' }}
                                                {{ $stage->is_won && $value === 'Purchase' ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>

                                    <!-- Value Multiplier -->
                                    @if($stage->is_lost)
                                        <input type="hidden" name="stages[{{ $loop->index }}][meta_event_value_multiplier]" value="1">
                                    @else
                                    <div class="flex items-center gap-1 flex-shrink-0">
                                        <label class="text-xs text-gray-400 whitespace-nowrap" title="Deal value × multiplier = event value">Value ×</label>
                                        <input type="number" name="stages[{{ $loop->index }}][meta_event_value_multiplier]"
                                               value="{{ $stage->meta_event_value_multiplier ?? 1 }}"
                                               class="input-field text-sm py-1.5 w-16" min="0" max="10" step="0.1">
                                    </div>
                                    @endif

                                    <!-- Stats -->
                                    @if($funnelData && ($funnelData['events_sent'] > 0 || $funnelData['events_failed'] > 0))
                                        <div class="flex items-center gap-2 flex-shrink-0 text-xs">
                                            <span class="text-green-600"><x-icon name="check-circle" class="h-4 w-4 inline" /> {{ $funnelData['events_sent'] }}</span>
                                            @if($funnelData['events_failed'] > 0)
                                                <span class="text-red-500"><x-icon name="x-circle" class="h-4 w-4 inline" /> {{ $funnelData['events_failed'] }}</span>
                                            @endif
                                        </div>
                                    @endif

                                    <!-- Test & Backfill -->
                                    @if($stage->meta_event_enabled && $stage->meta_event_name)
                                        <div class="flex items-center gap-1 flex-shrink-0">
                                            <button type="button"
                                                    onclick="testStageEvent({{ $stage->id }}, '{{ $stage->name }}')"
                                                    class="text-xs text-blue-500 hover:text-blue-700 px-1" title="Send test event">
                                                <x-icon name="sliders" class="h-4 w-4" />
                                            </button>
                                            <button type="submit" form="backfill-form-{{ $stage->id }}"
                                                    onclick="return confirm('Send {{ $stage->meta_event_name }} event for all leads in {{ $stage->name }}?')"
                                                    class="text-xs text-purple-500 hover:text-purple-700 px-1" title="Backfill existing leads">
                                                <x-icon name="upload" class="h-4 w-4" />
                                            </button>
                                        </div>
                                    @endif
                                </div>

                                <!-- Sync progress bar -->
                                @if($funnelData && $stage->meta_event_enabled && $funnelData['total_leads'] > 0)
                                    <div class="mt-2 flex items-center gap-2">
                                        <div class="flex-1 bg-gray-200 rounded-full h-1.5">
                                            <div class="h-1.5 rounded-full bg-green-500 transition-all"
                                                 style="width: {{ $funnelData['sync_rate'] }}%"></div>
                                        </div>
                                        <span class="text-[10px] text-gray-400">{{ $funnelData['sync_rate'] }}% synced</span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-6 flex gap-3">
                        <button type="submit" class="btn-primary"><x-icon name="database" class="h-4 w-4 inline" /> Save Mapping</button>
                        <a href="{{ route('capi.index') }}" class="btn-secondary btn-sm"><x-icon name="settings" class="h-4 w-4 inline" /> CAPI Settings</a>
                    </div>
                </form>

                {{-- Backfill forms live outside #mapping-form: HTML doesn't allow nested forms --}}
                @foreach($stages as $stage)
                    @if($stage->meta_event_enabled && $stage->meta_event_name)
                        <form method="POST" action="{{ route('stage-events.backfill', $stage) }}" id="backfill-form-{{ $stage->id }}" class="hidden">
                            @csrf
                        </form>
                    @endif
                @endforeach
            </div>

            <!-- Recommended Mapping -->
            <div class="card p-6">
                <h3 class="font-semibold text-gray-800 mb-3"><x-icon name="lightbulb" class="h-4 w-4 inline" /> Recommended Mapping by Industry</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-100">
                                <th class="text-left py-2 text-gray-500 font-medium">CRM Stage</th>
                                <th class="text-left py-2 text-gray-500 font-medium">Meta Event</th>
                                <th class="text-left py-2 text-gray-500 font-medium">Value Multiplier</th>
                                <th class="text-left py-2 text-gray-500 font-medium">Why</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @foreach([
                                ['New Lead', 'Lead', '0.1', 'Tells Meta a lead was captured (baseline signal)'],
                                ['Contacted', 'Contact', '0.2', 'Shows Meta which leads actually pick up the phone'],
                                ['Interested', 'ViewContent', '0.3', 'Signals genuine interest — Meta optimizes for these'],
                                ['Site Visit / Demo', 'Schedule', '0.5', 'High-intent action — Meta finds more like this'],
                                ['Proposal Sent', 'SubmitApplication', '0.7', 'Near-conversion signal — very valuable'],
                                ['Negotiation', 'InitiateCheckout', '0.8', 'Strong buying intent — premium signal'],
                                ['Won / Closed', 'Purchase', '1.0', 'The ultimate signal — Meta optimizes heavily for this'],
                            ] as [$stage, $event, $multiplier, $why])
                                <tr>
                                    <td class="py-2 font-medium text-gray-800">{{ $stage }}</td>
                                    <td class="py-2">
                                        <span class="badge badge-blue text-xs">{{ $event }}</span>
                                    </td>
                                    <td class="py-2 text-gray-600">× {{ $multiplier }}</td>
                                    <td class="py-2 text-xs text-gray-500">{{ $why }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right: Recent Events & Tips -->
        <div class="space-y-6">
            <!-- Funnel Visual -->
            <div class="card p-5">
                <h3 class="font-semibold text-gray-800 mb-3"><x-icon name="chart" class="h-4 w-4 inline" /> Event Funnel</h3>
                <div class="space-y-2">
                    @foreach($funnelStats as $funnel)
                        @if($funnel['event_enabled'] && $funnel['meta_event'])
                            <div>
                                <div class="flex items-center justify-between text-xs mb-1">
                                    <div class="flex items-center gap-1.5">
                                        <div class="w-2 h-2 rounded-full" style="background-color: {{ $funnel['stage_color'] }}"></div>
                                        <span class="text-gray-600">{{ $funnel['stage_name'] }}</span>
                                    </div>
                                    <span class="text-gray-400">{{ $funnel['events_sent'] }} events</span>
                                </div>
                                <div class="w-full bg-gray-100 rounded-full h-2">
                                    @php
                                        $maxEvents = max(1, max(array_column($funnelStats, 'events_sent')));
                                        $width = ($funnel['events_sent'] / $maxEvents) * 100;
                                    @endphp
                                    <div class="h-2 rounded-full transition-all"
                                         style="width: {{ $width }}%; background-color: {{ $funnel['stage_color'] }}"></div>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-0.5">
                                    → {{ $funnel['meta_event'] }} · {{ $funnel['sync_rate'] }}% synced
                                </p>
                            </div>
                        @endif
                    @endforeach

                    @if(collect($funnelStats)->where('event_enabled', true)->isEmpty())
                        <p class="text-sm text-gray-400 text-center py-4">No events mapped yet</p>
                    @endif
                </div>
            </div>

            <!-- Recent Events -->
            <div class="card">
                <div class="p-4 border-b border-gray-100">
                    <h3 class="font-semibold text-gray-800 text-sm"><x-icon name="bell" class="h-4 w-4 inline" /> Recent Auto-Events</h3>
                </div>
                <div class="divide-y divide-gray-50 max-h-80 overflow-y-auto">
                    @forelse($recentEvents as $event)
                        <div class="p-3">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-xs"><x-icon :name="$event->status === 'sent' ? 'check-circle' : 'x-circle'" class="h-4 w-4 inline" /></span>
                                        <span class="text-xs font-medium text-gray-700">{{ $event->event_name }}</span>
                                    </div>
                                    @if($event->lead)
                                        <p class="text-[10px] text-gray-400 mt-0.5">@include('partials.lead-link', ['lead' => $event->lead, 'class' => 'text-[10px] text-gray-400'])</p>
                                    @endif
                                </div>
                                <span class="text-[10px] text-gray-400">{{ $event->created_at->diffForHumans() }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-gray-400 text-sm">No events yet</div>
                    @endforelse
                </div>
            </div>

            <!-- Tips -->
            <div class="card p-5">
                <h3 class="font-semibold text-gray-800 mb-3"><x-icon name="target" class="h-4 w-4 inline" /> Optimization Tips</h3>
                <div class="space-y-3 text-xs text-gray-600">
                    <div class="flex items-start gap-2">
                        <span class="text-green-500 mt-0.5"><x-icon name="check" class="h-4 w-4" /></span>
                        <span><strong>Map at least 3 stages</strong> — gives Meta enough signals to optimize effectively.</span>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="text-green-500 mt-0.5"><x-icon name="check" class="h-4 w-4" /></span>
                        <span><strong>Always map your Won stage to Purchase</strong> — this is the most valuable signal for Meta.</span>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="text-green-500 mt-0.5"><x-icon name="check" class="h-4 w-4" /></span>
                        <span><strong>Use value multipliers</strong> — early stages should have lower multipliers (0.1-0.3), won stage should be 1.0.</span>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="text-green-500 mt-0.5"><x-icon name="check" class="h-4 w-4" /></span>
                        <span><strong>Wait 2-3 weeks</strong> after enabling — Meta needs time to learn from the signals.</span>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="text-green-500 mt-0.5"><x-icon name="check" class="h-4 w-4" /></span>
                        <span><strong>Backfill existing leads</strong> — use the <x-icon name="upload" class="h-4 w-4 inline" /> button to send events for leads already in each stage.</span>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="text-orange-500 mt-0.5"><x-icon name="alert-triangle" class="h-4 w-4" /></span>
                        <span><strong>Lost stages are optional</strong> — leave them as "No Event" (recommended), or map them to the custom <code>LeadLost</code> / <code>LeadSpam</code> events to build exclusion audiences. A Lost stage can never send a positive event.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Test Result Modal -->
    <div id="test-result" class="hidden fixed bottom-6 right-6 z-50 max-w-sm bg-white rounded-xl shadow-2xl border p-4">
        <div class="flex items-start gap-3">
            <span id="test-icon" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-50 text-gray-500">
                <x-icon name="clock" data-state="pending" class="h-5 w-5 animate-pulse" />
                <x-icon name="check-circle" data-state="success" class="hidden h-5 w-5 text-green-600" />
                <x-icon name="x-circle" data-state="error" class="hidden h-5 w-5 text-red-600" />
            </span>
            <div>
                <p id="test-message" class="text-sm font-medium text-gray-800"></p>
                <p id="test-event-id" class="text-xs text-gray-400 mt-0.5"></p>
            </div>
            <button onclick="document.getElementById('test-result').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 ml-auto"><x-icon name="x" class="h-4 w-4" /></button>
        </div>
    </div>

    @push('scripts')
    <script>
        function setTestIcon(state) {
            document.querySelectorAll('#test-icon [data-state]').forEach((el) => {
                el.classList.toggle('hidden', el.dataset.state !== state);
            });
        }

        async function testStageEvent(stageId, stageName) {
            const resultDiv = document.getElementById('test-result');
            const message = document.getElementById('test-message');
            const eventId = document.getElementById('test-event-id');

            resultDiv.classList.remove('hidden');
            setTestIcon('pending');
            message.textContent = `Testing "${stageName}" event...`;
            eventId.textContent = '';

            try {
                const response = await fetch(`/stage-events/${stageId}/test`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                });

                const data = await response.json();

                setTestIcon(data.success ? 'success' : 'error');
                message.textContent = data.message;
                eventId.textContent = data.event_id ? `Event ID: ${data.event_id}` : '';

                setTimeout(() => resultDiv.classList.add('hidden'), 8000);
            } catch (err) {
                setTestIcon('error');
                message.textContent = 'Network error. Please try again.';
                setTimeout(() => resultDiv.classList.add('hidden'), 5000);
            }
        }
    </script>
    @endpush
</x-app-layout>