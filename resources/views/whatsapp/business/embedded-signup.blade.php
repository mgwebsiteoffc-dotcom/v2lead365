<x-app-layout>
    <x-slot:title>Connect with Meta</x-slot:title>

    <div class="mx-auto max-w-3xl space-y-6">
        <x-integration-tabs group="whatsapp" />

        <div class="card p-6">
            <a href="{{ $indexUrl }}" class="mb-2 inline-flex items-center gap-1 text-xs font-semibold text-gray-500 hover:text-gray-800">← WhatsApp Business number</a>
            <h2 class="page-title">Connect with Meta</h2>
            <p class="mt-1 text-sm leading-6 text-gray-500">
                Meta's official Embedded Signup, one login for everything WhatsApp and ads need in Lead365: sign in to Facebook,
                pick or create a WhatsApp Business Account, add a phone number and verify it with an OTP. Lead365 registers the
                number for the Cloud API and subscribes to its webhooks (inbound chats become leads), then asks which Facebook
                Pages to use for lead-form sync and click-to-WhatsApp ads.
            </p>

            <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
                @foreach ($permissionGroups as $group)
                    <div class="rounded-xl border border-gray-200 bg-white p-3">
                        <p class="text-sm font-semibold text-gray-800">{{ $loop->index + 1 }}. {{ $group['title'] }}</p>
                        <p class="mt-1 text-xs leading-5 text-gray-500">{{ $group['detail'] }}</p>
                        <p class="mt-2 font-mono text-[11px] leading-4 text-gray-400">
                            @if ($group['all'] !== []){{ implode(', ', $group['all']) }}@endif
                            @if ($group['any'] !== []){{ $group['all'] !== [] ? ' · ' : '' }}{{ implode(' / ', $group['any']) }}@endif
                        </p>
                    </div>
                @endforeach
            </div>

            <div id="statusArea" class="hidden mt-5">
                <div id="statusLoading" class="flex items-center gap-3 rounded-xl border border-blue-100 bg-blue-50 p-4 text-sm text-blue-900">
                    <span class="h-4 w-4 animate-spin rounded-full border-2 border-blue-300 border-t-blue-700"></span>
                    <span>Setting up your WhatsApp number… this takes a few seconds.</span>
                </div>
                <div id="statusError" class="hidden rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    <p id="errorMessage"></p>
                    <button type="button" onclick="location.reload()" class="mt-2 rounded-lg border border-red-300 bg-white px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">Reload page</button>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <button type="button" id="fbLoginBtn" onclick="launchWhatsAppSignup()"
                        data-scopes="{{ implode(',', $scopes ?? []) }}"
                        class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700">
                    <x-icon name="facebook" class="mr-2 h-5 w-5" /> Continue with Facebook
                </button>
                <a href="{{ $indexUrl }}" class="text-sm font-semibold text-gray-500 hover:text-gray-800">Cancel</a>
            </div>

            <div class="mt-6 rounded-xl border border-gray-200 bg-gray-50 p-4 text-xs leading-5 text-gray-500">
                <p class="font-semibold text-gray-700">Before you start</p>
                <ul class="mt-1 list-disc pl-4">
                    <li>Use a phone number that is not already on the WhatsApp or WhatsApp Business apps (or delete it from them first).</li>
                    <li>You need a role on the Facebook Business Portfolio that will own the WhatsApp Business Account.</li>
                    <li>The Facebook account must manage at least one Page and an ad account to use lead sync and ads management.</li>
                    <li>Meta reviews new numbers and business profiles; sending limits start low and grow with quality.</li>
                </ul>
                <p class="mt-3 text-gray-400">
                    The permissions come from the Embedded Signup configuration of your Meta app (App Dashboard → WhatsApp → Configuration).
                    It must include the WhatsApp Business permissions, <span class="font-mono">pages_show_list</span>, <span class="font-mono">leads_retrieval</span>
                    and <span class="font-mono">pages_manage_ads</span> or <span class="font-mono">ads_management</span>.
                </p>
                <p class="mt-2 text-gray-400">
                    Facebook shows "URL blocked" until the Meta app (App Dashboard → Facebook Login for Business → Settings) lists this site:
                    <span class="font-mono">Valid OAuth Redirect URIs</span> = <span class="font-mono">https://{{ $metaHost }}/</span> and
                    <span class="font-mono">https://{{ $metaHost }}/meta/callback</span>;
                    <span class="font-mono">Allowed Domains for the JavaScript SDK</span> = <span class="font-mono">{{ $metaHost }}</span>;
                    Client OAuth login, Web OAuth login and Login with the JavaScript SDK switched on.
                </p>
            </div>
        </div>

        <form id="callbackForm" method="POST" action="{{ $callbackUrl }}" class="hidden">
            @csrf
            <input type="hidden" name="code" id="fbCode">
            <input type="hidden" name="waba_id" id="fbWabaId">
            <input type="hidden" name="phone_number_id" id="fbPhoneNumberId">
        </form>
    </div>

    @push('scripts')
