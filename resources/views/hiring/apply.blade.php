<x-guest-layout :title="'Apply for ' . $job->title" noindex>
    <div class="mx-auto w-full max-w-3xl">
        <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-black/5">
            <div class="border-b border-gray-100 bg-gray-50 px-6 py-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">We are hiring</p>
                <h1 class="mt-1 text-2xl font-bold text-gray-900">{{ $job->title }}</h1>
                @if ($job->department || $job->location || $job->employment_type || $job->salaryText())
                    <p class="mt-1 text-sm text-gray-500">{{ implode(' · ', array_filter([$job->department, $job->location, $job->employment_type, $job->salaryText() ?: null])) }}</p>
                @endif
            </div>

            <div class="grid gap-6 px-6 py-6 md:grid-cols-5">
                <div class="md:col-span-3">
                    @if ($job->description)
                        <h2 class="text-sm font-semibold text-gray-800">Job description</h2>
                        <div class="prose prose-sm mt-2 max-w-none whitespace-pre-line text-sm leading-relaxed text-gray-600">{{ $job->description }}</div>
                    @else
                        <p class="text-sm text-gray-600">Share your details and we will call you to explain the role.</p>
                    @endif
                </div>

                <form method="POST" action="{{ route('hiring.apply.submit', $job->public_uuid) }}" class="md:col-span-2">
                    @csrf
                    @if (session('success'))
                        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-800">{{ session('success') }}</div>
                    @endif
                    <h2 class="text-sm font-semibold text-gray-800">Apply now</h2>
                    <div class="mt-3 space-y-3">
                        <div>
                            <label class="text-xs font-medium text-gray-600">Full name</label>
                            <input type="text" name="name" value="{{ old('name') }}" required maxlength="160" class="input-field mt-1 py-2 text-sm" placeholder="Your name">
                        </div>
                        <div>
                            <label class="text-xs font-medium text-gray-600">Phone</label>
                            <input type="tel" name="phone" value="{{ old('phone') }}" required maxlength="24" class="input-field mt-1 py-2 text-sm" placeholder="10-digit mobile number">
                        </div>
                        <div>
                            <label class="text-xs font-medium text-gray-600">Email <span class="font-normal text-gray-400">(optional)</span></label>
                            <input type="email" name="email" value="{{ old('email') }}" maxlength="160" class="input-field mt-1 py-2 text-sm" placeholder="you@example.com">
                        </div>
                        <div>
                            <label class="text-xs font-medium text-gray-600">Expected salary per month <span class="font-normal text-gray-400">(optional)</span></label>
                            <input type="number" name="expected_salary" value="{{ old('expected_salary') }}" min="0" class="input-field mt-1 py-2 text-sm" placeholder="₹">
                        </div>
                        <div>
                            <label class="text-xs font-medium text-gray-600">About you <span class="font-normal text-gray-400">(optional)</span></label>
                            <textarea name="notes" rows="3" maxlength="2000" class="input-field mt-1 text-sm" placeholder="Your experience and why this role suits you">{{ old('notes') }}</textarea>
                        </div>
                        @error('name')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                        @error('phone')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                        @error('email')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                        @error('expected_salary')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                        <button type="submit" class="btn-primary w-full">Submit application</button>
                        <p class="text-center text-[11px] text-gray-400">Powered by Lead365</p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-guest-layout>
