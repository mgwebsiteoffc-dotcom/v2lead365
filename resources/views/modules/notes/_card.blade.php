@php $open = old('note_id') == $note->id; @endphp
<div class="card p-4" x-data="{ editing: {{ $open ? 'true' : 'false' }}, noteId: {{ $note->id }} }">
    <div x-show="!editing">
        <div class="flex items-start justify-between gap-2">
            <h4 class="text-sm font-semibold text-gray-900">{{ $note->title }} @if ($note->pinned)<x-icon name="pin" class="-mt-0.5 inline h-3.5 w-3.5 text-amber-500" />@endif</h4>
            <div class="flex flex-shrink-0 items-center gap-2 text-xs">
                <button type="button" @click="editing = true" class="text-blue-600 hover:text-blue-800">Edit</button>
                <form method="POST" action="{{ route('notes.pin', $note) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="text-gray-400 hover:text-amber-600" title="{{ $note->pinned ? 'Unpin' : 'Pin' }}"><x-icon name="pin" class="h-3.5 w-3.5" /></button>
                </form>
                <form method="POST" action="{{ route('notes.destroy', $note) }}" onsubmit="return confirm('Delete this note?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-gray-400 hover:text-red-600" title="Delete"><x-icon name="trash" class="h-3.5 w-3.5" /></button>
                </form>
            </div>
        </div>
        <p class="mt-2 whitespace-pre-line text-sm text-gray-600">{{ $note->body }}</p>
        <p class="mt-3 flex flex-wrap items-center gap-x-2 text-xs text-gray-400">
            <span>{{ $note->user?->name ?? 'Team' }} · {{ $note->updated_at->diffForHumans() }}</span>
            @if ($note->lead_id)<span>·</span>@include('partials.lead-link', ['lead' => $note->lead, 'class' => 'text-xs'])@endif
        </p>
    </div>
    <form x-show="editing" x-cloak method="POST" action="{{ route('notes.update', $note) }}" class="space-y-2">
        @csrf @method('PUT')
        <input type="hidden" name="note_id" value="{{ $note->id }}">
        <input type="text" name="title" value="{{ $note->title }}" required maxlength="200" class="input-field py-2 text-sm">
        <textarea name="body" rows="5" class="input-field text-sm">{{ $note->body }}</textarea>
        <div class="flex gap-3 text-xs">
            <button type="submit" class="btn-primary btn-sm">Save</button>
            <button type="button" @click="editing = false" class="text-gray-500 hover:text-gray-800">Cancel</button>
        </div>
    </form>
</div>
