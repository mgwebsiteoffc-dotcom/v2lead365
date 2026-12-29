<?php

namespace App\Services;

use App\Jobs\SyncAudiencesJob;
use App\Models\AdsDoctorSetting;
use App\Models\Lead;
use App\Models\MetaConversionEvent;
use App\Models\MetaIntegration;
use App\Models\User;
use App\Models\WhatsappAccount;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Lead Sync Health Monitor (prototype "Ads Doctor"): one check per channel
 * that brings leads in. A channel that goes silent is the most expensive
 * failure in the business, so new failures also notify the owner.
 */
class SyncHealthService
{
    /** @var array<int, array<string, mixed>> */
    protected array $results = [];

    public function __construct(protected JunkShieldService $junk, protected NotificationService $notifications) {}

    public function check(User $owner, bool $notify = true): array
    {
        $org = $owner->organization_id;
        $this->results = [];

        // 1. Meta lead ads webhook — last Meta lead received
        $lastMetaLead = Lead::where('organization_id', $org)->where('source', 'meta_ad')->max('created_at');
        $this->add('meta_webhook', 'Meta Lead Ads webhook', $lastMetaLead ? 'Last lead received ' . Carbon::parse($lastMetaLead)->diffForHumans() : 'No Meta leads yet', $lastMetaLead ? $this->age($lastMetaLead, 48) : 'warn', $lastMetaLead);

        // 2. Facebook Page token expiry
        $integration = MetaIntegration::where('organization_id', $org)->where('is_active', true)->orderByDesc('id')->first();
        $expires = $integration?->token_expires_at;
        $days = $expires ? (int) now()->diffInDays($expires, false) : null;
        $this->add('page_token', 'Facebook Page token', $integration ? ($expires ? 'Expires ' . $expires->diffForHumans() . ' (' . ($integration->page_name ?? 'Page') . ')' : 'No expiry recorded') : 'Meta not connected', ! $integration ? 'warn' : ($days !== null && $days < 10 ? ($days < 2 ? 'fail' : 'warn') : 'ok'), $expires);

        // 3. WhatsApp WABA webhook + quality
        $account = WhatsappAccount::where('user_id', $owner->id)->orderByDesc('id')->first();
        $this->add('whatsapp', 'WhatsApp Business (WABA) webhook', $account ? ($account->status . ' · quality ' . ($account->quality_rating ?? '—')) : 'WhatsApp number not connected', $account && $account->isConnected() ? 'ok' : 'warn', $account?->connected_at);

        // 4. Conversions API — last event sent
        $lastEvent = Schema::hasTable('meta_conversion_events') ? MetaConversionEvent::where('organization_id', $org)->where('status', 'sent')->max('sent_at') : null;
        $this->add('capi', 'Conversions API (CAPI)', $lastEvent ? 'Last event sent ' . Carbon::parse($lastEvent)->diffForHumans() : 'No event sent yet', $lastEvent ? $this->age($lastEvent, 72) : 'warn', $lastEvent);

        // 5. Website popups / forms
        $lastForm = Lead::where('organization_id', $org)->whereIn('source', ['lead_form', 'entry_popup', 'exit_popup', 'website'])->max('created_at');
        $this->add('website', 'Website popup / forms', $lastForm ? 'Last lead ' . Carbon::parse($lastForm)->diffForHumans() : 'No website leads yet', $lastForm ? $this->age($lastForm, 72) : 'warn', $lastForm);

        $settings = $this->junk->settings($owner);
        $previous = collect($settings->health ?? [])->keyBy('key');
        $settings->forceFill(['health' => $this->results, 'health_checked_at' => now()])->save();

        if ($notify) {
            foreach ($this->results as $result) {
                if ($result['status'] === 'fail' && ($previous[$result['key']]['status'] ?? null) !== 'fail') {
                    $this->notifications->send($owner, '⚠️ ' . $result['name'] . ' needs attention', $result['detail'], 'sync_health', route('ads-doctor.index'));
                }
            }
        }

        return ['checks' => $this->results, 'status' => $this->overall(), 'checked_at' => now()->toDateTimeString()];
    }

    public function overall(): string
    {
        $statuses = array_column($this->results, 'status');

        return in_array('fail', $statuses, true) ? 'fail' : (in_array('warn', $statuses, true) ? 'warn' : 'ok');
    }

    protected function add(string $key, string $name, string $detail, string $status, mixed $at): void
    {
        $this->results[] = ['key' => $key, 'name' => $name, 'detail' => $detail, 'status' => $status, 'at' => $at instanceof Carbon ? $at->toIso8601String() : ($at ?: null)];
    }

    protected function age(string $datetime, int $warnAfterHours): string
    {
        $hours = (int) Carbon::parse($datetime)->diffInHours(now());

        return $hours > $warnAfterHours * 2 ? 'fail' : ($hours > $warnAfterHours ? 'warn' : 'ok');
    }
}
