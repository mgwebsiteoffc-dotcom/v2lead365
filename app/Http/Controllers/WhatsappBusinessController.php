<?php

namespace App\Http\Controllers;

use App\Models\WhatsappAccount;
use App\Services\WhatsappBusinessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * "Business number (WABA)" integration tab: the organisation's own WhatsApp
 * Business API numbers — found through the Facebook Page login or Meta's
 * Embedded Signup — registered for the Cloud API and subscribed to webhooks.
 */
class WhatsappBusinessController extends Controller
{
    public function __construct(protected WhatsappBusinessService $whatsapp) {}

    public function index(): View
    {
        $organizationId = $this->organizationId();

        $accounts = $this->whatsapp->accountsForOrganization($organizationId);
        $primary = $this->whatsapp->primaryAccount($organizationId);

        $integration = $this->whatsapp->getActiveIntegration($organizationId);
        $token = $integration ? $this->whatsapp->getUserAccessToken($integration) : null;
        $scopes = $token
            ? $this->whatsapp->scopeStatus($token)
            : ['granted' => [], 'missing' => WhatsappBusinessService::REQUIRED_SCOPES, 'has_business_management' => false];

        $embedded = $this->embeddedSignupConfig();
        $permissionGroups = $this->whatsapp->permissionGroups($token, $scopes['granted']);

        return view('whatsapp.business.index', [
            'accounts' => $accounts,
            'primary' => $primary,
            'hasPage' => (bool) $integration,
            'scopes' => $scopes,
            'requiredScopes' => WhatsappBusinessService::REQUIRED_SCOPES,
            'whatsappScopesRequested' => config('leadflow.meta.whatsapp_scopes', []) !== [],
            'permissionGroups' => $permissionGroups,
            'embedded' => $embedded,
            'webhookUrl' => url('/api/webhook/whatsapp'),
            'webhookVerifyTokenSet' => filled(config('whatify.whatsapp.verify_token')),
            'connectUrl' => route('meta.connect'),
            'adsUrl' => Route::has('whatsapp-ads.index') ? route('whatsapp-ads.index') : null,
            'ctwaUrl' => route('whatsapp-click-links.index'),
        ]);
    }

    /**
     * Find and connect the WhatsApp numbers behind the connected Facebook
     * Page's login (same permissions the Page connect asked for).
     */
    public function sync(): RedirectResponse
    {
        $organizationId = $this->organizationId();
        $integration = $this->whatsapp->getActiveIntegration($organizationId);
        $token = $integration ? $this->whatsapp->getUserAccessToken($integration) : null;

        if (!$integration || !$token) {
            return back()->with('error', 'Connect a Facebook Page first — your WhatsApp Business number is found through the same Facebook login.');
        }

        $summary = $this->whatsapp->syncFromFacebookLogin(request()->user(), $token, [(string) $integration->page_id]);

        $flash = $this->flashForSummary($summary);
        $type = array_key_first($flash);

        return redirect()->route('whatsapp-business.index')->with($type, $flash[$type]);
    }

    public function retry(WhatsappAccount $account): RedirectResponse
    {
        $this->authorizeAccount($account);

        $account = $this->whatsapp->retrySetup($account);

        $label = $this->label($account);

        return back()->with(
            $account->status === 'connected' ? 'success' : 'warning',
            $account->status === 'connected'
                ? "WhatsApp number {$label} is registered and subscribed to webhooks."
                : "Meta has not confirmed {$label} yet (" . $this->missingSteps($account) . '). Retry in a minute — this is usually a short delay after the permission grant.'
        );
    }

    public function primary(WhatsappAccount $account): RedirectResponse
    {
        $this->authorizeAccount($account);
        $this->whatsapp->setPrimary($account);

        return back()->with('success', $this->label($account) . ' is now the primary number for click-to-WhatsApp ads and tracked links.');
    }

    public function disconnect(WhatsappAccount $account): RedirectResponse
    {
        $this->authorizeAccount($account);
        $this->whatsapp->disconnect($account);

        return back()->with('success', $this->label($account) . ' disconnected. Meta keeps the number; reconnect any time.');
    }

