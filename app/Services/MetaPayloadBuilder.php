<?php

namespace App\Services;

use App\Models\Lead;

/**
 * Shared builder for Conversions API payloads (used by both the manual-send
 * service and the real-time stage service so the two paths stay identical).
 *
 * Field reference: Meta Conversions API for CRM (2026).
 *  - user_data.lead_id        : Meta lead-ads ID (15-17 digits), highest match priority.
 *  - user_data.em/ph/fn/ln/ct/st/zp/country : SHA-256 of the normalised value.
 *  - user_data.fbc / fbp      : unhashed click/browser cookies.
 *  - user_data.ctwa_clid      : unhashed WhatsApp thread ID (click-to-WhatsApp ads).
 *  - action_source            : system_generated | website | business_messaging | other.
 *  - custom_data.event_source : "crm" + lead_event_source "<CRM name>" for CRM events.
 *  - event_time                : must be within the last 7 days (older events are rejected).
 */
class MetaPayloadBuilder
{
    /** Meta rejects events whose event_time is older than this (in days). */
    public const MAX_EVENT_AGE_DAYS = 7;

    /** ISO country code used when the lead has none (configurable). */
    public static function defaultCountry(): string
    {
        return strtolower((string) config('leadflow.meta.default_country', 'IN'));
    }

    /** Default currency used when the lead/deal has none (configurable). */
    public static function defaultCurrency(): string
    {
        return strtoupper((string) config('leadflow.meta.default_currency', 'INR'));
    }

    /** The CRM name advertised to Meta in custom_data.lead_event_source. */
    public static function crmName(): string
    {
        return (string) config('leadflow.meta.crm_name', 'Lead365');
    }

    /**
     * Build the user_data block for a lead, sending every identifier we have.
     More identifiers = higher Event Match Quality (EMQ). */
    public static function userData(Lead $lead): array
    {
        $userData = [];

        // 1. Meta lead-ads ID — highest match priority for CRM events. Meta rejects
        //    the event if this holds a non-Meta ID, so only send a well-formed one.
        $leadId = self::normalizeMetaLeadId($lead->meta_lead_id);
        if ($leadId !== null) {
            $userData['lead_id'] = $leadId;
        }

        // 2. Hashed PII. Phone is normalised to E.164 using the lead's country.
        $country = self::countryFor($lead);

        if (!empty($lead->email)) {
            $userData['em'] = [self::hash($lead->email)];
        }

        if (!empty($lead->phone)) {
            $e164 = self::normalizePhone($lead->phone, $country);
            if ($e164 !== null) {
                $userData['ph'] = [self::hash($e164)];
            }
        }

        if (!empty($lead->name)) {
            $parts = preg_split('/\s+/', trim((string) $lead->name));
            $userData['fn'] = [self::hash($parts[0])];
            if (count($parts) > 1) {
                $userData['ln'] = [self::hash(end($parts))];
            }
        }

        if (!empty($lead->city)) {
            $userData['ct'] = [self::hash(preg_replace('/\s+/', '', (string) $lead->city))];
        }

        if (!empty($lead->state)) {
            $userData['st'] = [self::hash(preg_replace('/\s+/', '', (string) $lead->state))];
        }

        if (!empty($lead->pincode)) {
            $userData['zp'] = [self::hash(preg_replace('/\D/', '', (string) $lead->pincode))];
        }

        $userData['country'] = [self::hash($country)];
        $userData['external_id'] = [self::hash('lead_' . $lead->id)];

        // 3. Unhashed click / browser identifiers (never hashed per Meta spec).
        if ($lead->fbc) {
            $userData['fbc'] = (string) $lead->fbc;
        } elseif ($lead->fbclid) {
            $userData['fbc'] = 'fb.1.' . ($lead->created_at?->timestamp ?? time()) . '.' . $lead->fbclid;
        }

        if ($lead->fbp) {
            $userData['fbp'] = (string) $lead->fbp;
        }

        if ($lead->ip_address) {
            $userData['client_ip_address'] = (string) $lead->ip_address;
        }

        if ($lead->user_agent) {
            $userData['client_user_agent'] = (string) $lead->user_agent;
        }

        // 4. WhatsApp click-to-ad thread ID (unhashed) — only for WhatsApp leads.
        if (self::isWhatsAppLead($lead)) {
            $ctwa = self::ctwaClid($lead);
            if ($ctwa !== null) {
                $userData['ctwa_clid'] = $ctwa;
            }
        }

        return $userData;
    }

    /** True when the lead arrived through a click-to-WhatsApp ad or WhatsApp. */
    public static function isWhatsAppLead(Lead $lead): bool
    {
        $source = strtolower((string) $lead->source);

        return str_contains($source, 'whatsapp')
            || !empty($lead->wa_referral)
            || !empty($lead->whatsapp_thread_id)
            || !empty($lead->ctwa_clid);
    }

    /**
     * Meta lead-ads IDs are 15–17 digit numeric strings. Anything else must NOT be
     * sent as lead_id (Meta rejects the whole event) — return null instead.
     */
    public static function normalizeMetaLeadId(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '' || !preg_match('/^\d{15,17}$/', $value)) {
            return null;
        }

        return $value;
    }

    /**
     * Phone to E.164 (+<callingcode><number>) using the lead's country when
     * available, otherwise the configured default country. Returns null when the
     * number cannot be normalised.
     */
    public static function normalizePhone(string $phone, ?string $country = null): ?string
    {
        $digits = preg_replace('/[^\d+]/', '', $phone);

        if ($digits === '' || $digits === '+') {
            return null;
        }

        if (str_starts_with($digits, '+')) {
            $rest = substr($digits, 1);

            return ctype_digit($rest) && strlen($rest) >= 7 ? '+' . $rest : null;
        }

        $callingCode = self::callingCodeFor($country ?: self::defaultCountry());

        if ($callingCode === null) {
            return null;
        }

        // Local numbers may carry a trunk prefix (e.g. 0 in India) - drop it.
        $national = ltrim($digits, '0');

        if ($national === '' || strlen($national) < 7) {
            return null;
        }

        // If the number already includes its country calling code, keep it as is.
        if (str_starts_with($national, $callingCode) && strlen($national) > strlen($callingCode) + 4) {
            return '+' . $national;
        }

        return '+' . $callingCode . $national;
    }

    /** WhatsApp click-to-ad conversation ID from a lead's click IDs. */
    public static function ctwaClid(Lead $lead): ?string
    {
        foreach (['wa_referral', 'whatsapp_thread_id', 'ctwa_clid'] as $field) {
            if (!empty($lead->{$field})) {
                return (string) $lead->{$field};
            }
        }

        return null;
    }

    /** SHA-256 of the trimmed, lowercased value (as required by Meta). */
    public static function hash(string $value): string
    {
        return hash('sha256', strtolower(trim($value)));
    }

    /** Resolve country: lead country, else the configured default. */
    public static function countryFor(Lead $lead): string
    {
        $country = strtolower(trim((string) ($lead->country ?? '')));

        return $country !== '' ? $country : self::defaultCountry();
    }

    /** Dial codes for the countries this CRM serves. */
    protected static function callingCodeFor(string $country): ?string
    {
        $map = [
            'IN' => '91', 'US' => '1', 'GB' => '44', 'AE' => '971', 'SG' => '65',
            'AU' => '61', 'CA' => '1', 'NZ' => '64', 'DE' => '49', 'FR' => '33',
            'ES' => '34', 'IT' => '39', 'BR' => '55', 'ZA' => '27', 'NG' => '234', 'KE' => '254',
        ];

        return $map[strtoupper($country)] ?? null;
    }
}
