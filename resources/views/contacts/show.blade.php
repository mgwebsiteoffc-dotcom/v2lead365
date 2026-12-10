@extends('layouts.app')
@section('title', $contact->name ?? $contact->phone)
@section('page-title')
    <a href="{{ route('contacts.index') }}" class="text-gray-400 hover:text-gray-600"><i class="fas fa-arrow-left mr-2"></i></a>
    {{ $contact->name ?? $contact->phone }}
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Left: Contact Profile --}}
    <div class="space-y-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="text-center">
                <div class="h-20 w-20 mx-auto rounded-full bg-emerald-100 flex items-center justify-center text-3xl font-bold text-emerald-700">
                    {{ strtoupper(substr($contact->name ?? $contact->phone, 0, 1)) }}
                </div>
                <h2 class="mt-3 text-xl font-semibold text-gray-900">{{ $contact->name ?? 'Unknown' }}</h2>
                <p class="text-gray-500 font-mono">+{{ $contact->country_code }}{{ $contact->phone }}</p>
                @if($contact->email)
                    <p class="text-gray-500 text-sm">{{ $contact->email }}</p>
                @endif
            </div>

            <div class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between py-1 border-b">
                    <span class="text-gray-500">Status</span>
                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium
                        {{ $contact->status === 'active' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                        {{ ucfirst(str_replace('_', ' ', $contact->status)) }}
                    </span>
                </div>
                <div class="flex justify-between py-1 border-b">
                    <span class="text-gray-500">Source</span>
                    <span class="capitalize">{{ $contact->source ?? '-' }}</span>
                </div>
                <div class="flex justify-between py-1 border-b">
                    <span class="text-gray-500">Created</span>
                    <span>{{ $contact->created_at->format('M d, Y') }}</span>
                </div>
                <div class="flex justify-between py-1 border-b">
                    <span class="text-gray-500">Last Message</span>
                    <span>{{ $contact->last_message_at?->diffForHumans() ?? 'Never' }}</span>
                </div>
                <div class="flex justify-between py-1 border-b">
                    <span class="text-gray-500">Opted In</span>
                    <span>{{ $contact->opted_in_at?->format('M d, Y') ?? '-' }}</span>
                </div>
            </div>

            {{-- Tags --}}
            <div class="mt-4">
                <p class="text-xs font-medium text-gray-500 uppercase mb-2">Tags</p>
                <div class="flex flex-wrap gap-1">
                    @forelse($contact->tags as $tag)
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                              style="background-color: {{ $tag->color }}20; color: {{ $tag->color }};">
                            {{ $tag->name }}
                        </span>
                    @empty
                        <span class="text-xs text-gray-400">No tags</span>
                    @endforelse
                </div>
            </div>

            {{-- Custom Attributes --}}
            @if($contact->custom_attributes)
                <div class="mt-4">
                    <p class="text-xs font-medium text-gray-500 uppercase mb-2">Custom Fields</p>
                    <div class="space-y-1 text-sm">
                        @foreach($contact->custom_attributes as $key => $value)
                            <div class="flex justify-between py-1">
                                <span class="text-gray-500 capitalize">{{ str_replace('_', ' ', $key) }}</span>
                                <span class="font-medium">{{ $value }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="mt-4 flex gap-2">
                <a href="{{ route('contacts.edit', $contact) }}" class="flex-1 text-center px-3 py-2 border rounded-md text-sm hover:bg-gray-50">
                    <i class="fas fa-edit mr-1"></i> Edit
                </a>
                <form method="POST" action="{{ route('contacts.destroy', $contact) }}" onsubmit="return confirm('Delete this contact?')" class="flex-1">
                    @csrf @method('DELETE')
                    <button type="submit" class="w-full px-3 py-2 border border-red-300 text-red-600 rounded-md text-sm hover:bg-red-50">
                        <i class="fas fa-trash mr-1"></i> Delete
                    </button>
                </form>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
    <h3 class="text-base font-semibold mb-3 text-gray-800">Send WhatsApp Flow</h3>

    @php
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        $flowAccounts = \App\Models\WhatsappAccount::where('user_id', $owner->id)->where('status', 'connected')->get();
        $publishedFlows = \App\Models\WhatsappFlow::where('user_id', $owner->id)->where('status', 'published')->orderBy('name')->get();
    @endphp

    @if($flowAccounts->isEmpty() || $publishedFlows->isEmpty())
        <p class="text-sm text-gray-500">
            @if($flowAccounts->isEmpty())
                No connected WhatsApp account found.
            @else
                No published WhatsApp Flow found.
            @endif
        </p>
    @else
        <form method="POST" action="{{ route('contacts.sendFlow', $contact) }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">WhatsApp Account</label>
                <select name="whatsapp_account_id" required class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                    @foreach($flowAccounts as $acc)
                        <option value="{{ $acc->id }}">{{ $acc->display_name ?? $acc->phone_number }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Published Flow</label>
                <select name="flow_id" required class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                    @foreach($publishedFlows as $flow)
                        <option value="{{ $flow->id }}">{{ $flow->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">CTA Text</label>
                <input type="text" name="cta" value="Open Form" class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
            </div>

            <button type="submit" class="w-full px-4 py-2 bg-fuchsia-600 text-white rounded-md text-sm hover:bg-fuchsia-700">
                <i class="fas fa-wpforms mr-1"></i> Send Flow
            </button>
        </form>
    @endif
</div>

            <div class="bg-white rounded-lg shadow p-6">
    <h3 class="text-base font-semibold mb-3 text-gray-800">Send Template</h3>

    @php
    
        $templateAccounts = \App\Models\WhatsappAccount::where('user_id', $owner->id)->where('status', 'connected')->get();
        $approvedTemplates = \App\Models\MessageTemplate::where('user_id', $owner->id)
            ->whereIn('whatsapp_account_id', $templateAccounts->pluck('id'))
            ->where('status', 'approved')
            ->orderBy('name')
            ->get();
    @endphp

    @if($templateAccounts->isEmpty() || $approvedTemplates->isEmpty())
        <p class="text-sm text-gray-500">
            @if($templateAccounts->isEmpty())
                No connected WhatsApp account found.
            @else
                No approved templates found.
            @endif
        </p>
    @else
        <div x-data="contactTemplateSender({{ json_encode($approvedTemplates->map(fn($t) => [
            'id' => $t->id,
            'name' => $t->name,
            'category' => $t->category,
            'body' => $t->body,
            'whatsapp_account_id' => $t->whatsapp_account_id,
        ])->values()) }})">
            <form method="POST" action="{{ route('contacts.sendTemplate', $contact) }}" @submit="injectParams" class="space-y-3">
                @csrf

                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">WhatsApp Account</label>
                    <select name="whatsapp_account_id" x-model="accountId" @change="onAccountChange" required
                            class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                        <option value="">— Select account —</option>
                        @foreach($templateAccounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->display_name ?? $acc->phone_number }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Template</label>
                    <select name="template_id" x-model="selectedId" @change="onSelect" :disabled="!accountId" required
                            class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border disabled:bg-gray-100">
                        <option value="">— Select a template —</option>
                        <template x-for="tpl in filteredTemplates" :key="tpl.id">
                            <option :value="tpl.id" x-text="tpl.name + ' (' + tpl.category + ')'"></option>
                        </template>
                    </select>
                </div>

                {{-- Variable inputs (shown only when template has variables) --}}
                <template x-if="variableCount > 0">
                    <div class="space-y-1">
                        <p class="text-[10px] font-medium text-gray-500 uppercase tracking-wide">Fill in variables</p>
                        <template x-for="i in variableCount" :key="i">
                            <div class="flex items-center gap-2">
                                <span class="text-[10px] font-mono text-emerald-700 w-8 flex-shrink-0"
                                      x-text="'{' + '{' + i + '}' + '}'"></span>
                                <input type="text"
                                       :placeholder="'Value for {' + '{' + i + '}' + '}'"
                                       x-model="params[i-1]"
                                       class="flex-1 rounded-md border-gray-300 text-xs px-2 py-1.5 border">
                            </div>
                        </template>
                    </div>
                </template>

                {{-- Body preview --}}
                <template x-if="selectedId">
                    <div class="p-3 bg-gray-50 border border-gray-200 rounded text-xs text-gray-700 leading-relaxed whitespace-pre-wrap"
                         x-text="previewBody"></div>
                </template>

                {{-- Hidden body_params inputs injected on submit --}}
                <div id="contact-tpl-params-container"></div>

                <button type="submit"
                        :disabled="!selectedId || (variableCount > 0 && params.some(p => !p || !p.trim()))"
                        :class="(!selectedId || (variableCount > 0 && params.some(p => !p || !p.trim()))) ? 'opacity-40 cursor-not-allowed' : 'hover:bg-emerald-700'"
                        class="w-full px-4 py-2 bg-emerald-600 text-white rounded-md text-sm">
                    <i class="fas fa-file-alt mr-1"></i> Send Template
                </button>
            </form>
        </div>
    @endif