    /**
     * Meta's Embedded Signup dialog (creates or links a WhatsApp Business
     * number). Fallback when the Page login cannot see the WABA.
     */
    public function embeddedSignup(Request $request): View|RedirectResponse
    {
        $embedded = $this->embeddedSignupConfig();

        if (!$embedded['enabled']) {
            return back()->with('error', 'Meta Embedded Signup is not configured on this Lead365 installation yet. Set META_APP_ID + META_EMBEDDED_CONFIG_ID (or Super Admin → WhatsApp settings → App id / Config id), or use "Find numbers from Facebook login" for now.');
        }

        return view('whatsapp.business.embedded-signup', [
            'appId' => $embedded['app_id'],
            'configId' => $embedded['config_id'],
            'sdkVersion' => $embedded['version'],
            'scopes' => $embedded['scopes'],
            'callbackUrl' => route('whatsapp-business.embedded-signup.callback'),
            'indexUrl' => route('whatsapp-business.index'),
            'metaUrl' => route('meta.index'),
            'permissionGroups' => $this->whatsapp->permissionGroups(null),
            // Facebook checks the login dialog against the host the page is opened on; show the exact values to whitelist.
            'metaHost' => $request->getHost(),
        ]);
    }

    public function embeddedSignupCallback(Request $request): RedirectResponse
    {
        $code = trim((string) $request->input('code', ''));
        $wabaId = trim((string) $request->input('waba_id', ''));
        $phoneNumberId = trim((string) $request->input('phone_number_id', ''));

        if ($code === '') {
            return redirect()->route('whatsapp-business.index')->with('error', 'Facebook login was cancelled before the WhatsApp number was chosen.');
        }

        // The SDK sometimes hands back a token instead of a code.
        $token = str_starts_with($code, 'EAA') ? $code : $this->whatsapp->exchangeCodeForToken($code);

        if (!$token) {
            $reason = $this->whatsapp->lastError ? ' Meta said: ' . $this->whatsapp->lastError . '.' : '';

            return redirect()->route('whatsapp-business.index')->with('error', 'Could not exchange the Facebook code for a token.' . $reason . ' Login codes expire after 5 minutes and work once, so please start the signup again.');
        }

        $user = $request->user();
        $number = null;

        if ($wabaId !== '' && $phoneNumberId !== '') {
            $number = $this->whatsapp->numberDetails($token, $wabaId, $phoneNumberId);
        }

        if (!$number) {
            $numbers = $this->whatsapp->discoverNumbers($token);
            $number = $phoneNumberId !== ''
                ? collect($numbers)->firstWhere('phone_number_id', $phoneNumberId)
                : $numbers[0] ?? null;

            if (!$number && $wabaId !== '') {
                $number = collect($numbers)->firstWhere('waba_id', $wabaId) ?: null;
            }
        }

        if (!$number) {
            return redirect()->route('whatsapp-business.index')->with('error', 'No WhatsApp Business number was found for this Facebook login. Finish creating the number in Meta Business Suite → WhatsApp Manager, then press "Find numbers from Facebook login".');
        }

        $account = $this->whatsapp->saveNumber($user, $token, $number, [], 3);
        $label = $this->label($account);

        // First explicitly connected number becomes the one ads and links use.
        $primary = $this->whatsapp->primaryAccount($this->organizationId());
        if (!$primary || empty($primary->settings['is_primary'] ?? null)) {
            $this->whatsapp->setPrimary($account);
        }

        $numberNote = $account->status === 'connected'
            ? "WhatsApp number {$label} connected — registered for the Cloud API and subscribed to webhooks."
            : "WhatsApp number {$label} added, but Meta has not confirmed " . $this->missingSteps($account) . '. Press "Retry setup" in a minute.';
        $status = $account->status === 'connected' ? 'success' : 'warning';

        // Same login, same Meta app: the Facebook Pages behind it become the
        // lead-sync and ads-management connection. Hand the user straight to
        // the Page picker; "Skip" keeps just the WhatsApp number.
        $pages = $this->pagesFromLogin($token);

        if ($pages !== []) {
            return redirect()->route('meta.select-page')->with(
                $status,
                $numberNote . ' Now choose the Facebook Page(s) whose lead forms and ads Lead365 should manage.'
            );
        }

        return redirect()->route('whatsapp-business.index')->with(
            $status,
            $numberNote . ' No Facebook Page was returned by this login — to sync Facebook leads and manage ads, '
            . 'make sure the Embedded Signup configuration includes pages_show_list and leads_retrieval, then connect a Page from Integrations → Meta.'
        );
    }

