<?php

namespace App\Http\Controllers;

use App\Models\MetaIntegration;
use App\Models\MetaSyncLog;
use App\Services\MetaLeadProcessor;
use App\Services\MetaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MetaController extends Controller
{
    public function __construct(
        protected MetaService $metaService,
        protected MetaLeadProcessor $leadProcessor
    ) {}

    /**
     * Meta integration dashboard
     */
    public function index(): View
    {
        $integration = $this->metaService->getActiveIntegration($this->organizationId());

        $leadForms = [];
        $formLeadCounts = [];

        if ($integration) {
            // Render from the stored form list. Fetching live on every page load
            // hammers Meta's rate-limited leadgen_forms endpoint (and races with the
            // "Refresh Forms" action). Use the "Refresh Forms" button to pull a fresh list.
            $leadForms = $integration->available_forms ?? [];

            if (empty($leadForms)) {
                $pageAccessToken = $this->metaService->getPageAccessToken($integration);
                if ($pageAccessToken) {
                    $leadForms = $this->metaService->getPageLeadFormsDetailed(
                        $integration->page_id,
                        $pageAccessToken
                    );

                    if (!empty($leadForms)) {
                        $integration->update(['available_forms' => $leadForms]);
                    }
                }
            }
        }

        $syncLogs = $integration
            ? MetaSyncLog::where('meta_integration_id', $integration->id)
                ->latest()
                ->take(10)
                ->get()
            : collect();

        return view('meta.index', compact('integration', 'leadForms', 'syncLogs'));
    }

    /**
     * Redirect to Meta OAuth
     */
    public function connect(): RedirectResponse
    {
        $state = Str::random(40);
        session(['meta_oauth_state' => $state]);

        $redirectUri = route('meta.callback');
        $loginUrl = $this->metaService->getLoginUrl($redirectUri, $state);

        $this->metaService->log('info', 'OAuth connect started', [
            'organization_id' => $this->organizationId(),
            'redirect_uri' => $redirectUri,
        ]);

        return redirect($loginUrl);
    }

    /**
     * Handle Meta OAuth callback
     */
    public function callback(Request $request): RedirectResponse
    {
        $this->metaService->log('info', 'OAuth callback received', [
            'organization_id' => $this->organizationId(),
            'has_code' => $request->filled('code'),
            'has_error' => $request->has('error'),
            'error' => $request->error,
            'error_reason' => $request->error_reason,
            'error_description' => $request->error_description,
            'granted_scopes' => $request->granted_scopes,
            'denied_scopes' => $request->denied_scopes,
            'state_matches' => $request->state === session('meta_oauth_state'),
        ]);

        if ($request->state !== session('meta_oauth_state')) {
            $this->metaService->log('warning', 'OAuth state mismatch', [
                'organization_id' => $this->organizationId(),
            ]);
            return redirect()->route('meta.index')
                ->withErrors(['error' => 'Invalid OAuth state. Please try again.']);
        }

        session()->forget('meta_oauth_state');

        if ($request->has('error')) {
            $this->metaService->log('warning', 'OAuth authorization denied', [
                'organization_id' => $this->organizationId(),
                'error' => $request->error,
                'error_description' => $request->error_description,
            ]);
            return redirect()->route('meta.index')
                ->withErrors(['error' => 'Facebook authorization was denied: ' . $request->error_description]);
        }

        $redirectUri = route('meta.callback');
        $tokenData = $this->metaService->getAccessToken($request->code, $redirectUri);

        if (!$tokenData || empty($tokenData['access_token'])) {
            $this->metaService->log('error', 'Token exchange returned no access_token', [
                'organization_id' => $this->organizationId(),
                'last_error' => $this->metaService->lastError,
            ]);
            return redirect()->route('meta.index')
                ->withErrors(['error' => $this->metaService->lastError
                    ?? 'Failed to get access token from Facebook.']);
        }

        $shortToken = $tokenData['access_token'];

        $longTokenData = $this->metaService->getLongLivedToken($shortToken);
        $accessToken = $longTokenData['access_token'] ?? $shortToken;

        $this->metaService->log('info', 'Access token acquired', [
            'organization_id' => $this->organizationId(),
            'long_lived' => !empty($longTokenData['access_token']),
            'expires_in' => $longTokenData['expires_in'] ?? $tokenData['expires_in'] ?? null,
        ]);

        $pages = $this->metaService->getUserPages($accessToken);

        if (empty($pages)) {
            $inspection = $this->metaService->inspectToken($accessToken);

            $this->metaService->log('error', 'No Facebook Pages resolved after OAuth', [
                'organization_id' => $this->organizationId(),
                'last_error' => $this->metaService->lastError,
                'granted_scopes' => $request->granted_scopes,
                'denied_scopes' => $request->denied_scopes,
                'token_user' => $inspection['user'],
                'granted_permissions' => $inspection['granted'],
                'declined_permissions' => $inspection['declined'],
            ]);

            $message = in_array('pages_show_list', $inspection['declined'], true)
                ? 'You did not grant access to any Facebook Page. Click "Edit access" / "Choose what you allow" '
                    . 'on the Facebook screen and select at least one Page you manage, then try again.'
                : ($this->metaService->lastError ?? 'No Facebook Pages found for this account.');

            return redirect()->route('meta.index')->withErrors(['error' => $message]);
        }

        session([
            'meta_access_token' => $accessToken,
            'meta_pages' => $pages,
        ]);

        return redirect()->route('meta.select-page');
    }

    /**
     * Show page selection
     */
    public function selectPage(): View|RedirectResponse
    {
        $pages = session('meta_pages', []);
        $accessToken = session('meta_access_token', '');

        if (empty($pages)) {
            $this->metaService->log('warning', 'selectPage: no pages in session (expired?)', [
                'organization_id' => $this->organizationId(),
            ]);
            return redirect()->route('meta.index');
        }

        // For each page, get its lead forms
        $pagesForms = [];
        foreach ($pages as $page) {
            $forms = $this->metaService->getPageLeadFormsDetailed(
                $page['id'],
                $page['access_token']
            );
            $pagesForms[$page['id']] = $forms;
        }

        $this->metaService->log('info', 'selectPage: rendered', [
            'organization_id' => $this->organizationId(),
            'pages' => count($pages),
            'forms_per_page' => array_map('count', $pagesForms),
        ]);

        return view('meta.select-page', compact('pages', 'pagesForms'));
    }

    /**
     * Save selected page AND forms
     */
    public function savePage(Request $request): RedirectResponse
    {
        $request->validate([
            'page_id' => 'required|string',
            'selected_forms' => 'nullable|array',
            'selected_forms.*' => 'string',
        ]);

        $accessToken = session('meta_access_token');
        $pages = session('meta_pages', []);

        if (!$accessToken || empty($pages)) {
            return redirect()->route('meta.index')
                ->withErrors(['error' => 'Session expired. Please reconnect.']);
        }

        $selectedPage = collect($pages)->firstWhere('id', $request->page_id);

        if (!$selectedPage) {
            $this->metaService->log('warning', 'savePage: page_id not in session pages', [
                'organization_id' => $this->organizationId(),
                'requested_page_id' => $request->page_id,
                'available_page_ids' => array_column($pages, 'id'),
            ]);
            return redirect()->route('meta.select-page')
                ->withErrors(['error' => 'Invalid page selected.']);
        }

        $this->metaService->log('info', 'savePage: page selected', [
            'organization_id' => $this->organizationId(),
            'page_id' => $selectedPage['id'],
            'page_name' => $selectedPage['name'] ?? null,
            'selected_form_ids' => $request->selected_forms ?? [],
        ]);

        // Get all forms for this page
        $allForms = $this->metaService->getPageLeadFormsDetailed(
            $selectedPage['id'],
            $selectedPage['access_token']
        );

        // Save integration with selected forms
        $integration = $this->metaService->saveIntegration(
            $this->organizationId(),
            $selectedPage['id'],
            $selectedPage['name'],
            $accessToken,
            $selectedPage['access_token']
        );

        // Update with form selection
        $integration->update([
            'selected_form_ids' => $request->selected_forms ?? [],
            'available_forms' => $allForms,
        ]);

        // Subscribe page to webhook
        $subscribed = $this->metaService->subscribePageToWebhook(
            $selectedPage['id'],
            $selectedPage['access_token']
        );
        $webhookError = $subscribed ? null : $this->metaService->lastError;

        $this->metaService->log($subscribed ? 'info' : 'warning', 'savePage: completed', [
            'organization_id' => $this->organizationId(),
            'integration_id' => $integration->id,
            'page_id' => $selectedPage['id'],
            'forms_found' => count($allForms),
            'webhook_subscribed' => $subscribed,
            'webhook_error' => $webhookError,
        ]);

        session()->forget(['meta_access_token', 'meta_pages']);

        $formCount = count($request->selected_forms ?? []);
        $formMsg = $formCount > 0 ? " with {$formCount} selected forms" : ' (all forms)';

        $redirect = redirect()->route('meta.index')
            ->with('success', '✅ Facebook Page "' . $selectedPage['name'] . '" connected' . $formMsg . '!');

        if (!$subscribed) {
            $redirect->with('warning', '⚠️ Real-time lead sync could not be enabled: '
                . ($webhookError ?: 'unknown error')
                . ' — Manual and scheduled sync still work. Fix the Page permission (enable Two-Factor '
                . 'Auth on your Facebook account and get "Full control" of the Page), then click '
                . '"Enable real-time sync" on this page.');
        }

        return $redirect;
    }

    /**
     * Retry the leadgen webhook subscription for the active integration.
     */
    public function resubscribe(): RedirectResponse
    {
        $integration = $this->metaService->getActiveIntegration($this->organizationId());

        if (!$integration) {
            return back()->withErrors(['error' => 'No active integration found.']);
        }

        $pageAccessToken = $this->metaService->getPageAccessToken($integration);
        if (!$pageAccessToken) {
            return back()->withErrors(['error' => 'Stored Page access token is invalid. Please reconnect.']);
        }

        $subscribed = $this->metaService->subscribePageToWebhook($integration->page_id, $pageAccessToken);

        $this->metaService->log($subscribed ? 'info' : 'warning', 'resubscribe attempt', [
            'organization_id' => $this->organizationId(),
            'integration_id' => $integration->id,
            'page_id' => $integration->page_id,
            'webhook_subscribed' => $subscribed,
            'webhook_error' => $subscribed ? null : $this->metaService->lastError,
        ]);

        if ($subscribed) {
            return back()->with('success', '✅ Real-time lead sync is now active for this Page.');
        }

        return back()->with('warning', '⚠️ Still could not enable real-time sync: '
            . ($this->metaService->lastError ?: 'unknown error'));
    }

    /**
     * Update form selection (without reconnecting)
     */
    public function updateForms(Request $request): RedirectResponse
    {
        $request->validate([
            'selected_forms' => 'nullable|array',
            'selected_forms.*' => 'string',
        ]);

        $integration = $this->metaService->getActiveIntegration($this->organizationId());

        if (!$integration) {
            return back()->withErrors(['error' => 'No active integration found.']);
        }

        $integration->update([
            'selected_form_ids' => $request->selected_forms ?? [],
        ]);

        $formCount = count($request->selected_forms ?? []);
        return back()->with('success', $formCount > 0
            ? "✅ {$formCount} forms selected for sync."
            : '✅ All forms will be synced.');
    }

    /**
     * Sync leads with date range
     */
    public function syncLeads(Request $request): RedirectResponse
    {
        $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'form_ids' => 'nullable|array',
            'form_ids.*' => 'string',
            'limit' => 'nullable|integer|min:1|max:1000',
        ]);

        $integration = $this->metaService->getActiveIntegration($this->organizationId());

        if (!$integration) {
            return back()->withErrors(['error' => 'No active Meta integration found.']);
        }

        $result = $this->leadProcessor->syncLeadsWithDateRange(
            integration: $integration,
            dateFrom: $request->date_from,
            dateTo: $request->date_to,
            formIds: $request->form_ids,
            limit: $request->limit ?? 500
        );

        if ($result['success']) {
            return back()->with('success', "✅ {$result['message']} (took {$result['duration']}s)");
        }

        return back()->withErrors(['error' => $result['message']]);
    }

    /**
     * Quick sync — last 24 hours
     */
    public function quickSync(): RedirectResponse
    {
        $integration = $this->metaService->getActiveIntegration($this->organizationId());

        if (!$integration) {
            return back()->withErrors(['error' => 'No active Meta integration found.']);
        }

        $result = $this->leadProcessor->syncLeadsWithDateRange(
            integration: $integration,
            dateFrom: now()->subDay()->format('Y-m-d'),
            dateTo: now()->format('Y-m-d')
        );

        if ($result['success']) {
            return back()->with('success', "✅ Quick sync: {$result['message']}");
        }

        return back()->withErrors(['error' => $result['message']]);
    }

    /**
     * Get form lead count for date range (AJAX)
     */
    public function getFormLeadCount(Request $request): JsonResponse
    {
        $request->validate([
            'form_id' => 'required|string',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
        ]);

        $integration = $this->metaService->getActiveIntegration($this->organizationId());

        if (!$integration) {
            return response()->json(['count' => 0]);
        }

        $pageAccessToken = $this->metaService->getPageAccessToken($integration);
        if (!$pageAccessToken) {
            return response()->json(['count' => 0]);
        }

        $count = $this->metaService->getFormLeadsCount(
            $request->form_id,
            $pageAccessToken,
            $request->date_from,
            $request->date_to
        );

        return response()->json(['count' => $count]);
    }

    /**
     * Disconnect integration
     */
    public function disconnect(): RedirectResponse
    {
        $integration = $this->metaService->getActiveIntegration($this->organizationId());

        if ($integration) {
            $pageAccessToken = $this->metaService->getPageAccessToken($integration);
            if ($pageAccessToken) {
                $this->metaService->unsubscribePageFromWebhook(
                    $integration->page_id,
                    $pageAccessToken
                );
            }

            $integration->update(['is_active' => false]);
        }

        return redirect()->route('meta.index')
            ->with('success', 'Meta integration disconnected.');
    }

    /**
     * Refresh forms list
     */
    public function refreshForms(): RedirectResponse
    {
        $integration = $this->metaService->getActiveIntegration($this->organizationId());

        if (!$integration) {
            return back()->withErrors(['error' => 'No active integration found.']);
        }

        $pageAccessToken = $this->metaService->getPageAccessToken($integration);
        if (!$pageAccessToken) {
            return back()->withErrors(['error' => 'Invalid access token.']);
        }

        $forms = $this->metaService->getPageLeadFormsDetailed(
            $integration->page_id,
            $pageAccessToken
        );

        if (empty($forms)) {
            return back()->with('warning', '⚠️ Could not fetch forms from Meta right now '
                . '(' . ($this->metaService->lastError ?: 'the request may be rate-limited') . '). '
                . 'Your existing form list is unchanged — try again in a minute.');
        }

        $integration->update(['available_forms' => $forms]);

        return back()->with('success', '✅ Forms refreshed! Found ' . count($forms) . ' forms.');
    }
}