<?php

namespace App\Http\Controllers;

use App\Models\Automation;
use App\Models\AutomationLog;
use App\Models\PipelineStage;
use App\Models\AisensySetting;
use App\Models\User;
use App\Models\WhatifySetting;
use App\Models\WhatsappPlatformSetting;
use App\Models\WhatsappPlatformTemplate;
use App\Services\AisensyService;
use App\Services\AutomationService;
use App\Services\WalletService;
use App\Services\WhatifyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AutomationController extends Controller
{
    public function __construct(
        protected AutomationService $automationService,
        protected WhatifyService $whatifyService,
        protected AisensyService $aisensyService,
        protected WalletService $walletService
    ) {}

    /**
     * Approved Whatify templates for this org, for the automation builder's template picker
     */
    protected function getWhatifyTemplates(): array
    {
        $setting = WhatifySetting::where('organization_id', $this->organizationId())->first();
        $apiKey = $setting?->getDecryptedApiKey();

        if (!$apiKey) {
            return [];
        }

        return $this->whatifyService->listTemplates($apiKey, status: 'approved')['templates'] ?? [];
    }

    /**
     * Platform-billed Whatify templates the super admin has curated for the
     * "Send WhatsApp" action, plus the org's wallet standing.
     */
    protected function getWhatsappWalletData(): array
    {
        $platformTemplates = WhatsappPlatformTemplate::where('is_enabled', true)
            ->orderBy('sort_order')
            ->orderBy('template_name')
            ->get(['id', 'template_name', 'label', 'category', 'body', 'variable_count'])
            ->map(fn ($t) => [
                'name' => $t->template_name,
                'label' => $t->display_label,
                'category' => $t->category,
                'body' => $t->body,
                'variable_count' => $t->variable_count,
            ])
            ->values();

        $platformSetting = WhatsappPlatformSetting::current();

        return [
            'whatsappPlatformTemplates' => $platformTemplates,
            'whatsappPricePerMessage' => (float) $platformSetting->price_per_message,
            'whatsappAutomationActive' => (bool) $platformSetting->is_active,
            'walletBalance' => $this->walletService->availableBalance($this->organization()),
        ];
    }

    /**
     * AiSensy API campaigns for this org, for the automation builder's picker.
     *
     * Fetched live from AiSensy (same as Whatify templates) so each campaign
     * carries its template body + the {{n}} variables it expects. Falls back to
     * the last synced cache if the API is unreachable.
     *
     * @return array<int, array{name: string, status: ?string, type: ?string, template: array}>
     */
    protected function getAisensyCampaigns(): array
    {
        $setting = AisensySetting::where('organization_id', $this->organizationId())->first();

        if (!$setting || !$setting->is_active) {
            return [];
        }

        $apiKey = $setting->getDecryptedApiKey();

        if ($apiKey && $setting->project_id) {
            $result = $this->aisensyService->getCampaigns($apiKey, $setting->project_id);

            if ($result['success']) {
                // Keep the cache warm for automation runs (param padding).
                $setting->updateQuietly(['campaigns' => $result['campaigns']]);

                return $result['campaigns'];
            }
        }

        // Fallback: last synced list. Normalise any legacy name-only entries.
        return collect($setting->campaigns ?? [])
            ->map(fn ($c) => is_array($c) ? $c : [
                'name' => (string) $c,
                'status' => null,
                'type' => 'API',
                'template' => ['name' => null, 'body' => null, 'sample' => null, 'footer' => null, 'param_count' => 0, 'media_type' => null, 'language' => null, 'category' => null, 'buttons' => []],
            ])
            ->values()
            ->all();
    }

    /**
     * List automations
     */
    public function index(): View
    {
        $automations = Automation::where('organization_id', $this->organizationId())
            ->withCount('logs')
            ->latest()
            ->get();

        return view('automations.index', compact('automations'));
    }

    /**
     * Create automation form
     */
    public function create(): View
    {
        $triggerTypes = $this->automationService->getTriggerTypes();
        $actionTypes = $this->automationService->getActionTypes();

        $stages = PipelineStage::where('organization_id', $this->organizationId())
            ->orderBy('position')->get();

        $teamMembers = User::where('organization_id', $this->organizationId())
            ->where('is_active', true)->get();

        $templates = $this->getTemplates();
        $whatifyTemplates = $this->getWhatifyTemplates();
        $aisensyCampaigns = $this->getAisensyCampaigns();
        $metaPages = $this->getMetaPages();

        return view('automations.create', array_merge(compact(
            'metaPages', 'triggerTypes', 'actionTypes', 'stages', 'teamMembers', 'templates', 'whatifyTemplates', 'aisensyCampaigns'
        ), $this->getWhatsappWalletData()));
    }

    /**
     * Store automation
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'trigger_type' => 'required|string',
            'actions' => 'required|json',
            'trigger_conditions' => 'nullable|json',
            'description' => 'nullable|string|max:500',
        ]);

        Automation::create([
            'organization_id' => $this->organizationId(),
            'name' => $request->name,
            'description' => $request->description,
            'trigger_type' => $request->trigger_type,
            'trigger_conditions' => $request->trigger_conditions
                ? json_decode($request->trigger_conditions, true)
                : null,
            'actions' => json_decode($request->actions, true),
            'is_active' => true,
        ]);

        return redirect()->route('automations.index')
            ->with('success', 'Automation created successfully!');
    }

    /**
     * Edit automation
     */
    public function edit(Automation $automation): View
    {
        $this->authorizeAutomation($automation);

        $triggerTypes = $this->automationService->getTriggerTypes();
        $actionTypes = $this->automationService->getActionTypes();

        $stages = PipelineStage::where('organization_id', $this->organizationId())
            ->orderBy('position')->get();

        $teamMembers = User::where('organization_id', $this->organizationId())
            ->where('is_active', true)->get();

        $whatifyTemplates = $this->getWhatifyTemplates();
        $aisensyCampaigns = $this->getAisensyCampaigns();
        $metaPages = $this->getMetaPages();

        return view('automations.edit', array_merge(compact(
            'metaPages', 'automation', 'triggerTypes', 'actionTypes', 'stages', 'teamMembers', 'whatifyTemplates', 'aisensyCampaigns'
        ), $this->getWhatsappWalletData()));
    }

    /**
     * Connected Facebook pages, for the "Page" automation condition.
     */
    protected function getMetaPages(): array
    {
        return \App\Models\MetaIntegration::where('organization_id', $this->organizationId())
            ->where('is_active', true)
            ->orderBy('page_name')
            ->get(['page_id', 'page_name'])
            ->map(fn ($i) => ['id' => (string) $i->page_id, 'name' => $i->page_name])
            ->all();
    }

    /**
     * Update automation
     */
    public function update(Request $request, Automation $automation): RedirectResponse
    {
        $this->authorizeAutomation($automation);

        $request->validate([
            'name' => 'required|string|max:255',
            'actions' => 'required|json',
            'trigger_conditions' => 'nullable|json',
        ]);

        $automation->update([
            'name' => $request->name,
            'description' => $request->description,
            'trigger_conditions' => $request->trigger_conditions
                ? json_decode($request->trigger_conditions, true)
                : null,
            'actions' => json_decode($request->actions, true),
        ]);

        return redirect()->route('automations.index')
            ->with('success', 'Automation updated!');
    }

    /**
     * Toggle automation active state
     */
    public function toggle(Automation $automation): RedirectResponse
    {
        $this->authorizeAutomation($automation);

        $automation->update(['is_active' => !$automation->is_active]);

        return back()->with('success', $automation->is_active ? 'Automation activated.' : 'Automation paused.');
    }

    /**
     * Delete automation
     */
    public function destroy(Automation $automation): RedirectResponse
    {
        $this->authorizeAutomation($automation);

        $automation->delete();

        return redirect()->route('automations.index')
            ->with('success', 'Automation deleted.');
    }

    /**
     * Show automation logs
     */
    public function logs(Automation $automation): View
    {
        $this->authorizeAutomation($automation);

        $logs = AutomationLog::where('automation_id', $automation->id)
            ->with('lead')
            ->latest()
            ->paginate(20);

        return view('automations.logs', compact('automation', 'logs'));
    }

    /**
     * Test automation with a lead
     */
    public function test(Request $request, Automation $automation): RedirectResponse
    {
        $this->authorizeAutomation($automation);

        $request->validate([
            'lead_id' => 'required|exists:leads,id',
        ]);

        $lead = \App\Models\Lead::where('id', $request->lead_id)
            ->where('organization_id', $this->organizationId())
            ->firstOrFail();

        $this->automationService->executeAutomation($automation, $lead, []);

        return back()->with('success', 'Automation test executed on ' . $lead->name);
    }

    /**
     * Get automation templates
     */
    protected function getTemplates(): array
    {
        return [
            [
                'name' => 'Instant Lead Response',
                'description' => 'Send WhatsApp immediately when new lead arrives',
                'trigger_type' => 'lead_created',
                'actions' => [
                    [
                        'type' => 'send_whatsapp',
                        'message' => "Hi {{name}}! 👋\n\nThank you for your interest. Our team will contact you shortly.\n\nMeanwhile, feel free to reply to this message with your query.",
                    ],
                    [
                        'type' => 'send_notification',
                        'message' => '🔔 New lead: {{name}} from {{source}}',
                        'notify_role' => 'admin',
                    ],
                ],
            ],
            [
                'name' => 'Round-Robin Assignment',
                'description' => 'Auto-assign new leads to agents in rotation',
                'trigger_type' => 'lead_created',
                'actions' => [
                    [
                        'type' => 'assign_lead',
                        'assign_type' => 'round_robin',
                    ],
                ],
            ],
            [
                'name' => 'Meta Lead Quick Response',
                'description' => 'Auto WhatsApp when Meta lead arrives + create follow-up',
                'trigger_type' => 'meta_lead_received',
                'actions' => [
                    [
                        'type' => 'send_whatsapp',
                        'message' => "Hi {{name}}! 🙏\n\nWe received your enquiry from our ad. Our team will call you within 30 minutes.\n\n- Team {{organization}}",
                    ],
                    [
                        'type' => 'create_follow_up',
                        'follow_up_type' => 'call',
                        'delay_hours' => 1,
                        'notes' => 'Call back after Meta ad lead response',
                    ],
                ],
            ],
            [
                'name' => 'No Contact Reminder',
                'description' => 'Notify team when lead not contacted in 2 hours',
                'trigger_type' => 'no_contact_x_hours',
                'trigger_conditions' => ['hours' => 2],
                'actions' => [
                    [
                        'type' => 'send_notification',
                        'message' => '⚠️ Lead {{name}} has not been contacted for 2+ hours!',
                        'notify_role' => 'admin',
                    ],
                    [
                        'type' => 'add_tag',
                        'tag' => 'needs-followup',
                    ],
                ],
            ],
            [
                'name' => 'Won Deal Celebration',
                'description' => 'Notify team when lead is marked as Won',
                'trigger_type' => 'lead_stage_changed',
                'trigger_conditions' => [
                    ['field' => 'new_stage_is_won', 'operator' => 'equals', 'value' => true],
                ],
                'actions' => [
                    [
                        'type' => 'send_notification',
                        'message' => '🎉 Deal Won! {{name}} - {{deal_value}}',
                        'notify_role' => 'all',
                    ],
                    [
                        'type' => 'add_tag',
                        'tag' => 'won-client',
                    ],
                ],
            ],
        ];
    }

    protected function authorizeAutomation(Automation $automation): void
    {
        if ($automation->organization_id !== $this->organizationId()) {
            abort(403);
        }
    }
}