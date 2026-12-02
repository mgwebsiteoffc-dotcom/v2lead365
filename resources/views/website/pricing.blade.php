<x-website-layout
    title="Pricing — Lead365 CRM"
    :meta-description="\App\Support\TrialOffer::text('Simple, honest pricing for Indian businesses. Start with ₹99 trial. Plans from ₹799/month. No hidden fees, cancel anytime.')"
    meta-keywords="Lead365 pricing, CRM pricing India, affordable CRM, Meta Ads CRM price"
    :schemas="[
        \App\Services\SeoService::softwareSchema(),
        \App\Services\SeoService::faqSchema([
            ['q' => 'What happens after the trial ends?', 'a' => \App\Support\TrialOffer::text('After 30 days, you can continue on a paid plan or downgrade to Free. No automatic charges.')],
            ['q' => 'Can I cancel during the trial?', 'a' => 'Yes. You can cancel anytime and get a full refund within 7 days if you are not satisfied.'],
            ['q' => 'Do you offer annual discounts?', 'a' => 'Yes. Annual plans save 17%, equal to two months free.'],
            ['q' => 'Do you provide GST invoices?', 'a' => 'Yes. Lead365 generates GST invoices for payments.'],
        ]),
    ]"
    :breadcrumbs="[['name' => 'Home', 'url' => route('website.home')], ['name' => 'Pricing']]"
