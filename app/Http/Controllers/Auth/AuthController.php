<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\LoginWithPasswordRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Models\User;
use App\Services\CaptchaService;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    // Number of "clean" requests allowed against a given signal before a
    // captcha is demanded. Kept low for phone/session (tight, per-identity
    // signals) and higher for IP (shared by whole offices/NATs).
    private const CAPTCHA_FREE_ATTEMPTS_SESSION = 2;
    private const CAPTCHA_FREE_ATTEMPTS_PHONE = 2;
    private const CAPTCHA_FREE_ATTEMPTS_IP = 2;

    public function __construct(
        protected OtpService $otpService,
        protected CaptchaService $captchaService
    ) {}

    /**
     * Show login page
     */
    public function showLogin(Request $request): View
    {
        $captchaRequired = (int) $request->session()->get('otp_send_attempts', 0) >= self::CAPTCHA_FREE_ATTEMPTS_SESSION;

        return view('auth.login', compact('captchaRequired'));
    }

    /**
     * Whether repeated activity on the given signals means we should
     * challenge this request with a captcha before doing anything else.
     */
    protected function captchaRequired(Request $request, string $phoneKey): bool
    {
        $sessionAttempts = (int) $request->session()->get('otp_send_attempts', 0);

        return $sessionAttempts >= self::CAPTCHA_FREE_ATTEMPTS_SESSION
            || RateLimiter::attempts($phoneKey) >= self::CAPTCHA_FREE_ATTEMPTS_PHONE
            || RateLimiter::attempts('send-otp-ip:' . $request->ip()) >= self::CAPTCHA_FREE_ATTEMPTS_IP;
    }

    /**
     * Verify the submitted captcha answer against the code we generated
     * for this session. The stored code is single-use — it's consumed
     * (pulled) whether the check passes or fails, so it can't be replayed.
     */
    protected function verifyCaptcha(Request $request): bool
    {
        $expectedCode = $request->session()->pull('captcha_code');
        $expiresAt = $request->session()->pull('captcha_expires_at');

        if (!$expectedCode || !$expiresAt || now()->greaterThan($expiresAt)) {
            return false;
        }

        $given = (string) $request->input('captcha', '');

        return $given !== '' && hash_equals(strtoupper($expectedCode), strtoupper($given));
    }

    /**
     * Send OTP to phone number
     */
    public function sendOtp(LoginRequest $request): RedirectResponse
    {
        $phone = $this->otpService->formatPhone($request->phone);

        // Track how many times this browser session has hit this endpoint,
        // independent of phone/IP, so a captcha can be demanded on repeat
        // requests from the same session/cookie even if the phone or IP changes.
        $sessionAttempts = (int) $request->session()->get('otp_send_attempts', 0);
        $phoneKey = "send-otp:{$phone}";

        if ($this->captchaRequired($request, $phoneKey) && !$this->verifyCaptcha($request)) {
            $request->session()->put('otp_send_attempts', $sessionAttempts + 1);

            return back()
                ->withErrors(['captcha' => 'Incorrect security code. Please try again.'])
                ->withInput();
        }

        $request->session()->put('otp_send_attempts', $sessionAttempts + 1);

        if (!$this->otpService->isValidIndianPhone($phone)) {
            return back()->withErrors(['phone' => 'Please enter a valid Indian mobile number.']);
        }

        // Hard ceiling per phone number, regardless of captcha
        if (RateLimiter::tooManyAttempts($phoneKey, 3)) {
            $seconds = RateLimiter::availableIn($phoneKey);

            return back()->withErrors([
                'phone' => 'Too many OTP requests for this number. Please try again in ' . ceil($seconds / 60) . ' minute(s).',
            ]);
        }

        // Hard ceiling per device/IP so one visitor can't blast OTPs to many numbers
        $ipKey = 'send-otp-ip:' . $request->ip();
        if (RateLimiter::tooManyAttempts($ipKey, 10)) {
            $seconds = RateLimiter::availableIn($ipKey);

            return back()->withErrors([
                'phone' => 'Too many OTP requests from this device. Please try again in ' . ceil($seconds / 60) . ' minute(s).',
            ]);
        }

        RateLimiter::hit($phoneKey, 600);
        RateLimiter::hit($ipKey, 600);

        // Find or create user
        $user = User::firstOrCreate(
            ['phone' => $phone],
            [
                'name' => 'User',
                'phone' => $phone,
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        if (!$user->is_active) {
            return back()->withErrors(['phone' => 'This account has been deactivated. Please contact support.']);
        }

        // Fresh OTP cycle: reset the resend counter for this phone
        RateLimiter::clear("resend-otp:{$phone}");

        // Generate and send OTP
        $otp = $this->otpService->generateOtp($user);
        $sent = $this->otpService->sendOtp($phone, $otp);

        // The verify/resend steps trust this session value only — never a
        // client-supplied phone — so editing the URL or a hidden field can't
        // redirect OTP sends to a different number.
        $request->session()->put('otp_pending_phone', $phone);

        if (!$sent) {
            return redirect()->route('auth.verify-otp.form')
                ->with('warning', 'We had trouble delivering the OTP over WhatsApp. Tap "Resend OTP" on the next screen to try again.')
                ->with('dev_otp', app()->environment('local') ? $otp : null);
        }

        return redirect()->route('auth.verify-otp.form')
            ->with('success', 'OTP sent to +91 ' . $phone)
            ->with('dev_otp', app()->environment('local') ? $otp : null);
    }

    /**
     * Show OTP verification page
     */
    public function showVerifyOtp(Request $request): View|RedirectResponse
    {
        $phone = $request->session()->get('otp_pending_phone');

        if (!$phone) {
            return redirect()->route('login')->withErrors(['phone' => 'Please request a new OTP to continue.']);
        }

        $captchaRequired = $this->captchaRequired($request, "resend-otp:{$phone}");

        return view('auth.verify-otp', compact('phone', 'captchaRequired'));
    }

    /**
     * Verify OTP and login
     */
    public function verifyOtp(VerifyOtpRequest $request): RedirectResponse
    {
        $phone = $request->session()->get('otp_pending_phone');

        if (!$phone) {
            return redirect()->route('login')->withErrors(['phone' => 'Your OTP session has expired. Please request a new OTP.']);
        }

        // Cap guesses against a single OTP so it can't be brute-forced within
        // its validity window. Keyed by phone (not IP) so distributing guesses
        // across many IPs doesn't help; also capped per-IP against abuse of
        // many different phones from one source.
        $phoneAttemptKey = "verify-otp:{$phone}";
        $ipAttemptKey = 'verify-otp-ip:' . $request->ip();

        if (RateLimiter::tooManyAttempts($phoneAttemptKey, 5)) {
            $seconds = RateLimiter::availableIn($phoneAttemptKey);
            $this->otpService->invalidateOtp($phone);

            return back()->withErrors([
                'otp' => 'Too many incorrect attempts. Please request a new OTP in ' . ceil($seconds / 60) . ' minute(s).',
            ]);
        }

        if (RateLimiter::tooManyAttempts($ipAttemptKey, 20)) {
            $seconds = RateLimiter::availableIn($ipAttemptKey);

            return back()->withErrors([
                'otp' => 'Too many attempts from this device. Please try again in ' . ceil($seconds / 60) . ' minute(s).',
            ]);
        }

        $user = User::where('phone', $phone)->first();

        if (!$user) {
            RateLimiter::hit($phoneAttemptKey, 600);
            RateLimiter::hit($ipAttemptKey, 600);

            return back()->withErrors(['otp' => 'User not found. Please try again.']);
        }

        if (!$this->otpService->verifyOtp($user, $request->otp)) {
            RateLimiter::hit($phoneAttemptKey, 600);
            RateLimiter::hit($ipAttemptKey, 600);

            return back()->withErrors(['otp' => 'Invalid or expired OTP. Please try again.']);
        }

        if (!$user->is_active) {
            return back()->withErrors(['otp' => 'This account has been deactivated. Please contact support.']);
        }

        RateLimiter::clear($phoneAttemptKey);
        RateLimiter::clear($ipAttemptKey);

        $request->session()->forget(['otp_pending_phone', 'otp_send_attempts', 'captcha_code', 'captcha_expires_at']);

        // Update last login
        $user->update(['last_login_at' => now()]);

        // Login user
        Auth::login($user, true);

        // If organization exists and plan is inactive, send to billing instead of dashboard
        if ($user->organization && !$user->organization->isPlanActive()) {
            if (!$user->isAdmin()) {
                return redirect()->route('plan.expired');
            }

            return redirect()->route('billing.index')->with('warning', 'Your trial or subscription has ended. Please choose a plan to continue using Lead365.');
        }

        // Redirect based on onboarding status
        if (!$user->organization_id) {
            return redirect()->to(route('onboarding.index', [], false));
        }

        return redirect()->to(route('dashboard', [], false));
    }

    /**
     * Login using phone number + password
     */
    public function loginWithPassword(LoginWithPasswordRequest $request): RedirectResponse
    {
        $phone = $this->otpService->formatPhone($request->phone);

        $rateLimitKey = "login-password:{$phone}";

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);

            return back()->withErrors([
                'password' => 'Too many login attempts. Please try again in ' . ceil($seconds / 60) . ' minute(s).',
            ])->onlyInput('phone');
        }

        $user = User::where('phone', $phone)->first();

        if (!$user || !$user->password || !Hash::check($request->password, $user->password)) {
            RateLimiter::hit($rateLimitKey, 300);

            return back()->withErrors(['password' => 'Invalid phone number or password.'])->onlyInput('phone');
        }

        if (!$user->is_active) {
            return back()->withErrors(['password' => 'This account has been deactivated. Please contact support.'])->onlyInput('phone');
        }

        RateLimiter::clear($rateLimitKey);

        // Update last login
        $user->update(['last_login_at' => now()]);

        // Login user
        Auth::login($user, true);

        // If organization exists and plan is inactive, send to billing instead of dashboard
        if ($user->organization && !$user->organization->isPlanActive()) {
            if (!$user->isAdmin()) {
                return redirect()->route('plan.expired');
            }

            return redirect()->route('billing.index')->with('warning', 'Your trial or subscription has ended. Please choose a plan to continue using Lead365.');
        }

        // Redirect based on onboarding status
        if (!$user->organization_id) {
            return redirect()->to(route('onboarding.index', [], false));
        }

        return redirect()->to(route('dashboard', [], false));
    }

    /**
     * Resend OTP
     */
    public function resendOtp(Request $request): RedirectResponse
    {
        $phone = $request->session()->get('otp_pending_phone');

        if (!$phone) {
            return redirect()->route('login')->withErrors(['phone' => 'Please request a new OTP to continue.']);
        }

        $user = User::where('phone', $phone)->first();

        if (!$user) {
            return back()->withErrors(['phone' => 'User not found.']);
        }

        $rateLimitKey = "resend-otp:{$phone}";

        if ($this->captchaRequired($request, $rateLimitKey) && !$this->verifyCaptcha($request)) {
            return back()->withErrors(['captcha' => 'Incorrect security code. Please try again.']);
        }

        if (RateLimiter::tooManyAttempts($rateLimitKey, 2)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);

            return back()->withErrors([
                'phone' => "You've reached the maximum number of resend attempts. Please try again in " . ceil($seconds / 60) . ' minute(s), or go back and start over.',
            ]);
        }

        RateLimiter::hit($rateLimitKey, 600);

        $otp = $this->otpService->generateOtp($user);
        $sent = $this->otpService->sendOtp($phone, $otp);

        if (!$sent) {
            return back()
                ->withErrors(['phone' => 'We had trouble delivering the OTP over WhatsApp. Please try again in a moment.'])
                ->with('dev_otp', app()->environment('local') ? $otp : null);
        }

        return back()
            ->with('success', 'OTP resent successfully.')
            ->with('dev_otp', app()->environment('local') ? $otp : null);
    }

    /**
     * Logout
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to(route('login', [], false));
    }
}
