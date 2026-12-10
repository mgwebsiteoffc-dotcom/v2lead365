@extends('layouts.app')
@section('title', 'Create Campaign')
@section('page-title', 'Create Campaign')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6" x-data="campaignCreator()">
    {{-- Form --}}
    <div class="lg:col-span-2">
    <div class="bg-white rounded-lg shadow p-6">
        <form method="POST" action="{{ route('campaigns.store') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf

            {{-- Step 1: Basic Info --}}
            <div class="border-b pb-6">
                <h3 class="text-base font-semibold mb-3 text-gray-800"><span class="text-emerald-600 mr-2">1.</span>Campaign Details</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700">Campaign Name *</label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Diwali Sale 2024"
                               class="mt-1 w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">WhatsApp Account *</label>
                        <select name="whatsapp_account_id" x-model="selectedAccountId" required class="mt-1 w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                            <option value="">Select Account</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->display_name ?? $acc->phone_number }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="relative" @click.outside="templateDropdownOpen = false">
                        <label class="block text-sm font-medium text-gray-700">Message Template *</label>
                        <input type="hidden" name="template_id" :value="selectedTemplateId">
                        <div class="relative mt-1">
                            <input type="text" x-model="templateSearchQuery"
                                   :disabled="!selectedAccountId"
                                   @focus="templateDropdownOpen = true"
                                   @click="if (selectedTemplateId) templateSearchQuery = ''"
                                   :placeholder="selectedAccountId ? 'Search templates...' : 'Select an account first'"
                                   autocomplete="off"
                                   class="w-full rounded-md border-gray-300 text-sm px-3 py-2 pr-8 border disabled:bg-gray-100">
                            <i class="fas fa-search absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
                        </div>

                        <div x-show="templateDropdownOpen && selectedAccountId" x-cloak
                             class="absolute z-10 mt-1 w-full bg-white border border-gray-200 rounded-md shadow-lg max-h-56 overflow-y-auto">
                            <template x-for="tpl in searchedTemplates" :key="tpl.id">
                                <button type="button" @click="selectTemplate(tpl)"
                                        class="w-full text-left px-3 py-2 text-sm hover:bg-emerald-50 flex items-center justify-between gap-2"
                                        :class="String(tpl.id) === String(selectedTemplateId) ? 'bg-emerald-50 text-emerald-700' : 'text-gray-700'">
                                    <span x-text="tpl.name"></span>
                                    <span class="text-[10px] uppercase text-gray-400 flex-shrink-0" x-text="tpl.category"></span>
                                </button>
                            </template>
                            <p class="px-3 py-2 text-sm text-gray-400" x-show="searchedTemplates.length === 0">No matching templates.</p>
                        </div>

                        <p class="text-xs text-gray-500 mt-1" x-show="selectedAccountId && filteredTemplates.length === 0">No approved templates found for this account.</p>
                    </div>

                    {{-- Attachment (shown only when the selected template's header is image/video/document) --}}
                    <div class="sm:col-span-2" x-show="headerType" x-cloak>
                        <label class="block text-sm font-medium text-gray-700">
                            Attachment (<span x-text="headerType"></span>) <span x-show="!hasDefaultMedia" class="text-red-500">*</span>
                        </label>
                        <input type="file" name="header_media" x-ref="headerMediaInput"
                               :accept="headerType === 'image' ? 'image/*' : (headerType === 'video' ? 'video/*' : '.pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx')"
                               @change="onHeaderFileChange($event)"
                               class="mt-1 w-full text-sm">
                        <p class="text-xs text-gray-500 mt-1" x-show="hasDefaultMedia && !headerFileName">
                            No file chosen — the template's default sample attachment will be sent to everyone.
                        </p>
                        <p class="text-xs text-gray-500 mt-1" x-show="!hasDefaultMedia">
                            This file will be sent to every contact in this campaign.
                        </p>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700">Description</label>
                        <textarea name="description" rows="2" placeholder="Internal notes about this campaign..."
                                  class="mt-1 w-full rounded-md border-gray-300 text-sm px-3 py-2 border">{{ old('description') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Step 2: Audience --}}
            <div class="border-b pb-6">
                <h3 class="text-base font-semibold mb-3 text-gray-800"><span class="text-emerald-600 mr-2">2.</span>Select Audience</h3>
                <div class="space-y-3">
                    <label class="flex items-center gap-3 p-3 border rounded-lg cursor-pointer hover:bg-gray-50">
                        <input type="radio" name="audience_type" value="all" x-model="audienceType" class="text-emerald-600">
                        <div>
                            <span class="text-sm font-medium">All Active Contacts</span>
                            <span class="text-xs text-gray-500 ml-2">({{ number_format($totalContacts) }} contacts)</span>
                        </div>
                    </label>
                    <label class="flex items-center gap-3 p-3 border rounded-lg cursor-pointer hover:bg-gray-50">
                        <input type="radio" name="audience_type" value="tags" x-model="audienceType" class="text-emerald-600">
                        <div>
                            <span class="text-sm font-medium">By Tags</span>
                            <span class="text-xs text-gray-500 ml-2">Select specific tag groups</span>
                        </div>
                    </label>
                    <label class="flex items-center gap-3 p-3 border rounded-lg cursor-pointer hover:bg-gray-50">
                        <input type="radio" name="audience_type" value="attributes" x-model="audienceType" class="text-emerald-600">
                        <div>
                            <span class="text-sm font-medium">By Custom Attribute</span>
                            <span class="text-xs text-gray-500 ml-2">Filter contacts by a custom field key/value</span>
                        </div>
                    </label>
                </div>

                <div x-show="audienceType === 'tags'" x-cloak class="mt-3 pl-8">
                    <div class="flex flex-wrap gap-2">
                        @foreach($tags as $tag)
                            <label class="inline-flex items-center gap-1.5 px-3 py-1.5 border rounded-full cursor-pointer hover:bg-gray-50 text-sm">
                                <input type="checkbox" name="tag_ids[]" value="{{ $tag->id }}" class="rounded border-gray-300 text-emerald-600">
                                <span class="inline-block w-2 h-2 rounded-full" style="background-color: {{ $tag->color }}"></span>
                                {{ $tag->name }} ({{ $tag->contacts_count }})
                            </label>
                        @endforeach
                    </div>
                </div>

                <div x-show="audienceType === 'attributes'" x-cloak class="mt-3 pl-8 space-y-3">
                    <template x-for="(row, idx) in attributeFilters" :key="idx">
                        <div class="flex gap-2 items-center">
                            <input type="text" x-model="row.key" @input="attributeFilterCount = null"
                                   :name="'attribute_filters['+idx+'][key]'" placeholder="Key (e.g. city)"
                                   class="rounded-md border-gray-300 text-sm px-3 py-2 border flex-1">
                            <input type="text" x-model="row.value" @input="attributeFilterCount = null"
                                   :name="'attribute_filters['+idx+'][value]'" placeholder="Value (e.g. Mumbai)"
                                   class="rounded-md border-gray-300 text-sm px-3 py-2 border flex-1">
                            <button type="button" @click="removeAttributeFilter(idx)" x-show="attributeFilters.length > 1"
                                    class="h-9 w-9 flex-shrink-0 flex items-center justify-center text-red-500 hover:bg-red-50 rounded-md">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </template>

                    <button type="button" @click="addAttributeFilter()" class="text-sm text-emerald-600 hover:text-emerald-800 font-medium">
                        <i class="fas fa-plus mr-1"></i>Add More
                    </button>

                    <div class="flex items-center gap-3 pt-1">
                        <button type="button" @click="applyAttributeFilter()"
                                :disabled="!hasValidAttributeFilters || loadingAttributeCount"
                                :class="(!hasValidAttributeFilters || loadingAttributeCount) ? 'opacity-40 cursor-not-allowed' : 'hover:bg-gray-200'"
                                class="px-4 py-2 bg-gray-100 rounded-md text-sm font-medium text-gray-700">
                            <span x-show="!loadingAttributeCount">Apply Filter</span>
                            <span x-show="loadingAttributeCount">Checking...</span>
                        </button>
                        <span class="text-sm text-gray-600" x-show="attributeFilterCount !== null">
                            <i class="fas fa-users mr-1"></i>
                            <span x-text="attributeFilterCount"></span> contact(s) match
                        </span>
                    </div>
                </div>
            </div>

            {{-- Step 3: Variables --}}
            <div class="border-b pb-6" x-show="hasVariables" x-cloak>
                <h3 class="text-base font-semibold mb-3 text-gray-800"><span class="text-emerald-600 mr-2">3.</span>Template Variables</h3>
                <p class="text-sm text-gray-500 mb-3">Map template variables to contact data or static values.</p>
                <template x-for="(v, idx) in variables" :key="idx">
                    <div class="flex gap-3 mb-3 items-center">
                        <span class="text-sm font-mono text-gray-500 w-16" x-text="'{{' + (idx+1) + '}}'"></span>
                        <select :name="'template_variables['+idx+'][source]'" class="rounded-md border-gray-300 text-sm px-3 py-2 border flex-1">
                            <option value="static">Static Value</option>
                            <option value="contact_name">Contact Name</option>
                            <option value="contact_phone">Contact Phone</option>
                            <option value="contact_email">Contact Email</option>
                            <option value="custom_attribute">Custom Attribute</option>
                        </select>
                        <input type="text" :name="'template_variables['+idx+'][value]'" placeholder="Value or attribute key"
                               class="rounded-md border-gray-300 text-sm px-3 py-2 border flex-1">
                    </div>
                </template>
            </div>

            {{-- Step 4: Schedule --}}
            <div class="border-b pb-6">
<h3 class="text-base font-semibold mb-3 text-gray-800">
    <span class="text-emerald-600 mr-2" x-text="hasVariables ? '4.' : '3.'"></span>
    Scheduling & Settings
</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Schedule (optional)</label>
                        <input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}"
                               class="mt-1 w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                        <p class="text-xs text-gray-500 mt-1">Leave empty for immediate send</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Messages Per Second</label>
                        <input type="number" name="messages_per_second" value="{{ old('messages_per_second', 30) }}" min="1" max="80"
                               class="mt-1 w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                        <p class="text-xs text-gray-500 mt-1">Recommended: 30 (max: 80)</p>
                    </div>
                </div>
            </div>

            {{-- Cost Estimate --}}
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-yellow-800">Estimated Cost</p>
                        <p class="text-xs text-yellow-600">Based on template category and audience size</p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm text-yellow-800">
                            Wallet: <strong>₹{{ number_format(auth()->user()->wallet?->balance ?? 0, 2) }}</strong>
                        </p>
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex gap-3">
                <button type="submit" name="action" value="send_now"
                        :disabled="submitBlocked"
                        :class="submitBlocked ? 'opacity-40 cursor-not-allowed' : 'hover:bg-emerald-700'"
                        class="px-6 py-2 bg-emerald-600 text-white rounded-md font-medium"
                        onclick="return confirm('Send campaign now?')">
                    <i class="fas fa-paper-plane mr-2"></i>Send Now
                </button>
                <button type="submit" name="action" value="schedule"
                        :disabled="submitBlocked"
                        :class="submitBlocked ? 'opacity-40 cursor-not-allowed' : 'hover:bg-blue-700'"
                        class="px-6 py-2 bg-blue-600 text-white rounded-md font-medium">
                    <i class="fas fa-clock mr-2"></i>Schedule
                </button>
                <button type="submit" name="action" value="draft"
                        :disabled="!selectedTemplateId || (headerType && !hasDefaultMedia && !headerFileName)"
                        :class="(!selectedTemplateId || (headerType && !hasDefaultMedia && !headerFileName)) ? 'opacity-40 cursor-not-allowed' : 'hover:bg-gray-50'"
                        class="px-6 py-2 border border-gray-300 rounded-md text-gray-700 font-medium">
                    <i class="fas fa-save mr-2"></i>Save Draft
                </button>
                <a href="{{ route('campaigns.index') }}" class="px-6 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">Cancel</a>
            </div>
        </form>
    </div>
    </div>

    {{-- Live Preview --}}
    <div class="lg:col-span-1">
        <div class="bg-white rounded-lg shadow p-6 sticky top-20">
            <h3 class="text-sm font-semibold text-gray-700 mb-4">Preview</h3>

            <template x-if="!selectedTemplate">
                <div class="rounded-lg p-6 min-h-[220px] flex items-center justify-center text-center text-sm text-gray-400" style="background-color:#ECE5DD;">
                    Select a template to preview how it will look.
                </div>
            </template>

            <template x-if="selectedTemplate">
                <div class="rounded-lg p-3 min-h-[220px]" style="background-color:#ECE5DD;">
                    {{-- Message bubble --}}
                    <div x-show="!isCarousel" x-cloak class="bg-white rounded-lg shadow-sm max-w-[240px] ml-auto overflow-hidden">

                        {{-- Header: text --}}
                        <div x-show="selectedTemplate.header?.type === 'text' && selectedTemplate.header?.text" x-cloak
                             class="px-3 pt-3 pb-1 font-bold text-sm text-gray-900 leading-snug"
                             x-text="selectedTemplate.header?.text"></div>

                        {{-- Header: image --}}
                        <div x-show="headerType === 'image'" x-cloak class="bg-gray-100 h-36 flex items-center justify-center overflow-hidden">
                            <template x-if="headerMediaPreviewUrl">
                                <img :src="headerMediaPreviewUrl" class="w-full h-full object-cover">
                            </template>
                            <template x-if="!headerMediaPreviewUrl">
                                <div class="text-center text-gray-400">
                                    <i class="fas fa-image text-3xl"></i>
                                    <p class="text-xs mt-1">Image</p>
                                </div>
                            </template>
                        </div>

                        {{-- Header: video --}}
                        <div x-show="headerType === 'video'" x-cloak class="bg-gray-900 h-36 flex items-center justify-center overflow-hidden relative">
                            <template x-if="headerMediaPreviewUrl">
                                <video :src="headerMediaPreviewUrl" class="w-full h-full object-cover"></video>
                            </template>
                            <template x-if="!headerMediaPreviewUrl">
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
                               x-html="formatBody(selectedTemplate.body) || '<span class=\'text-gray-400\'>No message body</span>'"></p>

                            <p x-show="selectedTemplate.footer" x-cloak
                               class="text-xs text-gray-400 mt-1.5 pt-1.5 border-t border-gray-100"
                               x-text="selectedTemplate.footer"></p>

                            <p class="text-[10px] text-gray-400 text-right mt-1" x-text="currentTime"></p>
                        </div>
                    </div>

                    {{-- Buttons below bubble --}}
                    <template x-if="!isCarousel && (selectedTemplate.buttons || []).some(b => b.text)">
                        <div class="max-w-[240px] ml-auto mt-1 space-y-1">
                            <template x-for="(btn, i) in (selectedTemplate.buttons || [])" :key="i">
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
                    <div x-show="isCarousel" x-cloak class="max-w-[240px] ml-auto">
                        <div class="bg-white rounded-lg shadow-sm overflow-hidden mb-1">
                            <div class="px-3 pt-2 pb-2">
                                <p class="text-sm text-gray-800 leading-snug"
                                   x-html="formatBody(selectedTemplate.body) || '<span class=\'text-gray-400\'>No message body</span>'"></p>
                            </div>
                        </div>
                        <div class="flex gap-2 overflow-x-auto pb-1">
                            <template x-for="(card, cIndex) in (selectedTemplate.cards || [])" :key="cIndex">
                                <div class="bg-white rounded-lg shadow-sm overflow-hidden flex-shrink-0 w-[160px]">
                                    <div class="bg-gray-100 h-24 flex items-center justify-center overflow-hidden">
                                        <template x-if="card.header?.media_url && card.header?.format === 'IMAGE'">
                                            <img :src="card.header.media_url" class="w-full h-full object-cover">
                                        </template>
                                        <template x-if="card.header?.media_url && card.header?.format === 'VIDEO'">
                                            <video :src="card.header.media_url" class="w-full h-full object-cover"></video>
                                        </template>
                                        <template x-if="!card.header?.media_url">
                                            <i class="text-2xl text-gray-300" :class="card.header?.format === 'VIDEO' ? 'fas fa-video' : 'fas fa-image'"></i>
                                        </template>
                                    </div>
                                    <div class="px-2 py-1.5">
                                        <p class="text-xs text-gray-800 leading-snug" x-text="card.body || ''"></p>
                                    </div>
                                    <template x-for="(btn, bIndex) in (card.buttons || [])" :key="bIndex">
                                        <div x-show="btn.text" class="border-t border-gray-100 px-2 py-1 text-center text-xs text-[#00a884] font-medium" x-text="btn.text"></div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>

@php
    $allTemplatesForJs = $templates->map(fn ($tpl) => [
        'id' => (string) $tpl->id,
        'name' => $tpl->name,
        'category' => $tpl->category,
        'body' => $tpl->body,
        'header' => $tpl->header,
        'footer' => $tpl->footer,
        'buttons' => $tpl->buttons,
        'template_type' => $tpl->template_type,
        'cards' => $tpl->cards,
        'whatsapp_account_id' => (string) $tpl->whatsapp_account_id,
    ]);
@endphp

@push('scripts')
<script>
function campaignCreator() {
    return {
        audienceType: 'all',
        attributeFilters: [{ key: '', value: '' }],
        attributeFilterCount: null,
        loadingAttributeCount: false,
        selectedAccountId: '{{ old('whatsapp_account_id', $accounts->count() === 1 ? $accounts->first()->id : '') }}',
        selectedTemplateId: '',
        allTemplates: @json($allTemplatesForJs),
        variables: [],
        headerFileName: '',
        headerMediaObjectUrl: null,
        templateSearchQuery: '',
        templateDropdownOpen: false,
        currentTime: '',
        get filteredTemplates() {
            return this.allTemplates.filter(tpl => tpl.whatsapp_account_id === this.selectedAccountId);
        },
        get searchedTemplates() {
            const q = this.templateSearchQuery.trim().toLowerCase();
            if (!q) return this.filteredTemplates;
            return this.filteredTemplates.filter(tpl =>
                tpl.name.toLowerCase().includes(q) || tpl.category.toLowerCase().includes(q)
            );
        },
        get hasVariables() {
            return this.variables.length > 0;
        },
        get hasValidAttributeFilters() {
            return this.attributeFilters.some(row => row.key.trim() && row.value.trim());
        },
        get submitBlocked() {
            return !this.selectedTemplateId
                || (this.headerType && !this.hasDefaultMedia && !this.headerFileName)
                || (this.audienceType === 'attributes' && !this.hasValidAttributeFilters);
        },
        get selectedTemplate() {
            return this.allTemplates.find(t => t.id === this.selectedTemplateId) || null;
        },
        get headerType() {
            const type = this.selectedTemplate?.header?.type || '';
            return ['image', 'video', 'document'].includes(type) ? type : '';
        },
        get hasDefaultMedia() {
            return !!this.selectedTemplate?.header?.media_url;
        },
        get isCarousel() {
            return this.selectedTemplate?.template_type === 'carousel';
        },
        get headerMediaPreviewUrl() {
            return this.headerMediaObjectUrl || this.selectedTemplate?.header?.media_url || null;
        },
        selectTemplate(tpl) {
            this.selectedTemplateId = tpl.id;
            this.templateSearchQuery = tpl.name;
            this.templateDropdownOpen = false;
        },
        addAttributeFilter() {
            this.attributeFilters.push({ key: '', value: '' });
            this.attributeFilterCount = null;
        },
        removeAttributeFilter(idx) {
            this.attributeFilters.splice(idx, 1);
            if (this.attributeFilters.length === 0) this.attributeFilters.push({ key: '', value: '' });
            this.attributeFilterCount = null;
        },
        async applyAttributeFilter() {
            const filters = this.attributeFilters
                .map(row => ({ key: row.key.trim(), value: row.value.trim() }))
                .filter(row => row.key && row.value);

            if (filters.length === 0) {
                this.attributeFilterCount = null;
                return;
            }

            this.loadingAttributeCount = true;

            try {
                const params = new URLSearchParams();
                filters.forEach((row, i) => {
                    params.append(`filters[${i}][key]`, row.key);
                    params.append(`filters[${i}][value]`, row.value);
                });

                const response = await fetch(`{{ route('campaigns.attributeCount') }}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await response.json();
                this.attributeFilterCount = data.count ?? 0;
            } catch (e) {
                this.attributeFilterCount = null;
            } finally {
                this.loadingAttributeCount = false;
            }
        },
        onHeaderFileChange(event) {
            const file = event.target.files[0] || null;
            if (this.headerMediaObjectUrl) URL.revokeObjectURL(this.headerMediaObjectUrl);
            this.headerMediaObjectUrl = file ? URL.createObjectURL(file) : null;
            this.headerFileName = file?.name || '';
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
        init() {
            this.currentTime = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
            setInterval(() => {
                this.currentTime = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
            }, 60000);

            this.$watch('selectedAccountId', () => {
                this.selectedTemplateId = '';
                this.templateSearchQuery = '';
                this.variables = [];
            });
            this.$watch('selectedTemplateId', (id) => {
                const tpl = this.allTemplates.find(t => t.id === id);
                const body = tpl ? (tpl.body || '') : '';
                const matches = body.match(/\{\{(\d+)\}\}/g);
                this.variables = matches ? [...new Set(matches)].map(() => ({})) : [];
                this.headerFileName = '';
                if (this.headerMediaObjectUrl) URL.revokeObjectURL(this.headerMediaObjectUrl);
                this.headerMediaObjectUrl = null;
                if (this.$refs.headerMediaInput) this.$refs.headerMediaInput.value = '';
            });
        }
    }
}
</script>
@endpush
@endsection