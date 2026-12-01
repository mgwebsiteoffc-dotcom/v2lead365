<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * AiSensy Project APIs — WhatsApp template campaigns.
 *
 * Requests are scoped to a Project (identified by the Project ID copied from the
 * project URL on app.aisensy.com — .../project/<project_id>/...) and authenticated
 * with the project's API key sent in the `X-AiSensy-Project-API-Pwd` header.
 *
 *  - GET  /project/{project_id}/campaign/api        list campaigns (for the picker)
 *  - POST /project/{project_id}/campaign/api/send   send a template campaign
 *
 * `template_params` are positional (index 0 -> {{1}}, index 1 -> {{2}}, ...).
 *
 * @see https://aisensy.stoplight.io/docs/project-api/70b5bfaebae54-get-a-project-campaign-api
 * @see https://aisensy.stoplight.io/docs/project-api/6fe449704d34f-send-api-campaign
 */
class AisensyService
{
    protected string $baseUrl;

    public const DEFAULT_BASE_URL = 'https://apis.aisensy.com/project-apis/v1';

    public function __construct()
    {
        $configured = (string) config('leadflow.whatsapp.aisensy_base_url', self::DEFAULT_BASE_URL);

        // The Project APIs live on apis.aisensy.com. The legacy single-endpoint
        // base (backend.aisensy.com/campaign/t1/api/v2) can't serve campaign
        // listing or the project send call — ignore a stale value pointing there.
        if ($configured === '' || str_contains($configured, 'backend.aisensy.com')) {
            $configured = self::DEFAULT_BASE_URL;
        }

        $this->baseUrl = rtrim($configured, '/');
    }

