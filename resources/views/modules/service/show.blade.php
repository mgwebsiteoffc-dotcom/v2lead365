<x-app-layout>
    <x-slot:title>{{ $job->number }} · {{ $job->title }}</x-slot:title>

    @php
        $badges = ['requested' => 'badge-gray', 'scheduled' => 'badge-blue', 'in_progress' => 'badge-orange', 'completed' => 'badge-green', 'cancelled' => 'badge-red'];
        $priorityBadges = ['high' => 'badge-red', 'medium' => 'badge-orange', 'low' => 'badge-gray'];
    @endphp

    @include('modules.partials.header', [
        'title' => $job->number . ' · ' . $job->title,
        'subtitle' => $job->customer_name . ($job->customer_phone ? ' · ' . $job->customer_phone : '') . ' · ' . ($types[$job->type] ?? $job->type),
        'icon' => 'wrench',
        'backUrl' => route('service.index'),
        'actionUrl' => route('service.edit', $job),
        'actionLabel' => 'Edit job',
        'actionIcon' => 'settings',
    ])

    @if (session('success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
    @endif

    <div class="card mb-6 p-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2">
                <span class="badge {{ $badges[$job->status] ?? 'badge-gray' }}">{{ $statuses[$job->status] ?? $job->status }}</span>
                <span class="badge {{ $priorityBadges[$job->priority] ?? 'badge-gray' }}">{{ $priorities[$job->priority] ?? $job->priority }} priority</span>
                @if ($job->lead)
                    <a href="{{ route('leads.show', $job->lead) }}" class="text-xs font-medium text-blue-600 hover:underline">View lead</a>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($job->nextStatus())
                    <form method="POST" action="{{ route('service.status', $job) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="{{ $job->nextStatus() }}">
                        <button type="submit" class="btn-primary btn-sm">{{ $job->nextStatusLabel() }}</button>
                    </form>
                    @if ($job->status !== 'requested')
                        <form method="POST" action="{{ route('service.status', $job) }}" onsubmit="return confirm('Cancel this job?')">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="cancelled">
                            <button type="submit" class="btn-secondary btn-sm">Cancel job</button>
                        </form>
                    @endif
                @else
                    <form method="POST" action="{{ route('service.status', $job) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="requested">
                        <button type="submit" class="btn-secondary btn-sm">Reopen job</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('service.destroy', $job) }}" onsubmit="return confirm('Delete this job and its history?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-xs font-medium text-red-500 hover:text-red-700">Delete</button>
                </form>
            </div>
        </div>

        <dl class="mt-5 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
            <div class="flex items-start justify-between gap-3 rounded-lg bg-gray-50 px-3 py-2">
                <dt class="text-xs text-gray-500">Customer</dt>
                <dd class="text-right text-gray-800">{{ $job->customer_name }}@if ($job->customer_phone) · <a href="https://wa.me/{{ preg_replace('/\D+/', '', (string) $job->customer_phone) }}" target="_blank" rel="noopener" class="text-emerald-600 hover:underline">WhatsApp</a>@endif</dd>
            </div>
            <div class="flex items-start justify-between gap-3 rounded-lg bg-gray-50 px-3 py-2">
                <dt class="text-xs text-gray-500">Assigned to</dt>
                <dd class="text-right text-gray-800">{{ $job->assignee?->name ?? 'Unassigned' }}</dd>
            </div>
            <div class="flex items-start justify-between gap-3 rounded-lg bg-gray-50 px-3 py-2">
                <dt class="text-xs text-gray-500">Scheduled</dt>
                <dd class="text-right text-gray-800">{{ $job->scheduled_at?->format('d M Y, g:i A') ?? 'Not scheduled' }}</dd>
            </div>
            <div class="flex items-start justify-between gap-3 rounded-lg bg-gray-50 px-3 py-2">
                <dt class="text-xs text-gray-500">Amount</dt>
                <dd class="text-right text-gray-800">{{ $job->amount !== null ? '₹' . number_format((float) $job->amount, 2) : '—' }}</dd>
            </div>
            <div class="flex items-start justify-between gap-3 rounded-lg bg-gray-50 px-3 py-2">
                <dt class="text-xs text-gray-500">Completed</dt>
                <dd class="text-right text-gray-800">{{ $job->completed_at?->format('d M Y') ?? '—' }}</dd>
            </div>
            @if ($job->address)
                <div class="flex items-start justify-between gap-3 rounded-lg bg-gray-50 px-3 py-2 sm:col-span-2 lg:col-span-1">
                    <dt class="text-xs text-gray-500">Address</dt>
                    <dd class="text-right text-gray-800">{{ $job->address }}</dd>
                </div>
            @endif
        </dl>

        <form method="POST" action="{{ route('service.assign', $job) }}" class="mt-4 flex flex-wrap items-center gap-2">
            @csrf @method('PATCH')
            <label for="assign" class="text-xs font-medium text-gray-600">Assign to</label>
            <select id="assign" name="assigned_to" class="input-field w-auto py-1.5 text-sm">
                <option value="">Unassigned</option>
                @foreach ($members as $member)
                    <option value="{{ $member->id }}" {{ (string) $job->assigned_to === (string) $member->id ? 'selected' : '' }}>{{ $member->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-secondary btn-sm">Update</button>
        </form>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if ($job->description)
                <div class="card p-5">
                    <h2 class="mb-2 text-sm font-semibold text-gray-800">Details for the technician</h2>
                    <p class="whitespace-pre-line text-sm text-gray-600">{{ $job->description }}</p>
                </div>
            @endif

            <div class="card p-5">
                <h2 class="mb-4 text-sm font-semibold text-gray-800">Job history</h2>
                <ol class="space-y-4">
                    @forelse ($job->updates as $update)
                        <li class="flex gap-3">
                            <span class="mt-1 h-2.5 w-2.5 flex-shrink-0 rounded-full {{ $update->status_to === 'completed' ? 'bg-emerald-500' : ($update->status_to === 'cancelled' ? 'bg-red-500' : 'bg-blue-500') }}"></span>
                            <div class="min-w-0">
                                <p class="text-sm text-gray-800">
                                    @if ($update->status_from && $update->status_from !== $update->status_to)
                                        {{ $statuses[$update->status_from] ?? $update->status_from }} → {{ $statuses[$update->status_to] ?? $update->status_to }}
                                    @elseif ($update->status_to && $update->status_from === null)
                                        Job created as {{ $statuses[$update->status_to] ?? $update->status_to }}
                                    @else
                                        Note added
                                    @endif
                                </p>
                                @if ($update->note)<p class="mt-0.5 whitespace-pre-line text-sm text-gray-600">{{ $update->note }}</p>@endif
                                <p class="mt-1 text-xs text-gray-400">{{ $update->user?->name ?? 'System' }} · {{ $update->created_at?->format('d M Y, g:i A') }}</p>
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-gray-500">No updates yet.</li>
                    @endforelse
                </ol>
            </div>
        </div>

        <div>
            <form method="POST" action="{{ route('service.note', $job) }}" class="card space-y-3 p-5 lg:sticky lg:top-6">
                @csrf
                <label for="note" class="text-sm font-semibold text-gray-800">Add a note</label>
                <textarea id="note" name="note" rows="4" required maxlength="2000" class="input-field" placeholder="What the technician found, parts used, customer instructions…"></textarea>
                <button type="submit" class="btn-primary btn-sm w-full">Save note</button>
            </form>
        </div>
    </div>
</x-app-layout>
