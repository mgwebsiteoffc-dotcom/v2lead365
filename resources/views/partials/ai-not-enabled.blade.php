{{-- Shown when no platform AI provider (Gemini / OpenRouter / ChatGPT) has a key and the workspace has no own key. --}}
@if (! ($aiReady ?? true))
    <div class="card p-4 mb-6 flex flex-col sm:flex-row sm:items-center gap-3 border-amber-200 bg-amber-50">
        <x-icon name="info" class="h-5 w-5 text-amber-600 shrink-0" />
        <p class="text-sm text-amber-800 flex-1">AI is not enabled on this Lead365 workspace yet. {{ $aiFeature ?? 'AI drafting, replies and analysis' }} need an AI provider, which the Lead365 team sets up for your plan. Purchase a subscription that includes AI or contact the Lead365 team to enable it.</p>
        @if (config('whatify.ai.support_url'))
            <a href="{{ config('whatify.ai.support_url') }}" class="btn-secondary btn-sm shrink-0 whitespace-nowrap">Contact Lead365</a>
        @endif
    </div>
@endif
