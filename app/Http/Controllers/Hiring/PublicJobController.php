<?php

namespace App\Http\Controllers\Hiring;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\JobPosting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Public "apply for this role" page: no login needed, linked from a job's apply link. */
class PublicJobController extends Controller
{
    public function applyForm(string $uuid): View
    {
        $job = $this->openJob($uuid);

        return view('hiring.apply', ['job' => $job]);
    }

    public function apply(Request $request, string $uuid): RedirectResponse
    {
        $job = $this->openJob($uuid);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'max:24'],
            'email' => ['nullable', 'email', 'max:160'],
            'expected_salary' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'name.required' => 'Please tell us your name.',
            'phone.required' => 'Please share a phone number so we can call you.',
        ]);

        $phone = preg_replace('/\D+/', '', $data['phone']) ?: $data['phone'];
        $already = Candidate::query()
            ->where('job_posting_id', $job->id)
            ->where('organization_id', $job->organization_id)
            ->get()
            ->first(fn (Candidate $candidate) => preg_replace('/\D+/', '', (string) $candidate->phone) === $phone);

        if ($already) {
            return back()->with('success', 'You have already applied for this role. We will call you if shortlisted.')->withInput();
        }

        Candidate::create([
            'organization_id' => $job->organization_id,
            'job_posting_id' => $job->id,
            'stage' => 'applied',
            'source' => 'Apply link',
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'expected_salary' => $data['expected_salary'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        return back()->with('success', 'Thank you, ' . $data['name'] . '. Your application for ' . $job->title . ' has been received.');
    }

    protected function openJob(string $uuid): JobPosting
    {
        $job = JobPosting::query()->where('public_uuid', $uuid)->first();
        abort_unless($job && $job->isOpen(), 404);

        return $job;
    }
}
