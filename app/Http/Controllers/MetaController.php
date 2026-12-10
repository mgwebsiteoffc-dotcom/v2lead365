<?php

namespace App\Http\Controllers;

use App\Models\MetaIntegration;
use App\Models\MetaSyncLog;
use App\Models\Organization;
use App\Services\MetaLeadProcessor;
use App\Services\MetaService;
use App\Services\WhatsappBusinessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MetaController extends Controller
{
    public function __construct(
        protected MetaService $metaService,
        protected MetaLeadProcessor $leadProcessor,
        protected WhatsappBusinessService $whatsappBusiness
    ) {}

    /**
     * Meta integration dashboard — one card per connected Facebook Page
     */
    public function index(): View
    {
        $orgId = $this->organizationId();
        $organization = Organization::findOrFail($orgId);

        $integrations = $this->metaService->getActiveIntegrations($orgId);

        foreach ($integrations as $integration) {
            // Render from the stored form list. Fetching live on every page load
            // hammers Meta's rate-limited leadgen_forms endpoint (and races with the
            // "Refresh Forms" action). Use the "Refresh Forms" button to pull a fresh list.
            if (empty($integration->available_forms)) {
                $pageAccessToken = $this->metaService->getPageAccessToken($integration);
                if ($pageAccessToken) {
                    $forms = $this->metaService->getPageLeadFormsDetailed($integration->page_id, $pageAccessToken);

                    if (!empty($forms)) {
                        $integration->update(['available_forms' => $forms]);
                    }
                }
            }
        }

        $syncLogs = $integrations->isNotEmpty()
            ? MetaSyncLog::with('integration')
                ->whereIn('meta_integration_id', $integrations->pluck('id'))
                ->latest()
                ->take(15)
                ->get()
            : collect();

        $pagesLimit = $organization->metaPagesLimit();
        $canAddMore = $organization->canConnectMetaPages();

        // WhatsApp Business number linked through the same Facebook login (shown next to the Pages).
        $whatsappPrimary = $this->whatsappBusiness->primaryAccount($orgId);
        $whatsappCount = $this->whatsappBusiness->accountsForOrganization($orgId)
            ->filter(fn ($account) => in_array($account->status, ['connected', 'active', 'pending'], true))
            ->count();

        // The single "Connect with Meta" (Embedded Signup) login: WhatsApp number
        // + Pages/lead sync + ads management in one go, when the app is configured.
        $embedded = $this->whatsappBusiness->embeddedSignupConfig();
        $permissionGroups = $integrations->isNotEmpty()
            ? $this->whatsappBusiness->permissionGroups($this->metaService->getUserAccessToken($integrations->first()))
            : $this->whatsappBusiness->permissionGroups(null, []);

        return view('meta.index', compact(
            'integrations', 'syncLogs', 'pagesLimit', 'canAddMore',
            'whatsappPrimary', 'whatsappCount', 'embedded', 'permissionGroups'
        ));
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
     * Show page selection (multi-select: several Pages, each with its own forms)
     */
    public function selectPage(): View|RedirectResponse
    {
        $pages = session('meta_pages', []);

        if (empty($pages)) {
            $this->metaService->log('warning', 'selectPage: no pages in session (expired?)', [
                'organization_id' => $this->organizationId(),
            ]);
            return redirect()->route('meta.index');
        }

        $orgId = $this->organizationId();
        $organization = Organization::findOrFail($orgId);

        // Pages already connected for this org, keyed by Facebook page id
        $connected = $this->metaService->getActiveIntegrations($orgId)->keyBy('page_id');

        // For each page, get its lead forms
        $pagesForms = [];
        foreach ($pages as $page) {
            $forms = $this->metaService->getPageLeadFormsDetailed($page['id'], $page['access_token']);

            // A rate-limited fetch must not hide the forms we already know for a connected page
            if (empty($forms) && $connected->has($page['id'])) {
                $forms = $connected[$page['id']]->available_forms ?? [];
            }

            $pagesForms[$page['id']] = $forms;
        }

        $pagesLimit = $organization->metaPagesLimit();
        // New Pages that can still be added (null = unlimited)
        $capacity = $pagesLimit === -1 ? null : max(0, $pagesLimit - $connected->count());

        $this->metaService->log('info', 'selectPage: rendered', [
            'organization_id' => $orgId,
            'pages' => count($pages),
            'forms_per_page' => array_map('count', $pagesForms),
            'pages_limit' => $pagesLimit,
        ]);

        return view('meta.select-page', compact('pages', 'pagesForms', 'connected', 'pagesLimit', 'capacity'));
    }

    /**
     * Save the selected Pages AND each Page's forms
     */
    public function savePage(Request $request): RedirectResponse
    {
        $request->validate([
            'pages' => 'required|array|min:1',
            'pages.*' => 'string',
            'forms' => 'nullable|array',
            'forms.*' => 'nullable|array',
            'forms.*.*' => 'string',
        ], [
            'pages.required' => 'Select at least one Facebook Page.',
        ]);

        $orgId = $this->organizationId();
        $accessToken = session('meta_access_token');
        $sessionPages = session('meta_pages', []);

        if (!$accessToken || empty($sessionPages)) {
            return redirect()->route('meta.index')
                ->withErrors(['error' => 'Session expired. Please reconnect.']);
        }

        $selectedPages = collect($sessionPages)
            ->whereIn('id', $request->pages)
            ->unique('id')
            ->values();

        if ($selectedPages->count() !== count(array_unique($request->pages))) {
            $this->metaService->log('warning', 'savePage: page_id not in session pages', [
                'organization_id' => $orgId,
                'requested_page_ids' => $request->pages,
                'available_page_ids' => array_column($sessionPages, 'id'),
            ]);
            return redirect()->route('meta.select-page')
                ->withErrors(['error' => 'Invalid page selected.']);
        }

        // Plan cap: only Pages that are not already connected use up a new slot.
        $organization = Organization::findOrFail($orgId);
        $alreadyConnected = $this->metaService->getActiveIntegrations($orgId)->pluck('page_id')->all();
        $newCount = $selectedPages->filter(fn ($p) => !in_array($p['id'], $alreadyConnected, true))->count();

        if (!$organization->canConnectMetaPages($newCount)) {
            $limit = $organization->metaPagesLimit();
            return redirect()->route('meta.select-page')->withErrors([
                'error' => "Your plan allows {$limit} connected Facebook Page(s) and you already have "
                    . count($alreadyConnected) . ' connected. Deselect some Pages, disconnect one, or upgrade your plan.',
            ]);
        }

        $connectedNames = [];
        $failures = [];
        $webhookWarnings = [];
        $formsInput = $request->input('forms', []);

        foreach ($selectedPages as $selectedPage) {
            try {
                $pageId = $selectedPage['id'];

                $allForms = $this->metaService->getPageLeadFormsDetailed($pageId, $selectedPage['access_token']);

                $integration = $this->metaService->saveIntegration(
                    $orgId,
                    $pageId,
                    $selectedPage['name'],
                    $accessToken,
                    $selectedPage['access_token']
                );

                // Only accept form ids that really belong to this Page
                $validFormIds = array_column($allForms, 'id');
                $wanted = array_values(array_filter(
                    (array) ($formsInput[$pageId] ?? []),
                    fn ($id) => empty($validFormIds) || in_array($id, $validFormIds, true)
                ));

                $update = ['selected_form_ids' => $wanted];
                // A rate-limited (empty) fetch must not wipe a form list we already have
                if (!empty($allForms) || empty($integration->available_forms)) {
                    $update['available_forms'] = $allForms;
                }
                $integration->update($update);

                $subscribed = $this->metaService->subscribePageToWebhook($pageId, $selectedPage['access_token']);
                if (!$subscribed) {
                    $webhookWarnings[] = $selectedPage['name'] . ' (' . ($this->metaService->lastError ?: 'unknown error') . ')';
                }

                $this->metaService->log($subscribed ? 'info' : 'warning', 'savePage: page connected', [
                    'organization_id' => $orgId,
                    'integration_id' => $integration->id,
                    'page_id' => $pageId,
                    'page_name' => $selectedPage['name'] ?? null,
                    'selected_form_ids' => $wanted,
                    'forms_found' => count($allForms),
                    'webhook_subscribed' => $subscribed,
                    'webhook_error' => $subscribed ? null : $this->metaService->lastError,
                ]);

                $connectedNames[] = $selectedPage['name'];
            } catch (\Throwable $e) {
                $failures[] = ($selectedPage['name'] ?? $selectedPage['id']) . ': ' . $e->getMessage();
                $this->metaService->log('error', 'savePage: failed to connect page', [
                    'organization_id' => $orgId,
                    'page_id' => $selectedPage['id'],
                    'exception' => get_class($e) . ': ' . $e->getMessage(),
                ]);
            }
        }

        // Same Facebook login, same moment: link the WhatsApp Business number that
        // click-to-WhatsApp ads and inbound chats use (never blocks the Page connect).
        $whatsappNote = ['type' => null, 'text' => null];
        if (!empty($connectedNames) && $accessToken) {
            try {
                $summary = $this->whatsappBusiness->syncFromFacebookLogin(
                    $request->user(),
                    $accessToken,
                    $selectedPages->pluck('id')->map(fn ($id) => (string) $id)->all()
                );
                $whatsappNote = $this->describeWhatsappSync($summary);
            } catch (\Throwable $e) {
                $this->metaService->log('error', 'savePage: WhatsApp number sync failed', [
                    'organization_id' => $orgId,
                    'exception' => get_class($e) . ': ' . $e->getMessage(),
                ]);
                $whatsappNote = ['type' => 'warning', 'text' => 'WhatsApp number could not be linked automatically — open Integrations → WhatsApp → Your number (WABA) to connect it.'];
            }
        }

        if (!empty($connectedNames)) {
            session()->forget(['meta_access_token', 'meta_pages']);
        }

        if (empty($connectedNames)) {
            return redirect()->route('meta.select-page')
                ->withErrors(['error' => 'Could not connect the selected Pages. ' . implode(' | ', $failures)]);
        }

        $success = ' Connected ' . count($connectedNames) . ' Facebook Page(s): ' . implode(', ', $connectedNames) . '.';
        if (($whatsappNote['type'] ?? null) === 'success') {
            $success .= ' ' . $whatsappNote['text'];
        }

        $redirect = redirect()->route('meta.index')->with('success', $success);

        $warnings = [];
        if (in_array($whatsappNote['type'] ?? null, ['warning', 'error'], true)) {
            $warnings[] = $whatsappNote['text'];
        }
        if (!empty($webhookWarnings)) {
            $warnings[] = ' Real-time lead sync could not be enabled for: ' . implode('; ', $webhookWarnings)
                . ' — Manual and scheduled sync still work. Fix the Page permission (enable Two-Factor '
                . 'Auth on your Facebook account and get "Full control" of the Page), then click '
                . '"Enable real-time sync" on that Page.';
        }
        if (!empty($failures)) {
            $warnings[] = ' Not connected: ' . implode(' | ', $failures);
        }
        if ($warnings) {
            $redirect->with('warning', implode("\n", $warnings));
        }

        return $redirect;
    }

    /**
     * Human summary of the WhatsApp numbers found during the Page connect.
     *
     * @param  array{found: int, connected: string[], pending: string[], error: ?string, missing_scopes: string[]}  $summary
     * @return array{type: ?string, text: ?string}
     */
    protected function describeWhatsappSync(array $summary): array
    {
        if (!empty($summary['error'])) {
            return ['type' => 'warning', 'text' => ' WhatsApp number: could not be read from Meta (' . $summary['error'] . '). Open Integrations → WhatsApp → Your number (WABA) to connect it.'];
        }

        if ($summary['found'] === 0) {
            if (!empty($summary['missing_scopes'])) {
                return ['type' => 'warning', 'text' => ' WhatsApp number: your Facebook login did not include the WhatsApp permissions (' . implode(', ', $summary['missing_scopes']) . '). Open Integrations → WhatsApp → Your number (WABA) to connect it for click-to-WhatsApp ads and inbound chats.'];
            }

            return ['type' => 'warning', 'text' => ' No WhatsApp Business number is linked to this Facebook account yet. Open Integrations → WhatsApp → Your number (WABA) to connect one — it is required for click-to-WhatsApp ads.'];
        }

        $text = 'WhatsApp number ' . implode(', ', $summary['connected']) . ' linked for click-to-WhatsApp ads and chats.';

        if (!empty($summary['pending'])) {
            return ['type' => 'warning', 'text' => ' WhatsApp number ' . implode(', ', $summary['pending']) . ' added, but Meta has not confirmed registration/webhook yet — open Integrations → WhatsApp → Your number (WABA) and press "Retry setup" in a minute.'];
        }

        return ['type' => 'success', 'text' => $text];
    }

    /**
     * Resolve the Page(s) a request targets: one Page when integration_id is given,
     * otherwise every connected Page of the organization.
     */
    protected function targetIntegrations(Request $request): Collection
    {
        $orgId = $this->organizationId();

        if ($request->filled('integration_id')) {
            $integration = $this->metaService->findIntegration($orgId, $request->integration_id);

            return $integration ? collect([$integration]) : collect();
        }

        return $this->metaService->getActiveIntegrations($orgId);
    }

    /**
     * Retry the leadgen webhook subscription for a Page (or all Pages).
     */
    public function resubscribe(Request $request): RedirectResponse
    {
        $integrations = $this->targetIntegrations($request);

        if ($integrations->isEmpty()) {
            return back()->withErrors(['error' => 'No active integration found.']);
        }

        $ok = [];
        $bad = [];

        foreach ($integrations as $integration) {
            $pageAccessToken = $this->metaService->getPageAccessToken($integration);
            if (!$pageAccessToken) {
                $bad[] = $integration->page_name . ' (stored token invalid — reconnect)';
                continue;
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
                $ok[] = $integration->page_name;
            } else {
                $bad[] = $integration->page_name . ' (' . ($this->metaService->lastError ?: 'unknown error') . ')';
            }
        }

        $redirect = back();
        if ($ok) {
            $redirect->with('success', ' Real-time lead sync is active for: ' . implode(', ', $ok) . '.');
        }
        if ($bad) {
            $redirect->with('warning', ' Could not enable real-time sync for: ' . implode('; ', $bad));
        }

        return $redirect;
    }

    /**
     * Update form selection for one Page (without reconnecting)
     */
    public function updateForms(Request $request): RedirectResponse
    {
        $request->validate([
            'integration_id' => 'required|integer',
            'selected_forms' => 'nullable|array',
            'selected_forms.*' => 'string',
        ]);

        $integration = $this->metaService->findIntegration($this->organizationId(), $request->integration_id);

        if (!$integration) {
            return back()->withErrors(['error' => 'No active integration found.']);
        }

        $integration->update([
            'selected_form_ids' => $request->selected_forms ?? [],
        ]);

        $formCount = count($request->selected_forms ?? []);
        return back()->with('success', $formCount > 0
            ? " {$integration->page_name}: {$formCount} forms selected for sync."
            : " {$integration->page_name}: all forms will be synced.");
    }

    /**
     * Sync leads with date range (one Page, or every connected Page)
     */
    public function syncLeads(Request $request): RedirectResponse
    {
        $request->validate([
            'integration_id' => 'nullable|integer',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'form_ids' => 'nullable|array',
            'form_ids.*' => 'string',
            'limit' => 'nullable|integer|min:1|max:1000',
        ]);

        $integrations = $this->targetIntegrations($request);

        if ($integrations->isEmpty()) {
            return back()->withErrors(['error' => 'No active Meta integration found.']);
        }

        return $this->runSync(
            $integrations,
            $request->date_from,
            $request->date_to,
            // form filter only makes sense for a single Page
            $integrations->count() === 1 ? $request->form_ids : null,
            $request->limit ?? 500
        );
    }

    /**
     * Quick sync — last 24 hours (one Page, or every connected Page)
     */
    public function quickSync(Request $request): RedirectResponse
    {
        $integrations = $this->targetIntegrations($request);

        if ($integrations->isEmpty()) {
            return back()->withErrors(['error' => 'No active Meta integration found.']);
        }

        return $this->runSync(
            $integrations,
            now()->subDay()->format('Y-m-d'),
            now()->format('Y-m-d')
        );
    }

    /**
     * Run the sync over the given Pages and summarise per Page.
     */
    protected function runSync(Collection $integrations, ?string $dateFrom, ?string $dateTo, ?array $formIds = null, int $limit = 500): RedirectResponse
    {
        $lines = [];
        $errors = [];

        foreach ($integrations as $integration) {
            $result = $this->leadProcessor->syncLeadsWithDateRange(
                integration: $integration,
                dateFrom: $dateFrom,
                dateTo: $dateTo,
                formIds: $formIds,
                limit: $limit
            );

            if ($result['success']) {
                $lines[] = "{$integration->page_name}: {$result['message']} ({$result['duration']}s)";
            } else {
                $errors[] = "{$integration->page_name}: {$result['message']}";
            }
        }

        $redirect = back();
        if ($lines) {
            $redirect->with('success', ' ' . implode(' · ', $lines));
        }
        if ($errors) {
            $redirect->withErrors(['error' => implode(' | ', $errors)]);
        }

        return $redirect;
    }

    /**
     * Get form lead count for date range (AJAX)
     */
    public function getFormLeadCount(Request $request): JsonResponse
    {
        $request->validate([
            'integration_id' => 'nullable|integer',
            'form_id' => 'required|string',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
        ]);

        $integration = $request->filled('integration_id')
            ? $this->metaService->findIntegration($this->organizationId(), $request->integration_id)
            : $this->metaService->getActiveIntegration($this->organizationId());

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
     * Disconnect one Page (integration_id) or, with all=1, every Page.
     * The row is kept (inactive) so history and per-page CAPI settings survive a reconnect.
     */
    public function disconnect(Request $request): RedirectResponse
    {
        $request->validate([
            'integration_id' => 'nullable|integer',
            'all' => 'nullable|boolean',
        ]);

        if (!$request->filled('integration_id') && !$request->boolean('all')) {
            return back()->withErrors(['error' => 'Choose which Page to disconnect.']);
        }

        $integrations = $this->targetIntegrations($request);

        foreach ($integrations as $integration) {
            $pageAccessToken = $this->metaService->getPageAccessToken($integration);
            if ($pageAccessToken) {
                $this->metaService->unsubscribePageFromWebhook($integration->page_id, $pageAccessToken);
            }

            $integration->update(['is_active' => false]);

            $this->metaService->log('info', 'Page disconnected', [
                'organization_id' => $this->organizationId(),
                'integration_id' => $integration->id,
                'page_id' => $integration->page_id,
            ]);
        }

        $message = $integrations->count() === 1
            ? "Facebook Page \"{$integrations->first()->page_name}\" disconnected."
            : 'Meta integration disconnected.';

        return redirect()->route('meta.index')->with('success', $message);
    }

    /**
     * Refresh forms list for one Page (or all Pages)
     */
    public function refreshForms(Request $request): RedirectResponse
    {
        $integrations = $this->targetIntegrations($request);

        if ($integrations->isEmpty()) {
            return back()->withErrors(['error' => 'No active integration found.']);
        }

        $messages = [];
        $warnings = [];

        foreach ($integrations as $integration) {
            $pageAccessToken = $this->metaService->getPageAccessToken($integration);
            if (!$pageAccessToken) {
                $warnings[] = "{$integration->page_name}: invalid access token — reconnect this Page.";
                continue;
            }

            $forms = $this->metaService->getPageLeadFormsDetailed($integration->page_id, $pageAccessToken);

            if (empty($forms)) {
                $warnings[] = "{$integration->page_name}: could not fetch forms from Meta right now ("
                    . ($this->metaService->lastError ?: 'the request may be rate-limited')
                    . '). Your existing form list is unchanged — try again in a minute.';
                continue;
            }

            $integration->update(['available_forms' => $forms]);
            $messages[] = "{$integration->page_name}: " . count($forms) . ' forms';
        }

        $redirect = back();
        if ($messages) {
            $redirect->with('success', ' Forms refreshed — ' . implode(' · ', $messages));
        }
        if ($warnings) {
            $redirect->with('warning', ' ' . implode(' | ', $warnings));
        }

        return $redirect;
    }
}
