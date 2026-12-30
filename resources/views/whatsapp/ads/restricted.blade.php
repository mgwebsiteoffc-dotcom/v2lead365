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
            <h2 class="page-title mt-4 text-center">{{ $label }} isn't enabled on your plan</h2>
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

            <div class="mt-6 space-y-3">
                @if(session('success'))
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-center text-sm text-emerald-800">{{ session('success') }}</div>
                @endif

                @if ($canRequest)
                    <a href="{{ route('marketplace.index') }}#{{ $addon['key'] ?? 'whatsapp_ads' }}" class="block w-full rounded-xl bg-blue-600 px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-blue-700">
                        Buy {{ $label }} · {{ $price }}/{{ $addon['period'] ?? 'month' }}
                    </a>
                    <p class="mt-2 text-center text-xs text-gray-500">Pay online and it unlocks instantly — no plan upgrade needed.</p>
                @else
                    <p class="rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-center text-xs text-gray-600">
                        Only a workspace <strong>admin</strong> can buy add-ons. Ask your admin to open the <a href="{{ route('marketplace.index') }}" class="font-medium text-blue-600 hover:underline">marketplace</a>.
                    </p>
                @endif

                @if ($requestedAt)
                    <p class="text-center text-xs text-gray-500">You asked for this add-on on {{ $requestedLabel }} — our team will follow up.</p>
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
