<?php

namespace App\Http\Controllers;

use App\Models\MetaConversionEvent;
use App\Models\MetaPixelSetting;
use App\Models\PipelineStage;
use App\Services\MetaStageEventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StageEventMappingController extends Controller
{
    public function __construct(
        protected MetaStageEventService $stageEventService
    ) {}

    /**
     * Stage-Event Mapping page
     */
    public function index(): View
    {
        $orgId = $this->organizationId();

        $stages = PipelineStage::where('organization_id', $orgId)
            ->orderBy('position')
            ->get();

        $pixelSetting = MetaPixelSetting::where('organization_id', $orgId)->first();
        $capiEnabled = $pixelSetting?->capi_enabled ?? false;

        $metaEvents = PipelineStage::getMetaEventOptions();
        $funnelStats = $this->stageEventService->getFunnelStats($orgId);

        // Recent events
        $recentEvents = MetaConversionEvent::where('organization_id', $orgId)
            ->where('is_auto_triggered', true)
            ->with(['lead', 'pipelineStage'])
            ->latest()
            ->take(15)
            ->get();

        // Summary stats
        $totalSent = MetaConversionEvent::where('organization_id', $orgId)
            ->where('is_auto_triggered', true)
            ->where('status', 'sent')
            ->count();

        $totalFailed = MetaConversionEvent::where('organization_id', $orgId)
            ->where('is_auto_triggered', true)
            ->where('status', 'failed')
            ->count();

        return view('stage-event-mapping.index', compact(
            'stages', 'pixelSetting', 'capiEnabled', 'metaEvents',
            'funnelStats', 'recentEvents', 'totalSent', 'totalFailed'
        ));
    }

    /**
     * Save stage-event mapping
     */
    public function save(Request $request): RedirectResponse
    {
        $request->validate([
            'stages' => 'required|array',
            'stages.*.id' => 'required|integer|exists:pipeline_stages,id',
            'stages.*.meta_event_name' => 'nullable|string|max:100',
            'stages.*.meta_event_enabled' => 'nullable|boolean',
            'stages.*.meta_event_value_multiplier' => 'nullable|numeric|min:0|max:10',
        ]);

        $orgId = $this->organizationId();

        foreach ($request->stages as $stageData) {
            $stage = PipelineStage::where('id', $stageData['id'])
                ->where('organization_id', $orgId)
                ->first();

            if (!$stage) {
                continue;
            }

            $eventName = $stageData['meta_event_name'] ?? null;

            // A Lost stage may only send LeadLost / LeadSpam — never a positive
            // funnel event, which would tell Meta the lead was good.
            if ($stage->is_lost && !in_array($eventName, PipelineStage::NEGATIVE_META_EVENTS, true)) {
                $eventName = null;
            }

            $update = [
                'meta_event_name' => $eventName,
                'meta_event_enabled' => $eventName && !empty($stageData['meta_event_enabled']),
            ];

            // Some forms (the CAPI page) don't show the multiplier — keep the saved one.
            if (isset($stageData['meta_event_value_multiplier'])) {
                $update['meta_event_value_multiplier'] = $stageData['meta_event_value_multiplier'];
            }

            $stage->update($update);
        }

        return back()->with('success', '✅ Stage-event mapping saved! Events will now fire automatically when leads move.');
    }

    /**
     * Backfill events for a specific stage
     */
    public function backfill(Request $request, PipelineStage $stage): RedirectResponse
    {
        if ($stage->organization_id !== $this->organizationId()) {
            abort(403);
        }

        $limit = min($request->get('limit', 100), 500);

        $results = $this->stageEventService->backfillStageEvents($stage, $limit);

        return back()->with('success',
            "📤 Backfill complete for '{$stage->name}': {$results['sent']} sent, {$results['skipped']} skipped, {$results['failed']} failed."
        );
    }

    /**
     * Test event for a specific stage
     */
    public function testStageEvent(Request $request, PipelineStage $stage): JsonResponse
    {
        if ($stage->organization_id !== $this->organizationId()) {
            abort(403);
        }

        // Find a lead in this stage to test with
        $lead = \App\Models\Lead::where('organization_id', $this->organizationId())
            ->where('pipeline_stage_id', $stage->id)
            ->whereNotNull('phone')
            ->latest()
            ->first();

        if (!$lead) {
            return response()->json([
                'success' => false,
                'message' => "No leads found in '{$stage->name}' stage. Add a lead first.",
            ], 422);
        }

        $event = $this->stageEventService->onStageChange($lead, $stage);

        return response()->json([
            'success' => $event && $event->status === 'sent',
            'message' => $event
                ? ($event->status === 'sent'
                    ? "✅ Test event '{$stage->meta_event_name}' sent for {$lead->name}! Check Meta Events Manager."
                    : "❌ Event failed: " . ($event->error_message ?? 'Unknown error'))
                : '❌ Event not sent — check CAPI settings.',
            'event_id' => $event?->event_id,
        ]);
    }
}