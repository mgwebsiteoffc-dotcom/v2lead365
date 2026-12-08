<x-app-layout>
    <x-slot:title>Hiring</x-slot:title>

    @include('modules.partials.header', [
        'title' => 'Hiring',
        'subtitle' => 'Open roles and a candidate pipeline — move people from application to offer with one click.',
        'icon' => 'user-plus',
    ])

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="card overflow-x-auto p-4">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-semibold text-gray-800">Candidate pipeline</h3>
                    <div class="flex flex-wrap gap-1.5">
                        <a href="{{ route('hiring.index') }}" class="rounded-full px-3 py-1 text-xs font-medium {{ !$jobId ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">All roles</a>
                        @foreach ($jobs as $job)
                            <a href="{{ route('hiring.index', ['job' => $job->id]) }}" class="rounded-full px-3 py-1 text-xs font-medium {{ $jobId === $job->id ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">{{ $job->title }} <span class="opacity-70">{{ $job->candidates_count }}</span></a>
                        @endforeach
                    </div>
                </div>
                <div class="grid min-w-[900px] grid-cols-6 gap-3">
                    @foreach ($stages as $stage => $label)
                        @php $column = $candidates[$stage] ?? collect(); @endphp
                        <div class="rounded-xl bg-gray-50 p-2">
                            <p class="mb-2 flex items-center justify-between px-1 text-xs font-semibold uppercase tracking-wide text-gray-500"><span>{{ $label }}</span><span class="rounded-full bg-white px-1.5 text-[11px] text-gray-500">{{ $column->count() }}</span></p>
                            <div class="space-y-2">
                                @foreach ($column as $candidate)
                                    <details class="rounded-lg border border-gray-200 bg-white p-2.5 text-sm">
                                        <summary class="cursor-pointer font-medium text-gray-800">{{ $candidate->name }}<span class="block text-xs font-normal text-gray-500">{{ $candidate->job?->title ?? 'No role' }}</span></summary>
                                        <div class="mt-2 space-y-1 text-xs text-gray-600">
                                            @if ($candidate->phone)<p>{{ $candidate->phone }}</p>@endif
                                            @if ($candidate->email)<p class="truncate">{{ $candidate->email }}</p>@endif
                                            @if ($candidate->expected_salary)<p>Expected ₹{{ number_format($candidate->expected_salary) }}/month</p>@endif
                                            @if ($candidate->notes)<p class="whitespace-pre-line text-gray-500">{{ $candidate->notes }}</p>@endif
                                            <form method="POST" action="{{ route('hiring.candidates.stage', $candidate) }}" class="flex items-center gap-1 pt-1">
                                                @csrf @method('PATCH')
                                                <select name="stage" class="rounded-lg border-gray-200 py-1 text-xs" onchange="this.form.submit()">
                                                    @foreach ($stages as $value => $text)<option value="{{ $value }}" {{ $candidate->stage === $value ? 'selected' : '' }}>{{ $text }}</option>@endforeach
                                                </select>
                                            </form>
                                            <form method="POST" action="{{ route('hiring.candidates.destroy', $candidate) }}" onsubmit="return confirm('Remove {{ $candidate->name }}?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-red-500 hover:text-red-700">Remove</button>
                                            </form>
                                        </div>
                                    </details>
                                @endforeach
                                @if ($column->isEmpty())<p class="rounded-lg border border-dashed border-gray-200 py-4 text-center text-xs text-gray-400">Drop here</p>@endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <form method="POST" action="{{ route('hiring.candidates.store') }}" class="card space-y-3 p-5">
                @csrf
                <h3 class="font-semibold text-gray-800">Add candidate</h3>
                <select name="job_posting_id" class="input-field py-2 text-sm">
                    <option value="">No role</option>
                    @foreach ($jobs as $job)<option value="{{ $job->id }}">{{ $job->title }}</option>@endforeach
                </select>
                <input type="text" name="name" required maxlength="160" class="input-field py-2 text-sm" placeholder="Full name">
                <input type="email" name="email" maxlength="160" class="input-field py-2 text-sm" placeholder="Email">
                <input type="tel" name="phone" maxlength="24" class="input-field py-2 text-sm" placeholder="Phone">
                <input type="number" name="expected_salary" min="0" class="input-field py-2 text-sm" placeholder="Expected salary (₹/month)">
                <textarea name="notes" rows="2" maxlength="5000" class="input-field text-sm" placeholder="Notes, referral source…"></textarea>
                <button type="submit" class="btn-primary btn-sm w-full">Add to pipeline</button>
            </form>

            <form method="POST" action="{{ route('hiring.jobs.store') }}" class="card space-y-3 p-5">
                @csrf
                <h3 class="font-semibold text-gray-800">Post a role</h3>
                <input type="text" name="title" required maxlength="160" class="input-field py-2 text-sm" placeholder="e.g. Sales Executive">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="department" maxlength="120" class="input-field py-2 text-sm" placeholder="Department">
                    <input type="text" name="location" maxlength="120" class="input-field py-2 text-sm" placeholder="Location">
                </div>
                <select name="employment_type" class="input-field py-2 text-sm">
                    @foreach ($types as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select>
                <textarea name="description" rows="3" maxlength="5000" class="input-field text-sm" placeholder="Responsibilities, requirements…"></textarea>
                <button type="submit" class="btn-secondary btn-sm w-full">Add role</button>
            </form>

            @if ($jobs->isNotEmpty())
                <div class="card divide-y divide-gray-50">
                    @foreach ($jobs as $job)
                        <div class="flex items-center justify-between gap-2 p-3 text-sm">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-gray-800">{{ $job->title }} <span class="ml-1 rounded-full px-1.5 text-[10px] font-semibold uppercase {{ $job->status === 'open' ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">{{ $job->status }}</span></p>
                                <p class="truncate text-xs text-gray-500">{{ implode(' · ', array_filter([$job->department, $job->location, $job->employment_type])) ?: '—' }}</p>
                            </div>
                            <div class="flex flex-shrink-0 items-center gap-3 text-xs">
                                <form method="POST" action="{{ route('hiring.jobs.update', $job) }}">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="title" value="{{ $job->title }}">
                                    <input type="hidden" name="status" value="{{ $job->status === 'open' ? 'closed' : 'open' }}">
                                    <button type="submit" class="text-gray-500 hover:text-gray-800">{{ $job->status === 'open' ? 'Close' : 'Reopen' }}</button>
                                </form>
                                <form method="POST" action="{{ route('hiring.jobs.destroy', $job) }}" onsubmit="return confirm('Delete this role? Candidates stay in the pipeline.')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:text-red-700">Delete</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
