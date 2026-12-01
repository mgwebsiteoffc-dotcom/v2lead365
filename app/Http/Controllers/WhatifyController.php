<?php

namespace App\Http\Controllers;

use App\Models\WhatifySetting;
use App\Services\WhatifyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WhatifyController extends Controller
{
    public function __construct(
        protected WhatifyService $whatifyService
    ) {}

    /**
     * Whatify settings & templates page
     */
    public function index(): View
    {
        $orgId = $this->organizationId();
        $setting = WhatifySetting::where('organization_id', $orgId)->first();

        $templates = [];
        $templatesError = null;
        $balance = null;

        $apiKey = $setting?->getDecryptedApiKey();
        if ($apiKey) {
            $result = $this->whatifyService->listTemplates($apiKey);
            $templates = $result['templates'];
            $templatesError = $result['success'] ? null : $result['message'];

            $balanceResult = $this->whatifyService->getBalance($apiKey);
            $balance = $balanceResult['success'] ? $balanceResult['balance'] : null;
        }

        return view('whatify.index', compact('setting', 'templates', 'templatesError', 'balance'));
    }

    /**
     * Save Whatify API key / default template
     */
    public function saveSettings(Request $request): RedirectResponse
    {
        $request->validate([
            'api_key' => 'nullable|string|max:500',
            'default_template' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        $orgId = $this->organizationId();
        $data = $request->except(['_token', 'api_key']);
        $data['is_active'] = $request->boolean('is_active');

        if ($request->filled('api_key')) {
            $data['api_key'] = encrypt($request->api_key);
        }

        WhatifySetting::updateOrCreate(
            ['organization_id' => $orgId],
            $data
        );

        return back()->with('success', 'Whatify settings saved successfully.');
    }

    /**
     * Test the configured API key against Whatify
     */
    public function test(Request $request): JsonResponse
    {
        $orgId = $this->organizationId();
        $setting = WhatifySetting::where('organization_id', $orgId)->first();
        $apiKey = $setting?->getDecryptedApiKey();

        if (!$apiKey) {
            return response()->json([
                'success' => false,
                'message' => 'No API key configured. Please save your X-API-Key first.',
            ], 422);
        }

        $result = $this->whatifyService->testConnection($apiKey);

        $setting->update([
            'last_tested_at' => now(),
            'last_test_success' => $result['success'],
        ]);

        return response()->json($result);
    }

    /**
     * Refresh & return the template list (AJAX) — also used by the automation builder
     */
    public function templates(Request $request): JsonResponse
    {
        $orgId = $this->organizationId();
        $setting = WhatifySetting::where('organization_id', $orgId)->first();
        $apiKey = $setting?->getDecryptedApiKey();

        if (!$apiKey) {
            return response()->json([
                'success' => false,
                'templates' => [],
                'message' => 'No API key configured.',
            ], 422);
        }

        $result = $this->whatifyService->listTemplates($apiKey, $request->status, $request->category);

        return response()->json($result);
    }

    /**
     * Manually send a template to a lead or a raw phone number (used by the Test button)
     */
    public function sendTemplate(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string|max:20',
            'template_name' => 'required|string',
            'body_params' => 'nullable|array',
            'header_params' => 'nullable|array',
        ]);

        $orgId = $this->organizationId();
        $setting = WhatifySetting::where('organization_id', $orgId)->first();
        $apiKey = $setting?->getDecryptedApiKey();

        if (!$apiKey) {
            return response()->json([
                'success' => false,
                'message' => 'No API key configured. Please save your X-API-Key first.',
            ], 422);
        }

        $result = $this->whatifyService->sendTemplate(
            $apiKey,
            $request->phone,
            $request->template_name,
            $request->input('body_params', []),
            $request->input('header_params', [])
        );

        return response()->json($result, $result['success'] ? 200 : 422);
    }
}
