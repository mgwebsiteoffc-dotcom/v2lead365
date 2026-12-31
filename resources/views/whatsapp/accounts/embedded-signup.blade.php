@extends('layouts.app')
@section('title', 'Connect WhatsApp')
@section('page-title', 'Connect WhatsApp Number')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">

    {{-- Main Card --}}
    <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
        <div class="bg-gradient-to-r from-emerald-600 to-teal-600 p-6 text-white">
            <div class="flex items-center gap-4">
                <div class="h-14 w-14 rounded-xl bg-white/20 flex items-center justify-center">
                    <i class="fab fa-whatsapp text-3xl"></i>
                </div>
                <div>
                    <h2 class="page-title">Connect WhatsApp Business</h2>
                    <p class="text-emerald-100 text-sm">One-click setup using your Facebook Business account</p>
                </div>
            </div>
        </div>

        <div class="p-8">
            {{-- Status Messages --}}
            <div id="statusArea" class="hidden mb-6">
                <div id="statusLoading" class="hidden bg-blue-50 border border-blue-200 rounded-lg p-4 text-blue-700">
                    <div class="flex items-center gap-3">
                        <i class="fas fa-spinner fa-spin text-xl"></i>
                        <div>
                            <p class="font-semibold" id="statusTitle">Connecting...</p>
                            <p class="text-sm" id="statusMessage">Please wait while we set up your WhatsApp account.</p>
                        </div>
                    </div>
                </div>
                <div id="statusError" class="hidden bg-red-50 border border-red-200 rounded-lg p-4 text-red-700">
                    <div class="flex items-center gap-3">
                        <i class="fas fa-exclamation-circle text-xl"></i>
                        <p id="errorMessage"></p>
                        <button type="button" onclick="location.reload()" class="mt-2 rounded-lg border border-red-300 bg-white px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">Reload page</button>
                    </div>
                </div>
            </div>

            <div class="text-center mb-8">
                <p class="text-gray-600 mb-6">Click the button below to sign in with Facebook and connect your WhatsApp Business number automatically.</p>

                <button onclick="launchWhatsAppSignup()" id="fbLoginBtn"
                        class="inline-flex items-center gap-3 px-8 py-4 bg-[#1877F2] text-white rounded-xl font-bold text-lg hover:bg-[#166FE5] transition-all shadow-lg hover:shadow-xl disabled:opacity-50 disabled:cursor-not-allowed">
                    <i class="fab fa-facebook text-2xl"></i>
                    Continue with Facebook
                </button>

                <p class="text-xs text-gray-400 mt-4">Secure login via Facebook. We never store your Facebook password.</p>
            </div>

            {{-- Debug Info (hidden, shown on error) --}}
            <div id="debugInfo" class="hidden bg-gray-50 rounded-lg p-4 mt-4">
                <p class="text-xs font-mono text-gray-500 mb-2">Debug Info:</p>
                <pre id="debugContent" class="text-xs font-mono text-gray-600 whitespace-pre-wrap overflow-x-auto"></pre>
            </div>

            {{-- Steps --}}
            <div class="bg-gray-50 rounded-xl p-6">
                <h3 class="text-sm font-bold text-gray-700 mb-4">What happens when you click:</h3>
                <div class="space-y-3">
                    <div class="flex items-start gap-3">
                        <div class="h-6 w-6 rounded-full bg-blue-100 flex items-center justify-center text-xs font-bold text-blue-600 flex-shrink-0 mt-0.5">1</div>
                        <div>
                            <p class="text-sm font-medium text-gray-800">Facebook Login</p>
                            <p class="text-xs text-gray-500">Sign in with your Facebook account</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="h-6 w-6 rounded-full bg-blue-100 flex items-center justify-center text-xs font-bold text-blue-600 flex-shrink-0 mt-0.5">2</div>
                        <div>
                            <p class="text-sm font-medium text-gray-800">Select or Create Business</p>
                            <p class="text-xs text-gray-500">Choose your Meta Business account or create a new one</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="h-6 w-6 rounded-full bg-blue-100 flex items-center justify-center text-xs font-bold text-blue-600 flex-shrink-0 mt-0.5">3</div>
                        <div>
                            <p class="text-sm font-medium text-gray-800">Create WhatsApp Business Account</p>
                            <p class="text-xs text-gray-500">A WABA will be created under your business</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="h-6 w-6 rounded-full bg-green-100 flex items-center justify-center text-xs font-bold text-green-600 flex-shrink-0 mt-0.5">4</div>
                        <div>
                            <p class="text-sm font-medium text-gray-800">Add & Verify Phone Number</p>
                            <p class="text-xs text-gray-500">Enter your business phone and verify via SMS/Call OTP</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="h-6 w-6 rounded-full bg-green-100 flex items-center justify-center text-xs font-bold text-green-600 flex-shrink-0 mt-0.5">5</div>
                        <div>
                            <p class="text-sm font-medium text-gray-800">Auto Connected!</p>
                            <p class="text-xs text-gray-500">Number automatically connected to Whatify. Start messaging!</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @php
        $videoEmbedUrl = null;
        if ($setupVideoUrl) {
            if (preg_match('/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|shorts\/))([A-Za-z0-9_-]{6,})/', $setupVideoUrl, $m)) {
                $videoEmbedUrl = 'https://www.youtube.com/embed/' . $m[1];
            } else {
                $videoEmbedUrl = $setupVideoUrl;
            }
        }
    @endphp

    {{-- Video walkthrough --}}
    @if($videoEmbedUrl)
        <div class="bg-white rounded-xl shadow p-6" x-data="{ showVideo: false }">
            <div class="flex items-center justify-between gap-4 flex-wrap">
                <div>
                    <h3 class="text-sm font-bold text-gray-700">New to this? Watch how it's done</h3>
                    <p class="text-xs text-gray-500 mt-1">A short walkthrough of connecting your WhatsApp Business number.</p>
                </div>
                <button type="button" @click="showVideo = !showVideo"
                        class="flex-shrink-0 inline-flex items-center gap-2 px-4 py-2 bg-red-600 text-white rounded-lg text-sm font-semibold hover:bg-red-700">
                    <i class="fab fa-youtube text-lg"></i>
                    <span x-text="showVideo ? 'Hide Video' : 'Watch Video'"></span>
                </button>
            </div>
            <div x-show="showVideo" x-cloak class="mt-4 aspect-video rounded-lg overflow-hidden">
                <iframe class="w-full h-full" src="{{ $videoEmbedUrl }}" title="How to connect WhatsApp"
                        frameborder="0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen></iframe>
            </div>
        </div>
    @endif

    {{-- OR --}}
    <div class="flex items-center gap-4">
        <div class="flex-1 border-t border-gray-300"></div>
        <span class="text-sm text-gray-400 font-medium">OR SETUP MANUALLY</span>
        <div class="flex-1 border-t border-gray-300"></div>
    </div>

    {{-- Manual --}}
    <div class="bg-white rounded-xl shadow p-6">
        <h3 class="text-base font-semibold mb-2 text-gray-800">Manual Setup</h3>
        <p class="text-sm text-gray-500 mb-4">Already have WhatsApp Business API credentials?</p>
        <a href="{{ route('whatsapp.accounts.manual') }}" class="inline-flex items-center px-6 py-2 border-2 border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">
            <i class="fas fa-keyboard mr-2"></i> Enter Credentials Manually
        </a>
    </div>

    {{-- Hidden form for submission --}}
    <form id="callbackForm" method="POST" action="{{ route('whatsapp.accounts.embeddedSignupCallback') }}" class="hidden">
        @csrf
        <input type="hidden" name="code" id="fbCode">
        <input type="hidden" name="waba_id" id="fbWabaId">
        <input type="hidden" name="phone_number_id" id="fbPhoneNumberId">
    </form>
