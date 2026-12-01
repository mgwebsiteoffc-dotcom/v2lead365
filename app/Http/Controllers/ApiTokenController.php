<?php

namespace App\Http\Controllers;

use App\Models\ApiToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApiTokenController extends Controller
{
    /**
     * List tokens
     */
    public function index(): View
    {
        $tokens = ApiToken::where('organization_id', $this->organizationId())
            ->latest()
            ->get();

        $webhooks = \App\Models\Webhook::where('organization_id', $this->organizationId())
            ->withCount('logs')
            ->latest()
            ->get();

        $availableEvents = \App\Models\Webhook::getAvailableEvents();

        return view('integrations.index', compact('tokens', 'webhooks', 'availableEvents'));
    }

    /**
     * Create new token
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'permissions' => 'nullable|array',
        ]);

        $token = ApiToken::generate(
            $this->organizationId(),
            auth()->id(),
            $request->name,
            $request->permissions ?? ['*']
        );

        // Show token once
        return back()->with('new_token', $token->token)
            ->with('success', 'API token created!');
    }

    /**
     * Revoke token
     */
    public function destroy(ApiToken $apiToken): RedirectResponse
    {
        if ($apiToken->organization_id !== $this->organizationId()) {
            abort(403);
        }

        $apiToken->update(['is_active' => false]);

        return back()->with('success', 'Token revoked.');
    }

    /**
     * Create webhook
     */
    public function storeWebhook(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'url' => 'required|url|max:500',
            'events' => 'required|array|min:1',
        ]);

        \App\Models\Webhook::create([
            'organization_id' => $this->organizationId(),
            'name' => $request->name,
            'url' => $request->url,
            'events' => $request->events,
            'secret' => \Illuminate\Support\Str::random(32),
            'is_active' => true,
        ]);

        return back()->with('success', 'Webhook created!');
    }

    /**
     * Delete webhook
     */
    public function destroyWebhook(\App\Models\Webhook $webhook): RedirectResponse
    {
        if ($webhook->organization_id !== $this->organizationId()) {
            abort(403);
        }

        $webhook->delete();

        return back()->with('success', 'Webhook deleted.');
    }

    /**
     * Toggle webhook
     */
    public function toggleWebhook(\App\Models\Webhook $webhook): RedirectResponse
    {
        if ($webhook->organization_id !== $this->organizationId()) {
            abort(403);
        }

        $webhook->update(['is_active' => !$webhook->is_active]);

        return back()->with('success', $webhook->is_active ? 'Webhook activated.' : 'Webhook paused.');
    }

    /**
     * Test webhook
     */
    public function testWebhook(\App\Models\Webhook $webhook): RedirectResponse
    {
        if ($webhook->organization_id !== $this->organizationId()) {
            abort(403);
        }

        $webhookService = app(\App\Services\WebhookService::class);

        $testPayload = [
            'event' => 'test',
            'timestamp' => now()->toIso8601String(),
            'data' => [
                'id' => 0,
                'name' => 'Test Lead',
                'phone' => '9876543210',
                'email' => 'test@leadflow.in',
                'source' => 'manual',
                'message' => 'This is a test webhook from LeadFlow',
            ],
        ];

        $log = \App\Models\WebhookLog::create([
            'webhook_id' => $webhook->id,
            'organization_id' => $webhook->organization_id,
            'event' => 'test',
            'payload' => $testPayload,
            'status' => 'pending',
            'attempts' => 0,
        ]);

        $success = $webhookService->deliver($webhook, $log, $testPayload);

        return back()->with(
            $success ? 'success' : 'error',
            $success ? '✅ Test webhook delivered successfully!' : '❌ Test webhook failed. Check logs.'
        );
    }
}