<x-app-layout>
    <x-slot:title>WhatsApp Ads — add-on required</x-slot:title>

    @php
        $price = (float) ($addon['price'] ?? 1999);
        $currency = (string) ($addon['currency'] ?? 'INR');
        $symbol = $currency === 'INR' ? '₹' : $currency . ' ';
        $period = (string) ($addon['period'] ?? 'month');
        $label = (string) ($addon['label'] ?? 'WhatsApp Ads');
        $features = (array) ($addon['features'] ?? []);
        $requestedLabel = $requestedAt ? \Illuminate\Support\Carbon::parse($requestedAt)->format('d M Y') : null;
    @endphp

    <div class="mx-auto max-w-6xl">
        {{-- Lock banner --}}
        <div class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="absolute inset-y-0 left-0 w-1.5 bg-gradient-to-b from-emerald-500 via-blue-500 to-purple-500"></div>
            <div class="grid gap-8 p-8 md:p-10 lg:grid-cols-5">
                {{-- Copy --}}
                <div class="lg:col-span-3">
                    <div class="inline-flex items-center gap-2 rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-200">
                        <x-icon name="lock" class="h-3.5 w-3.5" /> Restricted · not included in your plan
                    </div>
                    <h2 class="mt-4 text-2xl font-bold tracking-tight text-gray-900 md:text-3xl">{{ $label }} is a paid add-on</h2>
                    <p class="mt-3 text-sm leading-6 text-gray-600 md:text-base">
                        Your workspace is on the <strong class="text-gray-800">{{ ucfirst($organization->plan ?: 'free') }}</strong> plan, which doesn't include
                        {{ $label }}. Add it for
                        <strong class="text-gray-900">{{ $symbol }}{{ number_format($price) }}/{{ $period }}</strong> (in addition to your plan) and start running
                        click-to-WhatsApp campaigns from Lead365 — no extra Meta setup beyond your connected Page and ad account.
                    </p>
                    <p class="mt-2 text-sm leading-6 text-gray-500">{{ $addon['summary'] ?? '' }}</p>

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        @if ($canRequest)
                            @if ($requestedAt)
                                <span class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700">
                                    <x-icon name="check-circle" class="h-4 w-4" /> Requested on {{ $requestedLabel }}
                                </span>
                                <form method="post" action="{{ $requestUrl }}">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                                        <x-icon name="send" class="h-4 w-4" /> Send the request again
                                    </button>
                                </form>
                            @else
                                <form method="post" action="{{ $requestUrl }}">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
                                        <x-icon name="bolt" class="h-4 w-4" /> Request add-on for {{ $symbol }}{{ number_format($price) }}/{{ $period }}
                                    </button>
                                </form>
                            @endif
                            <span class="text-xs text-gray-500">Opens a billing request with our team · usually enabled the same day</span>
                        @else
                            <div class="inline-flex items-start gap-2 rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-600">
                                <x-icon name="help-circle" class="mt-0.5 h-4 w-4 flex-shrink-0 text-gray-400" />
                                <span>Only a workspace <strong>admin</strong> can request add-ons. Ask your admin to enable {{ $label }} from this page.</span>
                            </div>
                        @endif
                    </div>

                    <div class="mt-6 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
                        <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 font-medium text-gray-600 hover:text-gray-900">
                            <x-icon name="arrow-right" class="h-4 w-4 rotate-180" /> Back to dashboard
                        </a>
                        @if ($supportUrl)
                            <a href="{{ $supportUrl }}" class="inline-flex items-center gap-1.5 font-medium text-gray-600 hover:text-gray-900">
                                <x-icon name="headset" class="h-4 w-4" /> Contact support
                            </a>
                        @endif
                        @if ($billingUrl)
                            <a href="{{ $billingUrl }}" class="inline-flex items-center gap-1.5 font-medium text-gray-600 hover:text-gray-900">
                                <x-icon name="wallet" class="h-4 w-4" /> Billing &amp; invoices
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Price card --}}
                <div class="lg:col-span-2">
                    <div class="rounded-2xl border border-gray-200 bg-gray-50 p-6">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                                <x-icon name="megaphone" class="h-5 w-5" />
                            </span>
                            <div>
                                <p class="text-sm font-semibold text-gray-900">{{ $label }}</p>
                                <p class="text-xs text-gray-500">Monthly add-on</p>
                            </div>
                        </div>

                        <div class="mt-5 flex items-end gap-1">
                            <span class="text-4xl font-bold tracking-tight text-gray-900">{{ $symbol }}{{ number_format($price) }}</span>
                            <span class="pb-1 text-sm font-medium text-gray-500">/{{ $period }}</span>
                        </div>
                        <p class="mt-1 text-xs text-gray-500">Billed in addition to your current plan · cancel any time · ad spend paid to Meta separately</p>

                        @if ($features !== [])
                            <ul class="mt-5 space-y-2.5">
                                @foreach ($features as $feature)
                                    <li class="flex items-start gap-2 text-sm text-gray-700">
                                        <x-icon name="check" class="mt-0.5 h-4 w-4 flex-shrink-0 text-emerald-600" />
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        @if ($requestedAt)
                            <div class="mt-5 rounded-xl border border-blue-200 bg-blue-50 p-3 text-xs leading-5 text-blue-800">
                                <strong>Request received on {{ $requestedLabel }}.</strong> Our team will switch {{ $label }} on for {{ $organization->name }} once the payment is confirmed — this page unlocks automatically.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- How it works --}}
        <div class="mt-8">
            <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-500">How to get started</h3>
            <ol class="mt-4 grid gap-4 md:grid-cols-3">
                @foreach ([
                    ['send', 'Request the add-on', 'Click "Request add-on" — a billing request is created for your workspace and sent to our team.'],
                    ['badge-check', 'We enable it', 'Once the payment of ' . $symbol . number_format($price) . '/' . $period . ' is confirmed, the add-on is switched on for your organisation.'],
                    ['rocket', 'Launch campaigns', 'Open WhatsApp Ads from the dashboard, build your first click-to-WhatsApp campaign and publish it to Meta.'],
                ] as [$stepIcon, $title, $detail])
                    <li class="rounded-2xl border border-gray-200 bg-white p-5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-50 text-blue-700">
                            <x-icon :name="$stepIcon" class="h-4 w-4" />
                        </span>
                        <p class="mt-3 text-sm font-semibold text-gray-900">{{ $title }}</p>
                        <p class="mt-1 text-sm leading-6 text-gray-500">{{ $detail }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
</x-app-layout>
