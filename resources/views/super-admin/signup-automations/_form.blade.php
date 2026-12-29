@php
    /** @var \App\Models\SignupAutomation|null $automation */
    $automation = $automation ?? null;
    $isEdit = (bool) $automation;
@endphp

@php
    $formBodyParams = old('body_params') ? (json_decode(old('body_params'), true) ?: []) : ($automation->body_params ?? []);
    $formConditions = old('conditions') ? (json_decode(old('conditions'), true) ?: []) : ($automation->conditions ?? []);
@endphp
<div x-data="signupAutomationForm({
        triggerEvent: @js(old('trigger_event', $automation->trigger_event ?? 'signup_completed')),
        bodyParams: @js($formBodyParams),
        conditions: @js($formConditions),
     })"
     x-cloak>

    <form method="POST"
          action="{{ $isEdit ? route('super.signup-automations.update', $automation) : route('super.signup-automations.store') }}"
          @submit="syncHidden()">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="bg-gray-800 border border-gray-700 rounded-xl p-6 space-y-5">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Name</label>
                    <input type="text" name="name" value="{{ old('name', $automation->name ?? '') }}" required
                           class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white"
                           placeholder="e.g. Welcome message">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Journey event</label>
                    <select name="trigger_event" x-model="triggerEvent"
                            class="w-full px-3 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-gray-200">
                        @foreach($events as $key => $meta)
                            <option value="{{ $key }}">{{ $meta['label'] }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-500 mt-1" x-text="eventDescription()"></p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div x-show="triggerEvent === 'signup_abandoned'">
                    <label class="block text-sm font-medium text-gray-300 mb-1">Send after (hours of no progress)</label>
                    <input type="number" name="abandon_after_hours" min="0" max="720"
                           value="{{ old('abandon_after_hours', $automation->abandon_after_hours ?? 5) }}"
                           class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white">
                </div>

                <div x-show="triggerEvent === 'trial_ending'">
                    <label class="block text-sm font-medium text-gray-300 mb-1">Days before trial expiry</label>
                    <input type="number" name="trial_days_before" min="0" max="60"
                           value="{{ old('trial_days_before', $automation->trial_days_before ?? 3) }}"
                           class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white">
                </div>

                <div x-show="triggerEvent === 'signup_completed' || triggerEvent === 'trial_expired'">
                    <label class="block text-sm font-medium text-gray-300 mb-1">Delay (minutes)</label>
                    <input type="number" name="delay_minutes" min="0" max="20160"
                           value="{{ old('delay_minutes', $automation->delay_minutes ?? 0) }}"
                           class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white">
                    <p class="text-xs text-gray-500 mt-1">0 = send immediately.</p>
                </div>

                <div class="flex items-end">
                    <label class="inline-flex items-center gap-2 text-sm text-gray-300">
                        <input type="checkbox" name="is_active" value="1"
                               {{ old('is_active', $automation->is_active ?? true) ? 'checked' : '' }}
                               class="rounded bg-gray-700 border-gray-600">
                        Active
                    </label>
                </div>
            </div>

            <!-- Template -->
            @php
                $savedTemplate = old('template_name', $automation->template_name ?? '');
                $templateNames = collect($templates)->pluck('name')->filter()->values()->all();
            @endphp
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Whatify template</label>
                @if($templatesError)
                    <p class="text-xs text-yellow-400 mb-2">{{ $templatesError }}</p>
                @endif
                <select name="template_name" x-model="templateName"
                        class="w-full px-3 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-gray-200">
                    <option value="">— Select a template —</option>
                    @if($savedTemplate && !in_array($savedTemplate, $templateNames))
                        <option value="{{ $savedTemplate }}">{{ $savedTemplate }} (not in approved list)</option>
                    @endif
                    @foreach($templates as $t)
                        <option value="{{ $t['name'] ?? '' }}">
                            {{ $t['name'] ?? 'unnamed' }}@isset($t['category']) ({{ $t['category'] }})@endisset
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Template preview + variables -->
            <div x-show="templateName">
                <template x-if="selectedTemplate()">
                    <div class="mb-3 p-3 bg-gray-900/50 border border-gray-700 rounded-lg">
                        <p class="text-xs text-gray-400 mb-1">Template message</p>
                        <p class="text-sm text-gray-200 whitespace-pre-line"
                           x-text="templateBody(selectedTemplate()) || '(Whatify returned no body text for this template)'"></p>
                    </div>
                </template>

                <template x-if="!selectedTemplate()">
                    <p class="text-xs text-yellow-400 mb-2">
                        This template isn't in the approved list — enter its variables in order below.
                    </p>
                </template>

                <!-- Fixed variable slots, one per numbered placeholder in the template body -->
                <div x-show="varCount() > 0">
                    <label class="block text-sm font-medium text-gray-300 mb-2">Fill template variables</label>
                    <template x-for="i in varCount()" :key="i">
                        <div class="mb-2">
                            <div class="flex items-center gap-2">
                                <span class="text-xs text-gray-500 font-mono w-10" x-text="varLabel(i)"></span>
                                <select class="flex-1 px-3 py-2 bg-gray-700 border border-gray-600 rounded-lg text-gray-200 text-sm"
                                        :value="isCustom(i - 1) ? '__custom__' : (bodyParams[i - 1] || '')"
                                        @change="onVarSelect(i - 1, $event.target.value)">
                                    <option value="">— Select what fills this —</option>
                                    <template x-for="p in placeholders" :key="p.key">
                                        <option :value="'@{{' + p.key + '}}'" x-text="p.label"></option>
                                    </template>
                                    <option value="__custom__"> Custom text…</option>
                                </select>
                            </div>
                            <input type="text" x-show="isCustom(i - 1)"
                                   class="mt-1 ml-12 px-3 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white text-sm w-full max-w-md"
                                   :value="bodyParams[i - 1] || ''"
                                   @input="setBodyParam(i - 1, $event.target.value)"
                                   placeholder="Custom value for this variable">
                        </div>
                    </template>
                </div>

                <p x-show="selectedTemplate() && varCount() === 0" class="text-xs text-gray-500">
                    This template has no variables to fill.
                </p>

                <!-- Fallback: template not found, let admin add ordered variables manually -->
                <div x-show="!selectedTemplate()">
                    <template x-for="(param, i) in bodyParams" :key="i">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="text-xs text-gray-500 font-mono w-10" x-text="varLabel(i + 1)"></span>
                            <input type="text" x-model="bodyParams[i]"
                                   class="flex-1 px-3 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white text-sm"
                                   placeholder="Static text or a placeholder like @{{first_name}}">
                            <button type="button" @click="bodyParams.splice(i, 1)" class="text-red-400 text-xs"><x-icon name="x" class="h-4 w-4" /></button>
                        </div>
                    </template>
                    <button type="button" @click="bodyParams.push('')"
                            class="text-xs text-blue-400 hover:text-blue-300">+ Add variable</button>
                </div>

                <p class="text-xs text-gray-500 mt-2">
                    Available placeholders:
                    <span class="font-mono">@{{name}} @{{first_name}} @{{business_name}} @{{industry}} @{{trial_days}} @{{trial_price}} @{{signup_link}} @{{login_link}} @{{company}}</span>
                </p>
            </div>

            <!-- Conditions -->
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-sm font-medium text-gray-300">Conditions <span class="text-gray-500">(optional — all must match)</span></label>
                    <button type="button" @click="conditions.push({ field: 'industry', operator: 'equals', value: '' })"
                            class="text-xs text-blue-400 hover:text-blue-300">+ Add condition</button>
                </div>
                <template x-for="(c, i) in conditions" :key="i">
                    <div class="flex items-center gap-2 mb-2">
                        <select x-model="c.field" class="px-2 py-2 bg-gray-700 border border-gray-600 rounded-lg text-gray-200 text-sm">
                            <option value="industry">Industry</option>
                            <option value="plan">Plan</option>
                        </select>
                        <select x-model="c.operator" class="px-2 py-2 bg-gray-700 border border-gray-600 rounded-lg text-gray-200 text-sm">
                            <option value="equals">equals</option>
                            <option value="not_equals">not equals</option>
                            <option value="contains">contains</option>
                        </select>
                        <input type="text" x-model="c.value"
                               class="flex-1 px-3 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white text-sm"
                               placeholder="value (e.g. real_estate)">
                        <button type="button" @click="conditions.splice(i, 1)" class="text-red-400 text-xs"><x-icon name="x" class="h-4 w-4" /></button>
                    </div>
                </template>
            </div>

            <input type="hidden" name="body_params" :value="JSON.stringify(finalBodyParams())">
            <input type="hidden" name="conditions" :value="JSON.stringify(conditions)">

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="px-4 py-2.5 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-xl">
                    {{ $isEdit ? 'Save changes' : 'Create automation' }}
                </button>
                <a href="{{ route('super.signup-automations.index') }}" class="text-sm text-gray-400 hover:text-white">Cancel</a>
            </div>
        </div>
    </form>

    @if($isEdit)
        <div class="bg-gray-800 border border-gray-700 rounded-xl p-6 mt-6" x-data="{ phone: '', sending: false, result: null }">
            <h3 class="font-semibold text-white mb-2">Send a test</h3>
            <p class="text-xs text-gray-400 mb-3">Sends <span class="font-mono">{{ $automation->template_name }}</span> with sample values via the platform Whatify account.</p>
            <div class="flex items-center gap-2">
                <input type="text" x-model="phone" placeholder="10-digit number"
                       class="px-3 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white text-sm">
                <button type="button" :disabled="sending || !phone"
                        @click="sending = true; result = null;
                                fetch('{{ route('super.signup-automations.test', $automation) }}', {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                    body: JSON.stringify({ phone })
                                }).then(r => r.json()).then(d => { result = d.message || (d.success ? 'Sent' : 'Failed'); })
                                  .catch(() => result = 'Request failed').finally(() => sending = false)"
                        class="px-3 py-2 bg-gray-700 hover:bg-gray-600 text-white text-sm rounded-lg">
                    <span x-show="!sending">Send test</span>
                    <span x-show="sending" x-cloak>Sending…</span>
                </button>
            </div>
            <p x-show="result" class="text-xs text-gray-300 mt-2" x-text="result"></p>
        </div>
    @endif
</div>

@push('scripts')
<script>
    function signupAutomationForm(initial) {
        return {
            triggerEvent: initial.triggerEvent,
            templateName: @js(old('template_name', $automation->template_name ?? '')),
            bodyParams: Array.isArray(initial.bodyParams) ? [...initial.bodyParams] : [],
            bodyParamCustom: [],
            conditions: Array.isArray(initial.conditions) ? initial.conditions.map(c => ({ ...c })) : [],
            events: @js($events),
            templates: @js(array_values($templates)),
            placeholders: [
                { key: 'name',          label: 'Full name' },
                { key: 'first_name',    label: 'First name' },
                { key: 'business_name', label: 'Business name' },
                { key: 'industry',      label: 'Industry' },
                { key: 'trial_days',    label: 'Trial days left' },
                { key: 'trial_price',   label: 'Trial price' },
                { key: 'signup_link',   label: 'Signup link' },
                { key: 'login_link',    label: 'Login link' },
                { key: 'company',       label: 'Company name' },
            ],

            eventDescription() {
                return this.events[this.triggerEvent]?.description ?? '';
            },

            varLabel(n) { return '@{{' + n + '}}'; },

            selectedTemplate() {
                return this.templates.find(t => (t.name || '') === this.templateName) || null;
            },
            templateBody(t) {
                if (!t) return '';
                return t.body || t.body_text || t.text || t.content || '';
            },
            countPlaceholders(text) {
                if (!text) return 0;
                const matches = String(text).match(/\{\{\s*\d+\s*\}\}/g);
                return matches ? new Set(matches.map(s => s.replace(/\s/g, ''))).size : 0;
            },
            varCount() {
                const t = this.selectedTemplate();
                return t ? this.countPlaceholders(this.templateBody(t)) : 0;
            },
            isCustomValue(value) {
                if (!value) return false;
                return !this.placeholders.some(p => ('@{{' + p.key + '}}') === value);
            },
            isCustom(i) {
                if (this.bodyParamCustom[i]) return true;
                return this.isCustomValue(this.bodyParams[i]);
            },
            onVarSelect(i, value) {
                const flags = [...this.bodyParamCustom];
                while (flags.length <= i) flags.push(false);
                flags[i] = value === '__custom__';
                this.bodyParamCustom = flags;
                this.setBodyParam(i, value === '__custom__' ? '' : value);
            },
            setBodyParam(i, value) {
                const params = [...this.bodyParams];
                while (params.length <= i) params.push('');
                params[i] = value;
                this.bodyParams = params;
            },
            finalBodyParams() {
                const t = this.selectedTemplate();
                if (t) {
                    return this.bodyParams.slice(0, this.varCount());
                }
                return this.bodyParams.filter(v => v !== null && v !== undefined && v !== '');
            },
        };
    }
</script>
@endpush