</div>
        </div>
    </div>

    {{-- Right: Activity --}}
    <div class="lg:col-span-2 space-y-6">
        {{-- Recent Messages --}}
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-base font-semibold mb-3 text-gray-800">Recent Messages</h3>
            @if($messages->isEmpty())
                <p class="text-center text-gray-500 py-4">No messages yet</p>
            @else
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    @foreach($messages as $msg)
                        <div class="flex gap-3 {{ $msg->direction === 'inbound' ? '' : 'flex-row-reverse' }}">
                            <div class="rounded-lg p-3 max-w-[70%] text-sm
                                {{ $msg->direction === 'inbound' ? 'bg-gray-100 text-gray-800' : 'bg-emerald-100 text-emerald-800' }}">
                                @if($msg->type !== 'text')
                                    <p class="text-xs font-medium opacity-60 mb-1">[{{ ucfirst($msg->type) }}]</p>
                                @endif
                                <p>{{ $msg->content ?? 'Media message' }}</p>
                                <div class="flex items-center justify-between mt-1 gap-3">
                                    <span class="text-[10px] opacity-50">{{ $msg->created_at->format('M d, h:i A') }}</span>
                                    @if($msg->direction === 'outbound')
                                        <span class="text-[10px]">
                                            @if($msg->status === 'read')
                                                <span class="text-blue-500"><x-icon name="check" class="h-4 w-4 inline" /><x-icon name="check" class="h-4 w-4" /></span>
                                            @elseif($msg->status === 'delivered')
                                                <span class="opacity-50"><x-icon name="check" class="h-4 w-4 inline" /><x-icon name="check" class="h-4 w-4" /></span>
                                            @elseif($msg->status === 'sent')
                                                <span class="opacity-50"><x-icon name="check" class="h-4 w-4" /></span>
                                            @elseif($msg->status === 'failed')
                                                <span class="text-red-500"><x-icon name="x" class="h-4 w-4" /></span>
                                            @else
                                                <span class="opacity-50"><x-icon name="clock" class="h-4 w-4" /></span>
                                            @endif
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Conversations --}}
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-base font-semibold mb-3 text-gray-800">Conversations</h3>
            @forelse($conversations as $conv)
                <div class="flex items-center justify-between p-3 rounded hover:bg-gray-50 border-b last:border-0">
                    <div>
                        <p class="text-sm text-gray-900">{{ Str::limit($conv->last_message, 60) }}</p>
                        <p class="text-xs text-gray-500">
                            {{ $conv->last_message_at?->diffForHumans() }}
                            @if($conv->assignedAgent)
                                · Assigned to {{ $conv->assignedAgent->name }}
                            @endif
                        </p>
                    </div>
                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium
                        {{ $conv->status === 'open' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' }}">
                        {{ ucfirst($conv->status) }}
                    </span>
                </div>
            @empty
                <p class="text-center text-gray-500 py-4">No conversations</p>
            @endforelse
        </div>

        {{-- Campaign History --}}
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-base font-semibold mb-3 text-gray-800">Campaign History</h3>
            @forelse($campaigns as $cc)
                <div class="flex items-center justify-between p-3 rounded hover:bg-gray-50 border-b last:border-0">
                    <div>
                        <p class="text-sm font-medium">{{ $cc->campaign?->name ?? 'Deleted Campaign' }}</p>
                        <p class="text-xs text-gray-500">{{ $cc->created_at->format('M d, Y') }}</p>
                    </div>
                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium
                        {{ $cc->status === 'delivered' ? 'bg-green-100 text-green-700' : ($cc->status === 'read' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-700') }}">
                        {{ ucfirst($cc->status) }}
                    </span>
                </div>
            @empty
                <p class="text-center text-gray-500 py-4">No campaigns</p>
            @endforelse
        </div>
    </div>
</div>

@push('scripts')
<script>
function contactTemplateSender(templates) {
    return {
        templates,
        accountId: '',
        selectedId: '',
        params: [],

        get filteredTemplates() {
            return this.templates.filter(t => String(t.whatsapp_account_id) === String(this.accountId));
        },

        get selectedTemplate() {
            return this.templates.find(t => String(t.id) === String(this.selectedId)) || null;
        },

        get variableCount() {
            const body = this.selectedTemplate?.body || '';
            const matches = body.match(/\{\{(\d+)\}\}/g);
            if (!matches) return 0;
            const nums = matches.map(m => parseInt(m.replace(/[{}]/g, ''), 10));
            return Math.max(...nums);
        },

        get previewBody() {
            const body = this.selectedTemplate?.body || '';
            return body.replace(/\{\{(\d+)\}\}/g, (_, n) => {
                const val = this.params[parseInt(n) - 1];
                return val && val.trim() ? val.trim() : '{' + '{' + n + '}' + '}';
            });
        },

        onAccountChange() {
            this.selectedId = '';
            this.params = [];
        },

        onSelect() {
            this.params = Array(this.variableCount).fill('');
        },

        injectParams(event) {
            if (!this.selectedId) { event.preventDefault(); return; }

            const container = document.getElementById('contact-tpl-params-container');
            container.innerHTML = '';

            this.params.forEach((val, idx) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `body_params[${idx}]`;
                input.value = val;
                container.appendChild(input);
            });
        },
    };
}
</script>
@endpush
@endsection