<?php

namespace App\Http\Controllers;

use App\Models\CallLog;
use App\Models\CallTranscript;
use App\Models\Organization;
use App\Services\CallIntelligenceService;
use Illuminate\Http\Request;

/** Call Intelligence: transcripts, AI summaries, commitments, objections, next actions. */
class CallIntelligenceController extends Controller
{
    public function __construct(protected CallIntelligenceService $intelligence) {}

    public function index(Request $request)
    {
        $organization = $this->organization();
        $settings = $this->intelligence->settings($organization);

        $filter = $request->get('filter', 'all');
        $rows = CallTranscript::where('call_transcripts.organization_id', $organization->id)
            ->with(['callLog:id,organization_id,lead_id,user_id,direction,duration,status,provider,started_at,recording_url', 'callLog.lead:id,name,phone', 'lead:id,name,phone'])
            ->when($filter === 'hot', fn ($q) => $q->where('score', '>=', 70))
            ->when($filter === 'warm', fn ($q) => $q->whereBetween('score', [40, 69]))
            ->when($filter === 'failed', fn ($q) => $q->whereIn('status', ['failed', 'no_recording']))
            ->when($filter === 'processing', fn ($q) => $q->whereIn('status', ['pending', 'transcribing', 'summarizing']))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $done = CallTranscript::where('organization_id', $organization->id)->where('status', 'done');
        $stats = [
            'analysed' => (clone $done)->count(),
            'hot' => (clone $done)->where('score', '>=', 70)->count(),
            'avg_score' => (clone $done)->whereNotNull('score')->avg('score'),
            'processing' => CallTranscript::where('organization_id', $organization->id)->whereIn('status', ['pending', 'transcribing', 'summarizing'])->count(),
            'failed' => CallTranscript::where('organization_id', $organization->id)->whereIn('status', ['failed', 'no_recording'])->count(),
            'recorded_calls' => CallLog::where('organization_id', $organization->id)->where('status', 'completed')->whereNotNull('recording_url')->doesntHave('transcript')->count(),
        ];

        $insights = $this->intelligence->insights($organization);
        $aiReady = app(\App\Services\AiProviderService::class)->isConfigured();

        return view('call-intelligence.index', compact('organization', 'settings', 'rows', 'filter', 'stats', 'insights', 'aiReady'));
    }

    /** JSON for the transcript drawer. */
    public function show(CallTranscript $transcript)
    {
        $this->guard($transcript);
        $transcript->load('callLog.lead:id,name,phone', 'lead:id,name,phone');

        return response()->json([
            'id' => $transcript->id,
            'status' => $transcript->status,
            'error' => $transcript->error,
            'transcript' => $transcript->transcript,
            'summary' => $transcript->summary,
            'score' => $transcript->score,
            'sentiment' => $transcript->sentiment,
            'lead' => $transcript->lead ? ['id' => $transcript->lead->id, 'name' => $transcript->lead->name] : null,
            'call' => $transcript->callLog ? [
                'duration' => $transcript->callLog->formatted_duration,
                'direction' => $transcript->callLog->direction,
                'provider' => $transcript->callLog->provider,
                'started_at' => $transcript->callLog->started_at?->format('d M Y, g:i A'),
                'recording_url' => $transcript->callLog->recording_url,
            ] : null,
            'cost' => (float) $transcript->cost,
        ]);
    }

    public function process(Request $request)
    {
        $organization = $this->organization();
        $request->validate(['call_log_id' => 'required|integer']);

        $log = CallLog::where('organization_id', $organization->id)->whereKey($request->integer('call_log_id'))->firstOrFail();
        $this->intelligence->enqueue($log, true);

        return back()->with('success', 'Recording queued — the transcript and summary appear here in a minute or two.');
    }

    public function retry(CallTranscript $transcript)
    {
        $this->guard($transcript);
        $this->intelligence->retry($transcript);

        return back()->with('success', 'Analysis restarted for this call.');
    }

    public function backfill()
    {
        $count = $this->intelligence->backfill($this->organization());

        return back()->with('success', $count . ' recorded call' . ($count === 1 ? '' : 's') . ' queued for analysis.');
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'auto_process' => 'nullable|boolean',
            'language' => 'required|string|in:auto,en,hi,hi-en,en-hi',
            'create_follow_ups' => 'nullable|boolean',
            'keywords' => 'nullable|string|max:1000',
        ]);

        $this->intelligence->updateSettings($this->organization(), $data + ['auto_process' => $request->boolean('auto_process'), 'create_follow_ups' => $request->boolean('create_follow_ups')]);

        return back()->with('success', 'Call Intelligence settings saved.');
    }

    protected function organization(): Organization
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();

        return Organization::findOrFail($owner->organization_id);
    }

    protected function guard(CallTranscript $transcript): void
    {
        abort_if((int) $transcript->organization_id !== (int) $this->organization()->id, 404);
    }
}
