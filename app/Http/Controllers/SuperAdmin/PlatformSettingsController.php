<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\WhatsappBusinessService;
use Illuminate\Http\Client\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

/**
 * Super Admin → Platform settings: the single Meta app every organisation
 * uses for "Connect with Meta" (WhatsApp Business number, Facebook Pages /
 * lead sync and ads management). Values are written to the .env file so they
 * survive without a database settings table; the organisation-facing pages
 * only read them through config().
 */
class PlatformSettingsController extends Controller
{
    /** Fields that hold a secret and are shown masked. */
    private const MASK = '••••••••';

    public function index(): View
    {
        $settings = [
            'app_id' => (string) config('leadflow.meta.app_id', ''),
            'app_secret_set' => filled(config('leadflow.meta.app_secret')),
            'api_url' => (string) config('whatify.whatsapp.api_url', 'https://graph.facebook.com'),
            'api_version' => (string) config('leadflow.meta.api_version', 'v21.0'),
            'verify_token' => (string) config('leadflow.meta.verify_token', ''),
            'embedded_config_id' => (string) config('leadflow.meta.embedded_config_id', ''),
            'login_config_id' => (string) config('leadflow.meta.login_config_id', ''),
            'whatsapp_scopes' => implode(', ', (array) config('leadflow.meta.whatsapp_scopes', [])),
            'ads_scopes' => implode(', ', (array) config('leadflow.meta.ads_scopes', [])),
            'embedded_scopes' => implode(', ', (array) config('leadflow.meta.embedded_scopes', [])),
        ];

        return view('super-admin.platform-settings.index', [
            'settings' => $settings,
            'embedded' => app(WhatsappBusinessService::class)->embeddedSignupConfig(),
            'webhookUrl' => url('/api/webhook/whatsapp'),
            'metaWebhookUrl' => url('/webhook/meta'),
            'envWritable' => is_writable(app()->environmentFilePath()),
            'mask' => self::MASK,
        ]);
    }

