<x-app-layout>
    <x-slot:title>{{ $form->name }}</x-slot:title>

    <a href="{{ route('forms.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-4">
        ← Back to Forms
    </a>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: Info & Embed Codes -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Header -->
            <div class="card p-6">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 class="text-xl font-bold text-gray-800">{{ $form->name }}</h2>
                        @if($form->description)
                            <p class="text-gray-500 text-sm mt-1">{{ $form->description }}</p>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="badge {{ $form->is_active ? 'badge-green' : 'badge-red' }}">
                            {{ $form->is_active ? 'Active' : 'Inactive' }}
                        </span>
                        <a href="{{ route('forms.edit', $form) }}" class="btn-secondary btn-sm"><x-icon name="edit" class="h-4 w-4 inline" /> Edit</a>
                    </div>
                </div>
                <div class="flex items-center gap-4 mt-4 text-sm text-gray-500">
                    <span><x-icon name="download" class="h-4 w-4 inline" /> {{ $form->leads_count }} submissions</span>
                    <span><x-icon name="calendar" class="h-4 w-4 inline" /> Created {{ $form->created_at->format('d M Y') }}</span>
                    <span><x-icon name="link" class="h-4 w-4 inline" /> {{ count($form->fields) }} fields</span>
                </div>
            </div>

            <!-- Share / Embed Codes -->
            <div class="card p-6">
                <h3 class="font-semibold text-gray-800 mb-4"><x-icon name="link" class="h-4 w-4 inline" /> Share & Embed</h3>

                <!-- Direct Link -->
                <div class="mb-4" x-data="{ copied: false }">
                    <label class="block text-sm font-medium text-gray-700 mb-1"><x-icon name="paperclip" class="h-4 w-4 inline" /> Direct Link</label>
                    <div class="flex gap-2">
                        <input type="text" value="{{ route('public.forms.show', $form->slug) }}"
                               class="input-field flex-1 text-sm bg-gray-50" readonly id="form-link">
                        <button @click="navigator.clipboard.writeText(document.getElementById('form-link').value); copied = true; setTimeout(() => copied = false, 2000)"
                                class="btn-primary btn-sm whitespace-nowrap">
                            <span x-show="!copied"><x-icon name="file-text" class="h-4 w-4 inline" /> Copy</span>
                            <span x-show="copied"><x-icon name="check-circle" class="h-4 w-4 inline" /> Copied!</span>
                        </button>
                    </div>
                    <p class="text-xs text-gray-400 mt-1">Share this link on WhatsApp, email, or social media</p>
                </div>

                <!-- WhatsApp Share -->
                <div class="mb-4">
                    <a href="https://wa.me/?text={{ urlencode('Fill this form: ' . route('public.forms.show', $form->slug)) }}"
                       target="_blank"
                       class="inline-flex items-center gap-2 px-4 py-2 bg-green-500 hover:bg-green-600 text-white rounded-xl text-sm font-medium">
                        <x-icon name="message-circle" class="h-4 w-4 inline" /> Share on WhatsApp
                    </a>
                </div>

                <!-- Embed Code (iFrame) -->
                <div class="mb-4" x-data="{ copied: false }">
                    <label class="block text-sm font-medium text-gray-700 mb-1"><x-icon name="globe" class="h-4 w-4 inline" /> Embed Code (iFrame)</label>
                    <div class="relative">
                        <textarea class="input-field text-xs font-mono bg-gray-50 h-16" readonly id="embed-iframe">&lt;iframe src="{{ route('public.forms.show', $form->slug) }}" width="100%" height="600" frameborder="0" style="border:none;border-radius:12px;"&gt;&lt;/iframe&gt;</textarea>
                        <button @click="navigator.clipboard.writeText(document.getElementById('embed-iframe').value); copied = true; setTimeout(() => copied = false, 2000)"
                                class="absolute top-2 right-2 text-xs bg-white border rounded px-2 py-1 hover:bg-gray-50">
                            <span x-show="!copied">Copy</span>
                            <span x-show="copied"><x-icon name="check-circle" class="h-4 w-4" /></span>
                        </button>
                    </div>
                </div>

                <!-- QR Code placeholder -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1"><x-icon name="smartphone" class="h-4 w-4 inline" /> QR Code</label>
                    <div class="w-40 h-40 bg-gray-100 rounded-xl flex items-center justify-center border">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data={{ urlencode(route('public.forms.show', $form->slug)) }}"
                             alt="QR Code" class="rounded-lg">
                    </div>
                    <p class="text-xs text-gray-400 mt-1">Scan to open the form on mobile</p>
                </div>
            </div>
        </div>

        <!-- Right: Preview -->
        <div>
            <div class="card p-6 lg:sticky lg:top-24">
                <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-4"><x-icon name="smartphone" class="h-4 w-4 inline" /> Preview</h3>
                <div class="bg-gray-50 rounded-xl p-4 border">
                    @if($form->title)
                        <h4 class="text-lg font-bold mb-1" style="color: {{ $form->text_color }}">{{ $form->title }}</h4>
                    @endif
                    @if($form->description)
                        <p class="text-sm text-gray-500 mb-4">{{ $form->description }}</p>
                    @endif

                    @foreach($form->fields as $field)
                        <div class="mb-3 {{ ($field['width'] ?? 'full') === 'half' ? 'inline-block w-[calc(50%-4px)] align-top mr-1' : '' }}">
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                {{ $field['label'] }}
                                @if($field['required'] ?? false)<span class="text-red-500">*</span>@endif
                            </label>
                            @if(($field['type'] ?? 'text') === 'textarea')
                                <textarea class="w-full px-3 py-2 border rounded-lg text-sm" rows="3" disabled placeholder="{{ $field['placeholder'] ?? '' }}"></textarea>
                            @elseif(($field['type'] ?? 'text') === 'select')
                                <select class="w-full px-3 py-2 border rounded-lg text-sm" disabled>
                                    <option>Select...</option>
                                    @foreach($field['options'] ?? [] as $opt)
                                        <option>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input type="text" class="w-full px-3 py-2 border rounded-lg text-sm" disabled placeholder="{{ $field['placeholder'] ?? '' }}">
                            @endif
                        </div>
                    @endforeach

                    <button class="w-full mt-2 py-2.5 text-white rounded-lg font-medium text-sm" disabled
                            style="background-color: {{ $form->button_color }}">
                        {{ $form->submit_button_text }}
                    </button>
                </div>

                <div class="mt-4 flex gap-2">
                    <a href="{{ route('public.forms.show', $form->slug) }}" target="_blank" class="btn-primary btn-sm flex-1 text-center text-xs">
                        <x-icon name="link" class="h-4 w-4 inline" /> Open Form
                    </a>
                    <form method="POST" action="{{ route('forms.toggle', $form) }}" class="inline">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn-sm {{ $form->is_active ? 'btn-danger' : 'bg-green-500 text-white rounded-xl px-3 py-1.5 font-medium' }} text-xs">
                            {{ $form->is_active ? 'Deactivate': 'Activate' }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>