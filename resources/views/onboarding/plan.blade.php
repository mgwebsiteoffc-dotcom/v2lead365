@extends('layouts.guest')
@section('title', 'Setup - Choose Plan')
@section('heading', 'Choose your plan')
@section('subheading', 'Step 3 of 4 — Start free or pick a plan; you can change it any time and add single add-ons later')

@section('content')
<div class="space-y-4">
    <form method="POST" action="{{ route('onboarding.plan') }}" class="space-y-4">
        @csrf
        @foreach($plans as $plan)
            @php
                $isCurrent = $current && $current->id === $plan->id;
                $limit = fn ($n) => $n < 0 ? 'Unlimited' : $n;
            @endphp
            <label class="block p-4 border-2 rounded-lg cursor-pointer hover:border-blue-500 transition-colors {{ $loop->first ? 'border-blue-500 bg-blue-50' : 'border-gray-200' }} {{ $isCurrent ? 'ring-2 ring-emerald-500' : '' }}">
                <div class="flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <input type="radio" name="plan_id" value="{{ $plan->id }}" class="text-blue-600 focus:ring-blue-500" {{ $loop->first ? 'checked' : '' }}>
                        <div class="min-w-0">
                            <div class="font-semibold text-gray-900">
                                {{ $plan->name }}
                                @if($plan->trial_enabled)
                                    <span class="ml-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700 ring-1 ring-inset ring-emerald-200">{{ $plan->trial_days }}-day trial · ₹{{ number_format((float) $plan->trial_price, 0) }}</span>
                                @endif
                                @if($isCurrent)
                                    <span class="ml-1 rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-600">Current plan</span>
                                @endif
                            </div>
                            <div class="text-sm text-gray-500">
                                {{ $limit($plan->leads_limit) }} leads · {{ $limit($plan->users_limit) }} users · {{ $limit($plan->forms_limit) }} forms
                                @if($plan->includedAddons() !== [])
                                    · includes {{ count($plan->includedAddons()) }} add-ons
                                @endif
                            </div>
                            @if($plan->description)
                                <div class="mt-1 text-xs text-gray-500">{{ $plan->description }}</div>
                            @endif
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-lg font-bold text-gray-900">₹{{ number_format((float) $plan->monthly_price, 0) }}</div>
                        <div class="text-xs text-gray-500">/month</div>
                    </div>
                </div>
            </label>
        @endforeach

        <button type="submit" class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
            {{ $current && $current->plan_key !== 'free' ? 'Switch to this plan' : 'Start with this plan' }}
        </button>
    </form>

    <form method="POST" action="{{ route('onboarding.skip-plan') }}" class="text-center">
        @csrf
        <button type="submit" class="text-sm font-medium text-gray-600 hover:text-gray-900 underline underline-offset-2">
            Continue on the Free plan — I can upgrade or buy add-ons later
        </button>
    </form>

    <p class="text-center text-xs text-gray-500">Paid plans start as a trial when offered, otherwise payment is completed from Billing (UPI, cards, net banking via Razorpay). No credit card required for the Free plan.</p>
</div>
@endsection
