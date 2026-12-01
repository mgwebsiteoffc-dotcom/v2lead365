<?php

namespace App\Http\Controllers;

use App\Models\GoogleAdsIntegration;
use App\Models\GoogleAdsSyncLog;
use App\Services\GoogleAdsService;
use App\Services\GoogleLeadProcessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GoogleAdsController extends Controller
{
    public function __construct(
        protected GoogleAdsService $google,
        protected GoogleLeadProcessor $processor
    ) {}

    protected function integration(): ?GoogleAdsIntegration
    {
        return GoogleAdsIntegration::where('organization_id', $this->organizationId())
            ->where('is_active', true)
            ->first();
    }

    public function index(): View
    {
        $integration = $this->integration();

        $syncLogs = $integration
            ? GoogleAdsSyncLog::where('google_ads_integration_id', $integration->id)->latest()->take(10)->get()
            : collect();

        return view('google.index', [
            'integration' => $integration,
            'configured' => $this->google->isConfigured(),
            'syncLogs' => $syncLogs,
            'webhookKey' => $integration?->decryptedWebhookKey(),
        ]);
    }

    /**
     * Step 1: send the user to Google's consent screen.
     */
    public function connect(): RedirectResponse
    {
        if (!$this->google->isConfigured()) {
            return redirect()->route('google-ads.index')
                ->withErrors(['error' => 'Google Ads is not configured on this server (client id / secret / developer token missing).']);
        }

        $state = Str::random(40);
        session(['google_oauth_state' => $state]);

        $this->google->log('info', 'OAuth connect started', ['organization_id' => $this->organizationId()]);

        return redirect($this->google->getLoginUrl(route('google-ads.callback'), $state));
    }

    /**
     * Step 2: Google redirects back with ?code=...
     */
    public function callback(Request $request): RedirectResponse
    {
        $back = redirect()->route('google-ads.index');

        if (!$request->filled('state') || $request->state !== session('google_oauth_state')) {
            return $back->withErrors(['error' => 'Invalid OAuth state. Please try again.']);
        }
        session()->forget('google_oauth_state');

        if ($request->has('error')) {
            return $back->withErrors(['error' => 'Google authorization was denied: ' . $request->error]);
        }

        $tokens = $this->google->exchangeCode((string) $request->code, route('google-ads.callback'));
        if (!$tokens || empty($tokens['access_token'])) {
            return $back->withErrors(['error' => $this->google->lastError ?? 'Failed to get access token from Google.']);
        }

        $orgId = $this->organizationId();
        $existing = GoogleAdsIntegration::where('organization_id', $orgId)->first();

        // Google only returns a refresh_token on consent; fall back to the stored one
        if (empty($tokens['refresh_token']) && !$existing?->refresh_token) {
            return $back->withErrors(['error' => 'Google did not return a refresh token. Remove LeadFlow from your Google account permissions (myaccount.google.com/permissions) and connect again.']);
        }

        $attributes = [
            'google_email' => $this->google->getUserEmail($tokens['access_token']),
            'access_token' => encrypt($tokens['access_token']),
            'token_expires_at' => now()->addSeconds((int) ($tokens['expires_in'] ?? 3600)),
            'status' => 'connected',
            'last_error' => null,
            'is_active' => true,
        ];
        if (!empty($tokens['refresh_token'])) {
            $attributes['refresh_token'] = encrypt($tokens['refresh_token']);
        }

        if ($existing) {
            $existing->update($attributes);
            $integration = $existing;
        } else {
            $integration = GoogleAdsIntegration::create($attributes + [
                'organization_id' => $orgId,
                'webhook_token' => Str::random(40),
                'webhook_key' => encrypt($this->newWebhookKey()),
            ]);
        }

        $this->google->log('info', 'Integration connected', ['organization_id' => $orgId, 'integration_id' => $integration->id]);

        $accounts = $this->google->listCustomerAccounts($integration);
        if ($accounts === null) {
            return $back->withErrors(['error' => 'Connected to Google, but could not list Google Ads accounts: ' . ($this->google->lastError ?? 'unknown error')]);
        }

        $integration->update(['accessible_accounts' => $accounts]);

        if (empty($accounts)) {
            $reason = $this->google->emptyAccountsReason();
            $this->google->log('error', 'No usable accounts', ['errors' => $this->google->accountErrors, 'skipped' => $this->google->skippedAccounts]);
            return $back->withErrors(['error' => 'Connected to Google, but no usable Google Ads account was found. ' . $reason]);
        }

        // One account → select it straight away
        if (count($accounts) === 1) {
            $this->selectAccountOn($integration, $accounts[0]['id']);
        }

        return $back->with('success', 'Google account connected' . ($integration->google_email ? " ({$integration->google_email})" : '') . '.');
    }

    /**
     * Pick which Google Ads customer account feeds this CRM.
     */
    public function selectAccount(Request $request): RedirectResponse
    {
        $request->validate(['customer_id' => 'required|string']);

        $integration = $this->integration();
        if (!$integration) return redirect()->route('google-ads.index');

        $id = $this->google->digits($request->customer_id);
        $known = collect($integration->accessible_accounts ?? [])->firstWhere('id', $id);

        if (!$known) {
            return back()->withErrors(['error' => 'That account is not available for this Google login.']);
        }

        $this->selectAccountOn($integration, $id);

        return back()->with('success', 'Google Ads account selected.');
    }

    protected function selectAccountOn(GoogleAdsIntegration $integration, string $customerId): void
    {
        $account = collect($integration->accessible_accounts ?? [])->firstWhere('id', $customerId);
        if (!$account) return;

        $changed = $integration->customer_id !== $customerId;

        $integration->update([
            'customer_id' => $customerId,
            'customer_name' => $account['name'],
            'login_customer_id' => $account['login_customer_id'] ?? null,
            'currency_code' => $account['currency'] ?? null,
            'time_zone' => $account['time_zone'] ?? null,
            'selected_form_ids' => $changed ? null : $integration->selected_form_ids,
        ]);

        $this->loadAssets($integration->fresh());
    }

    /**
     * Pull lead form assets + conversion actions for the selected account.
     */
    protected function loadAssets(GoogleAdsIntegration $integration): ?string
    {
        $forms = $this->google->getLeadFormAssets($integration);
        $formError = $forms === null ? $this->google->lastError : null;

        $actions = $this->google->getConversionActions($integration);

        $integration->update(array_filter([
            'available_forms' => $forms,
            'conversion_actions' => $actions,
        ], fn ($v) => $v !== null));

        return $formError;
    }

    public function refreshAssets(): RedirectResponse
    {
        $integration = $this->integration();
        if (!$integration) return redirect()->route('google-ads.index');

        $accounts = $this->google->listCustomerAccounts($integration);
        if ($accounts !== null) {
            $integration->update(['accessible_accounts' => $accounts]);

            if (empty($accounts)) {
                return back()->withErrors(['error' => 'No usable Google Ads account was found. ' . $this->google->emptyAccountsReason()]);
            }
        }

        if (!$integration->hasAccountSelected()) {
            return back()->with('success', 'Account list refreshed.');
        }

        $error = $this->loadAssets($integration);

        return $error
            ? back()->withErrors(['error' => 'Could not refresh lead forms: ' . $error])
            : back()->with('success', 'Accounts, lead forms and conversion actions refreshed.');
    }

    public function updateForms(Request $request): RedirectResponse
    {
        $integration = $this->integration();
        if (!$integration) return redirect()->route('google-ads.index');

        $integration->update(['selected_form_ids' => array_values(array_map('strval', $request->input('selected_forms', []))) ?: null]);

        return back()->with('success', 'Form selection updated.');
    }

    public function sync(Request $request): RedirectResponse
    {
        $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'form_ids' => 'nullable|array',
        ]);

        $integration = $this->integration();
        if (!$integration?->hasAccountSelected()) {
            return back()->withErrors(['error' => 'Select a Google Ads account first.']);
        }

        @set_time_limit(300);

        $result = $this->processor->syncLeads(
            $integration,
            $request->date_from,
            $request->date_to,
            $request->input('form_ids') ?: null
        );

        return $result['success']
            ? back()->with('success', $result['message'])
            : back()->withErrors(['error' => $result['message']]);
    }

    public function quickSync(): RedirectResponse
    {
        $integration = $this->integration();
        if (!$integration?->hasAccountSelected()) {
            return back()->withErrors(['error' => 'Select a Google Ads account first.']);
        }

        $result = $this->processor->syncLeads($integration, now()->subDay()->format('Y-m-d'), now()->format('Y-m-d'));

        return $result['success']
            ? back()->with('success', $result['message'])
            : back()->withErrors(['error' => $result['message']]);
    }

    /**
     * Rotate the webhook key (and URL token). The new values must be pasted
     * into the lead form asset in Google Ads.
     */
    public function regenerateWebhook(): RedirectResponse
    {
        $integration = $this->integration();
        if (!$integration) return redirect()->route('google-ads.index');

        $integration->update([
            'webhook_token' => Str::random(40),
            'webhook_key' => encrypt($this->newWebhookKey()),
            'webhook_verified_at' => null,
        ]);

        return back()->with('success', 'Webhook URL and key regenerated. Update them in your Google Ads lead form.');
    }

    public function disconnect(): RedirectResponse
    {
        $integration = $this->integration();

        if ($integration) {
            // Best-effort revoke at Google
            try {
                if ($integration->refresh_token) {
                    Http::asForm()->post('https://oauth2.googleapis.com/revoke', ['token' => decrypt($integration->refresh_token)]);
                }
            } catch (\Throwable $e) {
                // ignore — local disconnect still proceeds
            }

            $integration->update([
                'is_active' => false,
                'access_token' => null,
                'refresh_token' => null,
                'token_expires_at' => null,
                'webhook_token' => Str::random(40), // old webhook URL stops working
            ]);
        }

        return redirect()->route('google-ads.index')->with('success', 'Google Ads disconnected.');
    }

    protected function newWebhookKey(): string
    {
        return Str::random(32);
    }
}
