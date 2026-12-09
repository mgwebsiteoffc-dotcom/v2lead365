<x-website-layout>
    <x-slot:title>Start Your {{ $trialPlan->trial_price_label }} Trial</x-slot:title>

    @php
        $quickIndustries = [
            'real_estate' => ['Real Estate', ''],
            'coaching' => ['Education / Coaching', ''],
            'healthcare' => ['Healthcare', ''],
            'ecommerce' => ['D2C / E-commerce', ''],
            'b2b_services' => ['B2B Services', ''],
            'other' => ['Other', ''],
        ];
        $moreIndustries = collect($industries)->except(array_keys($quickIndustries));
    @endphp

    <div class="ld-site">
        <section class="trial-wrap">
            <div class="shell">
                <div class="trial-grid">
                    <div>
                        <span class="trial-eyebrow">Special Offer: {{ $trialPlan->trial_days }}-day {{ $trialPlan->name }} trial at {{ $trialPlan->trial_price_label }}</span>

                        <h1>Start Your {{ $trialPlan->name }} Trial</h1>
                        <p class="sub">Step 1 of 3. Fill in your details, then pay securely with Razorpay.</p>

                        <div class="stepper">
                            <div class="track"><span>Your Details</span><span>33%</span></div>
                            <div class="bar"><div class="fill" style="width:33%"></div></div>
                            <div class="steps">
                                <span class="now">1. Details</span>
                                <span>2. Payment</span>
                                <span>3. Dashboard</span>
                            </div>
                        </div>

                        @if($errors->has('error'))
                            <div class="trial-error">{{ $errors->first('error') }}</div>
                        @endif

                        <form method="POST"
                              action="{{ route('website.trial.step1') }}"
                              class="ld-form"
                              x-data="{
                                  phone: '{{ old('phone') }}',
                                  industry: '{{ old('industry') }}',
                                  showMore: {{ old('industry') && !$moreIndustries->has(old('industry')) ? 'false' : (old('industry') && $moreIndustries->has(old('industry')) ? 'true' : 'false') }},
                                  get digits(){ return this.phone.replace(/\D/g, '').slice(0, 10) },
                                  get validPhone(){ return this.digits.length === 10 && /^[6-9]/.test(this.digits) },
                              }"
                              @submit="phone = digits">
                            @csrf

                            <div class="field">
                                <label for="name">Your Name *</label>
                                <input type="text" id="name" name="name" value="{{ old('name') }}"
                                       autocomplete="name"
                                       placeholder="Rajesh Sharma" required>
                                @error('name') <p class="field-err">{{ $message }}</p> @enderror
                            </div>

                            <div class="field">
                                <label for="trial_phone">Mobile Number *</label>
                                <div style="position:relative">
                                    <span style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:14.5px;font-weight:600">+91</span>
                                    <input type="tel"
                                           id="trial_phone"
                                           name="phone"
                                           x-model="phone"
                                           maxlength="11"
                                           inputmode="numeric"
                                           autocomplete="tel"
                                           @input="phone = digits.replace(/(\d{5})(\d{0,5})/, '$1 $2').trim()"
                                           style="padding-left:48px"
                                           placeholder="98765 43210" required>
                                </div>
                                <p x-show="phone.length > 0 && validPhone" class="valid-msg">WhatsApp available on this number.</p>
                                <p x-show="phone.length > 0 && !validPhone" class="invalid-msg">Enter a valid 10-digit Indian mobile number.</p>
                                @error('phone')
                                    <p class="field-err">
                                        {{ $message }}
                                        @if(session('existing_account_phone'))
                                            <a href="{{ route('login') }}" style="font-weight:700;text-decoration:underline">Login here</a>
                                        @endif
                                    </p>
                                @enderror
                            </div>

                            <div class="field">
                                <label for="email">Email <span style="color:var(--muted);font-weight:500">(optional)</span></label>
                                <input type="email" id="email" name="email" value="{{ old('email') }}"
                                       autocomplete="email"
                                       placeholder="rajesh@company.com">
                                <p style="font-size:12px;color:var(--muted);margin-top:6px">We'll send your receipt and GST invoice here.</p>
                            </div>

                            <div class="field">
                                <label for="business_name">Business Name *</label>
                                <input type="text" id="business_name" name="business_name" value="{{ old('business_name') }}"
                                       autocomplete="organization"
                                       placeholder="e.g., Sharma Properties" required>
                                @error('business_name') <p class="field-err">{{ $message }}</p> @enderror
                            </div>

                            <div class="field">
                                <label>Industry *</label>
                                <input type="hidden" name="industry" :value="industry">
                                <div class="industry-grid">
                                    @foreach($quickIndustries as $key => [$label, $icon])
                                        <button type="button"
                                                @click="industry = '{{ $key }}'; showMore = false"
                                                :class="industry === '{{ $key }}' ? 'active' : ''">
                                            {{ $label }}
                                        </button>
                                    @endforeach
                                </div>

                                @if($moreIndustries->isNotEmpty())
                                    <button type="button" @click="showMore = !showMore" style="margin-top:12px;font-size:13px;font-weight:600;color:var(--green-700);background:none;border:none;cursor:pointer;font-family:var(--sans)">
                                        More industries
                                    </button>
                                    <div x-show="showMore" x-cloak style="margin-top:12px">
                                        <select @change="industry = $event.target.value">
                                            <option value="">Select another industry</option>
                                            @foreach($moreIndustries as $key => $label)
                                                <option value="{{ $key }}" {{ old('industry') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif

                                <div x-show="industry === 'other'" x-cloak class="field" style="margin-top:12px;margin-bottom:0">
                                    <label for="other_industry">Tell us your industry</label>
                                    <input type="text" id="other_industry" name="other_industry" value="{{ old('other_industry') }}"
                                           placeholder="e.g., Travel agency">
                                </div>
                                @error('industry') <p class="field-err">{{ $message }}</p> @enderror
                                @error('other_industry') <p class="field-err">{{ $message }}</p> @enderror
                            </div>

                            <div style="background:var(--cream);border-radius:14px;padding:16px 18px;margin-bottom:20px">
                                <h4 style="font-size:14.5px;font-weight:700;color:var(--green-950);margin-bottom:6px">Our Guarantee</h4>
                                <p style="font-size:13px;color:var(--muted)">7-day money-back, cancel anytime, free migration, and WhatsApp support from a real person.</p>
                            </div>

                            <button type="submit" class="btn btn-lime btn-block">Continue to Payment — {{ $trialPlan->trial_price_label }}</button>

                            <div class="pay-methods" style="justify-content:center;margin-top:16px">
                                <span>Razorpay</span>
                                <span>UPI</span>
                                <span>Cards</span>
                                <span>GST invoice</span>
                            </div>

                            <div style="margin-top:16px;background:var(--cream);border-radius:12px;padding:14px 16px;font-size:13.5px;color:#22423A">
                                <strong style="color:var(--green-950)"><x-icon name="star" class="h-4 w-4 inline" /><x-icon name="star" class="h-4 w-4 inline" /><x-icon name="star" class="h-4 w-4 inline" /><x-icon name="star" class="h-4 w-4 inline" /><x-icon name="star" class="h-4 w-4 inline" /> &ldquo;Closed 40% more deals first month&rdquo;</strong>
                                <span style="display:block;color:var(--muted);margin-top:4px">Rajesh, Delhi NCR. Join 510+ Indian businesses using Lead365.</span>
                            </div>

                            <p class="auth-foot" style="margin-top:16px">
                                By continuing, you agree to our
                                <a href="{{ route('website.terms') }}">Terms</a> &amp;
                                <a href="{{ route('website.privacy') }}">Privacy Policy</a>
                            </p>
                        </form>
                    </div>

                    <div style="position:sticky;top:110px">
                        <div class="trial-summary">
                            <div class="head">
                                <h3 style="font-size:19px;font-weight:800">{{ $trialPlan->name }} Plan Trial</h3>
                                <div class="price">{{ $trialPlan->trial_price_label }}<span class="per">for {{ $trialPlan->trial_days }} days</span></div>
                            </div>
                            @if($trialPlan->monthly_price > 0)
                                <p class="was"><s>₹{{ number_format($trialPlan->monthly_price) }}/month</s> to {{ $trialPlan->trial_price_label }} for your first {{ $trialPlan->trial_days }} days</p>
                            @endif

                            <div class="feat-list">
                                @foreach($features as $feature)
                                    <div><span class="tick">&#10003;</span>{{ $feature }}</div>
                                @endforeach
                            </div>
                        </div>

                        <div class="info-card" style="margin-top:20px">
                            <div class="trial-guarantee" style="margin-top:0">
                                <h4>Our Guarantee</h4>
                                <div class="row"><span class="tick">&#10003;</span><span><strong>100% money-back guarantee</strong> within 7 days.</span></div>
                                <div class="row"><span class="tick">&#10003;</span><span><strong>Cancel anytime</strong>, no lock-in or hidden fees.</span></div>
                                <div class="row"><span class="tick">&#10003;</span><span><strong>Free migration</strong> for your existing leads.</span></div>
                                <div class="row"><span class="tick">&#10003;</span><span><strong>WhatsApp support</strong> with a real human.</span></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</x-website-layout>
