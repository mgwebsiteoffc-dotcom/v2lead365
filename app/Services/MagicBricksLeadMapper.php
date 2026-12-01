<?php

namespace App\Services;

/**
 * Maps a MagicBricks webhook payload onto the CRM lead columns.
 *
 *  name         -> name
 *  mobile       -> phone (LeadService strips +91 / 0 prefix)
 *  email        -> email
 *  remark       -> notes
 *  project      -> source_campaign (+ custom_fields.project)
 *  pid          -> custom_fields.magicbricks_pid
 *  source       -> meta_data.magicbricks_source
 *  responsetype -> meta_data.response_type
 *  account      -> meta_data.magicbricks_account
 */
class MagicBricksLeadMapper
{
    public function map(array $p): array
    {
        $clean = fn ($k) => isset($p[$k]) && is_scalar($p[$k]) && trim((string) $p[$k]) !== '' ? trim((string) $p[$k]) : null;

        $name = $clean('name');
        $phone = $clean('mobile');
        $email = $clean('email');
        $project = $clean('project');
        $pid = $clean('pid');

        $custom = array_filter([
            'project' => $project,
            'magicbricks_pid' => $pid,
        ]);

        $metaData = array_filter([
            'magicbricks_source' => $clean('source'),
            'response_type' => $clean('responsetype'),
            'magicbricks_account' => $clean('account'),
            'received_at' => now()->toIso8601String(),
        ]);

        return [
            'name' => $name ?: ($phone ? 'MagicBricks Lead ' . $phone : 'MagicBricks Lead'),
            'phone' => $phone,
            'email' => $email ? strtolower($email) : null,
            'notes' => $clean('remark'),
            'source' => 'magicbricks',
            'source_form_name' => 'MagicBricks',
            'source_campaign' => $project,
            'custom_fields' => $custom ?: null,
            'meta_data' => $metaData,
            'tags' => array_values(array_filter(['magicbricks', $project])),
            'priority' => ($phone && $email) ? 'warm' : 'normal',
        ];
    }
}
