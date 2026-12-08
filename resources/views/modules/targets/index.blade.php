<x-app-layout>
    <x-slot:title>Targets</x-slot:title>

    @include('modules.partials.header', [
        'title' => 'Targets',
        'subtitle' => 'Monthly targets per person or for the whole team. Progress updates automatically from won deals, revenue and calls.',
        'icon' => 'target',
    ])

    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('targets.store') }}" class="card h-fit space-y-3 p-5 lg:sticky lg:top-6">
            @csrf
            <h3 class="font-semibold text-gray-800">Set a target</h3>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Month</label>
                <input type="month" name="period" value="{{ $period }}" required class="input-field">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">For</label>
                <select name="user_id" class="input-field">
                    <option value="">Whole team</option>
                    @foreach ($members as $member)<option value="{{ $member->id }}">{{ $member->name }}</option>@endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Metric</label>
                    <select name="metric" class="input-field">
                        @foreach ($metrics as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Target</label>
                    <input type="number" name="target" min="1" step="any" required class="input-field" placeholder="e.g. 25">
                </div>
            </div>
            <button type="submit" class="btn-primary btn-sm w-full">Save target</button>
        </form>

        <div class="space-y-6 lg:col-span-2">
            <form method="GET" class="flex items-center gap-2">
                <input type="month" name="period" value="{{ $period }}" class="input-field w-auto py-1.5" onchange="this.form.submit()">
                <a href="{{ route('targets.index') }}" class="text-sm text-gray-500 hover:text-gray-800">This month</a>
            </form>

            @forelse ($targets as $target)
                @php
                    $achieved = $progress[$target->id] ?? 0;
                    $pct = $target->target > 0 ? min(100, round($achieved / $target->target * 100)) : 0;
                    $money = $target->metric === 'revenue';
                @endphp
                <div class="card p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="font-semibold text-gray-900">{{ $target->user?->name ?? 'Whole team' }} <span class="font-normal text-gray-500">· {{ $metrics[$target->metric] ?? $target->metric }}</span></p>
                            <p class="text-xs text-gray-500">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $target->period)->format('M Y') }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="badge {{ $pct >= 100 ? 'badge-green' : ($pct >= 60 ? 'badge-blue' : 'badge-orange') }}">{{ $pct }}%</span>
                            <form method="POST" action="{{ route('targets.destroy', $target) }}" onsubmit="return confirm('Remove this target?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-gray-400 hover:text-red-600">Remove</button>
                            </form>
                        </div>
                    </div>
                    <div class="mt-3 h-2.5 w-full overflow-hidden rounded-full bg-gray-100"><div class="h-2.5 rounded-full {{ $pct >= 100 ? 'bg-emerald-500' : 'bg-blue-600' }}" style="width: {{ $pct }}%"></div></div>
                    <p class="mt-2 text-sm text-gray-600">
                        <strong class="text-gray-900">{{ $money ? '₹' . number_format($achieved) : number_format($achieved) }}</strong> of {{ $money ? '₹' . number_format($target->target) : number_format($target->target) }}
                        <span class="text-gray-400">· {{ $target->target > 0 ? ($money ? '₹' : '') . number_format(max(0, $target->target - $achieved)) : 0 }} to go</span>
                    </p>
                </div>
            @empty
                <div class="card p-10 text-center text-sm text-gray-500">No targets for {{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $period)->format('M Y') }} yet. Set one on the left.</div>
            @endforelse
        </div>
    </div>
</x-app-layout>
