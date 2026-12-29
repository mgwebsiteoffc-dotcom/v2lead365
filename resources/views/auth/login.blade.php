<x-website-layout title="Login" :noindex="true">
    <div class="ld-site">
        <div class="auth-wrap">
            <div class="auth-card" x-data="{ mode: '{{ $errors->has('password') ? 'password' : 'otp' }}' }">
                <aside class="auth-side">
                    <a href="{{ route('website.home') }}" class="logo">
                        <span class="logo-mark">L</span>
                        Lead365
                    </a>

                    <div>
                        <p class="trust">Trusted by 510+ Indian businesses</p>
                        <h1 class="headline">Stop losing Meta leads between ads, calls, and follow-ups.</h1>

                        <div class="pipe-mini">
                            <div class="row">
                                <span>Lead365 pipeline</span>
                                <span>4.9/5 rating</span>
                            </div>
                            <div class="cols">
                                @foreach(['New' => '#8FB8FF', 'Contacted' => '#F2C078', 'Won' => '#C9F158'] as $stage => $color)
                                    <div class="col">
                                        <div class="dot-row"><span class="dot" style="background:{{ $color }}"></span>{{ $stage }}</div>
                                        <div class="bar"></div>
                                        <div class="bar"></div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="stat-row">
                        <div class="stat"><strong>15 min</strong>Meta sync</div>
                        <div class="stat"><strong>5 min</strong>support reply</div>
                        <div class="stat"><strong>No CSV</strong>manual work</div>
                    </div>
                </aside>

                <section class="auth-main">
                    <div class="mobile-top">
                        <a href="{{ route('website.home') }}">
                            <img src="{{ asset('images/logo.png') }}" alt="Lead365 Logo" style="height:34px;width:auto">
                        </a>
                        <span class="badge">4.9/5 trusted CRM</span>
                    </div>

                    @if(session('info'))
                        <div class="auth-info">{{ session('info') }}</div>
                    @endif

                    <h2>Welcome Back</h2>
                    <p class="sub">Use OTP or password to access your Lead365 workspace.</p>

                    <div class="mode-toggle">
                        <button type="button" @click="mode = 'otp'" :class="mode === 'otp' ? 'active' : ''">OTP</button>
                        <button type="button" @click="mode = 'password'" :class="mode === 'password' ? 'active' : ''">Password</button>
                    </div>

                    <form x-show="mode === 'otp'"
                          method="POST"
                          action="{{ route('auth.send-otp', [], false) }}"
                          class="ld-form"
                          style="padding:0;border:none"
                          x-data="{ phone: '{{ old('phone') }}', loading: false, get digits(){ return this.phone.replace(/\D/g, '').slice(0, 10) }, get valid(){ return this.digits.length === 10 } }"
                          @submit="phone = digits; loading = true">
                        @csrf

                        <div class="field">
                            <label for="phone">Mobile Number</label>
                            <div style="position:relative">
                                <span style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:14.5px;font-weight:600">+91</span>
                                <input type="tel"
                                       name="phone"
                                       id="phone"
                                       x-model="phone"
                                       maxlength="11"
                                       inputmode="numeric"
                                       autocomplete="tel"
                                       pattern="[0-9 ]{10,11}"
                                       @input="phone = digits.replace(/(\d{5})(\d{0,5})/, '$1 $2').trim()"
                                       placeholder="98765 43210"
                                       style="padding-left:48px"
                                       :required="mode === 'otp'"
                                       autofocus>
                            </div>
                            <p x-show="phone.length > 0 && valid" class="valid-msg">Valid mobile number</p>
                            <p x-show="phone.length > 0 && !valid" class="invalid-msg">Enter a 10-digit Indian mobile number.</p>
                            @error('phone')
                                <p class="field-err">{{ $message }} <a href="{{ $trialUrl }}" style="font-weight:700;text-decoration:underline">Create account</a></p>
                            @enderror
                        </div>

                        @if(($captchaRequired ?? false) || $errors->has('captcha'))
                            <div class="field">
                                <label for="captcha">Security Check</label>
                                <div class="captcha-row">
                                    <img src="{{ route('captcha.image') }}?t={{ time() }}" id="captcha-img" alt="Security code">
                                    <button type="button" onclick="document.getElementById('captcha-img').src = '{{ route('captcha.image') }}?t=' + Date.now()">Refresh</button>
                                </div>
                                <input type="text" name="captcha" id="captcha" placeholder="Enter the code shown above" maxlength="6" autocomplete="off" style="text-transform:uppercase">
                                @error('captcha')
                                    <p class="field-err">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif

                        <button type="submit" class="btn btn-lime btn-block" :disabled="!valid || loading" :style="(!valid || loading) ? 'opacity:.5;cursor:not-allowed' : ''">
                            <span x-show="!loading">Send OTP</span>
                            <span x-show="loading" x-cloak>Sending...</span>
                        </button>
                    </form>

                    <form x-show="mode === 'password'"
                          x-cloak
                          method="POST"
                          action="{{ route('auth.login-password', [], false) }}"
                          class="ld-form"
                          style="padding:0;border:none"
                          x-data="{ phone: '{{ old('phone') }}', password: '', loading: false, get digits(){ return this.phone.replace(/\D/g, '').slice(0, 10) }, get valid(){ return this.digits.length === 10 } }"
                          @submit="phone = digits; loading = true">
                        @csrf

                        <div class="field">
                            <label for="password_phone">Mobile Number</label>
                            <div style="position:relative">
                                <span style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:14.5px;font-weight:600">+91</span>
                                <input type="tel"
                                       name="phone"
                                       id="password_phone"
                                       x-model="phone"
                                       maxlength="11"
                                       inputmode="numeric"
                                       autocomplete="tel"
                                       pattern="[0-9 ]{10,11}"
                                       @input="phone = digits.replace(/(\d{5})(\d{0,5})/, '$1 $2').trim()"
                                       placeholder="98765 43210"
                                       style="padding-left:48px"
                                       :required="mode === 'password'">
                            </div>
                        </div>

                        <div class="field">
                            <label for="password">Password</label>
                            <input type="password"
                                   name="password"
                                   id="password"
                                   x-model="password"
                                   autocomplete="current-password"
                                   placeholder="Enter your password"
                                   :required="mode === 'password'">
                            @error('password')
                                <p class="field-err">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="helper">
                            <a href="{{ route('website.forgot-password') }}">Forgot password?</a>
                            <button type="button" @click="mode = 'otp'">Use OTP instead</button>
                        </div>

                        <button type="submit" class="btn btn-lime btn-block" :disabled="!valid || password.length === 0 || loading" :style="(!valid || password.length === 0 || loading) ? 'opacity:.5;cursor:not-allowed' : ''">
                            <span x-show="!loading">Login</span>
                            <span x-show="loading" x-cloak>Logging in...</span>
                        </button>
                    </form>

                    <div class="auth-links">
                        <a href="https://wa.me/917275013628" target="_blank" rel="noopener">Need help? Chat on WhatsApp, 5 min reply</a>
                        <a href="{{ $trialUrl }}" class="alt">New to Lead365? {{ $trialCta }}</a>
                    </div>

                    <p class="auth-foot">
                        By continuing, you agree to our
                        <a href="{{ route('website.terms') }}">Terms</a> &amp;
                        <a href="{{ route('website.privacy') }}">Privacy Policy</a>
                    </p>
                </section>
            </div>
        </div>
    </div>
</x-website-layout>
