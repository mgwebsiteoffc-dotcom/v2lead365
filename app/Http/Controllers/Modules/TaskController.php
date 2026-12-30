<?php

namespace App\Http\Controllers\Modules;

use App\Models\Lead;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaskController extends ModuleController
{
    public function index(Request $request): View
    {
        $query = Task::query()->where('organization_id', $this->orgId())->with(['assignee', 'project', 'lead:id,name,phone']);

        if ($request->filled('lead')) {
            $query->where('lead_id', (int) $request->input('lead'));
        }

        $status = $request->get('status', $request->filled('lead') ? 'all' : 'open');
        if ($status === 'all') {
            // Linked-from-lead view: show everything for this lead, done or not.
        } elseif ($status === 'open') {
            $query->where('status', '!=', 'done');
        } elseif (in_array($status, ['todo', 'in_progress', 'done'], true)) {
            $query->where('status', $status);
        } elseif ($status === 'overdue') {
            $query->where('status', '!=', 'done')->whereDate('due_date', '<', today());
        }

        if ($request->get('assignee') === 'me') {
            $query->where('assigned_to', $request->user()->id);
        } elseif ($request->get('assignee') === 'unassigned') {
            $query->whereNull('assigned_to');
        } elseif ((int) $request->get('assignee') > 0) {
            $query->where('assigned_to', (int) $request->get('assignee'));
        }

        if ((int) $request->get('project') > 0) {
            $query->where('project_id', (int) $request->get('project'));
        }

        $tasks = $query->orderByRaw('due_date IS NULL, due_date ASC')->orderByDesc('id')->paginate(50)->withQueryString();

        return view('modules.tasks.index', [
            'tasks' => $tasks,
            'members' => $this->members(),
            'projects' => Project::where('organization_id', $this->orgId())->orderBy('name')->get(['id', 'name']),
            'status' => $status,
            'statuses' => Task::STATUSES,
            'priorities' => Task::PRIORITIES,
        ]);
    }

    public function create(): View
    {
        return view('modules.tasks.form', [
            'task' => new Task(['status' => 'todo', 'priority' => 'medium']),
            'members' => $this->members(),
            'projects' => Project::where('organization_id', $this->orgId())->orderBy('name')->get(['id', 'name']),
            'leads' => $this->leadOptions(),
            'statuses' => Task::STATUSES,
            'priorities' => Task::PRIORITIES,
            'action' => route('tasks.store'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['organization_id'] = $this->orgId();
        $data['created_by'] = $request->user()?->id;
        $data['completed_at'] = ($data['status'] ?? '') === 'done' ? now() : null;

        Task::create($data);

        return redirect()->route('tasks.index')->with('success', 'Task added.');
    }

    public function edit(Task $task): View
    {
        $this->guard($task);

        return view('modules.tasks.form', [
            'task' => $task,
            'members' => $this->members(),
            'projects' => Project::where('organization_id', $this->orgId())->orderBy('name')->get(['id', 'name']),
            'leads' => $this->leadOptions(),
            'statuses' => Task::STATUSES,
            'priorities' => Task::PRIORITIES,
            'action' => route('tasks.update', $task),
        ]);
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        $this->guard($task);

        $data = $this->validated($request);
        $data['completed_at'] = ($data['status'] ?? '') === 'done' ? ($task->completed_at ?? now()) : null;
        $task->update($data);

        return redirect()->route('tasks.index')->with('success', 'Task updated.');
    }

    public function toggle(Task $task): RedirectResponse
    {
        $this->guard($task);

        $done = $task->status === 'done';
        $task->update(['status' => $done ? 'todo' : 'done', 'completed_at' => $done ? null : now()]);

        return back()->with('success', $done ? 'Task reopened.' : 'Task completed.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        $this->guard($task);
        $task->delete();

        return back()->with('success', 'Task deleted.');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', 'in:todo,in_progress,done'],
            'priority' => ['required', 'in:low,medium,high'],
            'due_date' => ['nullable', 'date'],
            'assigned_to' => ['nullable', 'integer'],
            'project_id' => ['nullable', 'integer'],
            'lead_id' => ['nullable', 'integer', Rule::exists('leads', 'id')->where('organization_id', $this->orgId())],
        ]);
    }

    private function leadOptions()
    {
        return Lead::where('organization_id', $this->orgId())->latest('id')->limit(200)->get(['id', 'name']);
    }
}
