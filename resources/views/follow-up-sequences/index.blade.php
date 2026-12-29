<x-app-layout>
    <x-slot:title>Smart Follow-ups</x-slot:title>

    @php
        $offsetLabel = fn (int $m) => $m === 0 ? 'D0 · on enrolment' : ($m % 1440 === 0 ? 'D' . intdiv($m, 1440) : ($m >= 60 ? '+' . intdiv($m, 60) . 'h' : '+' . $m . 'm'));
        $triggerLabel = ['lead_created' => 'Trigger: new lead', 'booking_no_show' => 'Trigger: booking no-show', 'call_no_answer' => 'Trigger: rep call not answered', 'manual' => 'Trigger: run a batch'];
        $statusTone = ['active' => 'bg-blue-50 text-blue-700', 'completed' => 'bg-gray-100 text-gray-600', 'replied' => 'bg-emerald-50 text-emerald-700', 'opted_out' => 'bg-red-50 text-red-600', 'stopped' => 'bg-amber-50 text-amber-700'];
        $enrolled = (int) $stats['enrolled_week'];
        $replyRate = $enrolled > 0 ? round($stats['replied_week'] / $enrolled * 100) : 0;
    @endphp

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl font-bold text-gray-800"><x-icon name="workflow" class="h-4 w-4 inline text-blue-600" /> Smart Follow-ups</h2>
            <p class="text-gray-500 text-sm">Automated WhatsApp sequences that chase quiet leads for days — reworded on every send, stopped instantly on reply. No lead dies silently.</p>
        </div>
        <a href="{{ route('follow-ups.index') }}" class="btn-secondary btn-sm"><x-icon name="calendar" class="h-4 w-4 inline" /> Follow-ups</a>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Enrolled this week</p><p class="text-2xl font-bold text-gray-800 mt-1">{{ $enrolled }}</p><p class="text-[11px] text-gray-500">{{ $stats['active'] }} being chased right now</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Reply rate</p><p class="text-2xl font-bold text-gray-800 mt-1">{{ $replyRate }}%</p><p class="text-[11px] text-gray-500">{{ $stats['replied_week'] }} replied this week</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Completed this week</p><p class="text-2xl font-bold text-gray-800 mt-1">{{ $stats['completed_week'] }}</p><p class="text-[11px] text-gray-500">ran the whole sequence</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Opt-outs this week</p><p class="text-2xl font-bold {{ $enrolled > 0 && $stats['opted_out_week'] / $enrolled > 0.03 ? 'text-red-600' : 'text-gray-800' }} mt-1">{{ $stats['opted_out_week'] }}</p><p class="text-[11px] text-gray-500">healthy range is under 3%</p></div>
    </div>

    @if (! empty($missing))
        <div class="card overflow-hidden mb-6">
            <div class="px-5 py-4 border-b border-gray-100">
                <h3 class="text-base font-semibold text-gray-800">Preset library</h3>
                <p class="text-gray-500 text-sm">Add a sequence, review its messages, then switch it on. Nothing is sent until you do.</p>
            </div>
            <div class="grid md:grid-cols-2 gap-4 p-5">
                @foreach ($missing as $slug => $preset)
                    <div class="border border-gray-200 rounded-lg p-4 flex flex-col">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <p class="text-sm font-semibold text-gray-800">{{ $preset['name'] }}</p>
                            <span class="badge bg-gray-100 text-gray-600">{{ $triggerLabel[$preset['trigger']] ?? $preset['trigger'] }}</span>
                        </div>
                        <p class="text-xs text-gray-500 leading-relaxed mb-3">{{ $preset['description'] }}</p>
                        <ol class="text-xs text-gray-600 space-y-1 mb-4">
                            @foreach ($preset['steps'] as $step)
                                <li class="flex gap-2"><span class="text-gray-400 w-24 shrink-0">{{ $offsetLabel($step['offset']) }}</span><span>{{ $step['label'] ?? ucfirst($step['kind']) }}</span></li>
                            @endforeach
                        </ol>
                        <form method="POST" action="{{ route('follow-ups.sequences.install') }}" class="mt-auto">
                            @csrf
                            <input type="hidden" name="slug" value="{{ $slug }}">
                            <button class="btn-secondary btn-sm"><x-icon name="plus" class="h-4 w-4 inline" /> Add sequence</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @forelse ($list as $sequence)
        <div class="card overflow-hidden mb-6">
            <div class="px-5 py-4 border-b border-gray-100 flex flex-col md:flex-row md:items-center gap-3">
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="text-base font-semibold text-gray-800">{{ $sequence->name }}</h3>
                        <span class="badge {{ $sequence->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">{{ $sequence->is_active ? 'On' : 'Off' }}</span>
                        <span class="badge bg-blue-50 text-blue-700">{{ $triggerLabel[$sequence->trigger] ?? $sequence->trigger }}</span>
                    </div>
                    <p class="text-gray-500 text-sm mt-0.5">{{ $sequence->description }} Working hours {{ $sequence->working_start }}–{{ $sequence->working_end }}, +{{ $sequence->jitter_minutes }} min jitter{{ $sequence->stop_on_reply ? ', stops on reply' : '' }}.</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    @if ($sequence->trigger === 'manual')
                        <form method="POST" action="{{ route('follow-ups.sequences.revival', $sequence) }}" class="inline">@csrf<button class="btn-primary btn-sm"><x-icon name="play" class="h-4 w-4 inline" /> Run revival batch</button></form>
                    @endif
                    <form method="POST" action="{{ route('follow-ups.sequences.toggle', $sequence) }}" class="inline">@csrf<button class="btn-secondary btn-sm">{{ $sequence->is_active ? 'Pause' : 'Switch on' }}</button></form>
                </div>
            </div>

            <form method="POST" action="{{ route('follow-ups.sequences.update', $sequence) }}" class="p-5 space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                    <div class="md:col-span-2"><label class="block text-xs font-medium text-gray-600 mb-1">Name</label><input type="text" name="name" value="{{ $sequence->name }}" required class="w-full rounded-md border-gray-300 text-sm px-3 py-2"></div>
                    <div><label class="block text-xs font-medium text-gray-600 mb-1">Working hours from</label><input type="time" name="working_start" value="{{ $sequence->working_start }}" required class="w-full rounded-md border-gray-300 text-sm px-3 py-2"></div>
                    <div><label class="block text-xs font-medium text-gray-600 mb-1">To</label><input type="time" name="working_end" value="{{ $sequence->working_end }}" required class="w-full rounded-md border-gray-300 text-sm px-3 py-2"></div>
                    <div><label class="block text-xs font-medium text-gray-600 mb-1">Jitter (min)</label><input type="number" name="jitter_minutes" value="{{ $sequence->jitter_minutes }}" min="0" max="60" required class="w-full rounded-md border-gray-300 text-sm px-3 py-2"></div>
                </div>

                <div class="space-y-3">
                    @foreach ($sequence->steps as $index => $step)
                        <div class="border border-gray-200 rounded-lg p-4">
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <p class="text-sm font-medium text-gray-800"><span class="text-gray-400">{{ $offsetLabel((int) $step->offset_minutes) }}</span> · {{ $step->label ?: ucfirst($step->kind) }}@if ($step->ai_reword) <span class="badge bg-purple-50 text-purple-700 ml-1">Reworded on every send</span>@endif @if ($step->options) <span class="badge bg-blue-50 text-blue-700 ml-1">Reply buttons</span>@endif @if ($step->create_follow_up) <span class="badge bg-amber-50 text-amber-700 ml-1">Creates rep task</span>@endif</p>
                                <div class="flex items-center gap-2">
                                    <label class="text-xs text-gray-500">Send after</label>
                                    <input type="number" name="steps[{{ $index }}][offset_minutes]" value="{{ $step->offset_minutes }}" min="0" max="44640" step="30" class="w-24 rounded-md border-gray-300 text-xs px-2 py-1" title="Minutes after enrolment (1440 = 1 day)">
                                    <span class="text-xs text-gray-400">min</span>
                                </div>
                            </div>
                            <textarea name="steps[{{ $index }}][message]" rows="2" required class="w-full rounded-md border-gray-300 text-sm px-3 py-2">{{ $step->message }}</textarea>
                            <div class="mt-2">
                                <label class="text-xs text-gray-500">Approved template name <span class="text-gray-400">(optional — used instead of free text when the 24-hour window has closed)</span></label>
                                <input type="text" name="steps[{{ $index }}][template_name]" value="{{ $step->template_name }}" class="w-full md:w-80 rounded-md border-gray-300 text-xs px-2 py-1 mt-1" placeholder="leave empty for free text">
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex items-center gap-6">
                    <label class="flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" name="stop_on_reply" value="1" {{ $sequence->stop_on_reply ? 'checked' : '' }} class="rounded border-gray-300"> Stop immediately when the lead replies</label>
                    <button class="btn-primary btn-sm">Save messages</button>
                </div>
            </form>
        </div>
    @empty
        <div class="card p-10 text-center mb-6">
            <x-icon name="workflow" class="h-10 w-10 text-gray-300 mx-auto mb-3" />
            <p class="text-sm text-gray-500">No sequences yet. Add one from the preset library above — it takes a minute to review the messages and switch it on.</p>
        </div>
    @endforelse

    <div class="card overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100"><h3 class="text-base font-semibold text-gray-800">Recent enrolments</h3></div>
        @if ($recent->isEmpty())
            <p class="px-5 py-8 text-center text-sm text-gray-500">Leads appear here as soon as a sequence is switched on.</p>
        @else
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50"><tr>
                    <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Lead</th>
                    <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sequence</th>
                    <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Enrolled</th>
                    <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Next step</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($recent as $row)
                        <tr class="hover:bg-gray-50">
                            <td class="px-5 py-3"><a href="{{ route('leads.show', $row->lead_id) }}" class="text-sm font-medium text-gray-900 hover:text-emerald-600">{{ $row->lead?->name ?? 'Lead #' . $row->lead_id }}</a><p class="text-xs text-gray-500">{{ $row->lead?->phone }}</p></td>
                            <td class="px-5 py-3 text-sm text-gray-600">{{ $row->sequence?->name }}</td>
                            <td class="px-5 py-3"><span class="badge {{ $statusTone[$row->status] ?? $statusTone['active'] }}">{{ ucfirst(str_replace('_', ' ', $row->status)) }}</span>@if ($row->stopped_reason) <p class="text-xs text-gray-500 mt-0.5">{{ $row->stopped_reason }}</p>@endif</td>
                            <td class="px-5 py-3 text-xs text-gray-500">{{ $row->enrolled_at?->format('d M, g:i A') }}</td>
                            <td class="px-5 py-3 text-xs text-gray-600">{{ $row->status === 'active' ? ($row->next_step_at?->format('d M, g:i A') ?? '—') . ' · step ' . ($row->next_step_position + 1) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</x-app-layout>
