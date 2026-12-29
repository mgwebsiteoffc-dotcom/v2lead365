{{-- Shown when AI is enabled but the prepaid AI balance is below the low-balance threshold (0 = never topped up). --}}
@php
    $aiOrg = auth()->user()?->organization;
    $aiBalance = $aiOrg ? app(\App\Services\AiWalletService::class)->balance($aiOrg) : 0.0;
    $aiThreshold = (float) config('whatify.ai.low_balance_alert', 10);
    $aiCurrency = config('whatify.wallet.currency', 'INR');
@endphp
@if (($aiReady ?? true) && $aiOrg && $aiBalance < $aiThreshold)
    <div class="card p-4 mb-6 flex flex-col sm:flex-row sm:items-center gap-3 border-amber-200 bg-amber-50">
        <x-icon name="sparkles" class="h-5 w-5 text-amber-600 shrink-0" />
        <p class="text-sm text-amber-800 flex-1">
            @if($aiBalance <= 0)
                Your AI wallet is empty. {{ $aiFeature ?? 'AI features' }} run on prepaid AI credits — add money to start using them.
            @else
                Your AI balance is low ({{ $aiCurrency }} {{ number_format($aiBalance, 2) }}). {{ $aiFeature ?? 'AI features' }} pause when a charge cannot be covered.
            @endif
        </p>
        <a href="{{ route('ai-wallet.index') }}" class="btn-primary btn-sm shrink-0 whitespace-nowrap">Add AI credits</a>
    </div>
@endif
