<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Widget;
use App\Services\LeadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PublicWidgetController extends Controller
{
    public function __construct(
        protected LeadService $leadService
    ) {}

    /**
     * Serve widget JavaScript
     */
    public function script(string $embedKey): Response
    {
        $widget = Widget::where('embed_key', $embedKey)
            ->where('is_active', true)
            ->first();

        if (!$widget) {
            return response('/* Widget not found */', 200)
                ->header('Content-Type', 'application/javascript')
                ->header('Access-Control-Allow-Origin', '*');
        }

        $config = $widget->config;
        $triggerSettings = $widget->trigger_settings;

        $jsContent = view('public.widgets.script', compact('widget', 'config', 'triggerSettings'))->render();

        return response($jsContent, 200)
            ->header('Content-Type', 'application/javascript')
            ->header('Cache-Control', 'public, max-age=300')
            ->header('Access-Control-Allow-Origin', '*');
    }

    /**
     * Handle widget form submission
     */
    public function submit(Request $request, string $embedKey): JsonResponse
    {
        $widget = Widget::where('embed_key', $embedKey)
            ->where('is_active', true)
            ->firstOrFail();

        $config = $widget->config;
        $fields = $config['fields'] ?? [];

        // Build validation
        $rules = [];
        foreach ($fields as $field) {
            $fieldRules = [];
            if ($field['required'] ?? false) {
                $fieldRules[] = 'required';
            } else {
                $fieldRules[] = 'nullable';
            }

            match ($field['type'] ?? 'text') {
                'email' => $fieldRules[] = 'email',
                'phone' => array_push($fieldRules, 'string', 'max:15'),
                default => array_push($fieldRules, 'string', 'max:1000'),
            };

            $rules[$field['name']] = $fieldRules;
        }

        $validated = $request->validate($rules);

        // Map to lead data
        $standardFields = ['name', 'phone', 'email', 'city'];
        $leadData = [];
        $customFields = [];

        foreach ($validated as $key => $value) {
            if (in_array($key, $standardFields)) {
                $leadData[$key] = $value;
            } else {
                $customFields[$key] = $value;
            }
        }

        if (empty($leadData['name'])) {
            $leadData['name'] = $leadData['email'] ?? $leadData['phone'] ?? 'Unknown';
        }

        $leadData['source'] = $widget->type;
        $leadData['source_form_name'] = $widget->name;
        $leadData['widget_id'] = $widget->id;
        $leadData['custom_fields'] = !empty($customFields) ? $customFields : null;

        // Capture tracking data
        $leadData['ip_address'] = $request->ip();
        $leadData['user_agent'] = $request->userAgent();
        $leadData['fbclid'] = $request->input('fbclid');
        $leadData['gclid'] = $request->input('gclid');
        $leadData['utm_source'] = $request->input('utm_source');
        $leadData['utm_medium'] = $request->input('utm_medium');
        $leadData['utm_campaign'] = $request->input('utm_campaign');

        try {
            $this->leadService->createLead($widget->organization_id, $leadData);
            $widget->increment('conversions');

            return response()->json([
                'success' => true,
                'message' => $config['thank_you_message'] ?? 'Thank you! We\'ll get back to you soon.',
            ])->header('Access-Control-Allow-Origin', '*');
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong.',
            ], 500)->header('Access-Control-Allow-Origin', '*');
        }
    }

    /**
     * Track widget impression
     */
    public function impression(string $embedKey): JsonResponse
    {
        Widget::where('embed_key', $embedKey)
            ->where('is_active', true)
            ->increment('impressions');

        return response()->json(['success' => true])
            ->header('Access-Control-Allow-Origin', '*');
    }
}