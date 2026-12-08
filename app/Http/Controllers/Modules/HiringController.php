<?php

namespace App\Http\Controllers\Modules;

use App\Models\Candidate;
use App\Models\JobPosting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HiringController extends ModuleController
{
    public function index(Request $request): View
    {
        $jobs = JobPosting::where('organization_id', $this->orgId())->withCount('candidates')->latest('id')->get();
        $jobId = (int) $request->get('job', 0);

        $candidates = Candidate::query()->where('organization_id', $this->orgId())->with('job')->when($jobId, fn ($q) => $q->where('job_posting_id', $jobId))->latest('id')->get()->groupBy('stage');

        return view('modules.hiring.index', [
            'jobs' => $jobs,
            'candidates' => $candidates,
            'stages' => Candidate::STAGES,
            'jobId' => $jobId,
            'types' => ['Full-time' => 'Full-time', 'Part-time' => 'Part-time', 'Internship' => 'Internship', 'Contract' => 'Contract'],
        ]);
    }

    public function storeJob(Request $request): RedirectResponse
    {
        JobPosting::create($this->jobData($request) + ['organization_id' => $this->orgId()]);

        return back()->with('success', 'Job posted.');
    }

    public function updateJob(Request $request, JobPosting $job): RedirectResponse
    {
        $this->guard($job);
        $job->update($this->jobData($request));

        return back()->with('success', 'Job updated.');
    }

    public function destroyJob(JobPosting $job): RedirectResponse
    {
        $this->guard($job);
        $job->candidates()->update(['job_posting_id' => null]);
        $job->delete();

        return back()->with('success', 'Job deleted.');
    }

    public function storeCandidate(Request $request): RedirectResponse
    {
        Candidate::create($this->candidateData($request) + ['organization_id' => $this->orgId(), 'stage' => 'applied']);

        return back()->with('success', 'Candidate added.');
    }

    public function stage(Request $request, Candidate $candidate): RedirectResponse
    {
        $this->guard($candidate);
        $stage = (string) $request->input('stage');
        abort_unless(array_key_exists($stage, Candidate::STAGES), 422);
        $candidate->update(['stage' => $stage]);

        return back()->with('success', 'Moved to ' . Candidate::STAGES[$stage] . '.');
    }

    public function updateCandidate(Request $request, Candidate $candidate): RedirectResponse
    {
        $this->guard($candidate);
        $candidate->update($this->candidateData($request));

        return back()->with('success', 'Candidate updated.');
    }

    public function destroyCandidate(Candidate $candidate): RedirectResponse
    {
        $this->guard($candidate);
        $candidate->delete();

        return back()->with('success', 'Candidate removed.');
    }

    protected function jobData(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'department' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
            'employment_type' => ['nullable', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', 'in:open,closed'],
        ]) + ['status' => 'open'];
    }

    protected function candidateData(Request $request): array
    {
        return $request->validate([
            'job_posting_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:24'],
            'expected_salary' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
