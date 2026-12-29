<?php

namespace App\Services;

use App\Jobs\SendJunkSignalJob;
use App\Models\AdsDoctorSetting;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Junk Shield (prototype "Ads Doctor"): screens every lead before a rep sees it.
 *   test number     00000 0000 / repeated digits / sequential digits   → junk
 *   velocity        same phone submitted 3+ times in 24h                → duplicate (first kept)
 *   duplicate       same phone already on an existing lead              → duplicate (merged, activity logged)
 *   out of area     city not in the owner's service areas               → nurture only (not junk)
 * Junk is also reported to Meta as a negative signal (LeadSpam) when CAPI is on.
 */
class JunkShieldService
{
    public function __construct(protected NotificationService $notifications) {}

    public function settings(User $owner): AdsDoctorSetting
    {
        return AdsDoctorSetting::firstOrCreate(['user_id' => $owner->id], ['block_test_numbers' => true, 'velocity_limit' => 3, 'anti_waste_enabled' => true]);
    }

    /**
     * Screen a lead. Safe to call before or after the lead is saved (uses the
     * phone and city only). Returns the decision; the caller applies it.
     *
     * @return array{junk: bool, reason: ?string, duplicate_of: ?int, nurture_only: bool, note: ?string}
     */
    public function screen(Lead $lead, ?User $owner = null): array
    {
        $owner ??= $this->ownerOf($lead);
        $settings = $owner ? $this->settings($owner) : null;
        $phone = preg_replace('/\D+/', '', (string) $lead->phone);

        $decision = ['junk' => false, 'reason' => null, 'duplicate_of' => null, 'nurture_only' => false, 'note' => null];

        if ($phone === '' || strlen($phone) < 8) {
            return ['junk' => true, 'reason' => 'invalid_number', 'duplicate_of' => null, 'nurture_only' => false, 'note' => 'Phone number missing or too short'] + $decision;
        }

        // 1. Test / pattern numbers
        if ($settings?->block_test_numbers ?? true) {
            if ($this->isPatternNumber($phone)) {
                return ['junk' => true, 'reason' => 'test_number', 'duplicate_of' => null, 'nurture_only' => false, 'note' => 'Test / pattern number ' . $this->mask($phone)] + $decision;
            }
        }

        // 2. Duplicate: same phone already on another lead (keep the oldest)
        $existing = Lead::where('organization_id', $lead->organization_id)
            ->where('id', '!=', $lead->id)
            ->where(function ($q) use ($phone) {
                $q->whereRaw("REGEXP_REPLACE(phone, '[^0-9]', '') = ?", [$phone]);
            })
            ->orderBy('id')
            ->first();

        if ($existing) {
            return ['junk' => false, 'reason' => 'duplicate', 'duplicate_of' => $existing->id, 'nurture_only' => false, 'note' => 'Same phone as lead #' . $existing->id . ' (' . ($existing->name ?? 'unnamed') . ')'] + $decision;
        }

        // 3. Velocity: the same phone several times in 24h
        $limit = max(2, (int) ($settings?->velocity_limit ?? 3));
        $recent = Lead::where('organization_id', $lead->organization_id)
            ->where('id', '!=', $lead->id)
            ->where('created_at', '>=', now()->subDay())
            ->whereRaw("REGEXP_REPLACE(phone, '[^0-9]', '') = ?", [$phone])
            ->count();

        if ($recent >= $limit) {
            return ['junk' => false, 'reason' => 'velocity', 'duplicate_of' => null, 'nurture_only' => true, 'note' => "Submitted {$recent}× in 24h — kept once, rest as nurture"] + $decision;
        }

        // 4. Out of service area
        $areas = array_map(fn ($a) => strtolower(trim((string) $a)), $settings?->service_areas ?? []);
        $city = strtolower(trim((string) $lead->city));

        if ($areas !== [] && $city !== '' && ! collect($areas)->contains(fn ($a) => $a !== '' && (str_contains($city, $a) || str_contains($a, $city)))) {
            return ['junk' => false, 'reason' => 'out_of_area', 'duplicate_of' => null, 'nurture_only' => true, 'note' => 'Location "' . $lead->city . '" is outside your service area'] + $decision;
        }

        return $decision;
    }

