<x-app-layout>
    <x-slot:title>{{ $task->exists ? 'Edit task' : 'New task' }}</x-slot:title>

    @include('modules.partials.header', [
        'title' => $task->exists ? 'Edit task' : 'New task',
        'subtitle' => 'Give it an owner and a deadline so it shows up in the Calendar.',
        'icon' => 'check-circle',
        'backUrl' => route('tasks.index'),
    ])

    <form method="POST" action="{{ $action }}" class="card max-w-3xl space-y-4 p-6">
        @csrf
        @if ($task->exists)@method('PUT')@endif
        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Title <span class="text-red-500">*</span></label>
            <input type="text" name="title" value="{{ old('title', $task->title) }}" required maxlength="200" class="input-field @error('title') border-red-500 @enderror" placeholder="e.g. Send quotation to Sharma Sweets">
            @error('title')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Description</label>
            <textarea name="description" rows="3" class="input-field" maxlength="5000" placeholder="What needs to happen, links, context…">{{ old('description', $task->description) }}</textarea>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Assigned to</label>
                <select name="assigned_to" class="input-field">
                    <option value="">Unassigned</option>
                    @foreach ($members as $member)
                        <option value="{{ $member->id }}" {{ (string) old('assigned_to', $task->assigned_to) === (string) $member->id ? 'selected' : '' }}>{{ $member->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Project</label>
                <select name="project_id" class="input-field">
                    <option value="">No project</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" {{ (string) old('project_id', $task->project_id) === (string) $project->id ? 'selected' : '' }}>{{ $project->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Status</label>
                <select name="status" class="input-field">
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" {{ old('status', $task->status) === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Priority</label>
                <select name="priority" class="input-field">
                    @foreach ($priorities as $value => $label)
                        <option value="{{ $value }}" {{ old('priority', $task->priority) === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Due date</label>
                <input type="date" name="due_date" value="{{ old('due_date', $task->due_date?->toDateString()) }}" class="input-field">
            </div>
            @if ($leads->isNotEmpty())
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Related lead <span class="text-xs font-normal text-gray-400">optional</span></label>
                    <select name="lead_id" class="input-field">
                        <option value="">None</option>
                        @foreach ($leads as $lead)
                            <option value="{{ $lead->id }}" {{ (string) old('lead_id', $task->lead_id ?? request('lead')) === (string) $lead->id ? 'selected' : '' }}>{{ $lead->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="btn-primary btn-sm">{{ $task->exists ? 'Save changes' : 'Add task' }}</button>
            <a href="{{ route('tasks.index') }}" class="text-sm text-gray-500 hover:text-gray-800">Cancel</a>
        </div>
    </form>
</x-app-layout>
