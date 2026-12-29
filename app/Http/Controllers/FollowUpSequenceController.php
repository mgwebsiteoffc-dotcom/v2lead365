<?php

namespace App\Http\Controllers;

use App\Models\FollowupSequence;
use App\Models\FollowupSequenceEnrollment;
use App\Models\Organization;
use App\Services\FollowUpSequenceService;
use Illuminate\Http\Request;

/** Smart Follow-ups: multi-day WhatsApp sequences with preset library. */
class FollowUpSequenceController extends Controller
{
    public function __construct(protected FollowUpSequenceService $sequences) {}

    public function index()
    {
        $organization = $this->organization();

        $list = FollowupSequence::where('organization_id', $organization->id)->with('steps')->orderBy('name')->get();
        $missing = $this->sequences->missingPresets($organization);

        $week = FollowupSequenceEnrollment::whereHas('sequence', fn ($q) => $q->where('organization_id', $organization->id))
            ->where('enrolled_at', '>=', now()->subWeek());
        $stats = [
            'enrolled_week' => (clone $week)->count(),
            'active' => FollowupSequenceEnrollment::whereHas('sequence', fn ($q) => $q->where('organization_id', $organization->id))->where('status', 'active')->count(),
            'replied_week' => (clone $week)->where('status', 'replied')->count(),
            'opted_out_week' => (clone $week)->where('status', 'opted_out')->count(),
            'completed_week' => (clone $week)->where('status', 'completed')->count(),
        ];

        $recent = FollowupSequenceEnrollment::whereHas('sequence', fn ($q) => $q->where('organization_id', $organization->id))
            ->with(['lead:id,name,phone,lead_score', 'sequence:id,name'])
            ->latest()
            ->limit(12)
            ->get();

        return view('follow-up-sequences.index', compact('organization', 'list', 'missing', 'stats', 'recent'));
    }

    public function install(Request $request)
    {
        $request->validate(['slug' => ['required', 'string', 'in:' . implode(',', array_keys(FollowUpSequenceService::PRESETS))]]);

        $sequence = $this->sequences->install($this->organization(), $request->input('slug'));

        return $sequence
            ? redirect()->route('follow-ups.sequences.index')->with('success', '"' . $sequence->name . '" added. Review the messages, then switch it on.')
            : back()->with('error', 'Unknown preset.');
    }

    public function update(Request $request, FollowupSequence $sequence)
    {
        $this->guard($sequence);

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'is_active' => 'nullable|boolean',
            'stop_on_reply' => 'nullable|boolean',
            'working_start' => 'required|date_format:H:i',
            'working_end' => 'required|date_format:H:i',
            'jitter_minutes' => 'required|integer|min:0|max:60',
            'steps' => 'array',
            'steps.*.message' => 'required|string|max:1500',
            'steps.*.offset_minutes' => 'nullable|integer|min:0|max:44640',
            'steps.*.template_name' => 'nullable|string|max:191',
        ]);

        $this->sequences->updateSettings($sequence, [
            'name' => $data['name'],
            'is_active' => $request->boolean('is_active'),
            'stop_on_reply' => $request->boolean('stop_on_reply'),
            'working_start' => $data['working_start'],
            'working_end' => $data['working_end'],
            'jitter_minutes' => $data['jitter_minutes'],
            'steps' => $data['steps'] ?? [],
        ]);

        return back()->with('success', 'Sequence "' . $sequence->name . '" saved.');
    }

    public function toggle(FollowupSequence $sequence)
    {
        $this->guard($sequence);
        $sequence->update(['is_active' => ! $sequence->is_active]);

        return back()->with('success', $sequence->is_active ? 'Sequence switched on — new leads will be enrolled automatically.' : 'Sequence paused. Existing enrolments wait until you switch it back on.');
    }

    public function revival(FollowupSequence $sequence)
    {
        $this->guard($sequence);

        if (! $sequence->is_active) {
            $sequence->update(['is_active' => true]);
        }

        $count = $this->sequences->runRevivalBatch($this->organization(), $sequence);

        return back()->with('success', 'Revival batch started for ' . $count . ' old lead' . ($count === 1 ? '' : 's') . '. The first message goes out within the next 15 minutes (working hours ' . $sequence->working_start . '–' . $sequence->working_end . ').');
    }

    protected function organization(): Organization
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();

        return Organization::findOrFail($owner->organization_id);
    }

    protected function guard(FollowupSequence $sequence): void
    {
        abort_if((int) $sequence->organization_id !== (int) $this->organization()->id, 404);
    }
}
