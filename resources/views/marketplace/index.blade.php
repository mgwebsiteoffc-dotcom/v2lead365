<x-app-layout>
    <x-slot:title>Add-ons marketplace</x-slot:title>

    <div class="mx-auto max-w-6xl py-6" x-data="marketplace()" x-cloak>
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Add-ons marketplace</h1>
                <p class="mt-1 text-sm text-gray-500">Buy the extras your business actually needs — WhatsApp Ads, AI Chat, AI Lead Qualification and more — on top of any plan. No upgrade required.</p>
            </div>
            <a href="{{ route('billing.index') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <x-icon name="credit-card" class="h-4 w-4" /> Billing & plans
            </a>
        </div>

        @if(session('success'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif

        {{-- Active add-ons and purchase history --}}
        <div class="mb-8 grid grid-cols-1 gap-6 {{ $purchases->isEmpty() ? '' : 'lg:grid-cols-3' }}">
            <div class="card {{ $purchases->isEmpty() ? '' : 'lg:col-span-2' }}">
                <div class="border-b border-gray-100 p-4">
                    <h3 class="flex items-center gap-2 font-semibold text-gray-800"><x-icon name="check-circle" class="h-4 w-4 text-emerald-500" /> Your add-ons</h3>
                </div>
                <div class="divide-y divide-gray-50">
                    @forelse($items as $key => $item)
                        @continue(! $item['active'] && ! $item['included_in_plan'])
                        <div class="flex flex-col gap-2 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-800">{{ $item['label'] }}</p>
                                <p class="text-xs text-gray-500">
                                    @if($item['included_in_plan'])
                                        Included in your {{ ucfirst($organization->plan ?: 'current') }} plan — no extra charge
                                    @elseif($item['expires_at'])
                                        Active · renews {{ $item['expires_at']->format('d M Y') }}
                                    @else
                                        Active
                                    @endif
                                </p>
                            </div>
                            <a href="{{ $item['url'] ?? route('marketplace.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-blue-600 hover:text-blue-700">Open <x-icon name="arrow-right" class="h-4 w-4" /></a>
                        </div>
                    @empty
                        <p class="p-4 text-sm text-gray-500">No add-ons yet — pick one below.</p>
                    @endforelse
                </div>
            </div>
            @if ($purchases->isNotEmpty())
            <div class="card">
                <div class="border-b border-gray-100 p-4">
                    <h3 class="flex items-center gap-2 font-semibold text-gray-800"><x-icon name="receipt" class="h-4 w-4 text-gray-400" /> Purchase history</h3>
                </div>
                <div class="divide-y divide-gray-50">
                    @forelse($purchases as $purchase)
                        <div class="flex items-center justify-between gap-2 p-4">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-gray-800">{{ $purchase->description }}</p>
                                <p class="text-xs text-gray-500">{{ $purchase->created_at->format('d M Y') }} · {{ $purchase->status }}</p>
                            </div>
                            <span class="text-sm font-semibold text-gray-900">₹{{ number_format((float) $purchase->amount) }}</span>
                        </div>
                    @empty
                        <p class="p-4 text-sm text-gray-500">No purchases yet — add-ons you buy will show up here.</p>
                    @endforelse
                </div>
            </div>
            @endif
        </div>

        {{-- Catalogue cards --}}
        <h2 class="mb-4 text-lg font-semibold text-gray-800">Available add-ons</h2>
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
            @foreach($items as $key => $item)
                @php
                    $priceLabel = '₹' . number_format((float) ($item['price'] ?? 0)) . ($item['period'] === 'year' ? '/year' : ($item['period'] === 'one_time' ? ' once' : '/month'));
                    $cta = $item['included_in_plan'] ? 'included' : ($item['active'] ? 'active' : ($item['expired'] ?? false ? 'renew' : 'buy'));
                @endphp
                <div id="{{ $key }}" class="card flex flex-col p-6 {{ !empty($item['popular']) ? 'ring-2 ring-blue-500' : '' }}">
                    <div class="mb-4 flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600"><x-icon :name="$item['icon'] ?? 'package'" class="h-6 w-6" /></span>
                            <div>
                                <h3 class="font-semibold text-gray-800">{{ $item['label'] }}</h3>
                                @if(!empty($item['popular']))
                                    <span class="inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700 ring-1 ring-inset ring-amber-200">Popular</span>
                                @endif
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-xl font-bold text-gray-900">{{ $priceLabel }}</p>
                            @if($item['included_in_plan'])
                                <span class="text-xs font-medium text-emerald-600">Included in your plan</span>
                            @endif
                        </div>
                    </div>

                    @if(!empty($item['tagline']))
                        <p class="mb-2 text-sm font-medium text-gray-700">{{ $item['tagline'] }}</p>
                    @endif
                    <p class="mb-4 text-sm text-gray-500">{{ $item['summary'] ?? $item['description'] ?? '' }}</p>

                    @if(!empty($item['features']))
                        <ul class="mb-5 space-y-1.5">
                            @foreach((array) $item['features'] as $feature)
                                <li class="flex items-start gap-2 text-sm text-gray-600"><x-icon name="check" class="mt-0.5 h-4 w-4 flex-shrink-0 text-emerald-500" /><span>{{ $feature }}</span></li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="mt-auto space-y-2">
                        @if($cta === 'included')
                            <span class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200"><x-icon name="check" class="h-4 w-4" /> Included in your plan</span>
                        @elseif($canBuy && $razorpayReady)
                            {{-- One clear action: pay online and it unlocks instantly. --}}
                            <button type="button"
                                    @click="buy('{{ $key }}', '{{ $item['label'] }}')"
                                    :disabled="busy"
                                    class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60">
                                <span x-show="!busy">{{ $cta === 'renew' ? 'Renew' : ($cta === 'active' ? 'Extend' : 'Buy') }} · {{ $priceLabel }}</span>
                                <span x-show="busy" x-cloak>Processing…</span>
                            </button>
                            <p class="text-center text-xs text-gray-400">
                                @if($cta === 'active')
                                    Active until {{ $item['expires_at']->format('d M Y') }} — renew any time.
                                @elseif($cta === 'renew')
                                    Expired {{ $item['expires_at']->format('d M Y') }} — renew to switch it back on.
                                @else
                                    Pay once, unlocks instantly. No plan change.
                                @endif
                            </p>
                        @elseif($canBuy)
                            {{-- Online payment not configured on this workspace: ask the team instead. --}}
                            @if($cta === 'active')
                                <span class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-gray-100 px-4 py-2.5 text-sm font-semibold text-gray-600"><x-icon name="check-circle" class="h-4 w-4" /> Active{{ $item['expires_at'] ? ' until ' . $item['expires_at']->format('d M Y') : '' }}</span>
                            @else
                                <form method="post" action="{{ route('marketplace.request') }}">
                                    @csrf
                                    <input type="hidden" name="addon" value="{{ $key }}">
                                    <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                                        <x-icon name="headset" class="h-4 w-4" /> {{ !empty($item['requested_at']) ? 'Requested — ask again' : 'Request this add-on' }}
                                    </button>
                                </form>
                                <p class="text-center text-xs text-gray-400">Our team enables it for you — usually the same day.</p>
                            @endif
                        @else
                            <span class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-gray-100 px-4 py-2.5 text-sm font-semibold text-gray-600"><x-icon name="lock" class="h-4 w-4" /> Ask your workspace admin</span>
                            <p class="text-center text-xs text-gray-400">Only an admin can buy add-ons.</p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <p class="mt-8 text-center text-xs text-gray-400">Prices are exclusive of GST where applicable. Add-ons renew with the chosen period and can be cancelled any time by contacting support.</p>
    </div>

    <script>
        function marketplace() {
            return {
                busy: false,
                buy(addon, label) {
                    if (this.busy) return;
                    this.busy = true;

                    fetch('{{ route('marketplace.purchase') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({ addon }),
                    })
                        .then((r) => r.json().then((data) => ({ ok: r.ok, data })))
                        .then(({ ok, data }) => {
                            if (!ok || !data.success) {
                                this.busy = false;
                                alert(data.message || 'Could not start the payment.');
                                return;
                            }

                            new Razorpay({
                                key: data.key,
                                order_id: data.order_id,
                                amount: data.amount,
                                name: 'Lead365',
                                description: 'Add-on: ' + data.addon,
                                handler: (response) => {
                                    const form = document.createElement('form');
                                    form.method = 'POST';
                                    form.action = '{{ route('marketplace.verify') }}';
                                    form.innerHTML = '<input type="hidden" name="_token" value="' + document.querySelector('meta[name="csrf-token"]').content + '">'
                                        + '<input type="hidden" name="payment_id" value="' + data.payment_id + '">'
                                        + '<input type="hidden" name="razorpay_payment_id" value="' + response.razorpay_payment_id + '">'
                                        + '<input type="hidden" name="razorpay_signature" value="' + response.razorpay_signature + '">';
                                    document.body.appendChild(form);
                                    form.submit();
                                },
                                modal: {
                                    ondismiss: () => {
                                        this.busy = false;
                                        fetch('{{ route('marketplace.failed') }}', {
                                            method: 'POST',
                                            headers: {
                                                'Content-Type': 'application/json',
                                                'Accept': 'application/json',
                                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                            },
                                            body: JSON.stringify({ payment_id: data.payment_id, reason: 'Checkout dismissed' }),
                                        });
                                    },
                                },
                                prefill: { name: '{{ auth()->user()->name }}', email: '{{ auth()->user()->email }}' },
                                theme: { color: '#2563eb' },
                            }).open();
                        })
                        .catch(() => {
                            this.busy = false;
                            alert('Something went wrong starting the payment. Please try again.');
                        });
                },
            };
        }
    </script>

    @if($razorpayReady)
        <script src="https://checkout.razorpay.com/v1/razorpay.js"></script>
    @endif
</x-app-layout>
