<x-app-layout>
    <x-slot:title>{{ $job->exists ? 'Edit ' . $job->number : 'New service job' }}</x-slot:title>

    @include('modules.partials.header', [
        'title' => $job->exists ? 'Edit ' . $job->number : 'New service job',
        'subtitle' => 'Who the customer is, what needs doing, and who is going.',
        'icon' => 'wrench',
        'backUrl' => $job->exists ? route('service.show', $job) : route('service.index'),
    ])

    <form method="POST" action="{{ $action }}" class="card max-w-3xl space-y-4 p-6"
          x-data="{
              leads: @json($leads->mapWithKeys(fn ($l) => [$l->id => ['name' => $l->name, 'phone' => $l->phone]])),
              fill() {
                  const lead = this.leads[this.$refs.lead.value];
                  if (!lead) return;
                  if (!this.$refs.name.value) this.$refs.name.value = lead.name;
                  if (!this.$refs.phone.value) this.$refs.phone.value = lead.phone || '';
              }
          }">
        @csrf
        @if ($job->exists)@method('PUT')@endif

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">What needs doing? <span class="text-red-500">*</span></label>
            <input type="text" name="title" value="{{ old('title', $job->title) }}" required maxlength="200" class="input-field @error('title') border-red-500 @enderror" placeholder="e.g. AC not cooling in bedroom">
            @error('title')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            @if ($leads->isNotEmpty())
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Customer from leads <span class="text-xs font-normal text-gray-400">fills the details below</span></label>
                    <select name="lead_id" x-ref="lead" @change="fill()" class="input-field">
                        <option value="">Choose a lead or type the details</option>
                        @foreach ($leads as $lead)
                            <option value="{{ $lead->id }}" {{ (string) old('lead_id', $job->lead_id ?? request('lead')) === (string) $lead->id ? 'selected' : '' }}>{{ $lead->name }}@if ($lead->phone) · {{ $lead->phone }}@endif</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Customer name <span class="text-red-500">*</span></label>
                <input type="text" name="customer_name" x-ref="name" value="{{ old('customer_name', $job->customer_name) }}" required maxlength="160" class="input-field" placeholder="e.g. Rahul Sharma">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Phone</label>
                <input type="tel" name="customer_phone" x-ref="phone" value="{{ old('customer_phone', $job->customer_phone) }}" maxlength="24" class="input-field" placeholder="10-digit mobile">
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-sm font-medium text-gray-700">Service address</label>
                <input type="text" name="address" value="{{ old('address', $job->address) }}" maxlength="255" class="input-field" placeholder="Flat, street, area, city">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Type</label>
                <select name="type" class="input-field">
                    @foreach ($types as $value => $label)
                        <option value="{{ $value }}" {{ old('type', $job->type) === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Priority</label>
                <select name="priority" class="input-field">
                    @foreach ($priorities as $value => $label)
                        <option value="{{ $value }}" {{ old('priority', $job->priority) === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Assigned to</label>
                <select name="assigned_to" class="input-field">
                    <option value="">Unassigned</option>
                    @foreach ($members as $member)
                        <option value="{{ $member->id }}" {{ (string) old('assigned_to', $job->assigned_to) === (string) $member->id ? 'selected' : '' }}>{{ $member->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Scheduled for</label>
                <input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at', $job->scheduled_at?->format('Y-m-d\TH:i')) }}" class="input-field">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Status</label>
                <select name="status" class="input-field">
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" {{ old('status', $job->status) === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Amount to bill <span class="text-xs font-normal text-gray-400">₹, optional</span></label>
                <input type="number" name="amount" min="0" step="0.01" value="{{ old('amount', $job->amount) }}" class="input-field" placeholder="0.00">
            </div>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Details for the technician</label>
            <textarea name="description" rows="3" class="input-field" maxlength="5000" placeholder="Model number, warranty status, what the customer said, parts to carry…">{{ old('description', $job->description) }}</textarea>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="btn-primary btn-sm">{{ $job->exists ? 'Save changes' : 'Add job' }}</button>
            <a href="{{ $job->exists ? route('service.show', $job) : route('service.index') }}" class="text-sm text-gray-500 hover:text-gray-800">Cancel</a>
        </div>
    </form>
</x-app-layout>
