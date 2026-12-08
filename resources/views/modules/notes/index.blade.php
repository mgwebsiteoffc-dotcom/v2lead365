<x-app-layout>
    <x-slot:title>Notes</x-slot:title>

    @include('modules.partials.header', [
        'title' => 'Notes',
        'subtitle' => 'Team notes — procedures, ideas, meeting minutes. Pin the ones everyone needs.',
        'icon' => 'file',
    ])

    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('notes.store') }}" class="card h-fit space-y-3 p-5 lg:sticky lg:top-6">
            @csrf
            <h3 class="font-semibold text-gray-800">New note</h3>
            <input type="text" name="title" required maxlength="200" class="input-field py-2 text-sm" placeholder="Title">
            <textarea name="body" rows="5" maxlength="10000" class="input-field text-sm" placeholder="Write here…"></textarea>
            <button type="submit" class="btn-primary btn-sm w-full">Save note</button>
        </form>

        <div class="space-y-6 lg:col-span-2">
            @if ($pinned->isNotEmpty())
                <div>
                    <h3 class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">Pinned</h3>
                    <div class="grid gap-3 md:grid-cols-2">
                        @foreach ($pinned as $note)
                            @include('modules.notes._card', ['note' => $note])
                        @endforeach
                    </div>
                </div>
            @endif

            <form method="GET" class="flex items-center gap-2">
                <input type="search" name="q" value="{{ request('q') }}" class="input-field py-2 text-sm" placeholder="Search notes…">
                <button type="submit" class="btn-secondary btn-sm">Search</button>
                @if (request('q'))<a href="{{ route('notes.index') }}" class="text-sm text-gray-500 hover:text-gray-800">Clear</a>@endif
            </form>

            <div class="grid gap-3 md:grid-cols-2">
                @forelse ($notes as $note)
                    @include('modules.notes._card', ['note' => $note])
                @empty
                    <div class="card p-8 text-center text-sm text-gray-500 md:col-span-2">No notes yet{{ request('q') ? ' match your search' : '' }}.</div>
                @endforelse
            </div>
            @if ($notes->hasPages())<div class="mt-4">{{ $notes->links() }}</div>@endif
        </div>
    </div>
</x-app-layout>
