<x-app-layout>
    <x-slot:title>Hiring</x-slot:title>

    @include('modules.partials.header', [
        'title' => 'Hiring',
        'subtitle' => 'Open a role with a job description, share its apply link, and move candidates from application to offer.',
        'icon' => 'user-plus',
    ])

    @if (session('success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    @php
        // Candidates in the Interview stage plus interviews already scheduled for later
        $scheduled = collect($candidates)->flatten()->filter(fn ($c) => $c->interview_at && $c->interview_at->isFuture() && $c->stage !== 'interview')->count();
    @endphp
    <div class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-4">
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Open roles</p>
            <p class="mt-1 text-2xl font-bold text-gray-800">{{ $jobs->where('status', 'open')->count() }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Applicants</p>
            <p class="mt-1 text-2xl font-bold text-gray-800">{{ $totalCandidates }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Interviews to do</p>
            <p class="mt-1 text-2xl font-bold text-gray-800">{{ $candidates['interview']->count() + $scheduled }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Hired</p>
            <p class="mt-1 text-2xl font-bold text-gray-800">{{ $jobs->sum('hired_count') }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- ============================================================ --}}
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

                @php $editingCandidate = $editingCandidateId ?? 0; @endphp
                <div class="grid min-w-[960px] grid-cols-6 gap-3">
                    @foreach ($stages as $stage => $label)
                        @php $column = $candidates[$stage] ?? collect(); @endphp
                        <div class="rounded-xl bg-gray-50 p-2">
                            <p class="mb-2 flex items-center justify-between px-1 text-xs font-semibold uppercase tracking-wide text-gray-500">
                                <span>{{ $label }}</span><span class="rounded-full bg-white px-1.5 text-[11px] text-gray-600">{{ $column->count() }}</span>
                            </p>
                            <div class="space-y-2">
                                @foreach ($column as $candidate)
                                    <details class="rounded-lg border border-gray-200 bg-white p-2.5 text-sm" {{ $editingCandidate === $candidate->id ? 'open' : '' }}>
                                        <summary class="cursor-pointer font-medium text-gray-800">
                                            {{ $candidate->name }}
                                            <span class="block text-xs font-normal text-gray-500">{{ $candidate->job?->title ?: 'No role' }}@if ($candidate->source) · {{ $candidate->source }}@endif</span>
                                        </summary>
                                        <div class="mt-2 space-y-1 text-xs text-gray-600">
                                            @if ($candidate->phone)<p class="truncate">{{ $candidate->phone }}</p>@endif
                                            @if ($candidate->email)<p class="truncate">{{ $candidate->email }}</p>@endif
                                            @if ($candidate->expected_salary)<p>Expects ₹{{ number_format($candidate->expected_salary) }}/month</p>@endif
                                            @if ($candidate->interview_at)
                                                <p class="font-medium text-blue-700">Interview: {{ $candidate->interview_at->format('d M Y, g:i A') }}</p>
                                            @endif
                                            @if ($candidate->rating)<p>Rating: {{ $candidate->rating }}/5</p>@endif
                                            @if ($candidate->notes)<p class="whitespace-pre-line text-gray-500">{{ $candidate->notes }}</p>@endif
                                        </div>

                                        @if ($editingCandidate === $candidate->id)
                                            <form method="POST" action="{{ route('hiring.candidates.update', $candidate) }}" class="mt-3 space-y-2 border-t border-gray-100 pt-3">
                                                @csrf @method('PUT')
                                                <select name="job_posting_id" class="input-field py-1.5 text-xs">
                                                    <option value="">No role</option>
                                                    @foreach ($jobs as $job)<option value="{{ $job->id }}" {{ (string) $candidate->job_posting_id === (string) $job->id ? 'selected' : '' }}>{{ $job->title }}</option>@endforeach
                                                </select>
                                                <input type="text" name="name" value="{{ $candidate->name }}" required maxlength="160" class="input-field py-1.5 text-xs" placeholder="Full name">
                                                <div class="grid grid-cols-2 gap-2">
                                                    <input type="tel" name="phone" value="{{ $candidate->phone }}" maxlength="24" class="input-field py-1.5 text-xs" placeholder="Phone">
                                                    <input type="email" name="email" value="{{ $candidate->email }}" maxlength="160" class="input-field py-1.5 text-xs" placeholder="Email">
                                                </div>
                                                <div class="grid grid-cols-2 gap-2">
                                                    <input type="number" name="expected_salary" value="{{ $candidate->expected_salary }}" min="0" class="input-field py-1.5 text-xs" placeholder="Expected ₹/month">
                                                    <input type="text" name="source" value="{{ $candidate->source }}" maxlength="120" class="input-field py-1.5 text-xs" placeholder="Source (referral, job site...)">
                                                </div>
                                                <label class="block text-[11px] font-medium text-gray-500">Interview on
                                                    <input type="datetime-local" name="interview_at" value="{{ $candidate->interview_at?->format('Y-m-d\TH:i') }}" class="input-field mt-0.5 py-1.5 text-xs">
                                                </label>
                                                <select name="rating" class="input-field py-1.5 text-xs">
                                                    <option value="">No rating yet</option>
                                                    @for ($r = 1; $r <= 5; $r++)<option value="{{ $r }}" {{ (int) $candidate->rating === $r ? 'selected' : '' }}>{{ $r }}/5</option>@endfor
                                                </select>
                                                <textarea name="interview_notes" rows="2" maxlength="5000" class="input-field text-xs" placeholder="Interview feedback">{{ $candidate->interview_notes }}</textarea>
                                                <textarea name="notes" rows="2" maxlength="5000" class="input-field text-xs" placeholder="Notes">{{ $candidate->notes }}</textarea>
                                                <div class="flex items-center gap-3">
                                                    <button type="submit" class="btn-primary btn-sm">Save</button>
                                                    <a href="{{ route('hiring.index', array_filter(['job' => $jobId])) }}" class="text-xs text-gray-500 hover:text-gray-800">Cancel</a>
                                                </div>
                                            </form>
                                        @else
                                            <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                                                <form method="POST" action="{{ route('hiring.candidates.stage', $candidate) }}" class="flex items-center gap-1">
                                                    @csrf @method('PATCH')
                                                    <select name="stage" class="rounded-lg border-gray-200 py-1 text-xs" onchange="this.form.submit()">
                                                        @foreach ($stages as $value => $text)<option value="{{ $value }}" {{ $candidate->stage === $value ? 'selected' : '' }}>{{ $text }}</option>@endforeach
                                                    </select>
                                                </form>
                                                <a href="{{ route('hiring.candidates.edit', array_filter(['candidate' => $candidate->id, 'job' => $jobId])) }}" class="text-gray-500 hover:text-gray-800">Edit</a>
                                                @if ($candidate->stage === 'hired')
                                                    @if ($candidate->staff_user_id)
                                                        <span class="rounded-full bg-green-50 px-2 py-0.5 text-[11px] font-medium text-green-700">Staff member</span>
                                                    @else
                                                        <form method="POST" action="{{ route('hiring.candidates.staff', $candidate) }}" onsubmit="return confirm('Add {{ $candidate->name }} as a staff member? This creates their team account and staff profile.')">
                                                            @csrf
                                                            <button type="submit" class="rounded-full bg-green-600 px-2 py-0.5 text-[11px] font-medium text-white hover:bg-green-700">Add to staff</button>
                                                        </form>
                                                    @endif
                                                @endif
                                                <form method="POST" action="{{ route('hiring.candidates.destroy', $candidate) }}" onsubmit="return confirm('Remove {{ $candidate->name }}?')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="text-red-500 hover:text-red-700">Remove</button>
                                                </form>
                                            </div>
                                        @endif
                                    </details>
                                @endforeach
                                @if ($column->isEmpty())<p class="rounded-lg border border-dashed border-gray-200 py-4 text-center text-xs text-gray-400">No one here yet</p>@endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- ============================================================ --}}
        <div class="space-y-6">
            @if ($editingJob)
                <div class="mb-2 flex items-center justify-between">
                    <h3 class="font-semibold text-gray-800">Edit role: {{ $editingJob->title }}</h3>
                    <a href="{{ route('hiring.index', array_filter(['job' => $jobId])) }}" class="text-xs text-gray-500 hover:text-gray-800">Cancel</a>
                </div>
            @endif
            <form method="POST" action="{{ $editingJob ? route('hiring.jobs.update', $editingJob) : route('hiring.jobs.store') }}" class="card space-y-3 p-5"
                  x-data="jdForm()" data-ai-url="{{ route('hiring.jobs.ai') }}" data-ai-ready="{{ $aiAvailable ? '1' : '0' }}">
                @csrf
                @if ($editingJob)@method('PUT')@endif
                <h3 class="font-semibold text-gray-800">{{ $editingJob ? 'Role details' : 'Open a role' }}</h3>
                <input type="text" name="title" x-ref="title" value="{{ old('title', $editingJob?->title) }}" required maxlength="160" class="input-field py-2 text-sm" placeholder="Role title, e.g. Sales Executive">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="department" x-ref="department" value="{{ old('department', $editingJob?->department) }}" maxlength="120" class="input-field py-2 text-sm" placeholder="Department, e.g. Sales">
                    <input type="text" name="location" x-ref="location" value="{{ old('location', $editingJob?->location) }}" maxlength="120" class="input-field py-2 text-sm" placeholder="Location, e.g. Ghaziabad">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <select name="employment_type" x-ref="type" class="input-field py-2 text-sm">
                        @foreach ($types as $value => $label)<option value="{{ $value }}" {{ old('employment_type', $editingJob?->employment_type ?? 'Full-time') === $value ? 'selected' : '' }}>{{ $label }}</option>@endforeach
                    </select>
                    <input type="number" name="openings" value="{{ old('openings', $editingJob?->openings ?? 1) }}" min="1" max="99" class="input-field py-2 text-sm" placeholder="Openings">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input type="number" name="salary_min" x-ref="salary_min" value="{{ old('salary_min', $editingJob?->salary_min) }}" min="0" class="input-field py-2 text-sm" placeholder="Salary from (₹/month)">
                    <input type="number" name="salary_max" x-ref="salary_max" value="{{ old('salary_max', $editingJob?->salary_max) }}" min="0" class="input-field py-2 text-sm" placeholder="Salary up to (₹/month)">
                </div>
                <div>
                    <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
                        <label class="text-xs font-medium text-gray-600">Job description</label>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="fillTemplate()" class="text-xs font-medium text-blue-600 hover:underline">Use a template</button>
                            <button type="button" x-show="aiReady" @click="writeWithAi()" :disabled="busy" class="inline-flex items-center gap-1 rounded-full bg-violet-50 px-2 py-0.5 text-xs font-medium text-violet-700 hover:bg-violet-100 disabled:opacity-60">
                                <span x-show="busy" x-cloak class="h-3 w-3 animate-spin rounded-full border-2 border-violet-500 border-t-transparent"></span>
                                <span x-text="busy ? 'Writing' : 'Write with AI'"></span>
                            </button>
                        </div>
                    </div>
                    <textarea name="description" x-ref="jd" rows="9" maxlength="5000" class="input-field text-sm" placeholder="What the person will do, what you need, pay, and how to apply. Use the template or AI to start.">{{ old('description', $editingJob?->description) }}</textarea>
                    <p x-show="message" x-cloak x-text="message" class="mt-1 text-xs" :class="error ? 'text-red-600' : 'text-gray-500'" style="display:none"></p>
                </div>
                @if ($editingJob)
                    <select name="status" class="input-field py-2 text-sm">
                        <option value="open" {{ $editingJob->status === 'open' ? 'selected' : '' }}>Open</option>
                        <option value="closed" {{ $editingJob->status === 'closed' ? 'selected' : '' }}>Closed</option>
                    </select>
                @endif
                <button type="submit" class="btn-primary btn-sm w-full">{{ $editingJob ? 'Save role' : 'Open role' }}</button>
            </form>

            <details class="card p-5">
                <summary class="cursor-pointer font-semibold text-gray-800">Add a candidate</summary>
                <form method="POST" action="{{ route('hiring.candidates.store') }}" class="mt-3 space-y-3">
                    @csrf
                    <select name="job_posting_id" class="input-field py-2 text-sm">
                        <option value="">No role yet</option>
                        @foreach ($jobs as $job)<option value="{{ $job->id }}" {{ $jobId === $job->id ? 'selected' : '' }}>{{ $job->title }}</option>@endforeach
                    </select>
                    <input type="text" name="name" required maxlength="160" class="input-field py-2 text-sm" placeholder="Full name">
                    <div class="grid grid-cols-2 gap-2">
                        <input type="tel" name="phone" maxlength="24" class="input-field py-2 text-sm" placeholder="Phone">
                        <input type="email" name="email" maxlength="160" class="input-field py-2 text-sm" placeholder="Email">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="number" name="expected_salary" min="0" class="input-field py-2 text-sm" placeholder="Expected ₹/month">
                        <input type="text" name="source" maxlength="120" class="input-field py-2 text-sm" placeholder="Source (referral, job site...)">
                    </div>
                    <textarea name="notes" rows="2" maxlength="5000" class="input-field text-sm" placeholder="Notes"></textarea>
                    <button type="submit" class="btn-secondary btn-sm w-full">Add to pipeline</button>
                </form>
            </details>

            <div class="card divide-y divide-gray-100">
                <div class="p-3">
                    <h3 class="font-semibold text-gray-800">Roles</h3>
                </div>
                @forelse ($jobs as $job)
                    <div class="p-3 text-sm">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-gray-800">{{ $job->title }} <span class="ml-1 rounded-full px-1.5 py-0.5 text-[10px] font-semibold uppercase {{ $job->status === 'open' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">{{ $job->status }}</span></p>
                                <p class="truncate text-xs text-gray-500">{{ implode(' · ', array_filter([$job->department, $job->location, $job->employment_type, $job->salaryText() ?: null, $job->openings > 1 ? $job->openings . ' openings' : null])) ?: 'No details yet' }}</p>
                                <p class="text-xs text-gray-500">{{ $job->candidates_count }} applicant{{ $job->candidates_count === 1 ? '' : 's' }}@if ($job->hired_count) · {{ $job->hired_count }} hired @endif</p>
                            </div>
                        </div>
                        @if ($job->description)
                            <details class="mt-2 rounded-lg bg-gray-50 p-2 text-xs text-gray-600">
                                <summary class="cursor-pointer font-medium text-gray-700">Job description</summary>
                                <p class="mt-1 max-h-48 overflow-y-auto whitespace-pre-line">{{ $job->description }}</p>
                            </details>
                        @endif
                        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                            @if ($job->applyUrl())
                                <button type="button" class="text-gray-500 hover:text-gray-800" data-copy="{{ $job->applyUrl() }}" onclick="navigator.clipboard.writeText(this.dataset.copy).then(() => this.textContent = 'Link copied').catch(() => prompt('Copy this apply link', this.dataset.copy))">Copy apply link</button>
                            @endif
                            <a href="{{ route('hiring.jobs.edit', $job) }}" class="text-gray-500 hover:text-gray-800">Edit</a>
                            <form method="POST" action="{{ route('hiring.jobs.update', $job) }}" class="inline">
                                @csrf @method('PUT')
                                <input type="hidden" name="title" value="{{ $job->title }}">
                                <input type="hidden" name="status" value="{{ $job->status === 'open' ? 'closed' : 'open' }}">
                                <button type="submit" class="text-gray-500 hover:text-gray-800">{{ $job->status === 'open' ? 'Close' : 'Reopen' }}</button>
                            </form>
                            <form method="POST" action="{{ route('hiring.jobs.destroy', $job) }}" class="inline" onsubmit="return confirm('Delete this role? Candidates stay in the pipeline.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-500 hover:text-red-700">Delete</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="p-4 text-sm text-gray-500">No roles yet. Open your first role above.</p>
                @endforelse
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function jdForm() {
                return {
                    busy: false,
                    message: '',
                    error: false,
                    aiReady: false,
                    init() {
                        this.aiReady = this.$root.dataset.aiReady === '1';
                    },
                    fillTemplate() {
                        const v = (ref) => (this.$refs[ref] ? this.$refs[ref].value.trim() : '');
                        const title = v('title') || 'this role';
                        const department = v('department') ? ' in our ' + v('department') + ' team' : '';
                        const location = v('location') ? ' in ' + v('location') : '';
                        const type = v('type') || 'Full-time';
                        const min = v('salary_min'), max = v('salary_max');
                        const pay = (min || max)
                            ? 'Salary: ₹' + Number(min || 0).toLocaleString('en-IN') + (max ? ' to ₹' + Number(max).toLocaleString('en-IN') : '') + ' per month, ' + type.toLowerCase() + '.'
                            : 'Salary: as per experience and market standards, ' + type.toLowerCase() + '.';
                        this.$refs.jd.value = [
                            'About the role',
                            'We are looking for a ' + title + ' to join us' + department + location + '. You will work closely with the owner and the team, and see the results of your work every day.',
                            '',
                            'What you will do',
                            '- Understand what the customer needs and explain our products or services clearly.',
                            '- Follow up on every enquiry on the same day and keep the records updated.',
                            '- Coordinate with the team to get the work delivered on time.',
                            '- Share a short update of your work at the end of each day.',
                            '- Suggest small improvements when you spot a better way of doing things.',
                            '',
                            'What we are looking for',
                            '- Good communication in Hindi or English; local language is a plus.',
                            '- Honest, punctual and comfortable using a smartphone.',
                            '- Willing to learn; experience in a similar role is helpful but not required.',
                            '- Able to handle customer questions calmly.',
                            '- Living in or near ' + (v('location') || 'the area') + ' preferred.',
                            '',
                            'Pay and benefits',
                            pay,
                            '',
                            'How to apply',
                            'Share your name, phone number and a short note about your experience. We will call shortlisted candidates within a few days.'
                        ].join('\n');
                        this.message = 'Template added. Edit the lines to match your business.';
                        this.error = false;
                    },
                    async writeWithAi() {
                        const v = (ref) => (this.$refs[ref] ? this.$refs[ref].value.trim() : '');
                        if (!v('title')) {
                            this.message = 'Enter a role title first.';
                            this.error = true;
                            return;
                        }
                        this.busy = true;
                        this.message = '';
                        this.error = false;
                        try {
                            const response = await fetch(this.$root.dataset.aiUrl, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                                body: JSON.stringify({
                                    title: v('title'),
                                    department: v('department'),
                                    location: v('location'),
                                    employment_type: v('type'),
                                    salary_min: v('salary_min') || null,
                                    salary_max: v('salary_max') || null
                                })
                            });
                            const data = await response.json();
                            if (!response.ok || !data.success) {
                                throw new Error(data.error || 'The AI could not write the description. Try again or use the template.');
                            }
                            this.$refs.jd.value = data.description;
                            this.message = data.warning || (data.cost > 0 ? 'Written with AI. Cost ₹' + Number(data.cost).toFixed(2) + ' from your AI wallet. Edit anything you like.' : 'Written with AI. Edit anything you like.');
                        } catch (err) {
                            this.message = err.message;
                            this.error = true;
                        } finally {
                            this.busy = false;
                        }
                    }
                };
            }
        </script>
    @endpush
</x-app-layout>
