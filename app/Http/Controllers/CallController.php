<?php

namespace App\Http\Controllers;

use App\Models\CallLog;
use App\Models\CallTrackingNumber;
use App\Models\Lead;
use App\Services\CallTrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CallController extends Controller
{
    public function __construct(
        protected CallTrackingService $callService
    ) {}

    /**
     * Call logs list
     */
    public function index(Request $request): View
    {
        $orgId = $this->organizationId();

        $query = CallLog::where('organization_id', $orgId)
            ->with(['lead', 'user'])
            ->latest();

        if ($request->filled('lead')) {
            $query->where('lead_id', (int) $request->input('lead'));
        }
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        if ($request->has('direction')) {
            $query->where('direction', $request->direction);
        }
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('from_number', 'like', "%{$search}%")
                  ->orWhere('to_number', 'like', "%{$search}%")
                  ->orWhereHas('lead', fn($l) => $l->where('name', 'like', "%{$search}%"));
            });
        }

        $callLogs = $query->paginate(25)->withQueryString();
        $stats = $this->callService->getCallStats($orgId, $request->get('period', 'month'));

        $trackingNumbers = CallTrackingNumber::where('organization_id', $orgId)
            ->where('is_active', true)
            ->get();

        $teamMembers = \App\Models\User::where('organization_id', $orgId)
            ->where('is_active', true)
            ->get();

        return view('calls.index', compact('callLogs', 'stats', 'trackingNumbers', 'teamMembers'));
    }

    /**
     * Log a manual call
     */
    public function logCall(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'lead_id' => 'required|exists:leads,id',
            'status' => 'required|in:completed,failed,no_answer,busy,canceled',
            'duration' => 'nullable|string',
            'notes' => 'nullable|string|max:2000',
        ]);

        $lead = Lead::where('id', $request->lead_id)
            ->where('organization_id', $this->organizationId())
            ->firstOrFail();

        $callLog = $this->callService->logManualCall(
            $this->organizationId(),
            $lead->id,
            auth()->id(),
            $request->only(['status', 'duration', 'notes'])
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Call logged successfully.',
                'data' => [
                    'id' => $callLog->id,
                    'status' => $callLog->status,
                    'duration' => $callLog->formatted_duration,
                ],
            ]);
        }

        return back()->with('success', 'Call logged successfully.');
    }

    /**
     * Update call notes
     */
    public function updateNotes(Request $request, CallLog $callLog): RedirectResponse
    {
        if ($callLog->organization_id !== $this->organizationId()) {
            abort(403);
        }

        $request->validate(['notes' => 'nullable|string|max:2000']);

        $callLog->update(['notes' => $request->notes]);

        return back()->with('success', 'Call notes updated.');
    }

    /**
     * Click-to-Call: initiate call
     */
    public function initiateCall(Request $request): JsonResponse
    {
        $request->validate([
            'lead_id' => 'required|exists:leads,id',
            'provider' => 'required|in:exotel,knowlarity,mcube,manual',
        ]);

        $lead = Lead::where('id', $request->lead_id)
            ->where('organization_id', $this->organizationId())
            ->firstOrFail();

        if (empty($lead->phone)) {
            return response()->json(['success' => false, 'message' => 'No phone number for this lead.'], 422);
        }

        $provider = $request->provider;

        try {
            $result = match ($provider) {
                'exotel' => $this->initiateExotelCall($lead, auth()->user()),
                'knowlarity' => $this->initiateKnowlarityCall($lead, auth()->user()),
                'mcube' => $this->initiateMcubeCall($lead, auth()->user()),
                'manual' => ['success' => true, 'message' => 'Use phone to call: ' . $lead->phone, 'phone' => $lead->phone],
                default => throw new \Exception('Unknown provider'),
            };

            if ($result['success'] ?? false) {
                // Log the call initiation
                CallLog::create([
                    'organization_id' => $this->organizationId(),
                    'lead_id' => $lead->id,
                    'user_id' => auth()->id(),
                    'to_number' => $lead->phone,
                    'direction' => 'outbound',
                    'status' => 'initiated',
                    'provider' => $provider,
                    'started_at' => now(),
                ]);
            }

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to initiate call: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Exotel Click-to-Call
     */
    protected function initiateExotelCall(Lead $lead, \App\Models\User $user): array
    {
        $apiKey = config('services.exotel.api_key');
        $apiToken = config('services.exotel.api_token');
        $sid = config('services.exotel.sid');
        $callerId = config('services.exotel.caller_id');

        if (!$apiKey || !$apiToken || !$sid) {
            return ['success' => false, 'message' => 'Exotel not configured'];
        }

        $response = \Illuminate\Support\Facades\Http::withBasicAuth($apiKey, $apiToken)
            ->asForm()
            ->post("https://api.exotel.com/v1/Accounts/{$sid}/Calls/connect", [
                'From' => $user->phone,
                'To' => $lead->phone,
                'CallerId' => $callerId,
                'StatusCallback' => route('calls.webhook.exotel'),
            ]);

        if ($response->successful()) {
            return [
                'success' => true,
                'message' => 'Call connecting to ' . $user->phone,
                'call_sid' => $response->json()['RestcommCall']['Sid'] ?? null,
            ];
        }

        return [
            'success' => false,
            'message' => 'Exotel call failed: ' . $response->body(),
        ];
    }

    /**
     * Knowlarity Click-to-Call
     */
    protected function initiateKnowlarityCall(Lead $lead, \App\Models\User $user): array
    {
        $apiKey = config('services.knowlarity.api_key');
        $srNumber = config('services.knowlarity.sr_number');

        if (!$apiKey || !$srNumber) {
            return ['success' => false, 'message' => 'Knowlarity not configured'];
        }

        $response = \Illuminate\Support\Facades\Http::withHeaders([
            'x-api-key' => $apiKey,
            'Authorization' => config('services.knowlarity.account_id'),
        ])->post('https://kpi.knowlarity.com/Basic/v1/account/call/makecall', [
            'k_number' => $srNumber,
            'agent_number' => '+91' . $user->phone,
            'customer_number' => '+91' . $lead->phone,
        ]);

        if ($response->successful()) {
            return [
                'success' => true,
                'message' => 'Knowlarity call initiated',
            ];
        }

        return ['success' => false, 'message' => 'Knowlarity call failed'];
    }

    /**
     * Mcube Click-to-Call
     */
    protected function initiateMcubeCall(Lead $lead, \App\Models\User $user): array
    {
        $apiKey = config('services.mcube.api_key');
        $callerNumber = config('services.mcube.caller_number');

        if (!$apiKey) {
            return ['success' => false, 'message' => 'Mcube not configured'];
        }

        $url = "https://www.mcube.in/queuedial.php?CallTo={$lead->phone}&delnotype=0&delno={$user->phone}&callerid={$callerNumber}&api_key={$apiKey}";
        $response = \Illuminate\Support\Facades\Http::get($url);

        if ($response->successful()) {
            return ['success' => true, 'message' => 'Mcube call initiated'];
        }

        return ['success' => false, 'message' => 'Mcube call failed'];
    }

    /**
     * Manage tracking numbers
     */
    public function trackingNumbers(): View
    {
        $numbers = CallTrackingNumber::where('organization_id', $this->organizationId())->get();
        return view('calls.tracking-numbers', compact('numbers'));
    }

    /**
     * Add tracking number
     */
    public function addTrackingNumber(Request $request): RedirectResponse
    {
        $request->validate([
            'tracking_number' => 'required|string|max:20',
            'forward_to_number' => 'required|string|max:20',
            'label' => 'nullable|string|max:100',
            'source_tag' => 'nullable|string|max:50',
        ]);

        CallTrackingNumber::create([
            'organization_id' => $this->organizationId(),
            'tracking_number' => $request->tracking_number,
            'forward_to_number' => $request->forward_to_number,
            'label' => $request->label,
            'source_tag' => $request->source_tag,
            'provider' => 'manual',
            'is_active' => true,
        ]);

        return back()->with('success', 'Tracking number added.');
    }

    /**
     * Delete tracking number
     */
    public function deleteTrackingNumber(CallTrackingNumber $number): RedirectResponse
    {
        if ($number->organization_id !== $this->organizationId()) abort(403);

        $number->delete();
        return back()->with('success', 'Tracking number removed.');
    }
}