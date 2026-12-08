<?php

namespace App\Http\Controllers\Modules;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends ModuleController
{
    public const STATUSES = ['planning' => 'Planning', 'active' => 'Active', 'on_hold' => 'On hold', 'completed' => 'Completed'];

    public function index(Request $request): View
    {
        $query = Project::query()->where('organization_id', $this->orgId())->withCount(['tasks as tasks_count', 'tasks as done_count' => fn ($q) => $q->where('status', 'done')]);
        if (in_array($request->get('status'), array_keys(self::STATUSES), true)) {
            $query->where('status', $request->get('status'));
        }

        return view('modules.projects.index', [
            'projects' => $query->latest('id')->paginate(24)->withQueryString(),
            'statuses' => self::STATUSES,
        ]);
    }

    public function create(): View
    {
        return $this->form(new Project(['status' => 'active']));
    }

    public function store(Request $request): RedirectResponse
    {
        Project::create($this->validated($request) + ['organization_id' => $this->orgId(), 'created_by' => $request->user()?->id]);

        return redirect()->route('projects.index')->with('success', 'Project created.');
    }

    public function show(Project $project): View
    {
        $this->guard($project);

        return view('modules.projects.show', [
            'project' => $project->load(['tasks.assignee']),
            'members' => $this->members(),
            'statuses' => Task::STATUSES,
            'priorities' => Task::PRIORITIES,
            'projectStatuses' => self::STATUSES,
        ]);
    }

    public function edit(Project $project): View
    {
        $this->guard($project);

        return $this->form($project);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $this->guard($project);
        $project->update($this->validated($request));

        return redirect()->route('projects.show', $project)->with('success', 'Project updated.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $this->guard($project);
        $project->tasks()->delete();
        $project->delete();

        return redirect()->route('projects.index')->with('success', 'Project deleted.');
    }

    protected function form(Project $project): View
    {
        return view('modules.projects.form', ['project' => $project, 'statuses' => self::STATUSES]);
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'client_name' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', 'in:planning,active,on_hold,completed'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);
    }
}
