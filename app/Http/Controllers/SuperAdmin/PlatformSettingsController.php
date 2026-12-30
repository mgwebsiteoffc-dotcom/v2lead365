<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\AiProviderService;
use App\Services\GeminiService;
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
            'api_version' => (string) config('leadflow.meta.api_version', 'v27.0'),
            'verify_token' => (string) config('leadflow.meta.verify_token', ''),
            'embedded_config_id' => (string) config('leadflow.meta.embedded_config_id', ''),
            'login_config_id' => (string) config('leadflow.meta.login_config_id', ''),
            'whatsapp_scopes' => implode(', ', (array) config('leadflow.meta.whatsapp_scopes', [])),
            'ads_scopes' => implode(', ', (array) config('leadflow.meta.ads_scopes', [])),
            'embedded_scopes' => implode(', ', (array) config('leadflow.meta.embedded_scopes', [])),
        ];

        $aiProvider = app(\App\Services\AiProviderService::class);
        $ai = [
            'gemini_key_set' => filled(config('whatify.gemini.api_key')),
            // A retired name still in .env is shown as the current default so the next save fixes it.
            'gemini_generation_model' => $this->currentGenerationModel(),
            'gemini_embedding_model' => $this->currentEmbeddingModel(),
            'openrouter_key_set' => filled(config('whatify.openrouter.api_key')),
            'openrouter_model' => (string) config('whatify.openrouter.default_model', 'openai/gpt-4o-mini'),
            'openai_key_set' => filled(config('whatify.openai.api_key')),
            'openai_model' => (string) config('whatify.openai.chat_model', 'gpt-4o-mini'),
            'openai_transcription_model' => (string) config('whatify.openai.transcription_model', 'whisper-1'),
            'chat_provider' => (string) (config('whatify.ai.chat_provider', 'gemini') ?: 'gemini'),
            'transcription_provider' => (string) (config('whatify.ai.transcription_provider', 'auto') ?: 'auto'),
            'support_url' => (string) config('whatify.ai.support_url', ''),
            'availability' => $aiProvider->availability(),
        ];

        return view('super-admin.platform-settings.index', [
            'settings' => $settings,
            'ai' => $ai,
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
            'api_version.regex' => 'Use the Graph API version format, e.g. v27.0.',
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
        $version = (string) config('leadflow.meta.api_version', 'v27.0');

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

    /** Save the platform AI provider keys (Gemini / OpenRouter / ChatGPT). */
    public function updateAi(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'gemini_api_key' => ['nullable', 'string', 'max:300'],
            'gemini_generation_model' => ['nullable', 'string', 'max:80', 'regex:/^[a-zA-Z0-9._:\-]+$/'],
            'gemini_embedding_model' => ['nullable', 'string', 'max:80', 'regex:/^[a-zA-Z0-9._:\-]+$/'],
            'openrouter_api_key' => ['nullable', 'string', 'max:300'],
            // OpenRouter models look like "openai/gpt-4o-mini" — the "/" must be escaped inside the /…/ pattern.
            'openrouter_model' => ['nullable', 'string', 'max:120', 'regex:/^[a-zA-Z0-9._:\/\-]+$/'],
            'openai_api_key' => ['nullable', 'string', 'max:300'],
            'openai_model' => ['nullable', 'string', 'max:80', 'regex:/^[a-zA-Z0-9._:\-]+$/'],
            'openai_transcription_model' => ['nullable', 'string', 'max:80', 'regex:/^[a-zA-Z0-9._:\-]+$/'],
            'chat_provider' => ['required', 'in:gemini,openrouter,openai'],
            'transcription_provider' => ['required', 'in:auto,gemini,openai'],
            'support_url' => ['nullable', 'url', 'max:300'],
        ], [
            'support_url.url' => 'Enter a full link, e.g. https://lead365.in/pricing',
        ]);

        if (!is_writable(app()->environmentFilePath())) {
            return back()->with('error', 'The .env file is not writable by the web server, so the AI keys could not be saved.');
        }

        // A secret is only replaced when a new one is typed in (never by the mask or a blank field).
        $env = [];

        foreach ([
            'GEMINI_API_KEY' => $data['gemini_api_key'] ?? '',
            'OPENROUTER_API_KEY' => $data['openrouter_api_key'] ?? '',
            'OPENAI_API_KEY' => $data['openai_api_key'] ?? '',
        ] as $envKey => $value) {
            $value = trim((string) $value);

            if ($value !== '' && $value !== self::MASK) {
                $env[$envKey] = $value;
            }
        }

        $env['GEMINI_GENERATION_MODEL'] = filled($data['gemini_generation_model'] ?? '') ? (string) $data['gemini_generation_model'] : GeminiService::LATEST_GENERATION_MODEL;
        $env['GEMINI_EMBEDDING_MODEL'] = filled($data['gemini_embedding_model'] ?? '') ? (string) $data['gemini_embedding_model'] : GeminiService::LATEST_EMBEDDING_MODEL;
        $env['OPENROUTER_DEFAULT_MODEL'] = filled($data['openrouter_model'] ?? '') ? (string) $data['openrouter_model'] : 'openai/gpt-4o-mini';
        $env['OPENAI_CHAT_MODEL'] = filled($data['openai_model'] ?? '') ? (string) $data['openai_model'] : 'gpt-4o-mini';
        $env['OPENAI_TRANSCRIPTION_MODEL'] = filled($data['openai_transcription_model'] ?? '') ? (string) $data['openai_transcription_model'] : 'whisper-1';
        $env['AI_CHAT_PROVIDER'] = (string) $data['chat_provider'];
        $env['AI_TRANSCRIPTION_PROVIDER'] = (string) $data['transcription_provider'];
        $env['AI_SUPPORT_URL'] = (string) ($data['support_url'] ?? '');

        $this->updateEnv($env);
        Artisan::call('config:clear');

        return back()->with('success', app(AiProviderService::class)->isConfigured()
            ? 'AI providers saved. AI features are now available to every organisation.'
            : 'AI providers saved, but no provider key is set yet — organisations will see the "purchase a subscription or contact Lead365" notice.');
    }

    /** Live check of one provider key (the values already saved in .env). */
    public function testAi(Request $request): RedirectResponse
    {
        $provider = (string) $request->validate(['provider' => ['required', 'in:gemini,openrouter,openai']])['provider'];

        try {
            [$status, $message] = match ($provider) {
                'openrouter' => $this->probeOpenRouter(),
                'openai' => $this->probeOpenAi(),
                default => $this->probeGemini(),
            };
        } catch (Throwable $e) {
            Log::error('Platform settings: AI provider test failed', ['provider' => $provider, 'exception' => $e->getMessage()]);

            return back()->with('error', 'Could not reach ' . ucfirst($provider) . ': ' . $e->getMessage());
        }

        return back()->with($status, $message);
    }

    /** Generation model shown/saved: a retired name from .env is replaced by the current default. */
    private function currentGenerationModel(): string
    {
        $model = (string) config('whatify.gemini.generation_model', '');

        return in_array($model, ['gemini-2.0-flash', 'gemini-2.5-flash', 'gemini-1.5-flash', 'gemini-1.5-flash-8b', 'gemini-2.0-flash-lite', 'gemini-2.5-flash-lite', ''], true)
            ? GeminiService::LATEST_GENERATION_MODEL
            : $model;
    }

    private function currentEmbeddingModel(): string
    {
        $model = (string) config('whatify.gemini.embedding_model', '');

        return in_array($model, ['text-embedding-004', 'text-embedding-003', 'embedding-001', ''], true)
            ? GeminiService::LATEST_EMBEDDING_MODEL
            : $model;
    }

    /** @return array{0: string, 1: string} */
    private function probeGemini(): array
    {
        $key = (string) config('whatify.gemini.api_key', '');

        if ($key === '') {
            return ['error', 'Save the Gemini API key first, then test it.'];
        }

        $model = $this->currentGenerationModel();
        $baseUrl = rtrim((string) config('whatify.gemini.api_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $response = Http::timeout(20)->withHeaders(['x-goog-api-key' => $key])
            ->post($baseUrl . '/models/' . $model . ':generateContent', [
                'contents' => [['parts' => [['text' => 'Reply with the single word OK.']]]],
            ]);

        // Still rejected as retired (name in .env not saved yet) → test the current model instead.
        if ($response->status() === 404 && ($retry = GeminiService::retiredModelRetryUrl($baseUrl . '/models/' . $model . ':generateContent', 404, (string) ($response->json('error.message') ?? '')))) {
            $model = GeminiService::LATEST_GENERATION_MODEL;
            $response = Http::timeout(20)->withHeaders(['x-goog-api-key' => $key])->post($retry, [
                'contents' => [['parts' => [['text' => 'Reply with the single word OK.']]]],
            ]);
        }

        if (! $response->successful()) {
            return ['error', 'Gemini rejected the key: ' . $this->aiError($response)];
        }

        return ['success', 'Gemini is working — model ' . $model . ' answered the test message.'];
    }

    /** @return array{0: string, 1: string} */
    private function probeOpenRouter(): array
    {
        $key = (string) config('whatify.openrouter.api_key', '');

        if ($key === '') {
            return ['error', 'Save the OpenRouter API key first, then test it.'];
        }

        $model = (string) (config('whatify.openrouter.default_model') ?: 'openai/gpt-4o-mini');
        $response = Http::timeout(20)->withToken($key)
            ->withHeaders(['HTTP-Referer' => url('/'), 'X-Title' => 'Lead365'])
            ->post(rtrim((string) config('whatify.openrouter.api_url', 'https://openrouter.ai/api/v1'), '/') . '/chat/completions', [
                'model' => $model,
                'messages' => [['role' => 'user', 'content' => 'Reply with the single word OK.']],
                'max_tokens' => 5,
            ]);

        if (! $response->successful()) {
            return ['error', 'OpenRouter returned an error: ' . $this->aiError($response)];
        }

        return ['success', 'OpenRouter is working — model ' . $model . ' answered the test message.'];
    }

    /** @return array{0: string, 1: string} */
    private function probeOpenAi(): array
    {
        $key = (string) config('whatify.openai.api_key', '');

        if ($key === '') {
            return ['error', 'Save the OpenAI (ChatGPT) API key first, then test it.'];
        }

        $model = (string) (config('whatify.openai.chat_model') ?: 'gpt-4o-mini');
        $response = Http::timeout(20)->withToken($key)
            ->post(rtrim((string) config('whatify.openai.api_url', 'https://api.openai.com/v1'), '/') . '/chat/completions', [
                'model' => $model,
                'messages' => [['role' => 'user', 'content' => 'Reply with the single word OK.']],
                'max_tokens' => 5,
            ]);

        if (! $response->successful()) {
            return ['error', 'OpenAI returned an error: ' . $this->aiError($response)];
        }

        return ['success', 'ChatGPT (OpenAI) is working — model ' . $model . ' answered the test message.'];
    }

    private function aiError(Response $response): string
    {
        $body = $response->json();

        $detail = $body['error']['message'] ?? $body['error'] ?? $body['message'] ?? null;

        if (is_array($detail)) {
            $detail = $detail['message'] ?? json_encode($detail);
        }

        return (string) ($detail ?: ('HTTP ' . $response->status()));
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
                // callback: the new line is used verbatim (preg_replace would read $1 / \1 inside a key as a backreference)
                $content = preg_replace_callback("/^{$key}=.*$/m", fn () => $line, $content);
            } else {
                $content = rtrim($content, "\n") . "\n{$line}\n";
            }
        }

        file_put_contents($envFile, $content);
    }
}