    /**
     * Facebook Pages (with their page tokens) the Embedded Signup login can
     * manage, stored in the session for the Page picker. Best-effort: a login
     * without Page permissions simply yields no Pages.
     *
     * @return array<int, array{id: string, name: string, access_token: string, category?: string}>
     */
    protected function pagesFromLogin(string $token): array
    {
        try {
            $longLived = $this->whatsapp->getLongLivedToken($token);
            $userToken = $longLived['access_token'] ?? $token;
        } catch (\Throwable $e) {
            $userToken = $token;
        }

        try {
            $pages = $this->whatsapp->getUserPages($userToken);
        } catch (\Throwable $e) {
            $this->whatsapp->log('warning', 'Embedded signup: could not list Facebook Pages', [
                'organization_id' => $this->organizationId(),
                'exception' => $e->getMessage(),
            ]);

            return [];
        }

        if ($pages === []) {
            return [];
        }

        session(['meta_access_token' => $userToken, 'meta_pages' => $pages]);

        return $pages;
    }

    /* ===================================================================
     |  Manual connect + business profile (replaces the legacy
     |  whatsapp.accounts.* controller, which does not run on this codebase)
     |===================================================================*/

    /** Meta's accepted business verticals (whatsapp_business_profile.vertical). */
    private const VERTICALS = [
        'Other' => 'Other', 'Automotive' => 'Automotive', 'Beauty, Spa and Salon' => 'Beauty, Spa and Salon',
        'Clothing and Apparel' => 'Clothing and Apparel', 'Education' => 'Education', 'Entertainment' => 'Entertainment',
        'Event Planning and Service' => 'Event Planning and Service', 'Finance and Banking' => 'Finance and Banking',
        'Food and Grocery' => 'Food and Grocery', 'Public Service' => 'Public Service', 'Hotel and Lodging' => 'Hotel and Lodging',
        'Medical and Health' => 'Medical and Health', 'Non-profit' => 'Non-profit', 'Professional Services' => 'Professional Services',
        'Shopping and Retail' => 'Shopping and Retail', 'Travel and Transportation' => 'Travel and Transportation', 'Restaurant' => 'Restaurant',
    ];

    public function manual(): View
    {
        return view('whatsapp.business.manual', [
            'hasPageToken' => (bool) $this->whatsapp->getActiveIntegration($this->organizationId()),
            'indexUrl' => route('whatsapp-business.index'),
            'signupUrl' => route('whatsapp-business.embedded-signup'),
            'embeddedEnabled' => $this->embeddedSignupConfig()['enabled'],
        ]);
    }

