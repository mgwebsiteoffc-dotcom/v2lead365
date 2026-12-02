@props([
    'steps' => [],
    'compact' => false,
    'label' => 'How it works, step by step',
])

<ol class="ld-flow {{ $compact ? 'ld-flow-compact' : 'ld-flow-full' }}" aria-label="{{ $label }}">
    @foreach($steps as $step)
        <li class="ld-flow-step">
            <span class="ld-flow-num" aria-hidden="true">{{ $loop->iteration }}</span>
            <i class="ld-flow-icon" aria-hidden="true"><x-icon :name="$step['icon']" :size="18"/></i>
            <b>{{ $step['title'] }}</b>
            @if(! $compact)
                <small>{{ $step['desc'] }}</small>
            @endif
            @if(! $loop->last)
                <span class="ld-flow-arrow" aria-hidden="true"><x-icon name="arrow-right" :size="14"/></span>
            @endif
        </li>
    @endforeach
</ol>
