<x-app-layout>
    <x-slot:title>{{ $lead->name }}</x-slot:title>

    <a href="{{ route('leads.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700">
        <x-icon name="arrow-right" class="h-4 w-4 rotate-180" /> Back to Leads
    </a>

    {{-- 1. Lead header: who they are and how to reach them --}}
    <div class="card mb-6 p-6">
        <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
            <div class="flex items-start gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full text-lg font-bold text-white"
                     style="background-color: {{ $lead->stage?->color ?? '#6B7280' }}">
                    {{ strtoupper(substr($lead->name, 0, 2)) }}
                </div>
                <div class="min-w-0">
                    <h2 class="page-title">{{ $lead->name }}</h2>
                    <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-gray-500">
                        @if($lead->phone)
                            <a href="tel:{{ $lead->phone }}" class="flex items-center gap-1 hover:text-blue-600">
                                <x-icon name="smartphone" class="h-4 w-4" /> +91 {{ $lead->phone }}
                            </a>
                        @endif
                        @if($lead->email)
                            <a href="mailto:{{ $lead->email }}" class="flex items-center gap-1 hover:text-blue-600">
                                <x-icon name="mail" class="h-4 w-4" /> {{ $lead->email }}
                            </a>
                        @endif
                        @if($lead->city)
                            <span class="flex items-center gap-1"><x-icon name="map-pin" class="h-4 w-4" /> {{ $lead->city }}{{ $lead->state ? ', ' . $lead->state : '' }}</span>
                        @endif
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <span class="badge badge-gray text-xs">{{ $lead->source_icon }} {{ $lead->source_label }}</span>
                        @if($lead->source_campaign)
                            <span class="badge badge-blue text-xs"><x-icon name="target" class="h-4 w-4" /> {{ $lead->source_campaign }}</span>
                        @endif
                        @if($lead->tags)
                            @foreach($lead->tags as $tag)
                                <span class="badge badge-purple text-xs">{{ $tag }}</span>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('leads.edit', $lead) }}" class="btn-secondary btn-sm"><x-icon name="edit" class="h-4 w-4" /> Edit</a>
                @if($lead->phone)
                    <a href="https://wa.me/91{{ $lead->phone }}" target="_blank" class="btn-sm rounded-xl bg-green-500 font-medium text-white hover:bg-green-600"><x-icon name="message-circle" class="h-4 w-4" /> WhatsApp</a>
                    <a href="tel:{{ $lead->phone }}" class="btn-sm rounded-xl bg-blue-500 font-medium text-white hover:bg-blue-600"><x-icon name="phone" class="h-4 w-4" /> Call</a>
                @endif
            </div>
        </div>
    </div>

    {{-- 2. Everything about the lead comes before any activity --}}
    <h2 class="mb-3 text-xs font-bold uppercase tracking-wider text-gray-400">Lead information</h2>
    <div class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="card p-5">
            <h3 class="mb-3 flex items-center gap-2 text-sm font-semibold text-gray-800"><x-icon name="sync" class="h-4 w-4 text-gray-400" /> Status</h3>
            <form method="POST" action="{{ route('leads.update-stage', $lead) }}">
                @csrf @method('PATCH')
                <select name="pipeline_stage_id" onchange="this.form.submit()" class="input-field">
                    @foreach($stages as $stage)
                        <option value="{{ $stage->id }}" {{ $lead->pipeline_stage_id == $stage->id ? 'selected' : '' }}>{{ $stage->name }}</option>
                    @endforeach
                </select>
            </form>
            <div class="mt-3 flex gap-1">
                @foreach($stages as $stage)
                    <div class="h-1.5 flex-1 rounded-full {{ $stage->position <= $lead->stage?->position ? '' : 'opacity-20' }}" style="background-color: {{ $stage->color }}"></div>
                @endforeach
            </div>
        </div>

        <div class="card p-5">
            <h3 class="mb-3 flex items-center gap-2 text-sm font-semibold text-gray-800"><x-icon name="target" class="h-4 w-4 text-gray-400" /> Priority</h3>
            @php
                $pc = match($lead->priority) {
                    'hot' => ['circle', 'Hot', 'bg-red-100 text-red-700'],
                    'warm' => ['circle', 'Warm', 'bg-orange-100 text-orange-700'],
                    'cold' => ['circle', 'Cold', 'bg-blue-100 text-blue-700'],
                    default => ['circle', 'Normal', 'bg-gray-100 text-gray-700'],
                };
            @endphp
            <span class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium {{ $pc[2] }}">
                <x-icon :name="$pc[0]" class="h-4 w-4" /> {{ $pc[1] }}
            </span>
        </div>

        <div class="card p-5">
            <h3 class="mb-2 flex items-center gap-2 text-sm font-semibold text-gray-800"><x-icon name="wallet" class="h-4 w-4 text-gray-400" /> Deal value</h3>
            <p class="text-2xl font-bold text-gray-800">{{ $lead->formatted_deal_value }}</p>
        </div>

        <div class="card p-5">
            <h3 class="mb-3 flex items-center gap-2 text-sm font-semibold text-gray-800"><x-icon name="user" class="h-4 w-4 text-gray-400" /> Assigned to</h3>
            @if(auth()->user()->role !== 'agent')
                <form method="POST" action="{{ route('leads.assign', $lead) }}">
                    @csrf @method('PATCH')
                    <select name="assigned_to" onchange="this.form.submit()" class="input-field">
                        <option value="">Unassigned</option>
                        @foreach($teamMembers as $member)
                            <option value="{{ $member->id }}" {{ $lead->assigned_to == $member->id ? 'selected' : '' }}>{{ $member->name }}</option>
                        @endforeach
                    </select>
                </form>
            @else
                <p class="text-sm text-gray-600">{{ $lead->assignedUser?->name ?? 'Unassigned' }}</p>
            @endif
        </div>
    </div>

    <div class="mb-6 grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div class="card p-5">
            <h3 class="mb-3 flex items-center gap-2 text-sm font-semibold text-gray-800"><x-icon name="info" class="h-4 w-4 text-gray-400" /> Details</h3>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between gap-3">
                    <span class="text-gray-500">Source</span>
                    <span class="text-right text-gray-800">{{ $lead->source_icon }} {{ $lead->source_label }}</span>
                </div>
                @if($lead->source_campaign)
                    <div class="flex justify-between gap-3">
                        <span class="text-gray-500">Campaign</span>
                        <span class="max-w-[220px] truncate text-right text-gray-800" title="{{ $lead->source_campaign }}">{{ $lead->source_campaign }}</span>
                    </div>
                @endif
                <div class="flex justify-between gap-3">
                    <span class="text-gray-500">Created</span>
                    <span class="text-right text-gray-800">{{ $lead->created_at->format('d M Y, h:i A') }}</span>
                </div>
                @if($lead->last_contacted_at)
                    <div class="flex justify-between gap-3">
                        <span class="text-gray-500">Last contact</span>
                        <span class="text-right text-gray-800">{{ $lead->last_contacted_at->diffForHumans() }}</span>
                    </div>
                @endif
                @if($lead->createdBy)
                    <div class="flex justify-between gap-3">
                        <span class="text-gray-500">Created by</span>
                        <span class="text-right text-gray-800">{{ $lead->createdBy->name }}</span>
                    </div>
                @endif
            </div>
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
                <div class="mt-3 border-t border-gray-100 pt-3">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-400">Campaign attribution</p>
                    <div class="space-y-2">
                        @foreach($attributionFields as $label => $value)
                            @if(filled($value))
                                <div class="flex justify-between gap-3 text-xs">
                                    <span class="text-gray-500">{{ $label }}</span>
                                    <span class="max-w-[220px] truncate text-right font-medium text-gray-800" title="{{ $value }}">{{ $value }}</span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div id="follow-up" class="card p-5 scroll-mt-24">
            <h3 class="mb-3 flex items-center gap-2 text-sm font-semibold text-gray-800"><x-icon name="calendar" class="h-4 w-4 text-gray-400" /> Follow-up</h3>
            @if($lead->pendingFollowUp())
                @php $fu = $lead->pendingFollowUp(); @endphp
                <div class="mb-3 rounded-lg border border-yellow-100 bg-yellow-50 p-3">
                    <div class="flex items-center gap-2">
                        <x-icon :name="match($fu->type) { 'call' => 'phone', 'whatsapp' => 'message-circle', 'email' => 'mail', default => 'file-text' }" class="h-4 w-4" />
                        <div>
                            <p class="text-sm font-medium text-gray-800">{{ $fu->scheduled_at->format('d M Y, h:i A') }}</p>
                            <p class="text-xs text-gray-500">{{ $fu->scheduled_at->diffForHumans() }}</p>
                        </div>
                    </div>
                    @if($fu->notes)
                        <p class="mt-1 text-xs text-gray-600">{{ $fu->notes }}</p>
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
                <input type="datetime-local" name="scheduled_at" class="input-field mb-2 text-sm" required min="{{ now()->format('Y-m-d\TH:i') }}">
                <input type="text" name="notes" class="input-field mb-2 text-sm" placeholder="Follow-up notes...">
                <button type="submit" class="btn-primary btn-sm w-full">Schedule follow-up</button>
            </form>
        </div>
    </div>

    @if($lead->notes || $lead->custom_fields || $lead->meta_data)
        <div class="mb-6 grid grid-cols-1 gap-4 lg:grid-cols-2">
            @if($lead->notes)
                <div class="card p-5">
                    <h3 class="mb-2 flex items-center gap-2 text-sm font-semibold text-gray-800"><x-icon name="edit" class="h-4 w-4 text-gray-400" /> Notes</h3>
                    <p class="whitespace-pre-wrap text-sm text-gray-600">{{ $lead->notes }}</p>
                </div>
            @endif
            @if($lead->custom_fields || $lead->meta_data)
                <div class="card p-5">
                    <h3 class="mb-3 flex items-center gap-2 text-sm font-semibold text-gray-800"><x-icon name="layers" class="h-4 w-4 text-gray-400" /> Captured data</h3>
                    <dl class="grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
                        @if($lead->custom_fields)
                            @foreach($lead->custom_fields as $key => $value)
                                <div class="border-b border-gray-100 pb-2">
                                    <dt class="text-xs font-medium text-gray-500">{{ $fieldLabels[$key] ?? ucwords(str_replace('_', ' ', $key)) }}</dt>
                                    <dd class="mt-0.5 break-words text-sm text-gray-800">{{ is_array($value) ? implode(', ', $value) : $value }}</dd>
                                </div>
                            @endforeach
                        @endif
                        @if($lead->meta_data)
                            @foreach($lead->meta_data as $key => $value)
                                <div class="border-b border-gray-100 pb-2">
                                    <dt class="text-xs font-medium text-gray-500">{{ ucwords(str_replace('_', ' ', $key)) }}</dt>
                                    <dd class="mt-0.5 break-words text-sm text-gray-800">{{ is_array($value) ? implode(', ', $value) : $value }}</dd>
                                </div>
                            @endforeach
                        @endif
                    </dl>
                </div>
            @endif
        </div>
    @endif

    {{-- Linked records: one light row of chips for what exists, one "Add" menu for what can be linked --}}
    @php
        $linked = [];
        $linkable = [];
        $me = auth()->user();
        $types = [
            'tasks' => ['label' => 'Tasks', 'one' => 'Task', 'icon' => 'check-square', 'route' => 'tasks.index', 'new' => 'tasks.create', 'count' => $lead->tasks_count],
            'meetings' => ['label' => 'Meetings', 'one' => 'Meeting', 'icon' => 'clock', 'route' => 'meetings.index', 'new' => 'meetings.create', 'count' => $lead->meetings_count],
            'follow-ups' => ['label' => 'Follow-ups', 'one' => 'Follow-up', 'icon' => 'bell', 'route' => 'follow-ups.index', 'new' => null, 'count' => $lead->follow_ups_count],
            'calls' => ['label' => 'Calls', 'one' => 'Call', 'icon' => 'phone', 'route' => 'calls.index', 'new' => null, 'count' => $lead->call_logs_count],
            'notes' => ['label' => 'Notes', 'one' => 'Note', 'icon' => 'edit', 'route' => 'notes.index', 'new' => null, 'count' => $lead->notes_count],
            'documents' => ['label' => 'Invoices & quotes', 'one' => 'Invoice', 'icon' => 'file-spreadsheet', 'route' => 'sales-documents.index', 'new' => null, 'count' => $lead->sales_documents_count],
            'service' => ['label' => 'Service jobs', 'one' => 'Service job', 'icon' => 'wrench', 'route' => 'service.index', 'new' => 'service.create', 'count' => $lead->service_jobs_count],
            'bookings' => ['label' => 'Bookings', 'one' => 'Booking', 'icon' => 'calendar', 'route' => 'bookings.index', 'new' => null, 'count' => $lead->bookings_count],
        ];
        foreach ($types as $module => $type) {
            if (!$me->canAccessModule($module) || !\Illuminate\Support\Facades\Route::has($type['route'])) {
                continue;
            }
            $params = $module === 'documents' ? ['lead' => $lead->id, 'type' => 'all'] : ['lead' => $lead->id];
            $type['url'] = route($type['route'], $params);
            $type['newUrl'] = $type['new'] && \Illuminate\Support\Facades\Route::has($type['new']) ? route($type['new'], ['lead' => $lead->id]) : null;
            if ($type['count'] > 0) {
                $linked[] = $type;
            }
            if ($type['newUrl']) {
                $linkable[] = $type;
            }
        }
        // WhatsApp conversation with this lead (stored on the lead or matched by phone number).
        if (!empty($conversation) && \Illuminate\Support\Facades\Route::has('inbox.index')) {
            $linked[] = ['label' => 'WhatsApp chat', 'one' => 'WhatsApp chat', 'icon' => 'whatsapp', 'count' => 1, 'url' => route('inbox.index', ['conversation_id' => $conversation->id]), 'newUrl' => null];
        }
    @endphp
    <div class="card mb-6 flex flex-wrap items-center gap-2 px-5 py-3">
        <span class="mr-1 text-xs font-bold uppercase tracking-wider text-gray-400">Linked records</span>
        @forelse ($linked as $type)
            <a href="{{ $type['url'] }}" class="inline-flex items-center gap-1.5 rounded-full bg-gray-50 px-3 py-1 text-xs font-medium text-gray-700 ring-1 ring-inset ring-gray-200 transition-colors hover:bg-blue-50 hover:text-blue-700 hover:ring-blue-200">
                <x-icon :name="$type['icon']" class="h-3.5 w-3.5" />{{ $type['count'] }} {{ $type['count'] == 1 ? $type['one'] : $type['label'] }}
            </a>
        @empty
            <span class="text-xs text-gray-400">Nothing linked yet</span>
        @endforelse
        @if($linkable !== [])
            <div class="relative ml-auto" x-data="{ open: false }" @click.away="open = false">
                <button type="button" @click="open = !open" class="btn-secondary btn-sm inline-flex items-center gap-1.5">
                    <x-icon name="plus" class="h-3.5 w-3.5" /> Add record <x-icon name="chevron-down" class="h-3.5 w-3.5 text-gray-400" />
                </button>
                <div x-show="open" x-cloak class="absolute right-0 z-20 mt-1 w-52 rounded-xl border border-gray-200 bg-white py-1 shadow-lg">
                    @foreach ($linkable as $type)
                        <a href="{{ $type['newUrl'] }}" class="flex items-center gap-2 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50" @click="open = false">
                            <x-icon :name="$type['icon']" class="h-4 w-4 text-gray-400" /> New {{ strtolower($type['one']) }}
                        </a>
                    @endforeach
                    @if ($me->canAccessModule('follow-ups') && \Illuminate\Support\Facades\Route::has('follow-ups.index'))
                        <a href="#follow-up" class="flex items-center gap-2 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50" @click="open = false"><x-icon name="bell" class="h-4 w-4 text-gray-400" /> New follow-up</a>
                    @endif
                </div>
            </div>
        @endif
    </div>

    {{-- 3. Activity: what happened and what to do next --}}
    <h2 class="mb-3 text-xs font-bold uppercase tracking-wider text-gray-400">Activity</h2>
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="space-y-6">
            <div class="card p-6" x-data="{ activityType: 'note' }">
                <h3 class="mb-3 flex items-center gap-2 text-sm font-semibold text-gray-800"><x-icon name="edit" class="h-4 w-4 text-gray-400" /> Add activity</h3>
                <form method="POST" action="{{ route('leads.add-note', $lead) }}">
                    @csrf
                    <div class="mb-3 flex flex-wrap gap-2">
                        @foreach(['note' => 'Note', 'call' => 'Call', 'whatsapp' => 'WhatsApp', 'email' => 'Email', 'meeting' => 'Meeting'] as $type => $label)
                            <label class="cursor-pointer">
                                <input type="radio" name="type" value="{{ $type }}" class="hidden peer" x-model="activityType" {{ $type === 'note' ? 'checked' : '' }}>
                                <span class="inline-block rounded-lg border-2 border-gray-200 px-3 py-1.5 text-xs font-medium transition-colors peer-checked:border-blue-500 peer-checked:bg-blue-50 peer-checked:text-blue-700">
                                    {{ $label }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <textarea name="content" rows="2" class="input-field mb-3" placeholder="Type your note here..." required></textarea>
                    <button type="submit" class="btn-primary btn-sm">Save activity</button>
                </form>
            </div>

            <div class="card p-6" x-data="{ showCallLog: false, callProvider: 'manual' }">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <h3 class="flex items-center gap-2 text-sm font-semibold text-gray-800"><x-icon name="phone" class="h-4 w-4 text-gray-400" /> Log a call</h3>
                    @if($lead->phone)
                        <div class="flex items-center gap-2">
                            <div x-data="{ open: false }" class="relative" @click.away="open = false">
                                <button @click="open = !open" class="btn-primary btn-sm flex items-center gap-1 text-xs">
                                    <x-icon name="phone" class="h-4 w-4" /> Call now
                                </button>
                                <div x-show="open" x-cloak class="absolute right-0 z-20 mt-1 w-44 rounded-lg border bg-white shadow-lg">
                                    @foreach(['manual' => 'Manual Dial', 'exotel' => 'Exotel', 'knowlarity' => 'Knowlarity', 'mcube' => 'Mcube'] as $provider => $label)
                                        <button @click="initiateCall('{{ $provider }}', {{ $lead->id }}); open = false" class="w-full px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-50">{{ $label }}</button>
                                    @endforeach
                                </div>
                            </div>
                            <a href="https://wa.me/91{{ $lead->phone }}" target="_blank" class="btn-sm rounded-xl bg-green-500 font-medium text-white">
                                <x-icon name="message-circle" class="h-4 w-4" /> WhatsApp
                            </a>
                        </div>
                    @endif
                </div>

                <form method="POST" action="{{ route('calls.log') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="lead_id" value="{{ $lead->id }}">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs text-gray-500">Call status</label>
                            <select name="status" class="input-field py-1.5 text-sm">
                                <option value="completed"> Connected</option>
                                <option value="no_answer"> No Answer</option>
                                <option value="busy"> Busy</option>
                                <option value="canceled"> Canceled</option>
                                <option value="failed"> Failed</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-gray-500">Duration</label>
                            <input type="text" name="duration" class="input-field py-1.5 text-sm" placeholder="2:30">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-gray-500">Notes</label>
                        <textarea name="notes" class="input-field text-sm" rows="2" placeholder="What was discussed?"></textarea>
                    </div>
                    <button type="submit" class="btn-primary btn-sm text-xs">Log call</button>
                </form>

                @php
                    $recentCalls = App\Models\CallLog::where('lead_id', $lead->id)->latest()->take(5)->get();
                @endphp
                @if($recentCalls->isNotEmpty())
                    <div class="mt-4 border-t border-gray-100 pt-4">
                        <p class="mb-2 text-xs font-medium text-gray-500">Recent calls</p>
                        <div class="space-y-2">
                            @foreach($recentCalls as $call)
                                <div class="flex items-center justify-between text-xs">
                                    <div class="flex items-center gap-2">
                                        <x-icon :name="$call->status_icon" class="h-4 w-4" />
                                        <span class="text-gray-600">{{ ucfirst(str_replace('_', ' ', $call->status)) }}</span>
                                        @if($call->duration > 0)
                                            <span class="text-gray-400">({{ $call->formatted_duration }})</span>
                                        @endif
                                    </div>
                                    <span class="text-gray-400">{{ $call->created_at->diffForHumans() }}</span>
                                </div>
                                @if($call->notes)
                                    <p class="ml-5 text-xs text-gray-400">{{ $call->notes }}</p>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="space-y-6">
            <div class="card p-6">
                <h3 class="mb-4 flex items-center gap-2 text-sm font-semibold text-gray-800"><x-icon name="file-text" class="h-4 w-4 text-gray-400" /> Activity timeline</h3>
                @if($lead->activities->isNotEmpty())
                    <div class="relative">
                        <div class="absolute bottom-0 left-4 top-0 w-0.5 bg-gray-200"></div>
                        <div class="space-y-4">
                            @foreach($lead->activities as $activity)
                                <div class="relative flex gap-4 pl-10">
                                    <div class="absolute left-2.5 top-1 z-10 flex h-3.5 w-3.5 items-center justify-center rounded-full border-2 border-gray-300 bg-white"></div>
                                    <div class="flex-1 rounded-lg bg-gray-50 p-3">
                                        <div class="mb-1 flex items-center justify-between">
                                            <div class="flex items-center gap-2">
                                                <x-icon :name="$activity->type_icon" class="h-4 w-4" />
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
                    <x-empty-state icon="file-text" title="No activities yet" message="Notes, calls, emails and meetings you add will appear here." />
                @endif
            </div>

            @if(Route::has('capi.index'))
                <div class="card p-6">
                    <h3 class="mb-1 flex items-center gap-2 text-sm font-semibold text-gray-800"><x-icon name="target" class="h-4 w-4 text-gray-400" /> Send to Meta</h3>
                    <p class="mb-3 text-xs text-gray-500">Fire a conversion event manually so Meta can optimise your ads.</p>
                    <form method="POST" action="{{ route('capi.send-event') }}">
                        @csrf
                        <input type="hidden" name="lead_id" value="{{ $lead->id }}">
                        <select name="event_name" class="input-field mb-2 py-1.5 text-sm">
                            @foreach(\App\Models\MetaConversionEvent::getStandardEvents() as $eventName => $info)
                                <option value="{{ $eventName }}">{{ $eventName }}</option>
                            @endforeach
                        </select>
                        @if($lead->deal_value)
                            <p class="mb-2 text-xs text-gray-500">Deal value {{ $lead->formatted_deal_value }} will be included.</p>
                        @endif
                        <button type="submit" class="btn-sm w-full rounded-xl border border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100">
                            <x-icon name="target" class="h-4 w-4" /> Send to Meta
                        </button>
                    </form>
                </div>
            @endif

        </div>
    </div>

    @if(auth()->user()->role !== 'agent')
        <div class="card mt-6 border-red-100 p-5">
            <form method="POST" action="{{ route('leads.destroy', $lead) }}" onsubmit="return confirm('Are you sure you want to delete this lead? This action cannot be undone.')">
                @csrf @method('DELETE')
                <button type="submit" class="btn-sm w-full rounded-xl border border-red-200 font-medium text-red-600 hover:bg-red-50">
                    <x-icon name="trash" class="h-4 w-4" /> Delete lead
                </button>
            </form>
        </div>
    @endif

    @push('scripts')
        <script>
            async function initiateCall(provider, leadId) {
                if (provider === 'manual') {
                    window.location.href = 'tel:{{ $lead->phone }}';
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
                    alert(data.message || (data.success ? 'Call started' : 'Could not start the call'));
                } catch (error) {
                    alert('Network error. Please try again.');
                }
            }
        </script>
    @endpush
</x-app-layout>
