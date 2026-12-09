<x-app-layout>
    <x-slot:title>Create Automation</x-slot:title>

    <a href="{{ route('automations.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-4">
        ← Back to Automations
    </a>

    <div x-data="automationBuilder()" x-cloak>
        <!-- Templates Section -->
        <div class="card p-6 mb-6">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                <h3 class="font-semibold text-gray-800"><x-icon name="rocket" class="h-4 w-4 inline" /> Start from a Template</h3>
                <div class="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-0.5" role="group" aria-label="Template category">
                    <template x-for="option in templateFilters" :key="option.key">
                        <button type="button" @click="templateFilter = option.key"
                                :class="templateFilter === option.key ? 'bg-white text-gray-900 shadow-sm ring-1 ring-gray-200' : 'text-gray-500 hover:text-gray-800'"
                                class="rounded-md px-3 py-1 text-xs font-semibold transition-colors"
                                x-text="option.label + ' (' + countTemplates(option.key) + ')'"
                                :aria-pressed="templateFilter === option.key ? 'true' : 'false'"></button>
                    </template>
                </div>
            </div>
            <p class="text-xs text-gray-500 mb-3" x-show="templateFilter === 'whatsapp'">
                Ready-made WhatsApp flows. Pick one, choose an approved template for each <strong>Send WhatsApp</strong> step, review the recipient and save — messages are billed from your wallet per delivered message.
            </p>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                <template x-for="template in filteredTemplates" :key="template.name">
                    <button type="button"
                            @click="loadTemplate(template)"
                            :class="selectedTemplate === template.name ? 'border-blue-500 bg-blue-50 ring-2 ring-blue-200' : 'border-gray-200 hover:border-blue-300 hover:bg-blue-50/30'"
                            class="border-2 rounded-xl p-4 text-left transition-all cursor-pointer">
                        <div class="flex items-center justify-between mb-2 gap-2">
                            <h4 class="font-medium text-gray-800 text-sm" x-text="template.name"></h4>
                            <span x-show="selectedTemplate === template.name" class="text-blue-600 text-xs font-bold flex-shrink-0"><x-icon name="check" class="h-4 w-4 inline" /> Selected</span>
                        </div>
                        <p class="text-xs text-gray-500 mb-2" x-text="template.description"></p>
                        <div class="flex flex-wrap gap-1">
                            <span class="text-xs bg-blue-50 text-blue-600 px-2 py-0.5 rounded-lg" x-text=\"getTriggerLabel(template.trigger_type)\"></span>
                            <span class="text-gray-300 text-xs">→</span>
                            <template x-for="(action, i) in template.actions" :key="action.type + '-' + i">
                                <span class="text-xs px-2 py-0.5 rounded-lg"
                                      :class="template.category === 'whatsapp' ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-50 text-gray-600'"
                                      x-text=\"getActionLabel(action.type)\"></span>
                            </template>
                        </div>
                    </button>
                </template>
            </div>

            <div class="mt-3 text-center">
                <button type="button" @click="clearTemplate()" class="text-xs text-gray-400 hover:text-gray-600">
                    Or start from scratch →
                </button>
            </div>
        </div>

        <!-- Builder Form -->
        <div class="card p-6">
            <h3 class="font-semibold text-gray-800 mb-4"><x-icon name="wrench" class="h-4 w-4 inline" /> Build Automation</h3>

            <form method="POST" action="{{ route('automations.store') }}" @submit="prepareSubmit()">
                @csrf

                <!-- Name -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Automation Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" x-model="form.name" class="input-field"
                           placeholder="e.g., Instant Lead Response" required>
                    @error('name') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <input type="text" name="description" x-model="form.description" class="input-field"
                           placeholder="What does this automation do?">
                </div>

                <!-- ===== TRIGGER ===== -->
                <div class="mb-6 p-5 bg-blue-50 border border-blue-100 rounded-xl">
                    <h4 class="font-semibold text-blue-800 mb-3 flex items-center gap-2">
                        <x-icon name="bolt" class="h-4 w-4 inline" /> When this happens (Trigger)
                    </h4>

                    <select name="trigger_type" x-model="form.trigger_type" class="input-field" required>
                        <option value="">Select a trigger...</option>
                        <template x-for="(trigger, key) in triggerTypes" :key="key">
                            <option :value="key" x-text="trigger.label" :selected="form.trigger_type === key"></option>
                        </template>
                    </select>

                    <!-- Trigger description -->
                    <p class="text-xs text-blue-600 mt-1.5" x-show="form.trigger_type" x-text="triggerTypes[form.trigger_type]?.description || ''"></p>

                    <!-- No-contact hours setting -->
                    <div x-show="form.trigger_type === 'no_contact_x_hours'" x-transition class="mt-3 p-3 bg-white rounded-lg border border-blue-200">
                        <label class="text-xs text-blue-700 font-medium block mb-1">Hours without contact:</label>
                        <input type="number" x-model="form.noContactHours" class="input-field text-sm py-1.5 w-32" min="1" max="168">
                        <p class="text-xs text-gray-400 mt-1">Alert will fire when lead has not been contacted for this many hours</p>
                    </div>

                    <!-- Stage change specific trigger -->
                    <div x-show="form.trigger_type === 'lead_stage_changed'" x-transition class="mt-3 p-3 bg-white rounded-lg border border-blue-200">
                        <label class="text-xs text-blue-700 font-medium block mb-1">When moved to stage (optional):</label>
                        <select x-model="form.triggerStageId" class="input-field text-sm py-1.5">
                            <option value="">Any stage</option>
                            @foreach($stages as $stage)
                                <option value="{{ $stage->id }}">{{ $stage->name }}{{ $stage->is_won ? ' (Won)' : '' }}{{ $stage->is_lost ? ' (Lost)' : '' }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Meeting reminder: when + time of day -->
                    <div x-show="form.trigger_type === 'meeting_reminder'" x-transition class="mt-3 p-3 bg-white rounded-lg border border-blue-200 space-y-3">
                        <div>
                            <label class="text-xs text-blue-700 font-medium block mb-1">When to send:</label>
                            <select x-model="form.reminderOffset" class="input-field text-sm py-1.5">
                                <option value="before"> The day before the meeting</option>
                                <option value="same_day"> On the day of the meeting</option>
                                <option value="after"> The day after the meeting</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-xs text-blue-700 font-medium block mb-1">At what time:</label>
                            <input type="time" x-model="form.reminderTime" class="input-field text-sm py-1.5 w-40">
                        </div>
                        <p class="text-xs text-gray-400">
                            Fires once per meeting that hasn't had a reminder yet. Add a <strong>Send WhatsApp</strong> action below —
                            its "Send to" field decides who gets it: the client, the lead's assigned staff, a specific person, or a broadcast to a whole role.
                            <code>@{{name}}</code>, <code>@{{meeting_time}}</code> and <code>@{{meeting_notes}}</code> are available as placeholders.
                            Checked every 15 minutes, so it may fire up to 15 min after this time.
                        </p>
                    </div>
                </div>

                <!-- ===== CONDITIONS ===== -->
                <div class="mb-6 p-5 bg-gray-50 border border-gray-100 rounded-xl">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="font-semibold text-gray-700 flex items-center gap-2">
                            <x-icon name="search" class="h-4 w-4 inline" /> Only if (Conditions)
                            <span class="text-xs text-gray-400 font-normal">optional</span>
                        </h4>
                        <button type="button" @click="addCondition()"
                                class="text-xs text-blue-600 hover:text-blue-800 font-medium px-2 py-1 bg-blue-50 rounded-lg">
                            + Add Condition
                        </button>
                    </div>

                    <div class="space-y-2">
                        <template x-for="(condition, index) in form.conditions" :key="index">
                            <div class="flex items-center gap-2 bg-white rounded-lg p-3 border border-gray-200">
                                <span class="text-xs text-gray-400 w-6" x-text="index === 0 ? 'If' : 'And'"></span>
                                <select x-model="condition.field" class="input-field text-sm py-1.5 flex-1">
                                    <option value="">Select field...</option>
                                    <option value="source">Source</option>
                                    <option value="priority">Priority</option>
                                    <option value="city">City</option>
                                    <option value="campaign">Campaign Name</option>
                                    <option value="page">Facebook Page</option>
                                    <option value="stage_id">Current Stage</option>
                                    <option value="assigned_to">Assigned To</option>
                                </select>
                                <select x-model="condition.operator" class="input-field text-sm py-1.5 w-32">
                                    <option value="equals">equals</option>
                                    <option value="not_equals">not equals</option>
                                    <option value="contains">contains</option>
                                    <option value="not_empty">not empty</option>
                                    <option value="is_empty">is empty</option>
                                </select>
<template x-if="condition.field === 'page'">
                                    <select x-model="condition.value" class="input-field text-sm py-1.5 flex-1">
                                        <option value="">Select page...</option>
                                        @foreach($metaPages as $pg)
                                            <option value="{{ $pg['id'] }}">{{ $pg['name'] }}</option>
                                        @endforeach
                                    </select>
                                </template>
                                <input type="text" x-model="condition.value"
                                       x-show="condition.field !== 'page' && !['not_empty', 'is_empty'].includes(condition.operator)"
                                       class="input-field text-sm py-1.5 flex-1" placeholder="Value">
                                <button type="button" @click="form.conditions.splice(index, 1)"
                                        class="text-red-400 hover:text-red-600 p-1"><x-icon name="x" class="h-4 w-4" /></button>
                            </div>
                        </template>

                        <div x-show="form.conditions.length === 0" class="text-center py-3">
                            <p class="text-sm text-gray-400">No conditions — automation runs for all leads matching the trigger</p>
                        </div>
                    </div>
                </div>

                <!-- ===== ACTIONS ===== -->
                <div class="mb-6 p-5 bg-green-50 border border-green-100 rounded-xl">
                    <h4 class="font-semibold text-green-800 mb-3 flex items-center gap-2">
                        <x-icon name="check-circle" class="h-4 w-4 inline" /> Then do this (Actions)
                        <span class="text-xs text-green-600 font-normal" x-show="form.actions.length > 0" x-text="form.actions.length + ' action(s)'"></span>
                    </h4>

                    <!-- Actions List -->
                    <div class="space-y-3 mb-4">
                        <template x-for="(action, index) in form.actions" :key="index">
                            <div class="bg-white rounded-xl p-4 border border-green-200 shadow-sm">
                                <!-- Action Header -->
                                <div class="flex items-center justify-between mb-3">
                                    <div class="flex items-center gap-2">
                                        <span class="w-7 h-7 bg-green-100 text-green-700 rounded-full flex items-center justify-center text-xs font-bold" x-text="index + 1"></span>
                                        <select x-model="action.type" @change="onActionTypeChange(action)"
                                                class="input-field text-sm py-1.5 font-medium">
                                            <option value="">Select action...</option>
                                            <template x-for="(aInfo, aKey) in actionTypes" :key="aKey">
                                                <option :value="aKey" x-text="aInfo.label" :selected="action.type === aKey"></option>
                                            </template>
                                        </select>
                                    </div>
                                    <button type="button" @click="form.actions.splice(index, 1)"
                                            class="text-red-400 hover:text-red-600 text-xs px-2 py-1 rounded hover:bg-red-50">
                                        <x-icon name="trash" class="h-4 w-4 inline" /> Remove
                                    </button>
                                </div>

                                <!-- Action Description -->
                                <p class="text-xs text-gray-400 mb-3" x-show="action.type" x-text="actionTypes[action.type]?.description || ''"></p>

                                <!-- ── WhatsApp (billed template, via platform Whatify account) ── -->
                                <div x-show="action.type === 'send_whatsapp'" class="space-y-2">
                                    <div class="flex items-center justify-between p-2 bg-amber-50 border border-amber-100 rounded-lg text-xs">
                                        <span class="text-amber-700"><x-icon name="wallet" class="h-4 w-4 inline" /> Wallet balance: <strong>₹<span x-text="walletBalance.toFixed(2)"></span></strong></span>
                                        <span class="text-amber-700">Cost: <strong>₹<span x-text="whatsappPricePerMessage.toFixed(2)"></span></strong> / delivered message</span>
                                    </div>
                                    <p x-show="!whatsappAutomationActive" class="text-xs text-red-500"><x-icon name="alert-triangle" class="h-4 w-4 inline" /> WhatsApp automation billing is currently disabled by the platform admin.</p>

                                    <!-- Recipient -->
                                    <div>
                                        <label class="text-xs text-gray-500 font-medium block mb-1">Send to</label>
                                        <select x-model="action.recipient_type" class="input-field text-sm py-1.5">
                                            <option value="lead"> The lead</option>
                                            <option value="team"> A team member</option>
                                        </select>
                                    </div>

                                    <div x-show="action.recipient_type === 'team'" x-transition>
                                        <label class="text-xs text-gray-500 font-medium block mb-1">Which team member</label>
                                        <select x-model="action.recipient_user_id" class="input-field text-sm py-1.5">
                                            <option value="">Select...</option>
                                            <option value="assigned"> Whoever the lead is assigned to</option>
                                            @foreach($teamMembers as $member)
                                                <option value="{{ $member->id }}">{{ $member->name }} ({{ ucfirst($member->role) }})</option>
                                            @endforeach
                                            <option value="role:agent"> Broadcast — all agents</option>
                                            <option value="role:manager"> Broadcast — all managers</option>
                                            <option value="role:admin_manager"> Broadcast — all admins & managers</option>
                                            <option value="role:all"> Broadcast — everyone on the team</option>
                                        </select>
                                        <p class="text-xs text-gray-400 mt-1">"Whoever the lead is assigned to" is resolved at send time — use it for reminders when you don't know in advance who'll own the lead. A "Broadcast" option sends (and bills) one message to every active, matching team member.</p>
                                    </div>

                                    <label class="text-xs text-gray-500 font-medium block mb-1">Template</label>
                                    <select x-model="action.template_name" class="input-field text-sm py-1.5">
                                        <option value="">Select an approved template...</option>
                                        <template x-for="t in whatsappPlatformTemplates" :key="t.name">
                                            <option :value="t.name" x-text="t.label + (t.category ? ' (' + t.category + ')' : '')"></option>
                                        </template>
                                    </select>
                                    <p x-show="whatsappPlatformTemplates.length === 0" class="text-xs text-orange-500 mt-1">
                                        No templates are available yet — ask your platform admin to enable one.
                                    </p>
                                    <template x-if="action.template_name && getPlatformTemplate(action)?.body">
                                        <div class="mt-1.5 p-2 bg-gray-50 rounded-lg text-xs text-gray-600">
                                            <p x-text="getPlatformTemplate(action)?.body"></p>
                                        </div>
                                    </template>

                                    <!-- Body variables -->
                                    <div x-show="action.template_name">
                                        <label class="text-xs text-gray-500 font-medium block mb-1">Template Variables</label>

                                        <template x-if="getPlatformTemplate(action)?.body && platformVarCount(action) === 0">
                                            <p class="text-xs text-gray-400">This template has no variables to fill.</p>
                                        </template>

                                        <template x-if="platformVarCount(action) > 0">
                                            <div class="space-y-1.5">
                                                <template x-for="i in platformVarCount(action)" :key="i">
                                                    <div class="flex items-center gap-2">
                                                        <span class="text-xs text-gray-400 w-8 flex-shrink-0 font-mono" x-text="'@{{' + i + '}}'"></span>
                                                        <select class="input-field text-sm py-1.5 flex-1"
                                                                :value="isPlatformCustomVar(action, i - 1) ? '__custom__' : ((action.body_params || [])[i - 1] || '')"
                                                                @change="onPlatformVarSelect(action, i - 1, $event.target.value)">
                                                            <option value="">Select what fills this...</option>
                                                            <template x-for="p in leadPlaceholders" :key="p.key">
                                                                <option :value="'@{{' + p.key + '}}'" x-text="p.label"></option>
                                                            </template>
                                                            <option value="__custom__"> Type custom text...</option>
                                                        </select>
                                                    </div>
                                                </template>
                                                <template x-for="i in platformVarCount(action)" :key="'custom-' + i">
                                                    <input type="text" x-show="isPlatformCustomVar(action, i - 1)"
                                                           :value="(action.body_params || [])[i - 1] || ''"
                                                           @input="setPlatformBodyParam(action, i - 1, $event.target.value)"
                                                           class="input-field text-sm py-1.5 ml-10" :placeholder="'Custom value for @{{' + i + '}}'">
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <!-- ── Whatify Template ── -->
                                <div x-show="action.type === 'send_whatify_template'" class="space-y-2">
                                    <div>
                                        <label class="text-xs text-gray-500 font-medium block mb-1">Template</label>
                                        <select x-model="action.template_name" class="input-field text-sm py-1.5">
                                            <option value="">Select an approved template...</option>
                                            <template x-for="t in whatifyTemplates" :key="t.name">
                                                <option :value="t.name" x-text="t.name + ' (' + t.category + ')'"></option>
                                            </template>
                                        </select>
                                        <p x-show="whatifyTemplates.length === 0" class="text-xs text-orange-500 mt-1">
                                            No approved templates found.
                                            <a href="{{ route('whatify.index') }}" target="_blank" class="underline">Connect Whatify & create a template →</a>
                                        </p>
                                        <template x-if="action.template_name && getWhatifyTemplate(action)?.body">
                                            <div class="mt-1.5 p-2 bg-gray-50 rounded-lg text-xs text-gray-600">
                                                <p x-text="getWhatifyTemplate(action)?.body"></p>
                                            </div>
                                        </template>
                                    </div>

                                    <!-- Body variables: one dropdown per numbered placeholder in the template, in order -->
                                    <div x-show="action.template_name">
                                        <label class="text-xs text-gray-500 font-medium block mb-1">Body Variables</label>

                                        <template x-if="getWhatifyTemplate(action)?.body && whatifyVarCount(action) === 0">
                                            <p class="text-xs text-gray-400">This template has no variables to fill.</p>
                                        </template>

                                        <template x-if="whatifyVarCount(action) > 0">
                                            <div class="space-y-1.5">
                                                <template x-for="i in whatifyVarCount(action)" :key="i">
                                                    <div class="flex items-center gap-2">
                                                        <span class="text-xs text-gray-400 w-8 flex-shrink-0 font-mono" x-text="'@{{' + i + '}}'"></span>
                                                        <select class="input-field text-sm py-1.5 flex-1"
                                                                :value="isCustomVar(action, i - 1) ? '__custom__' : ((action.body_params || [])[i - 1] || '')"
                                                                @change="onWhatifyVarSelect(action, i - 1, $event.target.value)">
                                                            <option value="">Select what fills this...</option>
                                                            <template x-for="p in leadPlaceholders" :key="p.key">
                                                                <option :value="'@{{' + p.key + '}}'" x-text="p.label"></option>
                                                            </template>
                                                            <option value="__custom__"> Type custom text...</option>
                                                        </select>
                                                    </div>
                                                </template>
                                                <template x-for="i in whatifyVarCount(action)" :key="'custom-' + i">
                                                    <input type="text" x-show="isCustomVar(action, i - 1)"
                                                           :value="(action.body_params || [])[i - 1] || ''"
                                                           @input="setWhatifyBodyParam(action, i - 1, $event.target.value)"
                                                           class="input-field text-sm py-1.5 ml-10" :placeholder="'Custom value for @{{' + i + '}}'">
                                                </template>
                                            </div>
                                        </template>

                                        <!-- Fallback when the template's variable count isn't known -->
                                        <template x-if="action.template_name && !getWhatifyTemplate(action)?.body">
                                            <div>
                                                <input type="text" :value="(action.body_params || []).join(', ')"
                                                       @input="action.body_params = $event.target.value.split(',').map(s => s.trim()).filter(s => s.length)"
                                                       class="input-field text-sm py-1.5" placeholder="@{{name}}, @{{deal_value}}">
                                                <p class="text-xs text-gray-400 mt-1">Couldn't detect this template's variables — enter values in order, comma-separated.</p>
                                                <div class="mt-1.5 flex flex-wrap gap-1">
                                                    <span class="text-[10px] text-gray-400">Insert:</span>
                                                    <template x-for="p in leadPlaceholders" :key="p.key">
                                                        <button type="button" @click="action.body_params = [...(action.body_params || []), '@{{' + p.key + '}}']"
                                                                class="text-[10px] bg-blue-50 text-blue-600 px-1.5 py-0.5 rounded cursor-pointer hover:bg-blue-100"
                                                                x-text="p.label"></button>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <!-- ── AiSensy Campaign ── -->
                                <div x-show="action.type === 'send_aisensy_campaign'" class="space-y-2">
                                    <div>
                                        <label class="text-xs text-gray-500 font-medium block mb-1">API Campaign</label>
                                        <select x-model="action.campaign_name" class="input-field text-sm py-1.5" x-show="aisensyCampaigns.length > 0">
                                            <option value="">Select an API campaign...</option>
                                            <template x-for="c in aisensyCampaigns" :key="c.name">
                                                <option :value="c.name" x-text="c.status ? c.name + ' (' + c.status + ')' : c.name"></option>
                                            </template>
                                            <template x-if="action.campaign_name && !aisensyCampaignNames.includes(action.campaign_name)">
                                                <option :value="action.campaign_name" x-text="action.campaign_name + ' (not in configured list)'"></option>
                                            </template>
                                        </select>
                                        <p x-show="aisensyCampaigns.length === 0" class="text-xs text-orange-500 mt-1">
                                            No campaigns configured.
                                            <a href="{{ route('aisensy.index') }}" target="_blank" class="underline">Connect AiSensy & add campaigns →</a>
                                        </p>
                                    </div>

                                    <!-- Template format preview -->
                                    <template x-if="action.campaign_name && getAisensyCampaign(action)?.template?.body">
                                        <div class="bg-gray-50 border border-gray-100 rounded-lg p-2.5 text-xs space-y-1.5">
                                            <div class="flex items-center gap-1.5 text-gray-400">
                                                <span x-show="aisensyMediaType(action)" class="px-1.5 py-0.5 bg-gray-200 rounded text-[10px]" x-text="aisensyMediaType(action)"></span>
                                                <span x-text="getAisensyCampaign(action).template.name || 'Template'"></span>
                                                <span x-show="getAisensyCampaign(action).template.language" x-text="'· ' + getAisensyCampaign(action).template.language"></span>
                                            </div>
                                            <p class="text-gray-700 whitespace-pre-line" x-text="getAisensyCampaign(action).template.body"></p>
                                            <p x-show="getAisensyCampaign(action).template.footer" class="text-gray-400" x-text="getAisensyCampaign(action).template.footer"></p>
                                            <p x-show="getAisensyCampaign(action).template.sample" class="text-gray-400 border-t border-gray-200 pt-1.5">
                                                <span class="text-[10px] uppercase tracking-wide">Example:</span>
                                                <span class="whitespace-pre-line" x-text="getAisensyCampaign(action).template.sample"></span>
                                            </p>
                                            <div x-show="(getAisensyCampaign(action).template.buttons || []).length" class="flex flex-wrap gap-1 pt-0.5">
                                                <template x-for="b in getAisensyCampaign(action).template.buttons" :key="b">
                                                    <span class="px-1.5 py-0.5 bg-white border border-gray-200 rounded text-[10px] text-gray-500" x-text="b"></span>
                                                </template>
                                            </div>
                                        </div>
                                    </template>

                                    <!-- Media header (IMAGE / VIDEO / DOCUMENT templates) -->
                                    <template x-if="aisensyMediaType(action)">
                                        <div>
                                            <label class="text-xs text-gray-500 font-medium block mb-1">
                                                <span x-text="aisensyMediaType(action)"></span> URL <span class="text-gray-400">(header media)</span>
                                            </label>
                                            <input type="url" x-model="action.media_url" class="input-field text-sm py-1.5" placeholder="https://example.com/file.jpg">
                                            <input type="text" x-model="action.media_filename" class="input-field text-sm py-1.5 mt-1" placeholder="File name (optional)">
                                        </div>
                                    </template>

                                    <!-- Template variables: one picker per numbered placeholder the template expects -->
                                    <div x-show="action.campaign_name">
                                        <label class="text-xs text-gray-500 font-medium block mb-1">Template Variables</label>

                                        <template x-if="getAisensyCampaign(action)?.template?.body && aisensyVarCount(action) === 0">
                                            <p class="text-xs text-gray-400">This template has no variables to fill.</p>
                                        </template>

                                        <template x-if="aisensyVarCount(action) > 0">
                                            <div class="space-y-1.5">
                                                <template x-for="i in aisensyVarCount(action)" :key="i">
                                                    <div class="flex items-center gap-2">
                                                        <span class="text-xs text-gray-400 w-8 flex-shrink-0 font-mono" x-text="'@{{' + i + '}}'"></span>
                                                        <select class="input-field text-sm py-1.5 flex-1"
                                                                :value="isAisensyCustomVar(action, i - 1) ? '__custom__' : ((action.template_params || [])[i - 1] || '')"
                                                                @change="onAisensyVarSelect(action, i - 1, $event.target.value)">
                                                            <option value="">Select what fills this...</option>
                                                            <template x-for="p in leadPlaceholders" :key="p.key">
                                                                <option :value="'@{{' + p.key + '}}'" x-text="p.label"></option>
                                                            </template>
                                                            <option value="__custom__"> Type custom text...</option>
                                                        </select>
                                                    </div>
                                                </template>
                                                <template x-for="i in aisensyVarCount(action)" :key="'custom-' + i">
                                                    <input type="text" x-show="isAisensyCustomVar(action, i - 1)"
                                                           :value="(action.template_params || [])[i - 1] || ''"
                                                           @input="setAisensyParam(action, i - 1, $event.target.value)"
                                                           class="input-field text-sm py-1.5 ml-10" :placeholder="'Custom value for @{{' + i + '}}'">
                                                </template>
                                            </div>
                                        </template>

                                        <!-- Fallback when the param count isn't known -->
                                        <template x-if="action.campaign_name && !getAisensyCampaign(action)?.template?.body">
                                            <div>
                                                <input type="text" :value="(action.template_params || []).join(', ')"
                                                       @input="action.template_params = $event.target.value.split(',').map(s => s.trim()).filter(s => s.length)"
                                                       class="input-field text-sm py-1.5" placeholder="@{{name}}, @{{deal_value}}">
                                                <p class="text-xs text-gray-400 mt-1">Refresh campaigns on the AiSensy page to detect this template's variables. For now, enter values in order, comma-separated.</p>
                                                <div class="mt-1.5 flex flex-wrap gap-1">
                                                    <span class="text-[10px] text-gray-400">Insert:</span>
                                                    <template x-for="p in leadPlaceholders" :key="p.key">
                                                        <button type="button" @click="action.template_params = [...(action.template_params || []), '@{{' + p.key + '}}']"
                                                                class="text-[10px] bg-blue-50 text-blue-600 px-1.5 py-0.5 rounded cursor-pointer hover:bg-blue-100"
                                                                x-text="p.label"></button>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <!-- ── Email ── -->
                                <div x-show="action.type === 'send_email'" class="space-y-2">
                                    <div>
                                        <label class="text-xs text-gray-500 font-medium">Subject</label>
                                        <input type="text" x-model="action.subject" class="input-field text-sm py-1.5"
                                               placeholder="Thank you for your enquiry, @{{name}}">
                                    </div>
                                    <div>
                                        <label class="text-xs text-gray-500 font-medium">Body</label>
                                        <textarea x-model="action.body" class="input-field text-sm" rows="4"
                                                  placeholder="Hi @{{name}},&#10;&#10;Thank you for reaching out..."></textarea>
                                    </div>
                                </div>

                                <!-- ── Add Note ── -->
                                <div x-show="action.type === 'add_note'">
                                    <label class="text-xs text-gray-500 font-medium">Note Text</label>
                                    <input type="text" x-model="action.note" class="input-field text-sm py-1.5"
                                           placeholder="e.g., Lead auto-processed by automation">
                                </div>

                                <!-- ── Change Stage ── -->
                                <div x-show="action.type === 'change_stage'">
                                    <label class="text-xs text-gray-500 font-medium">Move to Stage</label>
                                    <select x-model="action.stage_id" class="input-field text-sm py-1.5">
                                        <option value="">Select stage...</option>
                                        @foreach($stages as $stage)
                                            <option value="{{ $stage->id }}">{{ $stage->name }}{{ $stage->is_won ? ' (Won)' : '' }}{{ $stage->is_lost ? ' (Lost)' : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- ── Change Priority ── -->
                                <div x-show="action.type === 'change_priority'">
                                    <label class="text-xs text-gray-500 font-medium">Set Priority To</label>
                                    <select x-model="action.priority" class="input-field text-sm py-1.5">
                                        <option value="hot"> Hot</option>
                                        <option value="warm"> Warm</option>
                                        <option value="cold"> Cold</option>
                                        <option value="normal"> Normal</option>
                                    </select>
                                </div>

                                <!-- ── Assign Lead ── -->
                                <div x-show="action.type === 'assign_lead'" class="space-y-2">
                                    <div>
                                        <label class="text-xs text-gray-500 font-medium">Assignment Type</label>
                                        <select x-model="action.assign_type" class="input-field text-sm py-1.5">
                                            <option value="round_robin"> Round Robin (rotate one by one across agents)</option>
                                            <option value="specific"> Specific Person</option>
                                        </select>
                                    </div>
                                    <div x-show="action.assign_type === 'specific'" x-transition>
                                        <label class="text-xs text-gray-500 font-medium">Assign To</label>
                                        <select x-model="action.user_id" class="input-field text-sm py-1.5">
                                            <option value="">Select team member...</option>
                                            @foreach($teamMembers as $member)
                                                <option value="{{ $member->id }}">{{ $member->name }} ({{ ucfirst($member->role) }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <p class="text-xs text-gray-400" x-show="action.assign_type === 'round_robin'">
                                        Each new lead goes to the next active agent in turn (agent 1, 2, 3, then back to 1)
                                    </p>
                                    <div x-show="action.assign_type === 'round_robin'" x-init="action.agent_ids = action.agent_ids || []" class="mt-2">
                                        <label class="text-xs text-gray-500 font-medium">Limit to these agents <span class="text-gray-400">(optional — leave empty for all active agents)</span></label>
                                        <div class="flex flex-wrap gap-2 mt-1">
                                            @foreach($teamMembers->where('role', 'agent') as $member)
                                                <label class="inline-flex items-center gap-1.5 text-xs bg-white border border-gray-200 rounded-lg px-2 py-1">
                                                    <input type="checkbox" value="{{ $member->id }}" x-model="action.agent_ids">
                                                    {{ $member->name }}
                                                </label>
                                            @endforeach
                                        </div>
                                        <p class="text-xs text-gray-400 mt-1">If none of the selected agents is active, the lead stays unassigned.</p>
                                    </div>
                                </div>

                                <!-- ── Add Tag ── -->
                                <div x-show="action.type === 'add_tag'">
                                    <label class="text-xs text-gray-500 font-medium">Tag Name</label>
                                    <input type="text" x-model="action.tag" class="input-field text-sm py-1.5"
                                           placeholder="e.g., hot-lead, meta-ad, interested">
                                </div>

                                <!-- ── Create Follow-up ── -->
                                <div x-show="action.type === 'create_follow_up'" class="space-y-2">
                                    <div class="grid grid-cols-2 gap-3">
                                        <div>
                                            <label class="text-xs text-gray-500 font-medium">Follow-up Type</label>
                                            <select x-model="action.follow_up_type" class="input-field text-sm py-1.5">
                                                <option value="call"> Call</option>
                                                <option value="whatsapp"> WhatsApp</option>
                                                <option value="email"> Email</option>
                                                <option value="meeting"> Meeting</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="text-xs text-gray-500 font-medium">Schedule After (hours)</label>
                                            <input type="number" x-model="action.delay_hours" class="input-field text-sm py-1.5"
                                                   min="1" max="720" placeholder="24">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="text-xs text-gray-500 font-medium">Follow-up Notes</label>
                                        <input type="text" x-model="action.notes" class="input-field text-sm py-1.5"
                                               placeholder="Call back to discuss requirements">
                                    </div>
                                </div>

                                <!-- ── Send Notification ── -->
                                <div x-show="action.type === 'send_notification'" class="space-y-2">
                                    <div>
                                        <label class="text-xs text-gray-500 font-medium">Notification Message</label>
                                        <input type="text" x-model="action.message" class="input-field text-sm py-1.5"
                                               placeholder="<x-icon name="bell" class="h-4 w-4 inline" /> New lead: @{{name}} from @{{source}}">
                                    </div>
                                    <div>
                                        <label class="text-xs text-gray-500 font-medium">Notify Who</label>
                                        <select x-model="action.notify_role" class="input-field text-sm py-1.5">
                                            <option value="admin"> Admins only</option>
                                            <option value="manager"> Managers & Admins</option>
                                            <option value="assigned"> Assigned agent only</option>
                                            <option value="all"> Everyone</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- ── Webhook ── -->
                                <div x-show="action.type === 'webhook'">
                                    <label class="text-xs text-gray-500 font-medium">Webhook URL</label>
                                    <input type="url" x-model="action.url" class="input-field text-sm py-1.5"
                                           placeholder="https://your-app.com/api/webhook">
                                    <p class="text-xs text-gray-400 mt-1">Lead data will be POSTed as JSON. Includes: name, phone, email, source, stage, deal_value, tags.</p>
                                </div>
                            </div>
                        </template>

                        <!-- Empty state -->
                        <div x-show="form.actions.length === 0" class="text-center py-6 bg-white rounded-xl border-2 border-dashed border-green-200">
                            <p class="text-green-600 font-medium mb-1">No actions added yet</p>
                            <p class="text-xs text-gray-400">Click a button below to add an action</p>
                        </div>
                    </div>

                    <!-- Add Action Buttons -->
                    <div class="flex flex-wrap gap-2">
                        <template x-for="(aInfo, aKey) in actionTypes" :key="aKey">
                            <button type="button" @click="addAction(aKey)"
                                    class="text-xs px-3 py-2 bg-white border border-green-200 text-green-700 rounded-lg hover:bg-green-50 transition-colors flex items-center gap-1"
                                    x-text="aInfo.label">
                            </button>
                        </template>
                    </div>
                </div>

                <!-- Hidden JSON fields -->
                <input type="hidden" name="actions" :value="JSON.stringify(serializeActions())">
                <input type="hidden" name="trigger_conditions" :value="JSON.stringify(buildConditions())">

                <!-- Summary Preview -->
                <div x-show="form.trigger_type && form.actions.length > 0"
                     class="mb-6 p-4 bg-gray-50 border border-gray-200 rounded-xl">
                    <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2"><x-icon name="file-text" class="h-4 w-4 inline" /> Automation Summary</h4>
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <span class="font-medium text-gray-700">When</span>
                        <span class="bg-blue-100 text-blue-700 px-2 py-0.5 rounded-lg text-xs font-medium"
                              x-text=\"getTriggerLabel(form.trigger_type)\"></span>
                        <span class="text-gray-400">→</span>
                        <template x-for="(action, i) in form.actions" :key="i">
                            <span>
                                <span class="bg-green-100 text-green-700 px-2 py-0.5 rounded-lg text-xs font-medium"
                                      x-text=\"getActionLabel(action.type)\"></span>
                                <span x-show="i < form.actions.length - 1" class="text-gray-300 mx-1">+</span>
                            </span>
                        </template>
                    </div>
                </div>

                <!-- Submit -->
                <div class="flex items-center gap-3">
                    <button type="submit" class="btn-primary flex items-center gap-2"
                            :disabled="!form.trigger_type || form.actions.length === 0"
                            :class="{ 'opacity-50 cursor-not-allowed': !form.trigger_type || form.actions.length === 0 }">
                        <x-icon name="workflow" class="h-4 w-4 inline" /> Create Automation
                    </button>
                    <a href="{{ route('automations.index') }}" class="btn-secondary">Cancel</a>

                    <p x-show="!form.trigger_type || form.actions.length === 0" class="text-xs text-red-500 ml-2">
                        Select a trigger and add at least one action
                    </p>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        function automationBuilder() {
            return {
                selectedTemplate: null,
                templateFilter: 'all',
                templateFilters: [
                    { key: 'all', label: 'All' },
                    { key: 'whatsapp', label: 'WhatsApp' },
                    { key: 'general', label: 'General' },
                ],
                get filteredTemplates() {
                    if (this.templateFilter === 'all') return this.templates;
                    return this.templates.filter(t => (t.category || 'general') === this.templateFilter);
                },
                countTemplates(key) {
                    if (key === 'all') return this.templates.length;
                    return this.templates.filter(t => (t.category || 'general') === key).length;
                },

                // Trigger types
                triggerTypes: {
                    lead_created: { label: 'New Lead Created', description: 'Fires when any new lead is added (manual, form, popup, Meta, API)', icon: '' },
                    lead_stage_changed: { label: 'Lead Stage Changed', description: 'Fires when a lead moves to a different pipeline stage', icon: '' },
                    lead_assigned: { label: 'Lead Assigned', description: 'Fires when a lead is assigned to a team member', icon: '' },
                    meta_lead_received: { label: 'Meta Lead Received', description: 'Fires specifically when a lead comes from Facebook/Instagram ads', icon: '' },
                    form_submitted: { label: 'Form Submitted', description: 'Fires when any lead form or popup widget is submitted', icon: '' },
                    no_contact_x_hours: { label: 'No Contact for X Hours', description: 'Fires when a lead has not been contacted within the specified hours', icon: '' },
                    meeting_reminder: { label: 'Meeting Reminder', description: 'Fires once per meeting, before/on/after the day it is scheduled — add a Send WhatsApp action and pick who receives it (client, staff, or a role broadcast)', icon: '' },
                },

                // Action types
                actionTypes: {
                    send_whatsapp: { label: 'Send WhatsApp', description: 'Send a billed WhatsApp template to the lead or a team member', icon: '' },
                    send_whatify_template: { label: 'Send Whatify Template', description: 'Send an approved WhatsApp template via Whatify', icon: '' },
                    send_aisensy_campaign: { label: 'Send AiSensy Campaign', description: 'Send an approved WhatsApp template via an AiSensy API Campaign', icon: '' },
                    send_email: { label: 'Send Email', description: 'Send an automated email to the lead', icon: '' },
                    add_note: { label: 'Add Note', description: 'Add an automated note to the lead timeline', icon: '' },
                    change_stage: { label: 'Change Stage', description: 'Move the lead to a different pipeline stage', icon: '' },
                    change_priority: { label: 'Change Priority', description: 'Update the lead priority (hot/warm/cold)', icon: '' },
                    assign_lead: { label: 'Assign Lead', description: 'Assign the lead to a team member (specific or round-robin)', icon: '' },
                    add_tag: { label: 'Add Tag', description: 'Add a tag/label to the lead', icon: '' },
                    create_follow_up: { label: 'Create Follow-up', description: 'Schedule a follow-up task for the lead', icon: '' },
                    send_notification: { label: 'Notify Team', description: 'Send an in-app notification to team members', icon: '' },
                    webhook: { label: 'Send Webhook', description: 'POST lead data to an external URL (Zapier, etc.)', icon: '' },
                },

                // Approved Whatify templates available to this org
                whatifyTemplates: @js($whatifyTemplates ?? []),

                // Configured AiSensy campaign names for this org
                aisensyCampaigns: @js($aisensyCampaigns ?? []),

                // Super-admin-curated templates for the wallet-billed "Send WhatsApp" mode
                whatsappPlatformTemplates: @js($whatsappPlatformTemplates ?? []),
                whatsappPricePerMessage: @js($whatsappPricePerMessage ?? 0),
                whatsappAutomationActive: @js($whatsappAutomationActive ?? false),
                walletBalance: @js($walletBalance ?? 0),

                // Human-readable lead fields for the Whatify body-variable pickers
                leadPlaceholders: [
                    { key: 'name', label: 'Lead Name' },
                    { key: 'phone', label: 'Phone Number' },
                    { key: 'email', label: 'Email Address' },
                    { key: 'city', label: 'City' },
                    { key: 'source', label: 'Lead Source' },
                    { key: 'stage', label: 'Pipeline Stage' },
                    { key: 'campaign', label: 'Campaign Name' },
                    { key: 'priority', label: 'Priority' },
                    { key: 'deal_value', label: 'Deal Value' },
                    { key: 'assigned_to', label: 'Assigned To' },
                    { key: 'organization', label: 'Organization Name' },
                ],

                // Templates (presets). category: 'general' | 'whatsapp'
                templates: [
                    {
                        name: 'Instant Lead Response',
                        category: 'general',
                        description: 'Notify admin the moment a new lead arrives',
                        trigger_type: 'lead_created',
                        conditions: [],
                        actions: [
                            {
                                type: 'send_notification',
                                message: 'New lead: @{{name}} from @{{source}}',
                                notify_role: 'admin'
                            }
                        ]
                    },
                    {
                        name: 'Round-Robin Assignment',
                        category: 'general',
                        description: 'Auto-assign new leads to agents equally',
                        trigger_type: 'lead_created',
                        conditions: [],
                        actions: [
                            {
                                type: 'assign_lead',
                                assign_type: 'round_robin',
                                user_id: ''
                            },
                            {
                                type: 'send_notification',
                                message: 'Lead @{{name}} has been assigned to you',
                                notify_role: 'assigned'
                            }
                        ]
                    },
                    {
                        name: 'Meta Lead Quick Response',
                        category: 'general',
                        description: 'Schedule a fast call-back for leads from Facebook/Instagram ads',
                        trigger_type: 'meta_lead_received',
                        conditions: [],
                        actions: [
                            {
                                type: 'create_follow_up',
                                follow_up_type: 'call',
                                delay_hours: 1,
                                notes: 'Call back Meta ad lead — respond within 1 hour for best results'
                            },
                            {
                                type: 'add_tag',
                                tag: 'meta-ad-lead'
                            }
                        ]
                    },
                    {
                        name: 'No Contact Reminder',
                        category: 'general',
                        description: 'Alert team when lead not contacted in 2 hours',
                        trigger_type: 'no_contact_x_hours',
                        conditions: [],
                        noContactHours: 2,
                        actions: [
                            {
                                type: 'send_notification',
                                message: 'URGENT: Lead @{{name}} has NOT been contacted for 2+ hours! Respond now to avoid losing them.',
                                notify_role: 'admin'
                            },
                            {
                                type: 'change_priority',
                                priority: 'hot'
                            },
                            {
                                type: 'add_tag',
                                tag: 'needs-urgent-followup'
                            }
                        ]
                    },
                    {
                        name: 'Won Deal Celebration',
                        category: 'general',
                        description: 'Notify the whole team when a deal is won ',
                        trigger_type: 'lead_stage_changed',
                        conditions: [
                            { field: 'new_stage_is_won', operator: 'equals', value: 'true' }
                        ],
                        actions: [
                            {
                                type: 'send_notification',
                                message: 'DEAL WON! @{{name}} — @{{deal_value}} Congratulations team!',
                                notify_role: 'all'
                            },
                            {
                                type: 'add_tag',
                                tag: 'won-customer'
                            }
                        ]
                    },

                    // ── WhatsApp presets ──────────────────────────────────────────
                    {
                        name: 'WhatsApp Welcome to Every New Lead',
                        category: 'whatsapp',
                        description: 'Send an approved WhatsApp template to the lead the moment they are added, with their name filled in',
                        trigger_type: 'lead_created',
                        conditions: [],
                        actions: [
                            {
                                type: 'send_whatsapp',
                                mode: 'whatify_template',
                                recipient_type: 'lead',
                                recipient_user_id: '',
                                template_name: '',
                                body_params: ['@{{name}}']
                            },
                            {
                                type: 'add_tag',
                                tag: 'whatsapp-welcome-sent'
                            }
                        ]
                    },
                    {
                        name: 'Click-to-WhatsApp Lead: Instant Reply',
                        category: 'whatsapp',
                        description: 'For leads that arrived from WhatsApp (ads, wa.me links, QR): acknowledge on WhatsApp and ping the assigned salesperson',
                        trigger_type: 'lead_created',
                        conditions: [
                            { field: 'source', operator: 'equals', value: 'whatsapp' }
                        ],
                        actions: [
                            {
                                type: 'send_whatsapp',
                                mode: 'whatify_template',
                                recipient_type: 'lead',
                                recipient_user_id: '',
                                template_name: '',
                                body_params: ['@{{name}}']
                            },
                            {
                                type: 'send_notification',
                                message: 'New WhatsApp lead @{{name}} (@{{phone}}) — reply within 5 minutes for the best conversion.',
                                notify_role: 'assigned'
                            }
                        ]
                    },
                    {
                        name: 'Meta Ad Lead → WhatsApp + Call-back',
                        category: 'whatsapp',
                        description: 'Facebook/Instagram lead gets a WhatsApp confirmation and a 1-hour call-back task',
                        trigger_type: 'meta_lead_received',
                        conditions: [],
                        actions: [
                            {
                                type: 'send_whatsapp',
                                mode: 'whatify_template',
                                recipient_type: 'lead',
                                recipient_user_id: '',
                                template_name: '',
                                body_params: ['@{{name}}']
                            },
                            {
                                type: 'create_follow_up',
                                follow_up_type: 'call',
                                delay_hours: 1,
                                notes: 'Call back Meta ad lead @{{name}} — respond within 1 hour for best results'
                            },
                            {
                                type: 'add_tag',
                                tag: 'meta-ad-lead'
                            }
                        ]
                    },
                    {
                        name: 'Meeting Reminder on WhatsApp',
                        category: 'whatsapp',
                        description: 'Remind the client on WhatsApp the day before their meeting, with the meeting time filled in',
                        trigger_type: 'meeting_reminder',
                        conditions: [],
                        reminderOffset: 'before',
                        reminderTime: '10:00',
                        actions: [
                            {
                                type: 'send_whatsapp',
                                mode: 'whatify_template',
                                recipient_type: 'lead',
                                recipient_user_id: '',
                                template_name: '',
                                body_params: ['@{{name}}', '@{{meeting_time}}']
                            }
                        ]
                    },
                    {
                        name: 'No-Contact 24h → WhatsApp Nudge',
                        category: 'whatsapp',
                        description: 'If a lead has heard nothing for 24 hours, send a WhatsApp follow-up and schedule a call',
                        trigger_type: 'no_contact_x_hours',
                        conditions: [],
                        noContactHours: 24,
                        actions: [
                            {
                                type: 'send_whatsapp',
                                mode: 'whatify_template',
                                recipient_type: 'lead',
                                recipient_user_id: '',
                                template_name: '',
                                body_params: ['@{{name}}']
                            },
                            {
                                type: 'create_follow_up',
                                follow_up_type: 'call',
                                delay_hours: 2,
                                notes: 'WhatsApp nudge sent after 24h of no contact — call @{{name}} to follow up'
                            },
                            {
                                type: 'add_tag',
                                tag: 'whatsapp-nudge-sent'
                            }
                        ]
                    },
                    {
                        name: 'Stage Change → Update Customer on WhatsApp',
                        category: 'whatsapp',
                        description: 'When a lead reaches the stage you pick, let the customer know on WhatsApp with the new stage name',
                        trigger_type: 'lead_stage_changed',
                        conditions: [],
                        actions: [
                            {
                                type: 'send_whatsapp',
                                mode: 'whatify_template',
                                recipient_type: 'lead',
                                recipient_user_id: '',
                                template_name: '',
                                body_params: ['@{{name}}', '@{{stage}}']
                            },
                            {
                                type: 'add_note',
                                note: 'Customer updated on WhatsApp about stage change → @{{stage}}'
                            }
                        ]
                    },
                    {
                        name: 'Deal Won → WhatsApp Thank You',
                        category: 'whatsapp',
                        description: 'Send a thank-you WhatsApp template to the customer when the deal is marked won',
                        trigger_type: 'lead_stage_changed',
                        conditions: [
                            { field: 'new_stage_is_won', operator: 'equals', value: 'true' }
                        ],
                        actions: [
                            {
                                type: 'send_whatsapp',
                                mode: 'whatify_template',
                                recipient_type: 'lead',
                                recipient_user_id: '',
                                template_name: '',
                                body_params: ['@{{name}}']
                            },
                            {
                                type: 'add_tag',
                                tag: 'won-customer'
                            }
                        ]
                    },
                    {
                        name: 'New Lead → Alert Sales Rep on WhatsApp',
                        category: 'whatsapp',
                        description: 'When a lead is assigned, the assigned salesperson gets the lead details on WhatsApp',
                        trigger_type: 'lead_assigned',
                        conditions: [],
                        actions: [
                            {
                                type: 'send_whatsapp',
                                mode: 'whatify_template',
                                recipient_type: 'team',
                                recipient_user_id: 'assigned',
                                template_name: '',
                                body_params: ['@{{name}}', '@{{phone}}', '@{{source}}']
                            },
                            {
                                type: 'create_follow_up',
                                follow_up_type: 'call',
                                delay_hours: 1,
                                notes: 'First call to @{{name}} (@{{source}})'
                            }
                        ]
                    }
                ],

                // Form data
                form: {
                    name: '',
                    description: '',
                    trigger_type: '',
                    actions: [],
                    conditions: [],
                    noContactHours: 2,
                    triggerStageId: '',
                    reminderOffset: 'same_day',
                    reminderTime: '09:00',
                },

                // Load template into form
                loadTemplate(template) {
                    this.selectedTemplate = template.name;

                    this.form.name = template.name;
                    this.form.description = template.description;
                    this.form.trigger_type = template.trigger_type;
                    this.form.noContactHours = template.noContactHours || 2;
                    this.form.reminderOffset = template.reminderOffset || 'same_day';
                    this.form.reminderTime = template.reminderTime || '09:00';
                    this.form.triggerStageId = template.triggerStageId || '';
                    this.form.conditions = JSON.parse(JSON.stringify(template.conditions || []));

                    // Deep clone actions
                    this.form.actions = JSON.parse(JSON.stringify(template.actions));

                    // Scroll to builder
                    this.$nextTick(() => {
                        document.querySelector('[name="name"]')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    });
                },

                // Clear template selection
                clearTemplate() {
                    this.selectedTemplate = null;
                    this.form.name = '';
                    this.form.description = '';
                    this.form.trigger_type = '';
                    this.form.actions = [];
                    this.form.conditions = [];
                    this.form.noContactHours = 2;
                    this.form.reminderOffset = 'same_day';
                    this.form.reminderTime = '09:00';
                    this.form.triggerStageId = '';
                },

                // Add action with defaults
                addAction(type) {
                    const defaults = {
                        send_whatsapp: { type, mode: 'whatify_template', recipient_type: 'lead', recipient_user_id: '', template_name: '', body_params: [] },
                        send_whatify_template: { type, template_name: '', body_params: [] },
                        send_aisensy_campaign: { type, campaign_name: '', template_params: [] },
                        send_email: { type, subject: '', body: '' },
                        add_note: { type, note: '' },
                        change_stage: { type, stage_id: '' },
                        change_priority: { type, priority: 'warm' },
                        assign_lead: { type, assign_type: 'round_robin', user_id: '', agent_ids: [] },
                        add_tag: { type, tag: '' },
                        create_follow_up: { type, follow_up_type: 'call', delay_hours: 24, notes: '' },
                        send_notification: { type, message: '', notify_role: 'admin' },
                        webhook: { type, url: '' },
                    };

                    this.form.actions.push(defaults[type] || { type });
                },

                // When action type changes, reset its fields
                onActionTypeChange(action) {
                    const type = action.type;
                    const defaults = {
                        send_whatsapp: { mode: 'whatify_template', recipient_type: 'lead', recipient_user_id: '', template_name: '', body_params: [] },
                        send_whatify_template: { template_name: '', body_params: [] },
                        send_aisensy_campaign: { campaign_name: '', template_params: [] },
                        send_email: { subject: '', body: '' },
                        add_note: { note: '' },
                        change_stage: { stage_id: '' },
                        change_priority: { priority: 'warm' },
                        assign_lead: { assign_type: 'round_robin', user_id: '', agent_ids: [] },
                        add_tag: { tag: '' },
                        create_follow_up: { follow_up_type: 'call', delay_hours: 24, notes: '' },
                        send_notification: { message: '', notify_role: 'admin' },
                        webhook: { url: '' },
                    };

                    Object.assign(action, defaults[type] || {});
                },

                // Add condition
                addCondition() {
                    this.form.conditions.push({ field: '', operator: 'equals', value: '' });
                },

                // Build conditions for submission
                buildConditions() {
                    let conditions = this.form.conditions.filter(c => c.field);

                    if (this.form.trigger_type === 'no_contact_x_hours') {
                        return JSON.stringify({ hours: parseInt(this.form.noContactHours) || 2 });
                    }

                    if (this.form.trigger_type === 'meeting_reminder') {
                        return JSON.stringify({
                            offset: this.form.reminderOffset || 'same_day',
                            time: this.form.reminderTime || '09:00',
                        });
                    }

                    if (this.form.trigger_type === 'lead_stage_changed' && this.form.triggerStageId) {
                        conditions.push({
                            field: 'new_stage_id',
                            operator: 'equals',
                            value: this.form.triggerStageId
                        });
                    }

                    return conditions.length > 0 ? JSON.stringify(conditions) : null;
                },

                // Helper functions
                getTriggerIcon(type) { return this.triggerTypes[type]?.icon || ''; },
                getTriggerLabel(type) { return this.triggerTypes[type]?.label || type; },
                getActionIcon(type) { return this.actionTypes[type]?.icon || ''; },
                getActionLabel(type) { return this.actionTypes[type]?.label || type; },
                countPlaceholders(text) {
                    if (!text) return 0;
                    const matches = String(text).match(/\{\{\d+\}\}/g);
                    return matches ? new Set(matches).size : 0;
                },

                // Whatify body-variable helpers
                getWhatifyTemplate(action) {
                    return this.whatifyTemplates.find(t => t.name === action.template_name) || null;
                },
                whatifyVarCount(action) {
                    return this.countPlaceholders(this.getWhatifyTemplate(action)?.body);
                },
                isCustomBodyParam(value) {
                    if (!value) return false;
                    return !this.leadPlaceholders.some(p => '@{{' + p.key + '}}' === value);
                },
                isCustomVar(action, index) {
                    if ((action.body_param_custom || [])[index]) return true;
                    return this.isCustomBodyParam((action.body_params || [])[index]);
                },
                onWhatifyVarSelect(action, index, value) {
                    const flags = [...(action.body_param_custom || [])];
                    while (flags.length <= index) flags.push(false);
                    flags[index] = value === '__custom__';
                    action.body_param_custom = flags;
                    this.setWhatifyBodyParam(action, index, value === '__custom__' ? '' : value);
                },
                serializeActions() {
                    return (this.form.actions || []).map(a => {
                        const { body_param_custom, template_param_custom, ...rest } = a;
                        return rest;
                    });
                },
                setWhatifyBodyParam(action, index, value) {
                    const params = [...(action.body_params || [])];
                    while (params.length <= index) params.push('');
                    params[index] = value;
                    action.body_params = params;
                },

                // Platform (wallet-billed) template helpers for send_whatsapp
                getPlatformTemplate(action) {
                    return this.whatsappPlatformTemplates.find(t => t.name === action.template_name) || null;
                },
                platformVarCount(action) {
                    const tpl = this.getPlatformTemplate(action);
                    if (!tpl) return 0;
                    return this.countPlaceholders(tpl.body) || tpl.variable_count || 0;
                },
                isPlatformCustomVar(action, index) {
                    if ((action.body_param_custom || [])[index]) return true;
                    return this.isCustomBodyParam((action.body_params || [])[index]);
                },
                onPlatformVarSelect(action, index, value) {
                    const flags = [...(action.body_param_custom || [])];
                    while (flags.length <= index) flags.push(false);
                    flags[index] = value === '__custom__';
                    action.body_param_custom = flags;
                    this.setPlatformBodyParam(action, index, value === '__custom__' ? '' : value);
                },
                setPlatformBodyParam(action, index, value) {
                    const params = [...(action.body_params || [])];
                    while (params.length <= index) params.push('');
                    params[index] = value;
                    action.body_params = params;
                },

                // AiSensy campaign / template-variable helpers
                get aisensyCampaignNames() {
                    return this.aisensyCampaigns.map(c => c.name);
                },
                getAisensyCampaign(action) {
                    return this.aisensyCampaigns.find(c => c.name === action.campaign_name) || null;
                },
                aisensyVarCount(action) {
                    const tpl = this.getAisensyCampaign(action)?.template;
                    if (!tpl) return 0;
                    return this.countPlaceholders(tpl.body) || tpl.param_count || 0;
                },
                aisensyMediaType(action) {
                    return this.getAisensyCampaign(action)?.template?.media_type || null;
                },
                isAisensyCustomVar(action, index) {
                    if ((action.template_param_custom || [])[index]) return true;
                    return this.isCustomBodyParam((action.template_params || [])[index]);
                },
                onAisensyVarSelect(action, index, value) {
                    const flags = [...(action.template_param_custom || [])];
                    while (flags.length <= index) flags.push(false);
                    flags[index] = value === '__custom__';
                    action.template_param_custom = flags;
                    this.setAisensyParam(action, index, value === '__custom__' ? '' : value);
                },
                setAisensyParam(action, index, value) {
                    const params = [...(action.template_params || [])];
                    while (params.length <= index) params.push('');
                    params[index] = value;
                    action.template_params = params;
                },

                // Prepare form for submission
                prepareSubmit() {
                    // Ensure hidden fields are up to date
                    return true;
                }
            }
        }
    </script>
    @endpush
</x-app-layout>