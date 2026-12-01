<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Api\Mobile\Concerns\FormatsMobileResponses;
use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\WhatsappAccount;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Mobile app API contract §9 — "Start a new conversation (currently missing)".
 * Kept separate from Api\ConversationApiController so the existing read/reply
 * routes are untouched.
 */
class MobileConversationController extends Controller
{
    use FormatsMobileResponses;

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'contact_id' => 'nullable|integer',
            'phone' => 'nullable|string|max:20',
            'name' => 'nullable|string|max:255',
            'whatsapp_account_id' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return $this->mobileError('The given data was invalid.', 'VALIDATION_ERROR', 422, $validator->errors()->toArray());
        }

        $validated = $validator->validated();

        if (empty($validated['contact_id']) && empty($validated['phone'])) {
            return $this->mobileError('Provide either contact_id or phone.', 'VALIDATION_ERROR', 422, [
                'contact_id' => ['contact_id or phone is required.'],
            ]);
        }

        $user = $request->user();
        $owner = $user->getBusinessOwner() ?? $user;

        $contact = ! empty($validated['contact_id'])
            ? $this->resolveContactById($owner, (int) $validated['contact_id'])
            : $this->resolveContactByPhone($owner, $validated['phone'], $validated['name'] ?? null);

        if ($contact instanceof \Illuminate\Http\JsonResponse) {
            return $contact;
        }

        $account = ! empty($validated['whatsapp_account_id'])
            ? $this->resolveAccountById($owner, (int) $validated['whatsapp_account_id'])
            : $this->resolveDefaultAccount($owner);

        if ($account instanceof \Illuminate\Http\JsonResponse) {
            return $account;
        }

        $existing = Conversation::where('user_id', $owner->id)
            ->where('contact_id', $contact->id)
            ->where('status', 'open')
            ->first();

        if ($existing) {
            $existing->load(['contact', 'assignedAgent:id,name']);

            return response()->json([
                'data' => $this->formatMobileConversation($existing),
            ], 200);
        }

        $conversation = Conversation::create([
            'user_id' => $owner->id,
            'contact_id' => $contact->id,
            'whatsapp_account_id' => $account->id,
            'status' => 'open',
            'priority' => 'medium',
            'is_bot_active' => true,
            'unread_count' => 0,
        ]);

        $conversation->load(['contact', 'assignedAgent:id,name']);

        return response()->json([
            'data' => $this->formatMobileConversation($conversation),
        ], 201);
    }

    /**
     * Mobile app API contract §7 — atomic human takeover.
     * Mirrors InboxController::takeOver's state transition (is_bot_active=false,
     * ai_agent_enabled=false, current_handler=human) plus assignment/status/
     * takeover-audit fields, in one request instead of four separate ones.
     */
    public function takeover(Request $request, Conversation $conversation)
    {
        $validator = Validator::make($request->all(), [
            'agent_id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return $this->mobileError('The given data was invalid.', 'VALIDATION_ERROR', 422, $validator->errors()->toArray());
        }

        $user = $request->user();
        $owner = $user->getBusinessOwner() ?? $user;

        if ($error = $this->authorizeMobileConversation($conversation, $owner)) {
            return $error;
        }

        $agentId = (int) $validator->validated()['agent_id'];

        if (! $this->isOwnerOrTeamMember($owner, $agentId)) {
            return $this->mobileError('agent_id must be the business owner or an active team member.', 'AGENT_NOT_IN_TEAM', 422);
        }

        $conversation->update([
            'assigned_agent_id' => $agentId,
            'status' => 'open',
            'is_bot_active' => false,
            'ai_agent_enabled' => false,
            'bot_paused_until' => null,
            'current_handler' => 'human',
            'taken_over_at' => now(),
            'taken_over_by' => $agentId,
        ]);

        $conversation->load(['contact', 'assignedAgent:id,name']);

        return response()->json([
            'data' => $this->formatMobileConversation($conversation),
        ]);
    }

    /**
     * Mobile app API contract §6.4 — explicit-state replacement for
     * POST /conversations/{id}/toggle-bot, safe to retry after a timeout.
     */
    public function setAutomation(Request $request, Conversation $conversation)
    {
        return $this->setConversationFlag($request, $conversation, 'is_bot_active', ['bot_paused_until' => null]);
    }

    /**
     * Mobile app API contract §6.4 — explicit-state replacement for
     * POST /conversations/{id}/toggle-ai-agent.
     */
    public function setAiAgent(Request $request, Conversation $conversation)
    {
        return $this->setConversationFlag($request, $conversation, 'ai_agent_enabled');
    }

    protected function setConversationFlag(Request $request, Conversation $conversation, string $field, array $extra = [])
    {
        $validator = Validator::make($request->all(), [
            'enabled' => 'required|boolean',
        ]);

        if ($validator->fails()) {
            return $this->mobileError('The given data was invalid.', 'VALIDATION_ERROR', 422, $validator->errors()->toArray());
        }

        $user = $request->user();
        $owner = $user->getBusinessOwner() ?? $user;

        if ($error = $this->authorizeMobileConversation($conversation, $owner)) {
            return $error;
        }

        $conversation->update([$field => $validator->validated()['enabled'], ...$extra]);
        $conversation->refresh();

        return response()->json([
            'data' => [
                'id' => $conversation->id,
                'status' => $conversation->status,
                'is_bot_active' => $conversation->is_bot_active,
                'bot_paused_until' => $conversation->bot_paused_until?->toIso8601String(),
                'ai_agent_enabled' => $conversation->ai_agent_enabled,
            ],
        ]);
    }

    protected function isOwnerOrTeamMember($owner, int $userId): bool
    {
        if ($owner->id === $userId) {
            return true;
        }

        return $owner->team?->activeMembers()->where('member_user_id', $userId)->exists() ?? false;
    }

    protected function resolveContactById($owner, int $contactId)
    {
        $contact = Contact::where('id', $contactId)->where('user_id', $owner->id)->first();

        return $contact ?: $this->mobileError('Contact not found.', 'CONTACT_NOT_FOUND', 404);
    }

    protected function resolveContactByPhone($owner, string $rawPhone, ?string $name)
    {
        [$countryCode, $phone] = $this->normalizePhone($rawPhone);

        $contact = Contact::where('user_id', $owner->id)->where('phone', $phone)->first();

        if ($contact) {
            return $contact;
        }

        if (! $owner->canUseFeature('contacts_limit')) {
            return $this->mobileError('Contact limit reached for your plan. Please upgrade.', 'CONTACT_LIMIT_REACHED', 422);
        }

        $contact = Contact::create([
            'user_id' => $owner->id,
            'name' => $name,
            'phone' => $phone,
            'country_code' => $countryCode,
            'status' => 'active',
            'source' => 'mobile_app',
            'opted_in_at' => now(),
        ]);

        ActivityLogger::log('contact_created', 'Contact', $contact->id);

        return $contact;
    }

    protected function resolveAccountById($owner, int $accountId)
    {
        $account = WhatsappAccount::where('id', $accountId)
            ->where('user_id', $owner->id)
            ->where('status', 'connected')
            ->first();

        return $account ?: $this->mobileError('WhatsApp account not found or not connected.', 'WHATSAPP_ACCOUNT_NOT_CONNECTED', 422);
    }

    protected function resolveDefaultAccount($owner)
    {
        $connected = WhatsappAccount::where('user_id', $owner->id)->where('status', 'connected')->get();

        if ($connected->count() === 1) {
            return $connected->first();
        }

        return $this->mobileError(
            $connected->isEmpty()
                ? 'No connected WhatsApp account. Connect a number before starting a conversation.'
                : 'Multiple WhatsApp accounts are connected — pass whatsapp_account_id to choose one.',
            'WHATSAPP_ACCOUNT_AMBIGUOUS',
            422
        );
    }
}
