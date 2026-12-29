<x-website-layout title="Verify OTP" :noindex="true">
    <div class="ld-site">
        <div class="auth-wrap">
            <div class="auth-card">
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
                    <style>
                        .otp-box{width:46px;height:54px;text-align:center;font-size:20px;font-weight:700;font-family:var(--sans);border:1.5px solid rgba(4,35,28,.12);border-radius:12px;background:var(--cream);color:var(--ink);transition:border-color .2s ease;}
                        .otp-box:focus{outline:none;border-color:var(--green-700);}
                        .otp-box-err{border-color:#C0392B;}
                        .resend-captcha-input{width:100%;font-family:var(--sans);font-size:14.5px;padding:12px 14px;border:1.5px solid rgba(4,35,28,.12);border-radius:12px;background:var(--cream);color:var(--ink);text-align:center;transition:border-color .2s ease;}
                        .resend-captcha-input:focus{outline:none;border-color:var(--green-700);}
                    </style>

                    <div class="mobile-top">
                        <a href="{{ route('website.home') }}">
                            <img src="{{ asset('images/logo.png') }}" alt="Lead365 Logo" style="height:34px;width:auto">
                        </a>
                        <span class="badge">4.9/5 trusted CRM</span>
                    </div>

                    <h2>Verify OTP</h2>
                    <p class="sub">
                        Enter the 6-digit code sent to
                        <strong style="color:var(--green-950)">+91 {{ $phone }}</strong>
                    </p>

                    @if(session('success'))
                        <div class="auth-info">{{ session('success') }}</div>
                    @endif

                    @if(session('warning'))
                        <div class="auth-info" style="background:#FCF3CF;color:#7D6608;border-color:#F1C40F">{{ session('warning') }}</div>
                    @endif

                    <form method="POST"
                          action="{{ route('auth.verify-otp', [], false) }}"
                          class="ld-form"
                          style="padding:24px 0 0;border:none"
                          @submit="loading = true"
                          x-data="{
                              otp: ['', '', '', '', '', ''],
                              loading: false,
                              focusNext(index) {
                                  if (this.otp[index] && index < 5) {
                                      this.$refs['otp' + (index + 1)].focus();
                                  }
                              },
                              focusPrev(index, event) {
                                  if (event.key === 'Backspace' && !this.otp[index] && index > 0) {
                                      this.$refs['otp' + (index - 1)].focus();
                                  }
                              },
                              get fullOtp() {
                                  return this.otp.join('');
                              },
                              handlePaste(event) {
                                  event.preventDefault();
                                  const paste = event.clipboardData.getData('text').replace(/\D/g, '').slice(0, 6);
                                  for (let i = 0; i < paste.length; i++) {
                                      this.otp[i] = paste[i];
                                  }
                                  if (paste.length > 0) {
                                      const lastIndex = Math.min(paste.length - 1, 5);
                                      this.$refs['otp' + lastIndex].focus();
                                  }
                              }
                          }">
                        @csrf
                        <input type="hidden" name="otp" :value="fullOtp">

                        <div style="display:flex;gap:10px;justify-content:center;margin-bottom:18px" @paste="handlePaste($event)">
                            @for($i = 0; $i < 6; $i++)
                                <input type="text"
                                       x-ref="otp{{ $i }}"
                                       x-model="otp[{{ $i }}]"
                                       @input="otp[{{ $i }}] = otp[{{ $i }}].replace(/\D/g, '').slice(0, 1); focusNext({{ $i }})"
                                       @keydown="focusPrev({{ $i }}, $event)"
                                       maxlength="1"
                                       inputmode="numeric"
                                       pattern="[0-9]"
                                       autocomplete="one-time-code"
                                       {{ $i === 0 ? 'autofocus' : '' }}
                                       class="otp-box @error('otp') otp-box-err @enderror">
                            @endfor
                        </div>

                        @error('otp')
                            <p class="field-err" style="text-align:center;margin-bottom:14px">{{ $message }}</p>
                        @enderror

                        <button type="submit" class="btn btn-lime btn-block" :disabled="fullOtp.length !== 6 || loading" :style="(fullOtp.length !== 6 || loading) ? 'opacity:.5;cursor:not-allowed' : ''">
                            <span x-show="!loading">Verify &amp; Login</span>
                            <span x-show="loading" x-cloak>Verifying...</span>
                        </button>
                    </form>

                    <div style="margin-top:20px;text-align:center" x-data="{ timer: 30, canResend: false }"
                         x-init="let interval = setInterval(() => { timer--; if (timer <= 0) { canResend = true; clearInterval(interval); } }, 1000)">
                        <template x-if="!canResend">
                            <p style="font-size:13.5px;color:var(--muted)">
                                Resend OTP in <span style="font-weight:700;color:var(--green-950)" x-text="timer"></span>s
                            </p>
                        </template>
                        <template x-if="canResend">
                            <form method="POST" action="{{ route('auth.resend-otp', [], false) }}">
                                @csrf

                                @if(($captchaRequired ?? false) || $errors->has('captcha'))
                                    <div style="text-align:left;margin-bottom:12px">
                                        <div class="captcha-row">
                                            <img src="{{ route('captcha.image') }}?t={{ time() }}" id="resend-captcha-img" alt="Security code">
                                            <button type="button" onclick="document.getElementById('resend-captcha-img').src = '{{ route('captcha.image') }}?t=' + Date.now()">Refresh</button>
                                        </div>
                                        <input type="text" name="captcha" placeholder="Enter the code shown above" maxlength="6" autocomplete="off" class="resend-captcha-input" style="text-transform:uppercase">
                                        @error('captcha')
                                            <p class="field-err" style="text-align:left">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endif

                                <button type="submit" style="background:none;border:none;cursor:pointer;font-family:var(--sans);font-size:13.5px;font-weight:700;color:var(--green-700)">
                                    Resend OTP
                                </button>
                            </form>
                        </template>
                        @error('phone')
                            <p class="field-err" style="margin-top:8px">{{ $message }}</p>
                        @enderror
                    </div>

                    <p style="margin-top:22px;text-align:center;font-size:13.5px">
                        <a href="{{ route('login', [], false) }}" style="color:var(--muted)">&larr; Back to login</a>
                    </p>

                    @if(app()->environment('local'))
                        <p class="auth-foot">
                            Dev Mode:
                            @if(session('dev_otp'))
                                OTP is <strong>{{ session('dev_otp') }}</strong>
                            @else
                                use the most recently generated OTP for this number
                            @endif
                        </p>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-website-layout>
