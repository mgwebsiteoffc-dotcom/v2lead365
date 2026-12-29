<x-super-admin-layout>
    <x-slot:title>{{ $industryLabel }} preset</x-slot:title>

    <div class="max-w-6xl">
        <a href="{{ route('super.industries.index') }}" class="inline-flex items-center gap-1.5 text-sm text-gray-400 hover:text-gray-200 mb-4">
            <x-icon name="arrow-right" class="w-4 h-4 rotate-180" /> All industries
        </a>

        <div class="mb-6 flex flex-col md:flex-row md:items-start md:justify-between gap-3">
            <div>
                <h2 class="flex items-center gap-2 text-xl font-bold text-white"><x-icon name="layers" class="h-5 w-5 text-gray-400" /> {{ $industryLabel }} <span class="text-sm font-normal text-gray-500">preset</span></h2>
                <p class="mt-1 text-sm text-gray-400">The defaults every new organisation in this industry starts with. Existing organisations keep their own setup until they apply the preset.</p>
            </div>
            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium self-start {{ $editor['customised'] ? 'bg-blue-900/40 text-blue-300' : 'bg-gray-700 text-gray-400' }}">{{ $editor['customised'] ? 'Customised by you' : 'Built-in defaults' }}</span>
        </div>

        @if(session('success'))
            <div class="mb-6 p-4 bg-emerald-900/30 border border-emerald-800 rounded-lg text-emerald-300 text-sm">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="mb-6 p-4 bg-red-900/30 border border-red-800 rounded-lg text-red-300 text-sm">
                <p class="font-semibold">Please fix the following:</p>
                <ul class="mt-1 list-disc list-inside">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ route('super.industries.update', $industry) }}" id="industry-form" class="space-y-6" x-data="{ fieldCount: {{ count($editor['lead_fields']) }}, extraFields: [], signalCount: {{ count($editor['intent_signals']) }}, extraSignals: [], library: {{ \Illuminate\Support\Js::from($library) }}, used: {{ \Illuminate\Support\Js::from(array_column($editor['intent_signals'], 'key')) }} }">
            @csrf
            @method('PUT')

            {{-- 1. Wording --}}
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                <h3 class="text-base font-semibold text-white">1. Wording</h3>
                <p class="mt-1 text-xs text-gray-400">Used on bookings, payment links, WhatsApp confirmations and reminders. Placeholders like {booking} / {payment} pick these up automatically.</p>
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs text-gray-400 mb-1" for="booking">A booking is called</label>
                        <input type="text" id="booking" name="vocabulary[booking]" value="{{ old('vocabulary.booking', $editor['vocabulary']['booking'] ?? '') }}" maxlength="40" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                        <p class="mt-1 text-[11px] text-gray-500">Built-in: {{ $builtIn['vocabulary']['booking'] ?? '—' }}</p>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1" for="payment">The upfront payment is called</label>
                        <input type="text" id="payment" name="vocabulary[payment]" value="{{ old('vocabulary.payment', $editor['vocabulary']['payment'] ?? '') }}" maxlength="40" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                        <p class="mt-1 text-[11px] text-gray-500">Built-in: {{ $builtIn['vocabulary']['payment'] ?? '—' }}</p>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1" for="customer">The customer is called <span class="text-gray-500">(optional)</span></label>
                        <input type="text" id="customer" name="vocabulary[customer]" value="{{ old('vocabulary.customer', $editor['vocabulary']['customer'] ?? '') }}" maxlength="40" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                        <p class="mt-1 text-[11px] text-gray-500">Built-in: {{ $builtIn['vocabulary']['customer'] ?? '—' }}</p>
                    </div>
                </div>
            </div>

            {{-- 2. Lead fields --}}
            <div class="bg-gray-800 border border-gray-700 rounded-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-700 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold text-white">2. Lead fields</h3>
                        <p class="mt-1 text-xs text-gray-400">Rows save top-to-bottom. Phone, email and city are built-in lead columns and stay fixed.</p>
                    </div>
                    <button type="button" @click="extraFields.push(fieldCount++)" class="px-3 py-1.5 border border-gray-600 hover:bg-gray-700 text-gray-200 text-xs font-medium rounded-lg inline-flex items-center gap-1.5"><x-icon name="plus" class="h-4 w-4" /> Add field</button>
                </div>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-900/60 text-xs uppercase tracking-wider text-gray-500"><tr><th class="px-5 py-3 text-left">Label</th><th class="px-2 py-3 text-left w-36">Type</th><th class="px-2 py-3 text-left">Options <span class="normal-case">(dropdown, comma separated)</span></th><th class="px-2 py-3 w-20">Required</th><th class="px-3 py-3 w-12"></th></tr></thead>
                    <tbody class="divide-y divide-gray-700">
                        @foreach ($editor['lead_fields'] as $i => $field)
                            <tr class="align-top">
                                <td class="px-5 py-3">
                                    <input type="hidden" name="fields[{{ $i }}][key]" value="{{ $field['key'] }}">
                                    <input type="text" name="fields[{{ $i }}][label]" value="{{ old('fields.'.$i.'.label', $field['label']) }}" maxlength="60" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                                    <p class="mt-1 text-[11px] text-gray-500 font-mono">{{ $field['key'] }}</p>
                                </td>
                                <td class="px-2 py-3">
                                    <select name="fields[{{ $i }}][type]" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                                        @foreach ($types as $value => $label)<option value="{{ $value }}" @selected($field['type'] === $value)>{{ $label }}</option>@endforeach
                                    </select>
                                </td>
                                <td class="px-2 py-3"><input type="text" name="fields[{{ $i }}][options]" value="{{ old('fields.'.$i.'.options', implode(', ', $field['options'] ?? [])) }}" placeholder="Option A, Option B" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white"></td>
                                <td class="px-2 py-3"><input type="checkbox" name="fields[{{ $i }}][required]" value="1" {{ !empty($field['required']) ? 'checked' : '' }} class="h-4 w-4 rounded border-gray-600 text-blue-600"></td>
                                <td class="px-3 py-3 text-right">
                                    <input type="hidden" name="fields[{{ $i }}][core]" value="{{ !empty($field['core']) ? '1' : '0' }}">
                                    @if(empty($field['core']))
                                        <button type="button" @click="$el.closest('tr').remove()" class="text-gray-500 hover:text-red-400"><x-icon name="trash" class="h-4 w-4" /></button>
                                    @else
                                        <span class="text-[11px] text-gray-500">fixed</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        <template x-for="k in extraFields" :key="k">
                            <tr class="align-top bg-blue-900/10">
                                <td class="px-5 py-3"><input type="hidden" :name="`fields[${k}][key]`" value=""><input type="hidden" :name="`fields[${k}][core]`" value="0"><input type="text" :name="`fields[${k}][label]`" maxlength="60" placeholder="e.g. Preferred language" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white"></td>
                                <td class="px-2 py-3"><select :name="`fields[${k}][type]`" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">@foreach ($types as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></td>
                                <td class="px-2 py-3"><input type="text" :name="`fields[${k}][options]`" placeholder="Option A, Option B" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white"></td>
                                <td class="px-2 py-3"><input type="checkbox" :name="`fields[${k}][required]`" value="1" class="h-4 w-4 rounded border-gray-600 text-blue-600"></td>
                                <td class="px-3 py-3 text-right"><button type="button" @click="$el.closest('tr').remove()" class="text-gray-500 hover:text-red-400"><x-icon name="trash" class="h-4 w-4" /></button></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- 3. Intent signals --}}
            <div class="bg-gray-800 border border-gray-700 rounded-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-700">
                    <h3 class="text-base font-semibold text-white">3. Intent signals</h3>
                    <p class="mt-1 text-xs text-gray-400">The signals new organisations in this industry start with, in the order shown. Library signals fire automatically from the website pixel, WhatsApp and bookings; custom ones can be fired from the simulator or your own automations.</p>
                    <div class="mt-3 grid grid-cols-1 gap-2 md:grid-cols-[1fr_10rem_auto] md:items-end">
                        <div>
                            <label class="block text-xs text-gray-400 mb-1">Add from the library</label>
                            <select x-ref="libSelect" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                                <option value="">— Custom signal —</option>
                                @foreach (\App\Http\Controllers\SuperAdmin\IndustryController::libraryOptions($library, $editor['intent_signals']) as $key => [$label, $points, $description, $fits])
                                    <option value="{{ $key }}">{{ $label }} ({{ $points >= 0 ? '+' : '' }}{{ $points }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-400 mb-1">Points for the new signal</label>
                            <input type="number" x-ref="libPoints" value="10" min="-100" max="100" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                        </div>
                        <button type="button" class="px-3 py-2 border border-gray-600 hover:bg-gray-700 text-gray-200 text-xs font-medium rounded-lg inline-flex items-center justify-center gap-1.5"
                                @click="const k = $refs.libSelect.value; const d = library[k]; const pts = Number($refs.libPoints.value || 0); extraSignals.push({ key: k || '', label: d ? d[0] : '', points: d ? d[1] : pts, description: d ? (d[2] || '') : '' }); $refs.libSelect.value = ''; signalCount++;">
                            <x-icon name="plus" class="h-4 w-4" /> Add signal
                        </button>
                    </div>
                </div>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-900/60 text-xs uppercase tracking-wider text-gray-500"><tr><th class="px-5 py-3 text-left">Signal</th><th class="px-2 py-3 text-left">What it means</th><th class="px-2 py-3 w-24">Points</th><th class="px-3 py-3 w-12"></th></tr></thead>
                    <tbody class="divide-y divide-gray-700">
                        @foreach ($editor['intent_signals'] as $i => $signal)
                            <tr class="align-top">
                                <td class="px-5 py-3">
                                    <input type="hidden" name="signals[{{ $i }}][key]" value="{{ $signal['key'] }}">
                                    <input type="text" name="signals[{{ $i }}][label]" value="{{ old('signals.'.$i.'.label', $signal['label']) }}" maxlength="80" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                                    <p class="mt-1 text-[11px] text-gray-500"><span class="font-mono">{{ $signal['key'] }}</span>{{ $signal['custom'] ? ' · custom' : '' }}</p>
                                </td>
                                <td class="px-2 py-3"><input type="text" name="signals[{{ $i }}][description]" value="{{ old('signals.'.$i.'.description', $signal['description']) }}" maxlength="200" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-gray-300"></td>
                                <td class="px-2 py-3"><input type="number" name="signals[{{ $i }}][points]" value="{{ old('signals.'.$i.'.points', $signal['points']) }}" min="-100" max="100" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white"></td>
                                <td class="px-3 py-3 text-right"><button type="button" @click="$el.closest('tr').remove()" class="text-gray-500 hover:text-red-400"><x-icon name="trash" class="h-4 w-4" /></button></td>
                            </tr>
                        @endforeach
                        <template x-for="(s, idx) in extraSignals" :key="idx">
                            <tr class="align-top bg-blue-900/10">
                                <td class="px-5 py-3"><input type="hidden" :name="`signals[${signalCount + idx}][key]`" :value="s.key"><input type="text" :name="`signals[${signalCount + idx}][label]`" :value="s.label" maxlength="80" placeholder="e.g. Asked for home delivery" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white"></td>
                                <td class="px-2 py-3"><input type="text" :name="`signals[${signalCount + idx}][description]`" :value="s.description" maxlength="200" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-gray-300"></td>
                                <td class="px-2 py-3"><input type="number" :name="`signals[${signalCount + idx}][points]`" :value="s.points" min="-100" max="100" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white"></td>
                                <td class="px-3 py-3 text-right"><button type="button" @click="extraSignals.splice(idx, 1); signalCount--" class="text-gray-500 hover:text-red-400"><x-icon name="trash" class="h-4 w-4" /></button></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

        </form>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
            <span class="text-xs text-gray-500">Saving affects new organisations immediately. Existing ones only change when an admin applies the preset.</span>
            <div class="flex items-center gap-2">
                @if ($editor['customised'])
                    <form method="POST" action="{{ route('super.industries.reset', $industry) }}" class="inline" onsubmit="return confirm('Reset the {{ $industryLabel }} preset to the built-in defaults?')">
                        @csrf
                        <button type="submit" class="px-4 py-2 border border-gray-600 hover:bg-gray-700 text-gray-200 text-sm font-medium rounded-lg">Reset to built-in</button>
                    </form>
                @endif
                <button type="submit" form="industry-form" class="px-5 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg">Save preset</button>
            </div>
        </div>
    </div>
</x-super-admin-layout>
