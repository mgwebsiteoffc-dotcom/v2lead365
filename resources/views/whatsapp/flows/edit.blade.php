@extends('layouts.app')
@section('title', 'Edit Flow - ' . $flow->name)
@section('page-title')
    <a href="{{ route('whatsapp.flows.show', $flow) }}" class="text-gray-400 hover:text-gray-600"><i class="fas fa-arrow-left mr-2"></i></a>
    Edit WhatsApp Flow
@endsection

@section('content')
@php
    $builderScreens = $builderData['screens'] ?? [];
@endphp

<div class="max-w-6xl space-y-8" x-data="flowBuilderEditApp()">

    <form method="POST" action="{{ route('whatsapp.flows.update', $flow) }}" @submit.prevent="submitForm($event)">
        @csrf
        @method('PUT')
        <input type="hidden" name="builder_data" x-model="builderDataJson">

        <div class="bg-white rounded-xl shadow p-6 space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">WhatsApp Account *</label>
                    <select name="whatsapp_account_id" required class="mt-1 w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ (string) old('whatsapp_account_id', $flow->whatsapp_account_id) === (string) $acc->id ? 'selected' : '' }}>
                                {{ $acc->display_name ?? $acc->phone_number }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Flow Name *</label>
                    <input type="text" name="name" value="{{ old('name', $flow->name) }}" required
                           class="mt-1 w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                </div>
            </div>

            <div class="border-t pt-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-base font-semibold text-gray-900">Screen Definition</h3>
                    <div class="inline-flex rounded-md border overflow-hidden text-sm">
                        <button type="button" @click="builderMode = 'visual'"
                                :class="builderMode === 'visual' ? 'bg-emerald-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50'"
                                class="px-3 py-1.5">
                            <i class="fas fa-layer-group mr-1"></i> Visual Builder
                        </button>
                        <button type="button" @click="switchToJsonMode()"
                                :class="builderMode === 'json' ? 'bg-emerald-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50'"
                                class="px-3 py-1.5 border-l">
                            <i class="fas fa-code mr-1"></i> JSON Editor
                        </button>
                    </div>
                </div>
            </div>

            <template x-if="builderMode === 'json'">
                <div class="border-t pt-6">
                    <p class="text-sm text-gray-500 mb-3">
                        Paste a WhatsApp Flow JSON <code class="bg-gray-100 px-1 rounded">screens</code> array (or a full
                        <code class="bg-gray-100 px-1 rounded">{"screens": [...]}"</code> export) that follows Meta's
                        <a href="https://developers.facebook.com/documentation/business-messaging/whatsapp/flows/guides/flowsapi" target="_blank" rel="noopener" class="text-emerald-600 hover:underline">Flow JSON schema</a>.
                    </p>
                    <textarea x-model="jsonInput" rows="18" spellcheck="false"
                              class="w-full rounded-md border-gray-300 text-xs px-3 py-2 border font-mono"></textarea>
                    <p class="text-xs text-red-600 mt-2" x-show="jsonError" x-cloak x-text="jsonError"></p>
                    <button type="button" @click="validateJsonInput()" class="mt-2 px-3 py-1.5 border rounded-md text-sm hover:bg-gray-50">
                        <i class="fas fa-check mr-1"></i> Validate JSON
                    </button>
                </div>
            </template>

            <div x-show="builderMode === 'visual'" class="border-t pt-6">
                <div class="flex justify-between items-center mb-4">
                    <h4 class="text-sm font-semibold text-gray-700">Screens</h4>
                    <button type="button" @click="addScreen()" class="px-3 py-2 bg-emerald-600 text-white rounded-md text-sm hover:bg-emerald-700">
                        <i class="fas fa-plus mr-1"></i> Add Screen
                    </button>
                </div>

                <template x-for="(screen, screenIndex) in screens" :key="screen.uid">
                    <div class="border rounded-xl p-5 mb-6 bg-gray-50">
                        <div class="flex justify-between items-center mb-4">
                            <h4 class="font-semibold text-gray-800">
                                Screen <span x-text="screenIndex + 1"></span>
                            </h4>
                            <div class="flex gap-2">
                                <button type="button" @click="moveScreenUp(screenIndex)" x-show="screenIndex > 0"
                                        class="text-xs px-2 py-1 border rounded hover:bg-white">
                                    <i class="fas fa-arrow-up"></i>
                                </button>
                                <button type="button" @click="moveScreenDown(screenIndex)" x-show="screenIndex < screens.length - 1"
                                        class="text-xs px-2 py-1 border rounded hover:bg-white">
                                    <i class="fas fa-arrow-down"></i>
                                </button>
                                <button type="button" @click="removeScreen(screenIndex)"
                                        class="text-xs px-2 py-1 border border-red-300 text-red-600 rounded hover:bg-red-50">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Screen ID</label>
                                <input type="text" x-model="screen.id" class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border font-mono">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Title</label>
                                <input type="text" x-model="screen.title" class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Form Name</label>
                                <input type="text" x-model="screen.form_name" class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border font-mono">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="inline-flex items-center gap-2 text-sm">
                                <input type="checkbox" x-model="screen.terminal" class="rounded border-gray-300 text-emerald-600">
                                Terminal Screen
                            </label>
                        </div>

                        <div class="bg-white rounded-lg border p-4">
                            <div class="flex flex-wrap gap-2 justify-between items-center mb-3">
                                <h5 class="text-sm font-semibold text-gray-700">Fields</h5>
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" @click="addField(screenIndex, 'text_heading')" class="text-xs px-3 py-1.5 bg-slate-600 text-white rounded hover:bg-slate-700">Heading</button>
                                    <button type="button" @click="addField(screenIndex, 'text_subheading')" class="text-xs px-3 py-1.5 bg-slate-500 text-white rounded hover:bg-slate-600">Subheading</button>
                                    <button type="button" @click="addField(screenIndex, 'text_body')" class="text-xs px-3 py-1.5 bg-gray-600 text-white rounded hover:bg-gray-700">Body Text</button>
                                    <button type="button" @click="addField(screenIndex, 'text_caption')" class="text-xs px-3 py-1.5 bg-gray-500 text-white rounded hover:bg-gray-600">Caption</button>
                                    <button type="button" @click="addField(screenIndex, 'rich_text')" class="text-xs px-3 py-1.5 bg-zinc-600 text-white rounded hover:bg-zinc-700">Rich Text</button>
                                    <button type="button" @click="addField(screenIndex, 'text_input')" class="text-xs px-3 py-1.5 bg-blue-600 text-white rounded hover:bg-blue-700">Text Input</button>
                                    <button type="button" @click="addField(screenIndex, 'text_area')" class="text-xs px-3 py-1.5 bg-sky-600 text-white rounded hover:bg-sky-700">Text Area</button>
                                    <button type="button" @click="addField(screenIndex, 'date_picker')" class="text-xs px-3 py-1.5 bg-indigo-600 text-white rounded hover:bg-indigo-700">Date Picker</button>
                                    <button type="button" @click="addField(screenIndex, 'dropdown')" class="text-xs px-3 py-1.5 bg-purple-600 text-white rounded hover:bg-purple-700">Dropdown</button>
                                    <button type="button" @click="addField(screenIndex, 'radio_buttons')" class="text-xs px-3 py-1.5 bg-pink-600 text-white rounded hover:bg-pink-700">Radio Group</button>
                                    <button type="button" @click="addField(screenIndex, 'checkbox_group')" class="text-xs px-3 py-1.5 bg-orange-600 text-white rounded hover:bg-orange-700">Checkbox Group</button>
                                    <button type="button" @click="addField(screenIndex, 'opt_in')" class="text-xs px-3 py-1.5 bg-teal-600 text-white rounded hover:bg-teal-700">Opt-In</button>
                                    <button type="button" @click="addField(screenIndex, 'footer')" class="text-xs px-3 py-1.5 bg-emerald-600 text-white rounded hover:bg-emerald-700">Footer Button</button>
                                </div>
                            </div>

                            <template x-if="screen.fields.length === 0">
                                <p class="text-sm text-gray-400 text-center py-4">No fields added yet.</p>
                            </template>

                            <template x-for="(field, fieldIndex) in screen.fields" :key="field.uid">
                                <div class="border rounded-lg p-4 mb-3">
                                    <div class="flex justify-between items-center mb-3">
                                        <div class="text-sm font-medium text-gray-700 capitalize" x-text="field.type.replace('_', ' ')"></div>
                                        <div class="flex gap-2">
                                            <button type="button" @click="moveFieldUp(screenIndex, fieldIndex)" x-show="fieldIndex > 0"
                                                    class="text-xs px-2 py-1 border rounded hover:bg-gray-50">
                                                <i class="fas fa-arrow-up"></i>
                                            </button>
                                            <button type="button" @click="moveFieldDown(screenIndex, fieldIndex)" x-show="fieldIndex < screen.fields.length - 1"
                                                    class="text-xs px-2 py-1 border rounded hover:bg-gray-50">
                                                <i class="fas fa-arrow-down"></i>
                                            </button>
                                            <button type="button" @click="removeField(screenIndex, fieldIndex)"
                                                    class="text-xs px-2 py-1 border border-red-300 text-red-600 rounded hover:bg-red-50">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <template x-if="['text_input','text_area','date_picker','dropdown','radio_buttons','checkbox_group','opt_in'].includes(field.type)">
                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
                                            <div>
                                                <label class="block text-xs font-medium text-gray-600 mb-1">Field Name</label>
                                                <input type="text" x-model="field.name" class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border font-mono">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-gray-600 mb-1">Label</label>
                                                <input type="text" x-model="field.label" class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                                            </div>
                                            <div class="flex items-end">
                                                <label class="inline-flex items-center gap-2 text-sm">
                                                    <input type="checkbox" x-model="field.required" class="rounded border-gray-300 text-emerald-600">
                                                    Required
                                                </label>
                                            </div>
                                        </div>
                                    </template>

                                    <template x-if="field.type === 'footer'">
                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                            <div>
                                                <label class="block text-xs font-medium text-gray-600 mb-1">Button Label</label>
                                                <input type="text" x-model="field.label" class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-gray-600 mb-1">On Click</label>
                                                <select x-model="field.action" class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                                                    <option value="complete">Complete Flow</option>
                                                    <option value="navigate">Go to Next Screen</option>
                                                </select>
                                            </div>
                                            <div x-show="field.action === 'navigate'">
                                                <label class="block text-xs font-medium text-gray-600 mb-1">Target Screen</label>
                                                <select x-model="field.next_screen" class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                                                    <option value="">Select screen...</option>
                                                    <template x-for="s in screens" :key="s.uid">
                                                        <option x-show="s.uid !== screen.uid" :value="s.id" x-text="s.id"></option>
                                                    </template>
                                                </select>
                                            </div>
                                        </div>
                                    </template>

                                    <template x-if="['text_heading','text_subheading'].includes(field.type)">
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 mb-1">
                                                <span x-text="field.type === 'text_heading' ? 'Heading Text' : 'Subheading Text'"></span>
                                                <span class="text-gray-400">(max 80 characters)</span>
                                            </label>
                                            <input type="text" x-model="field.text" maxlength="80"
                                                   class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                                        </div>
                                    </template>

                                    <template x-if="['text_body','text_caption'].includes(field.type)">
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 mb-1">
                                                <span x-text="field.type === 'text_body' ? 'Body Text' : 'Caption Text'"></span>
                                            </label>
                                            <textarea x-model="field.text" rows="3" maxlength="4096"
                                                      class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border"></textarea>
                                            <label class="inline-flex items-center gap-2 text-xs text-gray-600 mt-2">
                                                <input type="checkbox" x-model="field.markdown" class="rounded border-gray-300 text-emerald-600">
                                                Enable markdown (bold, italic, strikethrough, links)
                                            </label>
                                        </div>
                                    </template>

                                    <template x-if="field.type === 'rich_text'">
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 mb-1">
                                                Rich Text <span class="text-gray-400">(one markdown line per paragraph)</span>
                                            </label>
                                            <textarea x-model="field.text" rows="4"
                                                      class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border font-mono"></textarea>
                                        </div>
                                    </template>

                                    <template x-if="['dropdown','radio_buttons','checkbox_group'].includes(field.type)">
                                        <div>
                                            <div class="flex justify-between items-center mb-2">
                                                <label class="text-xs font-medium text-gray-600">Options</label>
                                                <button type="button" @click="addOption(field)" class="text-xs text-emerald-600 hover:text-emerald-700">
                                                    <i class="fas fa-plus mr-1"></i>Add Option
                                                </button>
                                            </div>

                                            <template x-for="(option, optionIndex) in field.options" :key="option.uid">
                                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 mb-2">
                                                    <input type="text" x-model="option.id" placeholder="option_id"
                                                           class="rounded-md border-gray-300 text-sm px-3 py-2 border font-mono">
                                                    <input type="text" x-model="option.title" placeholder="Option Label"
                                                           class="rounded-md border-gray-300 text-sm px-3 py-2 border">
                                                    <button type="button" @click="field.options.splice(optionIndex, 1)"
                                                            class="text-xs px-3 py-2 border border-red-300 text-red-600 rounded hover:bg-red-50">
                                                        Remove
                                                    </button>
                                                </div>
                                            </template>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            <div class="border-t pt-6">
                <div class="flex justify-between items-center mb-3">
                    <h3 class="text-base font-semibold text-gray-900">Compiled JSON Preview</h3>
                    <button type="button" @click="generatePreview()" class="px-3 py-2 border rounded-md text-sm hover:bg-gray-50">
                        <i class="fas fa-code mr-1"></i> Generate Preview
                    </button>
                </div>
                <pre class="bg-gray-900 text-green-300 rounded-lg p-4 text-xs overflow-x-auto min-h-[200px]" x-text="previewJson"></pre>
            </div>

            <div class="flex gap-3 pt-4 border-t">
                <button type="submit" class="px-6 py-2 bg-emerald-600 text-white rounded-md hover:bg-emerald-700 font-medium">
                    <i class="fas fa-save mr-2"></i> Update Flow
                </button>
                <a href="{{ route('whatsapp.flows.show', $flow) }}" class="px-6 py-2 border rounded-md text-gray-700 hover:bg-gray-50">
                    Cancel
                </a>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
function flowBuilderEditApp() {
    return {
        rawBuilderScreens: @json($builderScreens),
        rawCompiledScreens: @json($flow->screens ?? []),
        screens: [],
        builderMode: 'visual',
        jsonInput: '',
        jsonError: '',
        builderDataJson: '',
        previewJson: '[]',

        init() {
            const oldRaw = @json(old('builder_data'));
            let usedOldInput = false;

            if (oldRaw) {
                try {
                    const old = JSON.parse(oldRaw);
                    if (old.mode === 'json') {
                        this.builderMode = 'json';
                        this.jsonInput = JSON.stringify(old.screens ?? old, null, 2);
                        usedOldInput = true;
                    } else if (Array.isArray(old.screens) && old.screens.length) {
                        this.screens = this.normalizeBuilderScreens(old.screens);
                        usedOldInput = true;
                    }
                } catch (e) {
                    // Ignore malformed flashed input, fall back to saved data.
                }
            }

            if (!usedOldInput) {
                this.screens = this.normalizeBuilderScreens(this.rawBuilderScreens);

                if (this.screens.length === 0) {
                    this.screens = this.mapCompiledScreensToBuilder(this.rawCompiledScreens);
                }

                if (this.screens.length === 0) {
                    this.addScreen();
                }
            }

            this.prepareSubmit();
            this.generatePreview();
        },

        switchToJsonMode() {
            if (this.builderMode === 'json') return;
            this.jsonInput = JSON.stringify(this.compileScreens(), null, 2);
            this.jsonError = '';
            this.builderMode = 'json';
        },

        validateJsonInput() {
            try {
                const parsed = JSON.parse(this.jsonInput);
                const screens = Array.isArray(parsed) ? parsed : parsed.screens;
                if (!Array.isArray(screens) || screens.length === 0) {
                    this.jsonError = 'JSON must be a screens array, or an object with a non-empty "screens" array.';
                    return false;
                }
                this.jsonError = '';
                return true;
            } catch (e) {
                this.jsonError = 'Invalid JSON: ' + e.message;
                return false;
            }
        },

        addScreen() {
            this.screens.push({
                uid: thisUid(),
                id: 'SCREEN_' + screenIdSuffix(this.screens.length + 1),
                title: 'New Screen',
                terminal: false,
                form_name: 'form_' + (this.screens.length + 1),
                fields: []
            });
        },

            compileScreens() {
                return this.screens.map((screen) => {
                    const compiledChildren = (screen.fields || []).map((field) => {
                        if (field.type === 'text_input') {
                            return {
                                type: 'TextInput',
                                name: field.name || 'field_' + Math.random().toString(36).slice(2, 8),
                                label: field.label || 'Field',
                                required: !!field.required,
                            };
                        }
                        if (field.type === 'text_area') {
                            return {
                                type: 'TextArea',
                                name: field.name || 'textarea_' + Math.random().toString(36).slice(2, 8),
                                label: field.label || 'Details',
                                required: !!field.required,
                            };
                        }
                        if (field.type === 'date_picker') {
                            return {
                                type: 'DatePicker',
                                name: field.name || 'date_' + Math.random().toString(36).slice(2, 8),
                                label: field.label || 'Select Date',
                                required: !!field.required,
                            };
                        }
                        if (field.type === 'opt_in') {
                            return {
                                type: 'OptIn',
                                name: field.name || 'optin_' + Math.random().toString(36).slice(2, 8),
                                label: field.label || 'I agree',
                                required: !!field.required,
                            };
                        }
                        if (field.type === 'dropdown') {
                            return {
                                type: 'Dropdown',
                                name: field.name || 'dropdown_' + Math.random().toString(36).slice(2, 8),
                                label: field.label || 'Select Option',
                                required: !!field.required,
                                "data-source": (field.options || []).map(option => ({
                                    id: option.id || 'option_' + Math.random().toString(36).slice(2, 6),
                                    title: option.title || 'Option'
                                }))
                            };
                        }
                        if (field.type === 'radio_buttons') {
                            return {
                                type: 'RadioButtonsGroup',
                                name: field.name || 'radio_' + Math.random().toString(36).slice(2, 8),
                                label: field.label || 'Choose One',
                                required: !!field.required,
                                "data-source": (field.options || []).map(option => ({
                                    id: option.id || 'option_' + Math.random().toString(36).slice(2, 6),
                                    title: option.title || 'Option'
                                }))
                            };
                        }
                        if (field.type === 'checkbox_group') {
                            return {
                                type: 'CheckboxGroup',
                                name: field.name || 'checkbox_' + Math.random().toString(36).slice(2, 8),
                                label: field.label || 'Choose Options',
                                required: !!field.required,
                                "data-source": (field.options || []).map(option => ({
                                    id: option.id || 'option_' + Math.random().toString(36).slice(2, 6),
                                    title: option.title || 'Option'
                                }))
                            };
                        }
                        if (field.type === 'footer') {
                            if (field.action === 'navigate' && field.next_screen) {
                                return {
                                    type: 'Footer',
                                    label: field.label || 'Continue',
                                    "on-click-action": {
                                        name: 'navigate',
                                        next: { type: 'screen', name: field.next_screen },
                                        payload: {}
                                    }
                                };
                            }
                            return {
                                type: 'Footer',
                                label: field.label || 'Submit',
                                "on-click-action": {
                                    name: 'complete',
                                    payload: {}
                                }
                            };
                        }
                        if (field.type === 'text_heading') {
                            return { type: 'TextHeading', text: field.text || 'Heading' };
                        }
                        if (field.type === 'text_subheading') {
                            return { type: 'TextSubheading', text: field.text || 'Subheading' };
                        }
                        if (field.type === 'text_body') {
                            const component = { type: 'TextBody', text: field.text || 'Body text' };
                            if (field.markdown) component.markdown = true;
                            return component;
                        }
                        if (field.type === 'text_caption') {
                            const component = { type: 'TextCaption', text: field.text || 'Caption text' };
                            if (field.markdown) component.markdown = true;
                            return component;
                        }
                        if (field.type === 'rich_text') {
                            const lines = (field.text || '').split(/\r\n|\r|\n/).map(l => l.trim()).filter(Boolean);
                            return { type: 'RichText', text: lines.length ? lines : ['Rich text'] };
                        }
                        return null;
                    }).filter(Boolean);

                    const completePayload = {};
                    compiledChildren.forEach((child) => {
                        if (child.type !== 'Footer' && child.name) {
                            completePayload[child.name] = '${form.' + child.name + '}';
                        }
                    });

                    const children = compiledChildren.map((child) => {
                        if (child.type === 'Footer' && ['complete', 'navigate'].includes(child['on-click-action']?.name)) {
                            return {
                                ...child,
                                'on-click-action': {
                                    ...child['on-click-action'],
                                    payload: completePayload,
                                },
                            };
                        }
                        return child;
                    }).sort((a, b) => (a.type === 'Footer' ? 1 : 0) - (b.type === 'Footer' ? 1 : 0));

                    return {
                        id: screen.id || 'FIRST_ENTRY_SCREEN',
                        title: screen.title || 'Untitled Screen',
                        data: {},
                        terminal: !!screen.terminal,
                        layout: {
                            type: 'SingleColumnLayout',
                            children: [
                                {
                                    type: 'Form',
                                    name: screen.form_name || 'form_' + screen.id,
                                    children: children
                                }
                            ]
                        }
                    };
                });
            },
        removeScreen(index) {
            if (this.screens.length === 1) {
                alert('At least one screen is required.');
                return;
            }
            this.screens.splice(index, 1);
        },

        moveScreenUp(index) {
            if (index <= 0) return;
            const item = this.screens.splice(index, 1)[0];
            this.screens.splice(index - 1, 0, item);
        },

        moveScreenDown(index) {
            if (index >= this.screens.length - 1) return;
            const item = this.screens.splice(index, 1)[0];
            this.screens.splice(index + 1, 0, item);
        },

        addField(screenIndex, type) {
            let field = { uid: thisUid(), type: type };

            if (type === 'text_input') field = { uid: thisUid(), type: 'text_input', name: '', label: '', required: false };
            if (type === 'text_area') field = { uid: thisUid(), type: 'text_area', name: '', label: '', required: false };
            if (type === 'date_picker') field = { uid: thisUid(), type: 'date_picker', name: '', label: '', required: false };
            if (type === 'opt_in') field = { uid: thisUid(), type: 'opt_in', name: '', label: '', required: false };
            if (type === 'dropdown') field = { uid: thisUid(), type: 'dropdown', name: '', label: '', required: false, options: [] };
            if (type === 'radio_buttons') field = { uid: thisUid(), type: 'radio_buttons', name: '', label: '', required: false, options: [] };
            if (type === 'checkbox_group') field = { uid: thisUid(), type: 'checkbox_group', name: '', label: '', required: false, options: [] };
            if (type === 'footer') field = { uid: thisUid(), type: 'footer', label: 'Submit', action: 'complete', next_screen: '' };
            if (type === 'text_heading') field = { uid: thisUid(), type: 'text_heading', text: '' };
            if (type === 'text_subheading') field = { uid: thisUid(), type: 'text_subheading', text: '' };
            if (type === 'text_body') field = { uid: thisUid(), type: 'text_body', text: '', markdown: false };
            if (type === 'text_caption') field = { uid: thisUid(), type: 'text_caption', text: '', markdown: false };
            if (type === 'rich_text') field = { uid: thisUid(), type: 'rich_text', text: '' };

            this.screens[screenIndex].fields.push(field);
        },

        removeField(screenIndex, fieldIndex) {
            this.screens[screenIndex].fields.splice(fieldIndex, 1);
        },

        moveFieldUp(screenIndex, fieldIndex) {
            if (fieldIndex <= 0) return;
            const fields = this.screens[screenIndex].fields;
            const item = fields.splice(fieldIndex, 1)[0];
            fields.splice(fieldIndex - 1, 0, item);
        },

        moveFieldDown(screenIndex, fieldIndex) {
            const fields = this.screens[screenIndex].fields;
            if (fieldIndex >= fields.length - 1) return;
            const item = fields.splice(fieldIndex, 1)[0];
            fields.splice(fieldIndex + 1, 0, item);
        },

        addOption(field) {
            if (!field.options) field.options = [];
            field.options.push({ uid: thisUid(), id: '', title: '' });
        },

        generatePreview() {
            if (this.builderMode === 'json') {
                try {
                    const parsed = JSON.parse(this.jsonInput || '[]');
                    const screens = Array.isArray(parsed) ? parsed : parsed.screens;
                    this.previewJson = JSON.stringify(screens ?? parsed, null, 2);
                } catch (e) {
                    this.previewJson = 'Invalid JSON: ' + e.message;
                }
                return;
            }

            const compiled = this.compileScreens();
            this.previewJson = JSON.stringify(compiled, null, 2);
        },

        submitForm(event) {
            if (!this.prepareSubmit()) {
                return;
            }
            event.target.submit();
        },

        normalizeBuilderScreens(screens) {
            if (!Array.isArray(screens)) return [];

            return screens.map(screen => {
                if (!screen || typeof screen !== 'object') return null;

                // If compiled structure was accidentally stored in builder_data, convert it.
                if (!Array.isArray(screen.fields) && screen.layout) {
                    return this.mapCompiledScreenToBuilder(screen);
                }

                return {
                    uid: screen.uid || thisUid(),
                    id: screen.id || 'FIRST_ENTRY_SCREEN',
                    title: screen.title || 'Untitled',
                    terminal: !!screen.terminal,
                    form_name: screen.form_name || 'form_1',
                    fields: Array.isArray(screen.fields)
                        ? screen.fields.map(field => this.normalizeBuilderField(field)).filter(Boolean)
                        : [],
                };
            }).filter(Boolean);
        },

        normalizeBuilderField(field) {
            if (!field || typeof field !== 'object' || !field.type) return null;

            if (field.type === 'footer') {
                return {
                    uid: field.uid || thisUid(),
                    type: 'footer',
                    label: field.label || 'Submit',
                    action: field.action === 'navigate' ? 'navigate' : 'complete',
                    next_screen: field.next_screen || '',
                };
            }

            if (['text_heading', 'text_subheading', 'rich_text'].includes(field.type)) {
                return {
                    uid: field.uid || thisUid(),
                    type: field.type,
                    text: field.text || '',
                };
            }

            if (['text_body', 'text_caption'].includes(field.type)) {
                return {
                    uid: field.uid || thisUid(),
                    type: field.type,
                    text: field.text || '',
                    markdown: !!field.markdown,
                };
            }

            const normalized = {
                uid: field.uid || thisUid(),
                type: field.type,
                name: field.name || '',
                label: field.label || '',
                required: !!field.required,
            };

            if (['dropdown', 'radio_buttons', 'checkbox_group'].includes(field.type)) {
                normalized.options = Array.isArray(field.options)
                    ? field.options.map(option => ({
                        uid: option.uid || thisUid(),
                        id: option.id || '',
                        title: option.title || '',
                    }))
                    : [];
            }

            return normalized;
        },

        mapCompiledScreensToBuilder(screens) {
            if (!Array.isArray(screens)) return [];
            return screens.map(screen => this.mapCompiledScreenToBuilder(screen)).filter(Boolean);
        },

        mapCompiledScreenToBuilder(screen) {
            if (!screen || typeof screen !== 'object') return null;

            const form = screen.layout?.children?.[0] || {};
            const children = Array.isArray(form.children) ? form.children : [];

            return {
                uid: thisUid(),
                id: screen.id || 'FIRST_ENTRY_SCREEN',
                title: screen.title || 'Untitled',
                terminal: !!screen.terminal,
                form_name: form.name || 'form_1',
                fields: children.map(field => this.mapCompiledFieldToBuilder(field)).filter(Boolean),
            };
        },

        // Accepts the correct flat data-source array, or the legacy
        // {type, items} wrapped shape that older compiled flows stored.
        getDataSourceItems(field) {
            const ds = field?.['data-source'];
            if (Array.isArray(ds)) return ds;
            if (ds && Array.isArray(ds.items)) return ds.items;
            return [];
        },

        mapCompiledFieldToBuilder(field) {
            const type = field?.type || '';

            if (type === 'TextInput') return {
                uid: thisUid(), type: 'text_input', name: field.name || '', label: field.label || '', required: !!field.required
            };
            if (type === 'TextArea') return {
                uid: thisUid(), type: 'text_area', name: field.name || '', label: field.label || '', required: !!field.required
            };
            if (type === 'DatePicker') return {
                uid: thisUid(), type: 'date_picker', name: field.name || '', label: field.label || '', required: !!field.required
            };
            if (type === 'OptIn') return {
                uid: thisUid(), type: 'opt_in', name: field.name || '', label: field.label || '', required: !!field.required
            };
            if (type === 'Dropdown') return {
                uid: thisUid(),
                type: 'dropdown',
                name: field.name || '',
                label: field.label || '',
                required: !!field.required,
                options: this.getDataSourceItems(field).map(item => ({
                    uid: thisUid(), id: item.id || '', title: item.title || ''
                })),
            };
            if (type === 'RadioButtonsGroup') return {
                uid: thisUid(),
                type: 'radio_buttons',
                name: field.name || '',
                label: field.label || '',
                required: !!field.required,
                options: this.getDataSourceItems(field).map(item => ({
                    uid: thisUid(), id: item.id || '', title: item.title || ''
                })),
            };
            if (type === 'CheckboxGroup') return {
                uid: thisUid(),
                type: 'checkbox_group',
                name: field.name || '',
                label: field.label || '',
                required: !!field.required,
                options: this.getDataSourceItems(field).map(item => ({
                    uid: thisUid(), id: item.id || '', title: item.title || ''
                })),
            };
            if (type === 'Footer') return {
                uid: thisUid(),
                type: 'footer',
                label: field.label || 'Submit',
                action: field['on-click-action']?.name === 'navigate' ? 'navigate' : 'complete',
                next_screen: field['on-click-action']?.next?.name || '',
            };
            if (type === 'TextHeading') return {
                uid: thisUid(), type: 'text_heading', text: field.text || ''
            };
            if (type === 'TextSubheading') return {
                uid: thisUid(), type: 'text_subheading', text: field.text || ''
            };
            if (type === 'TextBody') return {
                uid: thisUid(), type: 'text_body', text: field.text || '', markdown: !!field.markdown
            };
            if (type === 'TextCaption') return {
                uid: thisUid(), type: 'text_caption', text: field.text || '', markdown: !!field.markdown
            };
            if (type === 'RichText') return {
                uid: thisUid(), type: 'rich_text', text: Array.isArray(field.text) ? field.text.join('\n') : (field.text || '')
            };

            return null;
        },

        compile() {
            return this.compileScreens();
        },

        prepareSubmit() {
            if (this.builderMode === 'json') {
                if (!this.validateJsonInput()) {
                    return false;
                }
                const parsed = JSON.parse(this.jsonInput);
                const screens = Array.isArray(parsed) ? parsed : parsed.screens;
                this.builderDataJson = JSON.stringify({ mode: 'json', screens });
                return true;
            }

            this.builderDataJson = JSON.stringify({
                screens: this.screens
            });
            return true;
        }
    }
}

function thisUid() {
    return 'uid_' + Date.now() + '_' + Math.random().toString(36).substring(2, 8);
}

// Meta requires screen ids to contain only letters and underscores (no digits).
function screenIdSuffix(n) {
    let s = '';
    while (n > 0) {
        n--;
        s = String.fromCharCode(65 + (n % 26)) + s;
        n = Math.floor(n / 26);
    }
    return s;
}
</script>
@endpush
@endsection