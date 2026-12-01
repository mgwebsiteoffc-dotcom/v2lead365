@extends('layouts.app')
@section('title', 'Create Template')
@section('page-title', 'Create Message Template')

@php
    $headerDefault = optional($duplicateFrom)->header ?? ['type' => 'none', 'text' => '', 'media_url' => null];
    $headerMediaUrlDefault = old('header_media_url', $headerDefault['media_url'] ?? null);
    $headerFileNameDefault = $headerMediaUrlDefault ? basename(parse_url($headerMediaUrlDefault, PHP_URL_PATH)) : '';
    $selectedLanguage = old('language', optional($duplicateFrom)->language ?? 'en');
    $buttonsDefault = collect(old('buttons', optional($duplicateFrom)->buttons ?? []))
        ->map(fn ($b) => [
            'type' => $b['type'] ?? 'QUICK_REPLY',
            'text' => $b['text'] ?? '',
            'url' => $b['url'] ?? '',
            'phone_number' => $b['phone_number'] ?? '',
            'flow_id' => $b['flow_id'] ?? '',
        ])->values();
    $cardsDefault = collect(old('cards', optional($duplicateFrom)->cards ?? []))
        ->map(fn ($c) => [
            'header_format' => $c['header_format'] ?? ($c['header']['format'] ?? 'IMAGE'),
            'header_handle' => $c['header_handle'] ?? ($c['header']['handle'] ?? ''),
            'header_media_url' => $c['header_media_url'] ?? ($c['header']['media_url'] ?? ''),
            'uploading' => false,
            'uploadError' => '',
            'body' => $c['body'] ?? '',
            'sample_body_vars' => $c['sample_body_vars'] ?? ($c['body_sample_vars'] ?? []),
            'buttons' => collect($c['buttons'] ?? [])
                ->map(fn ($b) => [
                    'type' => $b['type'] ?? 'QUICK_REPLY',
                    'text' => $b['text'] ?? '',
                    'url' => $b['url'] ?? '',
                    'phone_number' => $b['phone_number'] ?? '',
                ])->values(),
        ])->values();
