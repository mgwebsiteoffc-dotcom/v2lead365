<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PipelineStage;
use Illuminate\Http\JsonResponse;

class ApiStageController extends Controller
{
    /**
     * GET /api/v1/stages
     */
    public function index(): JsonResponse
    {
        $apiToken = app('current_api_token');

        $stages = PipelineStage::where('organization_id', $apiToken->organization_id)
            ->orderBy('position')
            ->withCount(['leads' => fn($q) => $q->where('is_archived', false)])
            ->get()
            ->map(fn($stage) => [
                'id' => $stage->id,
                'name' => $stage->name,
                'color' => $stage->color,
                'position' => $stage->position,
                'is_won' => $stage->is_won,
                'is_lost' => $stage->is_lost,
                'leads_count' => $stage->leads_count,
            ]);

        return response()->json([
            'success' => true,
            'data' => $stages,
        ]);
    }
}