    public function updateMeta(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'app_id' => ['nullable', 'string', 'max:40', 'regex:/^\d+$/'],
            'app_secret' => ['nullable', 'string', 'max:200'],
            'api_url' => ['required', 'url', 'max:200'],
            'api_version' => ['required', 'string', 'max:10', 'regex:/^v\d+\.\d+$/'],
            'verify_token' => ['nullable', 'string', 'max:200'],
            'embedded_config_id' => ['nullable', 'string', 'max:40', 'regex:/^\d+$/'],
            'login_config_id' => ['nullable', 'string', 'max:40', 'regex:/^\d+$/'],
            'whatsapp_scopes' => ['nullable', 'string', 'max:500', 'regex:/^[a-z0-9_,\s]*$/'],
            'ads_scopes' => ['nullable', 'string', 'max:500', 'regex:/^[a-z0-9_,\s]*$/'],
            'embedded_scopes' => ['nullable', 'string', 'max:500', 'regex:/^[a-z0-9_,\s]*$/'],
        ], [
            'app_id.regex' => 'The App ID is a number (Meta App Dashboard → App settings → Basic).',
            'embedded_config_id.regex' => 'The Embedded Signup configuration id is a number (App Dashboard → WhatsApp → Configuration).',
            'login_config_id.regex' => 'The login configuration id is a number (App Dashboard → Facebook Login for Business → Settings).',
            'api_version.regex' => 'Use the Graph API version format, e.g. v21.0.',
            'whatsapp_scopes.regex' => 'Permissions only: letters, numbers, commas and spaces.',
            'ads_scopes.regex' => 'Permissions only: letters, numbers, commas and spaces.',
            'embedded_scopes.regex' => 'Permissions only: letters, numbers, commas and spaces.',
        ]);

        if (!is_writable(app()->environmentFilePath())) {
            return back()->with('error', 'The .env file is not writable by the web server, so the settings could not be saved.');
        }

        $env = [
            'META_API_VERSION' => $data['api_version'],
            'WHATSAPP_API_URL' => rtrim($data['api_url'], '/'),
            'WHATSAPP_API_VERSION' => $data['api_version'],
            'META_VERIFY_TOKEN' => (string) $data['verify_token'],
            'WHATSAPP_VERIFY_TOKEN' => (string) $data['verify_token'],
            'META_WHATSAPP_SCOPES' => $this->scopeList($data['whatsapp_scopes'] ?? ''),
            'META_ADS_SCOPES' => $this->scopeList($data['ads_scopes'] ?? ''),
            'META_EMBEDDED_SCOPES' => $this->scopeList($data['embedded_scopes'] ?? ''),
        ];

        // A cleared field is submitted as null — write it as empty so it really clears.
        if (array_key_exists('app_id', $data)) {
            $env['META_APP_ID'] = (string) ($data['app_id'] ?? '');
            $env['WHATSAPP_APP_ID'] = (string) ($data['app_id'] ?? '');
        }
        if (array_key_exists('embedded_config_id', $data)) {
            $env['META_EMBEDDED_CONFIG_ID'] = (string) ($data['embedded_config_id'] ?? '');
            $env['WHATSAPP_CONFIG_ID'] = (string) ($data['embedded_config_id'] ?? '');
        }
        if (array_key_exists('login_config_id', $data)) {
            $env['META_LOGIN_CONFIG_ID'] = (string) ($data['login_config_id'] ?? '');
        }

        // A secret is only replaced when a new one is typed in (never by the mask).
        $secret = trim((string) ($data['app_secret'] ?? ''));
        if ($secret !== '' && $secret !== self::MASK) {
            $env['META_APP_SECRET'] = $secret;
            $env['WHATSAPP_APP_SECRET'] = $secret;
        }

        $this->updateEnv($env);
        Artisan::call('config:clear');

        return back()->with('success', 'Meta app settings saved. Organisations can now use "Connect with Meta" with these credentials.');
    }

    /** App id + secret check against Meta: fetches an app token and reads the app name. */
    public function testMeta(): RedirectResponse
    {
        $appId = (string) config('leadflow.meta.app_id', '');
        $secret = (string) config('leadflow.meta.app_secret', '');

        if ($appId === '' || $secret === '') {
            return back()->with('error', 'Save the App ID and App Secret first, then test the connection.');
        }

        $baseUrl = rtrim((string) config('whatify.whatsapp.api_url', 'https://graph.facebook.com'), '/');
        $version = (string) config('leadflow.meta.api_version', 'v21.0');

        try {
            $token = Http::timeout(15)->get($baseUrl . '/oauth/access_token', [
                'client_id' => $appId,
                'client_secret' => $secret,
                'grant_type' => 'client_credentials',
            ]);

            $appToken = $token->json('access_token');

            if (!$token->successful() || !$appToken) {
                return back()->with('error', 'Meta rejected the App ID / App Secret: ' . $this->metaError($token));
            }

            $app = Http::timeout(15)->get($baseUrl . '/' . $version . '/' . $appId, [
                'access_token' => $appToken,
                'fields' => 'id,name,link',
            ]);

            if (!$app->successful()) {
                return back()->with('error', 'App token obtained, but the app could not be read: ' . $this->metaError($app));
            }

            $name = (string) ($app->json('name') ?: 'Unnamed app');

            return back()->with('success', "Connected to Meta app \"{$name}\" ({$appId}). WhatsApp, lead sync and ads management can use this app.");
        } catch (Throwable $e) {
            Log::error('Platform settings: Meta app test failed', ['exception' => $e->getMessage()]);

            return back()->with('error', 'Could not reach Meta: ' . $e->getMessage());
        }
    }

    /** "a, b ,c" → "a,b,c" (what the config explodes). */
    private function scopeList(string $value): string
    {
        return implode(',', array_values(array_filter(array_map('trim', explode(',', $value)))));
    }

    private function metaError(Response $response): string
    {
        $body = $response->json();

        return (string) ($body['error']['message'] ?? $body['error_message'] ?? $body['message'] ?? ('HTTP ' . $response->status()));
    }

    /**
     * Write KEY=value lines into .env, replacing existing keys in place.
     * Empty values are written as KEY= so a cleared field really clears.
     */
    private function updateEnv(array $data): void
    {
        $envFile = app()->environmentFilePath();
        $content = file_get_contents($envFile);

        foreach ($data as $key => $value) {
            $value = (string) $value;

            if ($value === '') {
                $line = "{$key}=";
            } elseif (preg_match('/[\s#"$\'\\\\]/', $value)) {
                $line = "{$key}=\"" . str_replace('"', '\\"', $value) . '"';
            } else {
                $line = "{$key}={$value}";
            }

            if (preg_match("/^{$key}=.*$/m", $content)) {
                $content = preg_replace("/^{$key}=.*$/m", $line, $content);
            } else {
                $content = rtrim($content, "\n") . "\n{$line}\n";
            }
        }

        file_put_contents($envFile, $content);
    }
}