    /** Connect from ids copied out of Meta Business Suite → WhatsApp Manager. */
    public function storeManual(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'phone_number' => ['required', 'string', 'max:24'],
            'phone_number_id' => ['required', 'string', 'max:60', 'regex:/^\d+$/'],
            'waba_id' => ['required', 'string', 'max:60', 'regex:/^\d+$/'],
            'display_name' => ['nullable', 'string', 'max:120'],
            'access_token' => ['nullable', 'string', 'min:20', 'max:2000'],
        ], [
            'phone_number_id.regex' => 'The phone number id is a number (Meta Business Suite → WhatsApp Manager → Phone numbers).',
            'waba_id.regex' => 'The WhatsApp Business account id is a number (WhatsApp Manager → Account info).',
            'access_token.min' => 'That token looks too short — paste the full access token.',
        ]);

        $digits = preg_replace('/\D+/', '', $data['phone_number']) ?? '';
        if (strlen($digits) < 8) {
            return back()->withErrors(['phone_number' => 'Enter the number with its country code, e.g. +91 98765 43210.'])->withInput();
        }

        try {
            $account = $this->whatsapp->manuallyConnect(
                $request->user(),
                '+' . $digits,
                $data['phone_number_id'],
                $data['waba_id'],
                (string) ($data['display_name'] ?? ''),
                $data['access_token'] ?? null,
            );
        } catch (\Throwable $e) {
            return back()->withErrors(['access_token' => $e->getMessage()])->withInput();
        }

        $primary = $this->whatsapp->primaryAccount($this->organizationId());
        if (!$primary || empty($primary->settings['is_primary'] ?? null)) {
            $this->whatsapp->setPrimary($account);
        }

        $label = $this->label($account);

        return redirect()->route('whatsapp-business.index')->with(
            $account->status === 'connected' ? 'success' : 'warning',
            $account->status === 'connected'
                ? "WhatsApp number {$label} connected — registered for the Cloud API and subscribed to webhooks."
                : "WhatsApp number {$label} added, but Meta has not confirmed " . $this->missingSteps($account) . '. Check the ids and that the token has whatsapp_business_management, then press "Retry setup".'
        );
    }

    public function profile(WhatsappAccount $account): View
    {
        $this->authorizeAccount($account);

        $token = (string) $account->access_token;
        $profile = $token !== '' && $account->phone_number_id
            ? $this->whatsapp->businessProfile($token, (string) $account->phone_number_id)
            : null;

        return view('whatsapp.business.profile', [
            'account' => $account,
            'label' => $this->label($account),
            'profile' => $profile,
            'verticals' => array_keys(self::VERTICALS),
            'indexUrl' => route('whatsapp-business.index'),
        ]);
    }

    public function updateProfile(Request $request, WhatsappAccount $account): RedirectResponse
    {
        $this->authorizeAccount($account);
        abort_unless((string) $account->access_token !== '' && $account->phone_number_id, 404);

        $data = $request->validate([
            'address' => ['nullable', 'string', 'max:256'],
            'description' => ['nullable', 'string', 'max:512'],
            'email' => ['nullable', 'email', 'max:128'],
            'vertical' => ['nullable', 'string', Rule::in(array_keys(self::VERTICALS))],
            'websites' => ['nullable', 'array', 'max:2'],
            'websites.*' => ['nullable', 'url', 'max:256'],
        ], [
            'websites.*.url' => 'Website addresses must start with http:// or https://.',
            'vertical.in' => 'Pick one of Meta\'s business categories.',
        ]);

        $result = $this->whatsapp->updateBusinessProfile((string) $account->access_token, (string) $account->phone_number_id, [
            'address' => (string) ($data['address'] ?? ''),
            'description' => (string) ($data['description'] ?? ''),
            'email' => (string) ($data['email'] ?? ''),
            'vertical' => (string) ($data['vertical'] ?? ''),
            'websites' => array_values(array_map('strval', array_filter($data['websites'] ?? []))),
        ]);

        return back()->with(
            $result['success'] ? 'success' : 'error',
            $result['success']
                ? 'WhatsApp business profile updated — it shows in customers\' chats within a few minutes.'
                : 'Meta rejected the profile update: ' . $result['error']
        );
    }

    /* ===================================================================
     |  Helpers
     |===================================================================*/

    protected function authorizeAccount(WhatsappAccount $account): void
    {
        abort_unless($account->user && (int) $account->user->organization_id === $this->organizationId(), 404);
    }

    /**
     * @return array{enabled: bool, app_id: ?string, config_id: ?string, version: string}
     */
    protected function embeddedSignupConfig(): array
    {
        return $this->whatsapp->embeddedSignupConfig();
    }

    protected function label(WhatsappAccount $account): string
    {
        $digits = preg_replace('/\D+/', '', (string) $account->phone_number) ?? '';

        return strlen($digits) >= 8 ? '+' . $digits : ($account->display_name ?: 'WhatsApp number');
    }

    protected function missingSteps(WhatsappAccount $account): string
    {
        $settings = is_array($account->settings) ? $account->settings : [];
        $missing = [];
        if (empty($settings['cloud_api_registered'])) {
            $missing[] = 'phone registration (needed to send)';
        }
        if (empty($settings['webhook_subscribed'])) {
            $missing[] = 'the webhook subscription (needed to receive)';
        }

        return $missing ? implode(' and ', $missing) : 'the connection';
    }

    /**
     * @param  array{found: int, connected: string[], pending: string[], error: ?string, missing_scopes: string[]}  $summary
     * @return array<string, string>
     */
    protected function flashForSummary(array $summary): array
    {
        if ($summary['error']) {
            $expired = stripos($summary['error'], 'session') !== false || stripos($summary['error'], 'expired') !== false || str_contains($summary['error'], '(#190)');

            return ['error' => 'Could not read your WhatsApp Business numbers from Meta: ' . $summary['error']
                . ($expired ? ' The stored Facebook login has expired — reconnect your Facebook Page (Meta → Lead Capture) to refresh it.' : '')];
        }

        if ($summary['found'] === 0) {
            $missing = $summary['missing_scopes'];

            return [
                'warning' => $missing
                    ? 'Your Facebook login did not include the WhatsApp permissions (' . implode(', ', $missing) . '). Press "Reconnect Facebook with WhatsApp permissions" and finish the login, or use Embedded Signup below.'
                    : 'No WhatsApp Business number is linked to this Facebook account yet. Create one with Embedded Signup below, or link a number to your Page in Meta Business Suite and press "Find numbers" again.',
            ];
        }

        $parts = [];
        if ($summary['connected']) {
            $parts[] = 'connected ' . implode(', ', $summary['connected']);
        }
        if ($summary['pending']) {
            $parts[] = 'added ' . implode(', ', $summary['pending']) . ' (Meta has not confirmed registration/webhook yet — press "Retry setup" in a minute)';
        }

        return [$summary['pending'] === [] ? 'success' : 'warning' => 'WhatsApp numbers ' . implode('; ', $parts) . '.'];
    }
}
