<?php

namespace App\Http\Controllers;

use App\Models\AisensySetting;
use App\Services\AisensyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AisensyController extends Controller
{
    public function __construct(
        protected AisensyService $aisensyService
    ) {}

    /**
     * AiSensy settings page
     */
    public function index(): View
    {
        $orgId = $this->organizationId();
        $setting = AisensySetting::where('organization_id', $orgId)->first();

        return view('aisensy.index', compact('setting'));
    }

    /**
     * Save AiSensy API key / project id / default campaign
     */
    public function saveSettings(Request $request): RedirectResponse
    {
        $request->validate([
            'api_key' => 'nullable|string|max:1000',
            'project_id' => 'nullable|string|max:255',
            'default_campaign' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        $orgId = $this->organizationId();
        $setting = AisensySetting::firstOrNew(['organization_id' => $orgId]);

        $setting->project_id = $request->project_id ?: null;
        $setting->default_campaign = $request->default_campaign ?: null;
        $setting->is_active = $request->boolean('is_active');

        if ($request->filled('api_key')) {
            $setting->api_key = encrypt($request->api_key);
        }

        $setting->save();

        // Refresh the cached campaign list so the automation pickers stay in sync.
        $message = 'AiSensy settings saved successfully.';
        $apiKey = $setting->getDecryptedApiKey();

        if ($apiKey && $setting->project_id) {
            $result = $this->aisensyService->getCampaigns($apiKey, $setting->project_id);

            if ($result['success']) {
                $setting->campaigns = $result['campaigns'];
                $setting->last_tested_at = now();
                $setting->last_test_success = true;
                $setting->save();
                $message .= ' ' . count($setting->campaigns) . ' campaign(s) synced.';
            } else {
                $message .= ' (Could not load campaigns: ' . $result['message'] . ')';
            }
        }

        return back()->with('success', $message);
    }

    /**
     * Fetch the project's campaigns for the dropdowns (AJAX) and cache the names.
     */
    public function campaigns(Request $request): JsonResponse
    {
        $setting = AisensySetting::where('organization_id', $this->organizationId())->first();
        $apiKey = $setting?->getDecryptedApiKey();

        if (!$apiKey || !$setting?->project_id) {
            return response()->json([
                'success' => false,
                'message' => 'Save your AiSensy API key and Project ID first.',
                'campaigns' => [],
            ], 422);
        }

        $result = $this->aisensyService->getCampaigns($apiKey, $setting->project_id);

        if ($result['success']) {
            $setting->update([
                'campaigns' => $result['campaigns'],
                'last_tested_at' => now(),
                'last_test_success' => true,
            ]);
        }

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    /**
     * Test the configured credentials against AiSensy
     */
    public function test(Request $request): JsonResponse
    {
        $setting = AisensySetting::where('organization_id', $this->organizationId())->first();
        $apiKey = $setting?->getDecryptedApiKey();

        if (!$apiKey) {
            return response()->json([
                'success' => false,
                'message' => 'No API key configured. Please save your AiSensy API key first.',
            ], 422);
        }

        $result = $this->aisensyService->testConnection($apiKey, (string) $setting->project_id);

        $setting->update([
            'last_tested_at' => now(),
            'last_test_success' => $result['success'],
        ]);

        return response()->json($result);
    }

    /**
     * Manually send a campaign template to any number (Test Send)
     */
    public function send(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'campaign_name' => 'required|string|max:255',
            'phone_number' => 'required|string|max:20',
            'user_name' => 'nullable|string|max:120',
            'template_params' => 'nullable|array',
            'template_params.*' => 'string',
            'source' => 'nullable|string|max:120',
        ]);

        $setting = AisensySetting::where('organization_id', $this->organizationId())->first();
        $apiKey = $setting?->getDecryptedApiKey();

        if (!$apiKey || !$setting?->project_id) {
            return response()->json([
                'success' => false,
                'message' => 'Configure your AiSensy API key and Project ID first.',
            ], 422);
        }

        $result = $this->aisensyService->sendCampaign(
            $apiKey,
            $setting->project_id,
            $validated['campaign_name'],
            $validated['phone_number'],
            $request->input('user_name') ?: 'Customer',
            $request->input('template_params', []),
            ['source' => $request->input('source') ?: 'Lead365']
        );

        return response()->json($result, $result['success'] ? 200 : 422);
    }
}
