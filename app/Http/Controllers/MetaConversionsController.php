<?php

namespace App\Http\Controllers;

use App\Jobs\SendMetaConversionEvent;
use App\Models\Lead;
use App\Models\MetaConversionEvent;
use App\Models\MetaIntegration;
use App\Models\MetaPagePixel;
use App\Models\MetaPixelSetting;
use App\Services\MetaConversionsApiService;
use App\Services\MetaPayloadBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MetaConversionsController extends Controller
{
    public function __construct(
        protected MetaConversionsApiService $capiService
    ) {}

    /**
     * CAPI Settings page
     */
    public function index(): View
    {
        $orgId = $this->organizationId();

        $pixelSetting = MetaPixelSetting::where('organization_id', $orgId)->first();

        // Step 4 of the setup checklist: has Meta accepted at least one event?
        $isTested = $pixelSetting
            && MetaConversionEvent::where('organization_id', $orgId)->where('status', 'sent')->exists();

        $stats = $this->capiService->getStats($orgId);

        $recentEvents = MetaConversionEvent::where('organization_id', $orgId)
            ->with('lead')
            ->latest()
            ->take(20)
            ->get();

        $stages = \App\Models\PipelineStage::where('organization_id', $orgId)
            ->orderBy('position')
            ->get();

        $standardEvents = MetaConversionEvent::getStandardEvents();
        $metaEvents = \App\Models\PipelineStage::getMetaEventOptions();

        // Connected Facebook Pages + their optional per-page Pixel override
        $pages = MetaIntegration::where('organization_id', $orgId)
            ->where('is_active', true)
            ->orderBy('page_name')
            ->get();
        $pagePixels = MetaPagePixel::where('organization_id', $orgId)->get()->keyBy('meta_integration_id');

        return view('meta-conversions.index', compact(
            'pixelSetting', 'stats', 'recentEvents',
            'stages', 'standardEvents', 'metaEvents',
            'pages', 'pagePixels', 'isTested'
        ));
    }

    /**
     * Save (or update) the Pixel / Dataset override for one connected Page.
     * Empty fields inherit the organization-wide CAPI settings.
     */
    public function savePagePixel(Request $request, int $integration): RedirectResponse
    {
        $orgId = $this->organizationId();

        $page = MetaIntegration::where('organization_id', $orgId)->whereKey($integration)->firstOrFail();

        $request->validate([
            'pixel_id' => 'nullable|string|max:50',
            'dataset_id' => 'nullable|string|max:50',
            'access_token' => 'nullable|string|max:1000',
            'test_event_code' => 'nullable|string|max:50',
        ]);

        $override = MetaPagePixel::firstOrNew([
            'organization_id' => $orgId,
            'meta_integration_id' => $page->id,
        ]);

        $override->pixel_id = $request->input('pixel_id') ?: null;
        $override->dataset_id = $request->input('dataset_id') ?: null;
        $override->test_event_code = $request->input('test_event_code') ?: null;

        // Blank token = keep the stored one
        if ($request->filled('access_token')) {
            $override->access_token = encrypt($request->access_token);
        }

        if (!$override->pixel_id && !$override->dataset_id && !$override->access_token && !$override->test_event_code) {
            $override->exists && $override->delete();

            return back()->with('success', "'{$page->page_name}' now uses the default Pixel.");
        }

        $override->save();

        return back()->with('success', "Pixel override saved for '{$page->page_name}'.");
    }

    /**
     * Remove a Page's override — it goes back to the organization-wide Pixel.
     */
    public function deletePagePixel(int $integration): RedirectResponse
    {
        $orgId = $this->organizationId();

        $page = MetaIntegration::where('organization_id', $orgId)->whereKey($integration)->firstOrFail();

        MetaPagePixel::where('organization_id', $orgId)->where('meta_integration_id', $page->id)->delete();

        return back()->with('success', "'{$page->page_name}' now uses the default Pixel.");
    }

    /**
     * Save pixel settings
     */
    public function saveSettings(Request $request): RedirectResponse
    {
        $request->validate([
            'pixel_id' => 'nullable|string|max:50',
            'dataset_id' => 'nullable|string|max:50',
            'access_token' => 'nullable|string|max:1000',
            'test_event_code' => 'nullable|string|max:50',
            'capi_enabled' => 'boolean',
            'dedup_enabled' => 'boolean',
            'event_mapping' => 'nullable|array',
        ]);

        $orgId = $this->organizationId();
        $data = $request->except(['_token', 'access_token']);

        // IDs are often pasted with spaces / a full URL — keep only the number.
        foreach (['pixel_id', 'dataset_id'] as $key) {
            if (!empty($data[$key])) {
                $data[$key] = preg_replace('/\D/', '', (string) $data[$key]) ?: null;
            }
        }

        // Only update access token if provided
        if ($request->filled('access_token')) {
            $data['access_token'] = encrypt(trim($request->access_token));
        }

        $existing = MetaPixelSetting::where('organization_id', $orgId)->first();

        // Guard: CAPI can only be switched on once a Dataset/Pixel and a token exist,
        // otherwise every stage change would fail with "no credentials" in the logs.
        if (!empty($data['capi_enabled'])) {
            $hasTarget = !empty($data['dataset_id']) || !empty($data['pixel_id'])
                || !empty($existing?->dataset_id) || !empty($existing?->pixel_id);
            $hasToken = !empty($data['access_token']) || !empty($existing?->access_token);

            if (!$hasTarget || !$hasToken) {
                return back()->withInput()
                    ->withErrors(['error' => 'Add your Dataset ID and access token before enabling the Conversions API.']);
            }
        }

        // Unchecked checkboxes never arrive in the request — store them as false.
        $data['capi_enabled'] = $request->boolean('capi_enabled');
        $data['dedup_enabled'] = $request->has('dedup_enabled');

        MetaPixelSetting::updateOrCreate(
            ['organization_id' => $orgId],
            $data
        );

        return back()->with('success', 'Conversions API settings saved.');
    }

    /**
     * Test CAPI connection
     */
    public function test(Request $request): JsonResponse
    {
        $orgId = $this->organizationId();
        $pixelSetting = MetaPixelSetting::where('organization_id', $orgId)->first();

        if (!$pixelSetting) {
            return response()->json([
                'success' => false,
                'message' => 'No pixel settings configured.',
            ], 422);
        }

        $accessToken = $pixelSetting->getDecryptedAccessToken();
        if (!$accessToken) {
            return response()->json([
                'success' => false,
                'message' => 'No access token configured.',
            ], 422);
        }

        // Synthetic test event — works even before any lead exists in the CRM.
        // A Test Event Code is REQUIRED so the synthetic event lands in Meta's
        // Test Events tab and never pollutes the org's real conversion data.
        $testEventCode = $pixelSetting->test_event_code ?: $request->input('test_event_code');

        if (!$testEventCode) {
            return response()->json([
                'success' => false,
                'message' => 'Add a Test Event Code first (Events Manager → your Dataset → Test Events tab), then click Send test event again. Without it the test would count as a real conversion.',
            ], 422);
        }

        $eventId = 'test_' . now()->timestamp . '_' . rand(1000, 9999);

        $event = MetaConversionEvent::create([
            'organization_id' => $orgId,
            'lead_id' => null,
            'event_name' => 'Lead',
            'event_id' => $eventId,
            'pixel_id' => $pixelSetting->pixel_id,
            'dataset_id' => $pixelSetting->dataset_id,
            'user_data' => [
                'em' => [MetaPayloadBuilder::hash('test_' . $orgId . '@example.com')],
                'ph' => [MetaPayloadBuilder::hash('+919000000000')],
                'country' => [MetaPayloadBuilder::hash(MetaPayloadBuilder::defaultCountry())],
                'external_id' => [MetaPayloadBuilder::hash('capi_test_' . $orgId)],
                'client_ip_address' => $request->ip(),
                'client_user_agent' => (string) $request->userAgent(),
            ],
            'custom_data' => [
                'currency' => MetaPayloadBuilder::defaultCurrency(),
                'event_source' => 'crm',
                'lead_event_source' => MetaPayloadBuilder::crmName(),
            ],
            'action_source' => 'system_generated',
            'status' => 'pending',
            'event_time' => now(),
        ]);

        $success = $this->capiService->dispatch($event, $accessToken, $testEventCode);

        return response()->json([
            'success' => $success,
            'message' => $success
                ? 'Test event sent. Open Events Manager → your Dataset → Test Events tab and paste the test event code to see it (status should read "Appropriate"). It can take ~20 seconds to appear.'
                : ' Test failed: ' . ($event->fresh()->error_message ?? 'Unknown error'),
            'event_id' => $event->event_id,
            'fbtrace_id' => $event->fresh()->meta_response['fbtrace_id'] ?? null,
        ]);
    }

    /**
     * Send event manually for a lead
     */
    public function sendEvent(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'lead_id' => 'required|exists:leads,id',
            'event_name' => 'required|string',
            'value' => 'nullable|numeric|min:0',
        ]);

        $lead = Lead::where('id', $request->lead_id)
            ->where('organization_id', $this->organizationId())
            ->firstOrFail();

        $options = [];
        if ($request->value) {
            $options['value'] = $request->value;
        }

        $event = $this->capiService->sendEvent($lead, $request->event_name, $options);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => (bool) $event,
                'message' => $event
                    ? "Event '{$request->event_name}' sent to Meta"
                    : 'Event not sent (CAPI may be disabled)',
                'event_id' => $event?->event_id,
                'status' => $event?->status,
            ]);
        }

        return back()->with(
            $event ? 'success' : 'error',
            $event ? " '{$request->event_name}' event sent to Meta!" : ' Failed to send event.'
        );
    }

    /**
     * Bulk send retargeting events
     */
    public function bulkSend(Request $request): RedirectResponse
    {
        $request->validate([
            'event_name' => 'required|string',
            'filter_stage_id' => 'nullable|exists:pipeline_stages,id',
            'filter_source' => 'nullable|string',
            'filter_priority' => 'nullable|string',
        ]);

        $orgId = $this->organizationId();

        $query = Lead::where('organization_id', $orgId)
            ->where('is_archived', false);

        if ($request->filter_stage_id) {
            $query->where('pipeline_stage_id', $request->filter_stage_id);
        }
        if ($request->filter_source) {
            $query->where('source', $request->filter_source);
        }
        if ($request->filter_priority) {
            $query->where('priority', $request->filter_priority);
        }

        $leadIds = $query->pluck('id')->toArray();

        if (empty($leadIds)) {
            return back()->withErrors(['error' => 'No leads match the selected filters.']);
        }

        $results = $this->capiService->sendRetargetingEvents(
            $orgId,
            $request->event_name,
            $leadIds
        );

        return back()->with(
            'success',
            " Bulk send complete: {$results['sent']} sent, {$results['failed']} failed out of " . count($leadIds) . " leads."
        );
    }

    /**
     * Retry failed events
     */
    public function retryFailed(): RedirectResponse
    {
        $retried = $this->capiService->retryFailed($this->organizationId());

        return back()->with('success', " Retried {$retried} failed events.");
    }

    /**
     * Get event list (AJAX)
     */
    public function getEvents(Request $request): JsonResponse
    {
        $orgId = $this->organizationId();

        $events = MetaConversionEvent::where('organization_id', $orgId)
            ->with('lead')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->event_name, fn($q) => $q->where('event_name', $request->event_name))
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $events->items(),
            'meta' => [
                'total' => $events->total(),
                'current_page' => $events->currentPage(),
                'last_page' => $events->lastPage(),
            ],
        ]);
    }
}