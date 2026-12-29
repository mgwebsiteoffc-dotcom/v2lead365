@extends('layouts.app')
@section('title', 'Create Flow')
@section('page-title', 'Create WhatsApp Flow')

@section('content')
<div class="max-w-7xl space-y-8" x-data="flowBuilderApp()">

    {{-- Templates --}}
    @if(isset($templates) && $templates->isNotEmpty())
        <div class="bg-white rounded-xl shadow p-6">
            <h3 class="text-base font-semibold mb-2 text-gray-800">
                <i class="fas fa-magic text-purple-500 mr-2"></i>Start with a Template
            </h3>
            <p class="text-sm text-gray-500 mb-6">Use prebuilt WhatsApp Flow templates.</p>

            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($templates as $template)
                    <div class="border rounded-xl p-5 hover:border-emerald-400 hover:bg-emerald-50 transition-all">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h4 class="font-semibold text-gray-900">{{ $template->name }}</h4>
                                <p class="text-xs text-gray-500 mt-1 capitalize">{{ $template->industry ?? 'General' }}</p>
                            </div>
                            <span class="text-[10px] bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full">
                                {{ count($template->screens ?? []) }} screens
                            </span>
                        </div>

                        <p class="text-sm text-gray-600 mt-3">{{ $template->description }}</p>

                        <form method="POST" action="{{ route('whatsapp.flows.useTemplate') }}" class="mt-4 space-y-3">
                            @csrf
                            <input type="hidden" name="template_id" value="{{ $template->id }}">

                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">WhatsApp Account</label>
                                <select name="whatsapp_account_id" required class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}">{{ $acc->display_name ?? $acc->phone_number }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Flow Name</label>
                                <input type="text" name="name" value="{{ $template->name }}"
                                       class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                            </div>

                            <button type="submit" class="w-full px-4 py-2 bg-emerald-600 text-white rounded-md text-sm hover:bg-emerald-700 font-medium">
                                <i class="fas fa-bolt mr-1"></i> Use Template
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="text-center text-sm text-gray-400 flex items-center gap-4">
            <div class="flex-1 border-t"></div>
            <span>OR BUILD VISUALLY</span>
            <div class="flex-1 border-t"></div>
        </div>
    @endif

    {{-- Visual Builder --}}
    <form method="POST" action="{{ route('whatsapp.flows.store') }}" @submit="prepareSubmit($event)">
        @csrf
        <input type="hidden" name="builder_data" x-model="builderDataJson">

        <div class="bg-white rounded-xl shadow p-6 space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">WhatsApp Account *</label>
                    <select name="whatsapp_account_id" required class="mt-1 w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ (string) old('whatsapp_account_id') === (string) $acc->id ? 'selected' : '' }}>
                                {{ $acc->display_name ?? $acc->phone_number }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Flow Name *</label>
                    <input type="text" name="name" required placeholder="Book Appointment" value="{{ old('name') }}"
                           class="mt-1 w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Categories</label>
                <div class="flex flex-wrap gap-2">
                    @foreach(['OTHER', 'SIGN_UP', 'APPOINTMENT_BOOKING', 'LEAD_GENERATION', 'CONTACT_US', 'CUSTOMER_SUPPORT', 'SURVEY'] as $cat)
                        <label class="inline-flex items-center gap-2 px-3 py-2 border rounded-lg text-sm hover:bg-gray-50">
                            <input type="checkbox" name="categories[]" value="{{ $cat }}" class="rounded border-gray-300 text-emerald-600"
                                   {{ in_array($cat, old('categories', [])) ? 'checked' : '' }}>
                            {{ $cat }}
                        </label>
                    @endforeach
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
                <p class="text-xs text-gray-400">Build your screen on the left — the phone on the right updates live as you go.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_300px] gap-6 items-start">
            <div class="min-w-0">

            {{-- JSON Editor --}}
            <template x-if="builderMode === 'json'">
                <div>
                    <p class="text-sm text-gray-500 mb-3">
                        Paste a WhatsApp Flow JSON <code class="bg-gray-100 px-1 rounded">screens</code> array (or a full
                        <code class="bg-gray-100 px-1 rounded">{"screens": [...]}"</code> export) that follows Meta's
                        <a href="https://developers.facebook.com/documentation/business-messaging/whatsapp/flows/guides/flowsapi" target="_blank" rel="noopener" class="text-emerald-600 hover:underline">Flow JSON schema</a>.
                    </p>
                    <textarea x-model="jsonInput" rows="18" spellcheck="false"
                              placeholder='[{"id":"FIRST_ENTRY_SCREEN","title":"Book Appointment","terminal":true,"layout":{"type":"SingleColumnLayout","children":[...]}}]'
                              class="w-full rounded-md border-gray-300 text-xs px-3 py-2 border font-mono"></textarea>
                    <p class="text-xs text-red-600 mt-2" x-show="jsonError" x-cloak x-text="jsonError"></p>
                    <button type="button" @click="validateJsonInput()" class="mt-2 px-3 py-1.5 border rounded-md text-sm hover:bg-gray-50">
                        <i class="fas fa-check mr-1"></i> Validate JSON
                    </button>
                </div>
            </template>

            {{-- Screens Builder --}}
     <div x-show="builderMode === 'visual'">
    <div class="flex justify-between items-center mb-4">
        <h3 class="text-base font-semibold text-gray-900">Screens Builder</h3>
        <button type="button" @click="addScreen()" class="px-3 py-2 bg-emerald-600 text-white rounded-md text-sm hover:bg-emerald-700">
            <i class="fas fa-plus mr-1"></i> Add Screen
        </button>
    </div>

    <template x-for="(screen, screenIndex) in screens" :key="screen.uid">
        <div class="border rounded-xl p-5 mb-6 bg-gray-50" :class="activeScreenIndex === screenIndex ? 'ring-2 ring-emerald-400 border-emerald-300' : ''">
            <div class="flex justify-between items-center mb-4">
                <h4 class="font-semibold text-gray-800">
                    Screen <span x-text="screenIndex + 1"></span>
                    <span x-show="activeScreenIndex === screenIndex" class="ml-2 text-[10px] font-medium text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full align-middle">
                        <i class="fas fa-mobile-screen-button mr-1"></i>Previewing
                    </span>
                </h4>
                <div class="flex gap-2">
                    <button type="button" @click="activeScreenIndex = screenIndex" x-show="activeScreenIndex !== screenIndex"
                            class="text-xs px-2 py-1 border rounded hover:bg-white" title="Show this screen in the live preview">
                        <i class="fas fa-eye"></i>
                    </button>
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
                    <input type="text" x-model="screen.id" placeholder="FIRST_ENTRY_SCREEN"
                           class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border font-mono">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Title</label>
                    <input type="text" x-model="screen.title" placeholder="Book Appointment"
                           class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Form Name</label>
                    <input type="text" x-model="screen.form_name" placeholder="appointment_form"
                           class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border font-mono">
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

                        {{-- Common fields --}}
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

                        {{-- Footer --}}
                        <template x-if="field.type === 'footer'">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1">Button Label</label>
                                    <input type="text" x-model="field.label" placeholder="Submit"
                                           class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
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

                        {{-- Heading / Subheading --}}
                        <template x-if="['text_heading','text_subheading'].includes(field.type)">
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">
                                    <span x-text="field.type === 'text_heading' ? 'Heading Text' : 'Subheading Text'"></span>
                                    <span class="text-gray-400">(max 80 characters)</span>
                                </label>
                                <input type="text" x-model="field.text" maxlength="80" placeholder="Welcome!"
                                       class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                            </div>
                        </template>

                        {{-- Body / Caption text --}}
                        <template x-if="['text_body','text_caption'].includes(field.type)">
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">
                                    <span x-text="field.type === 'text_body' ? 'Body Text' : 'Caption Text'"></span>
                                </label>
                                <textarea x-model="field.text" rows="3" maxlength="4096" placeholder="Tell customers what this screen is about."
                                          class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border"></textarea>
                                <label class="inline-flex items-center gap-2 text-xs text-gray-600 mt-2">
                                    <input type="checkbox" x-model="field.markdown" class="rounded border-gray-300 text-emerald-600">
                                    Enable markdown (bold, italic, strikethrough, links)
                                </label>
                            </div>
                        </template>

                        {{-- Rich text --}}
                        <template x-if="field.type === 'rich_text'">
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">
                                    Rich Text <span class="text-gray-400">(one markdown line per paragraph)</span>
                                </label>
                                <textarea x-model="field.text" rows="4" placeholder="# Heading&#10;**Bold** and _italic_ text&#10;- Bullet point"
                                          class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border font-mono"></textarea>
                            </div>
                        </template>

                        {{-- Options group --}}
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
                                               class="rounded-md border-gray-300 text-sm px-3 py-2 border sm:col-span-1">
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

            </div>

            {{-- Live Preview --}}
            <div class="order-first lg:order-last lg:sticky lg:top-6">
                <h4 class="text-sm font-semibold text-gray-900 mb-3">
                    <i class="fas fa-mobile-screen-button text-emerald-600 mr-1.5"></i> Live Preview
                </h4>

                <template x-if="previewScreens().length > 1">
                    <div class="flex flex-wrap gap-1.5 mb-3">
                        <template x-for="(s, i) in previewScreens()" :key="i">
                            <button type="button" @click="activeScreenIndex = i"
                                    :class="i === activeScreenIndex ? 'bg-emerald-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                                    class="text-[11px] px-2.5 py-1 rounded-full font-medium"
                                    x-text="(i + 1) + '. ' + (s.title || s.id || 'Screen')"></button>
                        </template>
                    </div>
                </template>

                <div class="mx-auto w-[280px] rounded-[2.25rem] border-[10px] border-gray-900 bg-gray-900 shadow-xl">
                    <div class="bg-white rounded-[1.5rem] overflow-hidden flex flex-col h-[560px]">
                        <div class="h-6 bg-white flex items-center justify-between px-4 text-[10px] text-gray-800 font-medium shrink-0">
                            <span>9:41</span>
                            <span class="flex items-center gap-1">
                                <i class="fas fa-signal text-[9px]"></i>
                                <i class="fas fa-wifi text-[9px]"></i>
                                <i class="fas fa-battery-full text-[9px]"></i>
                            </span>
                        </div>

                        <div class="bg-[#075E54] px-3 py-2.5 flex items-center gap-2 text-white shrink-0">
                            <i class="fas fa-arrow-left text-xs opacity-80"></i>
                            <span class="text-[13px] font-medium truncate"
                                  x-text="(activeScreen() && (activeScreen().title || activeScreen().id)) || 'Screen'"></span>
                        </div>

                        <div class="bg-[#ECE5DD] flex-1 overflow-y-auto px-4 py-4 space-y-3">
                            <template x-if="!activeScreen()">
                                <p class="text-xs text-gray-400 text-center mt-10">Add a screen to see the preview.</p>
                            </template>

                            <template x-for="(field, fIdx) in activeScreenFields().filter(f => f.type !== 'footer')" :key="fIdx">
                                <div>
                                    <template x-if="field.type === 'text_heading'">
                                        <p class="text-[16px] font-bold text-gray-900" x-text="field.text || 'Heading'"></p>
                                    </template>
                                    <template x-if="field.type === 'text_subheading'">
                                        <p class="text-[14px] font-semibold text-gray-800" x-text="field.text || 'Subheading'"></p>
                                    </template>
                                    <template x-if="field.type === 'text_body'">
                                        <p class="text-[13px] text-gray-700 leading-relaxed" x-html="formatText(field.text || 'Body text', field.markdown)"></p>
                                    </template>
                                    <template x-if="field.type === 'text_caption'">
                                        <p class="text-[11px] text-gray-500" x-html="formatText(field.text || 'Caption text', field.markdown)"></p>
                                    </template>
                                    <template x-if="field.type === 'rich_text'">
                                        <div class="space-y-1">
                                            <template x-for="(line, lIdx) in richTextLines(field.text)" :key="lIdx">
                                                <p :class="line.class" x-html="line.html"></p>
                                            </template>
                                        </div>
                                    </template>

                                    <template x-if="['text_input','text_area'].includes(field.type)">
                                        <div class="bg-white rounded-lg border border-gray-300 px-3 py-2">
                                            <label class="block text-[10px] text-gray-500" x-text="(field.label || 'Field') + (field.required ? ' *' : '')"></label>
                                            <p class="text-[13px] text-gray-300 mt-0.5"
                                               x-text="field.type === 'text_area' ? 'Type your answer…' : 'Enter ' + (field.label || 'value').toLowerCase()"></p>
                                        </div>
                                    </template>

                                    <template x-if="field.type === 'date_picker'">
                                        <div class="bg-white rounded-lg border border-gray-300 px-3 py-2 flex items-center justify-between">
                                            <div>
                                                <label class="block text-[10px] text-gray-500" x-text="(field.label || 'Date') + (field.required ? ' *' : '')"></label>
                                                <p class="text-[13px] text-gray-300 mt-0.5">Select date</p>
                                            </div>
                                            <i class="fas fa-calendar text-gray-300 text-xs"></i>
                                        </div>
                                    </template>

                                    <template x-if="field.type === 'dropdown'">
                                        <div class="bg-white rounded-lg border border-gray-300 px-3 py-2 flex items-center justify-between">
                                            <div>
                                                <label class="block text-[10px] text-gray-500" x-text="(field.label || 'Select option') + (field.required ? ' *' : '')"></label>
                                                <p class="text-[13px] text-gray-300 mt-0.5">Tap to select</p>
                                            </div>
                                            <i class="fas fa-chevron-down text-gray-300 text-xs"></i>
                                        </div>
                                    </template>

                                    <template x-if="['radio_buttons','checkbox_group'].includes(field.type)">
                                        <div class="bg-white rounded-lg border border-gray-300 px-3 py-2">
                                            <label class="block text-[10px] text-gray-500 mb-1.5" x-text="(field.label || 'Choose') + (field.required ? ' *' : '')"></label>
                                            <template x-if="!(field.options && field.options.length)">
                                                <p class="text-[12px] text-gray-300">No options added</p>
                                            </template>
                                            <div class="space-y-1.5">
                                                <template x-for="(option, oIdx) in (field.options || [])" :key="oIdx">
                                                    <div class="flex items-center gap-2">
                                                        <span class="w-3.5 h-3.5 border border-gray-300 inline-block shrink-0"
                                                              :class="field.type === 'radio_buttons' ? 'rounded-full' : 'rounded'"></span>
                                                        <span class="text-[12px] text-gray-600" x-text="option.title || option.id || 'Option'"></span>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </template>

                                    <template x-if="field.type === 'opt_in'">
                                        <label class="flex items-start gap-2">
                                            <span class="w-3.5 h-3.5 border border-gray-300 rounded mt-0.5 inline-block bg-white shrink-0"></span>
                                            <span class="text-[12px] text-gray-600" x-text="field.label || 'I agree'"></span>
                                        </label>
                                    </template>
                                </div>
                            </template>
                        </div>

                        <div class="bg-white border-t px-4 py-3 shrink-0" x-show="activeScreenFields().some(f => f.type === 'footer')">
                            <template x-for="field in activeScreenFields().filter(f => f.type === 'footer')" :key="field.name || field.label">
                                <button type="button" class="w-full bg-[#00A884] hover:bg-[#029677] text-white text-[13px] font-semibold py-2.5 rounded-lg"
                                        x-text="field.label || 'Submit'"></button>
                            </template>
                        </div>
                    </div>
                </div>
                <p class="text-[11px] text-gray-400 text-center mt-2">Approximate preview — actual rendering may vary by device.</p>
            </div>
            </div>

            {{-- Compile Preview --}}
            <details class="border-t pt-6 group">
                <summary class="flex justify-between items-center cursor-pointer list-none">
                    <h3 class="text-sm font-semibold text-gray-500 group-open:text-gray-900">
                        <i class="fas fa-code mr-1.5"></i> Advanced: Compiled JSON
                        <i class="fas fa-chevron-down ml-1 text-xs transition-transform group-open:rotate-180"></i>
                    </h3>
                    <button type="button" @click.stop="generatePreview(); $el.closest('details').open = true"
                            class="px-3 py-2 border rounded-md text-sm hover:bg-gray-50">
                        <i class="fas fa-arrows-rotate mr-1"></i> Generate Preview
                    </button>
                </summary>
                <pre class="bg-gray-900 text-green-300 rounded-lg p-4 text-xs overflow-x-auto min-h-[200px] mt-3" x-text="previewJson"></pre>
            </details>

            <div class="flex gap-3 pt-4 border-t">
                <button type="submit" class="px-6 py-2 bg-emerald-600 text-white rounded-md hover:bg-emerald-700 font-medium">
                    <i class="fas fa-save mr-2"></i> Create Flow
                </button>
                <a href="{{ route('whatsapp.flows.index') }}" class="px-6 py-2 border rounded-md text-gray-700 hover:bg-gray-50">
                    Cancel
                </a>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
function flowBuilderApp() {
    return {
        screens: [
            {
                uid: thisUid(),
                id: 'FIRST_ENTRY_SCREEN',
                title: 'Book Appointment',
                terminal: false,
                form_name: 'appointment_form',
                fields: [
                    { uid: thisUid(), type: 'text_input', name: 'full_name', label: 'Full Name', required: true },
                    { uid: thisUid(), type: 'text_input', name: 'phone', label: 'Phone Number', required: true },
                    { uid: thisUid(), type: 'footer', label: 'Submit', action: 'complete', next_screen: '' },
                ]
            }
        ],
        builderMode: 'visual',
        jsonInput: '',
        jsonError: '',
        builderDataJson: '',
        previewJson: '[]',
        activeScreenIndex: 0,

        init() {
            const oldRaw = @json(old('builder_data'));
            if (oldRaw) {
                try {
                    const old = JSON.parse(oldRaw);
                    if (old.mode === 'json') {
                        this.builderMode = 'json';
                        this.jsonInput = JSON.stringify(old.screens ?? old, null, 2);
                    } else if (Array.isArray(old.screens) && old.screens.length) {
                        this.screens = old.screens.map(screen => ({
                            ...screen,
                            uid: screen.uid || thisUid(),
                            fields: (screen.fields || []).map(field => ({ ...field, uid: field.uid || thisUid() })),
                        }));
                    }
                } catch (e) {
                    // Ignore malformed flashed input, fall back to defaults.
                }
            }

            this.generatePreview();
        },

        switchToJsonMode() {
            if (this.builderMode === 'json') return;
            this.jsonInput = JSON.stringify(this.compile(), null, 2);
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
            this.activeScreenIndex = this.screens.length - 1;
        },

        removeScreen(index) {
            if (this.screens.length === 1) {
                alert('At least one screen is required.');
                return;
            }
            this.screens.splice(index, 1);
            this.activeScreenIndex = Math.max(0, Math.min(this.activeScreenIndex, this.screens.length - 1));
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

            if (type === 'text_input') {
                field = { uid: thisUid(), type: 'text_input', name: '', label: '', required: false };
            } else if (type === 'text_area') {
                field = { uid: thisUid(), type: 'text_area', name: '', label: '', required: false };
            } else if (type === 'date_picker') {
                field = { uid: thisUid(), type: 'date_picker', name: '', label: '', required: false };
            } else if (type === 'opt_in') {
                field = { uid: thisUid(), type: 'opt_in', name: '', label: '', required: false };
            } else if (type === 'dropdown') {
                field = { uid: thisUid(), type: 'dropdown', name: '', label: '', required: false, options: [] };
            } else if (type === 'radio_buttons') {
                field = { uid: thisUid(), type: 'radio_buttons', name: '', label: '', required: false, options: [] };
            } else if (type === 'checkbox_group') {
                field = { uid: thisUid(), type: 'checkbox_group', name: '', label: '', required: false, options: [] };
            } else if (type === 'footer') {
                field = { uid: thisUid(), type: 'footer', label: 'Submit', action: 'complete', next_screen: '' };
            } else if (type === 'text_heading') {
                field = { uid: thisUid(), type: 'text_heading', text: '' };
            } else if (type === 'text_subheading') {
                field = { uid: thisUid(), type: 'text_subheading', text: '' };
            } else if (type === 'text_body') {
                field = { uid: thisUid(), type: 'text_body', text: '', markdown: false };
            } else if (type === 'text_caption') {
                field = { uid: thisUid(), type: 'text_caption', text: '', markdown: false };
            } else if (type === 'rich_text') {
                field = { uid: thisUid(), type: 'rich_text', text: '' };
            }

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
            field.options.push({
                uid: thisUid(),
                id: '',
                title: ''
            });
        },

        // --- Live phone preview helpers ---

        previewScreens() {
            if (this.builderMode === 'json') {
                try {
                    const parsed = JSON.parse(this.jsonInput || '[]');
                    const screens = Array.isArray(parsed) ? parsed : (parsed.screens || []);
                    return Array.isArray(screens) ? screens : [];
                } catch (e) {
                    return [];
                }
            }
            return this.screens;
        },

        activeScreen() {
            const list = this.previewScreens();
            if (!list.length) return null;
            const idx = Math.max(0, Math.min(this.activeScreenIndex, list.length - 1));
            return list[idx];
        },

        activeScreenFields() {
            const screen = this.activeScreen();
            return screen ? this.normalizeScreenFields(screen) : [];
        },

        // Accepts either the visual builder's screen shape (screen.fields, snake_case types)
        // or a raw Meta Flow JSON screen (screen.layout.children[0].children, PascalCase types).
        normalizeScreenFields(screen) {
            if (Array.isArray(screen.fields)) return screen.fields;

            const form = (screen.layout && screen.layout.children && screen.layout.children[0]) || null;
            const children = (form && form.children) || [];
            return children.map(c => this.metaComponentToField(c)).filter(Boolean);
        },

        metaComponentToField(c) {
            const type = c.type;
            if (type === 'TextHeading') return { type: 'text_heading', text: c.text };
            if (type === 'TextSubheading') return { type: 'text_subheading', text: c.text };
            if (type === 'TextBody') return { type: 'text_body', text: c.text, markdown: !!c.markdown };
            if (type === 'TextCaption') return { type: 'text_caption', text: c.text, markdown: !!c.markdown };
            if (type === 'RichText') return { type: 'rich_text', text: (c.text || []).join('\n') };
            if (type === 'TextInput') return { type: 'text_input', label: c.label, required: !!c.required };
            if (type === 'TextArea') return { type: 'text_area', label: c.label, required: !!c.required };
            if (type === 'DatePicker') return { type: 'date_picker', label: c.label, required: !!c.required };
            if (type === 'OptIn') return { type: 'opt_in', label: c.label, required: !!c.required };
            if (type === 'Dropdown') return { type: 'dropdown', label: c.label, required: !!c.required, options: c['data-source'] || [] };
            if (type === 'RadioButtonsGroup') return { type: 'radio_buttons', label: c.label, required: !!c.required, options: c['data-source'] || [] };
            if (type === 'CheckboxGroup') return { type: 'checkbox_group', label: c.label, required: !!c.required, options: c['data-source'] || [] };
            if (type === 'Footer') return { type: 'footer', label: c.label, action: (c['on-click-action'] && c['on-click-action'].name) === 'navigate' ? 'navigate' : 'complete' };
            return null;
        },

        escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        },

        formatText(text, markdown) {
            const escaped = this.escapeHtml(text);
            if (!markdown) return escaped;
            return escaped
                .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
                .replace(/(^|\s)_(.+?)_(?=\s|$)/g, '$1<em>$2</em>')
                .replace(/~(.+?)~/g, '<del>$1</del>');
        },

        richTextLines(text) {
            const lines = (text || '').split(/\r\n|\r|\n/).filter(l => l.trim().length);
            if (!lines.length) return [{ class: 'text-[13px] text-gray-300', html: 'Rich text' }];

            return lines.map(line => {
                let trimmed = line.trim();
                let cls = 'text-[13px] text-gray-700';

                if (trimmed.startsWith('## ')) {
                    cls = 'text-[14px] font-semibold text-gray-800';
                    trimmed = trimmed.slice(3);
                } else if (trimmed.startsWith('# ')) {
                    cls = 'text-[15px] font-bold text-gray-900';
                    trimmed = trimmed.slice(2);
                } else if (trimmed.startsWith('- ')) {
                    cls = 'text-[13px] text-gray-700 pl-3 relative before:content-["•"] before:absolute before:left-0';
                    trimmed = trimmed.slice(2);
                }

                return { class: cls, html: this.formatText(trimmed, true) };
            });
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

            const compiled = this.compile();
            this.previewJson = JSON.stringify(compiled, null, 2);
        },

        compile() {
            return this.screens.map(screen => {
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
                                children: screen.fields.map(field => {
                                    if (field.type === 'text_input') {
                                        return {
                                            type: 'TextInput',
                                            name: field.name || 'field_' + Math.random().toString(36).slice(2, 8),
                                            label: field.label || 'Field',
                                            required: !!field.required
                                        };
                                    }

                                    if (field.type === 'text_area') {
                                        return {
                                            type: 'TextArea',
                                            name: field.name || 'textarea_' + Math.random().toString(36).slice(2, 8),
                                            label: field.label || 'Details',
                                            required: !!field.required
                                        };
                                    }

                                    if (field.type === 'date_picker') {
                                        return {
                                            type: 'DatePicker',
                                            name: field.name || 'date_' + Math.random().toString(36).slice(2, 8),
                                            label: field.label || 'Select Date',
                                            required: !!field.required
                                        };
                                    }

                                    if (field.type === 'opt_in') {
                                        return {
                                            type: 'OptIn',
                                            name: field.name || 'optin_' + Math.random().toString(36).slice(2, 8),
                                            label: field.label || 'I agree',
                                            required: !!field.required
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
                                }).filter(Boolean).sort((a, b) => (a.type === 'Footer' ? 1 : 0) - (b.type === 'Footer' ? 1 : 0))
                            }
                        ]
                    }
                };
            });
        },

        prepareSubmit(event) {
            if (this.builderMode === 'json') {
                if (!this.validateJsonInput()) {
                    event.preventDefault();
                    return;
                }
                const parsed = JSON.parse(this.jsonInput);
                const screens = Array.isArray(parsed) ? parsed : parsed.screens;
                this.builderDataJson = JSON.stringify({ mode: 'json', screens });
                return;
            }

            this.builderDataJson = JSON.stringify({
                screens: this.screens
            });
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