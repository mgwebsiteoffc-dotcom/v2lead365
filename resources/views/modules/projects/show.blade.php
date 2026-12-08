<x-app-layout>
    <x-slot:title>{{ $project->name }}</x-slot:title>

    @include('modules.partials.header', [
        'title' => $project->name,
        'subtitle' => ($project->client_name ? $project->client_name . ' · ' : '') . ($projectStatuses[$project->status] ?? $project->status) . ($project->end_date ? ' · ends ' . $project->end_date->format('d M Y') : ''),
        'icon' => 'layers',
        'backUrl' => route('projects.index'),
        'actionUrl' => route('projects.edit', $project),
        'actionLabel' => 'Edit project',
        'actionIcon' => 'settings',
    ])

    @php $progress = $project->progressPercent(); @endphp
    <div class="card mb-6 p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0 flex-1">
                <div class="mb-1 flex justify-between text-xs text-gray-500"><span>{{ $project->tasks->where('status', 'done')->count() }} of {{ $project->tasks->count() }} tasks done</span><span class="font-semibold text-gray-700">{{ $progress }}%</span></div>
                <div class="h-2 w-full max-w-xl overflow-hidden rounded-full bg-gray-100"><div class="h-2 rounded-full bg-blue-600" style="width: {{ $progress }}%"></div></div>
            </div>
            <form method="POST" action="{{ route('projects.destroy', $project) }}" onsubmit="return confirm('Delete this project and all its tasks?')">
                @csrf @method('DELETE')
                <button type="submit" class="text-xs font-medium text-red-500 hover:text-red-700">Delete project</button>
            </form>
        </div>
        @if ($project->description)<p class="mt-4 whitespace-pre-line text-sm text-gray-600">{{ $project->description }}</p>@endif
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-3 lg:col-span-2">
            @foreach ($project->tasks as $task)
                <div class="card flex items-center justify-between gap-3 p-4">
                    <div class="flex min-w-0 items-start gap-3">
                        <form method="POST" action="{{ route('tasks.toggle', $task) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="mt-0.5 flex h-5 w-5 items-center justify-center rounded-md border {{ $task->status === 'done' ? 'border-emerald-500 bg-emerald-500 text-white' : 'border-gray-300 text-transparent hover:border-blue-400' }}" title="{{ $task->status === 'done' ? 'Reopen' : 'Mark done' }}">
                                <x-icon name="check" class="h-3 w-3" />
                            </button>
                        </form>
                        <div class="min-w-0">
                            <a href="{{ route('tasks.edit', $task) }}" class="block truncate text-sm font-medium text-gray-800 hover:text-blue-700 {{ $task->status === 'done' ? 'line-through text-gray-400' : '' }}">{{ $task->title }}</a>
                            <p class="text-xs text-gray-500">{{ $task->assignee?->name ?? 'Unassigned' }}@if ($task->due_date) · due {{ $task->due_date->format('d M Y') }}@endif · {{ $statuses[$task->status] ?? $task->status }}</p>
                        </div>
                    </div>
                    <span class="badge {{ $task->priority === 'high' ? 'badge-red' : ($task->priority === 'medium' ? 'badge-orange' : 'badge-gray') }}">{{ $priorities[$task->priority] ?? $task->priority }}</span>
                </div>
            @endforeach
            @if ($project->tasks->isEmpty())
                <div class="card p-8 text-center text-sm text-gray-500">No tasks yet — add the first one on the right.</div>
            @endif
        </div>

        <form method="POST" action="{{ route('tasks.store') }}" class="card h-fit space-y-3 p-5">
            @csrf
            <input type="hidden" name="project_id" value="{{ $project->id }}">
            <input type="hidden" name="status" value="todo">
            <h3 class="font-semibold text-gray-800">Add a task</h3>
            <input type="text" name="title" required maxlength="200" class="input-field py-2 text-sm" placeholder="Task title">
            <div class="grid grid-cols-2 gap-2">
                <select name="assigned_to" class="input-field py-2 text-sm">
                    <option value="">Unassigned</option>
                    @foreach ($members as $member)<option value="{{ $member->id }}">{{ $member->name }}</option>@endforeach
                </select>
                <select name="priority" class="input-field py-2 text-sm">
                    @foreach ($priorities as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select>
            </div>
            <input type="date" name="due_date" class="input-field py-2 text-sm">
            <button type="submit" class="btn-primary btn-sm w-full">Add task</button>
        </form>
    </div>
</x-app-layout>
