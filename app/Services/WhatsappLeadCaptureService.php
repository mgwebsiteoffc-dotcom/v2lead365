<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\Message;
use App\Models\WhatsappAccount;
use App\Models\WhatsappClick;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class WhatsappLeadCaptureService
{
    public function __construct(private LeadService $leadService)
    {
    }

    /**
     * Turn an inbound WhatsApp conversation into a CRM lead. The capture is
     * intentionally best-effort so a full CRM plan or an unavailable lead
     * table never prevents the WhatsApp conversation from being stored.
     */
    public function capture(
        WhatsappAccount $account,
        Contact $contact,
        Message $message,
        array $messageData,
        ?string $clickCode = null
    ): ?Lead {
        try {
            $lead = $this->captureLead($account, $contact, $message, $messageData, $clickCode);

            // Prototype V3 referral engine: "Ref: SHARMA4821" in the first message (or Meta's
            // referral.source_id from a wa.me link) attributes the lead to the referring customer.
            if ($lead) {
                $code = app(\App\Services\ReferralService::class)->codeFromMessage((string) $message->content, is_array($messageData['referral'] ?? null) ? $messageData['referral'] : []);

                if ($code) {
                    app(\App\Services\ReferralService::class)->applyToLead($lead, $code);
                }
            }

            return $lead;
        } catch (Throwable $exception) {
            Log::channel('whatsapp')->warning('Could not create or update CRM lead from WhatsApp enquiry', [
                'account_id' => $account->id,
                'contact_id' => $contact->id,
                'message_id' => $message->id,
                'error' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    private function captureLead(
        WhatsappAccount $account,
        Contact $contact,
        Message $message,
        array $messageData,
        ?string $clickCode
    ): ?Lead {
        $user = $account->user;
        $organizationId = (int) ($user?->organization_id ?? 0);
        $phone = $this->normalizeLeadPhone($contact->full_phone);

        if (!$organizationId || $phone === '') {
            return null;
        }

        $click = $clickCode
            ? WhatsappClick::with('link')->where('code', Str::upper($clickCode))->first()
            : null;

        // A tracking code is only accepted for the same workspace as the
        // WhatsApp number receiving the conversation.
        if ($click && (int) $click->link?->organization_id !== $organizationId) {
            $click = null;
        }

        $referral = is_array($messageData['referral'] ?? null) ? $messageData['referral'] : [];
        $campaignName = $click?->campaign_name
            ?: $click?->link?->campaign_name
            ?: $this->stringValue($referral['campaign_name'] ?? $referral['campaign'] ?? $referral['campaign_id'] ?? null)
            ?: $click?->utm_campaign;
        $adId = $this->stringValue($referral['source_id'] ?? $referral['ad_id'] ?? null);
        $adSetId = $this->stringValue($referral['adset_id'] ?? $referral['ad_set_id'] ?? null);
        $hasAdReferral = !empty($referral) && (
            strtolower((string) ($referral['source_type'] ?? '')) === 'ad'
            || !empty($referral['source_id'])
            || !empty($referral['ctwa_clid'])
        );

        $tags = array_values(array_unique(array_filter(array_merge(
            ['whatsapp'],
            ($click || $hasAdReferral) ? ['click-to-whatsapp'] : ['whatsapp-enquiry'],
            $click?->link?->tags ?? []
        ))));

        $tracking = [
            'utm_source' => $click?->utm_source ?: $this->stringValue($referral['utm_source'] ?? null),
            'utm_medium' => $click?->utm_medium ?: $this->stringValue($referral['utm_medium'] ?? null),
            'utm_campaign' => $click?->utm_campaign ?: $this->stringValue($referral['utm_campaign'] ?? null),
            'utm_content' => $click?->utm_content ?: $this->stringValue($referral['utm_content'] ?? null),
            'utm_term' => $click?->utm_term ?: $this->stringValue($referral['utm_term'] ?? null),
            'fbclid' => $click?->fbclid ?: $this->stringValue($referral['fbclid'] ?? null),
            'gclid' => $click?->gclid ?: $this->stringValue($referral['gclid'] ?? null),
            'source_campaign' => $campaignName,
            'source_ad' => $adId,
            'source_adset' => $adSetId,
            'landing_page_url' => $click?->landing_page_url,
        ];

        $referralFields = array_intersect_key($referral, array_flip([
            'source_type', 'source_id', 'source_url', 'headline', 'body',
            'media_type', 'ctwa_clid', 'campaign_id', 'campaign_name',
        ]));

        $whatsappMeta = array_filter([
            'account_id' => $account->id,
            'contact_id' => $contact->id,
            'conversation_id' => $message->conversation_id,
            'first_message_id' => $message->id,
            'click_link_id' => $click?->whatsapp_click_link_id,
            'click_code' => $click?->code,
            'ctwa_clid' => $this->stringValue($referral['ctwa_clid'] ?? null),
            'ad_id' => $adId,
            'campaign_id' => $this->stringValue($referral['campaign_id'] ?? null),
            'campaign_name' => $campaignName,
            'referral' => $referralFields ?: null,
        ], fn ($value) => $value !== null && $value !== '');

        $lead = $this->findExistingLead($organizationId, $phone);
        $wasCreated = !$lead;

        if ($wasCreated) {
            $messageSummary = trim((string) $message->content);
            $data = array_merge($tracking, [
                'name' => $contact->name ?: 'WhatsApp enquiry',
                'phone' => $phone,
                'source' => 'whatsapp',
                'tags' => $tags,
                'notes' => $messageSummary !== '' ? 'WhatsApp enquiry: ' . Str::limit($messageSummary, 1500, '…') : 'New WhatsApp enquiry received.',
                'meta_data' => ['whatsapp' => $whatsappMeta],
            ]);

            $lead = $this->leadService->createLead($organizationId, $data, $user?->id);
        } else {
            $updates = [];

            foreach ($tracking as $field => $value) {
                if ($value !== null && $value !== '' && empty($lead->{$field})) {
                    $updates[$field] = $value;
                }
            }

            $existingTags = $lead->tags ?? [];
            $updates['tags'] = array_values(array_unique(array_merge($existingTags, $tags)));

            $metaData = $lead->meta_data ?? [];
            $whatsappData = $metaData['whatsapp'] ?? [];
            $firstMessageAlreadyCaptured = !empty($whatsappData['first_message_id']);
            if ($firstMessageAlreadyCaptured) {
                unset($whatsappMeta['first_message_id']);
            }
            $whatsappData = array_merge($whatsappData, $whatsappMeta);
            $metaData['whatsapp'] = $whatsappData;
            $updates['meta_data'] = $metaData;

            $lead->update($updates);

            if (!$firstMessageAlreadyCaptured) {
                $summary = trim((string) $message->content);
                Activity::create([
                    'organization_id' => $organizationId,
                    'lead_id' => $lead->id,
                    'user_id' => $user?->id,
                    'type' => 'whatsapp',
                    'content' => $summary !== '' ? 'WhatsApp enquiry received: ' . Str::limit($summary, 450, '…') : 'WhatsApp enquiry received.',
                    'meta' => ['source' => 'whatsapp', 'click_code' => $click?->code],
                ]);
            }
        }

        if ($click && !$click->lead_id) {
            $click->update([
                'lead_id' => $lead->id,
                'claimed_at' => $click->claimed_at ?? now(),
            ]);
        }

        return $lead;
    }

    private function findExistingLead(int $organizationId, string $phone): ?Lead
    {
        $digits = preg_replace('/\D+/', '', $phone);
        $variants = array_values(array_unique(array_filter([
            $digits,
            '+' . $digits,
            strlen($digits) === 12 && str_starts_with($digits, '91') ? substr($digits, 2) : null,
        ])));

        return Lead::where('organization_id', $organizationId)
            ->where(function ($query) use ($variants) {
                foreach ($variants as $variant) {
                    $query->orWhere('phone', $variant);
                }
            })
            ->first();
    }

    private function normalizeLeadPhone(string $phone): string
    {
        $phone = preg_replace('/\D+/', '', $phone);

        if (str_starts_with($phone, '91') && strlen($phone) === 12) {
            return substr($phone, 2);
        }

        return $phone;
    }

    private function stringValue(mixed $value): ?string
    {
        if (!is_scalar($value)) {
            return null;
        }

        $value = trim(strip_tags((string) $value));

        return $value === '' ? null : Str::limit($value, 255, '');
    }
}
