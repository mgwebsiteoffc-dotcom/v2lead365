@extends('layouts.app')
@section('title', 'Announcements')
@section('page-title', 'Announcements')

@section('content')
<div class="space-y-6">
    <div class="flex justify-between items-center">
        <p class="text-sm text-gray-500">Shown as a dismissible bar to every logged-in client while active.</p>
        <a href="{{ route('admin.announcements.create') }}" class="px-4 py-2 bg-emerald-600 text-white rounded-md text-sm hover:bg-emerald-700">
            <i class="fas fa-plus mr-1"></i> Create Announcement
        </a>
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Message</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Level</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Window</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Active</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse($announcements as $announcement)
                    <tr>
                        <td class="px-6 py-3 text-sm max-w-md">
                            @if($announcement->title)
                                <p class="font-medium text-gray-900">{{ $announcement->title }}</p>
                            @endif
                            <p class="text-gray-500 truncate">{{ $announcement->message }}</p>
                        </td>
                        <td class="px-6 py-3 text-center">
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium
                                {{ $announcement->level === 'critical' ? 'bg-red-100 text-red-700' : ($announcement->level === 'warning' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700') }}">
                                {{ ucfirst($announcement->level) }}
                            </span>
                        </td>
                        <td class="px-6 py-3 text-xs text-gray-500">
                            {{ $announcement->starts_at?->format('M d, Y') ?? 'Always' }}
                            &rarr;
                            {{ $announcement->ends_at?->format('M d, Y') ?? 'No end' }}
                        </td>
                        <td class="px-6 py-3 text-center">
                            <form method="POST" action="{{ route('admin.announcements.toggle', $announcement) }}">
                                @csrf
                                <button type="submit" class="h-3 w-3 rounded-full inline-block {{ $announcement->is_active ? 'bg-green-500' : 'bg-gray-300' }}" title="Toggle active"></button>
                            </form>
                        </td>
                        <td class="px-6 py-3 text-right space-x-2">
                            <a href="{{ route('admin.announcements.edit', $announcement) }}" class="text-gray-400 hover:text-blue-600 p-1"><i class="fas fa-edit"></i></a>
                            <form method="POST" action="{{ route('admin.announcements.destroy', $announcement) }}" class="inline" onsubmit="return confirm('Delete this announcement?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-gray-400 hover:text-red-600 p-1"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-8 text-center text-gray-400">No announcements yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
