<x-app-layout>
    <x-slot:title>Business fields</x-slot:title>

    <div class="max-w-5xl mx-auto">
        <div class="mb-6">
            <h2 class="text-xl font-bold text-gray-800">Settings</h2>
        </div>

        @include('settings.partials.nav')

        @if(session('success'))<div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="mb-4 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>@endif

        <div class="card p-5 mb-6">
            <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                <div>
                    <h3 class="text-base font-semibold text-gray-800">Your industry</h3>
                    <p class="text-sm text-gray-500 mt-1">Lead365 adapts its fields, wording and intent signals to the type of business you run. Current industry: <b>{{ $industryLabel }}</b>.</p>
                    <p class="text-xs text-gray-400 mt-1">Change it in <a href="{{ route('settings.index') }}" class="underline">Profile</a> → Business profile. Intent signals are tuned on the <a href="{{ route('intent-signals.index') }}" class="underline">Intent signals</a> page.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 self-start rounded-full bg-blue-50 border border-blue-100 px-3 py-1 text-xs text-blue-700 whitespace-nowrap"><x-icon name="layers" class="h-4 w-4" /> {{ $industryLabel }}</span>
            </div>
        </div>

        <div class="grid lg:grid-cols-3 gap-6 mb-6"
             x-data="{ count: {{ count($fields) }}, extra: [] }">
            {{-- Lead fields --}}
            <form method="POST" action="{{ route('settings.fields.update') }}" class="lg:col-span-2 card overflow-hidden" id="fields-form">
                @csrf
                @method('PUT')
                <div class="px-5 py-4 border-b border-gray-100 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold text-gray-800">Lead fields</h3>
                        <p class="text-gray-500 text-sm">What your reps fill in on every lead — and what new leads from forms, flows and the website carry. Rename, reorder, remove or add fields freely; they appear on the Add / Edit lead form and the lead page.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="extra.push(count++)" class="btn-secondary btn-sm inline-flex items-center gap-1.5"><x-icon name="plus" class="h-4 w-4" /> Add field</button>
                        <button type="submit" class="btn-primary btn-sm">Save fields</button>
                    </div>
                </div>

                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-5 py-3 text-left w-8"></th>
                            <th class="px-2 py-3 text-left">Field label</th>
                            <th class="px-2 py-3 text-left w-36">Type</th>
                            <th class="px-2 py-3 text-left">Options <span class="normal-case">(for dropdowns, comma separated)</span></th>
                            <th class="px-2 py-3 text-left w-20">Required</th>
                            <th class="px-3 py-3 w-12"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($fields as $i => $field)
                            <tr class="align-top">
                                <td class="px-5 py-3 text-gray-300 select-none"><x-icon name="menu" class="h-4 w-4" /></td>
                                <td class="px-2 py-3">
                                    <input type="hidden" name="fields[{{ $i }}][key]" value="{{ $field['key'] }}">
                                    <input type="hidden" name="fields[{{ $i }}][_order]" value="{{ $i }}">
                                    <input type="text" name="fields[{{ $i }}][label]" value="{{ old('fields.'.$i.'.label', $field['label']) }}" maxlength="60" required class="w-full rounded-md border-gray-300 text-sm">
                                    <p class="mt-1 text-[11px] text-gray-400 font-mono">{{ $field['key'] }}@if(!empty($field['core'])) · built-in column @endif</p>
                                </td>
                                <td class="px-2 py-3">
                                    <select name="fields[{{ $i }}][type]" class="w-full rounded-md border-gray-300 text-sm">
                                        @foreach ($types as $value => $label)
                                            <option value="{{ $value }}" @selected($field['type'] === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-2 py-3"><input type="text" name="fields[{{ $i }}][options]" value="{{ old('fields.'.$i.'.options', implode(', ', $field['options'] ?? [])) }}" placeholder="Option A, Option B" class="w-full rounded-md border-gray-300 text-sm"></td>
                                <td class="px-2 py-3"><input type="checkbox" name="fields[{{ $i }}][required]" value="1" {{ !empty($field['required']) ? 'checked' : '' }} class="h-4 w-4 rounded border-gray-300 text-blue-600"></td>
                                <td class="px-3 py-3 text-right">
                                    @if (empty($field['core']))
                                        <button type="button" @click="$el.closest('tr').remove()" title="Remove this field" class="text-gray-300 hover:text-red-600"><x-icon name="trash" class="h-4 w-4" /></button>
                                    @else
                                        <span class="text-[11px] text-gray-400" title="Phone, email and city map to built-in lead columns and cannot be removed">fixed</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        <template x-for="k in extra" :key="k">
                            <tr class="align-top bg-blue-50/40">
                                <td class="px-5 py-3 text-gray-300 select-none"><x-icon name="menu" class="h-4 w-4" /></td>
                                <td class="px-2 py-3">
                                    <input type="hidden" :name="`fields[${k}][key]`" value="">
                                    <input type="hidden" :name="`fields[${k}][_order]`" :value="k">
                                    <input type="text" :name="`fields[${k}][label]`" maxlength="60" placeholder="e.g. Preferred language" class="w-full rounded-md border-gray-300 text-sm">
                                </td>
                                <td class="px-2 py-3">
                                    <select :name="`fields[${k}][type]`" class="w-full rounded-md border-gray-300 text-sm">
                                        @foreach ($types as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-2 py-3"><input type="text" :name="`fields[${k}][options]`" placeholder="Option A, Option B" class="w-full rounded-md border-gray-300 text-sm"></td>
                                <td class="px-2 py-3"><input type="checkbox" :name="`fields[${k}][required]`" value="1" class="h-4 w-4 rounded border-gray-300 text-blue-600"></td>
                                <td class="px-3 py-3 text-right"><button type="button" @click="$el.closest('tr').remove()" class="text-gray-300 hover:text-red-600"><x-icon name="trash" class="h-4 w-4" /></button></td>
                            </tr>
                        </template>
                    </tbody>
                </table>

                <div class="px-5 py-4 border-t border-gray-100 flex flex-wrap items-center justify-between gap-3">
                    <p class="text-xs text-gray-400">Rows save top-to-bottom. Built-in fields (phone, email, city) stay — they map to real columns used by search, routing and WhatsApp.</p>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="btn-primary btn-sm">Save fields</button>
                    </div>
                </div>
            </form>

            {{-- Wording + preset --}}
            <div class="space-y-6">
                <form method="POST" action="{{ route('settings.vocabulary') }}" class="card p-5 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <h3 class="text-base font-semibold text-gray-800">Wording</h3>
                        <p class="text-gray-500 text-sm">How bookings, payments and messages name things for a {{ $industryLabel }} business.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1" for="booking">A booking is called</label>
                        <input type="text" id="booking" name="booking" value="{{ old('booking', $vocabulary['booking']) }}" maxlength="40" required class="w-full rounded-md border-gray-300 text-sm px-3 py-2">
                        <p class="mt-1 text-[11px] text-gray-400">e.g. Site visit, Appointment, Test drive, Demo class, Table reservation</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1" for="payment">The upfront payment is called</label>
                        <input type="text" id="payment" name="payment" value="{{ old('payment', $vocabulary['payment']) }}" maxlength="40" required class="w-full rounded-md border-gray-300 text-sm px-3 py-2">
                        <p class="mt-1 text-[11px] text-gray-400">e.g. Token, Advance, Registration fee, Joining fee, Premium</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1" for="customer">Your customer is called <span class="text-gray-400">(optional)</span></label>
                        <input type="text" id="customer" name="customer" value="{{ old('customer', $vocabulary['customer']) }}" maxlength="40" class="w-full rounded-md border-gray-300 text-sm px-3 py-2">
                    </div>
                    <button type="submit" class="btn-primary btn-sm">Save wording</button>
                </form>

                <form method="POST" action="{{ route('settings.fields.reset') }}" class="card p-5">
                    @csrf
                    <h3 class="text-base font-semibold text-gray-800">Industry preset</h3>
                    <p class="text-gray-500 text-sm mt-1">Start again from the fields Lead365 recommends for <b>{{ $industryLabel }}</b>:</p>
                    <ul class="mt-3 space-y-1 text-sm text-gray-600">
                        @foreach ($preset as $field)
                            <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-blue-400"></span>{{ $field['label'] }} <span class="text-xs text-gray-400">{{ $types[$field['type']] ?? $field['type'] }}</span></li>
                        @endforeach
                    </ul>
                    <button type="submit" class="btn-secondary btn-sm mt-4" onclick="return confirm('Replace your current lead fields with the {{ $industryLabel }} preset?')">Apply {{ $industryLabel }} preset</button>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>
