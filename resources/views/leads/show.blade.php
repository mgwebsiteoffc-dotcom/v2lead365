<x-app-layout>
    <x-slot:title>{{ $lead->name }}</x-slot:title>

    <a href="{{ route('leads.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-4">
        ← Back to Leads
    </a>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: Lead Info -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Lead Header Card -->
            <div class="card p-6">
                <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 rounded-full flex items-center justify-center text-lg font-bold text-white flex-shrink-0"
                             style="background-color: {{ $lead->stage?->color ?? '#6B7280' }}">
                            {{ strtoupper(substr($lead->name, 0, 2)) }}
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-gray-800">{{ $lead->name }}</h2>
                            <div class="flex flex-wrap items-center gap-3 mt-1 text-sm text-gray-500">
                                @if($lead->phone)
                                    <a href="tel:{{ $lead->phone }}" class="flex items-center gap-1 hover:text-blue-600">
                                        <x-icon name="smartphone" class="h-4 w-4 inline" /> +91 {{ $lead->phone }}
                                    </a>
                                @endif
                                @if($lead->email)
                                    <a href="mailto:{{ $lead->email }}" class="flex items-center gap-1 hover:text-blue-600">
                                        <x-icon name="mail" class="h-4 w-4 inline" /> {{ $lead->email }}
                                    </a>
                                @endif
                                @if($lead->city)
                                    <span class="flex items-center gap-1"><x-icon name="map-pin" class="h-4 w-4 inline" /> {{ $lead->city }}{{ $lead->state ? ', ' . $lead->state : '' }}</span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2 mt-2">
                                <span class="badge badge-gray text-xs">{{ $lead->source_icon }} {{ $lead->source_label }}</span>
                                @if($lead->source_campaign)
                                    <span class="badge badge-blue text-xs"><x-icon name="target" class="h-4 w-4 inline" /> {{ $lead->source_campaign }}</span>
                                @endif
                                @if($lead->tags)
                                    @foreach($lead->tags as $tag)
                                        <span class="badge badge-purple text-xs">{{ $tag }}</span>
                                    @endforeach
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('leads.edit', $lead) }}" class="btn-secondary btn-sm"><x-icon name="edit" class="h-4 w-4 inline" /> Edit</a>
                        @if($lead->phone)
                            <a href="https://wa.me/91{{ $lead->phone }}" target="_blank" class="btn-sm bg-green-500 hover:bg-green-600 text-white rounded-xl px-3 py-1.5 font-medium"><x-icon name="message-circle" class="h-4 w-4 inline" /> WhatsApp</a>
                            <a href="tel:{{ $lead->phone }}" class="btn-sm bg-blue-500 hover:bg-blue-600 text-white rounded-xl px-3 py-1.5 font-medium"><x-icon name="phone" class="h-4 w-4 inline" /> Call</a>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Add Activity -->
            <div class="card p-6" x-data="{ activityType: 'note' }">
                <h3 class="font-semibold text-gray-800 mb-3"><x-icon name="edit" class="h-4 w-4 inline" /> Add Activity</h3>
                <form method="POST" action="{{ route('leads.add-note', $lead) }}">
                    @csrf
                    <div class="flex gap-2 mb-3">
                        @foreach(['note' => '<x-icon name="edit" class="h-4 w-4 inline" /> Note', 'call' => '<x-icon name="phone" class="h-4 w-4 inline" /> Call', 'whatsapp' => '<x-icon name="message-circle" class="h-4 w-4 inline" /> WhatsApp', 'email' => '<x-icon name="mail" class="h-4 w-4 inline" /> Email', 'meeting' => '<x-icon name="user-check" class="h-4 w-4 inline" /> Meeting'] as $type => $label)
                            <label class="cursor-pointer">
                                <input type="radio" name="type" value="{{ $type }}" class="hidden peer"
                                       x-model="activityType" {{ $type === 'note' ? 'checked' : '' }}>
                                <span class="inline-block px-3 py-1.5 text-xs font-medium rounded-lg border-2 border-gray-200 peer-checked:border-blue-500 peer-checked:bg-blue-50 peer-checked:text-blue-700 transition-colors">
                                    {{ $label }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <textarea name="content" rows="2" class="input-field mb-3"
                              placeholder="Type your note here..." required></textarea>
                    <button type="submit" class="btn-primary btn-sm">Save Activity</button>
                </form>
            </div>
            
              <!-- Quick Call Log (inside left column, after "Add Activity" card) -->
    <div class="card p-6" x-data="{ showCallLog: false, callProvider: 'manual' }">
        <div class="flex items-center justify-between mb-3">
            <h3 class="font-semibold text-gray-800"><x-icon name="phone" class="h-4 w-4 inline" /> Log a Call</h3>
            @if($lead->phone)
                <div class="flex items-center gap-2">
                    <!-- Click-to-Call -->
                    <div x-data="{ open: false }" class="relative">
                        <button @click="open = !open" class="btn-primary btn-sm text-xs flex items-center gap-1">
                            <x-icon name="phone" class="h-4 w-4 inline" /> Call Now ▼
                        </button>
                        <div x-show="open" @click.away="open = false"
                             class="absolute right-0 mt-1 bg-white border rounded-lg shadow-lg z-20 w-44">
                            @foreach(['manual' => '<x-icon name="smartphone" class="h-4 w-4 inline" /> Manual Dial', 'exotel' => '<x-icon name="bolt" class="h-4 w-4 inline" /> Exotel', 'knowlarity' => '<x-icon name="square" class="h-4 w-4 inline" /> Knowlarity', 'mcube' => '<x-icon name="circle" class="h-4 w-4 inline" /> Mcube'] as $provider => $label)
                                <button @click="initiateCall('{{ $provider }}', {{ $lead->id }}); open = false"
                                        class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 text-gray-700">
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <a href="https://wa.me/91{{ $lead->phone }}" target="_blank" class="btn-sm bg-green-500 text-white rounded-xl px-3 py-1.5 font-medium text-xs">
                        <x-icon name="message-circle" class="h-4 w-4 inline" /> WhatsApp
                    </a>
                </div>
            @endif
        </div>

        <form method="POST" action="{{ route('calls.log') }}" class="space-y-3">
            @csrf
            <input type="hidden" name="lead_id" value="{{ $lead->id }}">

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Call Status</label>
                    <select name="status" class="input-field text-sm py-1.5">
                        <option value="completed"> Connected</option>
                        <option value="no_answer"> No Answer</option>
                        <option value="busy"> Busy</option>
                        <option value="canceled"> Canceled</option>
                        <option value="failed"> Failed</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Duration</label>
                    <input type="text" name="duration" class="input-field text-sm py-1.5" placeholder="2:30">
                </div>
            </div>

            <div>
                <label class="block text-xs text-gray-500 mb-1">Notes</label>
                <textarea name="notes" class="input-field text-sm" rows="2" placeholder="What was discussed?"></textarea>
            </div>

            <button type="submit" class="btn-primary btn-sm text-xs">Log Call</button>
        </form>

        <!-- Recent calls for this lead -->
        @php
            $recentCalls = App\Models\CallLog::where('lead_id', $lead->id)->latest()->take(5)->get();
        @endphp
        @if($recentCalls->isNotEmpty())
            <div class="mt-4 pt-4 border-t border-gray-100">
                <p class="text-xs text-gray-500 font-medium mb-2">Recent Calls</p>
                <div class="space-y-2">
                    @foreach($recentCalls as $call)
                        <div class="flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2">
                                <span><x-icon :name="$call->status_icon" class="h-4 w-4" /></span>
                                <span class="text-gray-600">{{ ucfirst(str_replace('_', ' ', $call->status)) }}</span>
                                @if($call->duration > 0)
                                    <span class="text-gray-400">({{ $call->formatted_duration }})</span>
                                @endif
                            </div>
                            <span class="text-gray-400">{{ $call->created_at->diffForHumans() }}</span>
                        </div>
                        @if($call->notes)
                            <p class="text-xs text-gray-400 ml-5">{{ $call->notes }}</p>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif
    </div>

            <!-- Activity Timeline -->
            <div class="card p-6">
                <h3 class="font-semibold text-gray-800 mb-4"><x-icon name="file-text" class="h-4 w-4 inline" /> Activity Timeline</h3>

                @if($lead->activities->isNotEmpty())
                    <div class="relative">
                        <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-gray-200"></div>
                        <div class="space-y-4">
                            @foreach($lead->activities as $activity)
                                <div class="relative flex gap-4 pl-10">
                                    <div class="absolute left-2.5 w-3.5 h-3.5 rounded-full bg-white border-2 border-gray-300 flex items-center justify-center z-10"
                                         style="top: 4px;">
                                    </div>
                                    <div class="flex-1 bg-gray-50 rounded-lg p-3">
                                        <div class="flex items-center justify-between mb-1">
                                            <div class="flex items-center gap-2">
                                                <span class="text-sm"><x-icon :name="$activity->type_icon" class="h-4 w-4" /></span>
                                                <span class="text-sm font-medium text-gray-700">{{ $activity->type_label }}</span>
                                                @if($activity->user)
                                                    <span class="text-xs text-gray-400">by {{ $activity->user->name }}</span>
                                                @endif
                                            </div>
                                            <span class="text-xs text-gray-400">{{ $activity->created_at->diffForHumans() }}</span>
                                        </div>
                                        @if($activity->content)
                                            <p class="text-sm text-gray-600">{{ $activity->content }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <p class="text-gray-400 text-sm text-center py-6">No activities yet</p>
                @endif
            </div>

            <!-- Form / Meta Data -->
            @if($lead->custom_fields || $lead->meta_data)
                <div class="card p-6">
                    <h3 class="font-semibold text-gray-800 mb-3"><x-icon name="chart" class="h-4 w-4 inline" /> Captured Data</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @if($lead->custom_fields)
                            @foreach($lead->custom_fields as $key => $value)
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <p class="text-xs text-gray-500 font-medium">{{ ucwords(str_replace('_', ' ', $key)) }}</p>
                                    <p class="text-sm text-gray-800 mt-0.5">{{ is_array($value) ? implode(', ', $value) : $value }}</p>
                                </div>
                            @endforeach
                        @endif
                        @if($lead->meta_data)
                            @foreach($lead->meta_data as $key => $value)
                                <div class="bg-blue-50 rounded-lg p-3">
                                    <p class="text-xs text-blue-500 font-medium">{{ ucwords(str_replace('_', ' ', $key)) }}</p>
                                    <p class="text-sm text-gray-800 mt-0.5">{{ is_array($value) ? implode(', ', $value) : $value }}</p>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <!-- Right Sidebar -->
        <div class="space-y-6">
            <!-- Status Card -->
            <div class="card p-5">
                <h3 class="font-semibold text-gray-800 mb-3"><x-icon name="sync" class="h-4 w-4 inline" /> Status</h3>
                <form method="POST" action="{{ route('leads.update-stage', $lead) }}">
                    @csrf @method('PATCH')
                    <select name="pipeline_stage_id" onchange="this.form.submit()" class="input-field mb-2">
                        @foreach($stages as $stage)
                            <option value="{{ $stage->id }}" {{ $lead->pipeline_stage_id == $stage->id ? 'selected' : '' }}>
                                {{ $stage->name }}
                            </option>
                        @endforeach
                    </select>
                </form>
                <!-- Stage Progress -->
                <div class="flex gap-1 mt-2">
                    @foreach($stages as $stage)
                        <div class="h-1.5 flex-1 rounded-full {{ $stage->position <= $lead->stage?->position ? '' : 'opacity-20' }}"
                             style="background-color: {{ $stage->color }}"></div>
                    @endforeach
                </div>
            </div>

            <!-- Priority -->
            <div class="card p-5">
                <h3 class="font-semibold text-gray-800 mb-3"><x-icon name="target" class="h-4 w-4 inline" /> Priority</h3>
                @php
                    $pc = match($lead->priority) {
                        'hot' => ['circle', 'Hot', 'bg-red-100 text-red-700'],
                        'warm' => ['circle', 'Warm', 'bg-orange-100 text-orange-700'],
                        'cold' => ['circle', 'Cold', 'bg-blue-100 text-blue-700'],
                        default => ['circle', 'Normal', 'bg-gray-100 text-gray-700'],
                    };
                @endphp
                <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg {{ $pc[2] }} font-medium">
                    <x-icon :name="$pc[0]" class="h-4 w-4" /> {{ $pc[1] }}
                </span>
            </div>

            <!-- Deal Value -->
            <div class="card p-5">
                <h3 class="font-semibold text-gray-800 mb-2"><x-icon name="wallet" class="h-4 w-4 inline" /> Deal Value</h3>
                <p class="text-2xl font-bold text-gray-800">{{ $lead->formatted_deal_value }}</p>
            </div>

            @if(auth()->user()->role !== 'agent')
            <!-- Assigned To -->
            <div class="card p-5">
                <h3 class="font-semibold text-gray-800 mb-3"><x-icon name="user" class="h-4 w-4 inline" /> Assigned To</h3>
                <form method="POST" action="{{ route('leads.assign', $lead) }}">
                    @csrf @method('PATCH')
                    <select name="assigned_to" onchange="this.form.submit()" class="input-field">
                        <option value="">Unassigned</option>
                        @foreach($teamMembers as $member)
                            <option value="{{ $member->id }}" {{ $lead->assigned_to == $member->id ? 'selected' : '' }}>
                                {{ $member->name }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
            @else
            <div class="card p-5">
                <h3 class="font-semibold text-gray-800 mb-2"><x-icon name="user" class="h-4 w-4 inline" /> Assigned To</h3>
                <p class="text-sm text-gray-600">{{ $lead->assignedUser?->name ?? 'Unassigned' }}</p>
            </div>
            @endif

            <!-- Schedule Follow-up -->
            <div class="card p-5">
                <h3 class="font-semibold text-gray-800 mb-3"><x-icon name="calendar" class="h-4 w-4 inline" /> Follow-up</h3>
                @if($lead->pendingFollowUp())
                    @php $fu = $lead->pendingFollowUp(); @endphp
                    <div class="bg-yellow-50 border border-yellow-100 rounded-lg p-3 mb-3">
                        <div class="flex items-center gap-2">
                            <span><x-icon :name="match($fu->type) { 'call' => 'phone', 'whatsapp' => 'message-circle', 'email' => 'mail', default => 'file-text' }" class="h-4 w-4 inline" /></span>
                            <div>
                                <p class="text-sm font-medium text-gray-800">{{ $fu->scheduled_at->format('d M Y, h:i A') }}</p>
                                <p class="text-xs text-gray-500">{{ $fu->scheduled_at->diffForHumans() }}</p>
                            </div>
                        </div>
                        @if($fu->notes)
                            <p class="text-xs text-gray-600 mt-1">{{ $fu->notes }}</p>
                        @endif
                    </div>
                @endif
                <form method="POST" action="{{ route('follow-ups.store') }}">
                    @csrf
                    <input type="hidden" name="lead_id" value="{{ $lead->id }}">
                    <select name="type" class="input-field mb-2 text-sm">
                        <option value="call"> Call</option>
                        <option value="whatsapp"> WhatsApp</option>
                        <option value="email"> Email</option>
                        <option value="meeting"> Meeting</option>
                    </select>
                    <input type="datetime-local" name="scheduled_at" class="input-field mb-2 text-sm" required
                           min="{{ now()->format('Y-m-d\TH:i') }}">
                    <input type="text" name="notes" class="input-field mb-2 text-sm" placeholder="Follow-up notes...">
                    <button type="submit" class="btn-primary btn-sm w-full">Schedule Follow-up</button>
                </form>
            </div>

            <!-- Meta Details -->
            <div class="card p-5">
                <h3 class="font-semibold text-gray-800 mb-3"><x-icon name="info" class="h-4 w-4 inline" /> Details</h3>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-500">Source</span>
                        <span class="text-gray-800">{{ $lead->source_icon }} {{ $lead->source_label }}</span>
                    </div>
                    @if($lead->source_campaign)
                        <div class="flex justify-between">
                            <span class="text-gray-500">Campaign</span>
                            <span class="text-gray-800 text-right max-w-[150px] truncate" title="{{ $lead->source_campaign }}">{{ $lead->source_campaign }}</span>
                        </div>
                    @endif
                    @php
                        $attributionFields = [
                            'UTM source' => $lead->utm_source,
                            'UTM medium' => $lead->utm_medium,
                            'UTM campaign' => $lead->utm_campaign,
                            'UTM content' => $lead->utm_content,
                            'UTM term' => $lead->utm_term,
                            'Ad set ID' => $lead->source_adset,
                            'Ad ID' => $lead->source_ad,
                            'Meta click ID' => $lead->fbclid,
                            'Google click ID' => $lead->gclid,
                            'Landing page' => $lead->landing_page_url,
                        ];
                        $hasAttribution = collect($attributionFields)->filter(fn ($value) => filled($value))->isNotEmpty();
                    @endphp
                    @if($hasAttribution)
                        <div class="border-t border-gray-100 pt-3 mt-3">
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 mb-2">Campaign attribution</p>
                            <div class="space-y-2">
                                @foreach($attributionFields as $label => $value)
                                    @if(filled($value))
                                        <div class="flex justify-between gap-3 text-xs">
                                            <span class="text-gray-500">{{ $label }}</span>
                                            <span class="max-w-[150px] truncate text-right font-medium text-gray-800" title="{{ $value }}">{{ $value }}</span>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif
                    <div class="flex justify-between">
                        <span class="text-gray-500">Created</span>
                        <span class="text-gray-800">{{ $lead->created_at->format('d M Y, h:i A') }}</span>
                    </div>
                    @if($lead->last_contacted_at)
                        <div class="flex justify-between">
                            <span class="text-gray-500">Last Contact</span>
                            <span class="text-gray-800">{{ $lead->last_contacted_at->diffForHumans() }}</span>
                        </div>
                    @endif
                    @if($lead->createdBy)
                        <div class="flex justify-between">
                            <span class="text-gray-500">Created By</span>
                            <span class="text-gray-800">{{ $lead->createdBy->name }}</span>
                        </div>
                    @endif
                </div>
            </div>
            
                <!-- Send CAPI Event -->
    @if(Route::has('capi.index'))
        <div class="card p-5">
            <h3 class="font-semibold text-gray-800 mb-3"><x-icon name="target" class="h-4 w-4 inline" /> Send to Meta</h3>
            <p class="text-xs text-gray-400 mb-3">Manually fire a conversion event to help Meta optimize your ads</p>
            <form method="POST" action="{{ route('capi.send-event') }}">
                @csrf
                <input type="hidden" name="lead_id" value="{{ $lead->id }}">
                <select name="event_name" class="input-field text-sm py-1.5 mb-2">
                    @foreach(\App\Models\MetaConversionEvent::getStandardEvents() as $eventName => $info)
                        <option value="{{ $eventName }}">{{ $eventName }}</option>
                    @endforeach
                </select>
                @if($lead->deal_value)
                    <p class="text-xs text-gray-400 mb-2">Deal value: {{ $lead->formatted_deal_value }} will be included</p>
                @endif
                <button type="submit" class="w-full btn-sm bg-blue-50 text-blue-700 border border-blue-200 rounded-xl py-2 font-medium hover:bg-blue-100 text-xs">
                    <x-icon name="target" class="h-4 w-4 inline" /> Send to Meta
                </button>
            </form>
        </div>
    @endif

            <!-- Notes -->
            @if($lead->notes)
                <div class="card p-5">
                    <h3 class="font-semibold text-gray-800 mb-2"><x-icon name="edit" class="h-4 w-4 inline" /> Notes</h3>
                    <p class="text-sm text-gray-600 whitespace-pre-wrap">{{ $lead->notes }}</p>
                </div>
            @endif

            @if(auth()->user()->role !== 'agent')
            <!-- Danger Zone -->
            <div class="card p-5 border-red-100">
                <form method="POST" action="{{ route('leads.destroy', $lead) }}"
                      onsubmit="return confirm('Are you sure you want to delete this lead? This action cannot be undone.')">
                    @csrf @method('DELETE')
                    <button type="submit" class="w-full btn-sm text-red-600 hover:bg-red-50 border border-red-200 rounded-xl py-2 font-medium">
                        <x-icon name="trash" class="h-4 w-4 inline" /> Delete Lead
                    </button>
                </form>
            </div>
            @endif
        </div>
    </div>
    
    @push('scripts')
<script>
    async function initiateCall(provider, leadId) {
        if (provider === 'manual') {
            const phone = '{{ $lead->phone }}';
            window.location.href = 'tel:' + phone;
            return;
        }

        try {
            const response = await fetch('{{ route("calls.initiate") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ lead_id: leadId, provider }),
            });

            const data = await response.json();

            if (data.success) {
                alert(' ' + data.message);
            } else {
                alert(' ' + data.message);
            }
        } catch (error) {
            alert('Network error. Please try again.');
        }
    }
</script>
@endpush
</x-app-layout>