    /** Apply a screening decision to the lead and report junk to Meta. */
    public function apply(Lead $lead, ?array $decision = null): array
    {
        $decision ??= $this->screen($lead);

        $lead->forceFill([
            'is_junk' => (bool) $decision['junk'],
            'junk_reason' => $decision['reason'],
            'duplicate_of_lead_id' => $decision['duplicate_of'],
            'nurture_only' => (bool) $decision['nurture_only'],
        ])->save();

        if ($decision['reason']) {
            try {
                $lead->activities()->create([
                    'organization_id' => $lead->organization_id,
                    'user_id' => $this->ownerOf($lead)?->id,
                    'type' => 'auto_notification',
                    'content' => ($decision['junk'] ? '🛡 Junk Shield blocked this lead: ' : '🛡 Junk Shield: ') . ($decision['note'] ?? $decision['reason']),
                    'meta' => ['junk_shield' => $decision['reason']],
                ]);
            } catch (\Throwable) {
                // timeline is best-effort
            }
        }

        if ($decision['junk']) {
            SendJunkSignalJob::dispatch($lead->id)->onQueue('default');
        }

        return $decision;
    }

    /** Re-screen every lead of an organisation (after settings change). */
    public function rescreen(User $owner): array
    {
        $counts = ['junk' => 0, 'duplicate' => 0, 'nurture' => 0];

        Lead::where('organization_id', $owner->organization_id)->orderBy('id')->chunkById(200, function (Collection $leads) use (&$counts) {
            foreach ($leads as $lead) {
                $decision = $this->apply($lead);
                if ($decision['junk']) {
                    $counts['junk']++;
                } elseif ($decision['duplicate_of']) {
                    $counts['duplicate']++;
                } elseif ($decision['nurture_only']) {
                    $counts['nurture']++;
                }
            }
        });

        return $counts;
    }

    public function stats(?int $organizationId): array
    {
        $base = Lead::where('organization_id', $organizationId);

        return [
            'junk_today' => (clone $base)->where('is_junk', true)->where('created_at', '>=', today())->count(),
            'junk_week' => (clone $base)->where('is_junk', true)->where('created_at', '>=', now()->subWeek())->count(),
            'duplicates_week' => (clone $base)->whereNotNull('duplicate_of_lead_id')->where('created_at', '>=', now()->subWeek())->count(),
            'out_of_area_week' => (clone $base)->where('nurture_only', true)->where('junk_reason', 'out_of_area')->where('created_at', '>=', now()->subWeek())->count(),
            'reasons_today' => (clone $base)->where('is_junk', true)->where('created_at', '>=', today())->selectRaw('junk_reason as reason, COUNT(*) as total')->groupBy('junk_reason')->pluck('total', 'reason')->all(),
        ];
    }

    protected function isPatternNumber(string $phone): bool
    {
        $local = substr($phone, -10); // Indian mobile without country code

        return $local === str_repeat($local[0], 10)
            || in_array($local, ['0123456789', '1234567890', '9876543210', '0000000000', '9999999999'], true)
            || preg_match('/^(\d)\1{4,}/', $local) === 1      // 99999 00000 style
            || preg_match('/^(\d)\1{4,}0{4,}$/', $local) === 1
            || preg_match('/^[9]{2}[0Xx]{8}$/', $local) === 1;   // 98XXX X0000 test pattern
    }

    protected function mask(string $phone): string
    {
        return substr($phone, 0, 2) . str_repeat('X', max(0, strlen($phone) - 6)) . substr($phone, -4);
    }

    protected function ownerOf(Lead $lead): ?User
    {
        if (! $lead->organization_id) {
            return null;
        }

        return User::where('organization_id', $lead->organization_id)->whereIn('role', ['admin', 'manager'])->orderBy('id')->first();
    }
}
