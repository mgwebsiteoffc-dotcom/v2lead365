<x-super-admin-layout>
    <x-slot:title>Signup WhatsApp</x-slot:title>

    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-xl font-bold text-white"><x-icon name="phone" class="h-4 w-4 inline" /> Signup WhatsApp Automations</h2>
            <p class="text-sm text-gray-400">Send templates via the platform Whatify account at points in the trial signup journey.</p>
        </div>
        <a href="{{ route('super.signup-automations.create') }}"
           class="px-4 py-2.5 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-xl">+ New Automation</a>
    </div>

    <!-- Funnel (last 30 days) -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
        @foreach([
            ['Started', $funnel['started'], '<x-icon name="rocket" class="h-4 w-4 inline" />'],
            ['Payment pending', $funnel['payment_pending'], '<x-icon name="credit-card" class="h-4 w-4 inline" />'],
            ['Completed', $funnel['completed'], '<x-icon name="sparkles" class="h-4 w-4 inline" />'],
            ['Abandoned', $funnel['abandoned'], '<x-icon name="clock" class="h-4 w-4 inline" />'],
        ] as [$label, $value, $icon])
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-4">
                <p class="text-xs text-gray-400">{{ $icon }} {{ $label }}</p>
                <p class="text-2xl font-bold text-white mt-1">{{ number_format($value) }}</p>
            </div>
        @endforeach
    </div>
    <p class="text-xs text-gray-500 -mt-4 mb-6">Journey counts, last 30 days.</p>

    @if(!config('leadflow.whatsapp.whatify_api_key'))
        <div class="mb-6 p-4 bg-yellow-900/30 border border-yellow-800 rounded-lg text-yellow-300 text-sm">
            <x-icon name="alert-triangle" class="h-4 w-4 inline" /> <strong>WHATIFY_API_KEY</strong> is not set — automations will not send until the platform Whatify key is configured in the environment.
        </div>
    @endif

    <!-- Automations grouped by event -->
    @forelse($events as $key => $meta)
        <div class="mb-6">
            <h3 class="text-sm font-semibold text-gray-300 mb-2"><x-icon :name="$meta['icon']" class="h-4 w-4 inline" /> {{ $meta['label'] }}
                <span class="text-gray-500 font-normal">— {{ $meta['description'] }}</span>
            </h3>

            <div class="bg-gray-800 border border-gray-700 rounded-xl divide-y divide-gray-700">
                @forelse($automations[$key] ?? [] as $automation)
                    <div class="flex items-center justify-between p-4">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="font-medium text-white">{{ $automation->name }}</span>
                                <span class="text-xs px-1.5 py-0.5 rounded {{ $automation->is_active ? 'bg-green-900/40 text-green-300' : 'bg-gray-700 text-gray-400' }}">
                                    {{ $automation->is_active ? 'Active' : 'Paused' }}
                                </span>
                            </div>
                            <p class="text-xs text-gray-400 mt-0.5">
                                Template <span class="font-mono text-gray-300">{{ $automation->template_name }}</span>
                                @if($automation->trigger_event === 'signup_abandoned')
                                    · after {{ $automation->abandon_after_hours ?? 5 }}h
                                @elseif($automation->trigger_event === 'trial_ending')
                                    · {{ $automation->trial_days_before ?? 3 }} days before expiry
                                @elseif($automation->delay_minutes > 0)
                                    · +{{ $automation->delay_minutes }} min delay
                                @endif
                                · {{ $automation->send_count }} sent
                                @if($automation->last_sent_at) · last {{ $automation->last_sent_at->diffForHumans() }} @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-3 flex-shrink-0">
                            <form method="POST" action="{{ route('super.signup-automations.toggle', $automation) }}">
                                @csrf @method('PATCH')
                                <button class="text-xs text-gray-400 hover:text-white">{{ $automation->is_active ? 'Pause' : 'Activate' }}</button>
                            </form>
                            <a href="{{ route('super.signup-automations.edit', $automation) }}" class="text-xs text-blue-400 hover:text-blue-300">Edit</a>
                            <form method="POST" action="{{ route('super.signup-automations.destroy', $automation) }}"
                                  onsubmit="return confirm('Delete this automation?')">
                                @csrf @method('DELETE')
                                <button class="text-xs text-red-400 hover:text-red-300">Delete</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="p-4 text-sm text-gray-500">No automations for this event.</div>
                @endforelse
            </div>
        </div>
    @empty
        <p class="text-gray-500">No journey events configured.</p>
    @endforelse

    <!-- Recent sends -->
    <div class="bg-gray-800 border border-gray-700 rounded-xl mt-8">
        <div class="p-4 border-b border-gray-700">
            <h3 class="font-semibold text-white">Recent sends</h3>
        </div>
        <div class="divide-y divide-gray-700">
            @forelse($recentLogs as $log)
                <div class="p-4 flex items-center justify-between text-sm">
                    <div>
                        <span class="text-gray-200">{{ $log->automation?->name ?? '—' }}</span>
                        <span class="text-gray-500">→ {{ $log->phone }}</span>
                        <span class="text-gray-500">
                            ({{ $log->organization?->name ?? $log->journey?->business_name ?? $log->journey?->name ?? 'prospect' }})
                        </span>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs px-1.5 py-0.5 rounded
                            {{ $log->status === 'sent' ? 'bg-green-900/40 text-green-300' : ($log->status === 'failed' ? 'bg-red-900/40 text-red-300' : 'bg-gray-700 text-gray-400') }}">
                            {{ ucfirst($log->status) }}
                        </span>
                        <span class="text-xs text-gray-500">{{ $log->created_at?->diffForHumans() }}</span>
                    </div>
                </div>
            @empty
                <div class="p-4 text-sm text-gray-500">Nothing sent yet.</div>
            @endforelse
        </div>
    </div>
</x-super-admin-layout>
