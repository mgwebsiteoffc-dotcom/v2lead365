<x-app-layout>
    <x-slot:title>Edit Automation</x-slot:title>

    <a href="{{ route('automations.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-4">
        ← Back to Automations
    </a>

    <div x-data="automationEditor(@js($automation->actions), @js($automation->trigger_conditions), '{{ $automation->trigger_type }}', @js($whatifyTemplates ?? []), @js($aisensyCampaigns ?? []), @js($whatsappPlatformTemplates ?? []), @js($whatsappPricePerMessage ?? 0), @js($whatsappAutomationActive ?? false), @js($walletBalance ?? 0))" x-cloak>
        <div class="card p-6">
            <h3 class="font-semibold text-gray-800 mb-4"><x-icon name="edit" class="h-4 w-4 inline" /> Edit: {{ $automation->name }}</h3>

            <form method="POST" action="{{ route('automations.update', $automation) }}">
                @csrf @method('PUT')

                <!-- Name -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Automation Name</label>
                    <input type="text" name="name" value="{{ $automation->name }}" class="input-field" required>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <input type="text" name="description" value="{{ $automation->description }}" class="input-field">
                </div>

                <!-- Trigger (read-only — can't change trigger type after creation) -->
                <div class="mb-6 p-5 bg-blue-50 border border-blue-100 rounded-xl">
                    <h4 class="font-semibold text-blue-800 mb-2"><x-icon name="bolt" class="h-4 w-4 inline" /> Trigger</h4>
                    <input type="hidden" name="trigger_type" value="{{ $automation->trigger_type }}">
                    <p class="text-sm text-blue-700 font-medium">{{ $automation->trigger_label }}</p>
                    <p class="text-xs text-blue-500 mt-0.5">Trigger type cannot be changed. Create a new automation for different triggers.</p>

                    <!-- No-contact hours -->
                    @if($automation->trigger_type === 'no_contact_x_hours')
                        <div class="mt-3">
                            <label class="text-xs text-blue-700 font-medium">Hours:</label>
                            <input type="number" x-model="noContactHours" class="input-field text-sm py-1.5 w-32" min="1">
                        </div>
                    @endif

                    <!-- Meeting reminder: when + time of day -->
                    @if($automation->trigger_type === 'meeting_reminder')
                        <div class="mt-3 p-3 bg-white rounded-lg border border-blue-200 space-y-3">
                            <div>
                                <label class="text-xs text-blue-700 font-medium block mb-1">When to send:</label>
                                <select x-model="reminderOffset" class="input-field text-sm py-1.5">
                                    <option value="before"> The day before the meeting</option>
                                    <option value="same_day"> On the day of the meeting</option>
                                    <option value="after"> The day after the meeting</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs text-blue-700 font-medium block mb-1">At what time:</label>
                                <input type="time" x-model="reminderTime" class="input-field text-sm py-1.5 w-40">
                            </div>
                            <p class="text-xs text-gray-400">
                                Fires once per meeting that hasn't had a reminder yet. Add a <strong>Send WhatsApp</strong> action below —
                                its "Send to" field decides who gets it: the client, the lead's assigned staff, a specific person, or a broadcast to a whole role.
                                <code>@{{name}}</code>, <code>@{{meeting_time}}</code> and <code>@{{meeting_notes}}</code> are available as placeholders.
                            </p>
                        </div>
                    @endif
                </div>

                <!-- Conditions -->
                <div class="mb-6 p-5 bg-gray-50 border border-gray-100 rounded-xl">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="font-semibold text-gray-700"><x-icon name="search" class="h-4 w-4 inline" /> Conditions</h4>
                        <button type="button" @click="conditions.push({field:'',operator:'equals',value:''})"
                                class="text-xs text-blue-600 hover:text-blue-800 font-medium px-2 py-1 bg-blue-50 rounded-lg">
                            + Add
                        </button>
                    </div>
                    <div class="space-y-2">
                        <template x-for="(c, i) in conditions" :key="i">
                            <div class="flex items-center gap-2 bg-white rounded-lg p-3 border">
                                <select x-model="c.field" class="input-field text-sm py-1.5 flex-1">
                                    <option value="">Select...</option>
                                    <option value="source">Source</option>
                                    <option value="priority">Priority</option>
                                    <option value="city">City</option>
                                    <option value="campaign">Campaign</option>
                                    <option value="page">Facebook Page</option>
                                </select>
                                <select x-model="c.operator" class="input-field text-sm py-1.5 w-28">
                                    <option value="equals">equals</option>
                                    <option value="not_equals">not equals</option>
                                    <option value="contains">contains</option>
                                    <option value="not_empty">not empty</option>
                                </select>
<template x-if="c.field === 'page'">
                                    <select x-model="c.value" class="input-field text-sm py-1.5 flex-1">
                                        <option value="">Select page...</option>
                                        @foreach($metaPages as $pg)
                                            <option value="{{ $pg['id'] }}">{{ $pg['name'] }}</option>
                                        @endforeach
                                    </select>
                                </template>
                                <input type="text" x-model="c.value" x-show="c.field !== 'page' && !['not_empty','is_empty'].includes(c.operator)"
                                       class="input-field text-sm py-1.5 flex-1" placeholder="Value">
                                <button type="button" @click="conditions.splice(i,1)" class="text-red-400 p-1"><x-icon name="x" class="h-4 w-4" /></button>
                            </div>
                        </template>
                        <p x-show="conditions.length===0" class="text-sm text-gray-400 text-center py-2">No conditions</p>
                    </div>
                </div>

                <!-- Actions -->
                <!-- Staff meeting digest isn't lead-based, so it has no actions builder — its
                     WhatsApp/notification settings live in the trigger section above instead. -->
                <div class="mb-6 p-5 bg-green-50 border border-green-100 rounded-xl">
                    <h4 class="font-semibold text-green-800 mb-3"><x-icon name="check-circle" class="h-4 w-4 inline" /> Actions</h4>

                    <div class="space-y-3 mb-4">
                        <template x-for="(action, index) in actions" :key="index">
                            <div class="bg-white rounded-xl p-4 border border-green-200">
                                <div class="flex items-center justify-between mb-2">
                                    <div class="flex items-center gap-2">
                                        <span class="w-6 h-6 bg-green-100 text-green-700 rounded-full flex items-center justify-center text-xs font-bold" x-text="index+1"></span>
                                        <select x-model="action.type" class="input-field text-sm py-1.5">
                                            <option value="">Select...</option>
                                            @foreach([
                                                'send_whatsapp' => '<x-icon name="message-circle" class="h-4 w-4 inline" /> Send WhatsApp',
                                                'send_whatify_template' => '<x-icon name="phone" class="h-4 w-4 inline" /> Send Whatify Template',
                                                'send_aisensy_campaign' => '<x-icon name="circle" class="h-4 w-4 inline" /> Send AiSensy Campaign',
                                                'send_email' => '<x-icon name="mail" class="h-4 w-4 inline" /> Send Email',
                                                'add_note' => '<x-icon name="edit" class="h-4 w-4 inline" /> Add Note',
                                                'change_stage' => '<x-icon name="sync" class="h-4 w-4 inline" /> Change Stage',
                                                'change_priority' => '<x-icon name="target" class="h-4 w-4 inline" /> Change Priority',
                                                'assign_lead' => '<x-icon name="user" class="h-4 w-4 inline" /> Assign Lead',
                                                'add_tag' => '<x-icon name="tag" class="h-4 w-4 inline" /> Add Tag',
                                                'create_follow_up' => '<x-icon name="calendar" class="h-4 w-4 inline" /> Create Follow-up',
                                                'send_notification' => '<x-icon name="bell" class="h-4 w-4 inline" /> Notify Team',
                                                'webhook' => '<x-icon name="plug" class="h-4 w-4 inline" /> Webhook',
                                            ] as $k => $v)
                                                <option value="{{ $k }}">{{ $v }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <button type="button" @click="actions.splice(index,1)" class="text-red-400 text-xs"><x-icon name="trash" class="h-4 w-4 inline" /></button>
                                </div>

                                <!-- WhatsApp (billed template, via platform Whatify account) -->
                                <div x-show="action.type==='send_whatsapp'" class="space-y-2">
                                    <div class="flex items-center justify-between p-2 bg-amber-50 border border-amber-100 rounded-lg text-xs">
                                        <span class="text-amber-700"><x-icon name="wallet" class="h-4 w-4 inline" /> Wallet balance: <strong>₹<span x-text="walletBalance.toFixed(2)"></span></strong></span>
                                        <span class="text-amber-700">Cost: <strong>₹<span x-text="whatsappPricePerMessage.toFixed(2)"></span></strong> / delivered message</span>
                                    </div>
                                    <p x-show="!whatsappAutomationActive" class="text-xs text-red-500"><x-icon name="alert-triangle" class="h-4 w-4 inline" /> WhatsApp automation billing is currently disabled by the platform admin.</p>

                                    <select x-model="action.recipient_type" class="input-field text-sm py-1.5">
                                        <option value="lead"> Send to the lead</option>
                                        <option value="team"> Send to a team member</option>
                                    </select>

                                    <template x-if="action.recipient_type === 'team'">
                                        <div>
                                            <select x-model="action.recipient_user_id" class="input-field text-sm py-1.5">
                                                <option value="">Select who...</option>
                                                <option value="assigned"> Whoever the lead is assigned to</option>
                                                @foreach($teamMembers as $m)
                                                    <option value="{{ $m->id }}">{{ $m->name }}</option>
                                                @endforeach
                                                <option value="role:agent"> Broadcast — all agents</option>
                                                <option value="role:manager"> Broadcast — all managers</option>
                                                <option value="role:admin_manager"> Broadcast — all admins & managers</option>
                                                <option value="role:all"> Broadcast — everyone on the team</option>
                                            </select>
                                            <p class="text-xs text-gray-400 mt-1">"Whoever the lead is assigned to" is resolved at send time. A "Broadcast" option sends (and bills) one message to every active, matching team member.</p>
                                        </div>
                                    </template>

                                    <select x-model="action.template_name" class="input-field text-sm py-1.5">
                                        <option value="">Select an approved template...</option>
                                        <template x-for="t in whatsappPlatformTemplates" :key="t.name">
                                            <option :value="t.name" x-text="t.label + (t.category ? ' (' + t.category + ')' : '')"></option>
                                        </template>
                                    </select>
                                    <p x-show="whatsappPlatformTemplates.length === 0" class="text-xs text-orange-500">
                                        No templates are available yet — ask your platform admin to enable one.
                                    </p>
                                    <template x-if="action.template_name && getPlatformTemplate(action)?.body">
                                        <p class="text-xs text-gray-600 bg-gray-50 rounded-lg p-2" x-text="getPlatformTemplate(action)?.body"></p>
                                    </template>

                                    <div x-show="action.template_name">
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
                                <!-- Whatify Template -->
                                <div x-show="action.type==='send_whatify_template'" class="space-y-2">
                                    <select x-model="action.template_name" class="input-field text-sm py-1.5">
                                        <option value="">Select an approved template...</option>
                                        <template x-for="t in whatifyTemplates" :key="t.name">
                                            <option :value="t.name" x-text="t.name + ' (' + t.category + ')'"></option>
                                        </template>
                                    </select>
                                    <p x-show="whatifyTemplates.length === 0" class="text-xs text-orange-500">
                                        No approved templates found.
                                        <a href="{{ route('whatify.index') }}" target="_blank" class="underline">Connect Whatify →</a>
                                    </p>
                                    <template x-if="action.template_name && getWhatifyTemplate(action)?.body">
                                        <p class="text-xs text-gray-600 bg-gray-50 rounded-lg p-2" x-text="getWhatifyTemplate(action)?.body"></p>
                                    </template>

                                    <!-- Body variables: one dropdown per numbered placeholder in the template, in order -->
                                    <div x-show="action.template_name">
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

                                        <template x-if="action.template_name && !getWhatifyTemplate(action)?.body">
                                            <input type="text" :value="(action.body_params || []).join(', ')"
                                                   @input="action.body_params = $event.target.value.split(',').map(s => s.trim()).filter(s => s.length)"
                                                   class="input-field text-sm py-1.5" placeholder="Body variables, comma-separated (couldn't detect count)">
                                        </template>
                                    </div>
                                </div>
                                <!-- AiSensy Campaign -->
                                <div x-show="action.type==='send_aisensy_campaign'" class="space-y-2">
                                    <select x-model="action.campaign_name" class="input-field text-sm py-1.5" x-show="aisensyCampaigns.length > 0">
                                        <option value="">Select an API campaign...</option>
                                        <template x-for="c in aisensyCampaigns" :key="c.name">
                                            <option :value="c.name" x-text="c.status ? c.name + ' (' + c.status + ')' : c.name"></option>
                                        </template>
                                        <template x-if="action.campaign_name && !aisensyCampaignNames.includes(action.campaign_name)">
                                            <option :value="action.campaign_name" x-text="action.campaign_name + ' (not in configured list)'"></option>
                                        </template>
                                    </select>
                                    <p x-show="aisensyCampaigns.length === 0" class="text-xs text-orange-500">
                                        No campaigns configured.
                                        <a href="{{ route('aisensy.index') }}" target="_blank" class="underline">Connect AiSensy & add campaigns →</a>
                                    </p>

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

                                    <template x-if="aisensyMediaType(action)">
                                        <div>
                                            <input type="url" x-model="action.media_url" class="input-field text-sm py-1.5"
                                                   :placeholder="aisensyMediaType(action) + ' URL (header media)'">
                                            <input type="text" x-model="action.media_filename" class="input-field text-sm py-1.5 mt-1" placeholder="File name (optional)">
                                        </div>
                                    </template>

                                    <div x-show="action.campaign_name">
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

                                        <template x-if="action.campaign_name && !getAisensyCampaign(action)?.template?.body">
                                            <input type="text" :value="(action.template_params || []).join(', ')"
                                                   @input="action.template_params = $event.target.value.split(',').map(s => s.trim()).filter(s => s.length)"
                                                   class="input-field text-sm py-1.5" placeholder="Template params in order (couldn't detect count)">
                                        </template>
                                    </div>
                                </div>
                                <!-- Email -->
                                <div x-show="action.type==='send_email'" class="space-y-2">
                                    <input type="text" x-model="action.subject" class="input-field text-sm py-1.5" placeholder="Subject">
                                    <textarea x-model="action.body" class="input-field text-sm" rows="3" placeholder="Body"></textarea>
                                </div>
                                <!-- Note -->
                                <div x-show="action.type==='add_note'">
                                    <input type="text" x-model="action.note" class="input-field text-sm py-1.5" placeholder="Note text">
                                </div>
                                <!-- Stage -->
                                <div x-show="action.type==='change_stage'">
                                    <select x-model="action.stage_id" class="input-field text-sm py-1.5">
                                        <option value="">Select stage...</option>
                                        @foreach($stages as $stage)
                                            <option value="{{ $stage->id }}">{{ $stage->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <!-- Priority -->
                                <div x-show="action.type==='change_priority'">
                                    <select x-model="action.priority" class="input-field text-sm py-1.5">
                                        <option value="hot"> Hot</option>
                                        <option value="warm"> Warm</option>
                                        <option value="cold"> Cold</option>
                                        <option value="normal"> Normal</option>
                                    </select>
                                </div>
                                <!-- Assign -->
                                <div x-show="action.type==='assign_lead'" class="space-y-2">
                                    <select x-model="action.assign_type" class="input-field text-sm py-1.5">
                                        <option value="round_robin"> Round Robin</option>
                                        <option value="specific"> Specific Person</option>
                                    </select>
                                    <select x-show="action.assign_type==='specific'" x-model="action.user_id" class="input-field text-sm py-1.5">
                                        <option value="">Select...</option>
                                        @foreach($teamMembers as $m)
                                            <option value="{{ $m->id }}">{{ $m->name }}</option>
                                        @endforeach
                                    </select>
                                    <div x-show="action.assign_type === 'round_robin'" x-init="action.agent_ids = action.agent_ids || []" class="mt-2">
                                        <label class="text-xs text-gray-500 font-medium">Limit to these agents <span class="text-gray-400">(optional — leave empty for all active agents)</span></label>
                                        <div class="flex flex-wrap gap-2 mt-1">
                                            @foreach($teamMembers->where('role', 'agent') as $m)
                                                <label class="inline-flex items-center gap-1.5 text-xs bg-white border border-gray-200 rounded-lg px-2 py-1">
                                                    <input type="checkbox" value="{{ $m->id }}" x-model="action.agent_ids">
                                                    {{ $m->name }}
                                                </label>
                                            @endforeach
                                        </div>
                                        <p class="text-xs text-gray-400 mt-1">If none of the selected agents is active, the lead stays unassigned.</p>
                                    </div>
                                </div>
                                <!-- Tag -->
                                <div x-show="action.type==='add_tag'">
                                    <input type="text" x-model="action.tag" class="input-field text-sm py-1.5" placeholder="Tag name">
                                </div>
                                <!-- Follow-up -->
                                <div x-show="action.type==='create_follow_up'" class="space-y-2">
                                    <div class="grid grid-cols-2 gap-2">
                                        <select x-model="action.follow_up_type" class="input-field text-sm py-1.5">
                                            <option value="call"> Call</option>
                                            <option value="whatsapp"> WhatsApp</option>
                                            <option value="email"> Email</option>
                                        </select>
                                        <input type="number" x-model="action.delay_hours" class="input-field text-sm py-1.5" placeholder="Hours">
                                    </div>
                                    <input type="text" x-model="action.notes" class="input-field text-sm py-1.5" placeholder="Notes">
                                </div>
                                <!-- Notification -->
                                <div x-show="action.type==='send_notification'" class="space-y-2">
                                    <input type="text" x-model="action.message" class="input-field text-sm py-1.5" placeholder="Message">
                                    <select x-model="action.notify_role" class="input-field text-sm py-1.5">
                                        <option value="admin">Admins</option>
                                        <option value="manager">Managers</option>
                                        <option value="assigned">Assigned</option>
                                        <option value="all">Everyone</option>
                                    </select>
                                </div>
                                <!-- Webhook -->
                                <div x-show="action.type==='webhook'">
                                    <input type="url" x-model="action.url" class="input-field text-sm py-1.5" placeholder="https://...">
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Add buttons -->
                    <div class="flex flex-wrap gap-2">
                        @foreach([
                            'send_whatsapp' => '<x-icon name="message-circle" class="h-4 w-4 inline" /> WhatsApp',
                            'send_whatify_template' => '<x-icon name="phone" class="h-4 w-4 inline" /> Whatify Template',
                            'send_aisensy_campaign' => '<x-icon name="circle" class="h-4 w-4 inline" /> AiSensy Campaign',
                            'send_email' => '<x-icon name="mail" class="h-4 w-4 inline" /> Email',
                            'add_note' => '<x-icon name="edit" class="h-4 w-4 inline" /> Note',
                            'change_stage' => '<x-icon name="sync" class="h-4 w-4 inline" /> Stage',
                            'assign_lead' => '<x-icon name="user" class="h-4 w-4 inline" /> Assign',
                            'add_tag' => '<x-icon name="tag" class="h-4 w-4 inline" /> Tag',
                            'create_follow_up' => '<x-icon name="calendar" class="h-4 w-4 inline" /> Follow-up',
                            'send_notification' => '<x-icon name="bell" class="h-4 w-4 inline" /> Notify',
                            'webhook' => '<x-icon name="plug" class="h-4 w-4 inline" /> Webhook',
                        ] as $k => $v)
                            <button type="button"
                                    @click="actions.push({type:'{{ $k }}'{{ $k === 'send_whatsapp' ? ", mode:'whatify_template', recipient_type:'lead', recipient_user_id:'', template_name:'', body_params:[]" : '' }}})"
                                    class="text-xs px-3 py-1.5 bg-white border border-green-200 text-green-700 rounded-lg hover:bg-green-50">
                                {{ $v }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <input type="hidden" name="actions" :value="JSON.stringify(serializeActions())">
                <input type="hidden" name="trigger_conditions" :value="buildConditions()">

                <div class="flex items-center justify-between">
                    <div class="flex gap-3">
                        <button type="submit" class="btn-primary"><x-icon name="database" class="h-4 w-4 inline" /> Save Changes</button>
                        <a href="{{ route('automations.index') }}" class="btn-secondary">Cancel</a>
                    </div>
                    <button type="submit" form="delete-automation-form"
                            class="text-sm text-red-500 hover:text-red-700"><x-icon name="trash" class="h-4 w-4 inline" /> Delete</button>
                </div>
            </form>

            <form id="delete-automation-form" method="POST" action="{{ route('automations.destroy', $automation) }}"
                  onsubmit="return confirm('Delete this automation?')" class="hidden">
                @csrf @method('DELETE')
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        function automationEditor(initialActions, initialConditions, triggerType, whatifyTemplates, aisensyCampaigns, whatsappPlatformTemplates, whatsappPricePerMessage, whatsappAutomationActive, walletBalance) {
            // Automations saved before "Send WhatsApp" became a billed template
            // action used the free-text wa.me mode (mode:'link' or no mode at
            // all). That mode no longer has UI, so normalize any such action
            // to the billed-template shape (recipient defaults to the lead)
            // the moment it's opened for editing.
            const actions = (initialActions || []).map(a => {
                if (a.type === 'send_whatsapp' && a.mode !== 'whatify_template') {
                    return {
                        ...a,
                        mode: 'whatify_template',
                        recipient_type: a.recipient_type || 'lead',
                        recipient_user_id: a.recipient_user_id || '',
                        template_name: a.template_name || '',
                        body_params: a.body_params || [],
                    };
                }
                return a;
            });

            const isTimeConfig = typeof initialConditions === 'object' && initialConditions !== null && !Array.isArray(initialConditions);

            return {
                actions,
                triggerType,
                conditions: Array.isArray(initialConditions) ? initialConditions : [],
                whatifyTemplates: whatifyTemplates || [],
                aisensyCampaigns: aisensyCampaigns || [],
                whatsappPlatformTemplates: whatsappPlatformTemplates || [],
                whatsappPricePerMessage: whatsappPricePerMessage || 0,
                whatsappAutomationActive: whatsappAutomationActive || false,
                walletBalance: walletBalance || 0,
                reminderOffset: (isTimeConfig && initialConditions.offset) || 'same_day',
                reminderTime: (isTimeConfig && initialConditions.time) || '09:00',
                noContactHours: (typeof initialConditions === 'object' && !Array.isArray(initialConditions))
                    ? (initialConditions?.hours || 2) : 2,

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

                buildConditions() {
                    if (this.triggerType === 'no_contact_x_hours') {
                        return JSON.stringify({ hours: parseInt(this.noContactHours) || 2 });
                    }
                    if (this.triggerType === 'meeting_reminder') {
                        return JSON.stringify({
                            offset: this.reminderOffset || 'same_day',
                            time: this.reminderTime || '09:00',
                        });
                    }
                    const filtered = this.conditions.filter(c => c.field);
                    return filtered.length ? JSON.stringify(filtered) : null;
                },

                countPlaceholders(text) {
                    if (!text) return 0;
                    const matches = String(text).match(/\{\{\d+\}\}/g);
                    return matches ? new Set(matches).size : 0;
                },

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
                    return (this.actions || []).map(a => {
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
                }
            }
        }
    </script>
    @endpush
</x-app-layout>