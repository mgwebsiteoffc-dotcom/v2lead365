<x-app-layout>
    <x-slot:title>{{ $meeting->exists ? 'Edit meeting' : 'Schedule meeting' }}</x-slot:title>

    @include('modules.partials.header', [
        'title' => $meeting->exists ? 'Edit meeting' : 'Schedule meeting',
        'subtitle' => 'Set the time, place and contact — you can message the contact on WhatsApp from the list.',
        'icon' => 'clock',
        'backUrl' => route('meetings.index'),
    ])

    <form method="POST" action="{{ $meeting->exists ? route('meetings.update', $meeting) : route('meetings.store') }}" class="card max-w-3xl space-y-4 p-6">
        @csrf
        @if ($meeting->exists)@method('PUT')@endif
        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Title <span class="text-red-500">*</span></label>
            <input type="text" name="title" value="{{ old('title', $meeting->title) }}" required maxlength="200" class="input-field" placeholder="e.g. Demo call with Sharma Sweets">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Starts at <span class="text-red-500">*</span></label>
                <input type="datetime-local" name="starts_at" value="{{ old('starts_at', $meeting->starts_at?->format('Y-m-d\TH:i')) }}" required class="input-field">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Ends at</label>
                <input type="datetime-local" name="ends_at" value="{{ old('ends_at', $meeting->ends_at?->format('Y-m-d\TH:i')) }}" class="input-field">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Contact name</label>
                <input type="text" name="contact_name" value="{{ old('contact_name', $meeting->contact_name) }}" maxlength="160" class="input-field" placeholder="Client name">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Contact phone (WhatsApp)</label>
                <input type="tel" name="contact_phone" value="{{ old('contact_phone', $meeting->contact_phone) }}" maxlength="24" class="input-field" placeholder="98765 43210">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Location / meeting link</label>
                <input type="text" name="location" value="{{ old('location', $meeting->location) }}" maxlength="255" class="input-field" placeholder="Office, cafe or video link">
            </div>
            @if(($leads ?? collect())->isNotEmpty())
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Related lead <span class="text-xs font-normal text-gray-400">optional</span></label>
                    <select name="lead_id" class="input-field">
                        <option value="">None</option>
                        @foreach ($leads as $lead)
                            <option value="{{ $lead->id }}" {{ (string) old('lead_id', $meeting->lead_id ?? request('lead')) === (string) $lead->id ? 'selected' : '' }}>{{ $lead->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            @if ($meeting->exists)
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Status</label>
                    <select name="status" class="input-field">
                        @foreach ($statuses as $value => $label)<option value="{{ $value }}" {{ old('status', $meeting->status) === $value ? 'selected' : '' }}>{{ $label }}</option>@endforeach
                    </select>
                </div>
            @endif
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Notes / agenda</label>
            <textarea name="notes" rows="3" maxlength="5000" class="input-field" placeholder="What to cover, documents to carry…">{{ old('notes', $meeting->notes) }}</textarea>
        </div>
        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="btn-primary btn-sm">{{ $meeting->exists ? 'Save changes' : 'Schedule' }}</button>
            <a href="{{ route('meetings.index') }}" class="text-sm text-gray-500 hover:text-gray-800">Cancel</a>
        </div>
    </form>
</x-app-layout>
