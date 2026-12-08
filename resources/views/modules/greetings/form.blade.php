<x-app-layout>
    <x-slot:title>{{ $isEdit ? 'Edit greeting' : 'New greeting' }}</x-slot:title>

    @include('modules.partials.header', [
        'title' => $isEdit ? 'Edit greeting' : 'New greeting',
        'subtitle' => 'Write the message once; the send page gives you one WhatsApp link per customer.',
        'icon' => 'heart',
        'backUrl' => route('greetings.index'),
    ])

    <form method="POST" action="{{ $isEdit ? route('greetings.update', $greeting) : route('greetings.store') }}" class="card max-w-3xl space-y-4 p-6">
        @csrf
        @if ($isEdit)@method('PUT')@endif
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Title <span class="text-red-500">*</span></label>
                <input type="text" name="title" value="{{ old('title', $greeting->title) }}" required maxlength="160" class="input-field" placeholder="e.g. Diwali wishes 2026">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Occasion</label>
                <select name="occasion" class="input-field">
                    @foreach ($occasions as $value => $label)<option value="{{ $value }}" {{ old('occasion', $greeting->occasion) === $value ? 'selected' : '' }}>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Send to</label>
                <select name="audience" class="input-field">
                    @foreach ($audiences as $value => $label)<option value="{{ $value }}" {{ old('audience', $greeting->audience) === $value ? 'selected' : '' }}>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Remind me on <span class="text-xs font-normal text-gray-400">optional</span></label>
                <input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at', $greeting->scheduled_at?->format('Y-m-d\TH:i')) }}" class="input-field">
            </div>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Message <span class="text-red-500">*</span> <span class="text-xs font-normal text-gray-400">{{ strlen($greeting->message) }}/1000 — emojis welcome</span></label>
            <textarea name="message" rows="5" required maxlength="1000" class="input-field" placeholder="Happy Diwali! May this festival bring prosperity to you and your family. — Sharma Sweets">{{ old('message', $greeting->message) }}</textarea>
        </div>
        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="btn-primary btn-sm">{{ $isEdit ? 'Save changes' : 'Save greeting' }}</button>
            <a href="{{ route('greetings.index') }}" class="text-sm text-gray-500 hover:text-gray-800">Cancel</a>
        </div>
    </form>
</x-app-layout>
