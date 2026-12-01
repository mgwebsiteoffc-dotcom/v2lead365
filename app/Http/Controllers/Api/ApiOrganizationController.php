<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\LeadService;
use Illuminate\Http\JsonResponse;

class ApiOrganizationController extends Controller
{
    public function __construct(
        protected LeadService $leadService
    ) {}

    /**
     * GET /api/v1/organization
     */
    public function show(): JsonResponse
    {
        $apiToken = app('current_api_token');
        $org = $apiToken->organization;
        $stats = $this->leadService->getDashboardStats($org->id);
        $limits = $org->getPlanLimits();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $org->id,
                'name' => $org->name,
                'industry' => $org->industry,
                'plan' => $org->plan,
                'leads_count' => $org->leads_count,
                'limits' => [
                    'leads' => $limits['leads_limit'],
                    'users' => $limits['users_limit'],
                    'forms' => $limits['forms_limit'],
                    'widgets' => $limits['widgets_limit'],
                ],
                'stats' => [
                    'today_leads' => $stats['today_leads'],
                    'week_leads' => $stats['week_leads'],
                    'total_active' => $stats['total_active'],
                    'conversion_rate' => $stats['conversion_rate'],
                    'won_count' => $stats['won_count'],
                    'won_value' => $stats['won_value'],
                ],
            ],
        ]);
    }
}