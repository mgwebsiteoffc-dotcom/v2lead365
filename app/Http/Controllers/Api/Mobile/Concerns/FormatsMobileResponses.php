<?php

namespace App\Http\Controllers\Api\Mobile\Concerns;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Shared response/error envelope and formatting for the mobile API contract
 * (see "Whatify Mobile Application — Complete API Contract.md" §2).
 */
trait FormatsMobileResponses
{
    protected function authorizeMobileConversation(Conversation $conversation, $owner): ?JsonResponse
    {
        if ($conversation->user_id !== $owner->id) {
            return $this->mobileError('Conversation not found.', 'CONVERSATION_NOT_FOUND', 404);
        }

        return null;
    }

    protected function mobileError(string $message, string $code, int $status, ?array $errors = null): JsonResponse
    {
        $payload = [
            'message' => $message,
            'code' => $code,
            'request_id' => 'req_'.Str::ulid(),
        ];

        if ($errors) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }

    /**
     * Splits a free-form phone string into [country_code, local 10-digit number],
     * matching the normalization already used by ContactController::store.
     */
    protected function normalizePhone(string $rawPhone): array
    {
        $digits = preg_replace('/[^0-9]/', '', $rawPhone);

        if (strlen($digits) > 10) {
            return [substr($digits, 0, -10), substr($digits, -10)];
        }

        return ['91', $digits];
    }

    protected function formatPhone(?string $countryCode, string $phone): string
    {
        return '+'.($countryCode ?: '91').$phone;
    }

    protected function formatMobileContact(Contact $contact): array
    {
        $custom = $contact->custom_attributes ?? [];

        return [
            'id' => $contact->id,
            'name' => $contact->name,
            'phone' => $this->formatPhone($contact->country_code, $contact->phone),
            'email' => $contact->email,
            'company' => $custom['company'] ?? null,
            'status' => $contact->status,
            'tags' => $contact->relationLoaded('tags')
                ? $contact->tags->map(fn ($tag) => ['id' => $tag->id, 'name' => $tag->name])->values()
                : [],
            'created_at' => $contact->created_at?->toIso8601String(),
        ];
    }

    protected function formatMobileConversation(Conversation $conversation): array
    {
        return [
            'id' => $conversation->id,
            'status' => $conversation->status,
            'unread_count' => $conversation->unread_count,
            'is_bot_active' => $conversation->is_bot_active,
            'ai_agent_enabled' => $conversation->ai_agent_enabled,
            'service_window_open' => $this->isServiceWindowOpen($conversation),
            'contact' => $conversation->relationLoaded('contact') && $conversation->contact
                ? $this->formatMobileContact($conversation->contact)
                : null,
            'assigned_agent' => $conversation->relationLoaded('assignedAgent') && $conversation->assignedAgent
                ? ['id' => $conversation->assignedAgent->id, 'name' => $conversation->assignedAgent->name]
                : null,
            'taken_over_at' => $conversation->taken_over_at?->toIso8601String(),
            'taken_over_by' => $conversation->taken_over_by,
            'created_at' => $conversation->created_at?->toIso8601String(),
        ];
    }

    /**
     * WhatsApp's 24h customer-service window: open only if the contact has
     * messaged in (inbound) within the last 24 hours.
     */
    protected function isServiceWindowOpen(Conversation $conversation): bool
    {
        $lastInboundAt = Message::where('conversation_id', $conversation->id)
            ->where('direction', 'inbound')
            ->max('created_at');

        return $lastInboundAt && Carbon::parse($lastInboundAt)->gt(now()->subHours(24));
    }
}
