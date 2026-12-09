<?php

namespace App\Services;

use App\Models\Automation;
use App\Models\AutomationLog;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\PipelineStage;
use App\Models\AisensySetting;
use App\Models\User;
use App\Models\WhatifySetting;
use App\Models\WhatsappAutomationMessage;
use App\Models\WhatsappPlatformSetting;
use App\Models\WhatsappPlatformTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AutomationService
{
    public function __construct(
        protected WhatifyService $whatifyService,
        protected AisensyService $aisensyService,
        protected WalletService $walletService
    ) {}

    /**
     * Run automations for a given trigger
     */
    public function runTrigger(string $triggerType, Lead $lead, array $context = []): void
    {
        $automations = Automation::where('organization_id', $lead->organization_id)
            ->where('trigger_type', $triggerType)
            ->where('is_active', true)
            ->get();

        foreach ($automations as $automation) {
            if ($this->checkConditions($automation, $lead, $context)) {
                $this->executeAutomation($automation, $lead, $context);
            }
        }
    }

    /**
     * Check if automation conditions are met
     */
    protected function checkConditions(Automation $automation, Lead $lead, array $context): bool
    {
        $conditions = $automation->trigger_conditions ?? [];

        if (empty($conditions)) {
            return true;
        }

        foreach ($conditions as $condition) {
            $field = $condition['field'] ?? '';
            $operator = $condition['operator'] ?? 'equals';
            $value = $condition['value'] ?? '';

            $leadValue = match ($field) {
                'source' => $lead->source,
                'priority' => $lead->priority,
                'stage_id' => $lead->pipeline_stage_id,
                'assigned_to' => $lead->assigned_to,
                'city' => $lead->city,
                'campaign' => $lead->source_campaign,
                'page' => $lead->source_page_id !== null ? (string) $lead->source_page_id : null,
                'new_stage_id' => $context['new_stage_id'] ?? null,
                'old_stage_id' => $context['old_stage_id'] ?? null,
                // 'true' / 'false' strings so the builder's "equals true" condition compares cleanly
                'new_stage_is_won' => ($context['new_stage_is_won'] ?? $lead->stage?->is_won) ? 'true' : 'false',
                'new_stage_is_lost' => ($context['new_stage_is_lost'] ?? $lead->stage?->is_lost) ? 'true' : 'false',
                default => null,
            };

            $passes = match ($operator) {
                'equals' => $leadValue == $value,
                'not_equals' => $leadValue != $value,
                'contains' => str_contains((string) $leadValue, (string) $value),
                'not_empty' => !empty($leadValue),
                'is_empty' => empty($leadValue),
                default => true,
            };

            if (!$passes) {
                return false;
            }
        }

        return true;
    }

    /**
     * Execute all actions in an automation
     */
    protected function executeAutomation(Automation $automation, Lead $lead, array $context): void
    {
        $actionsExecuted = [];
        $hasError = false;
        $errorMessage = null;

        foreach ($automation->actions as $action) {
            try {
                $result = $this->executeAction($action, $lead, $automation, $context);
                $actionsExecuted[] = [
                    'type' => $action['type'],
                    'status' => 'success',
                    'result' => $result,
                ];

                // Delay between actions if specified
                if (!empty($action['delay_seconds'])) {
                    sleep(min($action['delay_seconds'], 5));
                }
            } catch (\Exception $e) {
                $hasError = true;
                $errorMessage = $e->getMessage();
                $actionsExecuted[] = [
                    'type' => $action['type'],
                    'status' => 'failed',
                    'error' => $e->getMessage(),
                ];

                Log::error("Automation action failed", [
                    'automation_id' => $automation->id,
                    'action_type' => $action['type'],
                    'lead_id' => $lead->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Log execution
        AutomationLog::create([
            'automation_id' => $automation->id,
            'lead_id' => $lead->id,
            'organization_id' => $lead->organization_id,
            'status' => $hasError ? 'failed' : 'success',
            'actions_executed' => $actionsExecuted,
            'error_message' => $errorMessage,
        ]);

        // Update automation stats
        $automation->increment('executions_count');
        $automation->update(['last_executed_at' => now()]);
    }

    /**
     * Execute a single action
     */
    protected function executeAction(array $action, Lead $lead, Automation $automation, array $context): string
    {
        return match ($action['type']) {
            'send_whatsapp' => $this->actionSendWhatsApp($action, $lead, $automation),
            'send_whatify_template' => $this->actionSendWhatifyTemplate($action, $lead),
            'send_aisensy_campaign' => $this->actionSendAisensyCampaign($action, $lead),
            'send_email' => $this->actionSendEmail($action, $lead),
            'add_note' => $this->actionAddNote($action, $lead),
            'change_stage' => $this->actionChangeStage($action, $lead),
            'change_priority' => $this->actionChangePriority($action, $lead),
            'assign_lead' => $this->actionAssignLead($action, $lead, $automation),
            'add_tag' => $this->actionAddTag($action, $lead),
            'create_follow_up' => $this->actionCreateFollowUp($action, $lead),
            'send_notification' => $this->actionSendNotification($action, $lead),
            'webhook' => $this->actionWebhook($action, $lead),
            default => throw new \Exception("Unknown action type: {$action['type']}"),
        };
    }

    /**
     * ACTION: Send WhatsApp message
     *
     * The builder only offers the billed template flow now ('whatify_template'
     * — a real send via the platform Whatify account, WHATIFY_API_KEY, billed
     * against the org wallet). The older 'link' mode (build a wa.me URL from
     * free text and just log it, nothing actually sent) is kept here only so
     * automations created before this action was billed keep running as
     * before — it can no longer be selected when creating or editing one.
     */
    protected function actionSendWhatsApp(array $action, Lead $lead, Automation $automation): string
    {
        if (($action['mode'] ?? 'link') === 'whatify_template') {
            return $this->actionSendWhatsAppViaWallet($action, $lead, $automation);
        }

        if (empty($lead->phone)) {
            return 'Skipped: No phone number';
        }

        $message = $this->replacePlaceholders($action['message'] ?? '', $lead);
        $phone = '91' . $lead->phone;
        $whatsappUrl = "https://wa.me/{$phone}?text=" . urlencode($message);

        // Log as activity
        $lead->activities()->create([
            'organization_id' => $lead->organization_id,
            'user_id' => null,
            'type' => 'whatsapp',
            'content' => "Auto WhatsApp: {$message}",
            'meta' => ['automated' => true, 'url' => $whatsappUrl],
        ]);

        return "WhatsApp queued for {$lead->phone}";
    }

    /**
     * ACTION: Send a platform-billed Whatify template via the wallet. May
     * resolve to several recipients (a "broadcast to a role" pick) — one
     * billed message is sent per recipient.
     */
    protected function actionSendWhatsAppViaWallet(array $action, Lead $lead, Automation $automation): string
    {
        $recipients = $this->resolveWhatsappRecipients($action, $lead);
        if (empty($recipients)) {
            return 'Skipped: ' . $this->whatsappRecipientErrorMessage($action, $lead);
        }

        $templateName = $action['template_name'] ?? null;
        if (empty($templateName)) {
            return 'Skipped: No template selected';
        }

        $platformSetting = WhatsappPlatformSetting::current();
        if (!$platformSetting->is_active) {
            return 'Skipped: WhatsApp automation is currently disabled by the platform admin.';
        }

        $apiKey = config('leadflow.whatsapp.whatify_api_key');
        if (empty($apiKey)) {
            return 'Skipped: Platform Whatify API key (WHATIFY_API_KEY) is not configured.';
        }

        $template = WhatsappPlatformTemplate::where('template_name', $templateName)
            ->where('is_enabled', true)
            ->first();

        if (!$template) {
            return 'Skipped: Template is not enabled for automation use.';
        }

        $organization = $lead->organization;
        $price = (float) $platformSetting->price_per_message;

        $bodyParams = array_map(
            fn ($param) => $this->replacePlaceholders((string) $param, $lead),
            $action['body_params'] ?? []
        );

        $sent = [];
        $failed = [];

        foreach ($recipients as $recipient) {
            $result = $this->sendBilledWhatsAppTemplate(
                $organization, $automation, $lead, $template, $templateName, $price, $recipient, $bodyParams, $apiKey
            );

            if ($result['success']) {
                $sent[] = $recipient['label'];
            } else {
                $failed[] = "{$recipient['label']}: {$result['message']}";
            }
        }

        if (empty($sent)) {
            return 'WhatsApp send failed: ' . implode('; ', $failed);
        }

        $summary = count($recipients) === 1
            ? "WhatsApp template '{$templateName}' sent to {$sent[0]} — ₹{$price} deducted from wallet"
            : "WhatsApp template '{$templateName}' sent to " . count($sent) . ' of ' . count($recipients) . " recipients ({$sent[0]}" . (count($sent) > 1 ? ', +' . (count($sent) - 1) . ' more' : '') . ') — ₹' . number_format($price * count($sent), 2) . ' deducted from wallet';

        if (!empty($failed)) {
            $summary .= '. Failed: ' . implode('; ', $failed);
        }

        return $summary;
    }

    /**
     * Send one billed template message to one resolved recipient, deducting
     * (or recording a failed, unbilled charge) as it goes. Split out of
     * actionSendWhatsAppViaWallet() so a "broadcast to a role" recipient can
     * be billed per-person without duplicating the wallet/API logic.
     *
     * @return array{success: bool, message: string}
     */
    protected function sendBilledWhatsAppTemplate(
        Organization $organization,
        Automation $automation,
        Lead $lead,
        WhatsappPlatformTemplate $template,
        string $templateName,
        float $price,
        array $recipient,
        array $bodyParams,
        string $apiKey
    ): array {
        if (!$this->walletService->hasSufficientBalance($organization, $price)) {
            return ['success' => false, 'message' => 'insufficient wallet balance'];
        }

        $digits = preg_replace('/[^0-9]/', '', $recipient['phone']);
        $phone = (strlen($digits) === 12 && str_starts_with($digits, '91')) ? $digits : '91' . $digits;

        $message = WhatsappAutomationMessage::create([
            'organization_id' => $organization->id,
            'automation_id' => $automation->id,
            'lead_id' => $lead->id,
            'platform_template_id' => $template->id,
            'template_name' => $templateName,
            'phone' => $phone,
            'variables' => $bodyParams,
            'status' => 'queued',
            'price' => $price,
        ]);

        $description = "WhatsApp template '{$templateName}' to {$recipient['label']} ({$phone})";

        $result = $this->whatifyService->sendTemplate($apiKey, $phone, $templateName, $bodyParams);

        // API failed: nothing is deducted. A failed entry is logged so it
        // shows as Failed on the wallet page.
        if (!$result['success']) {
            $failure = $this->walletService->recordFailedCharge(
                $organization,
                $price,
                WhatsappAutomationMessage::class,
                $message->id,
                $description,
                $result['message'] ?? 'send failed'
            );

            $message->update([
                'status' => 'failed',
                'wallet_transaction_id' => $failure->id,
                'error_message' => $result['message'] ?? 'Send failed',
                'whatify_response' => $result['data'] ?? null,
                'failed_at' => now(),
            ]);

            $lead->activities()->create([
                'organization_id' => $lead->organization_id,
                'user_id' => null,
                'type' => 'whatsapp',
                'content' => "Auto WhatsApp failed: {$templateName} to {$recipient['label']} — {$result['message']}",
                'meta' => ['automated' => true, 'template' => $templateName, 'success' => false],
            ]);

            return ['success' => false, 'message' => $result['message'] ?? 'send failed'];
        }

        // API accepted the message: deduct straight away as a completed debit.
        $charge = $this->walletService->charge(
            $organization,
            $price,
            WhatsappAutomationMessage::class,
            $message->id,
            $description
        );

        $message->update([
            'status' => 'sent',
            'wallet_transaction_id' => $charge->id,
            'whatify_message_id' => $result['data']['message_id'] ?? null,
            'whatify_response' => $result['data'] ?? null,
            'sent_at' => now(),
        ]);

        $lead->activities()->create([
            'organization_id' => $lead->organization_id,
            'user_id' => null,
            'type' => 'whatsapp',
            'content' => "Auto WhatsApp sent to {$recipient['label']}: {$templateName} (₹{$price} deducted from wallet)",
            'meta' => ['automated' => true, 'template' => $templateName, 'success' => true, 'whatsapp_message_id' => $message->id],
        ]);

        return ['success' => true, 'message' => 'sent'];
    }

    /**
     * Resolve who a "Send WhatsApp" (billed template) action should message:
     * the lead itself, a specific team member, whoever the lead is currently
     * assigned to (resolved dynamically at run time — useful for "remind the
     * agent" style automations where the assignee isn't known when the
     * automation is built), or every active member of a chosen role
     * (a "broadcast" — sends and bills one message per matching person).
     *
     * @return array<int, array{phone: string, label: string}> empty if
     *   unresolvable (no recipient configured, user(s) not found, or no
     *   phone on file).
     */
    protected function resolveWhatsappRecipients(array $action, Lead $lead): array
    {
        $recipientType = $action['recipient_type'] ?? 'lead';

        if ($recipientType !== 'team') {
            return empty($lead->phone) ? [] : [['phone' => $lead->phone, 'label' => $lead->name ?: 'the lead']];
        }

        $recipientUserId = (string) ($action['recipient_user_id'] ?? '');

        if (str_starts_with($recipientUserId, 'role:')) {
            $role = substr($recipientUserId, 5);

            $query = User::where('organization_id', $lead->organization_id)
                ->where('is_active', true)
                ->whereNotNull('phone')
                ->where('phone', '!=', '');

            match ($role) {
                'admin_manager' => $query->whereIn('role', ['admin', 'manager']),
                'all' => null,
                default => $query->where('role', $role),
            };

            return $query->get()->map(fn ($u) => ['phone' => $u->phone, 'label' => $u->name])->all();
        }

        $user = $recipientUserId === 'assigned'
            ? $lead->assignedUser
            : User::where('id', $recipientUserId)->where('organization_id', $lead->organization_id)->first();

        if (!$user || empty($user->phone)) {
            return [];
        }

        return [['phone' => $user->phone, 'label' => $user->name]];
    }

    protected function whatsappRecipientErrorMessage(array $action, Lead $lead): string
    {
        $recipientType = $action['recipient_type'] ?? 'lead';

        if ($recipientType !== 'team') {
            return 'Lead has no phone number';
        }

        $recipientUserId = (string) ($action['recipient_user_id'] ?? '');

        if (str_starts_with($recipientUserId, 'role:')) {
            return 'No active team member in that role has a phone number on file';
        }

        if ($recipientUserId === 'assigned') {
            return $lead->assignedUser
                ? "Assigned agent ({$lead->assignedUser->name}) has no phone number on file"
                : 'Lead has no assigned agent';
        }

        return 'Selected team member not found or has no phone number on file';
    }

    /**
     * ACTION: Send a Whatify WhatsApp template
     */
    protected function actionSendWhatifyTemplate(array $action, Lead $lead): string
    {
        if (empty($lead->phone)) {
            return 'Skipped: No phone number';
        }

        $templateName = $action['template_name'] ?? null;
        if (empty($templateName)) {
            return 'Skipped: No template selected';
        }

        $setting = WhatifySetting::where('organization_id', $lead->organization_id)->first();
        $apiKey = $setting?->getDecryptedApiKey();

        if (!$setting || !$setting->is_active || !$apiKey) {
            return 'Skipped: Whatify is not connected. Configure it under Whatify Integration.';
        }

        $bodyParams = array_map(
            fn ($param) => $this->replacePlaceholders((string) $param, $lead),
            $action['body_params'] ?? []
        );

        $digits = preg_replace('/[^0-9]/', '', $lead->phone);
        $phone = (strlen($digits) === 12 && str_starts_with($digits, '91')) ? $digits : '91' . $digits;

        $result = $this->whatifyService->sendTemplate($apiKey, $phone, $templateName, $bodyParams);

        $lead->activities()->create([
            'organization_id' => $lead->organization_id,
            'user_id' => null,
            'type' => 'whatsapp',
            'content' => $result['success']
                ? "Auto Whatify template sent: {$templateName}"
                : "Auto Whatify template failed: {$templateName} — {$result['message']}",
            'meta' => ['automated' => true, 'template' => $templateName, 'success' => $result['success']],
        ]);

        return $result['success']
            ? "Whatify template '{$templateName}' sent to {$lead->phone}"
            : "Whatify send failed: {$result['message']}";
    }

    /**
     * ACTION: Send an AiSensy WhatsApp campaign template
     */
    protected function actionSendAisensyCampaign(array $action, Lead $lead): string
    {
        if (empty($lead->phone)) {
            return 'Skipped: No phone number';
        }

        $setting = AisensySetting::where('organization_id', $lead->organization_id)->first();
        $apiKey = $setting?->getDecryptedApiKey();

        if (!$setting || !$setting->is_active || !$apiKey || !$setting->project_id) {
            return 'Skipped: AiSensy is not connected. Configure it under AiSensy Integration.';
        }

        $campaignName = $action['campaign_name'] ?? $setting->default_campaign;
        if (empty($campaignName)) {
            return 'Skipped: No AiSensy campaign selected';
        }

        // The cached campaign tells us how many {{n}} params the template needs
        // and whether it expects a media header.
        $campaign = collect($setting->campaigns ?? [])
            ->first(fn ($c) => is_array($c) && ($c['name'] ?? null) === $campaignName);

        $templateParams = array_map(
            fn ($param) => $this->replacePlaceholders((string) $param, $lead),
            array_values($action['template_params'] ?? [])
        );

        // Pad / trim to the template's expected parameter count so AiSensy
        // doesn't reject the send with "Template param count mismatch".
        $expected = (int) ($campaign['template']['param_count'] ?? 0);
        if ($expected > 0) {
            $templateParams = array_slice(array_pad($templateParams, $expected, ''), 0, $expected);
        }

        $options = ['source' => 'Lead365 Automation'];

        if (!empty($action['media_url'])) {
            $options['media'] = [
                'url' => $this->replacePlaceholders((string) $action['media_url'], $lead),
                'filename' => $this->replacePlaceholders((string) ($action['media_filename'] ?? 'attachment'), $lead),
            ];
        }

        $result = $this->aisensyService->sendCampaign(
            $apiKey,
            $setting->project_id,
            $campaignName,
            $lead->phone,
            $lead->name ?: 'Customer',
            $templateParams,
            $options
        );

        $lead->activities()->create([
            'organization_id' => $lead->organization_id,
            'user_id' => null,
            'type' => 'whatsapp',
            'content' => $result['success']
                ? "Auto AiSensy campaign sent: {$campaignName}"
                : "Auto AiSensy campaign failed: {$campaignName} — {$result['message']}",
            'meta' => ['automated' => true, 'campaign' => $campaignName, 'success' => $result['success']],
        ]);

        return $result['success']
            ? "AiSensy campaign '{$campaignName}' sent to {$lead->phone}"
            : "AiSensy send failed: {$result['message']}";
    }

    /**
     * ACTION: Send email
     */
    protected function actionSendEmail(array $action, Lead $lead): string
    {
        if (empty($lead->email)) {
            return 'Skipped: No email address';
        }

        $subject = $this->replacePlaceholders($action['subject'] ?? 'Message from us', $lead);
        $body = $this->replacePlaceholders($action['body'] ?? '', $lead);

        try {
            Mail::raw($body, function ($mail) use ($lead, $subject) {
                $mail->to($lead->email, $lead->name)->subject($subject);
            });

            $lead->activities()->create([
                'organization_id' => $lead->organization_id,
                'user_id' => null,
                'type' => 'email',
                'content' => "Auto Email sent: {$subject}",
                'meta' => ['automated' => true],
            ]);

            return "Email sent to {$lead->email}";
        } catch (\Exception $e) {
            return "Email failed: {$e->getMessage()}";
        }
    }

    /**
     * ACTION: Add note to lead
     */
    protected function actionAddNote(array $action, Lead $lead): string
    {
        $note = $this->replacePlaceholders($action['note'] ?? 'Automated note', $lead);

        $lead->activities()->create([
            'organization_id' => $lead->organization_id,
            'user_id' => null,
            'type' => 'note',
            'content' => " Auto: {$note}",
            'meta' => ['automated' => true],
        ]);

        return "Note added: {$note}";
    }

    /**
     * ACTION: Change stage
     */
    protected function actionChangeStage(array $action, Lead $lead): string
    {
        $stageId = $action['stage_id'] ?? null;
        if (!$stageId) {
            return 'Skipped: No stage specified';
        }

        $stage = PipelineStage::where('id', $stageId)
            ->where('organization_id', $lead->organization_id)
            ->first();

        if (!$stage) {
            return 'Skipped: Stage not found';
        }

        $oldStage = $lead->stage?->name;
        $lead->update(['pipeline_stage_id' => $stageId]);

        $lead->activities()->create([
            'organization_id' => $lead->organization_id,
            'user_id' => null,
            'type' => 'status_change',
            'content' => " Auto stage change: {$oldStage} → {$stage->name}",
            'meta' => ['automated' => true],
        ]);

        return "Stage changed to {$stage->name}";
    }

    /**
     * ACTION: Change priority
     */
    protected function actionChangePriority(array $action, Lead $lead): string
    {
        $priority = $action['priority'] ?? null;
        if (!$priority || !in_array($priority, ['hot', 'warm', 'cold', 'normal'])) {
            return 'Skipped: Invalid priority';
        }

        $old = $lead->priority;
        $lead->update(['priority' => $priority]);

        $lead->activities()->create([
            'organization_id' => $lead->organization_id,
            'user_id' => null,
            'type' => 'note',
            'content' => " Auto priority change: {$old} → {$priority}",
            'meta' => ['automated' => true],
        ]);

        return "Priority changed to {$priority}";
    }

    /**
     * ACTION: Assign lead
     */
    protected function actionAssignLead(array $action, Lead $lead, Automation $automation): string
    {
        $assignType = $action['assign_type'] ?? 'specific';

        if ($assignType === 'round_robin') {
            // Strict rotation: hand the lead to the next active agent (by id)
            // after the one this automation assigned last. The automation row
            // is locked so leads created at the same time (imports, webhooks)
            // can't read the same cursor and pile onto one agent.
            // Optional pool: only these agents are eligible (e.g. page-wise
            // assignment). If none of them is active the lead stays unassigned
            // rather than leaking to other agents.
            $poolIds = array_values(array_filter(array_map('intval', (array) ($action['agent_ids'] ?? []))));

            $agent = DB::transaction(function () use ($automation, $lead, $poolIds) {
                $cursor = Automation::whereKey($automation->id)->lockForUpdate()->value('round_robin_last_user_id');

                $agents = User::where('organization_id', $lead->organization_id)
                    ->where('role', 'agent')
                    ->where('is_active', true)
                    ->when($poolIds, fn ($q) => $q->whereIn('id', $poolIds))
                    ->orderBy('id')
                    ->get();

                if ($agents->isEmpty()) {
                    return null;
                }

                $next = $agents->first(fn ($a) => $a->id > (int) $cursor) ?? $agents->first();

                Automation::whereKey($automation->id)->update(['round_robin_last_user_id' => $next->id]);
                $lead->update(['assigned_to' => $next->id]);

                return $next;
            });

            if (!$agent) {
                return 'Skipped: No agents available';
            }

            $lead->activities()->create([
                'organization_id' => $lead->organization_id,
                'user_id' => null,
                'type' => 'assignment',
                'content' => " Auto-assigned to {$agent->name} (round-robin)",
                'meta' => ['automated' => true],
            ]);

            return "Assigned to {$agent->name} (round-robin)";
        }

        if ($assignType === 'specific') {
            $userId = $action['user_id'] ?? null;
            if (!$userId) return 'Skipped: No user specified';

            $user = User::where('id', $userId)
                ->where('organization_id', $lead->organization_id)
                ->where('is_active', true)
                ->first();

            if (!$user) return 'Skipped: User not found or inactive';

            $lead->update(['assigned_to' => $userId]);

            $lead->activities()->create([
                'organization_id' => $lead->organization_id,
                'user_id' => null,
                'type' => 'assignment',
                'content' => " Auto-assigned to {$user->name}",
                'meta' => ['automated' => true],
            ]);

            return "Assigned to {$user->name}";
        }

        return 'Skipped: Unknown assign type';
    }

    /**
     * ACTION: Add tag
     */
    protected function actionAddTag(array $action, Lead $lead): string
    {
        $tag = $action['tag'] ?? null;
        if (empty($tag)) return 'Skipped: No tag specified';

        $tags = $lead->tags ?? [];
        if (!in_array($tag, $tags)) {
            $tags[] = $tag;
            $lead->update(['tags' => $tags]);
        }

        return "Tag '{$tag}' added";
    }

    /**
     * ACTION: Create follow-up
     */
    protected function actionCreateFollowUp(array $action, Lead $lead): string
    {
        $type = $action['follow_up_type'] ?? 'call';
        $delayHours = $action['delay_hours'] ?? 24;
        $notes = $this->replacePlaceholders($action['notes'] ?? '', $lead);

        // Get first admin or manager to assign follow-up
        $assignTo = $lead->assigned_to
            ?? User::where('organization_id', $lead->organization_id)
                ->whereIn('role', ['admin', 'manager'])
                ->where('is_active', true)
                ->first()?->id;

        if (!$assignTo) return 'Skipped: No user to assign follow-up';

        \App\Models\FollowUp::create([
            'organization_id' => $lead->organization_id,
            'lead_id' => $lead->id,
            'user_id' => $assignTo,
            'type' => $type,
            'scheduled_at' => now()->addHours($delayHours),
            'notes' => $notes,
            'status' => 'pending',
        ]);

        $lead->update(['next_follow_up_at' => now()->addHours($delayHours)]);

        $lead->activities()->create([
            'organization_id' => $lead->organization_id,
            'user_id' => null,
            'type' => 'follow_up_scheduled',
            'content' => " Auto follow-up scheduled: {$type} in {$delayHours} hours",
            'meta' => ['automated' => true],
        ]);

        return "Follow-up created: {$type} in {$delayHours}h";
    }

    /**
     * ACTION: Send notification to team
     */
    protected function actionSendNotification(array $action, Lead $lead): string
    {
        $message = $this->replacePlaceholders($action['message'] ?? 'Lead update', $lead);
        $notifyRole = $action['notify_role'] ?? 'admin';

        $users = User::where('organization_id', $lead->organization_id)
            ->where('is_active', true);

        if ($notifyRole === 'assigned') {
            $users = $users->where('id', $lead->assigned_to);
        } elseif ($notifyRole !== 'all') {
            $users = $users->where('role', $notifyRole);
        }

        $count = 0;
        foreach ($users->get() as $user) {
            $user->notifications()->create([
                'id' => \Illuminate\Support\Str::uuid()->toString(),
                'type' => 'App\Notifications\AutomationNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $user->id,
                'data' => json_encode([
                    'lead_id' => $lead->id,
                    'lead_name' => $lead->name,
                    'source_icon' => 'workflow',
                    'message' => $message,
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $count++;
        }

        return "Notification sent to {$count} users";
    }

    /**
     * ACTION: Send webhook to external URL
     */
    protected function actionWebhook(array $action, Lead $lead): string
    {
        $url = $action['url'] ?? null;
        if (empty($url)) return 'Skipped: No URL specified';

        $payload = [
            'lead_id' => $lead->id,
            'name' => $lead->name,
            'phone' => $lead->phone,
            'email' => $lead->email,
            'city' => $lead->city,
            'source' => $lead->source,
            'priority' => $lead->priority,
            'stage' => $lead->stage?->name,
            'deal_value' => $lead->deal_value,
            'tags' => $lead->tags,
            'custom_fields' => $lead->custom_fields,
            'campaign' => $lead->source_campaign,
            'created_at' => $lead->created_at?->toIso8601String(),
            'timestamp' => now()->toIso8601String(),
        ];

        try {
            $response = \Illuminate\Support\Facades\Http::timeout(10)->post($url, $payload);
            return "Webhook sent: HTTP {$response->status()}";
        } catch (\Exception $e) {
            return "Webhook failed: {$e->getMessage()}";
        }
    }

    /**
     * Replace placeholders in text
     */
    protected function replacePlaceholders(string $text, Lead $lead): string
    {
        $replacements = [
            '{{name}}' => $lead->name,
            '{{phone}}' => $lead->phone ?? '',
            '{{email}}' => $lead->email ?? '',
            '{{city}}' => $lead->city ?? '',
            '{{source}}' => $lead->source_label,
            '{{stage}}' => $lead->stage?->name ?? '',
            '{{campaign}}' => $lead->source_campaign ?? '',
            '{{priority}}' => $lead->priority,
            '{{deal_value}}' => $lead->formatted_deal_value,
            '{{assigned_to}}' => $lead->assignedUser?->name ?? 'Unassigned',
            '{{created_at}}' => $lead->created_at?->format('d M Y, h:i A') ?? '',
            '{{organization}}' => $lead->organization?->name ?? '',
            // Set only by the meeting-reminder scan (transient, not persisted
            // on the lead) so a "Send WhatsApp" action can reference the
            // meeting being reminded about.
            '{{meeting_time}}' => $lead->meeting_time ?? '',
            '{{meeting_date}}' => $lead->meeting_date ?? '',
            '{{meeting_notes}}' => $lead->meeting_notes ?? '',
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $text);
    }

    /**
     * Get available trigger types with descriptions
     */
    public function getTriggerTypes(): array
    {
        return [
            'lead_created' => [
                'label' => 'New Lead Created',
                'description' => 'Triggered when any new lead is added',
                'icon' => 'download',
            ],
            'lead_stage_changed' => [
                'label' => 'Lead Stage Changed',
                'description' => 'Triggered when lead moves to a different stage',
                'icon' => 'sync',
            ],
            'lead_assigned' => [
                'label' => 'Lead Assigned',
                'description' => 'Triggered when a lead is assigned to a team member',
                'icon' => 'user',
            ],
            'meta_lead_received' => [
                'label' => 'Meta Lead Received',
                'description' => 'Triggered when a lead comes from Facebook/Instagram',
                'icon' => 'facebook',
            ],
            'form_submitted' => [
                'label' => 'Form Submitted',
                'description' => 'Triggered when a lead form is submitted',
                'icon' => 'file-text',
            ],
            'no_contact_x_hours' => [
                'label' => 'No Contact for X Hours',
                'description' => 'Triggered when a lead has not been contacted',
                'icon' => 'clock',
            ],
            'meeting_reminder' => [
                'label' => 'Meeting Reminder',
                'description' => 'Fires once per meeting, before/on/after the day it is scheduled, at a time you choose — add a Send WhatsApp action and pick the client, the assigned staff, a specific person, or broadcast to a role',
                'icon' => 'calendar',
            ],
        ];
    }

    /**
     * Get available action types
     */
    public function getActionTypes(): array
    {
        return [
            'send_whatsapp' => [
                'label' => 'Send WhatsApp',
                'description' => 'Send a billed WhatsApp template via the platform Whatify account, to the lead or a team member',
                'icon' => 'message-circle',
                'fields' => ['template_name', 'body_params', 'recipient_type', 'recipient_user_id'],
            ],
            'send_whatify_template' => [
                'label' => 'Send Whatify Template',
                'description' => 'Send an approved WhatsApp template via Whatify',
                'icon' => 'phone',
                'fields' => ['template_name', 'body_params'],
            ],
            'send_aisensy_campaign' => [
                'label' => 'Send AiSensy Campaign',
                'description' => 'Send an approved WhatsApp template via an AiSensy API Campaign',
                'icon' => 'circle',
                'fields' => ['campaign_name', 'template_params', 'media_url', 'media_filename'],
            ],
            'send_email' => [
                'label' => 'Send Email',
                'description' => 'Send email to lead',
                'icon' => 'mail',
                'fields' => ['subject', 'body'],
            ],
            'add_note' => [
                'label' => 'Add Note',
                'description' => 'Add a note to the lead',
                'icon' => 'edit',
                'fields' => ['note'],
            ],
            'change_stage' => [
                'label' => 'Change Stage',
                'description' => 'Move lead to a different stage',
                'icon' => 'sync',
                'fields' => ['stage_id'],
            ],
            'change_priority' => [
                'label' => 'Change Priority',
                'description' => 'Update lead priority',
                'icon' => 'target',
                'fields' => ['priority'],
            ],
            'assign_lead' => [
                'label' => 'Assign Lead',
                'description' => 'Assign lead to a team member',
                'icon' => 'user',
                'fields' => ['assign_type', 'user_id'],
            ],
            'add_tag' => [
                'label' => 'Add Tag',
                'description' => 'Add a tag to the lead',
                'icon' => '',
                'fields' => ['tag'],
            ],
            'create_follow_up' => [
                'label' => 'Create Follow-up',
                'description' => 'Schedule a follow-up task',
                'icon' => 'calendar',
                'fields' => ['follow_up_type', 'delay_hours', 'notes'],
            ],
            'send_notification' => [
                'label' => 'Notify Team',
                'description' => 'Send notification to team members',
                'icon' => 'bell',
                'fields' => ['message', 'notify_role'],
            ],
            'webhook' => [
                'label' => 'Send Webhook',
                'description' => 'POST lead data to an external URL',
                'icon' => 'plug',
                'fields' => ['url'],
            ],
        ];
    }

    /**
     * Run no-contact automation check
     */
    public function runNoContactCheck(): void
    {
        $automations = Automation::where('trigger_type', 'no_contact_x_hours')
            ->where('is_active', true)
            ->get();

        foreach ($automations as $automation) {
            $hours = $automation->trigger_conditions['hours'] ?? 24;

            $leads = Lead::where('organization_id', $automation->organization_id)
                ->where('is_archived', false)
                ->where(function ($q) use ($hours) {
                    $q->where('last_contacted_at', '<', now()->subHours($hours))
                      ->orWhereNull('last_contacted_at');
                })
                ->whereHas('stage', function ($q) {
                    $q->where('is_won', false)->where('is_lost', false);
                })
                ->whereDate('created_at', '>', now()->subDays(30))
                ->get();

            foreach ($leads as $lead) {
                // Check if already triggered recently
                $recentLog = AutomationLog::where('automation_id', $automation->id)
                    ->where('lead_id', $lead->id)
                    ->where('created_at', '>', now()->subHours($hours))
                    ->exists();

                if (!$recentLog) {
                    $this->executeAutomation($automation, $lead, []);
                }
            }
        }
    }

    /**
     * Meeting reminder: fires once per meeting, before/on/after the day
     * it's scheduled (whichever offset the automation chose), at the time
     * the automation chose. Runs each meeting's lead through the
     * automation's normal actions (Send WhatsApp, etc.) — same mechanism as
     * every other lead-based trigger, just scan-driven instead of
     * event-driven. Who gets messaged (the client, the lead's assigned
     * agent, a specific person, or a role broadcast) is entirely up to the
     * "Send WhatsApp" action's own recipient picker — this trigger doesn't
     * care who ends up receiving it.
     */
    public function runMeetingReminderCheck(): void
    {
        $automations = Automation::where('trigger_type', 'meeting_reminder')
            ->where('is_active', true)
            ->get();

        foreach ($automations as $automation) {
            $conditions = $automation->trigger_conditions ?? [];
            $time = $conditions['time'] ?? '09:00';

            if (!$this->isWithinTimeWindow($time)) {
                continue;
            }

            // 'before' = remind a day ahead of the meeting (meeting is tomorrow),
            // 'same_day' = remind on the day of the meeting (meeting is today),
            // 'after' = remind the day after the meeting (meeting was yesterday).
            $targetDate = match ($conditions['offset'] ?? 'same_day') {
                'before' => now()->addDay()->toDateString(),
                'after' => now()->subDay()->toDateString(),
                default => now()->toDateString(),
            };

            $followUps = FollowUp::where('organization_id', $automation->organization_id)
                ->where('type', 'meeting')
                ->where('status', 'pending')
                ->whereNull('reminder_sent_at')
                ->whereDate('scheduled_at', $targetDate)
                ->whereHas('lead', fn ($q) => $q->where('is_archived', false))
                ->with('lead')
                ->get();

            foreach ($followUps as $followUp) {
                $lead = $followUp->lead;
                if (!$lead) {
                    continue;
                }

                // Transient attributes — read by replacePlaceholders() via
                // {{meeting_time}} / {{meeting_date}} / {{meeting_notes}},
                // never persisted (no save() call touches them).
                $lead->meeting_time = $followUp->scheduled_at->format('h:i A');
                $lead->meeting_date = $followUp->scheduled_at->format('d M Y');
                $lead->meeting_notes = $followUp->notes ?? '';

                $this->executeAutomation($automation, $lead, []);

                $followUp->update(['reminder_sent_at' => now()]);
            }
        }
    }


    /**
     * Is "now" within [time, time + windowMinutes) today? windowMinutes
     * should match how often the scheduled command runs this check, so
     * every minute of the day is covered exactly once.
     */
    protected function isWithinTimeWindow(string $time, int $windowMinutes = 15): bool
    {
        [$hour, $minute] = array_pad(explode(':', $time), 2, '0');
        $target = now()->setTime((int) $hour, (int) $minute, 0);

        return now()->gte($target) && now()->lt($target->copy()->addMinutes($windowMinutes));
    }
}