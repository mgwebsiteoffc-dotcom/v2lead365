<x-app-layout>
    <x-slot:title>Billing & Plans</x-slot:title>

    <div class="max-w-4xl mx-auto">
        <div class="mb-6">
            <h2 class="text-xl font-bold text-gray-800">⚙️ Settings</h2>
        </div>

        <!-- Nav -->
        <div class="flex gap-2 mb-6 overflow-x-auto">
            @foreach(['settings.index' => '🏢 Business', 'settings.team' => '👥 Team', 'settings.billing' => '💳 Billing'] as $route => $label)
                <a href="{{ route($route) }}"
                   class="px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors
                          {{ request()->routeIs($route) ? 'bg-blue-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <!-- Current Plan -->
        <div class="card p-6 mb-6 bg-gradient-to-r from-blue-50 to-indigo-50 border-blue-100">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-bold text-gray-800">Current Plan: {{ ucfirst($organization->plan) }}</h3>
                    <p class="text-sm text-gray-500 mt-0.5">
                        @if($organization->plan === 'free')
                            Free forever with basic features
                        @elseif($organization->plan_expires_at)
                            Valid until {{ $organization->plan_expires_at->format('d M Y') }}
                            ({{ $organization->plan_expires_at->diffForHumans() }})
                        @endif
                    </p>
                </div>
                <div class="text-right">
                    <p class="text-3xl font-bold text-gray-800">₹{{ number_format($currentPlan['price']) }}</p>
                    <p class="text-xs text-gray-400">per month</p>
                </div>
            </div>

            <!-- Usage -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-4">
                @php
                    $usageItems = [
                        ['label' => 'Leads', 'used' => $organization->leads_count, 'limit' => $currentPlan['leads_limit']],
                        ['label' => 'Team', 'used' => $organization->users()->count(), 'limit' => $currentPlan['users_limit']],
                        ['label' => 'Forms', 'used' => $organization->forms()->count(), 'limit' => $currentPlan['forms_limit']],
                        ['label' => 'Widgets', 'used' => $organization->widgets()->count(), 'limit' => $currentPlan['widgets_limit']],
                    ];
                @endphp
                @foreach($usageItems as $item)
                    @php
                        $limit = $item['limit'] === -1 ? '∞' : $item['limit'];
                        $percent = $item['limit'] > 0 ? min(100, ($item['used'] / $item['limit']) * 100) : 0;
                        $isNearLimit = $item['limit'] > 0 && $percent >= 80;
                    @endphp
                    <div class="bg-white rounded-lg p-3 border">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs text-gray-500">{{ $item['label'] }}</span>
                            <span class="text-xs font-medium {{ $isNearLimit ? 'text-red-600' : 'text-gray-700' }}">
                                {{ $item['used'] }}/{{ $limit }}
                            </span>
                        </div>
                        @if($item['limit'] > 0)
                            <div class="w-full bg-gray-100 rounded-full h-1.5">
                                <div class="h-1.5 rounded-full transition-all {{ $isNearLimit ? 'bg-red-500' : 'bg-blue-500' }}"
                                     style="width: {{ $percent }}%"></div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Plans Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            @foreach($plans as $key => $plan)
                @php $isCurrent = $organization->plan === $key; @endphp
                <div class="card p-5 {{ $isCurrent ? 'ring-2 ring-blue-500 border-blue-200' : '' }} {{ $key === 'pro' ? 'bg-blue-50 border-blue-100' : '' }}">
                    @if($key === 'pro')
                        <div class="text-center mb-2">
                            <span class="badge badge-blue text-xs">⭐ Most Popular</span>
                        </div>
                    @endif

                    <h4 class="font-bold text-gray-800 text-lg">{{ $plan['name'] }}</h4>
                    <div class="mt-2 mb-4">
                        <span class="text-3xl font-bold text-gray-800">₹{{ number_format($plan['price']) }}</span>
                        <span class="text-gray-400 text-sm">/mo</span>
                    </div>

                    <ul class="space-y-2 text-sm text-gray-600 mb-4">
                        <li class="flex items-center gap-2">
                            <span class="text-green-500">✓</span>
                            {{ $plan['leads_limit'] === -1 ? 'Unlimited' : number_format($plan['leads_limit']) }} leads
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="text-green-500">✓</span>
                            {{ $plan['users_limit'] === -1 ? 'Unlimited' : $plan['users_limit'] }} team members
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="text-green-500">✓</span>
                            {{ $plan['forms_limit'] === -1 ? 'Unlimited' : $plan['forms_limit'] }} forms
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="text-green-500">✓</span>
                            {{ $plan['widgets_limit'] === -1 ? 'Unlimited' : $plan['widgets_limit'] }} widgets
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="{{ $plan['whatsapp'] ? 'text-green-500' : 'text-gray-300' }}">{{ $plan['whatsapp'] ? '✓' : '✕' }}</span>
                            WhatsApp integration
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="{{ $plan['reports'] ? 'text-green-500' : 'text-gray-300' }}">{{ $plan['reports'] ? '✓' : '✕' }}</span>
                            Reports & analytics
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="text-green-500">✓</span>
                            Meta sync: {{ $plan['meta_sync'] }}
                        </li>
                    </ul>

                    @if($isCurrent)
                        <button class="w-full py-2 rounded-xl bg-gray-100 text-gray-500 text-sm font-medium cursor-default">
                            Current Plan
                        </button>
                    @elseif($plan['price'] > $currentPlan['price'])
                        <button class="w-full py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium transition-colors">
                            Upgrade
                        </button>
                    @else
                        <button class="w-full py-2 rounded-xl bg-gray-200 hover:bg-gray-300 text-gray-700 text-sm font-medium transition-colors">
                            Downgrade
                        </button>
                    @endif
                </div>
            @endforeach
        </div>

        <!-- FAQ -->
        <div class="card p-6">
            <h3 class="font-semibold text-gray-800 mb-4">❓ FAQs</h3>
            <div class="space-y-3" x-data="{ openFaq: null }">
                @foreach([
                    ['q' => 'Can I upgrade or downgrade at any time?', 'a' => 'Yes! You can change your plan at any time. When upgrading, you\'ll be charged the prorated difference. When downgrading, the new plan takes effect at the end of your current billing cycle.'],
                    ['q' => 'What happens when I reach my lead limit?', 'a' => 'When you reach your lead limit, new leads will still be captured but will be queued. You\'ll receive a notification to upgrade your plan. No leads are ever lost.'],
                    ['q' => 'Do you offer annual discounts?', 'a' => 'Yes! Annual plans come with 2 months free (save ~17%). Contact us for enterprise pricing.'],
                    ['q' => 'Can I try a paid plan for free?', 'a' => 'We offer a 14-day free trial on any paid plan. No credit card required.'],
                    ['q' => 'What payment methods do you accept?', 'a' => 'We accept all UPI apps, debit/credit cards, net banking, and wallets via Razorpay.'],
                ] as $index => $faq)
                    <div class="border border-gray-100 rounded-xl">
                        <button @click="openFaq = openFaq === {{ $index }} ? null : {{ $index }}"
                                class="w-full flex items-center justify-between p-4 text-left">
                            <span class="text-sm font-medium text-gray-700">{{ $faq['q'] }}</span>
                            <svg class="w-4 h-4 text-gray-400 transition-transform" :class="openFaq === {{ $index }} ? 'rotate-180' : ''"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div x-show="openFaq === {{ $index }}" x-transition class="px-4 pb-4">
                            <p class="text-sm text-gray-500">{{ $faq['a'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Support -->
        <div class="card p-6 mt-6 bg-green-50 border-green-100 text-center">
            <p class="text-sm text-green-700">
                Need help choosing a plan? 💬
                <a href="https://wa.me/917275013628" target="_blank" class="font-semibold underline">Chat with us on WhatsApp</a>
                or email
                <a href="mailto:support@leadflow.in" class="font-semibold underline">support@leadflow.in</a>
            </p>
        </div>
    </div>
</x-app-layout>