</div>

@push('scripts')
<script>
    // Store session info from embedded signup
    let sessionInfo = {
        waba_id: null,
        phone_number_id: null,
        business_id: null,
    };
    let sessionCancelReason = null;

    // Meta's own words for a failed signup, with its error code and session id for support.
    function waMetaErrorText(d) {
        let text = d.error_message || 'Facebook reported a problem while setting up the WhatsApp account.';
        if (d.error_code) { text += ' (error ' + d.error_code + ')'; }
        if (d.session_id) { text += ' Session: ' + d.session_id + '.'; }
        return text;
    }

    // Listen for embedded signup session info BEFORE FB SDK loads
    window.addEventListener('message', function(event) {
        if (!event.origin.endsWith('facebook.com')) return;

        try {
            let data = event.data;

            // Parse if string
            if (typeof data === 'string') {
                try { data = JSON.parse(data); } catch(e) { return; }
            }

            console.log('Facebook message event:', data);

            if (data.type !== 'WA_EMBEDDED_SIGNUP') return;

            if ((data.event === 'FINISH' || data.event === 'FINISH_WHATSAPP_BUSINESS_APP_ONBOARDING') && data.data) {
                sessionInfo.waba_id = data.data.waba_id || sessionInfo.waba_id;
                sessionInfo.phone_number_id = data.data.phone_number_id || sessionInfo.phone_number_id;
                sessionInfo.business_id = data.data.business_id || sessionInfo.business_id;
                console.log('Session info captured:', sessionInfo);

                document.getElementById('debugContent').textContent =
                    'WABA ID: ' + sessionInfo.waba_id + '\n' +
                    'Phone Number ID: ' + sessionInfo.phone_number_id + '\n' +
                    'Business ID: ' + (sessionInfo.business_id || 'n/a');
            } else if (data.event === 'CANCEL' && data.data) {
                sessionCancelReason = data.data.error_message
                    || (data.data.current_step ? 'Stopped at step: ' + data.data.current_step : null);
                console.log('Signup cancelled:', data.data);
            } else if (data.event === 'ERROR' && data.data) {
                sessionCancelReason = waMetaErrorText(data.data);
            }
        } catch (e) {
            console.log('Message parse error:', e);
        }
    });

    // FB SDK Init
    window.fbAsyncInit = function() {
        FB.init({
            appId: '{{ $appId }}',
            autoLogAppEvents: true,
            xfbml: true,
            version: '{{ $sdkVersion }}'
        });
        if (sdkBlocked) { sdkBlocked = false; document.getElementById('statusArea').classList.add('hidden'); }   // loaded late
    };

    // Ad blockers, tracking protection or a network filter can block the SDK silently — detect it up front.
    let sdkBlocked = false;
    function sdkBlockedNotice() {
        if (sdkBlocked || typeof window.FB !== 'undefined') return;
        sdkBlocked = true;
        showStatus('error', '', 'Facebook could not be loaded on this page. An ad blocker, the browser\'s tracking protection or your network is probably blocking connect.facebook.net — allow it for this site (or try another browser), then reload the page.');
    }
    (function(d, s, id) {
        if (d.getElementById(id)) return;
        var js = d.createElement(s);
        js.id = id;
        js.src = "https://connect.facebook.net/en_US/sdk.js";
        js.async = true;
        js.defer = true;
        js.onerror = sdkBlockedNotice;
        var fjs = d.getElementsByTagName(s)[0];
        if (fjs) { fjs.parentNode.insertBefore(js, fjs); } else { d.head.appendChild(js); }
        setTimeout(sdkBlockedNotice, 8000);   // the SDK defines window.FB as soon as it runs
    }(document, 'script', 'facebook-jssdk'));

    function showStatus(type, title, message) {
        document.getElementById('statusArea').classList.remove('hidden');
        document.getElementById('statusLoading').classList.add('hidden');
        document.getElementById('statusError').classList.add('hidden');

        if (type === 'loading') {
            document.getElementById('statusLoading').classList.remove('hidden');
            document.getElementById('statusTitle').textContent = title;
            document.getElementById('statusMessage').textContent = message;
        } else if (type === 'error') {
            document.getElementById('statusError').classList.remove('hidden');
            document.getElementById('errorMessage').textContent = message;
            document.getElementById('debugInfo').classList.remove('hidden');
        }
    }

    function launchWhatsAppSignup() {
        const btn = document.getElementById('fbLoginBtn');

        if (typeof FB === 'undefined') {
            sdkBlockedNotice();
            return;
        }

        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Opening Facebook...';
        btn.disabled = true;

        // Reset session info
        sessionInfo = { waba_id: null, phone_number_id: null, business_id: null };
        sessionCancelReason = null;

        FB.login(function(response) {
            console.log('FB.login response:', response);

            if (response.authResponse) {
                const code = response.authResponse.code;
                const accessToken = response.authResponse.accessToken;

                showStatus('loading', 'Setting up your WhatsApp...', 'Connecting your account. This may take a few seconds.');

                // Wait a moment for session info message event
                setTimeout(function() {
                    console.log('Submitting with session info:', sessionInfo);
                    console.log('Code:', code ? code.substring(0, 20) + '...' : 'null');
                    console.log('Access Token:', accessToken ? accessToken.substring(0, 20) + '...' : 'null');

                    // Set form values
                    document.getElementById('fbCode').value = code || accessToken || '';
                    document.getElementById('fbWabaId').value = sessionInfo.waba_id || '';
                    document.getElementById('fbPhoneNumberId').value = sessionInfo.phone_number_id || '';

                    // Debug
                    document.getElementById('debugContent').textContent =
                        'Code: ' + (code ? 'Present' : 'Missing') + '\n' +
                        'Access Token: ' + (accessToken ? 'Present' : 'Missing') + '\n' +
                        'WABA ID: ' + (sessionInfo.waba_id || 'Not captured') + '\n' +
                        'Phone Number ID: ' + (sessionInfo.phone_number_id || 'Not captured') + '\n' +
                        'Business ID: ' + (sessionInfo.business_id || 'Not captured');

                    // Submit form
                    document.getElementById('callbackForm').submit();

                }, 1500);  // Wait 1.5s for session info

            } else {
                console.log('FB login cancelled or failed', response);
                btn.innerHTML = '<i class="fab fa-facebook text-2xl mr-2"></i> Continue with Facebook';
                btn.disabled = false;
                const noCode = sessionInfo.waba_id
                    ? 'Facebook finished the WhatsApp setup but returned no login code, because the window was closed before Finish. Press Continue with Facebook again and click Finish on the last screen.'
                    : 'Facebook login was cancelled. Please try again.';
                showStatus('error', '', sessionCancelReason || noCode);
            }
        }, {
            config_id: '{{ $configId }}',
            response_type: 'code',
            override_default_response_type: true,
            extras: {
                setup: {},
            }
        });
    }
</script>
@endpush
@endsection