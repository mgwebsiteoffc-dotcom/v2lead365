<x-app-layout>
    <x-slot:title>Projects</x-slot:title>

    @include('modules.partials.header', [
        'title' => 'Projects',
        'subtitle' => 'Group tasks per client or internal project and watch the progress bar move.',
        'icon' => 'layers',
        'actionUrl' => route('projects.create'),
        'actionLabel' => 'New project',
    ])

    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <select name="status" class="input-field w-auto py-1.5 text-sm" onchange="this.form.submit()">
            <option value="">All statuses</option>
            @foreach ($statuses as $value => $label)
                <option value="{{ $value }}" {{ request('status') === $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    </form>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($projects as $project)
            @php $progress = $project->progressPercent(); @endphp
            <div class="card p-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <a href="{{ route('projects.show', $project) }}" class="block truncate font-semibold text-gray-900 hover:text-blue-700">{{ $project->name }}</a>
                        <p class="mt-0.5 text-xs text-gray-500">{{ $project->client_name ?: 'Internal project' }}@if ($project->end_date) · due {{ $project->end_date->format('d M Y') }}@endif</p>
                    </div>
                    <span class="badge {{ ['active' => 'badge-blue', 'planning' => 'badge-gray', 'on_hold' => 'badge-orange', 'completed' => 'badge-green'][$project->status] ?? 'badge-gray' }}">{{ $statuses[$project->status] ?? $project->status }}</span>
                </div>
                @if ($project->description)<p class="mt-3 line-clamp-2 text-sm text-gray-600">{{ $project->description }}</p>@endif
                <div class="mt-4">
                    <div class="mb-1 flex justify-between text-xs text-gray-500"><span>{{ $project->done_count }} / {{ $project->tasks_count }} tasks done</span><span class="font-semibold text-gray-700">{{ $progress }}%</span></div>
                    <div class="h-2 w-full overflow-hidden rounded-full bg-gray-100"><div class="h-2 rounded-full bg-blue-600 transition-all" style="width: {{ $progress }}%"></div></div>
                </div>
                <div class="mt-4 flex gap-4 text-xs">
                    <a href="{{ route('projects.show', $project) }}" class="font-medium text-blue-600 hover:text-blue-800">Open</a>
                    <a href="{{ route('projects.edit', $project) }}" class="text-gray-500 hover:text-gray-800">Edit</a>
                </div>
            </div>
        @empty
            <div class="card p-10 text-center text-sm text-gray-500 md:col-span-2 xl:col-span-3">No projects yet. <a href="{{ route('projects.create') }}" class="font-medium text-blue-600 hover:underline">Create one</a> and add tasks to it.</div>
        @endforelse
    </div>
    @if ($projects->hasPages())<div class="mt-6">{{ $projects->links() }}</div>@endif
</x-app-layout>
