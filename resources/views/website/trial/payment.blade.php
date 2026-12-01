<x-website-layout>
    <x-slot:title>Complete Payment — {{ $trialPlan->trial_price_label }} Trial</x-slot:title>

    <div class="ld-site">
        <section class="trial-wrap">
            <div class="shell" style="max-width:520px">
                <div class="success-progress">
                    <div class="dot">&#10003;</div>
                    <div class="line"></div>
                    <div class="dot">2</div>
                    <div class="line" style="background:rgba(4,35,28,.15)"></div>
                    <div class="dot" style="background:rgba(4,35,28,.1);color:var(--muted)">3</div>
                </div>

                <div class="info-card" style="padding:32px">
                    <h2 style="font-size:20px;font-weight:800;color:var(--green-950);text-align:center;margin-bottom:24px">Complete Your {{ $trialPlan->trial_price_label }} Trial</h2>

                    <div class="trial-summary" style="padding:20px;border-radius:16px;margin-bottom:24px">
                        <div class="head" style="margin-bottom:2px">
                            <h3 style="font-size:16px;font-weight:800">{{ $trialPlan->name }} Plan — {{ $trialPlan->trial_days }} Day Trial</h3>
                            <span style="font-size:22px;font-weight:800">{{ $trialPlan->trial_price_label }}</span>
                        </div>
                        <p style="font-size:13px;color:rgba(246,244,236,.75);position:relative">Full access to all {{ $trialPlan->name }} features</p>
                    </div>

                    <div style="display:grid;gap:8px;margin-bottom:20px;font-size:13.5px;color:var(--muted)">
                        <div class="order-line"><span>Name</span><span style="font-weight:600;color:var(--green-950)">{{ $trialData['name'] }}</span></div>
                        <div class="order-line"><span>Phone</span><span style="font-weight:600;color:var(--green-950)">+91 {{ $trialData['phone'] }}</span></div>
                        <div class="order-line"><span>Business</span><span style="font-weight:600;color:var(--green-950)">{{ $trialData['business_name'] }}</span></div>
                    </div>

                    <div style="border-top:1px solid rgba(4,35,28,.1);padding-top:14px;margin-bottom:20px">
                        <div class="order-line"><span>Subtotal</span><span>₹{{ number_format($trialPlan->trial_price / 1.18, 2) }}</span></div>
                        <div class="order-line"><span>GST (18%)</span><span>₹{{ number_format($trialPlan->trial_price - $trialPlan->trial_price / 1.18, 2) }}</span></div>
                        <div class="order-line total"><span>Total</span><span>{{ $trialPlan->trial_price_label }}</span></div>
                    </div>

                    <div style="margin-bottom:20px">
                        <p style="font-size:12px;color:var(--muted);font-weight:600;margin-bottom:8px">Accepted Payment Methods:</p>
                        <div class="pay-methods" style="margin:0">
                            @foreach(['UPI', 'Google Pay', 'PhonePe', 'Cards', 'Net Banking', 'Wallets'] as $method)
                                <span>{{ $method }}</span>
                            @endforeach
                        </div>
                    </div>

                    <button id="rzp-button" class="btn btn-lime btn-block" style="font-size:16px;padding:16px">
                        Pay {{ $trialPlan->trial_price_label }} &amp; Start Trial
                    </button>

                    <p style="text-align:center;font-size:12px;color:var(--muted);margin-top:12px">
                        Secured by Razorpay. 100% money-back guarantee within 7 days.
                    </p>
                </div>

                <div class="trust-row">
                    <span>256-bit SSL</span>
                    <span>Razorpay Secured</span>
                    <span>Money-back Guarantee</span>
                </div>

                <form id="payment-form" method="POST" action="{{ route('website.trial.verify') }}" style="display:none">
                    @csrf
                    <input type="hidden" name="razorpay_payment_id" id="rzp_payment_id">
                    <input type="hidden" name="razorpay_order_id" id="rzp_order_id" value="{{ $order['id'] ?? '' }}">
                    <input type="hidden" name="razorpay_signature" id="rzp_signature">
                </form>
            </div>
        </section>
    </div>

    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
        const options = {
            key: '{{ config("lead365.razorpay.key") }}',
            amount: {{ (int) round($trialPlan->trial_price * 100) }},
            currency: 'INR',
            name: 'Lead365 CRM',
            description: @js($trialPlan->name . ' Plan Trial — ' . $trialPlan->trial_days . ' Days'),
            image: '{{ asset("images/logo.png") }}',
            order_id: '{{ $order["id"] ?? "" }}',
            prefill: {
                name: '{{ $trialData["name"] }}',
                email: '{{ $trialData["email"] ?? "" }}',
                contact: '+91{{ $trialData["phone"] }}',
            },
            notes: {
                type: 'trial',
                business: '{{ $trialData["business_name"] }}',
            },
            theme: { color: '#0E5C48' },
            handler: function(response) {
                document.getElementById('rzp_payment_id').value = response.razorpay_payment_id;
                document.getElementById('rzp_order_id').value = response.razorpay_order_id;
                document.getElementById('rzp_signature').value = response.razorpay_signature;
                document.getElementById('payment-form').submit();
            },
            modal: {
                ondismiss: function() { console.log('Payment cancelled'); }
            },
        };

        const rzp = new Razorpay(options);

        document.getElementById('rzp-button').onclick = function(e) {
            rzp.open();
            e.preventDefault();
        };

        rzp.on('payment.failed', function(resp) {
            alert('Payment failed: ' + resp.error.description);
        });
    </script>
</x-website-layout>
