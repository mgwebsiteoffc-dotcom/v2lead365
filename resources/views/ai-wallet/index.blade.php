<x-app-layout>
    <x-slot:title>AI Wallet</x-slot:title>

    <div class="mb-6">
        <h2 class="text-xl font-bold text-gray-800"><x-icon name="sparkles" class="h-4 w-4 inline" /> AI Wallet</h2>
        <p class="text-sm text-gray-500">Prepaid balance for every AI feature — hot-lead reply drafts, auto-replies, qualification, Call Intelligence, knowledge indexing and AI creative. Add money first; each usage is deducted and listed below.</p>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <div class="card p-6">
            <p class="text-xs text-gray-500 uppercase tracking-wide">Available AI Balance</p>
            <p class="text-3xl font-bold text-gray-800 mt-1">₹{{ number_format((float) $wallet->balance, 2) }}</p>
            @php
                $low = (float) $wallet->balance < (float) config('whatify.ai.low_balance_alert', 10);
            @endphp
            <p class="text-xs mt-1 {{ $low ? 'text-orange-500' : 'text-gray-400' }}">
                @if($low)
                    Balance is low — AI agents pause when a charge cannot be covered. Top up to continue.
                @else
                    Covers the next AI charges at the current rate.
                @endif
            </p>
        </div>

        <div class="card p-6">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs text-gray-500 uppercase tracking-wide">Total Added</p>
                    <p class="text-2xl font-bold text-green-600 mt-1">+₹{{ number_format($totals['added'], 2) }}</p>
                    <p class="text-xs text-gray-500 uppercase tracking-wide mt-3">Total AI Usage</p>
                    <p class="text-2xl font-bold text-gray-800 mt-1">−₹{{ number_format($totals['used'], 2) }}</p>
                </div>
                <div class="text-right text-xs text-gray-500">
                    <p>{{ number_format($totals['prompts'] + $totals['completions']) }} tokens processed</p>
                    @if($totals['failed'] > 0)
                        <p class="text-red-500 mt-1">{{ $totals['failed'] }} charge(s) declined for low balance</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="card p-6" x-data="aiWalletRecharge()">
            <p class="text-xs text-gray-500 uppercase tracking-wide mb-2">Add Money</p>

            <div class="flex flex-wrap gap-2 mb-3">
                @foreach(config('whatify.ai.presets', [200, 500, 1000, 2000]) as $preset)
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
            <p class="text-xs text-gray-400 mt-2"><x-icon name="lock" class="h-4 w-4 inline" /> Secured by Razorpay. Minimum ₹10. Need a manual top-up? Contact the Lead365 team.</p>
        </div>
    </div>

    @if($usage->isNotEmpty())
        <div class="card p-6 mb-6">
            <h3 class="text-base font-semibold text-gray-800 mb-4">AI Usage by Feature</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-gray-500 uppercase tracking-wide border-b border-gray-100">
                            <th class="py-2 pr-4 font-medium">Feature</th>
                            <th class="py-2 pr-4 font-medium">Charges</th>
                            <th class="py-2 pr-4 font-medium">Tokens (in / out)</th>
                            <th class="py-2 font-medium text-right">Spent</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $maxSpend = (float) $usage->max('total') ?: 1;
                        @endphp
                        @foreach($usage as $row)
                            <tr class="border-b border-gray-50 last:border-0">
                                <td class="py-2 pr-4 text-gray-700">{{ \App\Models\AiWalletTransaction::FEATURES[$row->feature] ?? ucwords(str_replace('_', ' ', $row->feature)) }}</td>
                                <td class="py-2 pr-4 text-gray-600">{{ $row->agg_count }}</td>
                                <td class="py-2 pr-4 text-gray-600">{{ number_format((int) $row->prompts) }} / {{ number_format((int) $row->completions) }}</td>
                                <td class="py-2 text-right">
                                    <div class="flex items-center justify-end gap-3">
                                        <div class="hidden md:block h-1.5 w-24 rounded-full bg-gray-100 overflow-hidden">
                                            <div class="h-full bg-blue-600 rounded-full" style="width: {{ (int) round(((float) $row->total / $maxSpend) * 100) }}%"></div>
                                        </div>
                                        <span class="font-medium text-gray-800">₹{{ number_format((float) $row->total, 2) }}</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Full ledger -->
    <div class="card p-6 mb-6">
        <h3 class="text-base font-semibold text-gray-800 mb-4">Transaction Ledger</h3>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-gray-500 uppercase tracking-wide border-b border-gray-100">
                        <th class="py-2 pr-4 font-medium">Date</th>
                        <th class="py-2 pr-4 font-medium">Description</th>
                        <th class="py-2 pr-4 font-medium">Feature</th>
                        <th class="py-2 pr-4 font-medium">Provider / Model</th>
                        <th class="py-2 pr-4 font-medium text-right">Tokens</th>
                        <th class="py-2 pr-4 font-medium text-right">Amount</th>
                        <th class="py-2 pr-4 font-medium text-right">Balance after</th>
                        <th class="py-2 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $tx)
                        @php
                            $credit = (float) $tx->amount >= 0;
                        @endphp
                        <tr class="border-b border-gray-50 last:border-0 {{ $tx->status === 'failed' ? 'opacity-70' : '' }}">
                            <td class="py-2 pr-4 text-gray-500 whitespace-nowrap">{{ $tx->created_at?->format('d M Y, h:i A') }}</td>
                            <td class="py-2 pr-4 text-gray-700 max-w-xs">
                                <p class="truncate">{{ $tx->description ?: ucfirst($tx->type) }}</p>
                                @if($tx->reference_type && $tx->status !== 'failed')
                                    <p class="text-xs text-gray-400">{{ $tx->reference_type }} #{{ $tx->reference_id }}@if($tx->user) · by {{ $tx->user->name }}@endif</p>
                                @endif
                            </td>
                            <td class="py-2 pr-4 text-gray-600">{{ $tx->featureLabel() }}</td>
                            <td class="py-2 pr-4 text-gray-600 text-xs">
                                @if($tx->provider || $tx->model)
                                    {{ ucwords((string) $tx->provider) }}@if($tx->model) · {{ $tx->model }}@endif
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="py-2 pr-4 text-right text-gray-600 text-xs">
                                @if((int) $tx->prompt_tokens + (int) $tx->completion_tokens > 0)
                                    {{ (int) $tx->prompt_tokens }} / {{ (int) $tx->completion_tokens }}
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="py-2 pr-4 text-right font-medium {{ $credit ? 'text-green-600' : 'text-red-500' }}">
                                {{ $credit ? '+' : '' }}₹{{ number_format(abs((float) $tx->amount), 2) }}
                            </td>
                            <td class="py-2 pr-4 text-right text-gray-700">₹{{ number_format((float) $tx->balance_after, 2) }}</td>
                            <td class="py-2">
                                <span class="text-xs px-2 py-0.5 rounded-lg {{ $tx->status === 'completed' ? 'bg-green-50 text-green-600' : 'bg-red-50 text-red-600' }}">{{ ucfirst($tx->status) }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-6 text-center text-gray-400">No AI transactions yet. Add money to start using AI features.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $transactions->links() }}</div>
    </div>

    <!-- Recharge history -->
    <div class="card p-6">
        <h3 class="text-base font-semibold text-gray-800 mb-4">Top-up History</h3>
        <div class="divide-y divide-gray-100">
            @forelse($recharges as $payment)
                <div class="py-3 flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-700">Razorpay top-up{{ $payment->razorpay_payment_id ? ' — ' . $payment->razorpay_payment_id : '' }}</p>
                        <p class="text-xs text-gray-400">{{ $payment->created_at?->format('d M Y, h:i A') }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs px-2 py-0.5 rounded-lg {{ $payment->status === 'captured' ? 'bg-green-50 text-green-600' : ($payment->status === 'failed' ? 'bg-red-50 text-red-600' : 'bg-yellow-50 text-yellow-600') }}">
                            {{ $payment->status === 'created' ? 'Pending' : ucfirst($payment->status) }}
                        </span>
                        <span class="font-medium text-gray-700">₹{{ number_format((float) $payment->amount, 2) }}</span>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-400 py-4 text-center">No top-ups yet.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $recharges->links() }}</div>
    </div>

    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
        function aiWalletRecharge() {
            return {
                amount: 500,
                loading: false,
                error: '',

                pay() {
                    this.loading = true;
                    this.error = '';

                    fetch('{{ route('ai-wallet.recharge-order') }}', {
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
                                description: 'AI Wallet Top-up',
                                order_id: data.order_id,
                                prefill: {
                                    name: @js(auth()->user()->name ?? ''),
                                    email: @js(auth()->user()->email ?? ''),
                                },
                                theme: { color: '#3B82F6' },
                                handler: (response) => {
                                    const form = document.createElement('form');
                                    form.method = 'POST';
                                    form.action = '{{ route('ai-wallet.recharge-verify') }}';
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
                                        fetch('{{ route('ai-wallet.recharge-failed') }}', {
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
                                fetch('{{ route('ai-wallet.recharge-failed') }}', {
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
