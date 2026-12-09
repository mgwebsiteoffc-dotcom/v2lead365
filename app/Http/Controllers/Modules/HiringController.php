<?php

namespace App\Http\Controllers\Modules;

use App\Models\Candidate;
use App\Models\JobPosting;
use App\Services\AiCreativeService;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Hiring: open roles with a job description and a public apply link, then a simple candidate pipeline. */
class HiringController extends ModuleController
{
    public function __construct(private readonly AiCreativeService $ai = new AiCreativeService(), private readonly WalletService $wallet = new WalletService())
    {
    }

    public function index(Request $request, ?JobPosting $editingJob = null): View
    {
        $orgId = $this->orgId();
        $jobs = JobPosting::query()
            ->where('organization_id', $orgId)
            ->withCount(['candidates', 'candidates as hired_count' => fn ($q) => $q->where('stage', 'hired')])
            ->latest('id')
            ->get();

        $jobId = (int) $request->get('job', 0);
        $candidates = Candidate::query()
            ->where('organization_id', $orgId)
            ->with('job')
            ->when($jobId, fn ($q) => $q->where('job_posting_id', $jobId))
            ->latest('id')
            ->get();

        $byStage = [];
        foreach (Candidate::STAGES as $stage => $label) {
            $byStage[$stage] = $candidates->where('stage', $stage)->values();
        }

        return view('modules.hiring.index', [
            'jobs' => $jobs,
            'candidates' => $byStage,
            'totalCandidates' => $candidates->count(),
            'stages' => Candidate::STAGES,
            'jobId' => $jobId,
            'editingJob' => $editingJob,
            'types' => ['Full-time' => 'Full-time', 'Part-time' => 'Part-time', 'Internship' => 'Internship', 'Contract' => 'Contract'],
            'aiAvailable' => $this->ai->isAvailable($this->organization()),
        ]);
    }

    public function editJob(JobPosting $job): View
    {
        $this->guard($job);

        return $this->index(request(), $job);
    }

    public function storeJob(Request $request): RedirectResponse
    {
        JobPosting::create($this->jobData($request) + ['organization_id' => $this->orgId(), 'status' => 'open', 'openings' => 1]);

        return back()->with('success', 'Role opened. Share its apply link or add the first candidate.');
    }

    public function updateJob(Request $request, JobPosting $job): RedirectResponse
    {
        $this->guard($job);
        $job->update($this->jobData($request));

        return back()->with('success', 'Role updated.');
    }

    public function destroyJob(JobPosting $job): RedirectResponse
    {
        $this->guard($job);
        $job->candidates()->update(['job_posting_id' => null]);
        $job->delete();

        return back()->with('success', 'Role deleted. Candidates stay in the pipeline.');
    }

    /** Write the job description with AI (JSON, called from the role form). */
    public function aiJobDescription(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'department' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
            'employment_type' => ['nullable', 'string', 'max:40'],
            'salary_min' => ['nullable', 'integer', 'min:0'],
            'salary_max' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $organization = $this->organization();
        $salary = '';
        if (!empty($data['salary_min']) || !empty($data['salary_max'])) {
            $salary = '₹' . number_format((int) ($data['salary_min'] ?? 0)) . ' to ₹' . number_format((int) ($data['salary_max'] ?? 0)) . ' per month';
        }

        $result = $this->ai->generateJobDescription([
            'title' => $data['title'],
            'department' => $data['department'] ?? '',
            'location' => $data['location'] ?? '',
            'employment_type' => $data['employment_type'] ?? '',
            'salary' => $salary,
            'company' => (string) $organization?->name,
            'notes' => $data['notes'] ?? '',
        ], $organization);

        if (!$result['success']) {
            return response()->json(['success' => false, 'error' => $result['error']], 422);
        }

        $cost = $this->ai->estimateCopyCost((int) $result['prompt_tokens'], (int) $result['completion_tokens']);
        $warning = null;
        if ($cost > 0) {
            if (!$organization || !$this->wallet->hasSufficientBalance($organization, $cost)) {
                $warning = 'Written, but your wallet could not cover ₹' . number_format($cost, 2) . '. Recharge in Wallet to keep using AI writing.';
            } else {
                $this->wallet->charge($organization, $cost, 'ai_creative', null, 'AI job description — ' . Str::limit($data['title'], 60));
            }
        }

        return response()->json(['success' => true, 'description' => $result['description'], 'cost' => $cost, 'warning' => $warning]);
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

    public function editCandidate(Candidate $candidate): View
    {
        $this->guard($candidate);

        return $this->index(request())->with('editingCandidateId', $candidate->id);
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
            'salary_min' => ['nullable', 'integer', 'min:0'],
            'salary_max' => ['nullable', 'integer', 'min:0', 'gte:salary_min'],
            'openings' => ['nullable', 'integer', 'min:1', 'max:99'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', 'in:open,closed'],
        ], [
            'salary_max.gte' => 'The maximum salary must be equal to or more than the minimum.',
        ]);
    }

    protected function candidateData(Request $request): array
    {
        return $request->validate([
            'job_posting_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:24'],
            'expected_salary' => ['nullable', 'integer', 'min:0'],
            'source' => ['nullable', 'string', 'max:120'],
            'interview_at' => ['nullable', 'date'],
            'interview_notes' => ['nullable', 'string', 'max:5000'],
            'rating' => ['nullable', 'integer', 'min:0', 'max:5'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
