{{-- Extra lead fields configured in Settings → Business fields (industry preset + admin edits). --}}
@php
    $values = old('custom_fields') ?? (isset($lead) && is_array($lead->custom_fields) ? $lead->custom_fields : []);
@endphp
@if (isset($businessFields) && $businessFields !== [])
    <div class="sm:col-span-2">
        <p class="text-sm font-semibold text-gray-800">Business fields <span class="font-normal text-gray-400">— set up in Settings → Business fields</span></p>
    </div>
    @foreach ($businessFields as $field)
        <div>
            <label for="cf_{{ $field['key'] }}" class="block text-sm font-medium text-gray-700 mb-1">{{ $field['label'] }}@if(!empty($field['required'])) <span class="text-red-500">*</span>@endif</label>
            @switch($field['type'])
                @case('textarea')
                    <textarea name="custom_fields[{{ $field['key'] }}]" id="cf_{{ $field['key'] }}" rows="2" class="input-field" placeholder="{{ $field['label'] }}"@if(!empty($field['required'])) required @endif>{{ $values[$field['key']] ?? '' }}</textarea>
                    @break
                @case('select')
                    <select name="custom_fields[{{ $field['key'] }}]" id="cf_{{ $field['key'] }}" class="input-field"@if(!empty($field['required'])) required @endif>
                        <option value="">Select…</option>
                        @foreach ($field['options'] ?? [] as $option)
                            <option value="{{ $option }}" @selected((string) ($values[$field['key']] ?? '') === (string) $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                    @break
                @default
                    <input type="{{ in_array($field['type'], ['number', 'email', 'tel', 'date']) ? $field['type'] : 'text' }}"
                           name="custom_fields[{{ $field['key'] }}]" id="cf_{{ $field['key'] }}" value="{{ $values[$field['key']] ?? '' }}"
                           class="input-field" placeholder="{{ $field['label'] }}"@if(!empty($field['required'])) required @endif>
            @endswitch
        </div>
    @endforeach
@endif
