<?php

namespace App\Jobs;

use App\Models\MessageTemplate;
use App\Models\WhatsappAccount;
use App\Services\WhatsappApiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncTemplates implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 120;

    public function __construct(
        public WhatsappAccount $account
    ) {}

    public function handle(WhatsappApiService $whatsappApi = null): void
    {
        if (!$whatsappApi) {
            $whatsappApi = app(WhatsappApiService::class);
        }

        $account = $this->account->fresh();

        if (!$account || !$account->access_token) {
            Log::channel('whatsapp')->error('Template sync: No access token', ['account_id' => $this->account->id]);
            return;
        }

        Log::channel('whatsapp')->info('Starting template sync', [
            'account_id' => $account->id,
            'waba_id' => $account->waba_id,
        ]);

        $result = $whatsappApi->getTemplates($account);

        if (!$result['success']) {
            Log::channel('whatsapp')->error('Template sync failed', [
                'account_id' => $account->id,
                'error' => $result['error'] ?? 'Unknown error',
            ]);
            return;
        }

        $remoteTemplates = $result['data'] ?? [];
        $synced = 0;

        foreach ($remoteTemplates as $remote) {
            $name = $remote['name'] ?? null;
            if (!$name) continue;

            $language = $remote['language'] ?? 'en';
            $status = strtolower($remote['status'] ?? 'pending');
            $category = strtolower($remote['category'] ?? 'utility');

            // Extract components
            $components = $remote['components'] ?? [];
            $header = null;
            $bodyText = '';
            $footer = null;
            $buttons = null;

            foreach ($components as $component) {
                $componentType = strtoupper($component['type'] ?? '');

                if ($componentType === 'HEADER') {
                    $format = $component['format'] ?? 'TEXT';
                    $header = [
                        'type' => strtolower($format),
                        'text' => $component['text'] ?? null,
                    ];
                } elseif ($componentType === 'BODY') {
                    $bodyText = $component['text'] ?? '';
                } elseif ($componentType === 'FOOTER') {
                    $footer = $component['text'] ?? null;
                } elseif ($componentType === 'BUTTONS') {
                    $buttons = $component['buttons'] ?? null;
                }
            }

            $template = MessageTemplate::updateOrCreate(
                [
                    'user_id' => $account->user_id,
                    'whatsapp_account_id' => $account->id,
                    'name' => $name,
                    'language' => $language,
                ],
                [
                    'template_id_meta' => $remote['id'] ?? null,
                    'category' => $category,
                    'status' => $status,
                    'header' => $header,
                    'body' => $bodyText,
                    'footer' => $footer,
                    'buttons' => $buttons,
                    'rejection_reason' => $remote['rejected_reason'] ?? null,
                ]
            );

            $synced++;
        }

        Log::channel('whatsapp')->info('Templates synced', [
            'account_id' => $account->id,
            'synced' => $synced,
        ]);
    }
}