<?php

namespace App\Services;

use App\Models\BulkCampaign;
use App\Models\BulkCampaignRecipient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Delivers one campaign message to one recipient over the campaign's channel. */
class BulkCampaignSender
{
    /**
     * @return array{ok: bool, error?: string, id?: ?string}
     */
    public function send(BulkCampaign $campaign, BulkCampaignRecipient $recipient): array
    {
        return match ($campaign->channel) {
            'email' => $this->sendEmail($campaign, $recipient),
            'whatsapp' => $campaign->whatsapp_mode === 'api' ? $this->sendWhatsAppTemplate($campaign, $recipient) : ['ok' => false, 'error' => 'WhatsApp links campaigns are sent manually from the links page.'],
            'sms' => $this->sendSms($campaign, $recipient),
            default => ['ok' => false, 'error' => 'Unknown channel.'],
        };
    }

    public function smsConfigured(): bool
    {
        return config('services.msg91.key') !== null && config('services.msg91.key') !== '';
    }

    protected function sendEmail(BulkCampaign $campaign, BulkCampaignRecipient $recipient): array
    {
        try {
            Mail::raw($campaign->messageFor($recipient->name), function ($mail) use ($campaign, $recipient): void {
                $mail->to($recipient->contact, $recipient->name ?? null)->subject($campaign->subjectFor($recipient->name));
            });

            return ['ok' => true];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /** WhatsApp Business API: approved template through the organisation's connected number. */
    protected function sendWhatsAppTemplate(BulkCampaign $campaign, BulkCampaignRecipient $recipient): array
    {
        $account = app(WhatsappBusinessService::class)->primaryAccount((int) $campaign->organization_id);

        if (!$account || !$account->isConnected() || empty($account->phone_number_id) || empty($account->access_token)) {
            return ['ok' => false, 'error' => 'No connected WhatsApp Business number.'];
        }

        $template = [
            'name' => (string) $campaign->template_name,
            'language' => ['code' => (string) ($campaign->template_language ?: 'en')],
        ];

        if ($campaign->personalise) {
            $template['components'] = [[
                'type' => 'body',
                'parameters' => [['type' => 'text', 'text' => (string) ($recipient->name ?? 'there')]],
            ]];
        }

        try {
            $version = (string) config('leadflow.whatsapp.api_version', 'v21.0');
            $response = Http::withToken((string) $account->access_token)
                ->timeout(30)
                ->post("https://graph.facebook.com/{$version}/{$account->phone_number_id}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => $this->digits($recipient->contact),
                    'type' => 'template',
                    'template' => $template,
                ]);

            if ($response->successful()) {
                return ['ok' => true, 'id' => $response->json('messages.0.id')];
            }

            $error = $response->json('error.message') ?: ('HTTP ' . $response->status());

            return ['ok' => false, 'error' => $error];
        } catch (\Throwable $e) {
            Log::warning('Bulk campaign WhatsApp send failed', ['campaign' => $campaign->id, 'error' => $e->getMessage()]);

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /** MSG91 transactional SMS (configure services.msg91.key and services.msg91.sender). */
    protected function sendSms(BulkCampaign $campaign, BulkCampaignRecipient $recipient): array
    {
        if (!$this->smsConfigured()) {
            return ['ok' => false, 'error' => 'SMS provider is not configured.'];
        }

        try {
            $response = Http::asForm()
                ->timeout(30)
                ->post('https://api.msg91.com/api/v2/sendsms', [
                    'authkey' => config('services.msg91.key'),
                    'sender' => config('services.msg91.sender', 'LEAD365'),
                    'route' => config('services.msg91.route', '4'),
                    'country' => config('services.msg91.country', '91'),
                    'mobiles' => $this->digits($recipient->contact),
                    'message' => $campaign->messageFor($recipient->name),
                ]);

            if ($response->successful() && $response->json('type') !== 'error') {
                return ['ok' => true];
            }

            return ['ok' => false, 'error' => (string) ($response->json('message') ?: ('HTTP ' . $response->status()))];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /** wa.me link for a recipient (used by the manual "WhatsApp links" mode). */
    public function whatsappLink(BulkCampaign $campaign, BulkCampaignRecipient $recipient): string
    {
        return 'https://wa.me/' . $this->digits($recipient->contact) . '?text=' . urlencode($campaign->messageFor($recipient->name));
    }

    protected function digits(?string $value): string
    {
        $digits = preg_replace('/\D+/', '', (string) $value) ?? '';

        // Indian numbers without a country code get +91
        if (strlen($digits) === 10) {
            $digits = '91' . $digits;
        }

        return $digits;
    }
}
