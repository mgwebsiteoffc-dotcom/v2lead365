<x-app-layout>
    <x-slot:title>Billing & Plans</x-slot:title>

    <div class="mb-6">
        <h2 class="page-title flex items-center gap-2"><x-icon name="wallet" class="h-5 w-5 text-blue-600" /> Billing &amp; Plans</h2>
        <p class="text-gray-500 text-sm">Manage your subscription and payment history</p>
    </div>

    @if(session('warning'))
        <div class="mb-6 rounded-2xl border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-700">
            <strong class="font-semibold">Action needed:</strong>
            <span class="block mt-1">{{ session('warning') }}</span>
        </div>
    @endif

    <!-- Current Plan Banner -->
    @if($currentSubscription && $currentSubscription->isActive())
        <div class="card p-6 mb-6 bg-gradient-to-r from-blue-600 to-indigo-600 text-white">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <h3 class="text-xl font-bold text-white">{{ $currentSubscription->plan->name }} Plan</h3>
                        <span class="bg-white/20 text-white text-xs px-2 py-0.5 rounded-full">Active</span>
                    </div>
                    <p class="text-blue-100 text-sm">
                        {{ ucfirst($currentSubscription->billing_cycle) }} billing •
                        Renews {{ $currentSubscription->current_period_end?->format('d M Y') }}
                        ({{ $currentSubscription->daysUntilRenewal() }} days)
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <div class="text-right">
                        <p class="text-2xl font-bold">
                            ₹{{ number_format(
                                $currentSubscription->billing_cycle === 'annual'
                                    ? $currentSubscription->plan->annual_price
                                    : $currentSubscription->plan->monthly_price,
                                0
                            ) }}
                        </p>
                        <p class="text-blue-100 text-xs">per {{ $currentSubscription->billing_cycle === 'annual' ? 'year' : 'month' }}</p>
                    </div>
                    <a href="{{ route('billing.checkout', ['slug' => $currentSubscription->plan->slug, 'cycle' => $currentSubscription->billing_cycle]) }}"
                       class="bg-white text-blue-700 hover:bg-blue-50 text-xs font-semibold px-3 py-1.5 rounded-lg">
                        Renew Now
                    </a>
                    <div x-data="{ showCancel: false }">
                        <button @click="showCancel = true"
                                class="bg-white/10 hover:bg-white/20 text-white text-xs px-3 py-1.5 rounded-lg">
                            Cancel Plan
                        </button>
                        <!-- Cancel modal -->
                        <div x-show="showCancel" x-cloak x-transition class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
                            <div class="bg-white rounded-2xl p-6 max-w-md w-full mx-4">
                                <h4 class="text-lg font-bold text-gray-800 mb-2">Cancel Subscription?</h4>
                                <p class="text-sm text-gray-500 mb-4">
                                    You'll continue to have access until {{ $currentSubscription->current_period_end?->format('d M Y') }}. After that, you'll be downgraded to the Free plan.
                                </p>
                                <div class="flex gap-3">
                                    <form method="POST" action="{{ route('billing.cancel') }}" class="flex-1">
                                        @csrf
                                        <input type="hidden" name="cancel_at_end" value="1">
                                        <button type="submit" class="w-full py-2 bg-red-600 text-white rounded-xl text-sm font-medium hover:bg-red-700">
                                            Cancel at Period End
                                        </button>
                                    </form>
                                    <button @click="showCancel = false" class="flex-1 py-2 bg-gray-100 text-gray-700 rounded-xl text-sm font-medium">
                                        Keep Plan
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Usage -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-4">
                @php
                    $limits = $currentSubscription->plan;
                    $usages = [
                        ['Leads', $org->leads_count, $limits->leads_limit],
                        ['Team', $org->users()->count(), $limits->users_limit],
                        ['Forms', $org->forms()->count(), $limits->forms_limit],
                        ['Widgets', $org->widgets()->count(), $limits->widgets_limit],
                    ];
                @endphp
                @foreach($usages as [$label, $used, $limit])
                    @php
                        $pct = $limit > 0 ? min(100, ($used / $limit) * 100) : 0;
                        $near = $limit > 0 && $pct >= 80;
                    @endphp
                    <div class="bg-white/10 rounded-lg p-3">
                        <div class="flex justify-between text-xs mb-1">
                            <span>{{ $label }}</span>
                            <span>{{ $used }}/{{ $limit === -1 ? '∞' : $limit }}</span>
                        </div>
                        @if($limit > 0)
                            <div class="w-full bg-white/20 rounded-full h-1.5">
                                <div class="h-1.5 rounded-full {{ $near ? 'bg-yellow-400' : 'bg-white' }}"
                                     style="width: {{ $pct }}%"></div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @elseif($org->plan === 'free')
        <div class="card p-5 mb-6 bg-yellow-50 border-yellow-200">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="font-semibold text-yellow-800">You're on the Free Plan</h3>
                    <p class="text-sm text-yellow-600 mt-0.5">Upgrade to unlock more leads, team members, and features</p>
                </div>
                <a href="#plans" class="btn-primary btn-sm">Upgrade Now →</a>
            </div>
        </div>
    @endif

    <!-- Plans Grid -->
    <div id="plans" class="mb-8" x-data="{ cycle: 'monthly' }">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-semibold text-gray-800 text-base">Available Plans</h3>

            <!-- Billing Cycle Toggle -->
            <div class="flex items-center gap-2 bg-gray-100 rounded-xl p-1">
                <button @click="cycle = 'monthly'"
                        :class="cycle === 'monthly' ? 'bg-white shadow text-gray-800' : 'text-gray-500'"
                        class="px-4 py-1.5 rounded-lg text-sm font-medium transition-all">Monthly</button>
                <button @click="cycle = 'annual'"
                        :class="cycle === 'annual' ? 'bg-white shadow text-gray-800' : 'text-gray-500'"
                        class="px-4 py-1.5 rounded-lg text-sm font-medium transition-all">
                    Annual <span class="text-green-600 text-xs font-semibold">Save 17%</span>
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($plans as $plan)
                @php $isCurrent = $org->plan === $plan->plan_key; @endphp
                <div class="card p-5 flex flex-col {{ $plan->slug === 'pro' ? 'ring-2 ring-blue-500' : '' }}">
                    @if($plan->slug === 'pro')
                        <div class="text-center mb-2">
                            <span class="badge badge-blue text-xs"><x-icon name="star" class="h-4 w-4 inline" /> Most Popular</span>
                        </div>
                    @endif

                    <h4 class="font-bold text-gray-800 text-lg">{{ $plan->name }}</h4>
                    <p class="text-xs text-gray-400 mt-0.5 mb-3">{{ $plan->description }}</p>

                    <!-- Price -->
                    <div class="mb-4">
                        <div x-show="cycle === 'monthly'">
                            <span class="text-3xl font-bold text-gray-800">{{ $plan->formatted_monthly_price }}</span>
                            <span class="text-gray-400 text-sm">/month</span>
                        </div>
                        <div x-show="cycle === 'annual'">
                            <span class="text-3xl font-bold text-gray-800">{{ $plan->formatted_annual_price }}</span>
                            <span class="text-gray-400 text-sm">/year</span>
                            @if($plan->annual_savings > 0)
                                <p class="text-green-600 text-xs mt-0.5">Save ₹{{ number_format($plan->annual_savings, 0) }}/year</p>
                            @endif
                        </div>
                    </div>

                    <!-- Features -->
                    <ul class="space-y-2 text-sm flex-1 mb-4">
                        <li class="flex items-center gap-2 text-gray-600">
                            <span class="text-green-500"><x-icon name="check" class="h-4 w-4" /></span>
                            {{ $plan->leads_limit === -1 ? 'Unlimited' : number_format($plan->leads_limit) }} leads
                        </li>
                        <li class="flex items-center gap-2 text-gray-600">
                            <span class="text-green-500"><x-icon name="check" class="h-4 w-4" /></span>
                            {{ $plan->users_limit === -1 ? 'Unlimited' : $plan->users_limit }} users
                        </li>
                        <li class="flex items-center gap-2 text-gray-600">
                            <span class="text-green-500"><x-icon name="check" class="h-4 w-4" /></span>
                            {{ $plan->forms_limit === -1 ? 'Unlimited' : $plan->forms_limit }} forms
                        </li>
                        <li class="flex items-center gap-2 text-gray-600">
                            <span class="text-green-500"><x-icon name="check" class="h-4 w-4" /></span>
                            {{ $plan->widgets_limit === -1 ? 'Unlimited' : $plan->widgets_limit }} widgets
                        </li>

                        @foreach($plan->features ?? [] as $feature => $value)
                            @if(is_bool($value))
                                <li class="flex items-center gap-2 {{ $value ? 'text-gray-600' : 'text-gray-300 line-through' }}">
                                    <span class="{{ $value ? 'text-green-500' : 'text-gray-300' }}"><x-icon :name="$value ? 'check' : 'x'" class="h-4 w-4 inline" /></span>
                                    {{ ucwords(str_replace('_', ' ', $feature)) }}
                                </li>
                            @endif
                        @endforeach
                    </ul>

                    @if($isCurrent)
                        @if($plan->monthly_price > 0)
                            <a x-bind:href="'/billing/checkout/{{ $plan->slug }}?cycle=' + cycle"
                               class="w-full py-2.5 bg-green-600 hover:bg-green-700 text-white rounded-xl text-sm font-medium text-center block transition-colors">
                                Renew Early →
                            </a>
                        @else
                            <button class="w-full py-2.5 bg-gray-100 text-gray-500 rounded-xl text-sm font-medium cursor-default">
                                <x-icon name="check" class="h-4 w-4 inline" /> Current Plan
                            </button>
                        @endif
                    @elseif($plan->monthly_price == 0)
                        <span class="w-full py-2.5 bg-gray-50 text-gray-400 rounded-xl text-sm font-medium text-center block">
                            Free Forever
                        </span>
                    @else
                        <div>
                            <a x-bind:href="'/billing/checkout/{{ $plan->slug }}?cycle=' + cycle"
                               class="w-full py-2.5 {{ $plan->slug === 'pro' ? 'bg-blue-600 hover:bg-blue-700' : 'bg-gray-800 hover:bg-gray-900' }} text-white rounded-xl text-sm font-medium text-center block transition-colors">
                                {{ $org->plan !== 'free' && $plan->monthly_price > 0 ? 'Switch Plan' : 'Upgrade' }} →
                            </a>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <!-- Add-ons (paid extras on top of the plan) — catalogue lives in Super Admin → Add-ons -->
    @php
        $addons = \App\Support\AddonCatalog::all();
        $canBuyAddon = auth()->user()->role === 'admin';
    @endphp
    @if ($addons !== [])
        <div class="card mb-6">
            <div class="p-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-2">
                <h3 class="flex items-center gap-2 font-semibold text-gray-800">
                    <x-icon name="megaphone" class="h-4 w-4 text-amber-500" /> Add-ons
                    <span class="text-xs font-normal text-gray-500">Paid extras you can add to any plan — no upgrade needed</span>
                </h3>
                <a href="{{ route('marketplace.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-blue-600 hover:text-blue-700">
                    Browse the marketplace <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>
            <div class="divide-y divide-gray-50">
                @foreach ($addons as $key => $addon)
                    @php
                        $state = $org->addonState($key);
                        $enabled = $state['enabled'] === true;
                        $inPlan = $org->planIncludesAddon($key);
                        $requestedAt = $org->addonRequestedAt($key);
                        $expiresAt = $org->addonExpiresAt($key);
                        $price = '₹' . number_format((float) ($addon['price'] ?? 0));
                    @endphp
                    <div class="p-4 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex text-gray-400"><x-icon :name="$addon['icon'] ?? 'package'" class="h-4 w-4" /></span>
                                <p class="font-medium text-gray-800">{{ $addon['label'] ?? ucfirst($key) }}</p>
                                <span class="text-sm font-semibold text-gray-900">{{ $price }}<span class="font-normal text-gray-500">/{{ $addon['period'] ?? 'month' }}</span></span>
                                @if ($inPlan)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-200">Included in your plan</span>
                                @elseif ($enabled)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-200"><x-icon name="check" class="h-3 w-3" /> Active{{ $expiresAt ? ' · renews ' . $expiresAt->format('d M Y') : '' }}</span>
                                @elseif (!empty($state['expired']))
                                    <span class="inline-flex items-center gap-1 rounded-full bg-red-50 px-2 py-0.5 text-xs font-medium text-red-700 ring-1 ring-inset ring-red-200">Expired {{ $expiresAt?->format('d M Y') }}</span>
                                @elseif ($requestedAt)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-200">Requested — pending</span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-500"><x-icon name="lock" class="h-3 w-3" /> Not active</span>
                                @endif
                            </div>
                            <p class="mt-1 text-sm text-gray-500">{{ $addon['summary'] ?? '' }}</p>
                        </div>
                        <div class="flex-shrink-0">
                            @if ($inPlan || $enabled)
                                <a href="{{ route('marketplace.index') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                                    Manage <x-icon name="arrow-right" class="h-4 w-4" />
                                </a>
                            @elseif ($canBuyAddon)
                                <a href="{{ route('marketplace.index') }}#{{ $key }}" class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                                    <x-icon name="bolt" class="h-4 w-4" /> Buy for {{ $price }}
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Payment History -->
    @if($payments->isNotEmpty())
        <div class="card mb-6">
            <div class="p-4 border-b border-gray-100">
                <h3 class="flex items-center gap-2 font-semibold text-gray-800"><x-icon name="credit-card" class="h-4 w-4 text-gray-400" /> Payment History</h3>
            </div>
            <div class="divide-y divide-gray-50">
                @foreach($payments as $payment)
                    <div class="p-4 flex items-center justify-between">
                        <div>
                            <p class="font-medium text-gray-800">{{ $payment->description }}</p>
                            <p class="text-xs text-gray-400">
                                {{ $payment->razorpay_payment_id }}
                                • {{ $payment->paid_at?->format('d M Y') }}
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="font-semibold text-gray-800">{{ $payment->formatted_amount }}</span>
                            <span class="badge badge-{{ $payment->status === 'captured' ? 'green' : 'red' }} text-xs">
                                {{ ucfirst($payment->status) }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Invoices -->
    @if($invoices->isNotEmpty())
        <div class="card">
            <div class="p-4 border-b border-gray-100">
                <h3 class="flex items-center gap-2 font-semibold text-gray-800"><x-icon name="receipt" class="h-4 w-4 text-gray-400" /> Invoices</h3>
            </div>
            <div class="divide-y divide-gray-50">
                @foreach($invoices as $invoice)
                    <div class="p-4 flex items-center justify-between">
                        <div>
                            <p class="font-medium text-gray-800">{{ $invoice->invoice_number }}</p>
                            <p class="text-xs text-gray-400">
                                {{ $invoice->plan_name }} Plan •
                                {{ $invoice->issued_at?->format('d M Y') }}
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="font-semibold text-gray-800">{{ $invoice->formatted_total }}</span>
                            <a href="{{ route('billing.invoice', $invoice) }}"
                               class="text-blue-600 hover:text-blue-800 text-xs">View</a>
                            <a href="{{ route('billing.download-invoice', $invoice) }}"
                               class="text-gray-500 hover:text-gray-700 text-xs"><x-icon name="download" class="h-4 w-4 inline" /> PDF</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</x-app-layout>