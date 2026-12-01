<?php

namespace App\Http\Controllers;

use App\Jobs\SendGoogleConversionEvent;
use App\Models\GoogleAdsIntegration;
use App\Models\GoogleConversionEvent;
use App\Models\PipelineStage;
use App\Services\GoogleAdsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Server-side optimization: CRM stage → Google Ads Offline Conversion Import.
 */
class GoogleConversionsController extends Controller
{
    public function __construct(protected GoogleAdsService $google) {}

    protected function integration(): ?GoogleAdsIntegration
    {
        return GoogleAdsIntegration::where('organization_id', $this->organizationId())
            ->where('is_active', true)
            ->first();
    }

    public function index(): View
    {
        $orgId = $this->organizationId();
        $integration = $this->integration();

        $stages = PipelineStage::where('organization_id', $orgId)->orderBy('position')->get();

        $events = GoogleConversionEvent::where('organization_id', $orgId)
            ->with(['lead:id,name', 'pipelineStage:id,name'])
            ->latest()
            ->take(25)
            ->get();

        $stats = [
            'sent' => GoogleConversionEvent::where('organization_id', $orgId)->where('status', 'sent')->count(),
            'failed' => GoogleConversionEvent::where('organization_id', $orgId)->where('status', 'failed')->count(),
            'leads_with_gclid' => \App\Models\Lead::where('organization_id', $orgId)->whereNotNull('gclid')->count(),
        ];

        return view('google-conversions.index', compact('integration', 'stages', 'events', 'stats'));
    }

    public function save(Request $request): RedirectResponse
    {
        $request->validate([
            'stages' => 'array',
            'stages.*.action' => 'nullable|string|max:255',
            'stages.*.multiplier' => 'nullable|numeric|min:0|max:100',
        ]);

        $integration = $this->integration();
        $actions = collect($integration?->conversion_actions ?? [])->keyBy('resource_name');

        $orgId = $this->organizationId();

        foreach ($request->input('stages', []) as $stageId => $row) {
            $stage = PipelineStage::where('organization_id', $orgId)->find($stageId);
            if (!$stage) continue;

            $resource = $row['action'] ?? null;
            // Only accept actions that really exist on the connected account
            $valid = $resource && $actions->has($resource);

            $stage->update([
                'google_conversion_action' => $valid ? $resource : null,
                'google_conversion_name' => $valid ? $actions[$resource]['name'] : null,
                'google_value_multiplier' => $row['multiplier'] ?? 1,
                'google_event_enabled' => $valid && !empty($row['enabled']),
            ]);
        }

        return back()->with('success', 'Google conversion mapping saved.');
    }

    public function refreshActions(): RedirectResponse
    {
        $integration = $this->integration();
        if (!$integration?->hasAccountSelected()) {
            return back()->withErrors(['error' => 'Connect Google Ads and select an account first.']);
        }

        $actions = $this->google->getConversionActions($integration);
        if ($actions === null) {
            return back()->withErrors(['error' => 'Could not load conversion actions: ' . $this->google->lastError]);
        }

        $integration->update(['conversion_actions' => $actions]);

        return back()->with('success', count($actions) . ' conversion action(s) loaded.');
    }

    /**
     * Create an "Upload clicks" conversion action in Google Ads.
     */
    public function createAction(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'category' => 'required|in:QUALIFIED_LEAD,CONVERTED_LEAD,SUBMIT_LEAD_FORM,PURCHASE,CONTACT,BOOK_APPOINTMENT',
        ]);

        $integration = $this->integration();
        if (!$integration?->hasAccountSelected()) {
            return back()->withErrors(['error' => 'Connect Google Ads and select an account first.']);
        }

        $created = $this->google->createConversionAction($integration, $data['name'], $data['category']);
        if (!$created) {
            return back()->withErrors(['error' => 'Could not create conversion action: ' . $this->google->lastError]);
        }

        $integration->update(['conversion_actions' => array_merge($integration->conversion_actions ?? [], [$created])]);

        return back()->with('success', "Conversion action \"{$data['name']}\" created.");
    }

    public function retryFailed(): RedirectResponse
    {
        $failed = GoogleConversionEvent::where('organization_id', $this->organizationId())
            ->where('status', 'failed')
            ->whereNotNull('pipeline_stage_id')
            ->limit(100)
            ->get();

        foreach ($failed as $event) {
            SendGoogleConversionEvent::dispatch($event->lead_id, $event->pipeline_stage_id, true);
        }

        return back()->with('success', $failed->count() . ' failed conversion(s) queued for retry.');
    }
}
