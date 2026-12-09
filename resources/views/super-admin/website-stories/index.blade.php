<x-super-admin-layout>
    <x-slot:title>Website clients & stories</x-slot:title>

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-400">Website CMS</p>
            <h2 class="mt-2 text-2xl font-bold text-white">Clients & customer stories</h2>
            <p class="mt-1 max-w-2xl text-sm text-gray-400">Manage the client-logo strip, written testimonials and customer videos shown on the public website.</p>
        </div>
        <a href="{{ route('super.website-stories.create') }}" class="inline-flex items-center justify-center rounded-xl bg-emerald-500 px-4 py-2.5 text-sm font-semibold text-gray-950 transition hover:bg-emerald-400">
            <span class="mr-2 text-lg">+</span> Add a client story
        </a>
    </div>

    <div class="mb-6 grid grid-cols-2 gap-3 xl:grid-cols-4">
        @foreach([
            ['label' => 'Total entries', 'value' => $stats['total'], 'tone' => 'text-white'],
            ['label' => 'Published', 'value' => $stats['published'], 'tone' => 'text-emerald-300'],
            ['label' => 'Client logos', 'value' => $stats['with_logos'], 'tone' => 'text-sky-300'],
            ['label' => 'Video stories', 'value' => $stats['with_videos'], 'tone' => 'text-violet-300'],
        ] as $stat)
            <div class="rounded-2xl border border-gray-700 bg-gray-800/80 p-4">
                <p class="text-xs uppercase tracking-wider text-gray-500">{{ $stat['label'] }}</p>
                <p class="mt-2 text-2xl font-bold {{ $stat['tone'] }}">{{ number_format($stat['value']) }}</p>
            </div>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-2xl border border-gray-700 bg-gray-800">
        <div class="flex items-center justify-between border-b border-gray-700 px-5 py-4">
            <div>
                <h3 class="font-semibold text-white">All client stories</h3>
                <p class="mt-1 text-xs text-gray-500">Lower sort numbers are shown first. Only published entries appear publicly.</p>
            </div>
            <span class="rounded-full bg-gray-700 px-3 py-1 text-xs text-gray-300">{{ $stories->total() }} entries</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-gray-800/80 text-xs uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Client</th>
                        <th class="px-5 py-3 font-medium">Story</th>
                        <th class="px-5 py-3 font-medium">Assets</th>
                        <th class="px-5 py-3 font-medium">Order</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 text-right font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/70">
                    @forelse($stories as $story)
                        <tr class="align-middle hover:bg-gray-700/20">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-11 w-16 items-center justify-center overflow-hidden rounded-lg border border-gray-700 bg-gray-900 px-2">
                                        @if($story->logo_url)
                                            <img src="{{ $story->logo_url }}" alt="{{ $story->company }} logo" class="max-h-8 max-w-full object-contain">
                                        @else
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-gray-500">{{ $story->company }}</span>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-white">{{ $story->company }}</p>
                                        <p class="mt-0.5 truncate text-xs text-gray-500">{{ $story->client_name }}{{ $story->role ? ' · ' . $story->role : '' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="max-w-sm px-5 py-4">
                                @if($story->quote)
                                    <p class="line-clamp-2 text-gray-300">“{{ $story->quote }}”</p>
                                @else
                                    <span class="text-gray-500">Logo / video entry</span>
                                @endif
                                @if($story->metric)
                                    <p class="mt-1 text-xs font-semibold text-emerald-300">{{ $story->metric }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @if($story->logo_path)<span class="rounded-full bg-sky-900/50 px-2 py-1 text-[11px] text-sky-300">Logo</span>@endif
                                    @if($story->video_embed_url)<span class="rounded-full bg-violet-900/50 px-2 py-1 text-[11px] text-violet-300">Video</span>@endif
                                    @if($story->quote)<span class="rounded-full bg-gray-700 px-2 py-1 text-[11px] text-gray-300">Quote</span>@endif
                                </div>
                            </td>
                            <td class="px-5 py-4 text-gray-300">{{ $story->sort_order }}</td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $story->is_published ? 'bg-emerald-900/60 text-emerald-300' : 'bg-gray-700 text-gray-400' }}">
                                    {{ $story->is_published ? 'Published' : 'Draft' }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-3 whitespace-nowrap">
                                    <a href="{{ route('super.website-stories.edit', $story) }}" class="text-xs font-semibold text-sky-300 hover:text-sky-200">Edit</a>
                                    <form method="POST" action="{{ route('super.website-stories.toggle', $story) }}">
                                        @csrf @method('PATCH')
                                        <button class="text-xs font-semibold {{ $story->is_published ? 'text-amber-300' : 'text-emerald-300' }}">
                                            {{ $story->is_published ? 'Unpublish' : 'Publish' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('super.website-stories.destroy', $story) }}" onsubmit="return confirm('Delete this client story?')">
                                        @csrf @method('DELETE')
                                        <button class="text-xs font-semibold text-red-400 hover:text-red-300">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-14 text-center">
                                <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-gray-700 text-2xl"><x-icon name="star" class="h-7 w-7" /></div>
                                <p class="font-semibold text-white">No client stories yet</p>
                                <p class="mt-1 text-sm text-gray-500">Add a client logo, a written quote, a video, or all three.</p>
                                <a href="{{ route('super.website-stories.create') }}" class="mt-4 inline-flex text-sm font-semibold text-emerald-300 hover:text-emerald-200">Add your first story →</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($stories->hasPages())
            <div class="border-t border-gray-700 px-5 py-4">{{ $stories->links() }}</div>
        @endif
    </div>
</x-super-admin-layout>