    /**
     * Fetch the project's API campaigns so the org can pick one from a dropdown.
     *
     * Each campaign also carries a `template` block (body text, sample, the
     * number of {{n}} parameters it expects, and any media requirement) so the
     * automation builder can render one input per variable.
     *
     * @return array{success: bool, message: ?string, campaigns: array<int, array{name: string, status: ?string, type: ?string, template: array{name: ?string, body: ?string, sample: ?string, footer: ?string, param_count: int, media_type: ?string, language: ?string, category: ?string, buttons: array<int, string>}}>, data: ?array}
     */
    public function getCampaigns(string $apiKey, string $projectId): array
    {
        $endpoint = $this->projectUrl($projectId, '/campaign/api');
        $collected = [];

        try {
            // The list endpoint paginates (limit 1-100). Walk pages until we've
            // seen everything or hit a sane ceiling.
            for ($page = 1; $page <= 20; $page++) {
                $response = Http::withHeaders(['X-AiSensy-Project-API-Pwd' => $apiKey])
                    ->acceptJson()
                    ->timeout(20)
                    ->get($endpoint, ['page' => $page, 'limit' => 100]);

                $body = $response->json() ?? [];

                if (!$response->successful()) {
                    Log::warning('AiSensy campaign list failed', [
                        'endpoint' => $endpoint,
                        'project' => $projectId,
                        'status' => $response->status(),
                        'body' => $body,
                    ]);

                    return [
                        'success' => false,
                        'message' => $this->errorMessage($response),
                        'campaigns' => [],
                        'data' => $body,
                    ];
                }

                $batch = $this->extractCampaignList($body);

                if ($page === 1 && $batch === []) {
                    Log::info('AiSensy campaign list returned no rows', [
                        'endpoint' => $endpoint,
                        'keys' => array_keys($body),
                    ]);
                }

                if ($batch === []) {
                    break;
                }

                $collected = array_merge($collected, $batch);

                $total = (int) ($body['count'] ?? 0);
                if (count($batch) < 100 || ($total > 0 && count($collected) >= $total)) {
                    break;
                }
            }
        } catch (Throwable $e) {
            Log::error('AiSensy campaign list exception', [
                'project' => $projectId,
                'message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Connection error: ' . $e->getMessage(),
                'campaigns' => [],
                'data' => null,
            ];
        }

        $campaigns = collect($collected)
            ->map(function ($c) {
                // Template block has moved around across AiSensy API versions.
                $template = $c['message_payload']['template']
                    ?? $c['messagePayload']['template']
                    ?? $c['payload']['template']
                    ?? $c['template']
                    ?? [];

                $mediaType = strtoupper((string) ($template['type'] ?? $template['format'] ?? 'TEXT'));
                $body = $this->cleanTemplateBody(
                    $template['text'] ?? $template['body'] ?? $template['bodyText'] ?? null
                );

                // Number of {{n}} the caller must fill. AiSensy's total_parameters
                // is unreliable in some templates, so the body text wins; fall
                // back to total_parameters / the parameters array only when the
                // body has none.
                $bodyParams = $this->countBodyParams($body);
                $declared = (int) ($template['total_parameters']
                    ?? $template['totalParameters']
                    ?? (is_array($c['message_payload']['parameters'] ?? null) ? count($c['message_payload']['parameters']) : 0));
                $paramCount = $bodyParams ?: $declared;

                return [
                    'name' => (string) ($c['name'] ?? ''),
                    'status' => $c['status'] ?? null,
                    'type' => $c['type'] ?? null,
                    'template' => [
                        'name' => $template['name'] ?? null,
                        'body' => $body,
                        'sample' => $template['sample_text'] ?? $template['sampleText'] ?? null,
                        'footer' => $template['footerText'] ?? null,
                        'param_count' => $paramCount,
                        'media_type' => in_array($mediaType, ['IMAGE', 'VIDEO', 'DOCUMENT', 'FILE'], true) ? $mediaType : null,
                        'language' => $template['language'] ?? null,
                        'category' => $template['category'] ?? null,
                        'buttons' => array_values(array_filter(array_merge(
                            array_map(fn ($b) => is_array($b) ? ($b['button_title'] ?? null) : null, $template['call_to_action'] ?? []),
                            array_map(fn ($q) => is_string($q) ? $q : null, $template['quick_replies'] ?? []),
                        ))),
                    ],
                ];
            })
            ->filter(fn ($c) => $c['name'] !== '')
            // API campaigns are the ones that can be triggered over the API.
            ->filter(fn ($c) => $c['type'] === null || strtoupper((string) $c['type']) === 'API')
            ->unique('name')
            ->sortBy(fn ($c) => [strtoupper((string) $c['status']) === 'LIVE' ? 0 : 1, strtolower($c['name'])])
            ->values()
            ->all();

        return [
            'success' => true,
            'message' => count($campaigns) . ' campaign(s) found.',
            'campaigns' => $campaigns,
            'data' => $collected,
        ];
    }

    /**
     * Send an approved template through an API Campaign.
     *
     * @param  array  $options  Optional: source (string), media (['url','filename']),
     *                          tags (string[]), attributes (associative array),
     *                          default_country_code (string).
     * @return array{success: bool, message: ?string, data: ?array}
     */
    public function sendCampaign(
        string $apiKey,
        string $projectId,
        string $campaignName,
        string $phoneNumber,
        string $userName,
        array $templateParams = [],
        array $options = []
    ): array {
        $payload = array_filter([
            'campaign_name' => $campaignName,
            'phone_number' => $this->normalizePhone($phoneNumber),
            'name' => $userName ?: 'Customer',
            'template_params' => array_values(array_map('strval', $templateParams)),
            'source' => $options['source'] ?? null,
            'media' => !empty($options['media']['url']) ? $options['media'] : null,
            'tags' => !empty($options['tags']) ? array_values($options['tags']) : null,
            'attributes' => !empty($options['attributes']) ? $options['attributes'] : null,
            'default_country_code' => $options['default_country_code'] ?? null,
        ], fn ($value) => $value !== null && $value !== []);

        try {
            $response = Http::withHeaders(['X-AiSensy-Project-API-Pwd' => $apiKey])
                ->acceptJson()
                ->asJson()
                ->timeout(20)
                ->post($this->projectUrl($projectId, '/campaign/api/send'), $payload);

            $body = $response->json() ?? [];
            $success = $response->successful()
                && strtolower((string) ($body['status'] ?? 'success')) !== 'error'
                && ($body['success'] ?? true) !== false;

            if (!$success) {
                Log::warning('AiSensy send failed', [
                    'campaign' => $campaignName,
                    'project' => $projectId,
                    'status' => $response->status(),
                    'body' => $body,
                ]);

                return [
                    'success' => false,
                    'message' => $this->errorMessage($response),
                    'data' => $body,
                ];
            }

            return [
                'success' => true,
                'message' => $body['message'] ?? 'Message submitted to AiSensy.',
                'data' => $body,
            ];
        } catch (Throwable $e) {
            Log::error('AiSensy send exception', [
                'campaign' => $campaignName,
                'project' => $projectId,
                'phone' => $phoneNumber,
                'message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Connection error: ' . $e->getMessage(),
                'data' => null,
            ];
        }
    }

    /**
     * Probe the credentials by listing campaigns. A rejected key / bad project id
     * fails here; anything else means the connection is good.
     *
     * @return array{success: bool, message: string}
     */
    public function testConnection(string $apiKey, string $projectId): array
    {
        if ($projectId === '') {
            return [
                'success' => false,
                'message' => '❌ Add your AiSensy Project ID first (copy it from the project URL on app.aisensy.com).',
            ];
        }

        $result = $this->getCampaigns($apiKey, $projectId);

        if (!$result['success']) {
            return [
                'success' => false,
                'message' => '❌ AiSensy rejected the request: ' . ($result['message'] ?? 'unknown error'),
            ];
        }

        $live = collect($result['campaigns'])->filter(fn ($c) => strtoupper((string) $c['status']) === 'LIVE')->count();

        return [
            'success' => true,
            'message' => "✅ Connected to AiSensy — {$live} Live API campaign(s) available.",
        ];
    }

    /**
     * AiSensy accepts Indian numbers without +91, but the full international
     * format is recommended. Strip non-digits and prefix 91 for 10-digit numbers.
     */
    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);

        if (strlen($digits) === 10) {
            return '91' . $digits;
        }

        return $digits;
    }

