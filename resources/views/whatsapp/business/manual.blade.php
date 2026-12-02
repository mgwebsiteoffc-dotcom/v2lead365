<x-app-layout>
    <x-slot:title>Add WhatsApp number manually</x-slot:title>

    <div class="mx-auto max-w-3xl space-y-6">
        <x-integration-tabs group="whatsapp" />

        <div class="card p-6">
            <a href="{{ $indexUrl }}" class="mb-2 inline-flex items-center gap-1 text-xs font-semibold text-gray-500 hover:text-gray-800">← WhatsApp Business number</a>
            <h2 class="text-xl font-bold tracking-tight text-gray-900">Add a number manually</h2>
            <p class="mt-1 text-sm leading-6 text-gray-500">
                Use this when the number already exists in a WhatsApp Business Account (for example one created through another Meta app) and Facebook login cannot see it.
                Copy the ids from <strong class="text-gray-700">Meta Business Suite → WhatsApp Manager</strong>: “Phone number ID” under Phone numbers and “WhatsApp Business Account ID” under Account info.
            </p>

            @if ($embeddedEnabled || $hasPageToken)
                <div class="mt-4 rounded-xl border border-blue-200 bg-blue-50/60 p-4 text-xs leading-5 text-blue-900">
                    <p class="font-semibold">Easier first</p>
                    <p class="mt-1">
                        @if ($hasPageToken)
                            <a href="{{ $indexUrl }}" class="font-semibold underline">“Find numbers from Facebook login”</a> links every number the connected Page's login can manage.
                        @endif
                        @if ($embeddedEnabled)
                            {{ $hasPageToken ? 'Or use ' : 'Use ' }}<a href="{{ $signupUrl }}" class="font-semibold underline">Embedded Signup</a> to create or claim a number through Meta's own dialog.
                        @endif
                    </p>
                </div>
            @endif

            <form method="post" action="{{ route('whatsapp-business.store-manual') }}" class="mt-6 space-y-5">
                @csrf
                @if ($errors->any())
                    <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="phone_number" class="mb-1 block text-sm font-medium text-gray-700">WhatsApp number <span class="text-red-500">*</span></label>
                        <input id="phone_number" type="text" name="phone_number" value="{{ old('phone_number') }}" maxlength="24" class="input-field" placeholder="+91 98765 43210" required>
                        <p class="mt-1 text-xs text-gray-400">With country code — the one customers see.</p>
                    </div>
                    <div>
                        <label for="display_name" class="mb-1 block text-sm font-medium text-gray-700">Verified business name <span class="text-xs font-normal text-gray-400">optional</span></label>
                        <input id="display_name" type="text" name="display_name" value="{{ old('display_name') }}" maxlength="120" class="input-field" placeholder="e.g. Sharma Sweets">
                    </div>
                    <div>
                        <label for="phone_number_id" class="mb-1 block text-sm font-medium text-gray-700">Phone number ID <span class="text-red-500">*</span></label>
                        <input id="phone_number_id" type="text" name="phone_number_id" value="{{ old('phone_number_id') }}" maxlength="60" class="input-field font-mono text-sm" placeholder="1093xxxxxxxxx" required inputmode="numeric">
                    </div>
                    <div>
                        <label for="waba_id" class="mb-1 block text-sm font-medium text-gray-700">WhatsApp Business Account ID <span class="text-red-500">*</span></label>
                        <input id="waba_id" type="text" name="waba_id" value="{{ old('waba_id') }}" maxlength="60" class="input-field font-mono text-sm" placeholder="1023xxxxxxxxx" required inputmode="numeric">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="access_token" class="mb-1 block text-sm font-medium text-gray-700">
                            Access token
                            <span class="text-xs font-normal text-gray-400">{{ $hasPageToken ? 'optional — the Facebook login of your connected Page is used when empty' : 'required — no Facebook Page is connected yet' }}</span>
                        </label>
                        <textarea id="access_token" name="access_token" rows="3" maxlength="2000" class="input-field font-mono text-xs" placeholder="EAAG…  (System User token with whatsapp_business_management + business_management, or a user token from the Meta app that owns the number)" {{ $hasPageToken ? '' : 'required' }}></textarea>
                        <p class="mt-1 text-xs text-gray-400">Stored on the number only, used to register it for the Cloud API and to subscribe webhooks. Business Settings → System Users → “Generate token” gives a long-lived one.</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700">
                        <x-icon name="whatsapp" class="mr-2 h-4 w-4" /> Connect number
                    </button>
                    <a href="{{ $indexUrl }}" class="text-sm font-semibold text-gray-500 hover:text-gray-800">Cancel</a>
                </div>
            </form>

            <div class="mt-6 rounded-xl border border-gray-200 bg-gray-50 p-4 text-xs leading-5 text-gray-500">
                <p class="font-semibold text-gray-700">What happens next</p>
                <ol class="mt-1 list-decimal pl-4">
                    <li>Lead365 registers the number for the Cloud API with a two-step verification PIN (stored so re-syncs never rotate it).</li>
                    <li>The Meta app is subscribed to the WABA's webhooks so chats reach Lead365.</li>
                    <li>Both steps confirmed → status <strong>Connected</strong>; otherwise <strong>Pending</strong> with a “Retry setup” button on the number.</li>
                </ol>
            </div>
        </div>
    </div>
</x-app-layout>
