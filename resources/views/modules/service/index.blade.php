<x-app-layout>
    <x-slot:title>Service Jobs</x-slot:title>

    @include('modules.partials.header', [
        'title' => 'Service Jobs',
        'subtitle' => 'Repairs, installations and visits — from the first request to completion.',
        'icon' => 'wrench',
        'actionUrl' => route('service.create'),
        'actionLabel' => 'New job',
    ])

    @if (session('success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
    @endif

    <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
        @if(request('lead'))<input type="hidden" name="lead" value="{{ request('lead') }}">@endif
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search number, customer or phone" class="input-field w-64 py-1.5 text-sm">
        <select name="assignee" class="input-field w-auto py-1.5 text-sm">
            <option value="">Anyone</option>
            <option value="me" {{ request('assignee') === 'me' ? 'selected' : '' }}>Assigned to me</option>
            <option value="unassigned" {{ request('assignee') === 'unassigned' ? 'selected' : '' }}>Unassigned</option>
            @foreach ($members as $member)
                <option value="{{ $member->id }}" {{ (string) request('assignee') === (string) $member->id ? 'selected' : '' }}>{{ $member->name }}</option>
            @endforeach
        </select>
        <select name="type" class="input-field w-auto py-1.5 text-sm">
            <option value="">All types</option>
            @foreach ($types as $value => $label)
                <option value="{{ $value }}" {{ request('type') === $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-secondary btn-sm">Apply</button>
        @if (request()->hasAny(['q', 'assignee', 'type']))
            <a href="{{ route('service.index') }}" class="text-sm text-gray-500 hover:text-gray-800">Clear</a>
        @endif
    </form>

    <div class="mb-4 flex flex-wrap gap-1.5">
        @foreach (['open' => 'Open'] + $statuses as $value => $label)
            @php $count = $value === 'open' ? $openCount : (int) ($counts[$value] ?? 0); @endphp
            <a href="{{ route('service.index', array_merge(request()->only(['assignee', 'type', 'q', 'lead']), ['status' => $value])) }}"
               class="rounded-full px-3 py-1 text-xs font-semibold {{ $status === $value ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                {{ $label }} <span class="opacity-70">{{ $count }}</span>
            </a>
        @endforeach
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-gray-100 text-left text-xs uppercase tracking-wide text-gray-500">
                    <tr><th class="px-4 py-3 font-medium">Job</th><th class="px-4 py-3 font-medium">Type</th><th class="px-4 py-3 font-medium">Assigned</th><th class="px-4 py-3 font-medium">Scheduled</th><th class="px-4 py-3 font-medium text-right">Amount</th><th class="px-4 py-3 font-medium">Status</th><th class="px-4 py-3"></th></tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($jobs as $job)
                        @php
                            $badges = ['requested' => 'badge-gray', 'scheduled' => 'badge-blue', 'in_progress' => 'badge-orange', 'completed' => 'badge-green', 'cancelled' => 'badge-red'];
                            $late = $job->isOpen() && $job->scheduled_at && $job->scheduled_at->isPast();
                        @endphp
                        <tr class="hover:bg-gray-50/60">
                            <td class="px-4 py-3">
                                <a href="{{ route('service.show', $job) }}" class="font-medium text-gray-800 hover:text-blue-700">{{ $job->title }}</a>
                                <p class="mt-0.5 text-xs text-gray-500">{{ $job->number }} · {{ $job->customer_name }}@if ($job->customer_phone) · {{ $job->customer_phone }}@endif</p>
                                @if ($job->lead_id)<p class="mt-0.5 text-xs">@include('partials.lead-link', ['lead' => $job->lead, 'class' => 'text-xs'])</p>@endif
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600">{{ $types[$job->type] ?? $job->type }}</td>
                            <td class="px-4 py-3 text-xs text-gray-600">{{ $job->assignee?->name ?? 'Unassigned' }}</td>
                            <td class="px-4 py-3 text-xs {{ $late ? 'font-semibold text-red-600' : 'text-gray-600' }}">
                                {{ $job->scheduled_at?->format('d M Y, g:i A') ?? '—' }}@if ($late) · overdue @endif
                            </td>
                            <td class="px-4 py-3 text-right text-xs text-gray-600">{{ $job->amount !== null ? '₹' . number_format((float) $job->amount) : '—' }}</td>
                            <td class="px-4 py-3"><span class="badge {{ $badges[$job->status] ?? 'badge-gray' }}">{{ $statuses[$job->status] ?? $job->status }}</span></td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('service.show', $job) }}" class="inline-flex items-center gap-1 text-xs font-medium text-blue-600 hover:text-blue-800">Open <x-icon name="arrow-right" class="h-3.5 w-3.5" /></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-12 text-center text-sm text-gray-500">No service jobs here. <a href="{{ route('service.create') }}" class="font-medium text-blue-600 hover:underline">Add the first one</a>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($jobs->hasPages())<div class="border-t border-gray-100 px-4 py-3">{{ $jobs->links() }}</div>@endif
    </div>
</x-app-layout>
