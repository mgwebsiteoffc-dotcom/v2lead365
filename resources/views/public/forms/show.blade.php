<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $form->title ?? $form->name }}</title>
    @vite(['resources/css/app.css'])
    <style>
        body { background-color: {{ $form->background_color }}; color: {{ $form->text_color }}; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-lg">
        <!-- Thank You State -->
        <div class="bg-white rounded-2xl shadow-lg p-8 text-center border" x-data="{}" x-show="$store.publicForm.submitted" style="display:none">
            <div class="text-5xl mb-4"></div>
            <h2 class="text-xl font-bold text-gray-800 mb-2">Thank You!</h2>
            <p class="text-gray-600" x-text="$store.publicForm.thankYouMessage"></p>
        </div>

        <!-- Form -->
        <div class="bg-white rounded-2xl shadow-lg p-8 border" x-data="publicForm()" x-show="!$store.publicForm.submitted">
                @if($form->title)
                    <h2 class="text-xl font-bold mb-1" style="color: {{ $form->text_color }}">{{ $form->title }}</h2>
                @endif
                @if($form->description)
                    <p class="text-sm text-gray-500 mb-6">{{ $form->description }}</p>
                @endif

                <p class="text-sm text-red-600 mb-3" x-show="errorMessage" x-text="errorMessage"></p>

                <form method="POST" action="{{ route('public.forms.submit', $form->slug) }}"
                      @submit.prevent="submit" x-ref="formEl">
                    @csrf

                    <div class="space-y-4">
                        @foreach($form->fields as $field)
                            @php $fw = ($field['width'] ?? 'full') === 'half' ? 'inline-block w-[calc(50%-6px)] align-top mr-1' : 'block'; @endphp
                            <div class="{{ $fw }}">
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    {{ $field['label'] }}
                                    @if($field['required'] ?? false)<span class="text-red-500">*</span>@endif
                                </label>

                                @switch($field['type'] ?? 'text')
                                    @case('textarea')
                                        <textarea name="{{ $field['name'] }}"
                                                  class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                                  rows="3"
                                                  placeholder="{{ $field['placeholder'] ?? '' }}"
                                                  {{ ($field['required'] ?? false) ? 'required' : '' }}>{{ old($field['name']) }}</textarea>
                                        @break
                                    @case('select')
                                        <select name="{{ $field['name'] }}"
                                                class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                                {{ ($field['required'] ?? false) ? 'required' : '' }}>
                                            <option value="">Select...</option>
                                            @foreach($field['options'] ?? [] as $opt)
                                                <option value="{{ $opt }}" {{ old($field['name']) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                            @endforeach
                                        </select>
                                        @break
                                    @case('radio')
                                        <div class="space-y-1">
                                            @foreach($field['options'] ?? [] as $opt)
                                                <label class="flex items-center gap-2 text-sm">
                                                    <input type="radio" name="{{ $field['name'] }}" value="{{ $opt }}"
                                                           {{ old($field['name']) === $opt ? 'checked' : '' }}
                                                           class="text-blue-600"
                                                           {{ ($field['required'] ?? false) ? 'required' : '' }}>
                                                    {{ $opt }}
                                                </label>
                                            @endforeach
                                        </div>
                                        @break
                                    @case('checkbox')
                                        <label class="flex items-center gap-2 text-sm">
                                            <input type="checkbox" name="{{ $field['name'] }}" value="1"
                                                   {{ old($field['name']) ? 'checked' : '' }}
                                                   class="rounded text-blue-600">
                                            {{ $field['placeholder'] ?? $field['label'] }}
                                        </label>
                                        @break
                                    @default
                                        <input type="{{ $field['type'] === 'phone' ? 'tel' : ($field['type'] === 'email' ? 'email' : ($field['type'] === 'number' ? 'number' : ($field['type'] === 'date' ? 'date' : 'text'))) }}"
                                               name="{{ $field['name'] }}"
                                               value="{{ old($field['name']) }}"
                                               class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                               placeholder="{{ $field['placeholder'] ?? '' }}"
                                               {{ ($field['required'] ?? false) ? 'required' : '' }}
                                               {{ $field['type'] === 'phone' ? 'maxlength=10 pattern=[0-9]{10}' : '' }}>
                                @endswitch

                                @error($field['name'])
                                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>

                    <button type="submit"
                            :disabled="submitting"
                            class="w-full mt-6 py-3 text-white rounded-xl font-semibold transition-colors flex items-center justify-center gap-2"
                            style="background-color: {{ $form->button_color }}">
                        <span x-show="!submitting">{{ $form->submit_button_text }}</span>
                        <span x-show="submitting" x-cloak class="flex items-center gap-2">
                            <svg class="animate-spin h-5 w-5" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            Submitting...
                        </span>
                    </button>
                </form>

                <p class="text-center text-xs text-gray-300 mt-4">Powered by <a href="{{ url('/') }}" class="hover:text-gray-400">Lead365</a></p>
        </div>
    </div>

    @vite(['resources/js/app.js'])
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.store('publicForm', {
                submitted: false,
                thankYouMessage: @js($form->thank_you_message ?? "We'll get back to you soon."),
            });
        });

        function publicForm() {
            return {
                submitting: false,
                errorMessage: '',
                submit() {
                    this.submitting = true;
                    this.errorMessage = '';

                    const formEl = this.$refs.formEl;
                    const data = new FormData(formEl);

                    fetch(formEl.action, {
                        method: 'POST',
                        body: data,
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    })
                        .then(async (response) => {
                            const json = await response.json().catch(() => null);

                            if (response.status === 422 && json) {
                                this.errorMessage = Object.values(json.errors || {}).flat().join(' ') || 'Please check the form and try again.';
                                return;
                            }

                            if (!response.ok || !json || !json.success) {
                                this.errorMessage = (json && json.message) || 'Something went wrong. Please try again.';
                                return;
                            }

                            if (json.redirect_url) {
                                window.top.location.href = json.redirect_url;
                                return;
                            }

                            Alpine.store('publicForm').thankYouMessage = json.message;
                            Alpine.store('publicForm').submitted = true;
                        })
                        .catch(() => {
                            this.errorMessage = 'Something went wrong. Please try again.';
                        })
                        .finally(() => {
                            this.submitting = false;
                        });
                },
            }
        }
    </script>
</body>
</html>