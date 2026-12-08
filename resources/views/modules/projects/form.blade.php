<x-app-layout>
    <x-slot:title>{{ $project->exists ? 'Edit project' : 'New project' }}</x-slot:title>

    @include('modules.partials.header', [
        'title' => $project->exists ? 'Edit project' : 'New project',
        'subtitle' => 'A project is a container for tasks — client work, an internal build, anything with a deadline.',
        'icon' => 'layers',
        'backUrl' => route('projects.index'),
    ])

    <form method="POST" action="{{ $project->exists ? route('projects.update', $project) : route('projects.store') }}" class="card max-w-3xl space-y-4 p-6">
        @csrf
        @if ($project->exists)@method('PUT')@endif
        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Project name <span class="text-red-500">*</span></label>
            <input type="text" name="name" value="{{ old('name', $project->name) }}" required maxlength="160" class="input-field" placeholder="e.g. Website redesign — Acme Realty">
            @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Client</label>
                <input type="text" name="client_name" value="{{ old('client_name', $project->client_name) }}" maxlength="160" class="input-field" placeholder="Optional">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Status</label>
                <select name="status" class="input-field">
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" {{ old('status', $project->status) === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Start</label>
                    <input type="date" name="start_date" value="{{ old('start_date', $project->start_date?->toDateString()) }}" class="input-field px-3">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">End</label>
                    <input type="date" name="end_date" value="{{ old('end_date', $project->end_date?->toDateString()) }}" class="input-field px-3">
                </div>
            </div>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Description</label>
            <textarea name="description" rows="4" class="input-field" maxlength="5000" placeholder="Goals, scope, links…">{{ old('description', $project->description) }}</textarea>
        </div>
        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="btn-primary btn-sm">{{ $project->exists ? 'Save changes' : 'Create project' }}</button>
            <a href="{{ route('projects.index') }}" class="text-sm text-gray-500 hover:text-gray-800">Cancel</a>
        </div>
    </form>
</x-app-layout>