    /**
     * Pull the campaign array out of the list response, tolerating the various
     * envelope shapes AiSensy has used ({campaign:[]}, {data:{campaign:[]}}, …).
     */
    protected function extractCampaignList(array $body): array
    {
        $candidates = [
            $body['campaign'] ?? null,
            $body['campaigns'] ?? null,
            $body['data']['campaign'] ?? null,
            $body['data']['campaigns'] ?? null,
            $body['data'] ?? null,
            $body['result'] ?? null,
            $body['results'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            // A list of campaign objects (associative rows), not an assoc envelope.
            if (is_array($candidate) && $candidate !== [] && array_is_list($candidate)) {
                return $candidate;
            }
        }

        return [];
    }

    /**
     * Count the distinct {{1}}, {{2}}, … placeholders in a template body.
     */
    protected function countBodyParams(?string $body): int
    {
        if (!$body || !preg_match_all('/\{\{\s*(\d+)\s*\}\}/', $body, $matches)) {
            return 0;
        }

        return count(array_unique($matches[1]));
    }

    /**
     * AiSensy encodes buttons into the template `text` as trailing
     * " | [title]" / " | [title,value]" groups. Strip them so the preview shows
     * just the message body.
     */
    protected function cleanTemplateBody(?string $text): ?string
    {
        if ($text === null || $text === '') {
            return $text;
        }

        return trim(preg_replace('/(\s*\|\s*\[[^\]]*\])+\s*$/', '', $text));
    }

    protected function projectUrl(string $projectId, string $path): string
    {
        return $this->baseUrl . '/project/' . rawurlencode($projectId) . $path;
    }

    protected function errorMessage(Response $response): string
    {
        $body = $response->json();

        return $body['message']
            ?? $body['errorMessage']
            ?? $body['error']
            ?? ('HTTP ' . $response->status());
    }
}
