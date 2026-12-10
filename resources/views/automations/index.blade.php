<x-app-layout>
    <x-slot:title>Automations</x-slot:title>

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl font-bold text-gray-800"><x-icon name="workflow" class="h-4 w-4 inline" /> Automations</h2>
            <p class="text-gray-500 text-sm">Set up automatic actions when leads meet conditions</p>
        </div>
        <a href="{{ route('automations.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4 inline" /> Create Automation</a>
    </div>

    @if($automations->isNotEmpty())
        <div class="space-y-3">
            @foreach($automations as $automation)
                <div class="card p-5 hover:shadow-md transition-shadow">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <!-- Status Indicator -->
                            <div class="mt-0.5">
                                <div class="w-3 h-3 rounded-full {{ $automation->is_active ? 'bg-green-500 animate-pulse' : 'bg-gray-300' }}"></div>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="font-semibold text-gray-800">{{ $automation->name }}</h3>
                                    <span class="badge {{ $automation->is_active ? 'badge-green' : 'badge-gray' }} text-xs">
                                        {{ $automation->is_active ? 'Active' : 'Paused' }}
                                    </span>
                                </div>
                                @if($automation->description)
                                    <p class="text-sm text-gray-500 mt-0.5">{{ $automation->description }}</p>
                                @endif
                                <div class="flex flex-wrap items-center gap-2 mt-2 text-xs text-gray-400">
                                    <span class="bg-blue-50 text-blue-700 px-2 py-0.5 rounded-lg">
                                        <x-icon name="bolt" class="h-4 w-4 inline" /> {{ $automation->trigger_label }}
                                    </span>
                                    <span>→</span>
                                    @foreach($automation->actions as $action)
                                        <span class="bg-gray-50 text-gray-600 px-2 py-0.5 rounded-lg">
                                            {{ match($action['type']) {
                                                'send_whatsapp' => '<x-icon name="message-circle" class="h-4 w-4 inline" /> WhatsApp',
                                                'send_whatify_template' => '<x-icon name="phone" class="h-4 w-4 inline" /> Whatify Template',
                                                'send_email' => '<x-icon name="mail" class="h-4 w-4 inline" /> Email',
                                                'add_note' => '<x-icon name="edit" class="h-4 w-4 inline" /> Note',
                                                'change_stage' => '<x-icon name="sync" class="h-4 w-4 inline" /> Change Stage',
                                                'change_priority' => '<x-icon name="target" class="h-4 w-4 inline" /> Priority',
                                                'assign_lead' => '<x-icon name="user" class="h-4 w-4 inline" /> Assign',
                                                'add_tag' => '<x-icon name="tag" class="h-4 w-4 inline" /> Tag',
                                                'create_follow_up' => '<x-icon name="calendar" class="h-4 w-4 inline" /> Follow-up',
                                                'send_notification' => '<x-icon name="bell" class="h-4 w-4 inline" /> Notify',
                                                'webhook' => '<x-icon name="plug" class="h-4 w-4 inline" /> Webhook',
                                                default => ucfirst($action['type']),
                                            } }}
                                        </span>
                                    @endforeach
                                </div>
                                <div class="flex items-center gap-3 mt-1 text-xs text-gray-400">
                                    <span><x-icon name="hash" class="h-4 w-4 inline" /> {{ number_format($automation->executions_count) }} runs</span>
                                    @if($automation->last_executed_at)
                                        <span><x-icon name="clock" class="h-4 w-4 inline" /> Last: {{ $automation->last_executed_at->diffForHumans() }}</span>
                                    @endif
                                    <a href="{{ route('automations.logs', $automation) }}" class="text-blue-500 hover:underline"><x-icon name="file-text" class="h-4 w-4 inline" /> Logs</a>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 flex-shrink-0">
                            <a href="{{ route('automations.edit', $automation) }}" class="btn-secondary btn-sm text-xs">Edit</a>

                            <form method="POST" action="{{ route('automations.toggle', $automation) }}">
                                @csrf @method('PATCH')
                                <button class="btn-sm text-xs {{ $automation->is_active ? 'text-orange-600 bg-orange-50 border-orange-200' : 'text-green-600 bg-green-50 border-green-200' }} border rounded-xl px-3 py-1.5 font-medium">
                                    {{ $automation->is_active ? 'Pause': 'Activate' }}
                                </button>
                            </form>

                            <form method="POST" action="{{ route('automations.destroy', $automation) }}"
                                  onsubmit="return confirm('Delete this automation?')">
                                @csrf @method('DELETE')
                                <button class="text-red-400 hover:text-red-600 p-1.5"><x-icon name="trash" class="h-4 w-4 inline" /></button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="card">
            <x-empty-state
                icon="workflow"
                title="No automations yet"
                message="Create automations to save time: auto-reply to leads, assign agents, send follow-ups and more."
                :action="route('automations.create')"
                actionLabel="Create first automation"
                actionIcon="plus" />
        </div>
    @endif

    <!-- How It Works -->
    <div class="card p-6 mt-6">
        <h3 class="mb-3 flex items-center gap-2 text-base font-semibold text-gray-800"><x-icon name="lightbulb" class="h-4 w-4 text-gray-400" /> How automations work</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            <div class="bg-blue-50 rounded-xl p-4">
                <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-white/80 text-blue-700"><x-icon name="bolt" class="h-5 w-5" /></div>
                <h4 class="font-semibold text-blue-800 mb-1">1. Choose Trigger</h4>
                <p class="text-blue-600 text-xs">When something happens (new lead, stage change, no contact, etc.)</p>
            </div>
            <div class="bg-purple-50 rounded-xl p-4">
                <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-white/80 text-purple-700"><x-icon name="search" class="h-5 w-5" /></div>
                <h4 class="font-semibold text-purple-800 mb-1">2. Set Conditions</h4>
                <p class="text-purple-600 text-xs">Only run if lead matches certain criteria (optional)</p>
            </div>
            <div class="bg-green-50 rounded-xl p-4">
                <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-white/80 text-green-700"><x-icon name="check-circle" class="h-5 w-5" /></div>
                <h4 class="font-semibold text-green-800 mb-1">3. Execute Actions</h4>
                <p class="text-green-600 text-xs">Automatically send WhatsApp, assign agent, change stage, etc.</p>
            </div>
        </div>
    </div>
</x-app-layout>