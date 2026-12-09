<x-app-layout>
    <x-slot:title>Checkout</x-slot:title>

    <div class="max-w-2xl mx-auto">
        <a href="{{ route('billing.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-4">
            ← Back to Plans
        </a>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Order Summary -->
            <div class="card p-6">
                <h3 class="font-semibold text-gray-800 mb-4"><x-icon name="file-text" class="h-4 w-4 inline" /> Order Summary</h3>

                <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 mb-4">
                    <h4 class="font-bold text-blue-800">{{ $plan->name }} Plan</h4>
                    <p class="text-sm text-blue-600">{{ ucfirst($cycle) }} billing</p>
                </div>

                <div class="space-y-2 text-sm">
                    <div class="flex justify-between text-gray-600">
                        <span>{{ $plan->name }} ({{ $cycle }})</span>
                        <span>₹{{ number_format($price / 1.18, 0) }}</span>
                    </div>
                    <div class="flex justify-between text-gray-600">
                        <span>GST (18%)</span>
                        <span>₹{{ number_format($price - ($price / 1.18), 0) }}</span>
                    </div>
                    <div class="flex justify-between font-bold text-gray-800 pt-2 border-t">
                        <span>Total</span>
                        <span>₹{{ number_format($price, 0) }}</span>
                    </div>
                </div>

                <div class="mt-4 space-y-2 text-xs text-gray-400">
                    @foreach([
                        $plan->leads_limit === -1 ? 'Unlimited leads' : number_format($plan->leads_limit) . ' leads',
                        $plan->users_limit === -1 ? 'Unlimited users' : $plan->users_limit . ' team members',
                        'Real-time Meta sync',
                        'All features included',
                        '14-day money-back guarantee',
                    ] as $feature)
                        <div class="flex items-center gap-2">
                            <span class="text-green-500"><x-icon name="check" class="h-4 w-4" /></span>
                            <span>{{ $feature }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Payment Form -->
            <div class="card p-6">
                <h3 class="font-semibold text-gray-800 mb-4"><x-icon name="credit-card" class="h-4 w-4 inline" /> Payment</h3>

                @if($price == 0)
                    <!-- Free plan -->
                    <p class="text-gray-500 text-sm">This is a free plan. No payment required.</p>
                @else
                    <!-- Prefill data -->
                    @php
                        $user = auth()->user();
                        $prefill = [
                            'name' => $org->name,
                            'email' => $org->email ?? $user->email ?? '',
                            'contact' => '91' . ($org->phone ?? $user->phone ?? ''),
                        ];
                    @endphp

                    <!-- Payment Options -->
                    <div class="space-y-3 mb-4">
                        <div class="bg-gray-50 rounded-xl p-3 text-xs text-gray-500">
                            <p class="font-medium text-gray-700 mb-1"><x-icon name="lightbulb" class="h-4 w-4 inline" /> Accepted Payment Methods</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach(['UPI', 'Net Banking', 'Credit Card', 'Debit Card', 'Wallets', 'EMI'] as $method)
                                    <span class="bg-white border border-gray-200 px-2 py-0.5 rounded font-medium">{{ $method }}</span>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Pay Button -->
                    <button id="rzp-button"
                            class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl transition-colors flex items-center justify-center gap-2">
                        <span>Pay ₹{{ number_format($price, 0) }}</span>
                        <span class="text-blue-200 text-sm">via Razorpay</span>
                    </button>

                    <!-- Hidden form for verification -->
                    @if($razorpayPlanId)
                        <form id="payment-form" method="POST" action="{{ route('billing.verify-subscription') }}" class="hidden">
                            @csrf
                            <input type="hidden" name="plan_slug" value="{{ $plan->slug }}">
                            <input type="hidden" name="billing_cycle" value="{{ $cycle }}">
                            <input type="hidden" name="razorpay_payment_id" id="rzp_payment_id">
                            <input type="hidden" name="razorpay_subscription_id" id="rzp_subscription_id">
                            <input type="hidden" name="razorpay_signature" id="rzp_signature">
                        </form>
                    @else
                        <form id="payment-form" method="POST" action="{{ route('billing.verify-payment') }}" class="hidden">
                            @csrf
                            <input type="hidden" name="plan_slug" value="{{ $plan->slug }}">
                            <input type="hidden" name="billing_cycle" value="{{ $cycle }}">
                            <input type="hidden" name="razorpay_payment_id" id="rzp_payment_id">
                            <input type="hidden" name="razorpay_order_id" id="rzp_order_id" value="{{ $order['id'] ?? '' }}">
                            <input type="hidden" name="razorpay_signature" id="rzp_signature">
                        </form>
                    @endif

                    <p class="text-center text-xs text-gray-400 mt-3">
                        <x-icon name="lock" class="h-4 w-4 inline" /> Secured by Razorpay. Your payment info is never stored on our servers.
                    </p>
                @endif
            </div>
        </div>
    </div>

    @if($price > 0)
        <!-- Razorpay Checkout Script -->
        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
        <script>
            const options = {
                key: '{{ config('leadflow.razorpay.key') }}',
                amount: {{ (int)($price * 100) }},
                currency: 'INR',
                name: 'Lead365 CRM',
                description: '{{ $plan->name }} Plan ({{ ucfirst($cycle) }})',
                image: '{{ asset('images/logo.png') }}',

                @if($order)
                order_id: '{{ $order['id'] ?? '' }}',
                @endif

                @if($razorpayPlanId)
                subscription_id: null, // Will be set after creating subscription
                @endif

                prefill: {
                    name: '{{ $prefill['name'] }}',
                    email: '{{ $prefill['email'] }}',
                    contact: '{{ $prefill['contact'] }}',
                },

                notes: {
                    organization_id: '{{ $org->id }}',
                    plan: '{{ $plan->slug }}',
                    cycle: '{{ $cycle }}',
                },

                theme: {
                    color: '#3B82F6',
                },

                handler: function(response) {
                    document.getElementById('rzp_payment_id').value = response.razorpay_payment_id;

                    @if($razorpayPlanId)
                    document.getElementById('rzp_subscription_id').value = response.razorpay_subscription_id || '';
                    @else
                    document.getElementById('rzp_order_id').value = response.razorpay_order_id || '{{ $order['id'] ?? '' }}';
                    @endif

                    document.getElementById('rzp_signature').value = response.razorpay_signature;
                    document.getElementById('payment-form').submit();
                },

                modal: {
                    ondismiss: function() {
                        console.log('Payment cancelled by user');
                    }
                },
            };

            const rzp = new Razorpay(options);

            document.getElementById('rzp-button').onclick = function(e) {
                rzp.open();
                e.preventDefault();
            };

            rzp.on('payment.failed', function(response) {
                alert('Payment failed: ' + response.error.description);
            });
        </script>
    @endif
</x-app-layout>