<script>
    // Embedded Signup posts its session info (waba_id / phone_number_id) to the
    // parent window before the login callback fires — capture it first.
    let waSessionInfo = { waba_id: null, phone_number_id: null, business_id: null };
    let waCancelReason = null;

    // Meta's own words for a failed signup, with its error code and session id for support.
    function waMetaErrorText(d) {
        let text = d.error_message || 'Facebook reported a problem while setting up the WhatsApp account.';
        if (d.error_code) { text += ' (error ' + d.error_code + ')'; }
        if (d.session_id) { text += ' Session: ' + d.session_id + '.'; }
        return text;
    }

    window.addEventListener('message', function (event) {
        if (!event.origin.endsWith('facebook.com')) return;
        let data = event.data;
        if (typeof data === 'string') { try { data = JSON.parse(data); } catch (e) { return; } }
        if (!data || data.type !== 'WA_EMBEDDED_SIGNUP') return;

        // FINISH_WHATSAPP_BUSINESS_APP_ONBOARDING is the finish event for a number that moves from the WhatsApp Business app.
        if ((data.event === 'FINISH' || data.event === 'FINISH_WHATSAPP_BUSINESS_APP_ONBOARDING') && data.data) {
            waSessionInfo.waba_id = data.data.waba_id || waSessionInfo.waba_id;
            waSessionInfo.phone_number_id = data.data.phone_number_id || waSessionInfo.phone_number_id;
            waSessionInfo.business_id = data.data.business_id || waSessionInfo.business_id;
        } else if (data.event === 'CANCEL' && data.data) {
            waCancelReason = data.data.error_message || (data.data.current_step ? 'Stopped at step: ' + data.data.current_step : null);
        } else if (data.event === 'ERROR' && data.data) {
            waCancelReason = waMetaErrorText(data.data);
        }
    });

    window.fbAsyncInit = function () {
        FB.init({ appId: '{{ $appId }}', autoLogAppEvents: true, xfbml: true, version: '{{ $sdkVersion }}' });
        if (waSdkFailed) { waSdkFailed = false; document.getElementById('statusArea').classList.add('hidden'); }   // loaded late
    };

    function waShow(kind, message) {
        document.getElementById('statusArea').classList.remove('hidden');
        document.getElementById('statusLoading').classList.toggle('hidden', kind !== 'loading');
        document.getElementById('statusError').classList.toggle('hidden', kind !== 'error');
        if (kind === 'error') { document.getElementById('errorMessage').textContent = message; }
    }

    // The SDK is loaded from connect.facebook.net. Ad blockers, the browser's tracking protection or a
    // network filter can block it silently, so detect that up front instead of failing on the button click.
    let waSdkFailed = false;
    function waSdkBlocked() {
        if (waSdkFailed || typeof window.FB !== 'undefined') return;
        waSdkFailed = true;
        waShow('error', 'Facebook could not be loaded on this page. An ad blocker, the browser\'s tracking protection or your network is probably blocking connect.facebook.net — allow it for this site (or try another browser), then reload the page.');
    }
    (function (d, s, id) {
        if (d.getElementById(id)) return;
        const js = d.createElement(s); js.id = id;
        js.src = 'https://connect.facebook.net/en_US/sdk.js';
        js.async = true; js.defer = true;
        js.onerror = waSdkBlocked;
        const first = d.getElementsByTagName(s)[0];
        if (first) { first.parentNode.insertBefore(js, first); } else { d.head.appendChild(js); }
        setTimeout(waSdkBlocked, 8000);   // the SDK defines window.FB as soon as it runs
    }(document, 'script', 'facebook-jssdk'));

    function launchWhatsAppSignup() {
        const btn = document.getElementById('fbLoginBtn');
        if (typeof FB === 'undefined') { waSdkBlocked(); return; }

        btn.disabled = true;
        waSessionInfo = { waba_id: null, phone_number_id: null, business_id: null };
        waCancelReason = null;

        const loginOptions = {
            config_id: '{{ $configId }}',
            response_type: 'code',
            override_default_response_type: true,
            extras: { setup: {} }
        };
        // Permissions normally come from the Embedded Signup configuration;
        // META_EMBEDDED_SCOPES adds an explicit scope list when needed.
        const extraScopes = btn.dataset.scopes || '';
        if (extraScopes) { loginOptions.scope = extraScopes; }

        FB.login(function (response) {
            if (!response.authResponse) {
                btn.disabled = false;
                // Meta returns the login code only when the customer clicks Finish on the last screen.
                const noCode = waSessionInfo.waba_id
                    ? 'Facebook finished the WhatsApp setup but returned no login code, because the window was closed before Finish. Press Continue with Facebook again and click Finish on the last screen.'
                    : 'Facebook login was cancelled. Please try again.';
                waShow('error', waCancelReason || noCode);
                return;
            }

            const code = response.authResponse.code || response.authResponse.accessToken || '';
            waShow('loading');

            // Give the WA_EMBEDDED_SIGNUP FINISH message a moment to arrive.
            setTimeout(function () {
                document.getElementById('fbCode').value = code;
                document.getElementById('fbWabaId').value = waSessionInfo.waba_id || '';
                document.getElementById('fbPhoneNumberId').value = waSessionInfo.phone_number_id || '';
                document.getElementById('callbackForm').submit();
            }, 1500);
        }, loginOptions);
    }
</script>
    @endpush
</x-app-layout>
