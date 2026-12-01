<?php

namespace App\Services;

/**
 * Maps a JustDial Lead API payload onto the CRM lead columns.
 *
 *  prefix + name -> name
 *  mobile        -> phone (falls back to `phone`; LeadService strips +91 / 0 prefix)
 *  email         -> email
 *  city / pincode-> city / custom_fields.pincode
 *  category      -> source_campaign (+ tag)
 *  area, brancharea, company, parentid -> custom_fields
 *  leadid, leadtype, date, time, dncmobile, dncphone -> meta_data
 */
class JustDialLeadMapper
{
    public function map(array $p): array
    {
        $clean = fn ($k) => isset($p[$k]) && is_scalar($p[$k]) && trim((string) $p[$k]) !== '' ? trim((string) $p[$k]) : null;

        $name = trim(($clean('prefix') ?? '') . ' ' . ($clean('name') ?? ''));
        $phone = $clean('mobile') ?: $clean('phone');
        $email = $clean('email');
        $category = $clean('category');

        $custom = array_filter([
            'justdial_category' => $category,
            'area' => $clean('area'),
            'branch_area' => $clean('brancharea'),
            'pincode' => $clean('pincode'),
            'company' => $clean('company'),
            'justdial_parent_id' => $clean('parentid'),
        ]);

        $metaData = array_filter([
            'justdial_lead_id' => $clean('leadid'),
            'lead_type' => $clean('leadtype'),
            'justdial_date' => $clean('date'),
            'justdial_time' => $clean('time'),
            'dnc_mobile' => $clean('dncmobile'),
            'dnc_phone' => $clean('dncphone'),
            'received_at' => now()->toIso8601String(),
        ]);

        return [
            'name' => $name !== '' ? $name : ($phone ? 'JustDial Lead ' . $phone : 'JustDial Lead'),
            'phone' => $phone,
            'email' => $email ? strtolower($email) : null,
            'city' => $clean('city'),
            'source' => 'justdial',
            'source_form_name' => 'JustDial',
            'source_campaign' => $category,
            'custom_fields' => $custom ?: null,
            'meta_data' => $metaData,
            'tags' => array_values(array_filter(['justdial', $category])),
            'priority' => ($phone && $email) ? 'warm' : 'normal',
        ];
    }
}
