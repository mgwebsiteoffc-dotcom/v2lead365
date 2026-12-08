<x-app-layout>
    <x-slot:title>WhatsApp Ads — add-on required</x-slot:title>

    @php
        $price = '₹' . number_format((float) ($addon['price'] ?? 1999));
        $label = (string) ($addon['label'] ?? 'WhatsApp Ads');
        $features = (array) ($addon['features'] ?? []);
        $requestedLabel = $requestedAt ? \Illuminate\Support\Carbon::parse($requestedAt)->format('d M Y') : null;
    @endphp

    <div class="mx-auto max-w-lg py-6">
        <div class="rounded-2xl border border-gray-200 bg-white p-8 shadow-sm">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-200">
                <x-icon name="lock" class="h-6 w-6" />
            </span>
            <h2 class="mt-4 text-center text-xl font-bold text-gray-900">{{ $label }} isn't enabled on your plan</h2>
            <p class="mt-2 text-center text-sm leading-6 text-gray-500">
                Your workspace is on the <strong class="text-gray-800">{{ ucfirst($organization->plan ?: 'free') }}</strong> plan.
                Add {{ $label }} for <strong class="text-gray-900">{{ $price }}/month</strong> to create, publish and monitor click-to-WhatsApp ads from Lead365.
            </p>

            @if ($features !== [])
                <ul class="mt-5 space-y-2 rounded-xl bg-gray-50 p-4 text-left">
                    @foreach ($features as $feature)
                        <li class="flex items-start gap-2 text-sm text-gray-700">
                            <x-icon name="check" class="mt-0.5 h-4 w-4 flex-shrink-0 text-emerald-600" />
                            <span>{{ $feature }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="mt-6">
                @if (! $canRequest)
                    <p class="rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-center text-xs text-gray-600">
                        Only a workspace <strong>admin</strong> can request add-ons. Ask your admin to open this page.
                    </p>
                @elseif ($requestedAt)
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-center text-sm text-emerald-700">
                        <strong>Request sent on {{ $requestedLabel }}.</strong>
                        <span class="mt-1 block text-xs text-emerald-700/80">We'll enable {{ $label }} for {{ $organization->name }} once the payment is confirmed. This page unlocks automatically.</span>
                    </div>
                    <form method="post" action="{{ $requestUrl }}" class="mt-3">
                        @csrf
                        <button type="submit" class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">Send the request again</button>
                    </form>
                @else
                    <form method="post" action="{{ $requestUrl }}">
                        @csrf
                        <button type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                            Request add-on · {{ $price }}/month
                        </button>
                    </form>
                    <p class="mt-2 text-center text-xs text-gray-500">Opens a billing request with our team. We enable it for {{ $organization->name }} after the payment is confirmed.</p>
                @endif
            </div>

            <div class="mt-6 flex items-center justify-center gap-5 text-sm">
                <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 font-medium text-gray-600 hover:text-gray-900">
                    <x-icon name="arrow-right" class="h-4 w-4 rotate-180" /> Back to dashboard
                </a>
                @if ($supportUrl)
                    <a href="{{ $supportUrl }}" class="inline-flex items-center gap-1.5 font-medium text-gray-600 hover:text-gray-900">
                        <x-icon name="headset" class="h-4 w-4" /> Contact support
                    </a>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
