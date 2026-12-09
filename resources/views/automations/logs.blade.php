<x-app-layout>
    <x-slot:title>Automation Logs</x-slot:title>

    <a href="{{ route('automations.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-4">
        ← Back to Automations
    </a>

    <div class="mb-6">
        <h2 class="text-xl font-bold text-gray-800"><x-icon name="file-text" class="h-4 w-4 inline" /> Logs: {{ $automation->name }}</h2>
        <div class="flex items-center gap-3 mt-1 text-sm text-gray-500">
            <span><x-icon name="hash" class="h-4 w-4 inline" /> {{ number_format($automation->executions_count) }} total runs</span>
            @if($automation->last_executed_at)
                <span><x-icon name="clock" class="h-4 w-4 inline" /> Last run: {{ $automation->last_executed_at->diffForHumans() }}</span>
            @endif
        </div>
    </div>

    @if($logs->isNotEmpty())
        <div class="space-y-3">
            @foreach($logs as $log)
                <div class="card p-4">
                    <div class="flex items-start justify-between">
                        <div class="flex items-start gap-3">
                            <span class="text-lg mt-0.5"><x-icon :name="$log->status === 'success' ? 'check-circle' : ($log->status === 'failed' ? 'x-circle' : 'play')" class="h-5 w-5" /></span>
                            <div>
                                @if($log->lead)
                                    <a href="{{ route('leads.show', $log->lead) }}" class="font-medium text-gray-800 hover:text-blue-600">
                                        {{ $log->lead->name }}
                                    </a>
                                @else
                                    <span class="font-medium text-gray-400">Lead deleted</span>
                                @endif
                                <p class="text-xs text-gray-400 mt-0.5">{{ $log->created_at->format('d M Y, h:i A') }}</p>

                                @if($log->actions_executed)
                                    <div class="flex flex-wrap gap-1 mt-2">
                                        @foreach($log->actions_executed as $action)
                                            <span class="text-xs px-2 py-0.5 rounded {{ $action['status'] === 'success' ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-600' }}">
                                                {{ match($action['type']) {
                                                    'send_whatsapp' => '<x-icon name="message-circle" class="h-4 w-4 inline" />',
                                                    'send_whatify_template' => '<x-icon name="phone" class="h-4 w-4 inline" />',
                                                    'send_email' => '<x-icon name="mail" class="h-4 w-4 inline" />',
                                                    'assign_lead' => '<x-icon name="user" class="h-4 w-4 inline" />',
                                                    'create_follow_up' => '<x-icon name="calendar" class="h-4 w-4 inline" />',
                                                    'change_stage' => '<x-icon name="sync" class="h-4 w-4 inline" />',
                                                    'add_tag' => '<x-icon name="tag" class="h-4 w-4 inline" />',
                                                    'send_notification' => '<x-icon name="bell" class="h-4 w-4 inline" />',
                                                    'webhook' => '<x-icon name="plug" class="h-4 w-4 inline" />',
                                                    default => '<x-icon name="bolt" class="h-4 w-4 inline" />',
                                                } }}
                                                {{ ucfirst(str_replace('_', ' ', $action['type'])) }}
                                                {{ $action['status'] === 'success' ? '' : '(failed)' }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                @if($log->error_message)
                                    <p class="text-xs text-red-600 mt-1">{{ $log->error_message }}</p>
                                @endif
                            </div>
                        </div>
                        <span class="badge {{ $log->status === 'success' ? 'badge-green' : 'badge-red' }} text-xs">
                            {{ ucfirst($log->status) }}
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-6">{{ $logs->links() }}</div>
    @else
        <div class="card p-12 text-center">
            <div class="text-4xl mb-3"><x-icon name="file-text" class="h-10 w-10" /></div>
            <p class="text-gray-500">No logs yet. The automation hasn't run yet.</p>
        </div>
    @endif
</x-app-layout>