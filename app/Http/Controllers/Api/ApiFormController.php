<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LeadForm;
use App\Services\LeadService;
use App\Services\WebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiFormController extends Controller
{
    public function __construct(
        protected LeadService $leadService,
        protected WebhookService $webhookService
    ) {}

    /**
     * GET /api/v1/forms
     */
    public function index(): JsonResponse
    {
        $apiToken = app('current_api_token');

        $forms = LeadForm::where('organization_id', $apiToken->organization_id)
            ->where('is_active', true)
            ->withCount('leads')
            ->latest()
            ->get()
            ->map(fn($form) => [
                'id' => $form->id,
                'name' => $form->name,
                'slug' => $form->slug,
                'title' => $form->title,
                'share_url' => $form->share_url,
                'fields' => $form->fields,
                'submissions_count' => $form->leads_count,
                'created_at' => $form->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'success' => true,
            'data' => $forms,
        ]);
    }

    /**
     * POST /api/v1/forms/{slug}/submit
     * Zapier/Pabbly can submit data here
     */
    public function submit(Request $request, string $slug): JsonResponse
    {
        $form = LeadForm::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $apiToken = app('current_api_token');

        // Ensure form belongs to the API token's organization
        if ($form->organization_id !== $apiToken->organization_id) {
            return response()->json(['success' => false, 'error' => 'Forbidden'], 403);
        }

        $standardFields = ['name', 'phone', 'email', 'city', 'state'];
        $leadData = [];
        $customFields = [];

        foreach ($request->all() as $key => $value) {
            if (in_array($key, $standardFields)) {
                $leadData[$key] = $value;
            } elseif (!in_array($key, ['api_token', '_token'])) {
                $customFields[$key] = $value;
            }
        }

        if (empty($leadData['name'])) {
            $leadData['name'] = $leadData['email'] ?? $leadData['phone'] ?? 'API Lead';
        }

        $leadData['source'] = 'lead_form';
        $leadData['source_form_name'] = $form->name;
        $leadData['form_id'] = $form->id;
        $leadData['custom_fields'] = !empty($customFields) ? $customFields : null;

        $lead = $this->leadService->createLead($form->organization_id, $leadData);
        $form->increment('submissions_count');

        $this->webhookService->fire(
            'form.submitted',
            $form->organization_id,
            $this->webhookService->buildLeadPayload($lead)
        );

        return response()->json([
            'success' => true,
            'message' => 'Lead created from form submission.',
            'data' => ['lead_id' => $lead->id, 'name' => $lead->name],
        ], 201);
    }
}