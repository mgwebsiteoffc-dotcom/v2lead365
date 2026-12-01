<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\PipelineStage;
use App\Models\User;
use App\Services\LeadService;
use App\Services\WebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ApiLeadController extends Controller
{
    public function __construct(
        protected LeadService $leadService,
        protected WebhookService $webhookService
    ) {}

    /**
     * GET /api/v1/leads
     */
    public function index(Request $request): JsonResponse
    {
        $apiToken = app('current_api_token');
        $orgId = $apiToken->organization_id;

        $query = Lead::where('organization_id', $orgId)
            ->where('is_archived', false)
            ->with(['stage', 'assignedUser']);

        // Filters
        if ($request->has('source')) {
            $query->where('source', $request->source);
        }
        if ($request->has('stage_id')) {
            $query->where('pipeline_stage_id', $request->stage_id);
        }
        if ($request->has('priority')) {
            $query->where('priority', $request->priority);
        }
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }
        if ($request->has('created_after')) {
            $query->where('created_at', '>=', $request->created_after);
        }
        if ($request->has('created_before')) {
            $query->where('created_at', '<=', $request->created_before);
        }

        $perPage = min($request->get('per_page', 25), 100);
        $leads = $query->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $leads->map(fn($lead) => $this->webhookService->buildLeadPayload($lead)),
            'meta' => [
                'total' => $leads->total(),
                'per_page' => $leads->perPage(),
                'current_page' => $leads->currentPage(),
                'last_page' => $leads->lastPage(),
            ],
        ]);
    }

    /**
     * POST /api/v1/leads
     */
    public function store(Request $request): JsonResponse
    {
        $apiToken = app('current_api_token');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:15',
            'email' => 'nullable|email|max:255',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'source' => 'nullable|string|max:50',
            'priority' => 'nullable|in:hot,warm,cold,normal',
            'deal_value' => 'nullable|numeric|min:0',
            'pipeline_stage_id' => 'nullable|exists:pipeline_stages,id',
            'assigned_to' => ['nullable', $this->assignableUserRule($apiToken->organization_id)],
            'tags' => 'nullable|array',
            'custom_fields' => 'nullable|array',
            'notes' => 'nullable|string|max:5000',
        ]);

        try {
            $data = $validated;
            $data['source'] = $data['source'] ?? 'api';

            $lead = $this->leadService->createLead(
                $apiToken->organization_id,
                $data,
                $apiToken->user_id
            );

            $lead->load(['stage', 'assignedUser']);

            // Fire webhook
            $this->webhookService->fire(
                'lead.created',
                $apiToken->organization_id,
                $this->webhookService->buildLeadPayload($lead)
            );

            return response()->json([
                'success' => true,
                'message' => 'Lead created successfully.',
                'data' => $this->webhookService->buildLeadPayload($lead),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * GET /api/v1/leads/{id}
     */
    public function show(int $id): JsonResponse
    {
        $apiToken = app('current_api_token');

        $lead = Lead::where('id', $id)
            ->where('organization_id', $apiToken->organization_id)
            ->with(['stage', 'assignedUser', 'activities' => fn($q) => $q->latest()->take(20)])
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => array_merge(
                $this->webhookService->buildLeadPayload($lead),
                [
                    'activities' => $lead->activities->map(fn($a) => [
                        'type' => $a->type,
                        'type_label' => $a->type_label,
                        'content' => $a->content,
                        'created_at' => $a->created_at?->toIso8601String(),
                    ]),
                ]
            ),
        ]);
    }

    /**
     * PUT /api/v1/leads/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $apiToken = app('current_api_token');

        $lead = Lead::where('id', $id)
            ->where('organization_id', $apiToken->organization_id)
            ->firstOrFail();

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'phone' => 'sometimes|nullable|string|max:15',
            'email' => 'sometimes|nullable|email|max:255',
            'city' => 'sometimes|nullable|string|max:100',
            'priority' => 'sometimes|nullable|in:hot,warm,cold,normal',
            'deal_value' => 'sometimes|nullable|numeric|min:0',
            'pipeline_stage_id' => 'sometimes|nullable|exists:pipeline_stages,id',
            'assigned_to' => ['sometimes', 'nullable', $this->assignableUserRule($apiToken->organization_id)],
            'tags' => 'sometimes|nullable|array',
            'custom_fields' => 'sometimes|nullable|array',
            'notes' => 'sometimes|nullable|string|max:5000',
            'lost_reason' => 'sometimes|nullable|string|max:255',
        ]);

        $lead = $this->leadService->updateLead($lead, $validated, $apiToken->user_id);
        $lead->load(['stage', 'assignedUser']);

        $this->webhookService->fire(
            'lead.updated',
            $apiToken->organization_id,
            $this->webhookService->buildLeadPayload($lead)
        );

        return response()->json([
            'success' => true,
            'message' => 'Lead updated successfully.',
            'data' => $this->webhookService->buildLeadPayload($lead),
        ]);
    }

    /**
     * DELETE /api/v1/leads/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $apiToken = app('current_api_token');

        $lead = Lead::where('id', $id)
            ->where('organization_id', $apiToken->organization_id)
            ->firstOrFail();

        $payload = $this->webhookService->buildLeadPayload($lead);
        $this->leadService->deleteLead($lead);

        $this->webhookService->fire('lead.deleted', $apiToken->organization_id, $payload);

        return response()->json([
            'success' => true,
            'message' => 'Lead deleted successfully.',
        ]);
    }

    /**
     * A lead can only be assigned to an active user within the same
     * organization — never a deactivated/deleted user or one from another org.
     */
    protected function assignableUserRule(int $organizationId): \Illuminate\Validation\Rules\Exists
    {
        return Rule::exists(User::class, 'id')
            ->where('organization_id', $organizationId)
            ->where('is_active', true);
    }
}