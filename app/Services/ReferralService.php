<?php

namespace App\Services;

use App\Jobs\SendReferralThankYouJob;
use App\Models\Activity;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\Referral;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Referral engine (prototype V3): the moment a deal is won the customer gets a
 * thank-you plus a personal link (lead365.in/r/CODE). Leads that arrive quoting
 * the code are tagged source = referral and attributed to that customer.
 */
class ReferralService
{
    public function __construct(protected LeadWhatsAppNotifier $whatsapp) {}

    /** The lead's personal referral link row (created on demand). */
    public function forLead(Lead $lead): Referral
    {
        $existing = Referral::where('lead_id', $lead->id)->first();

        if ($existing) {
            return $existing;
        }

        $letters = strtoupper((string) preg_replace('/[^A-Za-z]/', '', Str::before($lead->name . ' ', ' ')));
        $letters = Str::substr($letters !== '' ? $letters : 'REF', 0, 10);
        $code = $letters . $lead->id;

        while (Referral::where('code', $code)->exists()) {
            $code = $letters . $lead->id . strtoupper(Str::random(2));
        }

        return Referral::create([
            'organization_id' => $lead->organization_id,
            'lead_id' => $lead->id,
            'code' => $code,
            'link' => $this->urlFor($code),
        ]);
    }

    public function urlFor(string $code): string
    {
        try {
            return route('referral.redirect', ['code' => $code]);
        } catch (\Throwable) {
            return url('/r/' . $code);
        }
    }

    /** Public /r/{code}: count the click and hand back the wa.me URL to redirect to. */
    public function handleRedirect(string $code): ?string
    {
        $referral = Referral::where('code', strtoupper($code))->first();

        if (! $referral) {
            return null;
        }

        $referral->increment('clicks');
        $referral->update(['link' => $referral->link ?: $this->urlFor($referral->code)]);

        $organization = Organization::find($referral->organization_id);
        $account = $organization ? $this->whatsapp->accountFor($organization) : null;
        $number = preg_replace('/\D/', '', (string) ($account?->phone_number ?? ''));

        if ($number === '') {
            return url('/');
        }

        $referrer = $referral->lead?->name ?: 'a friend';

        return 'https://wa.me/' . $number . '?text=' . rawurlencode("Hi! I came through {$referrer}'s referral link. Ref: {$referral->code}");
    }

    /** Referral code quoted in an incoming WhatsApp message ("Ref: SHARMA4821") or Meta referral payload. */
    public function codeFromMessage(?string $content, array $referral = []): ?string
    {
        if ($content && preg_match('/\bref(?:erral)?\s*[:#]?\s*([A-Z0-9]{4,24})\b/i', $content, $m)) {
            return strtoupper($m[1]);
        }

        $sourceId = (string) ($referral['source_id'] ?? '');

        return $sourceId !== '' ? strtoupper($sourceId) : null;
    }

    /** Attribute a lead to a referrer. Returns the referral when the code matched. */
    public function applyToLead(Lead $lead, ?string $candidate): ?Referral
    {
        if (! $candidate || ! Schema::hasTable('referrals')) {
            return null;
        }

        $referral = Referral::where('organization_id', $lead->organization_id)
            ->where('code', strtoupper($candidate))
            ->where('lead_id', '!=', $lead->id)
            ->first();

        if (! $referral || $lead->referred_by_lead_id) {
            return null;
        }

        $tags = array_values(array_unique(array_merge($lead->tags ?? [], ['referral'])));
        $lead->update([
            'source' => 'referral',
            'referred_by_lead_id' => $referral->lead_id,
            'tags' => $tags,
        ]);

        $referral->increment('leads_count');

        try {
            Activity::create([
                'organization_id' => $lead->organization_id,
                'lead_id' => $lead->id,
                'user_id' => null,
                'type' => 'auto_notification',
                'content' => 'Referral lead — came through ' . ($referral->lead?->name ?: $referral->code) . ' (' . $referral->code . ')',
                'meta' => ['referral_id' => $referral->id, 'code' => $referral->code],
            ]);
        } catch (\Throwable) {
        }

        return $referral;
    }

    /** Stage moved to Won → make sure the link exists and WhatsApp the thank-you (queued). */
    public function onLeadWon(Lead $lead): void
    {
        if (! Schema::hasTable('referrals') || ! $lead->organization_id) {
            return;
        }

        try {
            SendReferralThankYouJob::dispatch($lead->id)->onQueue('default');
        } catch (\Throwable $e) {
            Log::warning('Referral thank-you could not be queued: ' . $e->getMessage());
        }
    }

    public function sendThankYou(Lead $lead): bool
    {
        $organization = Organization::find($lead->organization_id);

        if (! $organization) {
            return false;
        }

        $referral = $this->forLead($lead);
        $firstName = Str::before($lead->name . ' ', ' ');
        $text = "Thank you {$firstName} for choosing {$organization->name}! Know someone who is looking too? Share your personal link and we will take great care of them: {$referral->link}";

        $sent = $this->whatsapp->send($organization, (string) $lead->phone, $lead->name, $text, null, [], 'referrals', $this->leadAccount($lead));

        try {
            Activity::create([
                'organization_id' => $lead->organization_id,
                'lead_id' => $lead->id,
                'user_id' => null,
                'type' => 'auto_notification',
                'content' => $sent ? 'Referral link sent on WhatsApp: ' . $referral->link : 'Referral link created: ' . $referral->link . ' (WhatsApp not sent)',
                'meta' => ['referral_id' => $referral->id],
            ]);
        } catch (\Throwable) {
        }

        return $sent;
    }

    protected function leadAccount(Lead $lead): ?\App\Models\WhatsappAccount
    {
        $id = $lead->meta_data['whatsapp']['account_id'] ?? null;

        return $id ? \App\Models\WhatsappAccount::find($id) : null;
    }
}
