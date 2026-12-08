<x-app-layout>
    <x-slot:title>Greetings</x-slot:title>

    @include('modules.partials.header', [
        'title' => 'Greetings',
        'subtitle' => 'Festive, birthday and thank-you messages for your customers — ready to send on WhatsApp in one tap.',
        'icon' => 'heart',
        'actionUrl' => route('greetings.create'),
        'actionLabel' => 'New greeting',
    ])

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($greetings as $greeting)
            <div class="card flex flex-col p-5">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="font-semibold text-gray-900">{{ $greeting->title }}</p>
                        <p class="text-xs text-gray-500">{{ \App\Models\Greeting::OCCASIONS[$greeting->occasion] ?? $greeting->occasion }} · {{ \App\Models\Greeting::AUDIENCES[$greeting->audience] ?? $greeting->audience }}</p>
                    </div>
                    <span class="badge {{ ['sent' => 'badge-green', 'scheduled' => 'badge-blue', 'draft' => 'badge-gray'][$greeting->status] ?? 'badge-gray' }}">{{ $statuses[$greeting->status] ?? $greeting->status }}</span>
                </div>
                <p class="mt-3 line-clamp-3 flex-1 whitespace-pre-line text-sm text-gray-600">{{ $greeting->message }}</p>
                @if ($greeting->scheduled_at)<p class="mt-2 text-xs text-gray-500"><x-icon name="calendar" class="-mt-0.5 mr-1 inline h-3.5 w-3.5" />{{ $greeting->scheduled_at->format('d M Y, g:i A') }}</p>@endif
                <div class="mt-4 flex flex-wrap gap-3 text-xs">
                    @if ($greeting->status !== 'sent')
                        <a href="{{ route('greetings.send', $greeting) }}" class="inline-flex items-center gap-1 font-medium text-emerald-600 hover:text-emerald-700"><x-icon name="whatsapp" class="h-3.5 w-3.5" /> Send on WhatsApp</a>
                    @else
                        <span class="text-gray-400">Sent {{ $greeting->sent_at?->diffForHumans() }}</span>
                    @endif
                    <a href="{{ route('greetings.edit', $greeting) }}" class="text-blue-600 hover:text-blue-800">Edit</a>
                    <form method="POST" action="{{ route('greetings.destroy', $greeting) }}" onsubmit="return confirm('Delete this greeting?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-red-500 hover:text-red-700">Delete</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="card p-10 text-center text-sm text-gray-500 md:col-span-2 xl:col-span-3">No greetings yet. <a href="{{ route('greetings.create') }}" class="font-medium text-blue-600 hover:underline">Write one</a> — Diwali, New Year, a customer's birthday.</div>
        @endforelse
    </div>
    @if ($greetings->hasPages())<div class="mt-6">{{ $greetings->links() }}</div>@endif
</x-app-layout>
