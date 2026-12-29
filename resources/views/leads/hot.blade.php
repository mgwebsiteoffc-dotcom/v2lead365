<x-app-layout>
    <x-slot:title>Hot leads</x-slot:title>

    @php
        $tone = ['hot' => 'bg-red-50 text-red-700 ring-red-200', 'warm' => 'bg-amber-50 text-amber-700 ring-amber-200', 'cold' => 'bg-gray-50 text-gray-600 ring-gray-200'];
        $filters = array_filter([
            'label' => $label !== 'all' ? $label : null,
            'waiting' => $waitingOnly ? 1 : null,
            'q' => $search !== '' ? $search : null,
            'source' => $source !== '' ? $source : null,
        ], fn ($value) => $value !== null);
        $tabUrl = fn (array $override) => route('leads.hot', array_filter(array_merge(['q' => $search !== '' ? $search : null, 'source' => $source !== '' ? $source : null], $override), fn ($value) => $value !== null && $value !== 0 && $value !== ''));
        $leadUrl = fn ($lead) => route('leads.hot', $filters + ['lead' => $lead->id]);
    @endphp

    @include('partials.ai-not-enabled', ['aiFeature' => 'AI-drafted replies and lead scoring'])
    @include('partials.ai-low-balance', ['aiFeature' => 'AI-drafted replies and lead scoring'])

    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl font-bold text-gray-800"><x-icon name="flame" class="h-4 w-4 inline text-orange-500" /> Hot leads</h2>
            <p class="text-gray-500 text-sm">The leads that need you now, hottest first — read the chat, draft a reply with AI, send it.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('leads.index') }}" class="btn-secondary btn-sm flex items-center gap-1">
                <x-icon name="users" class="h-4 w-4 inline" /> All leads
            </a>
        </div>
    </div>

    <!-- Summary -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
        @php
            $cards = [
                ['key' => 'waiting', 'label' => 'Needs a reply', 'icon' => 'message-circle', 'active' => $waitingOnly, 'url' => $tabUrl(['label' => null, 'waiting' => 1]), 'color' => 'text-orange-600 bg-orange-50'],
                ['key' => 'hot', 'label' => 'Hot', 'icon' => 'flame', 'active' => ! $waitingOnly && $label === 'hot', 'url' => $tabUrl(['label' => 'hot', 'waiting' => null]), 'color' => 'text-red-600 bg-red-50'],
                ['key' => 'warm', 'label' => 'Warm', 'icon' => 'trending-up', 'active' => ! $waitingOnly && $label === 'warm', 'url' => $tabUrl(['label' => 'warm', 'waiting' => null]), 'color' => 'text-amber-600 bg-amber-50'],
                ['key' => 'all', 'label' => 'In the queue', 'icon' => 'users', 'active' => ! $waitingOnly && $label === 'all', 'url' => $tabUrl(['label' => null, 'waiting' => null]), 'color' => 'text-blue-600 bg-blue-50'],
            ];
        @endphp
        @foreach ($cards as $card)
            <a href="{{ $card['url'] }}" class="card p-4 flex items-center gap-3 transition-colors {{ $card['active'] ? 'ring-2 ring-blue-500' : 'hover:border-gray-200' }}">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $card['color'] }}">
                    <x-icon :name="$card['icon']" class="h-5 w-5" />
                </div>
                <div class="min-w-0">
                    <p class="text-lg font-bold text-gray-800 leading-tight">{{ $counts[$card['key']] }}</p>
                    <p class="text-xs text-gray-500 truncate">{{ $card['label'] }}</p>
                </div>
            </a>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <!-- Queue -->
        <div class="lg:col-span-5 xl:col-span-4">
            <div class="card overflow-hidden">
                <div class="flex items-center gap-1 border-b border-gray-100 px-2 pt-2 overflow-x-auto">
                    @php
                        $tabs = [['all', 'All'], ['waiting', 'Needs reply'], ['hot', 'Hot'], ['warm', 'Warm'], ['cold', 'Cold']];
                    @endphp
                    @foreach ($tabs as [$value, $text])
                        @php
                            $active = $value === 'waiting' ? $waitingOnly : ($value === 'all' ? ($label === 'all' && ! $waitingOnly) : ($label === $value && ! $waitingOnly));
                        @endphp
                        <a href="{{ $tabUrl($value === 'waiting' ? ['label' => null, 'waiting' => 1] : ['label' => $value, 'waiting' => null]) }}"
                           class="whitespace-nowrap rounded-t-lg px-3 py-2 text-sm font-medium border-b-2 -mb-px transition-colors {{ $active ? 'border-blue-600 text-blue-700' : 'border-transparent text-gray-500 hover:text-gray-800' }}">
                            {{ $text }}
                            @if ($value !== 'all')
                                <span class="ml-1 text-xs {{ $active ? 'text-blue-500' : 'text-gray-400' }}">{{ $counts[$value] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>

                <form method="GET" action="{{ route('leads.hot') }}" class="p-3 border-b border-gray-100 space-y-2">
                    @if ($label !== 'all')<input type="hidden" name="label" value="{{ $label }}">@endif
                    @if ($waitingOnly)<input type="hidden" name="waiting" value="1">@endif
                    <div class="relative">
                        <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                        <input type="text" name="q" value="{{ $search }}" placeholder="Search name, phone, email…" class="input-field pl-10 text-sm py-2">
                    </div>
                    <div class="flex items-center gap-2">
                        <select name="source" class="input-field text-sm py-2 flex-1">
                            <option value="">All sources</option>
                            @foreach ($sources as $key => $name)
                                <option value="{{ $key }}" {{ $source === $key ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn-primary btn-sm">Go</button>
                        @if ($search !== '' || $source !== '' || $label !== 'all' || $waitingOnly)
                            <a href="{{ route('leads.hot') }}" class="btn-secondary btn-sm">Reset</a>
                        @endif
                    </div>
                </form>

                <ul class="divide-y divide-gray-100 max-h-[760px] overflow-y-auto">
                    @forelse ($paginator as $lead)
                        @php
                            $scoreLabel = $lead->scoreLabel();
                            $isSelected = $selected && $selected->id === $lead->id;
                            $lastMessage = $lead->getAttribute('last_message');
                            $waiting = (bool) $lead->getAttribute('waiting');
                        @endphp
                        <li>
                            <a href="{{ $leadUrl($lead) }}" class="block px-4 py-3 transition-colors hover:bg-gray-50 {{ $isSelected ? 'bg-blue-50/70' : '' }}">
                                <div class="flex items-start gap-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gray-100 text-sm font-semibold text-gray-600">
                                        {{ strtoupper(substr((string) $lead->name, 0, 1) ?: '?') }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="truncate text-sm font-semibold text-gray-800">{{ $lead->name ?: 'Unnamed lead' }}</p>
                                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-bold uppercase tracking-wide ring-1 {{ $tone[$scoreLabel] }}">
                                                {{ $scoreLabel }} · {{ $lead->lead_score }}
                                            </span>
                                        </div>
                                        <p class="truncate text-xs text-gray-500">
                                            {{ $lead->phone ?: ($lead->email ?: 'No contact') }} · {{ $sources[$lead->source] ?? $lead->source }} · {{ $lead->stage?->name ?? 'No stage' }}
                                        </p>
                                        @if ($lastMessage)
                                            <p class="mt-1 truncate text-xs {{ $waiting ? 'font-medium text-orange-600' : 'text-gray-500' }}">
                                                {{ $waiting ? 'Needs your reply:' : ($lastMessage->is_bot_response ? 'AI agent:' : 'You:') }}
                                                {{ $lastMessage->content }}
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            </a>
                        </li>
                    @empty
                        <li class="p-4">
                            <x-empty-state icon="flame" title="Nothing in this queue" message="Leads appear here when they message you on WhatsApp or are marked hot." action="{{ route('leads.index') }}" actionLabel="Go to all leads" actionIcon="users" />
                        </li>
                    @endforelse
                </ul>

                @if ($paginator->hasPages())
                    <div class="border-t border-gray-100 px-4 py-3 text-sm">
                        {{ $paginator->links() }}
                    </div>
                @else
                    <div class="border-t border-gray-100 px-4 py-3 text-xs text-gray-500">{{ $paginator->total() }} {{ \Illuminate\Support\Str::plural('lead', $paginator->total()) }} in this view</div>
                @endif
            </div>
        </div>

        <!-- Detail -->
        <div class="lg:col-span-7 xl:col-span-8">
            @if ($selected)
                @php
                    $scoreLabel = $selected->scoreLabel();
                    $reasons = (array) ($selected->score_reasons ?? []);
                    $conversation = $selected->getAttribute('conversation');
                    $waiting = (bool) $selected->getAttribute('waiting');
                    $info = [
                        ['Owner', $selected->assignedUser?->name ?? 'Unassigned'],
                        ['Stage', $selected->stage?->name ?? '—'],
                        ['Deal value', $selected->deal_value ? '₹' . number_format((float) $selected->deal_value) : '—'],
                        ['Created', $selected->created_at?->format('d M Y') ?? '—'],
                        ['Email', $selected->email ?: '—'],
                        ['City', $selected->city ?: '—'],
                        ['Priority', ucfirst((string) ($selected->priority ?? 'normal'))],
                        ['WhatsApp number', $conversation?->whatsappAccount?->display_name ?: ($conversation?->whatsappAccount?->phone_number ?: '—')],
                    ];
                @endphp
                <div class="card overflow-hidden">
                    <!-- Lead header -->
                    <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-3 border-b border-gray-100 p-5">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-semibold text-gray-800">{{ $selected->name ?: 'Unnamed lead' }}</h3>
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-bold uppercase tracking-wide ring-1 {{ $tone[$scoreLabel] }}">{{ $scoreLabel }} · {{ $selected->lead_score }}</span>
                                @if ($waiting)
                                    <span class="rounded-full bg-orange-50 px-2 py-0.5 text-[11px] font-semibold text-orange-700 ring-1 ring-orange-200">Waiting for a reply</span>
                                @endif
                            </div>
                            <p class="mt-1 text-sm text-gray-500">
                                {{ $selected->phone ?: 'No phone' }}@if ($selected->city) · {{ $selected->city }}@endif · {{ $sources[$selected->source] ?? $selected->source }}
                            </p>
                            @if ($reasons)
                                <div class="mt-2 flex flex-wrap gap-1">
                                    @foreach ($reasons as $reason)
                                        <span class="rounded-md bg-gray-50 px-1.5 py-0.5 text-[11px] text-gray-500">{{ $reason }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <form method="POST" action="{{ route('leads.hot.stage', $selected) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <select name="pipeline_stage_id" onchange="this.form.submit()" class="input-field text-sm py-1.5 pr-8 min-w-[150px]">
                                    @foreach ($stages as $stage)
                                        <option value="{{ $stage->id }}" {{ (int) $stage->id === (int) $selected->pipeline_stage_id ? 'selected' : '' }}>{{ $stage->name }}</option>
                                    @endforeach
                                </select>
                            </form>
                            <a href="{{ route('leads.show', $selected) }}" class="btn-secondary btn-sm flex items-center gap-1">
                                <x-icon name="external-link" class="h-4 w-4 inline" /> Open lead
                            </a>
                        </div>
                    </div>

                    <!-- Lead facts -->
                    <dl class="grid grid-cols-2 md:grid-cols-4 gap-x-4 gap-y-3 border-b border-gray-100 p-5">
                        @foreach ($info as [$labelText, $value])
                            <div class="min-w-0">
                                <dt class="text-xs font-bold uppercase tracking-wider text-gray-400">{{ $labelText }}</dt>
                                <dd class="mt-0.5 truncate text-sm text-gray-800">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    <!-- Conversation -->
                    <div class="p-5">
                        <h4 class="mb-3 text-xs font-bold uppercase tracking-wider text-gray-400">Conversation</h4>

                        @if ($conversation)
                            <div class="max-h-[420px] space-y-2 overflow-y-auto pr-1">
                                @forelse ($timeline as $item)
                                    @if ($item->kind === 'activity')
                                        <p class="text-center text-[11px] text-gray-400">{{ $item->time?->format('d M, H:i') }} · {{ $item->text }}</p>
                                    @else
                                        <div class="flex {{ $item->kind === 'inbound' ? 'justify-start' : 'justify-end' }}">
                                            <div class="max-w-[78%] rounded-2xl px-3.5 py-2 text-sm {{ $item->kind === 'inbound' ? 'rounded-bl-md bg-gray-100 text-gray-800' : 'rounded-br-md bg-blue-600 text-white' }}">
                                                <p class="whitespace-pre-line break-words">{{ $item->text }}</p>
                                                <p class="mt-1 text-[10px] {{ $item->kind === 'inbound' ? 'text-gray-500' : 'text-blue-100' }}">
                                                    {{ $item->time?->format('d M, H:i') }} · {{ $item->by }}
                                                </p>
                                            </div>
                                        </div>
                                    @endif
                                @empty
                                    <p class="text-sm text-gray-500">No messages yet.</p>
                                @endforelse
                            </div>

                            <!-- Composer -->
                            <div class="mt-5 border-t border-gray-100 pt-4" x-data="hotLeadComposer()" data-draft-url="{{ route('leads.hot.draft', $selected) }}">
                                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400">Reply on WhatsApp</h4>
                                    <span class="text-[11px] {{ $windowOpen ? 'text-green-600' : 'text-amber-600' }}">
                                        @if ($lastInboundAt)
                                            Last message {{ $lastInboundAt->diffForHumans() }} ·
                                        @endif
                                        {{ $windowOpen ? 'free text allowed' : 'outside the 24-hour window, WhatsApp may reject free text' }}
                                    </span>
                                </div>
                                <form method="POST" action="{{ route('leads.hot.reply', $selected) }}" class="space-y-3">
                                    @csrf
                                    <textarea x-model="text" name="message" rows="4" maxlength="4096" required class="input-field text-sm" placeholder="Write a reply, or let AI draft one for you to edit…"></textarea>
                                    <p x-show="error" x-text="error" x-cloak class="text-xs text-red-600"></p>
                                    <div class="flex items-center justify-between gap-2">
                                        <button type="button" @click="draftReply()" :disabled="drafting" class="btn-secondary btn-sm flex items-center gap-1 disabled:opacity-50">
                                            <x-icon name="sparkles" class="h-4 w-4 inline" />
                                            <span x-text="drafting ? 'Drafting…' : 'Draft with AI'">Draft with AI</span>
                                        </button>
                                        <button type="submit" :disabled="text.trim() === ''" class="btn-primary btn-sm flex items-center gap-1 disabled:opacity-50">
                                            <x-icon name="send" class="h-4 w-4 inline" /> Send on WhatsApp
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @else
                            <x-empty-state icon="message-circle" title="No WhatsApp conversation yet" message="This lead was marked hot by hand. Open the lead to call, email or add a note." action="{{ route('leads.show', $selected) }}" actionLabel="Open lead" actionIcon="external-link" />
                        @endif
                    </div>
                </div>
            @else
                <div class="card p-6">
                    <x-empty-state icon="flame" title="No lead selected" message="Pick a lead from the queue to read the conversation and reply." action="{{ route('leads.create') }}" actionLabel="Add a lead" actionIcon="plus" />
                </div>
            @endif
        </div>
    </div>

@push('scripts')
<script>
    function hotLeadComposer() {
        return {
            drafting: false,
            error: '',
            text: '',
            async draftReply() {
                if (this.drafting) {
                    return;
                }
                this.drafting = true;
                this.error = '';
                try {
                    const response = await fetch(this.$root.dataset.draftUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: '{}',
                    });
                    const data = await response.json();
                    if (!response.ok || !data.ok) {
                        this.error = data.error || 'Could not draft a reply. Please write one yourself.';
                        return;
                    }
                    this.text = data.draft;
                    this.$nextTick(() => this.$root.querySelector('textarea').focus());
                } catch (error) {
                    this.error = 'Network error while drafting. Please try again.';
                } finally {
                    this.drafting = false;
                }
            },
        };
    }
</script>
@endpush
</x-app-layout>
