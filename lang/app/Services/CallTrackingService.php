<?php

namespace App\Services;

use App\Models\CallLog;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class CallTrackingService
{
    /**
     * Log a manual call
     */
    public function logManualCall(
        int $organizationId,
        int $leadId,
        int $userId,
        array $data
    ): CallLog {
        $lead = Lead::findOrFail($leadId);

        $callLog = CallLog::create([
            'organization_id' => $organizationId,
            'lead_id' => $leadId,
            'user_id' => $userId,
            'to_number' => $lead->phone,
            'direction' => 'outbound',
            'status' => $data['status'] ?? 'completed',
            'duration' => $this->parseDuration($data['duration'] ?? '0:00'),
            'notes' => $data['notes'] ?? null,
            'provider' => 'manual',
            'started_at' => now(),
            'ended_at' => now(),
        ]);

        // Log activity on lead
        $lead->activities()->create([
            'organization_id' => $organizationId,
            'user_id' => $userId,
            'type' => 'call',
            'content' => $this->buildCallActivityContent($callLog, $data),
            'meta' => [
                'call_log_id' => $callLog->id,
                'duration' => $callLog->formatted_duration,
                'status' => $callLog->status,
            ],
        ]);

        // Update lead's last contacted
        $lead->update(['last_contacted_at' => now()]);

        return $callLog;
    }

    /**
     * Handle incoming webhook from Exotel (popular in India)
     */
    public function handleExotelWebhook(array $data): ?CallLog
    {
        Log::info('Exotel webhook received', $data);

        $callSid = $data['CallSid'] ?? $data['SID'] ?? null;
        $fromNumber = $this->cleanPhone($data['From'] ?? '');
        $toNumber = $this->cleanPhone($data['To'] ?? '');
        $status = $this->mapExotelStatus($data['Status'] ?? '');
        $duration = (int) ($data['RecordingDuration'] ?? $data['ConversationDuration'] ?? 0);
        $recordingUrl = $data['RecordingUrl'] ?? null;

        // Find or create call log
        $callLog = CallLog::updateOrCreate(
            ['call_sid' => $callSid],
            [
                'organization_id' => $this->findOrganizationByNumber($toNumber),
                'from_number' => $fromNumber,
                'to_number' => $toNumber,
                'direction' => 'inbound',
                'status' => $status,
                'duration' => $duration,
                'recording_url' => $recordingUrl,
                'provider' => 'exotel',
                'provider_data' => $data,
                'started_at' => now()->subSeconds($duration),
                'ended_at' => now(),
            ]
        );

        if (!$callLog->organization_id) {
            return $callLog;
        }

        // Match with lead by phone
        $lead = Lead::where('organization_id', $callLog->organization_id)
            ->where('phone', $fromNumber)
            ->latest()
            ->first();

        if ($lead) {
            $callLog->update(['lead_id' => $lead->id]);
            $lead->update(['last_contacted_at' => now()]);

            $lead->activities()->create([
                'organization_id' => $callLog->organization_id,
                'user_id' => null,
                'type' => 'call',
                'content' => " Inbound call from {$fromNumber} — {$callLog->formatted_duration} — " . ucfirst($status),
                'meta' => ['call_log_id' => $callLog->id, 'provider' => 'exotel'],
            ]);
        } else {
            // New lead from call!
            $this->createLeadFromCall($callLog, $fromNumber);
        }

        return $callLog;
    }

    /**
     * Handle Knowlarity webhook
     */
    public function handleKnowlarityWebhook(array $data): ?CallLog
    {
        Log::info('Knowlarity webhook received', $data);

        $callSid = $data['call_id'] ?? $data['uuid'] ?? null;
        $fromNumber = $this->cleanPhone($data['caller_id'] ?? $data['from'] ?? '');
        $toNumber = $this->cleanPhone($data['called_number'] ?? $data['to'] ?? '');
        $status = $this->mapKnowlarityStatus($data['call_status'] ?? $data['status'] ?? '');
        $duration = (int) ($data['duration'] ?? $data['talk_time'] ?? 0);
        $recordingUrl = $data['recording_url'] ?? null;

        $orgId = $this->findOrganizationByNumber($toNumber);

        $callLog = CallLog::updateOrCreate(
            ['call_sid' => $callSid],
            [
                'organization_id' => $orgId,
                'from_number' => $fromNumber,
                'to_number' => $toNumber,
                'direction' => 'inbound',
                'status' => $status,
                'duration' => $duration,
                'recording_url' => $recordingUrl,
                'provider' => 'knowlarity',
                'provider_data' => $data,
                'started_at' => now()->subSeconds($duration),
                'ended_at' => now(),
            ]
        );

        if ($orgId) {
            $lead = Lead::where('organization_id', $orgId)
                ->where('phone', $fromNumber)
                ->latest()->first();

            if ($lead) {
                $callLog->update(['lead_id' => $lead->id]);
                $lead->update(['last_contacted_at' => now()]);

                $lead->activities()->create([
                    'organization_id' => $orgId,
                    'user_id' => null,
                    'type' => 'call',
                    'content' => " Inbound call — {$callLog->formatted_duration} — " . ucfirst($status),
                    'meta' => ['call_log_id' => $callLog->id, 'provider' => 'knowlarity'],
                ]);
            } else {
                $this->createLeadFromCall($callLog, $fromNumber);
            }
        }

        return $callLog;
    }

    /**
     * Handle Mcube webhook
     */
    public function handleMcubeWebhook(array $data): ?CallLog
    {
        Log::info('Mcube webhook received', $data);

        $callSid = $data['Call-Id'] ?? $data['call_id'] ?? null;
        $fromNumber = $this->cleanPhone($data['callerNumber'] ?? $data['caller_number'] ?? '');
        $toNumber = $this->cleanPhone($data['dialedNumber'] ?? $data['dialed_number'] ?? '');
        $status = $this->mapMcubeStatus($data['status'] ?? $data['callStatus'] ?? '');
        $duration = (int) ($data['duration'] ?? $data['billsec'] ?? 0);
        $recordingUrl = $data['recordingurl'] ?? $data['recording_url'] ?? null;

        $orgId = $this->findOrganizationByNumber($toNumber);

        $callLog = CallLog::updateOrCreate(
            ['call_sid' => $callSid ?? 'mcube_' . time()],
            [
                'organization_id' => $orgId,
                'from_number' => $fromNumber,
                'to_number' => $toNumber,
                'direction' => 'inbound',
                'status' => $status,
                'duration' => $duration,
                'recording_url' => $recordingUrl,
                'provider' => 'mcube',
                'provider_data' => $data,
                'started_at' => now()->subSeconds($duration),
                'ended_at' => now(),
            ]
        );

        if ($orgId) {
            $lead = Lead::where('organization_id', $orgId)
                ->where('phone', $fromNumber)
                ->latest()->first();

            if ($lead) {
                $callLog->update(['lead_id' => $lead->id]);
                $lead->update(['last_contacted_at' => now()]);

                $lead->activities()->create([
                    'organization_id' => $orgId,
                    'user_id' => null,
                    'type' => 'call',
                    'content' => " Inbound call — {$callLog->formatted_duration} — " . ucfirst($status),
                    'meta' => ['call_log_id' => $callLog->id, 'provider' => 'mcube'],
                ]);
            } else {
                $this->createLeadFromCall($callLog, $fromNumber);
            }
        }

        return $callLog;
    }

    /**
     * Create a new lead from an unknown inbound call
     */
    protected function createLeadFromCall(CallLog $callLog, string $phone): ?Lead
    {
        if (!$callLog->organization_id || empty($phone)) {
            return null;
        }

        try {
            $leadService = app(LeadService::class);

            $lead = $leadService->createLead($callLog->organization_id, [
                'name' => 'Caller ' . $phone,
                'phone' => $phone,
                'source' => 'other',
                'source_form_name' => 'Inbound Call',
                'notes' => 'Lead created from inbound call via ' . $callLog->provider,
            ]);

            $callLog->update(['lead_id' => $lead->id]);

            Log::info('New lead created from inbound call', [
                'lead_id' => $lead->id,
                'phone' => $phone,
                'call_log_id' => $callLog->id,
            ]);

            return $lead;
        } catch (\Exception $e) {
            Log::error('Failed to create lead from call', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Get call statistics for organization
     */
    public function getCallStats(int $organizationId, string $period = 'month'): array
    {
        $startDate = match ($period) {
            'today' => now()->startOfDay(),
            'week' => now()->startOfWeek(),
            'month' => now()->startOfMonth(),
            default => now()->startOfMonth(),
        };

        $query = CallLog::where('organization_id', $organizationId)
            ->where('created_at', '>=', $startDate);

        $total = (clone $query)->count();
        $completed = (clone $query)->where('status', 'completed')->count();
        $missed = (clone $query)->whereIn('status', ['no_answer', 'busy', 'canceled'])->count();
        $inbound = (clone $query)->where('direction', 'inbound')->count();
        $outbound = (clone $query)->where('direction', 'outbound')->count();

        $totalDuration = (clone $query)->where('status', 'completed')->sum('duration');
        $avgDuration = $completed > 0 ? intdiv($totalDuration, $completed) : 0;

        // Call trend (last 7 days)
        $trend = CallLog::where('organization_id', $organizationId)
            ->where('created_at', '>=', now()->subDays(7))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date')
            ->toArray();

        // Best performing agents
        $agentStats = CallLog::where('organization_id', $organizationId)
            ->where('created_at', '>=', $startDate)
            ->where('status', 'completed')
            ->whereNotNull('user_id')
            ->selectRaw('user_id, COUNT(*) as calls, SUM(duration) as total_duration')
            ->groupBy('user_id')
            ->orderByDesc('calls')
            ->take(5)
            ->with('user')
            ->get()
            ->map(fn($s) => [
                'user' => $s->user?->name ?? 'Unknown',
                'calls' => $s->calls,
                'avg_duration' => $s->calls > 0 ? intdiv($s->total_duration, $s->calls) : 0,
            ])->toArray();

        return [
            'total' => $total,
            'completed' => $completed,
            'missed' => $missed,
            'inbound' => $inbound,
            'outbound' => $outbound,
            'connection_rate' => $total > 0 ? round(($completed / $total) * 100, 1) : 0,
            'avg_duration' => $avgDuration,
            'avg_duration_formatted' => $this->formatDuration($avgDuration),
            'total_duration_formatted' => $this->formatDuration($totalDuration),
            'trend' => $trend,
            'agent_stats' => $agentStats,
        ];
    }

    /**
     * Find organization by tracking number
     */
    protected function findOrganizationByNumber(string $number): ?int
    {
        $tracking = \App\Models\CallTrackingNumber::where('tracking_number', $number)
            ->where('is_active', true)
            ->first();

        if ($tracking) {
            $tracking->increment('total_calls');
            return $tracking->organization_id;
        }

        // Try org phone number
        $org = Organization::where('phone', $number)->first();
        return $org?->id;
    }

    /**
     * Build call activity content
     */
    protected function buildCallActivityContent(CallLog $callLog, array $data): string
    {
        $icon = $callLog->status === 'completed' ? 'check-circle' : 'phone';
        $status = ucfirst($callLog->status);
        $duration = $callLog->formatted_duration;

        $content = "{$icon} Call logged — {$status}";

        if ($callLog->status === 'completed' && $callLog->duration > 0) {
            $content .= " ({$duration})";
        }

        if (!empty($data['notes'])) {
            $content .= "\n " . $data['notes'];
        }

        return $content;
    }

    /**
     * Parse duration string (mm:ss) to seconds
     */
    protected function parseDuration(string $duration): int
    {
        if (is_numeric($duration)) {
            return (int) $duration;
        }

        $parts = explode(':', $duration);
        if (count($parts) === 2) {
            return ((int) $parts[0] * 60) + (int) $parts[1];
        }
        if (count($parts) === 3) {
            return ((int) $parts[0] * 3600) + ((int) $parts[1] * 60) + (int) $parts[2];
        }

        return 0;
    }

    /**
     * Format duration seconds to mm:ss
     */
    protected function formatDuration(int $seconds): string
    {
        if ($seconds <= 0) return '0:00';
        $minutes = intdiv($seconds, 60);
        $secs = $seconds % 60;
        return "{$minutes}:" . str_pad($secs, 2, '0', STR_PAD_LEFT);
    }

    /**
     * Clean phone number
     */
    protected function cleanPhone(string $phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (str_starts_with($phone, '91') && strlen($phone) === 12) {
            $phone = substr($phone, 2);
        }
        if (str_starts_with($phone, '0') && strlen($phone) === 11) {
            $phone = substr($phone, 1);
        }
        return $phone;
    }

    /**
     * Status mapping for Exotel
     */
    protected function mapExotelStatus(string $status): string
    {
        return match (strtolower($status)) {
            'completed', 'connected' => 'completed',
            'failed', 'network-failure' => 'failed',
            'busy', 'engaged' => 'busy',
            'no-answer', 'no_answer' => 'no_answer',
            'canceled', 'cancelled' => 'canceled',
            'in-progress', 'in_progress' => 'in_progress',
            'ringing' => 'ringing',
            default => 'completed',
        };
    }

    /**
     * Status mapping for Knowlarity
     */
    protected function mapKnowlarityStatus(string $status): string
    {
        return match (strtolower($status)) {
            'answered', 'completed', 'success' => 'completed',
            'failed', 'failure' => 'failed',
            'busy' => 'busy',
            'no-answer', 'unanswered', 'noanswer' => 'no_answer',
            'cancelled', 'canceled' => 'canceled',
            default => 'completed',
        };
    }

    /**
     * Status mapping for Mcube
     */
    protected function mapMcubeStatus(string $status): string
    {
        return match (strtolower($status)) {
            'answer', 'answered', 'completed' => 'completed',
            'noanswer', 'no answer', 'no-answer' => 'no_answer',
            'busy' => 'busy',
            'failed', 'fail' => 'failed',
            'cancel', 'cancelled' => 'canceled',
            default => 'completed',
        };
    }
}