@endphp

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6" x-data="templateBuilder()">
    {{-- Form --}}
    <div class="lg:col-span-2">
        <div class="bg-white rounded-lg shadow p-6">
            <form method="POST" action="{{ route('whatsapp.templates.store') }}" id="templateForm" class="space-y-5"
                  @submit="handleFormSubmit($event)">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">WhatsApp Account *</label>
                        <select name="whatsapp_account_id" x-model="accountId" required class="mt-1 w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}" {{ old('whatsapp_account_id') == $acc->id ? 'selected' : '' }}>
                                    {{ $acc->display_name ?? $acc->phone_number }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Language *</label>
                        <select name="language" class="mt-1 w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                            @foreach([
                                'en' => 'English', 'en_US' => 'English (US)', 'hi' => 'Hindi',
                                'mr' => 'Marathi', 'ta' => 'Tamil', 'te' => 'Telugu', 'bn' => 'Bengali',
                                'gu' => 'Gujarati', 'kn' => 'Kannada', 'ml' => 'Malayalam',
                                'pa' => 'Punjabi', 'ur' => 'Urdu',
                            ] as $code => $label)
                                <option value="{{ $code }}" {{ $selectedLanguage === $code ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Template Name *</label>
                        <input type="text" name="name" x-model="name" value="{{ old('name') }}" required
                               pattern="[a-z0-9_]+" placeholder="order_confirmation"
                               class="mt-1 w-full rounded-md border-gray-300 text-sm px-3 py-2 border font-mono">
                        <p class="text-xs text-gray-500 mt-1">Lowercase, numbers and underscores only</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Category *</label>
                        <select name="category" x-model="category" class="mt-1 w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                            <option value="marketing">Marketing</option>
                            <option value="utility">Utility</option>
                            <option value="authentication">Authentication</option>
                        </select>
                    </div>
                </div>

                {{-- Template Type --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700">Template Type *</label>
                    <select name="template_type" x-model="templateType" class="mt-1 w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                        <option value="regular">Regular</option>
                        <option value="carousel">Carousel (multiple cards)</option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Carousel templates show one body message plus 2–10 scrollable cards, each with its own image/video, text and buttons.</p>
                </div>

                {{-- Header --}}
                <div x-show="templateType === 'regular'" x-cloak>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Header</label>
                    <select name="header_type" x-model="headerType" class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                        <option value="none">No Header</option>
                        <option value="text">Text</option>
                        <option value="image">Image</option>
                        <option value="video">Video</option>
                        <option value="document">Document</option>
                    </select>

                    <div x-show="headerType === 'text'" x-cloak class="mt-2">
                        <input type="text" name="header_text" x-model="headerText" maxlength="60"
                               placeholder="Header text (max 60 chars)"
                               class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                    </div>

                    <div x-show="headerType === 'image' || headerType === 'video' || headerType === 'document'" x-cloak class="mt-2 space-y-2">
                        {{-- Drop zone --}}
                        <div class="border-2 border-dashed border-gray-300 rounded-lg p-5 text-center cursor-pointer hover:border-emerald-400 transition-colors"
                             @click="$refs.mediaFileInput.click()">

                            <template x-if="!headerMediaPreview && headerType === 'image'">
                                <div>
                                    <i class="fas fa-image text-3xl text-gray-300 mb-2"></i>
                                    <p class="text-sm text-gray-500">Click to upload image</p>
                                    <p class="text-xs text-gray-400 mt-0.5">PNG, JPG, GIF up to 5 MB</p>
                                </div>
                            </template>
                            <template x-if="!headerMediaPreview && headerType === 'video'">
                                <div>
                                    <i class="fas fa-video text-3xl text-gray-300 mb-2"></i>
                                    <p class="text-sm text-gray-500">Click to upload video</p>
                                    <p class="text-xs text-gray-400 mt-0.5">MP4 up to 16 MB</p>
                                </div>
                            </template>
                            <template x-if="!headerMediaPreview && headerType === 'document'">
                                <div>
                                    <i class="fas fa-file-alt text-3xl text-gray-300 mb-2"></i>
                                    <p class="text-sm text-gray-500">Click to upload document</p>
                                    <p class="text-xs text-gray-400 mt-0.5">PDF, DOC, DOCX, XLS, PPT</p>
                                </div>
                            </template>

                            <template x-if="headerMediaPreview && headerType === 'image'">
                                <div class="relative inline-block">
                                    <img :src="headerMediaPreview" class="max-h-32 mx-auto rounded object-cover">
                                    <button type="button" @click.stop="clearMedia()"
                                            class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center text-xs shadow">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </template>
                            <template x-if="headerMediaPreview && headerType === 'video'">
                                <div class="relative inline-block">
                                    <video :src="headerMediaPreview" class="max-h-32 mx-auto rounded"></video>
                                    <button type="button" @click.stop="clearMedia()"
                                            class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center text-xs shadow">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </template>
                            <template x-if="headerMediaPreview && headerType === 'document'">
                                <div class="flex items-center justify-center gap-3">
                                    <i class="fas fa-file-pdf text-3xl text-red-400"></i>
                                    <span class="text-sm text-gray-700 truncate max-w-[180px]" x-text="headerFileName"></span>
                                    <button type="button" @click.stop="clearMedia()" class="text-red-400 hover:text-red-600 ml-1">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </template>
                        </div>

                        <input type="file" x-ref="mediaFileInput" class="hidden"
                               :accept="headerType === 'image' ? 'image/*' : (headerType === 'video' ? 'video/*' : '.pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx')"
                               @change="handleMediaUpload($event)">

                        {{-- Upload progress / error --}}
                        <div x-show="uploading" x-cloak class="flex items-center gap-2 text-xs text-gray-500">
                            <svg class="animate-spin h-4 w-4 text-emerald-500" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                            </svg>
                            Uploading…
                        </div>
                        <div x-show="uploadError" x-cloak class="text-xs text-red-500" x-text="uploadError"></div>

                        {{-- Hidden fields submitted with the form --}}
                        <input type="hidden" name="header_media_url" x-model="headerMediaUrl">
                        <input type="hidden" name="header_handle" x-model="headerHandle">

                        <div x-show="!uploading && !headerHandle" x-cloak class="flex items-center gap-1 text-xs text-amber-600">
                            <i class="fas fa-exclamation-triangle"></i>
                            Please upload a file — Meta requires a media handle, not a URL.
                        </div>
                        <div x-show="!uploading && headerHandle" x-cloak class="flex items-center gap-1 text-xs text-emerald-600">
                            <i class="fas fa-check-circle"></i>
                            File uploaded to Meta successfully.
                        </div>
                        <p class="text-xs text-gray-400">Upload a file above. It will be sent to Meta's servers to generate the required media handle.</p>
                    </div>
                </div>

                {{-- Body --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700">Body *</label>
                    <textarea name="body" x-model="body" rows="5" required maxlength="1024"
                              :placeholder="bodyPlaceholder"
                              class="mt-1 w-full rounded-md border-gray-300 text-sm px-3 py-2 border"></textarea>
                    <div class="flex justify-between mt-1">
                        <p class="text-xs text-gray-500" x-text="variableHelp"></p>
                        <p class="text-xs text-gray-500" x-text="body.length + '/1024'"></p>
                    </div>

                    {{-- Sample variables --}}
                    <template x-if="bodyVariableCount > 0">
                        <div class="mt-2 space-y-2 p-3 bg-gray-50 rounded">
                            <p class="text-xs font-medium text-gray-600">Sample Values for Variables (required by Meta):</p>
                            <template x-for="i in bodyVariableCount" :key="i">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-mono text-emerald-700 w-10 flex-shrink-0" x-text="'{' + '{' + i + '}' + '}'"></span>
                                    <input type="text" :name="'sample_body_vars[' + (i-1) + ']'"
                                           :value="sampleBodyVars[i-1] || ''"
                                           @input="sampleBodyVars[i-1] = $event.target.value"
                                           :placeholder="'Sample value for {' + '{' + i + '}' + '}'"
                                           required
                                           class="flex-1 rounded border-gray-300 text-sm px-2 py-1">
                                </div>
                            </template>
                        </div>
                    </template>
                </div>

                {{-- Footer --}}
                <div x-show="templateType === 'regular'" x-cloak>
                    <label class="block text-sm font-medium text-gray-700">Footer</label>
                    <input type="text" name="footer" x-model="footer" maxlength="60"
                           placeholder="Footer text (max 60 chars)"
                           @if($forceWhatifyFooter) readonly @endif
                           class="mt-1 w-full rounded-md border-gray-300 text-sm px-3 py-2 border @if($forceWhatifyFooter) bg-gray-100 text-gray-500 @endif">
                    @if($forceWhatifyFooter)
                        <p class="mt-1 text-xs text-gray-500">Free plan templates include Whatify branding in the footer. <a href="{{ route('billing.plans') }}" class="text-emerald-600 hover:underline">Upgrade</a> to customize it.</p>
                    @endif
                </div>

                {{-- Buttons --}}
                <div x-show="templateType === 'regular'" x-cloak>
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-sm font-medium text-gray-700">Buttons (max 3)</label>
                        <button type="button" @click="addButton()" x-show="buttons.length < 3"
                                class="text-xs text-emerald-600 hover:text-emerald-700 font-medium">
                            <i class="fas fa-plus mr-1"></i> Add Button
                        </button>
                    </div>

                    <template x-for="(btn, index) in buttons" :key="index">
                        <div class="mb-2 p-3 bg-gray-50 rounded">
                            <div class="flex gap-2">
                                <select :name="'buttons[' + index + '][type]'" x-model="btn.type"
                                        class="rounded-md border-gray-300 text-sm px-2 py-1.5 w-32">
                                    <option value="QUICK_REPLY">Quick Reply</option>
                                    <option value="URL">URL</option>
                                    <option value="PHONE_NUMBER">Phone</option>
                                    <option value="FLOW">Flow</option>
                                </select>
                                <input type="text" :name="'buttons[' + index + '][text]'" x-model="btn.text"
                                       placeholder="Button text" maxlength="25"
                                       class="flex-1 rounded-md border-gray-300 text-sm px-2 py-1.5">
                                <template x-if="btn.type === 'URL'">
                                    <input type="url" :name="'buttons[' + index + '][url]'"
                                           x-model="btn.url" placeholder="https://example.com"
                                           class="flex-1 rounded-md border-gray-300 text-sm px-2 py-1.5">
                                </template>
                                <template x-if="btn.type === 'PHONE_NUMBER'">
                                    <input type="text" :name="'buttons[' + index + '][phone_number]'"
                                           x-model="btn.phone_number" placeholder="+919876543210"
                                           class="flex-1 rounded-md border-gray-300 text-sm px-2 py-1.5">
                                </template>
                                <template x-if="btn.type === 'FLOW'">
                                    <select :name="'buttons[' + index + '][flow_id]'" x-model="btn.flow_id"
                                            class="flex-1 rounded-md border-gray-300 text-sm px-2 py-1.5">
                                        <option value="">Select an approved flow…</option>
                                        <template x-for="flow in availableFlows" :key="flow.id">
                                            <option :value="flow.id" x-text="flow.name"></option>
                                        </template>
                                    </select>
                                </template>
                                <button type="button" @click="buttons.splice(index, 1)" class="text-red-400 hover:text-red-600 px-2">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            <p x-show="btn.type === 'FLOW' && availableFlows.length === 0" x-cloak
                               class="text-xs text-amber-600 mt-1.5">
                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                No published flows for this WhatsApp account yet. Publish a flow first.
                            </p>
                            <p x-show="btn.type === 'FLOW'" x-cloak class="text-xs text-gray-400 mt-1.5">
                                Only one Flow button is allowed per template.
                            </p>
                        </div>
                    </template>
                </div>

                {{-- Carousel Cards --}}
                <div x-show="templateType === 'carousel'" x-cloak>
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-sm font-medium text-gray-700">Cards (2–10)</label>
                        <button type="button" @click="addCard()" x-show="cards.length < 10"
                                class="text-xs text-emerald-600 hover:text-emerald-700 font-medium">
                            <i class="fas fa-plus mr-1"></i> Add Card
                        </button>
                    </div>

                    <p x-show="cards.length < 2" x-cloak class="text-xs text-amber-600 mb-2">
                        <i class="fas fa-exclamation-triangle mr-1"></i> A carousel needs at least 2 cards.
                    </p>
                    <p x-show="cardButtonMismatch" x-cloak class="text-xs text-red-600 mb-2">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        All cards must use the same button types, count and order (card 1's buttons set the layout for the rest).
                    </p>

                    <template x-for="(card, cIndex) in cards" :key="cIndex">
                        <div class="mb-3 p-3 border border-gray-200 rounded-lg space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-gray-600" x-text="'Card ' + (cIndex + 1)"></span>
                                <button type="button" @click="removeCard(cIndex)" x-show="cards.length > 2"
                                        class="text-red-400 hover:text-red-600 text-xs">
                                    <i class="fas fa-trash mr-1"></i> Remove
                                </button>
                            </div>

                            {{-- Card header: image or video, required --}}
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Header Media *</label>
                                <select :name="'cards[' + cIndex + '][header_format]'" x-model="card.header_format"
                                        class="w-full rounded-md border-gray-300 text-sm px-2 py-1.5 border mb-2">
                                    <option value="IMAGE">Image</option>
                                    <option value="VIDEO">Video</option>
                                </select>

                                <div class="border-2 border-dashed border-gray-300 rounded-lg p-4 text-center cursor-pointer hover:border-emerald-400 transition-colors"
                                     @click="$el.querySelector('input[type=file]').click()">
                                    <input type="file" class="hidden"
                                           :accept="card.header_format === 'VIDEO' ? 'video/*' : 'image/*'"
                                           @click.stop
                                           @change="handleCardMediaUpload($event, cIndex)">
                                    <template x-if="!card.header_media_url">
                                        <div>
                                            <i class="text-2xl text-gray-300 mb-1" :class="card.header_format === 'VIDEO' ? 'fas fa-video' : 'fas fa-image'"></i>
                                            <p class="text-xs text-gray-500">Click to upload</p>
                                        </div>
                                    </template>
                                    <template x-if="card.header_media_url && card.header_format === 'IMAGE'">
                                        <div class="relative inline-block">
                                            <img :src="card.header_media_url" class="max-h-24 mx-auto rounded object-cover">
                                            <button type="button" @click.stop="clearCardMedia(cIndex)"
                                                    class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center text-xs shadow">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </template>
                                    <template x-if="card.header_media_url && card.header_format === 'VIDEO'">
                                        <div class="relative inline-block">
                                            <video :src="card.header_media_url" class="max-h-24 mx-auto rounded"></video>
                                            <button type="button" @click.stop="clearCardMedia(cIndex)"
                                                    class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center text-xs shadow">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </template>
                                </div>

                                <div x-show="card.uploading" x-cloak class="flex items-center gap-2 text-xs text-gray-500 mt-1">
                                    <svg class="animate-spin h-3.5 w-3.5 text-emerald-500" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                                    </svg>
                                    Uploading…
                                </div>
                                <div x-show="card.uploadError" x-cloak class="text-xs text-red-500 mt-1" x-text="card.uploadError"></div>

                                <input type="hidden" :name="'cards[' + cIndex + '][header_media_url]'" x-model="card.header_media_url">
                                <input type="hidden" :name="'cards[' + cIndex + '][header_handle]'" x-model="card.header_handle">
                            </div>

                            {{-- Card body --}}
                            <div>
                                <label class="block text-xs font-medium text-gray-600">Card Body * <span class="text-gray-400 font-normal">(single line — no line breaks)</span></label>
                                <textarea :name="'cards[' + cIndex + '][body]'" x-model="card.body" rows="2" maxlength="1024"
                                          placeholder="Card text, may use @{{1}}, @{{2}}..."
                                          @keydown.enter.prevent
                                          class="mt-1 w-full rounded-md border-gray-300 text-sm px-2 py-1.5 border"></textarea>

                                <template x-if="cardVariableCount(card) > 0">
                                    <div class="mt-1 space-y-1">
                                        <template x-for="i in cardVariableCount(card)" :key="i">
                                            <div class="flex items-center gap-2">
                                                <span class="text-xs font-mono text-emerald-700 w-8 flex-shrink-0" x-text="'{' + '{' + i + '}' + '}'"></span>
                                                <input type="text" :name="'cards[' + cIndex + '][sample_body_vars][' + (i-1) + ']'"
                                                       :value="card.sample_body_vars[i-1] || ''"
                                                       @input="card.sample_body_vars[i-1] = $event.target.value"
                                                       :placeholder="'Sample value for {' + '{' + i + '}' + '}'"
                                                       class="flex-1 rounded border-gray-300 text-xs px-2 py-1">
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>

                            {{-- Card buttons --}}
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block text-xs font-medium text-gray-600">Buttons (max 2)</label>
                                    <button type="button" @click="addCardButton(cIndex)" x-show="card.buttons.length < 2"
                                            class="text-xs text-emerald-600 hover:text-emerald-700 font-medium">
                                        <i class="fas fa-plus mr-1"></i> Add
                                    </button>
                                </div>
                                <template x-for="(btn, bIndex) in card.buttons" :key="bIndex">
                                    <div class="mb-1 p-2 bg-gray-50 rounded flex gap-2">
                                        <select :name="'cards[' + cIndex + '][buttons][' + bIndex + '][type]'" x-model="btn.type"
                                                class="rounded-md border-gray-300 text-xs px-2 py-1 w-28">
                                            <option value="QUICK_REPLY">Quick Reply</option>
                                            <option value="URL">URL</option>
                                            <option value="PHONE_NUMBER">Phone</option>
                                        </select>
                                        <input type="text" :name="'cards[' + cIndex + '][buttons][' + bIndex + '][text]'" x-model="btn.text"
                                               placeholder="Button text" maxlength="25"
                                               class="flex-1 rounded-md border-gray-300 text-xs px-2 py-1">
                                        <template x-if="btn.type === 'URL'">
                                            <input type="url" :name="'cards[' + cIndex + '][buttons][' + bIndex + '][url]'"
                                                   x-model="btn.url" placeholder="https://example.com"
                                                   class="flex-1 rounded-md border-gray-300 text-xs px-2 py-1">
                                        </template>
                                        <template x-if="btn.type === 'PHONE_NUMBER'">
                                            <input type="text" :name="'cards[' + cIndex + '][buttons][' + bIndex + '][phone_number]'"
                                                   x-model="btn.phone_number" placeholder="+919876543210"
                                                   class="flex-1 rounded-md border-gray-300 text-xs px-2 py-1">
                                        </template>
                                        <button type="button" @click="card.buttons.splice(bIndex, 1)" class="text-red-400 hover:text-red-600 px-1">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="flex gap-3 pt-4 border-t">
                    <button type="submit" :disabled="uploading"
                            :class="uploading ? 'opacity-50 cursor-not-allowed' : 'hover:bg-emerald-700'"
                            class="px-6 py-2 bg-emerald-600 text-white rounded-md font-medium flex items-center gap-2">
                        <template x-if="uploading">
                            <svg class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                            </svg>
                        </template>
                        <template x-if="!uploading">
                            <i class="fas fa-paper-plane"></i>
                        </template>
                        <span x-text="uploading ? 'Uploading file…' : 'Submit for Approval'"></span>
                    </button>
                    <a href="{{ route('whatsapp.templates.index') }}" class="px-6 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Live Preview --}}
    <div class="lg:col-span-1">
        <div class="bg-white rounded-lg shadow p-6 sticky top-20">
            <h3 class="text-sm font-semibold text-gray-700 mb-4">Preview</h3>

            {{-- WhatsApp-style chat background --}}
            <div class="rounded-lg p-3 min-h-[220px]" style="background-color:#ECE5DD;">
                {{-- Message bubble --}}
                <div x-show="templateType === 'regular'" x-cloak class="bg-white rounded-lg shadow-sm max-w-[240px] ml-auto overflow-hidden">

                    {{-- Header: text --}}
                    <div x-show="headerType === 'text' && headerText" x-cloak
                         class="px-3 pt-3 pb-1 font-bold text-sm text-gray-900 leading-snug"
                         x-text="headerText"></div>

                    {{-- Header: image --}}
                    <div x-show="headerType === 'image'" x-cloak class="bg-gray-100 h-36 flex items-center justify-center overflow-hidden">
                        <template x-if="headerMediaPreview">
                            <img :src="headerMediaPreview" class="w-full h-full object-cover">
                        </template>
                        <template x-if="!headerMediaPreview">
                            <div class="text-center text-gray-400">
                                <i class="fas fa-image text-3xl"></i>
                                <p class="text-xs mt-1">Image</p>
                            </div>
                        </template>
                    </div>

                    {{-- Header: video --}}
                    <div x-show="headerType === 'video'" x-cloak class="bg-gray-900 h-36 flex items-center justify-center overflow-hidden relative">
                        <template x-if="headerMediaPreview">
                            <video :src="headerMediaPreview" class="w-full h-full object-cover"></video>
                        </template>
                        <template x-if="!headerMediaPreview">
                            <div class="text-center text-gray-500">
                                <i class="fas fa-play-circle text-4xl"></i>
                                <p class="text-xs mt-1 text-gray-400">Video</p>
                            </div>
                        </template>
                    </div>

                    {{-- Header: document --}}
                    <div x-show="headerType === 'document'" x-cloak class="mx-3 mt-3 bg-gray-100 rounded p-2 flex items-center gap-2">
                        <i class="fas fa-file-alt text-gray-500 text-lg flex-shrink-0"></i>
                        <span class="text-xs text-gray-700 truncate" x-text="headerFileName || 'Document'"></span>
                    </div>

                    {{-- Body + footer + timestamp --}}
                    <div class="px-3 pt-2 pb-2">
                        <p class="text-sm text-gray-800 leading-snug"
                           x-html="formatBody(body) || '<span class=\'text-gray-400\'>Message body preview...</span>'"></p>

                        <p x-show="footer" x-cloak
                           class="text-xs text-gray-400 mt-1.5 pt-1.5 border-t border-gray-100"
                           x-text="footer"></p>

                        <p class="text-[10px] text-gray-400 text-right mt-1" x-text="currentTime"></p>
                    </div>
                </div>

                {{-- Buttons below bubble --}}
                <template x-if="templateType === 'regular' && buttons.some(b => b.text)">
                    <div class="max-w-[240px] ml-auto mt-1 space-y-1">
                        <template x-for="(btn, i) in buttons" :key="i">
                            <div x-show="btn.text"
                                 class="bg-white rounded-lg shadow-sm px-3 py-2 text-center text-sm text-[#00a884] font-medium">
                                <template x-if="btn.type === 'URL'">
                                    <span><i class="fas fa-external-link-alt text-xs mr-1"></i><span x-text="btn.text"></span></span>
                                </template>
                                <template x-if="btn.type === 'PHONE_NUMBER'">
                                    <span><i class="fas fa-phone text-xs mr-1"></i><span x-text="btn.text"></span></span>
                                </template>
                                <template x-if="btn.type === 'FLOW'">
                                    <span><i class="fas fa-bolt text-xs mr-1"></i><span x-text="btn.text"></span></span>
                                </template>
                                <template x-if="btn.type === 'QUICK_REPLY'">
                                    <span x-text="btn.text"></span>
                                </template>
                            </div>
                        </template>
                    </div>
                </template>

                {{-- Carousel preview --}}
                <div x-show="templateType === 'carousel'" x-cloak class="max-w-[240px] ml-auto">
                    <div class="bg-white rounded-lg shadow-sm overflow-hidden mb-1">
                        <div class="px-3 pt-2 pb-2">
                            <p class="text-sm text-gray-800 leading-snug"
                               x-html="formatBody(body) || '<span class=\'text-gray-400\'>Body message preview...</span>'"></p>
                        </div>
                    </div>
                    <div class="flex gap-2 overflow-x-auto pb-1">
                        <template x-for="(card, cIndex) in cards" :key="cIndex">
                            <div class="bg-white rounded-lg shadow-sm overflow-hidden flex-shrink-0 w-[160px]">
                                <div class="bg-gray-100 h-24 flex items-center justify-center overflow-hidden">
                                    <template x-if="card.header_media_url && card.header_format === 'IMAGE'">
                                        <img :src="card.header_media_url" class="w-full h-full object-cover">
                                    </template>
                                    <template x-if="card.header_media_url && card.header_format === 'VIDEO'">
                                        <video :src="card.header_media_url" class="w-full h-full object-cover"></video>
                                    </template>
                                    <template x-if="!card.header_media_url">
                                        <i class="text-2xl text-gray-300" :class="card.header_format === 'VIDEO' ? 'fas fa-video' : 'fas fa-image'"></i>
                                    </template>
                                </div>
                                <div class="px-2 py-1.5">
                                    <p class="text-xs text-gray-800 leading-snug" x-text="card.body || 'Card body...'"></p>
                                </div>
                                <template x-for="(btn, bIndex) in card.buttons" :key="bIndex">
                                    <div x-show="btn.text" class="border-t border-gray-100 px-2 py-1 text-center text-xs text-[#00a884] font-medium" x-text="btn.text"></div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <div class="mt-4 p-3 bg-yellow-50 rounded text-xs text-yellow-700">
                <p class="font-medium"><i class="fas fa-info-circle mr-1"></i> Template Guidelines:</p>
                <ul class="mt-1 space-y-0.5 list-disc list-inside">
                    <li>Name: lowercase, underscores only</li>
                    <li>Body: max 1024 characters</li>
                    <li>Header/Footer: max 60 characters</li>
                    <li>Max 3 buttons per template</li>
                    <li>Approval takes 1-24 hours</li>
                    <li>Variables: use <code class="bg-yellow-100 px-0.5 rounded">{{1}}</code>, <code class="bg-yellow-100 px-0.5 rounded">{{2}}</code> — numbers only</li>                    <li class="text-red-600">Variables cannot be at the very start or end of the body</li>
                    <li class="text-red-600">Max 10 emojis in the body</li>
                    <li>No more than one blank line in a row in the body</li>
                </ul>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
const _uploadMediaUrl = '{{ route("whatsapp.templates.uploadMedia") }}';
const _csrfToken = '{{ csrf_token() }}';

function templateBuilder() {
    return {
        name: @json(old('name', $duplicateFrom ? $duplicateFrom->name . '_copy' : '')),
        category: @json(old('category', optional($duplicateFrom)->category ?? 'marketing')),
        templateType: @json(old('template_type', optional($duplicateFrom)->template_type ?? 'regular')),
        cards: @json($cardsDefault),
        accountId: @json((string) old('whatsapp_account_id', optional($duplicateFrom)->whatsapp_account_id ?? ($accounts->first()->id ?? ''))),
        flows: @json($flowsForJs),
        headerType: @json(old('header_type', $headerDefault['type'] ?? 'none')),
        headerText: @json(old('header_text', $headerDefault['text'] ?? '')),
        headerMediaPreview: @json($headerMediaUrlDefault ?: null),
        headerMediaUrl: @json($headerMediaUrlDefault ?: ''),
        headerHandle: '',
        headerFileName: @json($headerFileNameDefault),
        uploading: false,
        uploadError: '',
        body: @json(old('body', optional($duplicateFrom)->body ?? '')),
        footer: @json(old('footer', $forceWhatifyFooter ? \App\Http\Controllers\MessageTemplateController::FREE_PLAN_FOOTER : (optional($duplicateFrom)->footer ?? ''))),
        buttons: @json($buttonsDefault),
        sampleBodyVars: @json(old('sample_body_vars', optional($duplicateFrom)->variables ?? [])),
        currentTime: '',

        bodyPlaceholder: 'Hello @{{1}}, your order @{{2}} has been confirmed. Thank you!',
        variableHelp: 'Variables must use numbers only: @{{1}}, @{{2}}, etc.',

        get bodyVariableCount() {
            const matches = this.body.match(/\{\{(\d+)\}\}/g);
            if (!matches) return 0;
            const nums = matches.map(m => parseInt(m.replace(/[{}]/g, ''), 10));
            return Math.max(...nums);
        },

        get availableFlows() {
            return this.flows.filter(f => String(f.whatsapp_account_id) === String(this.accountId));
        },

        get cardButtonMismatch() {
            if (this.cards.length < 2) return false;
            const key = c => (c.buttons || []).map(b => b.type).join(',');
            const first = key(this.cards[0]);
            return this.cards.some(c => key(c) !== first);
        },

        init() {
            this.currentTime = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
            setInterval(() => {
                this.currentTime = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
            }, 60000);

            this.$watch('headerType', () => {
                this.clearMedia();
            });

            if (this.cards.length === 0) {
                this.addCard();
                this.addCard();
            }
        },

        async handleMediaUpload(event) {
            const file = event.target.files[0];
            if (!file) return;

            // Instant local preview while uploading
            if (this.headerMediaPreview) URL.revokeObjectURL(this.headerMediaPreview);
            this.headerMediaPreview = URL.createObjectURL(file);
            this.headerFileName    = file.name;
            this.headerMediaUrl    = '';
            this.headerHandle      = '';
            this.uploadError       = '';
            this.uploading         = true;

            const accountId = document.querySelector('select[name="whatsapp_account_id"]').value;
            const form = new FormData();
            form.append('media', file);
            form.append('whatsapp_account_id', accountId);

            try {
                const res  = await fetch(_uploadMediaUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': _csrfToken, 'Accept': 'application/json' },
                    body: form,
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Upload failed');
                this.headerMediaUrl = data.url;
                this.headerHandle   = data.handle;
            } catch (err) {
                this.uploadError = err.message;
                // Clear preview on failure so user knows it didn't work
                if (this.headerMediaPreview) URL.revokeObjectURL(this.headerMediaPreview);
                this.headerMediaPreview = null;
                this.headerFileName = '';
            } finally {
                this.uploading = false;
            }
        },

        clearMedia() {
            if (this.headerMediaPreview) {
                URL.revokeObjectURL(this.headerMediaPreview);
                this.headerMediaPreview = null;
            }
            this.headerFileName = '';
            this.headerMediaUrl = '';
            this.headerHandle   = '';
            this.uploadError    = '';
            if (this.$refs.mediaFileInput) this.$refs.mediaFileInput.value = '';
        },

        formatBody(text) {
            if (!text) return '';
            let s = text
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
            s = s
                .replace(/\*([^*\n]+)\*/g, '<strong>$1</strong>')
                .replace(/_([^_\n]+)_/g, '<em>$1</em>')
                .replace(/~([^~\n]+)~/g, '<s>$1</s>')
                .replace(/`([^`\n]+)`/g, '<code class="bg-gray-100 px-0.5 rounded text-xs font-mono">$1</code>')
                .replace(/\{\{(\d+)\}\}/g, '<span class="bg-emerald-100 text-emerald-700 px-0.5 rounded text-xs font-mono">{$1}</span>');
            return s.replace(/\n/g, '<br>');
        },

        addButton() {
            if (this.buttons.length < 3) {
                this.buttons.push({ type: 'QUICK_REPLY', text: '', url: '', phone_number: '', flow_id: '' });
            }
        },

        addCard() {
            if (this.cards.length < 10) {
                this.cards.push({
                    header_format: 'IMAGE', header_handle: '', header_media_url: '',
                    uploading: false, uploadError: '', body: '', sample_body_vars: [], buttons: [],
                });
            }
        },

        removeCard(index) {
            if (this.cards.length > 2) {
                this.cards.splice(index, 1);
            }
        },

        addCardButton(cardIndex) {
            const card = this.cards[cardIndex];
            if (card.buttons.length < 2) {
                card.buttons.push({ type: 'QUICK_REPLY', text: '', url: '', phone_number: '' });
            }
        },

        cardVariableCount(card) {
            const matches = (card.body || '').match(/\{\{(\d+)\}\}/g);
            if (!matches) return 0;
            const nums = matches.map(m => parseInt(m.replace(/[{}]/g, ''), 10));
            return Math.max(...nums);
        },

        async handleCardMediaUpload(event, cardIndex) {
            const file = event.target.files[0];
            if (!file) return;
            const card = this.cards[cardIndex];

            if (card.header_media_url && card.header_media_url.startsWith('blob:')) URL.revokeObjectURL(card.header_media_url);
            card.header_media_url = URL.createObjectURL(file);
            card.header_handle = '';
            card.uploadError = '';
            card.uploading = true;

            const accountId = document.querySelector('select[name="whatsapp_account_id"]').value;
            const form = new FormData();
            form.append('media', file);
            form.append('whatsapp_account_id', accountId);

            try {
                const res = await fetch(_uploadMediaUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': _csrfToken, 'Accept': 'application/json' },
                    body: form,
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Upload failed');
                card.header_media_url = data.url;
                card.header_handle = data.handle;
            } catch (err) {
                card.uploadError = err.message;
                if (card.header_media_url && card.header_media_url.startsWith('blob:')) URL.revokeObjectURL(card.header_media_url);
                card.header_media_url = '';
            } finally {
                card.uploading = false;
            }
        },

        clearCardMedia(cardIndex) {
            const card = this.cards[cardIndex];
            if (card.header_media_url && card.header_media_url.startsWith('blob:')) URL.revokeObjectURL(card.header_media_url);
            card.header_media_url = '';
            card.header_handle = '';
            card.uploadError = '';
        },

        handleFormSubmit(event) {
            if (this.uploading) {
                event.preventDefault();
                return;
            }

            if (this.templateType === 'carousel') {
                if (this.cards.length < 2) {
                    event.preventDefault();
                    alert('A carousel needs at least 2 cards.');
                    return;
                }
                if (this.cardButtonMismatch) {
                    event.preventDefault();
                    alert('All cards must use the same button types, count and order.');
                    return;
                }
                for (let i = 0; i < this.cards.length; i++) {
                    const card = this.cards[i];
                    if (card.uploading) {
                        event.preventDefault();
                        return;
                    }
                    if (!card.header_handle) {
                        event.preventDefault();
                        alert('Card ' + (i + 1) + ': please upload an image/video first.');
                        return;
                    }
                }
                return;
            }

            const mediaTypes = ['image', 'video', 'document'];
            if (mediaTypes.includes(this.headerType) && !this.headerHandle.trim()) {
                event.preventDefault();
                this.uploadError = 'Please upload a media file first. Meta requires a media handle, not a URL.';
                document.querySelector('[name="header_handle"]')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        },
    }
}
</script>
@endpush
@endsection
