<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\MetaIntegration;
use App\Models\RetargetingAudience;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Anti-waste and retargeting audiences (prototype "Ads Doctor" + "Auto
 * Retargeting Audiences"): keeps Meta custom audiences in sync from CRM state.
 *
 * Phones are normalised to E.164 (+91…) and SHA-256 hashed before upload, as
 * Meta requires. Won customers and open pipeline leads form one exclusion
 * audience; each retargeting rule forms its own inclusion audience.
 */
class MetaAudienceService
{
    protected string $baseUrl;
    protected string $version;

    /** @var array<int, string> */
    protected array $log = [];

    public function __construct()
    {
        $this->baseUrl = rtrim(config('leadflow.meta.base_url', 'https://graph.facebook.com'), '/');
        $this->version = config('leadflow.meta.api_version', 'v27.0');
    }

    /** Make sure the default audience rows exist for an owner. */
    public function syncDefaults(User $owner): void
    {
        foreach (RetargetingAudience::RULES as $key => $rule) {
            RetargetingAudience::firstOrCreate(
                ['user_id' => $owner->id, 'key' => $key],
                ['name' => $rule['name'], 'description' => $rule['description'], 'window_days' => $rule['window_days'], 'est_cpl' => $this->estimateCpl($key)],
            );
        }
    }

    /** Sync every enabled audience + the exclusion audience for an owner. */
    public function syncAll(User $owner, ?AdsDoctorSetting $settings = null): array
    {
        $this->syncDefaults($owner);
        $settings ??= app(JunkShieldService::class)->settings($owner);

        $token = $this->token($owner);
        $adAccount = $this->adAccount($owner);

        if (! $token || ! $adAccount) {
            return ['ok' => false, 'error' => 'Connect your Meta ad account under WhatsApp / Meta settings first.', 'log' => []];
        }

        $this->log = [];
        $total = 0;

        // 1. Exclusion audience: won customers + open pipeline (anti-waste).
        if ($settings->anti_waste_enabled) {
            $exclude = $this->leadSet($owner, fn ($q) => $q->whereHas('stage', fn ($s) => $s->where('is_won', true)))
                ->merge($this->leadSet($owner, fn ($q) => $q->whereHas('stage', fn ($s) => $s->where('is_won', false)->where('is_lost', false))))
                ->unique('id');
            $junk = $this->leadSet($owner, fn ($q) => $q->where('is_junk', true));
            $hashes = $exclude->map(fn (Lead $l) => $this->hashPhone($l))->merge($junk->map(fn (Lead $l) => $this->hashPhone($l)))->filter()->unique()->values()->all();

            $id = $this->ensureAudience($token, $adAccount, 'Lead365 — Exclude: Won + Open pipeline + Junk', 'Lead365 anti-waste audience: people already in your CRM and known junk.');
            $result = $this->replaceUsers($token, $id, $hashes);
            $this->log[] = 'Exclusion audience: ' . count($hashes) . ' hashed phones → ' . ($result ? 'synced' : 'failed');
            $total += count($hashes);
        }

        // 2. Retargeting audiences.
        foreach (RetargetingAudience::where('user_id', $owner->id)->get() as $audience) {
            if (! $audience->enabled) {
                continue;
            }

            $leads = $this->audienceLeads($owner, $audience);
            $hashes = $leads->map(fn (Lead $l) => $this->hashPhone($l))->filter()->unique()->values()->all();

            $audience->meta_audience_id = $this->ensureAudience($token, $adAccount, 'Lead365 — ' . $audience->name, $audience->description ?: $audience->name, $audience->meta_audience_id);
            $ok = $this->replaceUsers($token, $audience->meta_audience_id, $hashes);
            $audience->forceFill(['size' => count($hashes), 'last_synced_at' => now()])->save();

            $this->log[] = $audience->name . ': ' . count($hashes) . ' people → ' . ($ok ? 'synced' : 'failed');
            $total += count($hashes);
        }

        $settings->forceFill(['last_audience_sync_at' => now(), 'audience_sync_log' => array_slice($this->log, -12)])->save();

        return ['ok' => true, 'total' => $total, 'log' => $this->log];
    }

    /** Leads that match an audience rule right now. */
    public function audienceLeads(User $owner, RetargetingAudience $audience)
    {
        $since = now()->subDays((int) $audience->window_days);

        return $this->leadSet($owner, function ($q) use ($audience, $since) {
            $q->where('is_junk', false)->where('created_at', '>=', $since);

            switch ($audience->key) {
                case 'pricing_viewers':
                    $q->where(function ($x) {
                        $x->where('utm_campaign', 'like', '%pric%')->orWhere('landing_page_url', 'like', '%pric%')
                            ->orWhereHas('signals', fn ($s) => $s->where('key', 'pricing_revisit'));
                    });
                    break;
                case 'brochure_clickers':
                    $q->whereHas('signals', fn ($s) => $s->whereIn('key', ['brochure_clicked', 'price_list_downloaded']));
                    break;
                case 'visited_not_won':
                    $q->whereHas('signals', fn ($s) => $s->where('key', 'visit_booked'))
                        ->whereDoesntHave('signals', fn ($s) => $s->where('key', 'flow_completed'))
                        ->whereHas('stage', fn ($s) => $s->where('is_won', false));
                    break;
                case 'no_shows':
                    $q->whereHas('signals', fn ($s) => $s->where('key', 'visit_booked'))
                        ->whereHas('stage', fn ($s) => $s->where('is_lost', false)->where('is_won', false))
                        ->whereDoesntHave('signals', fn ($s) => $s->where('key', 'flow_completed'));
                    break;
                case 'breakup_repliers':
                    $q->whereHas('signals', fn ($s) => $s->where('key', 'breakup_reply'));
                    break;
                case 'hot_not_won':
                    $q->where('lead_score', '>=', 70)->whereHas('stage', fn ($s) => $s->where('is_won', false));
                    break;
            }
        });
    }

    /** Leads (non-junk, with a phone) for an owner's organisation, with a callback. */
    protected function leadSet(User $owner, ?\Closure $callback = null)
    {
        $query = Lead::where('organization_id', $owner->organization_id)->whereNotNull('phone')->where('phone', '!=', '');

        if ($callback) {
            $callback($query);
        }

        return $query->get();
    }

    /** SHA-256 of the E.164 phone — what Meta expects in a customer-list audience. */
    public function hashPhone(Lead $lead): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $lead->phone);

        if ($digits === '' || strlen($digits) < 8) {
            return null;
        }

        // Indian numbers: normalise to +91 + 10 digits.
        if (strlen($digits) === 10) {
            $digits = '91' . $digits;
        } elseif (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = '91' . substr($digits, 1);
        }

        return hash('sha256', '+' . $digits);
    }

    protected function ensureAudience(string $token, string $adAccount, string $name, string $description, ?string $existingId = null): ?string
    {
        if ($existingId) {
            return $existingId;
        }

        // Re-use an audience with the same name when one exists.
        $search = Http::get($this->baseUrl . '/' . $this->version . '/act_' . $adAccount . '/customaudiences', [
            'access_token' => $token, 'fields' => 'id,name', 'limit' => 200,
        ]);

        foreach ($search->json('data', []) as $audience) {
            if (($audience['name'] ?? '') === $name) {
                return $audience['id'];
            }
        }

        $create = Http::post($this->baseUrl . '/' . $this->version . '/act_' . $adAccount . '/customaudiences', [
            'access_token' => $token, 'name' => $name, 'description' => $description,
            'subtype' => 'CUSTOM', 'customer_file_source' => 'USER_PROVIDED_ONLY',
        ]);

        if (! $create->successful()) {
            $this->log[] = 'Could not create audience "' . $name . '": ' . ($create->json('error.message') ?? 'unknown error');
            Log::channel('meta')->warning('Custom audience create failed', ['response' => $create->json()]);

            return null;
        }

        return $create->json('id');
    }

    protected function replaceUsers(string $token, ?string $audienceId, array $hashes): bool
    {
        if (! $audienceId) {
            return false;
        }

        try {
            // Clear, then add — keeps the audience an exact mirror of the rule.
            Http::delete($this->baseUrl . '/' . $this->version . '/' . $audienceId . '/users', [
                'access_token' => $token, 'payload' => ['schema' => ['PHONE']], 'batch_size' => 1,
            ]);
        } catch (\Throwable) {
        }

        foreach (array_chunk(array_values($hashes), 5000) as $chunk) {
            $response = Http::post($this->baseUrl . '/' . $this->version . '/' . $audienceId . '/users', [
                'access_token' => $token,
                'payload' => ['schema' => ['PHONE'], 'data' => array_map(fn ($h) => [$h], $chunk)],
            ]);

            if (! $response->successful()) {
                $this->log[] = 'Audience ' . $audienceId . ' upload failed: ' . ($response->json('error.message') ?? 'unknown error');

                return false;
            }
        }

        return true;
    }

    protected function token(User $owner): ?string
    {
        $integration = MetaIntegration::where('organization_id', $owner->organization_id)->where('is_active', true)->orderByDesc('id')->first();

        return $integration ? app(MetaService::class)->getUserAccessToken($integration) : null;
    }

    protected function adAccount(User $owner): ?string
    {
        $integration = MetaIntegration::where('organization_id', $owner->organization_id)->where('is_active', true)->orderByDesc('id')->first();

        $id = $integration?->selected_ad_account_id ?: $integration?->ad_account_id;

        return $id ? preg_replace('/\D+/', '', $id) : null;
    }

    protected function estimateCpl(string $key): int
    {
        return ['breakup_repliers' => 76, 'pricing_viewers' => 88, 'no_shows' => 95, 'brochure_clickers' => 102, 'visited_not_won' => 118, 'hot_not_won' => 80][$key] ?? 100;
    }
}
