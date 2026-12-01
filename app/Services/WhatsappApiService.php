<?php

namespace App\Services;

use App\Models\WhatsappAccount;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsappApiService
{
    protected string $apiUrl;
    protected string $apiVersion;

    public function __construct()
    {
        $this->apiUrl = config('whatify.whatsapp.api_url');
        $this->apiVersion = config('whatify.whatsapp.api_version', 'v18.0');
    }

    // ──────────────────────────────────
    // SEND TEXT MESSAGE
    // ──────────────────────────────────
    public function sendTextMessage(WhatsappAccount $account, string $to, string $text): array
    {
        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->formatPhone($to),
            'type' => 'text',
            'text' => [
                'preview_url' => true,
                'body' => $text,
            ],
        ];

        return $this->sendRequest($account, $payload);
    }

    // ──────────────────────────────────
    // SEND TEMPLATE MESSAGE
    // ──────────────────────────────────
    public function sendTemplateMessage(
        WhatsappAccount $account,
        string $to,
        string $templateName,
        string $language = 'en',
        array $headerParams = [],
        array $bodyParams = [],
        array $buttonParams = [],
        ?array $headerMedia = null,
        ?array $cards = null
    ): array {
        $components = [];

        // Header component
        if (!empty($headerParams) || $headerMedia) {
            $headerComponent = ['type' => 'header'];

            if ($headerMedia) {
                // Media header (image, video, document) — prefer a WhatsApp media id
                // (uploaded via the Media API) over a link, since Meta can fail to
                // fetch links that aren't reliably publicly reachable.
                $mediaObject = !empty($headerMedia['id'])
                    ? ['id' => $headerMedia['id']]
                    : ['link' => $headerMedia['url'] ?? null];

                $headerComponent['parameters'] = [
                    [
                        'type' => $headerMedia['type'], // image, video, document
                        $headerMedia['type'] => $mediaObject,
                    ],
                ];
            } else {
                $headerComponent['parameters'] = collect($headerParams)->map(function ($value) {
                    return ['type' => 'text', 'text' => $value];
                })->toArray();
            }

            $components[] = $headerComponent;
        }

        // Body component
        if (!empty($bodyParams)) {
            $components[] = [
                'type' => 'body',
                'parameters' => collect($bodyParams)->map(function ($value) {
                    return ['type' => 'text', 'text' => (string) $value];
                })->toArray(),
            ];
        }

        // Button components
        if (!empty($buttonParams)) {
            foreach ($buttonParams as $index => $param) {
                $buttonComponent = [
                    'type' => 'button',
                    'sub_type' => $param['sub_type'] ?? 'url',
                    'index' => (string) $index,
                    'parameters' => [],
                ];

                if (($param['sub_type'] ?? 'url') === 'url') {
                    $buttonComponent['parameters'][] = [
                        'type' => 'text',
                        'text' => $param['value'],
                    ];
                } elseif (($param['sub_type'] ?? '') === 'quick_reply') {
                    $buttonComponent['parameters'][] = [
                        'type' => 'payload',
                        'payload' => $param['value'],
                    ];
                } elseif (($param['sub_type'] ?? '') === 'flow') {
                    $buttonComponent['parameters'][] = [
                        'type' => 'action',
                        'action' => array_filter([
                            'flow_token' => $param['flow_token'] ?? 'unused',
                            'flow_action_data' => $param['flow_action_data'] ?? null,
                        ], fn ($v) => $v !== null),
                    ];
                }

                $components[] = $buttonComponent;
            }
        }

        // Carousel component — one card entry per card, each with its own
        // header media / body / button parameters (Meta requires card_index
        // to match the card's position in the approved template).
        if (!empty($cards)) {
            $components[] = [
                'type' => 'carousel',
                'cards' => collect($cards)->values()->map(function ($card, $index) {
                    $cardComponents = [];

                    if (!empty($card['header_media'])) {
                        $mediaType = $card['header_media']['type'] ?? 'image';
                        $mediaObject = !empty($card['header_media']['id'])
                            ? ['id' => $card['header_media']['id']]
                            : ['link' => $card['header_media']['url'] ?? null];

                        $cardComponents[] = [
                            'type' => 'header',
                            'parameters' => [[
                                'type' => $mediaType,
                                $mediaType => $mediaObject,
                            ]],
                        ];
                    }

                    if (!empty($card['body_params'])) {
                        $cardComponents[] = [
                            'type' => 'body',
                            'parameters' => collect($card['body_params'])->map(fn ($value) => [
                                'type' => 'text',
                                'text' => (string) $value,
                            ])->toArray(),
                        ];
                    }

                    foreach ($card['button_params'] ?? [] as $btnIndex => $btnParam) {
                        $subType = $btnParam['sub_type'] ?? 'quick_reply';
                        $cardComponents[] = [
                            'type' => 'button',
                            'sub_type' => $subType,
                            'index' => (string) $btnIndex,
                            'parameters' => match ($subType) {
                                'url' => [['type' => 'text', 'text' => $btnParam['value']]],
                                'quick_reply' => [['type' => 'payload', 'payload' => $btnParam['value']]],
                                default => [],
                            },
                        ];
                    }

                    return [
                        'card_index' => $index,
                        'components' => $cardComponents,
                    ];
                })->toArray(),
            ];
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->formatPhone($to),
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => ['code' => $language],
            ],
        ];

        if (!empty($components)) {
            $payload['template']['components'] = $components;
        }

        return $this->sendRequest($account, $payload);
    }

    // ──────────────────────────────────
    // SEND IMAGE MESSAGE
    // ──────────────────────────────────
    public function sendImageMessage(
        WhatsappAccount $account,
        string $to,
        string $imageUrl,
        ?string $caption = null,
        ?string $mediaId = null
    ): array {
        $imageData = $mediaId ? ['id' => $mediaId] : ['link' => $imageUrl];
        if ($caption) {
            $imageData['caption'] = $caption;
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->formatPhone($to),
            'type' => 'image',
            'image' => $imageData,
        ];

        return $this->sendRequest($account, $payload);
    }

    // ──────────────────────────────────
    // SEND VIDEO MESSAGE
    // ──────────────────────────────────
    public function sendVideoMessage(
        WhatsappAccount $account,
        string $to,
        string $videoUrl,
        ?string $caption = null,
        ?string $mediaId = null
    ): array {
        $videoData = $mediaId ? ['id' => $mediaId] : ['link' => $videoUrl];
        if ($caption) {
            $videoData['caption'] = $caption;
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->formatPhone($to),
            'type' => 'video',
            'video' => $videoData,
        ];

        return $this->sendRequest($account, $payload);
    }

    // ──────────────────────────────────
    // SEND DOCUMENT MESSAGE
    // ──────────────────────────────────
    public function sendDocumentMessage(
        WhatsappAccount $account,
        string $to,
        string $documentUrl,
        ?string $caption = null,
        ?string $filename = null,
        ?string $mediaId = null
    ): array {
        $documentData = $mediaId ? ['id' => $mediaId] : ['link' => $documentUrl];
        if ($caption) $documentData['caption'] = $caption;
        if ($filename) $documentData['filename'] = $filename;

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->formatPhone($to),
            'type' => 'document',
            'document' => $documentData,
        ];

        return $this->sendRequest($account, $payload);
    }

    // ──────────────────────────────────
    // SEND AUDIO MESSAGE
    // ──────────────────────────────────
    public function sendAudioMessage(WhatsappAccount $account, string $to, string $audioUrl, ?string $mediaId = null): array
    {
        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->formatPhone($to),
            'type' => 'audio',
            'audio' => $mediaId ? ['id' => $mediaId] : ['link' => $audioUrl],
        ];

        return $this->sendRequest($account, $payload);
    }

    // ──────────────────────────────────
    // SEND LOCATION MESSAGE
    // ──────────────────────────────────
    public function sendLocationMessage(
        WhatsappAccount $account,
        string $to,
        float $latitude,
        float $longitude,
        ?string $name = null,
        ?string $address = null
    ): array {
        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->formatPhone($to),
            'type' => 'location',
            'location' => [
                'latitude' => $latitude,
                'longitude' => $longitude,
            ],
        ];

        if ($name) $payload['location']['name'] = $name;
        if ($address) $payload['location']['address'] = $address;

        return $this->sendRequest($account, $payload);
    }

    // ──────────────────────────────────
    // SEND INTERACTIVE BUTTONS MESSAGE
    // ──────────────────────────────────
    public function sendButtonMessage(
        WhatsappAccount $account,
        string $to,
        string $bodyText,
        array $buttons,
        ?string $headerText = null,
        ?string $footerText = null
    ): array {
        $interactive = [
            'type' => 'button',
            'body' => ['text' => $bodyText],
            'action' => [
                'buttons' => collect($buttons)->take(3)->map(function ($btn, $index) {
                    return [
                        'type' => 'reply',
                        'reply' => [
                            'id' => $btn['id'] ?? 'btn_' . $index,
                            'title' => substr($btn['title'], 0, 20),
                        ],
                    ];
                })->values()->toArray(),
            ],
        ];

        if ($headerText) {
            $interactive['header'] = ['type' => 'text', 'text' => $headerText];
        }
        if ($footerText) {
            $interactive['footer'] = ['text' => $footerText];
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->formatPhone($to),
            'type' => 'interactive',
            'interactive' => $interactive,
        ];

        return $this->sendRequest($account, $payload);
    }

    // ──────────────────────────────────
    // SEND INTERACTIVE LIST MESSAGE
    // ──────────────────────────────────
    public function sendListMessage(
        WhatsappAccount $account,
        string $to,
        string $bodyText,
        string $buttonText,
        array $sections,
        ?string $headerText = null,
        ?string $footerText = null
    ): array {
        $interactive = [
            'type' => 'list',
            'body' => ['text' => $bodyText],
            'action' => [
                'button' => substr($buttonText, 0, 20),
                'sections' => collect($sections)->map(function ($section) {
                    return [
                        'title' => substr($section['title'], 0, 24),
                        'rows' => collect($section['rows'])->take(10)->map(function ($row) {
                            return [
                                'id' => $row['id'],
                                'title' => substr($row['title'], 0, 24),
                                'description' => isset($row['description']) ? substr($row['description'], 0, 72) : null,
                            ];
                        })->toArray(),
                    ];
                })->toArray(),
            ],
        ];

        if ($headerText) {
            $interactive['header'] = ['type' => 'text', 'text' => $headerText];
        }
        if ($footerText) {
            $interactive['footer'] = ['text' => $footerText];
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->formatPhone($to),
            'type' => 'interactive',
            'interactive' => $interactive,
        ];

        return $this->sendRequest($account, $payload);
    }

    // ──────────────────────────────────
    // SEND REACTION MESSAGE
    // ──────────────────────────────────
    public function sendReaction(WhatsappAccount $account, string $to, string $messageId, string $emoji): array
    {
        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->formatPhone($to),
            'type' => 'reaction',
            'reaction' => [
                'message_id' => $messageId,
                'emoji' => $emoji,
            ],
        ];

        return $this->sendRequest($account, $payload);
    }

    // ──────────────────────────────────
    // MARK MESSAGE AS READ
    // ──────────────────────────────────
    public function markAsRead(WhatsappAccount $account, string $messageId): array
    {
        $payload = [
            'messaging_product' => 'whatsapp',
            'status' => 'read',
            'message_id' => $messageId,
        ];

        return $this->sendRequest($account, $payload);
    }

    // ──────────────────────────────────
    // TEMPLATE MANAGEMENT
    // ──────────────────────────────────
    public function createTemplate(WhatsappAccount $account, array $templateData): array
    {
        $url = "{$this->apiUrl}/{$account->waba_id}/message_templates";

        try {
            $response = Http::withToken($account->access_token)
                ->timeout(30)
                ->post($url, $templateData);

            $result = $response->json();

            Log::channel('whatsapp')->info('Template created', [
                'waba_id'  => $account->waba_id,
                'template' => $templateData['name'] ?? 'unknown',
                'payload'  => $templateData,
                'response' => $result,
            ]);

            return [
                'success' => $response->successful(),
                'data' => $result,
                'status_code' => $response->status(),
            ];
        } catch (\Exception $e) {
            Log::channel('whatsapp')->error('Template creation failed', [
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function getTemplates(WhatsappAccount $account, int $limit = 100): array
    {
        $url = "{$this->apiUrl}/{$account->waba_id}/message_templates";

        try {
            $response = Http::withToken($account->access_token)
                ->timeout(30)
                ->get($url, [
                    'limit' => $limit,
                    'fields' => 'name,status,category,language,components,quality_score,rejected_reason',
                ]);

            return [
                'success' => $response->successful(),
                'data' => $response->json('data', []),
                'paging' => $response->json('paging'),
            ];
        } catch (\Exception $e) {
            Log::channel('whatsapp')->error('Get templates failed', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage(), 'data' => []];
        }
    }

    public function deleteTemplate(WhatsappAccount $account, string $templateName): array
    {
        $url = "{$this->apiUrl}/{$account->waba_id}/message_templates";

        try {
            $response = Http::withToken($account->access_token)
                ->timeout(30)
                ->delete($url, ['name' => $templateName]);

            return [
                'success' => $response->successful(),
                'data' => $response->json(),
            ];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // ──────────────────────────────────
    // MEDIA MANAGEMENT
    // ──────────────────────────────────

    /**
     * Upload a file via Meta's Resumable Upload API and return the handle string
     * required by header_handle in message template creation.
     *
     * Step 1: POST /{app_id}/uploads  → upload session id
     * Step 2: POST /{session_id}      → handle ("h")
     */
    public function resumableUploadForTemplate(WhatsappAccount $account, string $filePath, string $mimeType, string $fileName): array
    {
        $appId   = config('whatify.whatsapp.app_id');
        $version = $this->apiVersion;
        $fileSize = filesize($filePath);

        Log::channel('whatsapp')->info('resumableUploadForTemplate: starting', [
            'file_size'   => $fileSize,
            'mime_type'   => $mimeType,
            'memory_used' => memory_get_usage(true),
        ]);

        try {
            // Step 1: start upload session
            // Meta requires params as query string, NOT JSON body
            $sessionUrl = "https://graph.facebook.com/{$version}/{$appId}/uploads?" . http_build_query([
                'file_name'   => $fileName,
                'file_length' => $fileSize,
                'file_type'   => $mimeType,
            ]);

            $sessionResponse = Http::withHeaders([
                'Authorization' => "OAuth {$account->access_token}",
            ])
            ->timeout(30)
            ->post($sessionUrl);

            Log::channel('whatsapp')->info('Resumable upload session response', [
                'url'      => $sessionUrl,
                'status'   => $sessionResponse->status(),
                'response' => $sessionResponse->json(),
            ]);

            if (!$sessionResponse->successful()) {
                return [
                    'success' => false,
                    'error'   => $sessionResponse->json('error.message', 'Failed to start upload session'),
                ];
            }

            $uploadSessionId = $sessionResponse->json('id');

            if (!$uploadSessionId) {
                return [
                    'success' => false,
                    'error'   => 'No upload session ID returned from Meta: ' . $sessionResponse->body(),
                ];
            }

            Log::channel('whatsapp')->info('resumableUploadForTemplate: session started, reading file into memory', [
                'session_id'  => $uploadSessionId,
                'file_size'   => $fileSize,
                'memory_used' => memory_get_usage(true),
                'memory_limit' => ini_get('memory_limit'),
            ]);

            // Step 2: upload binary — params as headers, body is raw file bytes
            $fileContents = file_get_contents($filePath);

            Log::channel('whatsapp')->info('resumableUploadForTemplate: file read, posting binary to Meta', [
                'session_id'  => $uploadSessionId,
                'memory_used' => memory_get_usage(true),
            ]);

            $uploadResponse = Http::withHeaders([
                'Authorization' => "OAuth {$account->access_token}",
                'file_offset'   => '0',
            ])
            ->timeout(120)
            ->withBody($fileContents, $mimeType)
            ->post("https://graph.facebook.com/{$version}/{$uploadSessionId}");

            Log::channel('whatsapp')->info('Resumable upload binary response', [
                'session_id' => $uploadSessionId,
                'status'     => $uploadResponse->status(),
                'response'   => $uploadResponse->json(),
            ]);

            if (!$uploadResponse->successful()) {
                return [
                    'success' => false,
                    'error'   => $uploadResponse->json('error.message', 'Failed to upload file binary'),
                ];
            }

            $handle = $uploadResponse->json('h');

            if (!$handle) {
                return [
                    'success' => false,
                    'error'   => 'No handle returned from Meta: ' . $uploadResponse->body(),
                ];
            }

            return [
                'success' => true,
                'handle'  => $handle,
            ];
        } catch (\Throwable $e) {
            Log::channel('whatsapp')->error('Resumable upload exception', [
                'error'       => $e->getMessage(),
                'class'       => get_class($e),
                'file'        => $e->getFile(),
                'line'        => $e->getLine(),
                'memory_used' => memory_get_usage(true),
                'memory_peak' => memory_get_peak_usage(true),
            ]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function uploadMedia(WhatsappAccount $account, string $filePath, string $mimeType): array
    {
        $url = "{$this->apiUrl}/{$account->phone_number_id}/media";

        try {
            $response = Http::withToken($account->access_token)
                ->timeout(60)
                ->attach('file', file_get_contents($filePath), basename($filePath))
                ->post($url, [
                    'messaging_product' => 'whatsapp',
                    'type' => $mimeType,
                ]);

            return [
                'success' => $response->successful(),
                'media_id' => $response->json('id'),
                'data' => $response->json(),
            ];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function getMediaUrl(WhatsappAccount $account, string $mediaId): ?string
    {
        $url = "{$this->apiUrl}/{$mediaId}";

        try {
            $response = Http::withToken($account->access_token)
                ->timeout(15)
                ->get($url);

            return $response->json('url');
        } catch (\Exception $e) {
            Log::channel('whatsapp')->error('Get media URL failed', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function downloadMedia(WhatsappAccount $account, string $mediaUrl): ?string
    {
        try {
            $response = Http::withToken($account->access_token)
                ->timeout(30)
                ->get($mediaUrl);

            if ($response->successful()) {
                $extension = $this->getExtensionFromMime($response->header('Content-Type'));
                $filename = 'media/' . uniqid('wa_') . '.' . $extension;
                \Storage::disk('public')->put($filename, $response->body());
                return $filename;
            }
        } catch (\Exception $e) {
            Log::channel('whatsapp')->error('Download media failed', ['error' => $e->getMessage()]);
        }

        return null;
    }

    // ──────────────────────────────────
    // BUSINESS PROFILE
    // ──────────────────────────────────
    public function getBusinessProfile(WhatsappAccount $account): array
    {
        $url = "{$this->apiUrl}/{$account->phone_number_id}/whatsapp_business_profile";

        try {
            $response = Http::withToken($account->access_token)
                ->timeout(15)
                ->get($url, [
                    'fields' => 'about,address,description,email,profile_picture_url,websites,vertical',
                ]);

            return [
                'success' => $response->successful(),
                'data' => $response->json('data.0', []),
            ];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function updateBusinessProfile(WhatsappAccount $account, array $profileData): array
    {
        $url = "{$this->apiUrl}/{$account->phone_number_id}/whatsapp_business_profile";

        $payload = [
            'messaging_product' => 'whatsapp',
        ];

        foreach (['about', 'address', 'description', 'email', 'vertical', 'profile_picture_url'] as $key) {
            if (isset($profileData[$key]) && $profileData[$key] !== null && $profileData[$key] !== '') {
                $payload[$key] = $profileData[$key];
            }
        }

        if (!empty($profileData['websites']) && is_array($profileData['websites'])) {
            $payload['websites'] = array_values(array_filter($profileData['websites']));
        }

        try {
            $response = Http::withToken($account->access_token)
                ->timeout(30)
                ->post($url, $payload);

            $result = $response->json();

            return [
                'success' => $response->successful(),
                'data' => $result,
                'status_code' => $response->status(),
                'error' => $result['error']['message'] ?? null,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function getPhoneNumberInfo(WhatsappAccount $account): array
    {
        $url = "{$this->apiUrl}/{$account->phone_number_id}";

        try {
            $response = Http::withToken($account->access_token)
                ->timeout(15)
                ->get($url, [
                    'fields' => 'verified_name,quality_rating,display_phone_number,status,name_status',
                ]);

            return [
                'success' => $response->successful(),
                'data' => $response->json(),
            ];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // ──────────────────────────────────
    // WEBHOOK REGISTRATION
    // ──────────────────────────────────
    public function registerWebhook(WhatsappAccount $account, string $callbackUrl): array
    {
        $url = "{$this->apiUrl}/{$account->waba_id}/subscribed_apps";

        try {
            $response = Http::withToken($account->access_token)
                ->timeout(15)
                ->post($url);

            return [
                'success' => $response->successful(),
                'data' => $response->json(),
            ];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // ──────────────────────────────────
    // PRIVATE HELPERS
    // ──────────────────────────────────
    protected function sendRequest(WhatsappAccount $account, array $payload): array
    {
        $url = "{$this->apiUrl}/{$account->phone_number_id}/messages";

        try {
            $response = Http::withToken($account->access_token)
                ->timeout(30)
                ->retry(2, 1000)
                ->post($url, $payload);

            $result = $response->json();

            $isReadReceiptRequest = ($payload['status'] ?? null) === 'read' && isset($payload['message_id']);

            if ($isReadReceiptRequest) {
                Log::channel('whatsapp')->info('Message marked as read', [
                    'phone_number_id' => $account->phone_number_id,
                    'message_id' => $payload['message_id'],
                    'status_code' => $response->status(),
                    'success' => $result['success'] ?? $response->successful(),
                ]);
            } else {
                Log::channel('whatsapp')->info('Message sent', [
                    'phone_number_id' => $account->phone_number_id,
                    'to' => $payload['to'] ?? null,
                    'type' => $payload['type'] ?? null,
                    'status_code' => $response->status(),
                    'wamid' => $result['messages'][0]['id'] ?? null,
                ]);
            }

            if ($response->successful()) {
                return [
                    'success' => true,
                    'wamid' => $result['messages'][0]['id'] ?? ($isReadReceiptRequest ? ($payload['message_id'] ?? null) : null),
                    'message_status' => $result['messages'][0]['message_status'] ?? ($isReadReceiptRequest ? 'read' : 'accepted'),
                    'data' => $result,
                ];
            }

            return [
                'success' => false,
                'error_code' => $result['error']['code'] ?? $response->status(),
                'error_message' => $result['error']['message'] ?? 'Unknown error',
                'data' => $result,
            ];
        } catch (\Exception $e) {
            Log::channel('whatsapp')->error('Message send failed', [
                'phone_number_id' => $account->phone_number_id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error_code' => 'EXCEPTION',
                'error_message' => $e->getMessage(),
            ];
        }
    }

    protected function formatPhone(string $phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);

        if (strlen($phone) === 10) {
            $phone = '91' . $phone;
        }

        return $phone;
    }

    protected function getExtensionFromMime(string $mimeType): string
    {
        $map = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'video/mp4' => 'mp4',
            'video/3gpp' => '3gp',
            'audio/aac' => 'aac',
            'audio/mp4' => 'm4a',
            'audio/mpeg' => 'mp3',
            'audio/ogg' => 'ogg',
            'application/pdf' => 'pdf',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        ];

        return $map[$mimeType] ?? 'bin';
    }

public function createFlow(WhatsappAccount $account, array $payload): array
{
    $url = "{$this->apiUrl}/{$account->waba_id}/flows";

    try {
        $response = \Illuminate\Support\Facades\Http::withToken($account->access_token)
            ->timeout(60)
            ->post($url, $payload);

        $result = $response->json();

        \Log::channel('whatsapp')->info('Flow created', [
            'waba_id' => $account->waba_id,
            'payload' => $payload,
            'response' => $result,
            'status' => $response->status(),
        ]);

        return [
            'success' => $response->successful(),
            'data' => $result,
            'status_code' => $response->status(),
            'error' => $result['error']['message'] ?? null,
            'error_code' => $result['error']['code'] ?? null,
            'error_subcode' => $result['error']['error_subcode'] ?? null,
            'error_user_title' => $result['error']['error_user_title'] ?? null,
            'error_user_msg' => $result['error']['error_user_msg'] ?? null,
        ];
    } catch (\Exception $e) {
        \Log::channel('whatsapp')->error('Flow creation failed', ['error' => $e->getMessage()]);
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

public function updateFlow(WhatsappAccount $account, string $flowId, array $payload): array
{
    // Meta's POST /{flow-id} endpoint only updates metadata (name, categories, etc.) —
    // it silently ignores a `flow_json` field. The flow's JSON content can only be
    // replaced via the /{flow-id}/assets multipart upload endpoint.
    $metadata = array_filter([
        'name' => $payload['name'] ?? null,
        'categories' => $payload['categories'] ?? null,
    ], fn($value) => $value !== null);

    $metadataResult = null;

    try {
        if (!empty($metadata)) {
            $metaResponse = \Illuminate\Support\Facades\Http::withToken($account->access_token)
                ->timeout(30)
                ->post("{$this->apiUrl}/{$flowId}", $metadata);

            $metadataResult = $metaResponse->json();

            \Log::channel('whatsapp')->info('Flow metadata update response', [
                'flow_id' => $flowId,
                'status' => $metaResponse->status(),
                'payload' => $metadata,
                'response' => $metadataResult,
            ]);

            if (!$metaResponse->successful()) {
                return [
                    'success' => false,
                    'data' => $metadataResult,
                    'status_code' => $metaResponse->status(),
                    'error' => $metadataResult['error']['message'] ?? null,
                    'error_code' => $metadataResult['error']['code'] ?? null,
                    'error_subcode' => $metadataResult['error']['error_subcode'] ?? null,
                    'error_user_title' => $metadataResult['error']['error_user_title'] ?? null,
                    'error_user_msg' => $metadataResult['error']['error_user_msg'] ?? null,
                ];
            }
        }

        if (!isset($payload['flow_json'])) {
            return [
                'success' => true,
                'data' => $metadataResult,
                'status_code' => 200,
                'error' => null,
                'error_code' => null,
                'error_subcode' => null,
                'error_user_title' => null,
                'error_user_msg' => null,
            ];
        }

        $flowJson = json_encode($payload['flow_json']);

        $response = \Illuminate\Support\Facades\Http::withToken($account->access_token)
            ->timeout(30)
            ->attach('file', $flowJson, 'flow.json', ['Content-Type' => 'application/json'])
            ->post("{$this->apiUrl}/{$flowId}/assets", [
                'name' => 'flow.json',
                'asset_type' => 'FLOW_JSON',
            ]);

        $result = $response->json();

        \Log::channel('whatsapp')->info('Flow JSON asset update response', [
            'flow_id' => $flowId,
            'status' => $response->status(),
            'response' => $result,
        ]);

        $validationErrors = collect($result['validation_errors'] ?? [])->filter();

        return [
            'success' => $response->successful() && $validationErrors->isEmpty(),
            'data' => $result,
            'status_code' => $response->status(),
            'validation_errors' => $validationErrors->values()->toArray(),
            'error' => $result['error']['message'] ?? ($validationErrors->isNotEmpty() ? 'Flow JSON has validation errors.' : null),
            'error_code' => $result['error']['code'] ?? null,
            'error_subcode' => $result['error']['error_subcode'] ?? null,
            'error_user_title' => $result['error']['error_user_title'] ?? null,
            'error_user_msg' => $result['error']['error_user_msg'] ?? null,
        ];
    } catch (\Exception $e) {
        \Log::channel('whatsapp')->error('Flow update failed', [
            'flow_id' => $flowId,
            'error' => $e->getMessage(),
        ]);

        return ['success' => false, 'error' => $e->getMessage()];
    }
}

public function publishFlow(WhatsappAccount $account, string $flowId): array
{
    $url = "{$this->apiUrl}/{$flowId}/publish";

    try {
        $response = \Illuminate\Support\Facades\Http::withToken($account->access_token)
            ->timeout(60)
            ->post($url);

        $result = $response->json();

        \Log::channel('whatsapp')->info('Flow publish response', [
            'flow_id' => $flowId,
            'status' => $response->status(),
            'response' => $result,
        ]);

        return [
            'success' => $response->successful(),
            'data' => $result,
            'status_code' => $response->status(),
            'error' => $result['error']['message'] ?? null,
            'error_code' => $result['error']['code'] ?? null,
            'error_subcode' => $result['error']['error_subcode'] ?? null,
            'error_user_title' => $result['error']['error_user_title'] ?? null,
            'error_user_msg' => $result['error']['error_user_msg'] ?? null,
        ];
    } catch (\Exception $e) {
        \Log::channel('whatsapp')->error('Flow publish failed', [
            'flow_id' => $flowId,
            'error' => $e->getMessage(),
        ]);

        return [
            'success' => false,
            'error' => $e->getMessage(),
        ];
    }
}

public function deprecateFlow(WhatsappAccount $account, string $flowId): array
{
    $url = "{$this->apiUrl}/{$flowId}/deprecate";

    try {
        $response = \Illuminate\Support\Facades\Http::withToken($account->access_token)
            ->timeout(60)
            ->post($url);

        $result = $response->json();

        return [
            'success' => $response->successful(),
            'data' => $result,
            'status_code' => $response->status(),
            'error' => $result['error']['message'] ?? null,
        ];
    } catch (\Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}
public function getFlows(WhatsappAccount $account): array
{
    $url = "{$this->apiUrl}/{$account->waba_id}/flows";

    try {
        $response = \Illuminate\Support\Facades\Http::withToken($account->access_token)
            ->timeout(60)
            ->get($url);

        $result = $response->json();

        \Log::channel('whatsapp')->info('Fetched Meta flows', [
            'waba_id' => $account->waba_id,
            'status' => $response->status(),
            'count' => count($result['data'] ?? []),
        ]);

        return [
            'success' => $response->successful(),
            'data' => $result['data'] ?? [],
            'status_code' => $response->status(),
            'error' => $result['error']['message'] ?? null,
        ];
    } catch (\Exception $e) {
        \Log::channel('whatsapp')->error('Failed to fetch flows', [
            'waba_id' => $account->waba_id,
            'error' => $e->getMessage(),
        ]);

        return [
            'success' => false,
            'data' => [],
            'error' => $e->getMessage(),
        ];
    }
}

public function getFlowDetails(WhatsappAccount $account, string $flowId): array
{
    $url = "{$this->apiUrl}/{$flowId}";

    try {
        $response = \Illuminate\Support\Facades\Http::withToken($account->access_token)
            ->timeout(60)
            ->get($url);

        $result = $response->json();

        return [
            'success' => $response->successful(),
            'data' => $result,
            'status_code' => $response->status(),
            'error' => $result['error']['message'] ?? null,
        ];
    } catch (\Exception $e) {
        return [
            'success' => false,
            'data' => [],
            'error' => $e->getMessage(),
        ];
    }
}

public function getFlowValidationErrors(WhatsappAccount $account, string $flowId): array
{
    $url = "{$this->apiUrl}/{$flowId}";

    try {
        $response = \Illuminate\Support\Facades\Http::withToken($account->access_token)
            ->timeout(60)
            ->get($url, ['fields' => 'validation_errors,status,json_version']);

        $result = $response->json();

        return [
            'success' => $response->successful(),
            'validation_errors' => $result['validation_errors'] ?? [],
            'status' => $result['status'] ?? null,
            'json_version' => $result['json_version'] ?? null,
            'error' => $result['error']['message'] ?? null,
        ];
    } catch (\Exception $e) {
        return [
            'success' => false,
            'validation_errors' => [],
            'error' => $e->getMessage(),
        ];
    }
}


public function sendFlowMessage(
    WhatsappAccount $account,
    string $to,
    string $flowId,
    string $flowToken,
    string $flowCta,
    ?array $flowActionData = null,
    string $mode = 'published'
): array {
    $payload = [
        'messaging_product' => 'whatsapp',
        'to' => $this->formatPhone($to),
        'type' => 'interactive',
        'interactive' => [
            'type' => 'flow',
            'header' => [
                'type' => 'text',
                'text' => 'Open Form'
            ],
            'body' => [
                'text' => 'Tap below to continue'
            ],
            'footer' => [
                'text' => 'Powered by Whatify'
            ],
            'action' => [
                'name' => 'flow',
                'parameters' => [
                    'flow_message_version' => '3',
                    'flow_token' => $flowToken,
                    'flow_id' => $flowId,
                    'flow_cta' => $flowCta,
                    'mode' => $mode,
                ],
            ],
        ],
    ];

    if ($flowActionData) {
        $payload['interactive']['action']['parameters']['flow_action'] = 'navigate';
        $payload['interactive']['action']['parameters']['flow_action_payload'] = [
            'screen' => $flowActionData['screen'] ?? 'FIRST_ENTRY_SCREEN',
            'data' => $flowActionData['data'] ?? new \stdClass(),
        ];
    }

    return $this->sendRequest($account, $payload);
}
}