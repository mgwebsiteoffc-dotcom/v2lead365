{{-- A record's related lead as a link back to the lead page (nothing when there is no lead). --}}
@if($lead ?? null)
    @if(auth()->user()?->canAccessModule('leads') && \Illuminate\Support\Facades\Route::has('leads.show'))
        <a href="{{ route('leads.show', $lead) }}" class="inline-flex items-center gap-1 font-medium text-blue-600 hover:text-blue-800 {{ $class ?? '' }}" title="Open lead {{ $lead->name }}">
            <x-icon name="user" class="h-3.5 w-3.5 shrink-0" />{{ $lead->name }}
        </a>
    @else
        <span class="inline-flex items-center gap-1 {{ $class ?? '' }}"><x-icon name="user" class="h-3.5 w-3.5 shrink-0" />{{ $lead->name }}</span>
    @endif
@endif
