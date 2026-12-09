<x-app-layout>
    <x-slot:title>WhatsApp Wallet</x-slot:title>

    <div class="mb-6">
        <h2 class="text-xl font-bold text-gray-800"><x-icon name="wallet" class="h-4 w-4 inline" /> WhatsApp Wallet</h2>
        <p class="text-sm text-gray-500">Balance used to bill the "Send WhatsApp" automation action. Recharge any time via Razorpay, or ask your Lead365 account manager for a manual top-up.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <div class="card p-6">
            <p class="text-xs text-gray-500 uppercase tracking-wide">Available Balance</p>
            <p class="text-3xl font-bold text-gray-800 mt-1">₹{{ number_format($wallet->available_balance, 2) }}</p>
            @if($wallet->available_balance < $wallet->balance)
                <p class="text-xs text-orange-500 mt-1">₹{{ number_format($wallet->balance - $wallet->available_balance, 2) }} held for messages awaiting delivery confirmation.</p>
            @endif
        </div>

        <div class="card p-6" x-data="walletRecharge()">
            <p class="text-xs text-gray-500 uppercase tracking-wide mb-2">Recharge Wallet</p>

            <div class="flex flex-wrap gap-2 mb-3">
                @foreach([200, 500, 1000, 2000] as $preset)
                    <button type="button" @click="amount = {{ $preset }}"
                            :class="amount == {{ $preset }} ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-gray-600 border-gray-200 hover:border-blue-300'"
                            class="px-3 py-1.5 text-sm rounded-lg border font-medium">₹{{ $preset }}</button>
                @endforeach
            </div>

            <div class="flex items-center gap-2">
                <input type="number" x-model.number="amount" min="10" max="200000" step="1"
                       class="input-field" placeholder="Enter amount (₹)">
                <button type="button" @click="pay()" :disabled="loading || !amount || amount < 10"
                        :class="{ 'opacity-50 cursor-not-allowed': loading || !amount || amount < 10 }"
                        class="btn-primary whitespace-nowrap flex items-center gap-1">
                    <span x-show="!loading">Add Money</span>
                    <span x-show="loading">Processing…</span>
                </button>
            </div>
            <p x-show="error" x-text="error" class="text-xs text-red-500 mt-2"></p>
            <p class="text-xs text-gray-400 mt-2"><x-icon name="lock" class="h-4 w-4 inline" /> Secured by Razorpay. Minimum ₹10.</p>
        </div>
    </div>

    <!-- Recharge history -->
    <div class="card p-6 mb-6">
        <h3 class="font-semibold text-gray-800 mb-4">Recharge History</h3>
        <div class="divide-y divide-gray-100">
            @forelse($recharges as $payment)
                <div class="py-3 flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-700">Razorpay recharge{{ $payment->razorpay_payment_id ? ' — ' . $payment->razorpay_payment_id : '' }}</p>
                        <p class="text-xs text-gray-400">{{ $payment->created_at?->format('d M Y, h:i A') }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs px-2 py-0.5 rounded-lg
                            {{ $payment->status === 'captured' ? 'bg-green-50 text-green-600' : ($payment->status === 'failed' ? 'bg-red-50 text-red-600' : 'bg-yellow-50 text-yellow-600') }}">
                            {{ $payment->status === 'created' ? 'Pending' : ucfirst($payment->status) }}
                        </span>
                        <span class="font-medium text-gray-700">₹{{ number_format($payment->amount, 2) }}</span>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-400 py-4 text-center">No recharge attempts yet.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $recharges->links() }}</div>
    </div>

    <div class="card p-6">
        <h3 class="font-semibold text-gray-800 mb-4">Transaction History</h3>

        <div class="divide-y divide-gray-100">
            @forelse($transactions as $tx)
                <div class="py-3 flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-700">{{ $tx->description ?? ucfirst($tx->type) }}</p>
                        <p class="text-xs text-gray-400">{{ $tx->created_at?->format('d M Y, h:i A') }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs px-2 py-0.5 rounded-lg
                            {{ $tx->status === 'completed' ? 'bg-green-50 text-green-600' : ($tx->status === 'failed' ? 'bg-red-50 text-red-600' : 'bg-yellow-50 text-yellow-600') }}">
                            {{ ucfirst($tx->status) }}
                        </span>
                        <span class="font-medium {{ $tx->type === 'credit' ? 'text-green-600' : 'text-red-500' }}">
                            {{ $tx->type === 'credit' ? '+' : '-' }}₹{{ number_format($tx->amount, 2) }}
                        </span>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-400 py-4 text-center">No wallet activity yet.</p>
            @endforelse
        </div>

        <div class="mt-6">{{ $transactions->links() }}</div>
    </div>

    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
        function walletRecharge() {
            return {
                amount: 500,
                loading: false,
                error: '',

                pay() {
                    this.loading = true;
                    this.error = '';

                    fetch('{{ route('wallet.recharge-order') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ amount: this.amount }),
                    })
                        .then(r => r.json().then(data => ({ ok: r.ok, data })))
                        .then(({ ok, data }) => {
                            if (!ok || !data.success) {
                                this.error = data.message || 'Could not start payment.';
                                this.loading = false;
                                return;
                            }

                            const options = {
                                key: data.key,
                                amount: data.amount,
                                currency: 'INR',
                                name: 'Lead365 CRM',
                                description: 'WhatsApp Wallet Recharge',
                                order_id: data.order_id,
                                prefill: {
                                    name: @js(auth()->user()->name ?? ''),
                                    email: @js(auth()->user()->email ?? ''),
                                },
                                theme: { color: '#3B82F6' },
                                handler: (response) => {
                                    const form = document.createElement('form');
                                    form.method = 'POST';
                                    form.action = '{{ route('wallet.recharge-verify') }}';
                                    form.innerHTML = `
                                        @csrf
                                        <input type="hidden" name="payment_id" value="${data.payment_id}">
                                        <input type="hidden" name="razorpay_payment_id" value="${response.razorpay_payment_id}">
                                        <input type="hidden" name="razorpay_signature" value="${response.razorpay_signature}">
                                    `;
                                    document.body.appendChild(form);
                                    form.submit();
                                },
                                modal: {
                                    ondismiss: () => {
                                        this.loading = false;
                                        fetch('{{ route('wallet.recharge-failed') }}', {
                                            method: 'POST',
                                            headers: {
                                                'Content-Type': 'application/json',
                                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                                'Accept': 'application/json',
                                            },
                                            body: JSON.stringify({ payment_id: data.payment_id, reason: 'Checkout dismissed by user' }),
                                        });
                                    },
                                },
                            };

                            const rzp = new Razorpay(options);
                            rzp.on('payment.failed', (response) => {
                                this.loading = false;
                                fetch('{{ route('wallet.recharge-failed') }}', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                        'Accept': 'application/json',
                                    },
                                    body: JSON.stringify({ payment_id: data.payment_id, reason: response.error?.description || 'Payment failed' }),
                                });
                            });

                            rzp.open();
                            this.loading = false;
                        })
                        .catch(() => {
                            this.error = 'Something went wrong. Please try again.';
                            this.loading = false;
                        });
                },
            };
        }
    </script>
</x-app-layout>
