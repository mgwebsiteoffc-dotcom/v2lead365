<?php

namespace App\Http\Controllers\Modules;

use App\Models\Lead;
use App\Models\ServiceJob;
use App\Models\ServiceUpdate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends ModuleController
{
    public function index(Request $request): View
    {
        $query = ServiceJob::query()->where('organization_id', $this->orgId())->with(['assignee', 'lead']);

        if ($request->filled('lead')) {
            $query->where('lead_id', (int) $request->input('lead'));
        }

        $status = $request->get('status', $request->filled('lead') ? 'all' : 'open');
        if ($status === 'all') {
            // everything for this lead
        } elseif ($status === 'open') {
            $query->whereIn('status', ServiceJob::OPEN);
        } elseif (isset(ServiceJob::STATUSES[$status])) {
            $query->where('status', $status);
        }

        if ($request->get('assignee') === 'me') {
            $query->where('assigned_to', $request->user()->id);
        } elseif ($request->get('assignee') === 'unassigned') {
            $query->whereNull('assigned_to');
        } elseif ((int) $request->get('assignee') > 0) {
            $query->where('assigned_to', (int) $request->get('assignee'));
        }

        if (isset(ServiceJob::TYPES[(string) $request->get('type')])) {
            $query->where('type', $request->get('type'));
        }

        $search = trim((string) $request->get('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%");
            });
        }

        $jobs = $query->orderByRaw('scheduled_at IS NULL, scheduled_at ASC')->orderByDesc('id')->paginate(50)->withQueryString();

        $counts = ServiceJob::query()->where('organization_id', $this->orgId())
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('modules.service.index', [
            'jobs' => $jobs,
            'members' => $this->members(),
            'status' => $status,
            'statuses' => ServiceJob::STATUSES,
            'types' => ServiceJob::TYPES,
            'priorities' => ServiceJob::PRIORITIES,
            'counts' => $counts,
            'openCount' => (int) ServiceJob::where('organization_id', $this->orgId())->whereIn('status', ServiceJob::OPEN)->count(),
        ]);
    }

    public function create(): View
    {
        return view('modules.service.form', [
            'job' => new ServiceJob(['status' => 'requested', 'type' => 'repair', 'priority' => 'medium']),
            'members' => $this->members(),
            'leads' => $this->leadOptions(),
            'statuses' => ServiceJob::STATUSES,
            'types' => ServiceJob::TYPES,
            'priorities' => ServiceJob::PRIORITIES,
            'action' => route('service.store'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['organization_id'] = $this->orgId();
        $data['created_by'] = $request->user()?->id;
        $data['number'] = $this->nextNumber();
        $data['completed_at'] = $data['status'] === 'completed' ? now() : null;

        $this->fillCustomerFromLead($data);

        /** @var ServiceJob $job */
        $job = ServiceJob::create($data);
        $this->log($job, null, $job->status, 'Job created.');

        return redirect()->route('service.show', $job)->with('success', "Service job {$job->number} added.");
    }

    public function show(ServiceJob $job): View
    {
        $this->guard($job);

        return view('modules.service.show', [
            'job' => $job->load(['updates.user', 'assignee', 'lead']),
            'members' => $this->members(),
            'statuses' => ServiceJob::STATUSES,
            'types' => ServiceJob::TYPES,
            'priorities' => ServiceJob::PRIORITIES,
        ]);
    }

    public function edit(ServiceJob $job): View
    {
        $this->guard($job);

        return view('modules.service.form', [
            'job' => $job,
            'members' => $this->members(),
            'leads' => $this->leadOptions(),
            'statuses' => ServiceJob::STATUSES,
            'types' => ServiceJob::TYPES,
            'priorities' => ServiceJob::PRIORITIES,
            'action' => route('service.update', $job),
        ]);
    }

    public function update(Request $request, ServiceJob $job): RedirectResponse
    {
        $this->guard($job);

        $data = $this->validated($request);
        $this->fillCustomerFromLead($data);
        $data['completed_at'] = $data['status'] === 'completed' ? ($job->completed_at ?? now()) : null;

        $previous = $job->status;
        $job->update($data);

        if ($previous !== $job->status) {
            $this->log($job, $previous, $job->status, 'Status changed.');
        }

        return redirect()->route('service.show', $job)->with('success', 'Service job updated.');
    }

    /** Move a job to a new status from the job page and record it on the timeline. */
    public function status(Request $request, ServiceJob $job): RedirectResponse
    {
        $this->guard($job);

        $data = $request->validate([
            'status' => ['required', 'string', 'in:' . implode(',', array_keys(ServiceJob::STATUSES))],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $previous = $job->status;
        $job->update([
            'status' => $data['status'],
            'completed_at' => $data['status'] === 'completed' ? now() : null,
        ]);
        $this->log($job, $previous, $data['status'], $data['note'] ?: null);

        return back()->with('success', 'Job marked as ' . strtolower(ServiceJob::STATUSES[$data['status']]) . '.');
    }

    /** Add a note to the job timeline without changing the status. */
    public function note(Request $request, ServiceJob $job): RedirectResponse
    {
        $this->guard($job);

        $data = $request->validate(['note' => ['required', 'string', 'max:2000']]);

        $this->log($job, $job->status, $job->status, $data['note']);

        return back()->with('success', 'Note added to the job.');
    }

    /** Assign the job to a teammate from the job page. */
    public function assign(Request $request, ServiceJob $job): RedirectResponse
    {
        $this->guard($job);

        $data = $request->validate(['assigned_to' => ['nullable', 'integer']]);

        $member = $data['assigned_to'] ? $this->members()->firstWhere('id', (int) $data['assigned_to']) : null;

        $job->update(['assigned_to' => $member?->id]);

        return back()->with('success', $member ? "Assigned to {$member->name}." : 'Job unassigned.');
    }

    public function destroy(ServiceJob $job): RedirectResponse
    {
        $this->guard($job);

        $job->updates()->delete();
        $job->delete();

        return redirect()->route('service.index')->with('success', "Service job {$job->number} deleted.");
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'customer_name' => ['required', 'string', 'max:160'],
            'customer_phone' => ['nullable', 'string', 'max:24'],
            'address' => ['nullable', 'string', 'max:255'],
            'lead_id' => ['nullable', 'integer'],
            'assigned_to' => ['nullable', 'integer'],
            'type' => ['required', 'string', 'in:' . implode(',', array_keys(ServiceJob::TYPES))],
            'priority' => ['required', 'string', 'in:' . implode(',', array_keys(ServiceJob::PRIORITIES))],
            'status' => ['required', 'string', 'in:' . implode(',', array_keys(ServiceJob::STATUSES))],
            'description' => ['nullable', 'string', 'max:5000'],
            'scheduled_at' => ['nullable', 'date'],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ]);
    }

    /** SR-0001 — next number for this workspace. */
    protected function nextNumber(): string
    {
        $latest = ServiceJob::where('organization_id', $this->orgId())->latest('id')->first();
        $last = $latest ? (int) preg_replace('/\D+/', '', (string) $latest->number) : 0;

        return 'SR-' . str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
    }

    /** When a lead is chosen, copy its name/phone if the fields were left empty. */
    protected function fillCustomerFromLead(array &$data): void
    {
        // No lead chosen but the typed phone belongs to a lead → link it so the job shows on the lead page.
        if (empty($data['lead_id']) && ! empty($data['customer_phone'])) {
            $digits = substr(preg_replace('/\D+/', '', (string) $data['customer_phone']), -10);
            $data['lead_id'] = strlen($digits) >= 8
                ? Lead::where('organization_id', $this->orgId())->where('phone', 'like', '%' . $digits)->orderByDesc('id')->value('id')
                : null;
        }

        if (empty($data['lead_id'])) {
            return;
        }

        $lead = Lead::where('organization_id', $this->orgId())->find($data['lead_id']);
        abort_unless($lead, 404);

        if (empty($data['customer_name'])) {
            $data['customer_name'] = $lead->name;
        }
        if (empty($data['customer_phone'])) {
            $data['customer_phone'] = $lead->phone;
        }
    }

    protected function log(ServiceJob $job, ?string $from, ?string $to, ?string $note): void
    {
        ServiceUpdate::create([
            'organization_id' => $job->organization_id,
            'service_job_id' => $job->id,
            'user_id' => auth()->id(),
            'status_from' => $from,
            'status_to' => $to,
            'note' => $note,
        ]);
    }

    protected function leadOptions()
    {
        return Lead::where('organization_id', $this->orgId())->latest('id')->limit(200)->get(['id', 'name', 'phone']);
    }
}