>

    <div class="ld-site" x-data="{ cycle: 'monthly' }">

        <section class="page-hero" style="padding-bottom:0">
            <div class="shell">
                @if($trialPlan)
                    <span class="eyebrow" style="justify-content:center">Special: Try {{ $trialPlan->name }} for {{ $trialPlan->trial_price_label }}</span>
                @endif
                @if(session('error'))
                    <p style="margin:12px auto;max-width:520px;color:#b42318;font-weight:600">{{ session('error') }}</p>
                @endif
                <h1>Simple, honest <span class="serif">pricing.</span></h1>
                <p class="sub">No hidden fees. No long contracts. Cancel anytime.</p>

                <div style="margin-top:32px">
                    <div class="billing-toggle">
                        <button type="button" @click="cycle = 'monthly'" :class="{ active: cycle === 'monthly' }">Monthly</button>
                        <button type="button" @click="cycle = 'annual'" :class="{ active: cycle === 'annual' }" style="position:relative">
                            Annual <span class="save">-17%</span>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <section class="pricing" style="padding-top:0">
            <div class="shell">
                <div class="plans-grid">
                    @foreach($plans as $plan)
                        @php
                            $isPro = $plan->slug === 'pro';
                            $isFree = $plan->monthly_price == 0;
                        @endphp
                        <div class="plan-card reveal {{ $isPro ? 'popular' : '' }}">
                            @if($isPro)
                                <span class="popular-tag">MOST POPULAR</span>
                            @endif

                            <h3>{{ $plan->name }}</h3>
                            <p class="plan-desc">{{ $plan->description }}</p>

                            <div x-show="cycle === 'monthly'" x-transition>
                                <div class="plan-price">
                                    <span class="amt">{{ $plan->formatted_monthly_price }}</span>
                                    <span class="per">/month</span>
                                </div>
                                @if($isFree)
                                    <p class="plan-note">Free forever</p>
                                @endif
                            </div>

                            <div x-show="cycle === 'annual'" x-transition x-cloak>
                                <div class="plan-price">
                                    <span class="amt">{{ $plan->formatted_annual_price }}</span>
                                    <span class="per">/year</span>
                                </div>
                                @if($plan->annual_savings > 0)
                                    <p class="plan-note">Save ₹{{ number_format($plan->annual_savings, 0, '.', ',') }}/year</p>
                                @elseif($isFree)
                                    <p class="plan-note">Free forever</p>
                                @endif
                            </div>

                            <ul class="plan-list">
                                <li><span class="tick"><x-icon name="check" :size="12"/></span> {{ $plan->leads_limit === -1 ? 'Unlimited' : number_format($plan->leads_limit, 0, '.', ',') }} leads</li>
                                <li><span class="tick"><x-icon name="check" :size="12"/></span> {{ $plan->users_limit === -1 ? 'Unlimited' : $plan->users_limit }} team members</li>
                                <li><span class="tick"><x-icon name="check" :size="12"/></span> {{ $plan->forms_limit === -1 ? 'Unlimited' : $plan->forms_limit }} forms</li>
                                <li><span class="tick"><x-icon name="check" :size="12"/></span> {{ $plan->widgets_limit === -1 ? 'Unlimited' : $plan->widgets_limit }} widgets</li>
                                <li>
                                    <span class="tick"><x-icon name="check" :size="12"/></span> Meta sync
                                    @if(($plan->features['meta_sync'] ?? '') === 'realtime')
                                        <span style="font-size:11px;color:var(--green-700);font-weight:700">(real-time)</span>
                                    @endif
                                </li>
                                @foreach($plan->features ?? [] as $feature => $enabled)
                                    @if(is_bool($enabled))
                                        <li class="{{ $enabled ? '' : 'off' }}">
                                            <span class="{{ $enabled ? 'tick' : 'cross' }}"><x-icon :name="$enabled ? 'check' : 'x'" :size="11"/></span>
                                            {{ ucwords(str_replace('_', ' ', $feature)) }}
                                        </li>
                                    @endif
                                @endforeach
                            </ul>

                            @if($trialPlan && $plan->id === $trialPlan->id)
                                <a class="btn btn-primary" style="justify-content:center" href="{{ route('website.trial') }}">Start {{ $trialPlan->trial_price_label }} Trial <span class="arrow">→</span></a>
                            @elseif($isPro)
                                <a class="btn btn-ghost" style="justify-content:center" :href="'/billing/checkout/{{ $plan->slug }}?cycle=' + cycle">Get Started <span class="arrow">→</span></a>
                            @elseif($isFree)
                                <a class="btn btn-ghost" style="justify-content:center" href="{{ route('login') }}">Start Free</a>
                            @else
                                <a class="btn btn-ghost" style="justify-content:center" :href="'/billing/checkout/{{ $plan->slug }}?cycle=' + cycle">Get Started <span class="arrow">→</span></a>
                            @endif
                        </div>
                    @endforeach
                </div>

                <p class="sub" style="text-align:center;margin:44px auto 0">
                    All paid plans include: Pipeline view, Follow-ups, Call tracking, Import/Export
                </p>
            </div>
        </section>

        @if($trialPlan)
        <section class="final" style="border-radius:48px;margin:20px 24px;padding:80px 24px">
            <div style="position:relative;z-index:1">
                <span class="offer-tag">Limited Time Offer</span>
                <h2 style="margin-top:18px">Not sure? Try {{ $trialPlan->name }} for just <span class="serif">{{ $trialPlan->trial_price_label }}</span></h2>
                <p class="sub" style="margin:18px auto 0;max-width:520px">Full access to all {{ $trialPlan->name }} features for {{ $trialPlan->trial_days }} days. Cancel anytime — 100% money-back within 7 days.</p>
                <div class="hero-ctas" style="margin-top:32px">
                    <a class="btn btn-lime" href="{{ route('website.trial') }}">Start {{ $trialPlan->trial_price_label }} Trial Now <span class="arrow">→</span></a>
                </div>
            </div>
        </section>
        @endif

        <section class="faq">
            <div class="shell" style="text-align:center">
                <h2 style="margin-top:18px">Frequently Asked <span class="serif">Questions.</span></h2>
                <div class="faq-list" style="text-align:left">
                    @php
                        $faqs = [
                            [\App\Support\TrialOffer::text('What happens after the ₹99 trial ends?'), \App\Support\TrialOffer::text('After 30 days, you can continue at ₹1,999/month (Pro plan) or downgrade to Free. No automatic charges.')],
                            ['Can I cancel during the trial?', 'Yes! Cancel anytime. Full refund within 7 days if not satisfied.'],
                            ['What if I reach my lead limit?', 'Leads queue up. You get notified to upgrade. No leads are lost.'],
                            ['Do you offer annual discounts?', 'Yes! Annual plans save 17% (2 months free).'],
                            ['What payment methods do you accept?', 'UPI, Google Pay, PhonePe, cards, net banking, wallets via Razorpay.'],
                            ['Do you provide GST invoices?', 'Yes! Auto-generated GST invoices for every payment.'],
                        ];
                    @endphp
                    @foreach($faqs as [$q, $a])
                        <div class="faq-item">
                            <button class="faq-q">{{ $q }}<span class="fx">+</span></button>
                            <div class="faq-a"><p>{{ $a }}</p></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>
</x-website-layout>
