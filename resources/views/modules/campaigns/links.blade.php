<x-app-layout>
    <x-slot:title>Send from WhatsApp · {{ $campaign->name }}</x-slot:title>

    @php $sent = $recipients->where('status', 'sent')->count(); @endphp

    @include('modules.partials.header', [
        'title' => 'Send from WhatsApp',
        'subtitle' => 'Open a link, send the message in WhatsApp, then tick it as sent. ' . $sent . ' of ' . $recipients->count() . ' done.',
        'icon' => 'whatsapp',
        'backUrl' => route('campaigns.show', $campaign),
    ])

    @if (session('success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
    @endif

    <div class="mb-5 h-2 w-full overflow-hidden rounded-full bg-gray-100"><div class="h-2 rounded-full bg-emerald-500" style="width: {{ $recipients->count() ? (int) round($sent / $recipients->count() * 100) : 0 }}%"></div></div>

    <div class="card divide-y divide-gray-50">
        @foreach ($recipients as $recipient)
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium {{ $recipient['status'] === 'sent' ? 'text-gray-400 line-through' : 'text-gray-800' }}">{{ $recipient['name'] }}</p>
                    <p class="text-xs text-gray-500">{{ $recipient['contact'] }}</p>
                </div>
                <div class="flex items-center gap-2">
                    @if ($recipient['status'] === 'sent')
                        <span class="badge badge-green">Sent</span>
                    @else
                        <a href="{{ $recipient['url'] }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">
                            <x-icon name="whatsapp" class="h-4 w-4" /> Open in WhatsApp
                        </a>
                        <form method="POST" action="{{ route('campaigns.recipients.sent', $recipient['id']) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">Mark sent</button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    @if ($sent === $recipients->count() && $sent > 0)
        <div class="mt-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">All messages sent. <a href="{{ route('campaigns.show', $campaign) }}" class="font-medium underline">Back to the campaign</a>.</div>
    @endif
</x-app-layout>
