<x-app-layout>
    <x-slot:title>Bulk Campaigns</x-slot:title>

    @include('modules.partials.header', [
        'title' => 'Bulk Campaigns',
        'subtitle' => 'One message to many customers — by email, WhatsApp or SMS — with a record of who received it.',
        'icon' => 'send',
        'actionUrl' => route('campaigns.create'),
        'actionLabel' => 'New campaign',
    ])

    @if (session('success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-gray-100 text-left text-xs uppercase tracking-wide text-gray-500">
                    <tr><th class="px-4 py-3 font-medium">Campaign</th><th class="px-4 py-3 font-medium">Channel</th><th class="px-4 py-3 font-medium">Audience</th><th class="px-4 py-3 font-medium">Progress</th><th class="px-4 py-3 font-medium">Status</th><th class="px-4 py-3"></th></tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($campaigns as $campaign)
                        @php
                            $badges = ['draft' => 'badge-gray', 'queued' => 'badge-blue', 'sending' => 'badge-orange', 'completed' => 'badge-green', 'cancelled' => 'badge-red', 'failed' => 'badge-red'];
                            $channelIcons = ['email' => 'mail', 'whatsapp' => 'whatsapp', 'sms' => 'message'];
                        @endphp
                        <tr class="hover:bg-gray-50/60">
                            <td class="px-4 py-3">
                                <a href="{{ route('campaigns.show', $campaign) }}" class="font-medium text-gray-800 hover:text-blue-700">{{ $campaign->name }}</a>
                                <p class="mt-0.5 text-xs text-gray-500">{{ $campaign->created_at?->format('d M Y') }} · {{ $campaign->creator?->name ?? '—' }}</p>
                            </td>
                            <td class="px-4 py-3"><span class="inline-flex items-center gap-1.5 text-xs text-gray-700"><x-icon :name="$channelIcons[$campaign->channel] ?? 'send'" class="h-4 w-4 text-gray-400" />{{ $channels[$campaign->channel] ?? $campaign->channel }}@if ($campaign->channel === 'whatsapp' && $campaign->whatsapp_mode === 'api') · automatic @elseif ($campaign->channel === 'whatsapp') · links @endif</span></td>
                            <td class="px-4 py-3 text-xs text-gray-600">{{ $campaign->audience === 'all' ? 'All leads' : ucfirst((string) $campaign->audience) }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <div class="h-2 w-24 overflow-hidden rounded-full bg-gray-100"><div class="h-2 rounded-full bg-blue-600" style="width: {{ $campaign->progressPercent() }}%"></div></div>
                                    <span class="text-xs text-gray-600">{{ $campaign->sent_count }}/{{ $campaign->total_count }}@if ($campaign->failed_count) · {{ $campaign->failed_count }} failed @endif</span>
                                </div>
                            </td>
                            <td class="px-4 py-3"><span class="badge {{ $badges[$campaign->status] ?? 'badge-gray' }}">{{ $statuses[$campaign->status] ?? $campaign->status }}</span></td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('campaigns.show', $campaign) }}" class="inline-flex items-center gap-1 text-xs font-medium text-blue-600 hover:text-blue-800">Open <x-icon name="arrow-right" class="h-3.5 w-3.5" /></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-gray-500">No campaigns yet. <a href="{{ route('campaigns.create') }}" class="font-medium text-blue-600 hover:underline">Create the first one</a>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($campaigns->hasPages())<div class="border-t border-gray-100 px-4 py-3">{{ $campaigns->links() }}</div>@endif
    </div>
</x-app-layout>
