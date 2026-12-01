<x-website-layout title="Forgot Password" :noindex="true">
    <div class="ld-site">
        <div class="auth-wrap" style="align-items:flex-start;padding-top:150px">
            <div class="shell" style="max-width:560px;width:100%;margin:0 auto">
                <div class="info-card" style="text-align:center;padding:36px 32px">
                    <h2 style="font-size:24px;font-weight:800;color:var(--green-950);letter-spacing:-.02em">Forgot your password?</h2>
                    <p class="sub" style="margin-top:8px;color:var(--muted);font-size:14.5px">No problem. Lead365 uses OTP login so you can access your account without waiting for a password reset email.</p>

                    <div style="margin-top:26px;display:grid;gap:14px;text-align:left">
                        <div style="background:rgba(201,241,88,.14);border:1px solid rgba(14,92,72,.18);border-radius:14px;padding:18px 20px">
                            <h3 style="font-size:15px;font-weight:700;color:var(--green-900);margin-bottom:6px">Use OTP to log in instantly</h3>
                            <p style="font-size:13.5px;color:var(--green-800)">Go back to the login page and choose OTP. Enter your mobile number to receive a code on WhatsApp or SMS.</p>
                        </div>

                        <div style="background:var(--cream);border:1px solid rgba(4,35,28,.08);border-radius:14px;padding:18px 20px">
                            <p style="font-size:13.5px;font-weight:700;color:var(--green-950);margin-bottom:8px">Why this works better in India</p>
                            <ul style="font-size:13.5px;color:var(--muted);display:grid;gap:6px;padding-left:18px">
                                <li>OTP login is faster than waiting for reset emails.</li>
                                <li>Works with the same number you already use for Lead365.</li>
                                <li>No extra password to remember for quick access.</li>
                            </ul>
                        </div>
                    </div>

                    <div style="margin-top:24px;display:grid;gap:10px">
                        <a href="{{ route('login', [], false) }}" class="btn btn-lime btn-block">Go to Login and use OTP</a>
                        <a href="{{ $trialUrl }}" class="btn btn-ghost btn-block">New to Lead365? {{ $trialCta }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-website-layout>
