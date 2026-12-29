<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AiWalletTransaction;
use App\Models\Organization;
use App\Models\WalletTransaction;
use App\Models\WhatsappAutomationMessage;
use App\Models\WhatsappPlatformSetting;
use App\Models\WhatsappPlatformTemplate;
use App\Services\AiWalletService;
use App\Services\WalletService;
use App\Services\WhatifyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WhatsappAutomationController extends Controller
{
    public function __construct(
        protected WhatifyService $whatifyService,
        protected WalletService $walletService,
        protected AiWalletService $aiWalletService
    ) {}

    public function index(): View
    {
        $setting = WhatsappPlatformSetting::current();

        $templates = WhatsappPlatformTemplate::orderByDesc('is_enabled')
            ->orderBy('sort_order')
            ->orderBy('template_name')
            ->get();

        $organizations = Organization::with(['wallet', 'aiWallet'])
            ->orderBy('name')
            ->get();

        $recentTransactions = WalletTransaction::with('organization')
            ->latest()
            ->limit(30)
            ->get();

        $recentMessages = WhatsappAutomationMessage::with(['organization', 'lead', 'automation'])
            ->latest()
            ->limit(30)
            ->get();

        $recentAiTransactions = AiWalletTransaction::with('organization')
            ->latest('id')
            ->limit(30)
            ->get();

        return view('super-admin.whatsapp-automation.index', compact(
            'setting', 'templates', 'organizations', 'recentTransactions', 'recentMessages', 'recentAiTransactions'
        ));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'price_per_message' => 'required|numeric|min:0|max:1000',
            'is_active' => 'boolean',
        ]);

        WhatsappPlatformSetting::current()->update([
            'price_per_message' => $validated['price_per_message'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'WhatsApp automation settings saved.');
    }

    public function regenerateWebhookSecret(): RedirectResponse
    {
        WhatsappPlatformSetting::current()->update([
            'webhook_secret' => \Illuminate\Support\Str::random(40),
        ]);

        return back()->with('success', 'Webhook secret regenerated. Update it in the Whatify dashboard.');
    }

    /**
     * Pull the live template list from the platform Whatify account and
     * upsert it — new templates land disabled so the admin opts them in.
     */
    public function syncTemplates(): RedirectResponse
    {
        $apiKey = config('leadflow.whatsapp.whatify_api_key');

        if (empty($apiKey)) {
            return back()->with('error', 'Platform Whatify API key (WHATIFY_API_KEY) is not configured.');
        }

        $result = $this->whatifyService->listTemplates($apiKey, status: 'approved');

        if (!$result['success']) {
            return back()->with('error', 'Could not fetch templates: ' . $result['message']);
        }

        $synced = 0;

        foreach ($result['templates'] as $t) {
            $name = $t['name'] ?? null;
            if (empty($name)) {
                continue;
            }

            $body = $t['body'] ?? null;
            $variableCount = 0;
            if ($body) {
                preg_match_all('/\{\{\d+\}\}/', $body, $matches);
                $variableCount = count(array_unique($matches[0] ?? []));
            }

            WhatsappPlatformTemplate::updateOrCreate(
                ['template_name' => $name],
                [
                    'category' => $t['category'] ?? null,
                    'language' => $t['language'] ?? null,
                    'body' => $body,
                    'header' => $t['header'] ?? null,
                    'footer' => $t['footer'] ?? null,
                    'variable_count' => $variableCount,
                    'raw' => $t,
                ]
            );
            $synced++;
        }

        return back()->with('success', "Synced {$synced} template(s) from Whatify. Enable the ones you want to expose to organizations.");
    }

    public function toggleTemplate(WhatsappPlatformTemplate $template): RedirectResponse
    {
        $template->update(['is_enabled' => !$template->is_enabled]);

        return back()->with('success', $template->is_enabled
            ? "'{$template->template_name}' is now visible to organizations."
            : "'{$template->template_name}' is now hidden from organizations.");
    }

    public function updateTemplateLabel(Request $request, WhatsappPlatformTemplate $template): RedirectResponse
    {
        $validated = $request->validate([
            'label' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer',
        ]);

        $template->update([
            'label' => $validated['label'] ?? null,
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return back()->with('success', 'Template updated.');
    }

    public function adjustWallet(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'organization_id' => 'required|exists:organizations,id',
            'type' => 'required|in:credit,debit',
            'amount' => 'required|numeric|min:0.01|max:1000000',
            'description' => 'required|string|max:255',
        ]);

        $organization = Organization::findOrFail($validated['organization_id']);

        $this->walletService->adjust(
            $organization,
            $validated['type'],
            (float) $validated['amount'],
            $validated['description'],
            auth('super_admin')->id()
        );

        return back()->with('success', "WhatsApp wallet {$validated['type']}ed ₹{$validated['amount']} for {$organization->name}.");
    }

    /** Super admin: add or remove AI credits for a business (recorded as an adjustment). */
    public function adjustAiWallet(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'organization_id' => 'required|exists:organizations,id',
            'type' => 'required|in:credit,debit',
            'amount' => 'required|numeric|min:0.01|max:1000000',
            'description' => 'required|string|max:255',
        ]);

        $organization = Organization::findOrFail($validated['organization_id']);
        $amount = (float) $validated['amount'];

        $this->aiWalletService->adjust(
            $organization,
            $validated['type'] === 'debit' ? -$amount : $amount,
            $validated['description'],
            auth('super_admin')->id()
        );

        return back()->with('success', "AI wallet {$validated['type']}ed ₹{$validated['amount']} for {$organization->name}.");
    }
}
