<x-app-layout>
    <x-slot:title>WhatsApp business profile · {{ $label }}</x-slot:title>

    <div class="mx-auto max-w-3xl space-y-6">
        <x-integration-tabs group="whatsapp" />

        <div class="card p-6">
            <a href="{{ $indexUrl }}" class="mb-2 inline-flex items-center gap-1 text-xs font-semibold text-gray-500 hover:text-gray-800">← WhatsApp Business number</a>
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold tracking-tight text-gray-900">Business profile</h2>
                    <p class="mt-1 text-sm text-gray-500">{{ $label }} · what customers see above the chat (name, about, address, websites).</p>
                </div>
                @if (!empty($profile['picture']))
                    <img src="{{ $profile['picture'] }}" alt="" class="h-14 w-14 rounded-full border border-gray-200 object-cover">
                @endif
            </div>

            @if (session('success'))<div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('success') }}</div>@endif
            @if (session('error'))<div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">{{ session('error') }}</div>@endif

            @if ($profile === null)
                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    This number has no stored access token, so the profile cannot be read from Meta. Reconnect it (Retry setup or add it again) first.
                </div>
            @else
                <dl class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div><dt class="text-xs font-medium text-gray-500">Verified name (set by Meta)</dt><dd class="mt-0.5 font-medium text-gray-900">{{ $profile['name'] ?: '—' }}</dd></div>
                    <div><dt class="text-xs font-medium text-gray-500">Messaging limit</dt><dd class="mt-0.5 font-medium text-gray-900">{{ $profile['messaging_limit'] ? $profile['messaging_limit'] . ' business chats / 24 h' : '—' }}{{ $profile['quality'] ? ' · quality ' . strtoupper($profile['quality']) : '' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs font-medium text-gray-500">About</dt><dd class="mt-0.5 text-gray-800">{{ $profile['about'] ?: '—' }} <span class="text-xs text-gray-400">(edited in the WhatsApp Business app or Business Manager, not via API)</span></dd></div>
                </dl>

                <form method="post" action="{{ route('whatsapp-business.profile.update', $account) }}" class="mt-6 space-y-5">
                    @csrf
                    @if ($errors->any())
                        <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                            <ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="vertical" class="mb-1 block text-sm font-medium text-gray-700">Business category</label>
                            <select id="vertical" name="vertical" class="input-field">
                                <option value="">— not set —</option>
                                @foreach ($verticals as $vertical)
                                    <option value="{{ $vertical }}" @selected(old('vertical', $profile['vertical']) === $vertical)>{{ $vertical }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-gray-400">Meta's list; once set it cannot be emptied.</p>
                        </div>
                        <div>
                            <label for="email" class="mb-1 block text-sm font-medium text-gray-700">Public email</label>
                            <input id="email" type="email" name="email" value="{{ old('email', $profile['email']) }}" maxlength="128" class="input-field" placeholder="hello@example.com">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="address" class="mb-1 block text-sm font-medium text-gray-700">Address</label>
                            <input id="address" type="text" name="address" value="{{ old('address', $profile['address']) }}" maxlength="256" class="input-field" placeholder="Shop 12, MG Road, Jaipur 302001">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="description" class="mb-1 block text-sm font-medium text-gray-700">Description</label>
                            <textarea id="description" name="description" rows="3" maxlength="512" class="input-field" placeholder="What you sell, opening hours, delivery areas…">{{ old('description', $profile['description']) }}</textarea>
                        </div>
                        @foreach ([0, 1] as $index)
                            <div class="sm:col-span-2">
                                <label for="websites_{{ $index }}" class="mb-1 block text-sm font-medium text-gray-700">Website {{ $index + 1 }} <span class="text-xs font-normal text-gray-400">{{ $index === 1 ? 'optional' : '' }}</span></label>
                                <input id="websites_{{ $index }}" type="url" name="websites[{{ $index }}]" value="{{ old('websites.' . $index, $profile['websites'][$index] ?? '') }}" maxlength="256" class="input-field" placeholder="https://…">
                            </div>
                        @endforeach
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">Save profile</button>
                        <a href="{{ $indexUrl }}" class="text-sm font-semibold text-gray-500 hover:text-gray-800">Cancel</a>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
