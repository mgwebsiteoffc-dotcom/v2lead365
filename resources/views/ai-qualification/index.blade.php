<x-app-layout>
    <x-slot:title>AI Agent — Qualification settings</x-slot:title>

    @php
        $tabs = [
            'qualification' => ['label' => 'Qualification', 'icon' => 'sparkles'],
            'knowledge' => ['label' => 'Knowledge base', 'icon' => 'book-open', 'count' => $knowledge['sources']],
            'questions' => ['label' => 'Questions', 'icon' => 'help-circle', 'count' => $settings->questions->count()],
            'tone' => ['label' => 'Tone & handover', 'icon' => 'message-circle'],
            'simulator' => ['label' => 'Live simulator', 'icon' => 'play'],
        ];
        $toneOf = fn (string $status) => match ($status) {
            'ready' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'failed' => 'bg-red-50 text-red-700 ring-red-200',
            'indexing' => 'bg-blue-50 text-blue-700 ring-blue-200',
            default => 'bg-amber-50 text-amber-700 ring-amber-200',
        };
    @endphp

    @include('partials.ai-not-enabled', ['aiFeature' => 'AI qualification replies, scoring and the simulator'])
    @include('partials.ai-low-balance', ['aiFeature' => 'AI qualification replies, scoring and the simulator'])

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h2 class="page-title"><x-icon name="sparkles" class="h-4 w-4 inline text-blue-600" /> AI Agent — Qualification settings</h2>
            <p class="text-gray-500 text-sm">Teach the AI your business once. It chats with every new lead on WhatsApp in seconds, asks your questions and hands hot leads to your reps.</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="badge {{ $settings->status ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">{{ $settings->status ? 'AI active' : 'AI paused' }}</span>
            <button type="submit" form="qualification-form" class="btn-primary btn-sm">Save settings</button>
        </div>
    </div>

    {{-- One Alpine scope for the tab bar and every panel below (the form and the simulator included). --}}
    <div x-data="{ tab: @js($tab) }">
    {{-- Tabs --}}
    <div class="card p-1.5 mb-6 flex flex-wrap gap-1">
        @foreach ($tabs as $key => $t)
            <button type="button" @click="tab = '{{ $key }}'"
                    class="flex items-center gap-2 px-3.5 py-2 rounded-lg text-sm font-medium transition-colors"
                    :class="tab === '{{ $key }}' ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100'">
                <x-icon :name="$t['icon']" class="h-4 w-4" /> {{ $t['label'] }}
                @if (!empty($t['count']))<span class="text-xs opacity-80">({{ $t['count'] }})</span>@endif
            </button>
        @endforeach
    </div>

    <form id="qualification-form" method="POST" action="{{ route('ai-qualification.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- ================= Qualification ================= --}}
        <div x-show="tab === 'qualification'" x-cloak class="grid lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-4">
                <div class="card p-5">
                    <h3 class="text-base font-semibold text-gray-800 mb-1">Automatically chat &amp; qualify new leads on WhatsApp</h3>
                    <p class="text-gray-500 text-sm mb-4">Switch on the channels the agent should answer. It uses the WhatsApp Business number connected under WhatsApp settings.</p>
                    <div class="grid sm:grid-cols-2 gap-3">
                        @php
                            $triggers = [
                                ['key' => 'trigger_meta_ads', 'icon' => 'facebook', 'title' => 'Meta Lead Ads', 'desc' => 'Trigger within seconds of a form fill'],
                                ['key' => 'trigger_website', 'icon' => 'popup', 'title' => 'Website popups & forms', 'desc' => 'Entry / exit-intent popup leads'],
                                ['key' => 'trigger_whatsapp_ads', 'icon' => 'megaphone', 'title' => 'WhatsApp Ads (CTWA)', 'desc' => 'Lead lands directly in the WhatsApp chat'],
                                ['key' => 'trigger_imported', 'icon' => 'download', 'title' => 'Imported / old leads (revival)', 'desc' => 'Re-qualify with a 3-question mini-flow'],
                            ];
                        @endphp
                        @foreach ($triggers as $t)
                            <label class="flex items-start gap-3 p-3.5 rounded-xl border border-gray-200 cursor-pointer hover:border-blue-300 transition-colors">
                                <input type="checkbox" name="{{ $t['key'] }}" value="1" {{ $settings->{$t['key']} ? 'checked' : '' }} class="mt-1 h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                <span class="flex items-start gap-3 min-w-0">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600"><x-icon :name="$t['icon']" class="h-4 w-4" /></span>
                                    <span class="min-w-0"><b class="block text-sm font-semibold text-gray-800">{{ $t['title'] }}</b><small class="block text-xs text-gray-500 mt-0.5">{{ $t['desc'] }}</small></span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="card p-5">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-base font-semibold text-gray-800">Recent leads the agent will handle</h3>
                        <a href="{{ route('leads.hot') }}" class="text-sm font-medium text-blue-600 hover:underline">Open hot leads</a>
                    </div>
                    <div class="divide-y divide-gray-100">
                        @forelse ($recentLeads as $lead)
                            <div class="flex items-center gap-3 py-2.5">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-50 text-xs font-semibold text-blue-600 uppercase">{{ substr($lead->name ?? 'L', 0, 1) }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-gray-800 truncate">@include('partials.lead-link', ['lead' => $lead, 'class' => 'text-sm text-gray-800'])</p>
                                    <p class="text-xs text-gray-500 truncate">{{ $lead->source_label ?? $lead->source ?? 'Lead' }} · {{ $lead->created_at?->diffForHumans() }}</p>
                                </div>
                                @php $score = (int) ($lead->lead_score ?? 0); @endphp
                                <span class="badge {{ $score >= 70 ? 'bg-red-50 text-red-700' : ($score >= 40 ? 'bg-amber-50 text-amber-700' : 'bg-gray-50 text-gray-600') }}">{{ $score }} {{ $score >= 70 ? 'HOT' : ($score >= 40 ? 'WARM' : 'COLD') }}</span>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500 py-3">No leads yet. The agent starts with the first one that arrives.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="space-y-4">
                <div class="card p-5">
                    <h3 class="text-base font-semibold text-gray-800 mb-3">Knowledge at a glance</h3>
                    <div class="grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-lg bg-gray-50 p-3"><p class="text-xl font-bold text-gray-800">{{ $knowledge['sources'] }}</p><p class="text-[11px] text-gray-500">sources</p></div>
                        <div class="rounded-lg bg-gray-50 p-3"><p class="text-xl font-bold text-gray-800">{{ $knowledge['ready'] }}</p><p class="text-[11px] text-gray-500">indexed</p></div>
                        <div class="rounded-lg bg-gray-50 p-3"><p class="text-xl font-bold text-gray-800">{{ $knowledge['chunks'] }}</p><p class="text-[11px] text-gray-500">chunks</p></div>
                    </div>
                    <p class="text-xs text-gray-500 mt-3">The AI answers <b>only</b> from your knowledge base — it never invents a price.</p>
                    <button type="button" @click="tab = 'knowledge'" class="btn-secondary btn-sm w-full mt-3">Add knowledge</button>
                </div>
                <div class="card p-5">
                    <h3 class="text-base font-semibold text-gray-800 mb-2">How it works</h3>
                    <ol class="space-y-2 text-sm text-gray-600">
                        <li class="flex gap-2"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-blue-600 text-[11px] font-bold text-white">1</span> A lead arrives from an ad, form or WhatsApp.</li>
                        <li class="flex gap-2"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-blue-600 text-[11px] font-bold text-white">2</span> The agent answers from your knowledge base and asks your questions one by one.</li>
                        <li class="flex gap-2"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-blue-600 text-[11px] font-bold text-white">3</span> Budget and timeline the lead mentions are saved on the lead; a stated budget adds to the score.</li>
                        <li class="flex gap-2"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-blue-600 text-[11px] font-bold text-white">4</span> At score ≥ {{ $settings->hot_threshold }} (or on a handover phrase) the lead goes to the hot queue and the rep is notified.</li>
                    </ol>
                </div>
            </div>
        </div>

        {{-- ================= Knowledge base ================= --}}
        <div x-show="tab === 'knowledge'" x-cloak class="space-y-5">
            <div class="grid md:grid-cols-3 gap-4">
                <form method="POST" action="{{ route('ai-qualification.sources.store') }}" enctype="multipart/form-data" class="card p-4">
                    @csrf
                    <input type="hidden" name="type" value="pdf">
                    <p class="text-sm font-semibold text-gray-800 mb-2"><x-icon name="file-text" class="h-4 w-4 inline text-blue-600" /> Upload PDF / brochure</p>
                    <label class="block text-xs text-gray-500 mb-1">Title</label>
                    <input type="text" name="title" required placeholder="Price list — Koregaon Park" class="w-full rounded-lg border-gray-300 text-sm mb-2">
                    <label class="block text-xs text-gray-500 mb-1">File (PDF, DOCX, TXT)</label>
                    <input type="file" name="file" required accept=".pdf,.doc,.docx,.txt" class="w-full text-xs text-gray-600 file:mr-2 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-blue-700 mb-3">
                    <button type="submit" class="btn-primary btn-sm w-full">Upload &amp; index</button>
                </form>
                <form method="POST" action="{{ route('ai-qualification.sources.store') }}" class="card p-4">
                    @csrf
                    <input type="hidden" name="type" value="faq">
                    <p class="text-sm font-semibold text-gray-800 mb-2"><x-icon name="help-circle" class="h-4 w-4 inline text-blue-600" /> Add FAQ / notes</p>
                    <label class="block text-xs text-gray-500 mb-1">Title</label>
                    <input type="text" name="title" required placeholder="EMI, possession, loan FAQs" class="w-full rounded-lg border-gray-300 text-sm mb-2">
                    <label class="block text-xs text-gray-500 mb-1">Questions &amp; answers (one per line)</label>
                    <textarea name="content" rows="3" required placeholder="Q: When is possession?&#10;A: December 2026" class="w-full rounded-lg border-gray-300 text-sm mb-3"></textarea>
                    <button type="submit" class="btn-primary btn-sm w-full">Add &amp; index</button>
                </form>
                <form method="POST" action="{{ route('ai-qualification.sources.store') }}" class="card p-4">
                    @csrf
                    <input type="hidden" name="type" value="website">
                    <p class="text-sm font-semibold text-gray-800 mb-2"><x-icon name="globe" class="h-4 w-4 inline text-blue-600" /> Crawl website URL</p>
                    <label class="block text-xs text-gray-500 mb-1">Title</label>
                    <input type="text" name="title" required placeholder="Company website" class="w-full rounded-lg border-gray-300 text-sm mb-2">
                    <label class="block text-xs text-gray-500 mb-1">URL</label>
                    <input type="url" name="source_url" required placeholder="https://your-business.in" class="w-full rounded-lg border-gray-300 text-sm mb-3">
                    <button type="submit" class="btn-primary btn-sm w-full">Crawl &amp; index</button>
                </form>
            </div>

            <div class="card overflow-hidden">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500">
                        <tr><th class="px-4 py-3 text-left">Source</th><th class="px-4 py-3 text-left">Type</th><th class="px-4 py-3 text-left">Status</th><th class="px-4 py-3 text-left">Chunks</th><th class="px-4 py-3 text-right">Actions</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($sources as $source)
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-gray-800">{{ $source->title }}</p>
                                    @if ($source->error_message)<p class="text-xs text-red-600 mt-0.5">{{ \Illuminate\Support\Str::limit($source->error_message, 90) }}</p>@endif
                                </td>
                                <td class="px-4 py-3 text-gray-500 uppercase text-xs">{{ $source->type }}</td>
                                <td class="px-4 py-3"><span class="badge ring-1 {{ $toneOf($source->status) }}">{{ ucfirst($source->status) }}</span></td>
                                <td class="px-4 py-3 text-gray-600">{{ $source->chunk_count }}</td>
                                <td class="px-4 py-3 text-right">
                                    @if ($source->status === 'failed')
                                        <form method="POST" action="{{ route('ai-qualification.sources.retry', $source) }}" class="inline">{{ method_field('POST') }}@csrf<button class="text-blue-600 hover:underline mr-3">Retry</button></form>
                                    @endif
                                    <form method="POST" action="{{ route('ai-qualification.sources.destroy', $source) }}" class="inline" onsubmit="return confirm('Remove this knowledge source?')">{{ method_field('DELETE') }}@csrf<button class="text-red-600 hover:underline">Delete</button></form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">No knowledge yet. Add your price list and FAQs so the AI can answer questions.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ================= Questions ================= --}}
        <div x-show="tab === 'questions'" x-cloak class="grid lg:grid-cols-5 gap-6">
            <div class="lg:col-span-3 card p-5">
                <h3 class="text-base font-semibold text-gray-800 mb-1">Questions asked one-by-one on WhatsApp</h3>
                <p class="text-gray-500 text-sm mb-4">Use buttons in chat where possible. Max recommended: 8.</p>
                <ol class="space-y-2">
                    @foreach ($settings->questions as $i => $q)
                        <li class="flex items-start gap-3 p-3 rounded-xl border border-gray-200">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-blue-600 text-[11px] font-bold text-white">{{ $i + 1 }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-gray-800">{{ $q->question }}</p>
                                <p class="text-xs text-gray-500 mt-0.5">{{ $q->type === 'choice' ? 'Buttons: ' . implode(' · ', $q->options ?? []) : ucfirst($q->type) . ' answer' }}</p>
                            </div>
                            <form method="POST" action="{{ route('ai-qualification.questions.destroy', $q) }}">{{ method_field('DELETE') }}@csrf<button class="text-gray-400 hover:text-red-600" title="Remove"><x-icon name="trash" class="h-4 w-4" /></button></form>
                        </li>
                    @endforeach
                </ol>
                <form method="POST" action="{{ route('ai-qualification.questions.store') }}" class="mt-5 grid sm:grid-cols-[1fr_2fr_2fr_auto] gap-2 items-end">
                    @csrf
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Type</label>
                        <select name="type" x-data="{ type: 'choice' }" x-model="type" class="w-full rounded-lg border-gray-300 text-sm">
                            <option value="choice">Choice (buttons)</option><option value="text">Text</option><option value="number">Number</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Question</label>
                        <input type="text" name="question" required placeholder="What is your budget range?" class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Options (comma separated, for choice)</label>
                        <input type="text" name="options" placeholder="Under 50L, 50L – 80L, 80L+" class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <button type="submit" class="btn-primary btn-sm whitespace-nowrap"><x-icon name="plus" class="h-4 w-4 inline" /> Add</button>
                </form>
            </div>
            <div class="lg:col-span-2 space-y-4">
                <div class="card p-5">
                    <h3 class="text-base font-semibold text-gray-800 mb-1">Starters</h3>
                    <p class="text-gray-500 text-sm mb-3">Replace the questions with a set for your industry, then edit the wording. New businesses start with their own industry's set automatically.</p>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($starters as $key => $s)
                            <form method="POST" action="{{ route('ai-qualification.starter', $key) }}" class="contents">@csrf
                                <button type="submit" class="p-3 rounded-xl border text-left transition-colors {{ $key === $industryKey ? 'border-blue-300 bg-blue-50 hover:border-blue-400' : 'border-gray-200 hover:border-blue-300' }}" onclick="return confirm('Replace the current questions with the {{ $s['label'] }} set?')">
                                    <b class="block text-sm font-semibold text-gray-800">{{ $s['label'] }}@if ($key === $industryKey) <span class="ml-1 badge bg-blue-100 text-blue-700">your industry</span>@endif</b>
                                    <small class="text-xs text-gray-500">{{ count($s['questions']) }} questions</small>
                                </button>
                            </form>
                        @endforeach
                    </div>
                </div>
                <div class="card p-5 text-sm text-gray-600">
                    <p class="font-semibold text-gray-800 mb-1">Tips that raise reply rates</p>
                    <ul class="list-disc pl-4 space-y-1 text-xs">
                        <li>Start with a question the lead can answer with one tap.</li>
                        <li>Ask budget early — it is worth +25 intent points.</li>
                        <li>End with a booking question (visit / demo / trial).</li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- ================= Tone & handover ================= --}}
        <div x-show="tab === 'tone'" x-cloak class="grid lg:grid-cols-2 gap-6">
            <div class="card p-5 space-y-4">
                <h3 class="text-base font-semibold text-gray-800">Tone, language &amp; handover</h3>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1">Conversation language</label>
                        <select name="language" class="w-full rounded-lg border-gray-300 text-sm">
                            <option value="auto" {{ $settings->language === 'auto' ? 'selected' : '' }}>Auto-detect (English / Hinglish / Hindi)</option>
                            <option value="en" {{ $settings->language === 'en' ? 'selected' : '' }}>English</option>
                            <option value="hinglish" {{ $settings->language === 'hinglish' ? 'selected' : '' }}>Hinglish</option>
                            <option value="hi" {{ $settings->language === 'hi' ? 'selected' : '' }}>Hindi</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1">Tone</label>
                        <select name="tone" class="w-full rounded-lg border-gray-300 text-sm">
                            <option value="friendly" {{ $settings->tone === 'friendly' ? 'selected' : '' }}>Friendly</option>
                            <option value="professional" {{ $settings->tone === 'professional' ? 'selected' : '' }}>Professional</option>
                            <option value="sales" {{ $settings->tone === 'sales' ? 'selected' : '' }}>Sales</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1">Hot-lead threshold — hand to a rep at score ≥ <b x-text="threshold"></b></label>
                    <input type="range" name="hot_threshold" min="40" max="95" step="5" value="{{ $settings->hot_threshold }}" x-data="{ threshold: {{ $settings->hot_threshold }} }" x-model="threshold" class="w-full accent-blue-600">
                    <div class="flex justify-between text-[11px] text-gray-400"><span>40 · Warm</span><span>70 · Hot (recommended)</span><span>90</span></div>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1">Booking link (offered for a demo / site visit)</label>
                    <input type="url" name="booking_url" value="{{ old('booking_url', $settings->booking_url) }}" placeholder="https://cal.com/your-business" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1">Instant handover if the lead says (comma or line separated)</label>
                    <textarea name="handover_phrases" rows="2" class="w-full rounded-lg border-gray-300 text-sm">{{ implode(', ', $settings->handover_phrases ?: ['call me', 'human se baat karo', 'price batao', 'stop']) }}</textarea>
                </div>
                <label class="flex items-center gap-3 text-sm text-gray-700">
                    <input type="checkbox" name="status" value="1" {{ $settings->status ? 'checked' : '' }} class="h-4 w-4 rounded border-gray-300 text-blue-600"> AI qualification is active on this workspace
                </label>
            </div>
            <div class="card p-5">
                <h3 class="text-base font-semibold text-gray-800 mb-2">What the agent does with these</h3>
                <div class="rounded-xl bg-gray-50 p-4 text-sm text-gray-700 leading-relaxed">
                    <p class="mb-2">Replies in <b>{{ ['auto' => 'the lead\'s language', 'en' => 'English', 'hi' => 'Hindi', 'hinglish' => 'Hinglish'][$settings->language] }}</b>, in a <b>{{ $settings->tone }}</b> tone.</p>
                    <p class="mb-2">Asks your {{ $settings->questions->count() }} questions one at a time and saves the budget and timeline the lead mentions.</p>
                    <p class="mb-2">Hands over to a rep when the score reaches <b>{{ $settings->hot_threshold }}</b>, or immediately on: <span class="text-gray-800">{{ implode(' · ', $settings->handover_phrases ?: []) }}</span>.</p>
                    <p>After a handover the lead sits at the top of <a href="{{ route('leads.hot') }}" class="text-blue-600 hover:underline">Hot leads</a> with the full chat and an AI-drafted reply.</p>
                </div>
            </div>
        </div>
    </form>

    {{-- ================= Simulator ================= --}}
    <div x-show="tab === 'simulator'" x-cloak
         x-data="{
            messages: [{ from: 'ai', text: 'Hi! Thanks for your enquiry. I can help you with prices, availability and booking a visit. Which option are you looking for?' }],
            input: '', busy: false, score: 0, signals: [], error: null,
            send() {
                const text = this.input.trim(); if (!text || this.busy) return;
                this.messages.push({ from: 'lead', text }); this.input = ''; this.busy = true; this.error = null;
                fetch('{{ route('ai-qualification.simulate') }}', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify({ message: text, history: this.messages.filter(m => m.from === 'lead').slice(-6).map(m => ({ from: 'lead', text: m.text })) }) })
                .then(r => r.json().then(data => ({ ok: r.ok, data })))
                .then(({ ok, data }) => { if (!ok) { this.error = data.error || 'The simulator could not answer.'; return; } this.messages.push({ from: 'ai', text: data.reply }); this.score = data.score; this.signals = data.signals; })
                .catch(() => { this.error = 'Network error — please try again.'; })
                .finally(() => { this.busy = false; });
            },
            reset() { this.messages = [{ from: 'ai', text: 'Hi! Thanks for your enquiry. I can help you with prices, availability and booking a visit. Which option are you looking for?' }]; this.score = 0; this.signals = []; this.error = null; }
         }"
         class="grid lg:grid-cols-5 gap-6">
        <div class="lg:col-span-3 card overflow-hidden">
            <div class="flex items-center gap-3 px-4 py-3 border-b border-gray-100 bg-gray-50">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-blue-600 text-white"><x-icon name="sparkles" class="h-4 w-4" /></span>
                <div class="min-w-0"><p class="text-sm font-semibold text-gray-800">{{ auth()->user()->getBusinessOwner()?->name ?? 'Your business' }} · AI assistant</p><p class="text-[11px] text-emerald-600">Simulator · answers come from your knowledge base</p></div>
                <button type="button" @click="reset()" class="ml-auto text-xs font-medium text-gray-500 hover:text-gray-800"><x-icon name="sync" class="h-3.5 w-3.5 inline" /> Reset</button>
            </div>
            <div class="p-4 space-y-3 min-h-[320px]" x-ref="chat">
                <template x-for="(m, i) in messages" :key="i">
                    <div :class="m.from === 'lead' ? 'flex justify-end' : 'flex justify-start'">
                        <div :class="m.from === 'lead' ? 'bg-blue-600 text-white rounded-2xl rounded-br-md' : 'bg-gray-100 text-gray-800 rounded-2xl rounded-bl-md'" class="max-w-[78%] px-4 py-2.5 text-sm leading-relaxed whitespace-pre-line" x-text="m.text"></div>
                    </div>
                </template>
                <div x-show="busy" x-cloak class="flex justify-start"><div class="bg-gray-100 rounded-2xl rounded-bl-md px-4 py-2.5 text-sm text-gray-500">Typing…</div></div>
                <p x-show="error" x-cloak x-text="error" class="text-sm text-red-600"></p>
            </div>
            <form class="flex items-center gap-2 p-3 border-t border-gray-100" @submit.prevent="send()">
                <input x-model="input" type="text" placeholder="Chat as a lead — try “price kya hai?”" class="flex-1 rounded-full border-gray-300 text-sm px-4 py-2">
                <button type="submit" class="btn-primary btn-sm" :disabled="busy">Send</button>
            </form>
        </div>
        <div class="lg:col-span-2 space-y-4">
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">AI score</p>
                <div class="flex items-end gap-2 mt-1"><p class="text-4xl font-bold text-gray-800" x-text="score"></p><span class="text-sm text-gray-500 mb-1">/ 100</span></div>
                <div class="h-2 rounded-full bg-gray-100 mt-2 overflow-hidden"><div class="h-full rounded-full bg-blue-600 transition-all" :style="'width:' + score + '%'"></div></div>
                <div class="mt-3 h-[7.5rem] overflow-y-auto border border-dashed border-gray-200 rounded-lg p-3 text-xs text-gray-600 space-y-1.5">
                    <template x-for="(s, i) in signals" :key="i"><p class="flex items-start gap-1.5"><x-icon name="plus" class="h-3 w-3 mt-0.5 shrink-0 text-emerald-600" /><span x-text="s"></span></p></template>
                    <p x-show="signals.length === 0" class="text-gray-400">Start chatting to see scoring…</p>
                </div>
                <p class="text-[11px] text-gray-400 mt-3">Handed to a rep at ≥ {{ $settings->hot_threshold }}. Each simulator turn is billed like a real AI turn (platform key) — a few paise.</p>
            </div>
            <div class="card p-4 text-xs text-gray-600">
                <p class="font-semibold text-gray-800 text-sm mb-1">Try asking</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach(['Price kya hai?', 'What is the EMI for 80L?', 'Is parking included?', 'Saturday ko visit kar sakta hoon?', 'Call me'] as $s)
                        <button type="button" @click="input = '{{ $s }}'; send()" class="px-2.5 py-1 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-700">{{ $s }}</button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    </div>
</x-app-layout>
