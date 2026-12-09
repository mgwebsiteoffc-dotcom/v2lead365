<x-app-layout>
    <x-slot:title>{{ $campaign->name }}</x-slot:title>

    @php
        $badges = ['draft' => 'badge-gray', 'queued' => 'badge-blue', 'sending' => 'badge-orange', 'completed' => 'badge-green', 'cancelled' => 'badge-red', 'failed' => 'badge-red'];
        $recipientBadges = ['pending' => 'badge-gray', 'sent' => 'badge-green', 'failed' => 'badge-red', 'skipped' => 'badge-gray'];
        $pending = $campaign->total_count - $campaign->sent_count - $campaign->failed_count;
        $isLinks = $campaign->channel === 'whatsapp' && $campaign->whatsapp_mode === 'links';
    @endphp

    @include('modules.partials.header', [
        'title' => $campaign->name,
        'subtitle' => $channels[$campaign->channel] . ' · ' . ($campaign->audience === 'all' ? 'All leads' : ucfirst((string) $campaign->audience)) . ' · created ' . $campaign->created_at?->format('d M Y'),
        'icon' => 'send',
        'backUrl' => route('campaigns.index'),
    ])

    @if (session('success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif
    @if ($campaign->error)
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $campaign->error }}</div>
    @endif

    <div class="card mb-6 p-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="badge {{ $badges[$campaign->status] ?? 'badge-gray' }}">{{ $statuses[$campaign->status] ?? $campaign->status }}</span>
                    @if ($campaign->channel === 'email' && $campaign->subject)<span class="text-sm text-gray-600">Subject: {{ $campaign->subject }}</span>@endif
                    @if ($campaign->channel === 'whatsapp' && $campaign->whatsapp_mode === 'api' && $campaign->template_name)<span class="text-sm text-gray-600">Template: {{ $campaign->template_name }}</span>@endif
                </div>
                <p class="mt-3 whitespace-pre-line text-sm text-gray-700">{{ $campaign->messageFor('Rahul') }}</p>
                @if ($campaign->personalise)<p class="mt-1 text-xs text-gray-400">Shown with the name “Rahul”; each customer sees their own name.</p>@endif
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($campaign->status === 'draft')
                    <form method="POST" action="{{ route('campaigns.send', $campaign) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from('Send ' . $campaign->total_count . ' message(s)? This cannot be undone.') }})">
                        @csrf
                        <button type="submit" class="btn-primary btn-sm">{{ $isLinks ? 'Prepare WhatsApp links' : 'Send now' }}</button>
                    </form>
                @elseif ($isLinks && in_array($campaign->status, ['sending'], true))
                    <a href="{{ route('campaigns.links', $campaign) }}" class="btn-primary btn-sm">Open WhatsApp links</a>
                @endif
                @if (in_array($campaign->status, ['queued', 'sending'], true) && !$isLinks)
                    <form method="POST" action="{{ route('campaigns.cancel', $campaign) }}">
                        @csrf
                        <button type="submit" class="btn-secondary btn-sm">Cancel sending</button>
                    </form>
                @endif
                @if ($campaign->status !== 'sending')
                    <form method="POST" action="{{ route('campaigns.destroy', $campaign) }}" onsubmit="return confirm('Delete this campaign and its recipient list?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-xs font-medium text-red-500 hover:text-red-700">Delete</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="mt-5 grid gap-3 sm:grid-cols-4">
            <div class="rounded-lg bg-gray-50 px-3 py-2"><p class="text-xs text-gray-500">Recipients</p><p class="text-lg font-semibold text-gray-900">{{ $campaign->total_count }}</p></div>
            <div class="rounded-lg bg-emerald-50 px-3 py-2"><p class="text-xs text-emerald-700">Sent</p><p class="text-lg font-semibold text-emerald-800">{{ $campaign->sent_count }}</p></div>
            <div class="rounded-lg bg-red-50 px-3 py-2"><p class="text-xs text-red-600">Failed</p><p class="text-lg font-semibold text-red-700">{{ $campaign->failed_count }}</p></div>
            <div class="rounded-lg bg-gray-50 px-3 py-2"><p class="text-xs text-gray-500">Waiting</p><p class="text-lg font-semibold text-gray-900">{{ max(0, $pending) }}</p></div>
        </div>
        <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-gray-100"><div class="h-2 rounded-full bg-blue-600" style="width: {{ $campaign->progressPercent() }}%"></div></div>
        @if ($campaign->status === 'queued' || $campaign->status === 'sending')
            <p class="mt-2 text-xs text-gray-500">Sending in the background. Refresh this page to see progress.</p>
        @elseif ($campaign->completed_at)
            <p class="mt-2 text-xs text-gray-500">{{ $campaign->status === 'completed' ? 'Completed' : 'Stopped' }} {{ $campaign->completed_at->format('d M Y, g:i A') }}</p>
        @endif
    </div>

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-4 py-3">
            <h2 class="text-sm font-semibold text-gray-800">Recipients</h2>
            <div class="flex flex-wrap gap-1.5">
                @foreach (['' => 'All', 'pending' => 'Waiting', 'sent' => 'Sent', 'failed' => 'Failed'] as $value => $label)
                    <a href="{{ route('campaigns.show', array_merge(['campaign' => $campaign->id], $value ? ['status' => $value] : [])) }}"
                       class="rounded-full px-3 py-1 text-xs font-semibold {{ request('status', '') === $value ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-gray-100 text-left text-xs uppercase tracking-wide text-gray-500">
                    <tr><th class="px-4 py-3 font-medium">Customer</th><th class="px-4 py-3 font-medium">{{ $campaign->channel === 'email' ? 'Email' : 'Phone' }}</th><th class="px-4 py-3 font-medium">Status</th><th class="px-4 py-3 font-medium">Detail</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($recipients as $recipient)
                        <tr class="hover:bg-gray-50/60">
                            <td class="px-4 py-3">
                                @if ($recipient->lead_id)<a href="{{ route('leads.show', $recipient->lead_id) }}" class="font-medium text-gray-800 hover:text-blue-700">{{ $recipient->name }}</a>@else<span class="font-medium text-gray-800">{{ $recipient->name }}</span>@endif
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600">{{ $recipient->contact }}</td>
                            <td class="px-4 py-3"><span class="badge {{ $recipientBadges[$recipient->status] ?? 'badge-gray' }}">{{ $recipientStatuses[$recipient->status] ?? $recipient->status }}</span></td>
                            <td class="px-4 py-3 text-xs {{ $recipient->error ? 'text-red-600' : 'text-gray-500' }}">{{ $recipient->error ?: ($recipient->sent_at?->format('d M Y, g:i A') ?? '—') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-10 text-center text-sm text-gray-500">No recipients.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($recipients->hasPages())<div class="border-t border-gray-100 px-4 py-3">{{ $recipients->links() }}</div>@endif
    </div>
</x-app-layout>
