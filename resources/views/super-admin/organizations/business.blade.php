<x-super-admin-layout>
    <x-slot:title>{{ $organization->name }} — Business setup</x-slot:title>

    <a href="{{ route('super.organizations.show', $organization) }}" class="inline-flex items-center gap-1.5 text-sm text-gray-400 hover:text-gray-200 mb-4">
        <x-icon name="arrow-right" class="w-4 h-4 rotate-180" /> {{ $organization->name }}
    </a>

    <div class="max-w-6xl">
        <div class="bg-gray-800 border border-gray-700 rounded-xl p-5 mb-6 flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
            <div>
                <h2 class="flex items-center gap-2 text-xl font-bold text-white"><x-icon name="layers" class="h-5 w-5 text-gray-400" /> Business setup</h2>
                <p class="mt-1 text-sm text-gray-400">
                    Industry, lead fields, wording and intent signals for <b class="text-gray-200">{{ $organization->name }}</b> — the same settings the organisation admin sees under Settings → Business fields and Intent signals, managed for them.
                </p>
                <p class="mt-1 text-xs text-gray-500">Current industry: <b class="text-gray-300">{{ $industryLabel }}</b>@if(!$usesPresetFields) · fields customised by the organisation @endif</p>
            </div>
            <form method="POST" action="{{ route('super.organizations.business.apply-preset', $organization) }}" onsubmit="return confirm('Replace this organisation\'s fields, wording and intent signals with the current {{ $industryLabel }} preset?')">
                @csrf
                <button type="submit" class="px-4 py-2 border border-gray-600 hover:bg-gray-700 text-gray-200 text-sm font-medium rounded-lg whitespace-nowrap">Apply {{ $industryLabel }} preset</button>
            </form>
        </div>

        @if(session('success'))
            <div class="mb-6 p-4 bg-emerald-900/30 border border-emerald-800 rounded-lg text-emerald-300 text-sm">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="mb-6 p-4 bg-red-900/30 border border-red-800 rounded-lg text-red-300 text-sm">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="mb-6 p-4 bg-red-900/30 border border-red-800 rounded-lg text-red-300 text-sm"><ul class="list-disc list-inside">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                {{-- Industry --}}
                <form method="POST" action="{{ route('super.organizations.business.industry', $organization) }}" class="bg-gray-800 border border-gray-700 rounded-xl p-5">
                    @csrf @method('PUT')
                    <h3 class="text-base font-semibold text-white">Industry</h3>
                    <p class="mt-1 text-xs text-gray-400">Drives the default wording, lead fields and intent signals. Changing it does not overwrite what was customised below.</p>
                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-[1fr_auto] sm:items-end">
                        <div>
                            <label class="block text-xs text-gray-400 mb-1" for="industry">Industry</label>
                            <select id="industry" name="industry" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                                @foreach ($industries as $key => $label)
                                    <option value="{{ $key }}" @selected($organization->industry === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg">Save industry</button>
                    </div>
                </form>

                {{-- Lead fields --}}
                <form method="POST" action="{{ route('super.organizations.business.fields', $organization) }}" class="bg-gray-800 border border-gray-700 rounded-xl overflow-hidden" x-data="{ count: {{ count($fields) }}, extra: [] }">
                    @csrf @method('PUT')
                    <div class="px-5 py-4 border-b border-gray-700 flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="text-base font-semibold text-white">Lead fields</h3>
                            <p class="mt-1 text-xs text-gray-400">What reps fill in on Add / Edit lead. {{ count($presetFields) }} fields in the {{ $industryLabel }} preset.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="extra.push(count++)" class="px-3 py-1.5 border border-gray-600 hover:bg-gray-700 text-gray-200 text-xs font-medium rounded-lg inline-flex items-center gap-1.5"><x-icon name="plus" class="h-4 w-4" /> Add field</button>
                            <button type="submit" class="px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white text-xs font-medium rounded-lg">Save fields</button>
                        </div>
                    </div>
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-900/60 text-xs uppercase tracking-wider text-gray-500"><tr><th class="px-5 py-3 text-left">Label</th><th class="px-2 py-3 text-left w-36">Type</th><th class="px-2 py-3 text-left">Options</th><th class="px-2 py-3 w-20">Required</th><th class="px-3 py-3 w-12"></th></tr></thead>
                        <tbody class="divide-y divide-gray-700">
                            @foreach ($fields as $i => $field)
                                <tr class="align-top">
                                    <td class="px-5 py-3">
                                        <input type="hidden" name="fields[{{ $i }}][key]" value="{{ $field['key'] }}">
                                        <input type="hidden" name="fields[{{ $i }}][core]" value="{{ !empty($field['core']) ? '1' : '0' }}">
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
                                        @if(empty($field['core']))<button type="button" @click="$el.closest('tr').remove()" class="text-gray-500 hover:text-red-400"><x-icon name="trash" class="h-4 w-4" /></button>@else<span class="text-[11px] text-gray-500">fixed</span>@endif
                                    </td>
                                </tr>
                            @endforeach
                            <template x-for="k in extra" :key="k">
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
                </form>

                {{-- Intent signals --}}
                <div class="bg-gray-800 border border-gray-700 rounded-xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-gray-700">
                        <h3 class="text-base font-semibold text-white">Intent signals</h3>
                        <p class="mt-1 text-xs text-gray-400">Points the organisation's leads are scored with. Preset signals are hidden when removed and can be added back; custom signals are deleted.</p>
                    </div>
                    @if ($owner)
                        <form method="POST" action="{{ route('super.organizations.business.signals', $organization) }}" id="signals-form">
                            @csrf @method('PUT')
                            <table class="min-w-full text-sm">
                                <thead class="bg-gray-900/60 text-xs uppercase tracking-wider text-gray-500"><tr><th class="px-5 py-3 text-left">Signal</th><th class="px-2 py-3 w-24">Points</th><th class="px-2 py-3 w-16">On</th><th class="px-3 py-3 w-12"></th></tr></thead>
                                <tbody class="divide-y divide-gray-700">
                                    @foreach ($rules as $rule)
                                        <tr>
                                            <td class="px-5 py-3">
                                                <input type="text" name="labels[{{ $rule->key }}]" value="{{ old('labels.'.$rule->key, $rule->label) }}" maxlength="80" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                                                <p class="mt-1 text-[11px] text-gray-500"><span class="font-mono">{{ $rule->key }}</span>@if($rule->isCustom()) · custom @endif</p>
                                            </td>
                                            <td class="px-2 py-3"><input type="number" name="points[{{ $rule->key }}]" value="{{ $rule->points }}" min="-100" max="100" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white"></td>
                                            <td class="px-2 py-3"><input type="checkbox" name="enabled[]" value="{{ $rule->key }}" {{ $rule->enabled ? 'checked' : '' }} class="h-4 w-4 rounded border-gray-600 text-blue-600"></td>
                                            <td class="px-3 py-3 text-right"><button type="submit" name="remove[]" value="{{ $rule->key }}" class="text-gray-500 hover:text-red-400" onclick="return confirm('Remove this signal?')"><x-icon name="trash" class="h-4 w-4" /></button></td>
                                        </tr>
                                    @endforeach
                                    @if ($rules->isEmpty())
                                        <tr><td colspan="4" class="px-5 py-6 text-center text-sm text-gray-500">No signals yet.</td></tr>
                                    @endif
                                </tbody>
                            </table>
                            <div class="px-5 py-4 border-t border-gray-700 flex justify-end">
                                <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg">Save signals</button>
                            </div>
                        </form>

                        <form method="POST" action="{{ route('super.organizations.business.signals.store', $organization) }}" class="px-5 py-4 border-t border-gray-700 grid grid-cols-1 gap-3 md:grid-cols-[1fr_1fr_6rem_auto] md:items-end">
                            @csrf
                            <div>
                                <label class="block text-xs text-gray-400 mb-1">From the library</label>
                                <select name="key" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                                    <option value="">— Custom signal —</option>
                                    @foreach ($library as $key => [$label, $points, $description])
                                        <option value="{{ $key }}">{{ $label }} ({{ $points >= 0 ? '+' : '' }}{{ $points }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-400 mb-1">Or a new name</label>
                                <input type="text" name="label" value="{{ old('label') }}" maxlength="80" placeholder="e.g. Attended open house" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-400 mb-1">Points</label>
                                <input type="number" name="points" value="{{ old('points', 10) }}" min="-100" max="100" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                            </div>
                            <button type="submit" class="px-3 py-2 border border-gray-600 hover:bg-gray-700 text-gray-200 text-xs font-medium rounded-lg inline-flex items-center justify-center gap-1.5"><x-icon name="plus" class="h-4 w-4" /> Add signal</button>
                        </form>
                    @else
                        <p class="px-5 py-6 text-sm text-amber-300 bg-amber-900/20">This organisation has no admin user yet — intent signals become available once its owner account exists.</p>
                    @endif
                </div>
            </div>

            <div class="space-y-6">
                {{-- Wording --}}
                <form method="POST" action="{{ route('super.organizations.business.vocabulary', $organization) }}" class="bg-gray-800 border border-gray-700 rounded-xl p-5 space-y-4">
                    @csrf @method('PUT')
                    <div>
                        <h3 class="text-base font-semibold text-white">Wording</h3>
                        <p class="mt-1 text-xs text-gray-400">How bookings, payments and messages name things for this organisation.</p>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1" for="booking">A booking is called</label>
                        <input type="text" id="booking" name="booking" value="{{ old('booking', $vocabulary['booking']) }}" maxlength="40" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                        <p class="mt-1 text-[11px] text-gray-500">{{ $industryLabel }} default: {{ $presetVocabulary['booking'] ?? '—' }}</p>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1" for="payment">The upfront payment is called</label>
                        <input type="text" id="payment" name="payment" value="{{ old('payment', $vocabulary['payment']) }}" maxlength="40" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                        <p class="mt-1 text-[11px] text-gray-500">{{ $industryLabel }} default: {{ $presetVocabulary['payment'] ?? '—' }}</p>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1" for="customer">The customer is called <span class="text-gray-600">(optional)</span></label>
                        <input type="text" id="customer" name="customer" value="{{ old('customer', $vocabulary['customer']) }}" maxlength="40" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                    </div>
                    <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg">Save wording</button>
                </form>

                <div class="bg-gray-800 border border-gray-700 rounded-xl p-5 text-xs text-gray-400">
                    <p class="font-semibold text-gray-200">Where the admin sees this</p>
                    <p class="mt-2">Inside the app the organisation admin has the same options under <span class="text-gray-300">Settings → Business fields</span> (fields and wording) and <span class="text-gray-300">Intent signals</span> (points, names, adding and removing signals).</p>
                    <p class="mt-2">Platform-wide defaults for every {{ $industryLabel }} organisation are edited under <a href="{{ route('super.industries.edit', $organization->industry) }}" class="text-blue-300 hover:underline">Industries & fields</a>.</p>
                </div>
            </div>
        </div>
    </div>
</x-super-admin-layout>
