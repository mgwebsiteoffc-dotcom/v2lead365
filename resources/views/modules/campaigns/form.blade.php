<x-app-layout>
    <x-slot:title>New campaign</x-slot:title>

    @include('modules.partials.header', [
        'title' => 'New campaign',
        'subtitle' => 'Pick who should receive it, write one message, and send it from the next screen.',
        'icon' => 'send',
        'backUrl' => route('campaigns.index'),
    ])

    <form method="POST" action="{{ $action }}" class="card max-w-3xl space-y-5 p-6" x-data="{ channel: '{{ old('channel', $campaign->channel) }}', mode: '{{ old('whatsapp_mode', $campaign->whatsapp_mode ?? 'links') }}', body: @json(old('body', '')) }">
        @csrf

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Campaign name <span class="text-red-500">*</span></label>
            <input type="text" name="name" value="{{ old('name') }}" required maxlength="160" class="input-field" placeholder="e.g. Diwali offer to all open leads">
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Send through <span class="text-red-500">*</span></label>
                <select name="channel" x-model="channel" required class="input-field">
                    @foreach ($channels as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-gray-500">
                    <span x-show="channel === 'email'">Delivered by email from your workspace address.</span>
                    <span x-show="channel === 'whatsapp'">From your own WhatsApp (links) or your WhatsApp Business number (automatic).</span>
                    <span x-show="channel === 'sms'">Delivered by SMS through the SMS provider configured for your workspace.</span>
                </p>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Who should receive it? <span class="text-red-500">*</span></label>
                <select name="audience" required class="input-field">
                    @foreach ($audiences as $value => $label)
                        <option value="{{ $value }}" {{ old('audience', $campaign->audience) === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-gray-500">
                    Leads with a contact for this channel:
                    <span x-show="channel === 'email'">{{ $audienceCounts[old('audience', $campaign->audience)]['email'] ?? 0 }} with an email (all leads: {{ $audienceCounts['all']['email'] }})</span>
                    <span x-show="channel !== 'email'">{{ $audienceCounts[old('audience', $campaign->audience)]['whatsapp'] ?? 0 }} with a phone (all leads: {{ $audienceCounts['all']['whatsapp'] }})</span>
                </p>
            </div>
        </div>

        <div x-show="channel === 'whatsapp'" class="rounded-lg border border-gray-200 bg-gray-50 p-4">
            <p class="mb-2 text-sm font-medium text-gray-700">How should the WhatsApp messages go out?</p>
            <label class="flex items-start gap-2 text-sm text-gray-700">
                <input type="radio" name="whatsapp_mode" value="links" x-model="mode" class="mt-1">
                <span><b>From my WhatsApp</b> — we prepare a personalised link for each customer; you tap, send, and tick it off. No setup needed.</span>
            </label>
            <label class="mt-2 flex items-start gap-2 text-sm {{ $whatsappConnected ? 'text-gray-700' : 'text-gray-400' }}">
                <input type="radio" name="whatsapp_mode" value="api" x-model="mode" class="mt-1" {{ $whatsappConnected ? '' : 'disabled' }}>
                <span><b>Automatically from my WhatsApp Business number</b> — @if ($whatsappConnected) uses an approved template and your connected number. @else <span class="text-amber-700">connect a WhatsApp Business number first (WhatsApp Inbox).</span> @endif</span>
            </label>
            <div x-show="mode === 'api'" class="mt-3 grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Approved template name <span class="text-red-500">*</span></label>
                    <input type="text" name="template_name" value="{{ old('template_name') }}" maxlength="120" class="input-field" placeholder="e.g. seasonal_offer_2026">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Template language</label>
                    <input type="text" name="template_language" value="{{ old('template_language', 'en') }}" maxlength="10" class="input-field" placeholder="en">
                </div>
                <p class="text-xs text-gray-500 sm:col-span-2">The message text below is kept for your records. Only the approved template is delivered, with the customer's name filled in when the template has a variable.</p>
            </div>
        </div>

        <div x-show="channel === 'email'">
            <label class="mb-1 block text-sm font-medium text-gray-700">Subject <span class="text-red-500">*</span></label>
            <input type="text" name="subject" value="{{ old('subject') }}" maxlength="200" class="input-field" placeholder="e.g. A Diwali thank-you from {name}'s favourite team">
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Message <span class="text-red-500">*</span></label>
            <textarea name="body" x-model="body" rows="6" required maxlength="5000" class="input-field" placeholder="Hi {name}, …">{{ old('body') }}</textarea>
            <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                <label class="inline-flex items-center gap-2 text-xs text-gray-600"><input type="checkbox" name="personalise" value="1" {{ old('personalise', true) ? 'checked' : '' }}> Replace {name} with each customer's name</label>
                <span class="text-xs text-gray-400"><span x-text="body.length"></span>/5000</span>
            </div>
        </div>

        <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 text-sm">
            <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-gray-500">Preview with the name “Rahul”</p>
            <p class="whitespace-pre-line text-gray-700" x-text="body.split('{name}').join('Rahul') || 'Start typing your message above…'"></p>
        </div>

        <div class="flex items-center gap-3 pt-1">
            <button type="submit" class="btn-primary btn-sm">Create campaign</button>
            <a href="{{ route('campaigns.index') }}" class="text-sm text-gray-500 hover:text-gray-800">Cancel</a>
        </div>
    </form>
</x-app-layout>
