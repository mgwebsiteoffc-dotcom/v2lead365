<x-app-layout>
    <x-slot:title>Tasks</x-slot:title>

    @include('modules.partials.header', [
        'title' => 'Tasks',
        'subtitle' => 'Everything the team has to do — filter by status, assignee or project.',
        'icon' => 'check-circle',
        'actionUrl' => route('tasks.create'),
        'actionLabel' => 'New task',
    ])

    <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
        @if(request('lead'))<input type="hidden" name="lead" value="{{ request('lead') }}">@endif
        <select name="status" class="input-field w-auto py-1.5 text-sm">
            @foreach (['open' => 'Open', 'todo' => 'To do', 'in_progress' => 'In progress', 'done' => 'Done', 'overdue' => 'Overdue', 'all' => 'All'] as $value => $label)
                <option value="{{ $value }}" {{ $status === $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        <select name="assignee" class="input-field w-auto py-1.5 text-sm">
            <option value="">Anyone</option>
            <option value="me" {{ request('assignee') === 'me' ? 'selected' : '' }}>Assigned to me</option>
            <option value="unassigned" {{ request('assignee') === 'unassigned' ? 'selected' : '' }}>Unassigned</option>
            @foreach ($members as $member)
                <option value="{{ $member->id }}" {{ (string) request('assignee') === (string) $member->id ? 'selected' : '' }}>{{ $member->name }}</option>
            @endforeach
        </select>
        <select name="project" class="input-field w-auto py-1.5 text-sm">
            <option value="">All projects</option>
            @foreach ($projects as $project)
                <option value="{{ $project->id }}" {{ (string) request('project') === (string) $project->id ? 'selected' : '' }}>{{ $project->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-secondary btn-sm">Apply</button>
        <a href="{{ route('tasks.index') }}" class="text-sm text-gray-500 hover:text-gray-800">Clear</a>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-gray-100 text-left text-xs uppercase tracking-wide text-gray-500">
                    <tr><th class="px-4 py-3 font-medium">Task</th><th class="px-4 py-3 font-medium">Project</th><th class="px-4 py-3 font-medium">Assigned</th><th class="px-4 py-3 font-medium">Due</th><th class="px-4 py-3 font-medium">Priority</th><th class="px-4 py-3 font-medium">Status</th><th class="px-4 py-3 text-right font-medium">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($tasks as $task)
                        @php $overdue = $task->status !== 'done' && $task->due_date && $task->due_date->isPast(); @endphp
                        <tr class="hover:bg-gray-50/60">
                            <td class="px-4 py-3">
                                <a href="{{ route('tasks.edit', $task) }}" class="font-medium text-gray-800 hover:text-blue-700">{{ $task->title }}</a>
                                @if ($task->description)<p class="mt-0.5 line-clamp-1 text-xs text-gray-500">{{ $task->description }}</p>@endif
                                @if ($task->lead_id)<p class="mt-0.5 text-xs">@include('partials.lead-link', ['lead' => $task->lead])</p>@endif
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600">{{ $task->project?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-gray-600">{{ $task->assignee?->name ?? 'Unassigned' }}</td>
                            <td class="px-4 py-3 text-xs {{ $overdue ? 'font-semibold text-red-600' : 'text-gray-600' }}">
                                {{ $task->due_date?->format('d M Y') ?? '—' }}@if ($overdue) · overdue @endif
                            </td>
                            <td class="px-4 py-3"><span class="badge {{ ['high' => 'badge-red', 'medium' => 'badge-orange', 'low' => 'badge-gray'][$task->priority] ?? 'badge-gray' }}">{{ $priorities[$task->priority] ?? $task->priority }}</span></td>
                            <td class="px-4 py-3"><span class="badge {{ $task->status === 'done' ? 'badge-green' : ($task->status === 'in_progress' ? 'badge-blue' : 'badge-gray') }}">{{ $statuses[$task->status] ?? $task->status }}</span></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-3 text-xs">
                                    <form method="POST" action="{{ route('tasks.toggle', $task) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="{{ $task->status === 'done' ? 'text-gray-500 hover:text-gray-800' : 'text-emerald-600 hover:text-emerald-700' }}">{{ $task->status === 'done' ? 'Reopen' : 'Mark done' }}</button>
                                    </form>
                                    <a href="{{ route('tasks.edit', $task) }}" class="text-blue-600 hover:text-blue-800">Edit</a>
                                    <form method="POST" action="{{ route('tasks.destroy', $task) }}" onsubmit="return confirm('Delete this task?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-500 hover:text-red-700">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-12 text-center text-sm text-gray-500">No tasks here. <a href="{{ route('tasks.create') }}" class="font-medium text-blue-600 hover:underline">Add the first one</a>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($tasks->hasPages())<div class="border-t border-gray-100 px-4 py-3">{{ $tasks->links() }}</div>@endif
    </div>
</x-app-layout>
