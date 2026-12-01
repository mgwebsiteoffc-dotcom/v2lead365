@extends('layouts.app')
@section('title', $announcement ? 'Edit Announcement' : 'Create Announcement')
@section('page-title', $announcement ? 'Edit Announcement' : 'Create Announcement')

@section('content')
<div class="max-w-2xl">
    <div class="bg-white rounded-lg shadow p-6">
        <form method="POST" action="{{ $announcement ? route('admin.announcements.update', $announcement) : route('admin.announcements.store') }}" class="space-y-5">
            @csrf
            @if($announcement) @method('PUT') @endif

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Title (optional)</label>
                <input type="text" name="title" value="{{ old('title', $announcement->title ?? '') }}"
                       class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Message</label>
                <textarea name="message" rows="3" required
                          class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">{{ old('message', $announcement->message ?? '') }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Level</label>
                    <select name="level" class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                        @foreach(['info' => 'Info (blue)', 'warning' => 'Warning (amber)', 'critical' => 'Critical (red)'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('level', $announcement->level ?? 'info') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Starts (optional)</label>
                    <input type="datetime-local" name="starts_at"
                           value="{{ old('starts_at', optional($announcement)->starts_at?->format('Y-m-d\TH:i')) }}"
                           class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Ends (optional)</label>
                    <input type="datetime-local" name="ends_at"
                           value="{{ old('ends_at', optional($announcement)->ends_at?->format('Y-m-d\TH:i')) }}"
                           class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                </div>
            </div>

            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $announcement->is_active ?? true))
                       class="rounded border-gray-300">
                Active
            </label>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-md text-sm hover:bg-emerald-700">
                    {{ $announcement ? 'Update' : 'Create' }} Announcement
                </button>
                <a href="{{ route('admin.announcements.index') }}" class="px-4 py-2 border border-gray-300 rounded-md text-sm hover:bg-gray-50">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
