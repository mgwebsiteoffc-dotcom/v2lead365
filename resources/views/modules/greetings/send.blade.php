<x-app-layout>
    <x-slot:title>Send greeting</x-slot:title>

    @include('modules.partials.header', [
        'title' => 'Send: ' . $greeting->title,
        'subtitle' => count($leads) . ' lead(s) in this audience. Tap WhatsApp next to each customer — WhatsApp opens with the message pre-filled, you just press send.',
        'icon' => 'whatsapp',
        'backUrl' => route('greetings.index'),
    ])

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-3 lg:col-span-2">
            <div class="card divide-y divide-gray-50">
                @forelse ($leads as $lead)
                    <div class="flex flex-wrap items-center justify-between gap-3 p-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-gray-800">{{ $lead->name }}</p>
                            <p class="text-xs text-gray-500">{{ $lead->phone }}@if ($lead->city) · {{ $lead->city }}@endif</p>
                        </div>
                        <a href="https://wa.me/{{ preg_replace('/\D+/', '', (string) $lead->phone) }}?text={{ rawurlencode(str_replace('{name}', $lead->name, $greeting->message)) }}" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">
                            <x-icon name="whatsapp" class="h-3.5 w-3.5" /> Send
                        </a>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-gray-500">No leads with a phone number in this audience.</div>
                @endforelse
            </div>
        </div>

        <div class="space-y-3">
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Message</p>
                <p class="mt-2 whitespace-pre-line text-sm text-gray-700">{{ $greeting->message }}</p>
                <p class="mt-3 text-xs text-gray-400">Tip: write <code class="rounded bg-gray-100 px-1">{name}</code> anywhere in the message to personalise it with the customer's name.</p>
            </div>
            @if ($greeting->status !== 'sent')
                <form method="POST" action="{{ route('greetings.sent', $greeting) }}" class="card p-5">
                    @csrf
                    <button type="submit" class="btn-primary btn-sm w-full">Mark as sent</button>
                    <p class="mt-2 text-xs text-gray-500">Once you've sent the messages, mark the greeting as sent to keep track.</p>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
