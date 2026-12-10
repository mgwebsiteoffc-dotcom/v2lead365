<x-app-layout>
    <x-slot:title>WhatsApp click-to-ads</x-slot:title>

    @php
        $ranges = [
            ['key' => '7', 'label' => '7 days'],
            ['key' => '30', 'label' => '30 days'],
            ['key' => '90', 'label' => '90 days'],
            ['key' => 'all', 'label' => 'All time'],
        ];
        $inr = fn ($amount) => '₹' . number_format((float) $amount, ((float) $amount) > 0 && fmod((float) $amount, 1.0) !== 0.0 ? 2 : 0);
        $pct = fn ($value) => $value === null ? '—' : $value . '%';
    @endphp

    <div class="space-y-6">
        {{-- ============================================================
            HEADER + PERIOD
        ============================================================ --}}
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <div class="mb-2 inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                    <x-icon name="whatsapp" class="h-3.5 w-3.5" /> WhatsApp lead attribution
                </div>
                <h2 class="text-xl font-bold tracking-tight text-gray-900">Click-to-WhatsApp ads</h2>
                <p class="mt-1 max-w-3xl text-sm leading-6 text-gray-500">
                    Run native Meta click-to-WhatsApp ads or any tracked <code class="rounded bg-gray-100 px-1 py-0.5 text-xs">wa.me</code> link. Every inbound chat is saved to your pipeline as a lead tagged
                    <strong class="text-gray-700">whatsapp</strong>, with the campaign, ad and UTM detail attached, so you can see which ads bring deals, not just chats.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex rounded-xl border border-gray-200 bg-white p-1" role="group" aria-label="Period">
                    @foreach ($ranges as $r)
                        <a href="{{ route('whatsapp-click-links.index', ['range' => $r['key']]) }}"
                           class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ $range['key'] === $r['key'] ? 'bg-gray-900 text-white' : 'text-gray-600 hover:bg-gray-50' }}"
                           aria-current="{{ $range['key'] === $r['key'] ? 'page' : 'false' }}">{{ $r['label'] }}</a>
                    @endforeach
                </div>
                <a href="{{ route('leads.index', ['source' => 'whatsapp']) }}" class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    View WhatsApp leads <span class="ml-2" aria-hidden="true">→</span>
                </a>
                @if (Route::has('whatsapp-ads.create'))
                    <a href="{{ route('whatsapp-ads.create') }}" class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
                        <x-icon name="megaphone" class="mr-2 h-4 w-4" /> Run a WhatsApp ad
                    </a>
                @endif
            </div>
        </div>

        {{-- ============================================================
            READINESS
        ============================================================ --}}
        @php
            $checks = [
                [
                    'ok' => $readiness['connected'],
                    'title' => 'WhatsApp Business number',
                    'detail' => $readiness['connected'] ? ($readiness['phone'] ?: 'Connected for your workspace') : 'No WhatsApp number connected yet. Chats cannot be matched until one is.',
                ],
                [
                    'ok' => $readiness['webhook'],
                    'title' => 'Inbound webhook',
                    'detail' => $readiness['webhook']
                        ? 'Inbound chats reach Lead365 and are matched to clicks and ads.'
                        : ($readiness['connected'] ? 'Webhook is not registered for the connected number.' : 'Configured together with the WhatsApp number.'),
                ],
                [
                    'ok' => $readiness['active_links'] > 0,
                    'title' => 'Tracked links',
                    'detail' => $readiness['active_links'] > 0 ? $readiness['active_links'] . ' active link' . ($readiness['active_links'] === 1 ? '' : 's') . '.' : 'Create your first tracked link below.',
                ],
            ];
        @endphp
        <div class="grid gap-3 sm:grid-cols-3">
            @foreach ($checks as $check)
                <div class="flex items-start gap-3 rounded-2xl border p-4 {{ $check['ok'] ? 'border-emerald-100 bg-emerald-50/40' : 'border-amber-100 bg-amber-50/40' }}">
                    <span class="mt-0.5 flex h-6 w-6 flex-none items-center justify-center rounded-full {{ $check['ok'] ? 'bg-emerald-600 text-white' : 'bg-amber-400 text-white' }}">
                        <x-icon :name="$check['ok'] ? 'check' : 'bell'" class="h-3.5 w-3.5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-gray-900">{{ $check['title'] }}</p>
                        <p class="text-xs leading-5 text-gray-600">{{ $check['detail'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- ============================================================
            FUNNEL
        ============================================================ --}}
        @php
            $steps = [
                ['label' => 'Link clicks', 'value' => number_format($funnel['clicks']), 'hint' => 'Tracked link visits in this period', 'note' => $stats['clicks'] . ' all time', 'tone' => 'text-blue-700'],
                ['label' => 'WhatsApp enquiries', 'value' => number_format($funnel['enquiries']), 'hint' => 'New leads from WhatsApp chats', 'note' => $pct($funnel['click_to_enquiry']) . ' of clicks', 'tone' => 'text-emerald-700'],
                ['label' => 'Won deals', 'value' => number_format($funnel['won']), 'hint' => 'Enquiries now in a won stage', 'note' => $pct($funnel['enquiry_to_won']) . ' of enquiries', 'tone' => 'text-violet-700'],
                ['label' => 'Deal value', 'value' => $inr($funnel['value']), 'hint' => 'From won WhatsApp enquiries', 'note' => $funnel['tracked_enquiries'] . ' tracked · ' . $funnel['ad_enquiries'] . ' native ads', 'tone' => 'text-gray-900'],
            ];
        @endphp
        <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-gray-400">Funnel · {{ $range['label'] }}</p>
                    <h3 class="mt-1 text-base font-semibold text-gray-900">From ad click to won deal</h3>
                </div>
                <p class="text-xs text-gray-400">Counts leads created in the period; "won" is their current stage.</p>
            </div>

            <ol class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($steps as $i => $step)
                    <li class="relative rounded-2xl border border-gray-100 bg-gray-50/60 p-4">
                        <div class="flex items-center justify-between">
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-white text-xs font-extrabold text-gray-500 shadow-sm">{{ $i + 1 }}</span>
                            @if (! $loop->last)
                                <x-icon name="arrow-right" class="hidden h-4 w-4 text-gray-300 xl:block xl:absolute xl:-right-[18px] xl:top-1/2 xl:z-10 xl:-translate-y-1/2 xl:rounded-full xl:bg-white xl:p-0.5" />
                            @endif
                        </div>
                        <p class="mt-3 text-2xl font-bold {{ $step['tone'] }}">{{ $step['value'] }}</p>
                        <p class="text-sm font-semibold text-gray-800">{{ $step['label'] }}</p>
                        <p class="mt-1 text-xs leading-5 text-gray-500">{{ $step['hint'] }}</p>
                        <p class="mt-2 text-[11px] font-semibold uppercase tracking-wider text-gray-400">{{ $step['note'] }}</p>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- ============================================================
            CREATE LINK + SETUP GUIDE
        ============================================================ --}}
        <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)]">
            <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-100 px-5 py-4 sm:px-6">
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-600">New tracker</p>
                    <h3 class="mt-1 text-base font-semibold text-gray-900">Create a tracked WhatsApp link</h3>
                    <p class="mt-1 text-sm text-gray-500">One link per ad set, campaign, landing page or channel. Add UTM parameters to the URL for full attribution.</p>
                </div>

                <form method="POST" action="{{ route('whatsapp-click-links.store') }}" class="space-y-4 p-5 sm:p-6">
                    @csrf
                    <div>
                        <label for="name" class="mb-1.5 block text-sm font-semibold text-gray-700">Link name</label>
                        <input id="name" name="name" value="{{ old('name') }}" required maxlength="120" placeholder="e.g. Diwali home tour ad" class="input-field">
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="phone_number" class="mb-1.5 block text-sm font-semibold text-gray-700">WhatsApp number</label>
                            <input id="phone_number" name="phone_number" value="{{ old('phone_number', $defaultPhone) }}" required inputmode="tel" placeholder="+91 98765 43210" class="input-field">
                            <p class="mt-1 text-xs text-gray-400">Include country code, e.g. +91. @if($defaultPhone) Prefilled from your connected number.@endif</p>
                        </div>
                        <div>
                            <label for="campaign_name" class="mb-1.5 block text-sm font-semibold text-gray-700">Campaign name</label>
                            <input id="campaign_name" name="campaign_name" value="{{ old('campaign_name') }}" maxlength="160" placeholder="Diwali 2026 · North India" class="input-field">
                            <p class="mt-1 text-xs text-gray-400">Saved on the lead as campaign attribution.</p>
                        </div>
                    </div>
                    <div>
                        <label for="message" class="mb-1.5 block text-sm font-semibold text-gray-700">Prefilled WhatsApp message</label>
                        <textarea id="message" name="message" rows="3" required maxlength="1000" placeholder="Hi, I saw your ad and would like to know more." class="input-field">{{ old('message', 'Hi, I saw your ad and would like to know more.') }}</textarea>
                        <p class="mt-1 text-xs text-gray-400">A short <code class="rounded bg-gray-100 px-1">Ref: L365-XXXXXXXX</code> line is appended automatically so the first reply can be matched to this click. It is hidden from the saved conversation.</p>
                    </div>
                    <div>
                        <label for="tags" class="mb-1.5 block text-sm font-semibold text-gray-700">Lead tags</label>
                        <input id="tags" name="tags" value="{{ old('tags') }}" maxlength="500" placeholder="real-estate, diwali-offer, priority" class="input-field">
                        <p class="mt-1 text-xs text-gray-400">Comma-separated. The lead is also tagged <strong>whatsapp</strong> automatically.</p>
                    </div>
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-emerald-600/15 transition hover:bg-emerald-700">
                        Create tracked link <span aria-hidden="true">→</span>
                    </button>
                </form>
            </section>

            <section x-data="{ tab: 'native' }" class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-100 px-5 py-4 sm:px-6">
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-600">Ads Manager setup</p>
                    <h3 class="mt-1 text-base font-semibold text-gray-900">Two ways to run click-to-WhatsApp ads</h3>
                    <div class="mt-3 inline-flex rounded-xl bg-gray-100 p-1" role="tablist">
                        <button type="button" role="tab" :aria-selected="tab === 'native'" @click="tab = 'native'"
                                class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                                :class="tab === 'native' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-700'">
                            Native Meta ad
                        </button>
                        <button type="button" role="tab" :aria-selected="tab === 'link'" @click="tab = 'link'"
                                class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                                :class="tab === 'link' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-700'">
                            Tracked link (any channel)
                        </button>
                    </div>
                </div>

                <div class="p-5 sm:p-6">
                    <div x-show="tab === 'native'" x-cloak>
                        <p class="text-sm leading-6 text-gray-600">Meta opens WhatsApp straight from the ad and sends the ad's details with the first message. Lead365 reads that referral, so no link is needed.</p>
                        <ol class="mt-4 space-y-3 text-sm leading-6 text-gray-600">
                            <li class="flex gap-3"><span class="font-bold text-emerald-700">01</span><span>In Ads Manager create a campaign with objective <strong class="text-gray-800">Engagement</strong> (or Sales) and conversion location <strong class="text-gray-800">WhatsApp</strong>.</span></li>
                            <li class="flex gap-3"><span class="font-bold text-emerald-700">02</span><span>Select the WhatsApp Business number connected to Lead365{{ $readiness['phone'] ? ' (' . $readiness['phone'] . ')' : '' }}.</span></li>
                            <li class="flex gap-3"><span class="font-bold text-emerald-700">03</span><span>Write the pre-filled message the customer sends, e.g. <em>"Hi, I'm interested in the Diwali offer."</em></span></li>
                            <li class="flex gap-3"><span class="font-bold text-emerald-700">04</span><span>At the ad level add <strong class="text-gray-800">URL parameters</strong>: <code class="rounded bg-gray-100 px-1 py-0.5 text-xs">utm_source=facebook&amp;utm_medium=whatsapp&amp;utm_campaign=diwali_2026&amp;utm_content=video_a</code>. Meta passes them along with the referral.</span></li>
                            <li class="flex gap-3"><span class="font-bold text-emerald-700">05</span><span>Publish. Each chat becomes a lead tagged <strong class="text-gray-800">whatsapp</strong> + <strong class="text-gray-800">click-to-whatsapp</strong> with ad ID, headline and UTMs, listed under <em>Native ad performance</em> below.</span></li>
                        </ol>
                    </div>

                    <div x-show="tab === 'link'" x-cloak>
                        <p class="text-sm leading-6 text-gray-600">Use a tracked link wherever a tap opens WhatsApp: your website, Google Ads, SMS, email or a printed QR code.</p>
                        <ol class="mt-4 space-y-3 text-sm leading-6 text-gray-600">
                            <li class="flex gap-3"><span class="font-bold text-emerald-700">01</span><span>Create a tracked link on the left and copy its URL.</span></li>
                            <li class="flex gap-3"><span class="font-bold text-emerald-700">02</span><span>Add UTM parameters with the builder below so every lead carries its source.</span></li>
                            <li class="flex gap-3"><span class="font-bold text-emerald-700">03</span><span>Use the final URL as the ad destination, button link or QR code content.</span></li>
                            <li class="flex gap-3"><span class="font-bold text-emerald-700">04</span><span>Lead365 appends a short <code class="rounded bg-gray-100 px-1 py-0.5 text-xs">Ref</code> to the pre-filled message and matches the first reply to the click. The lead gets the click's UTMs, campaign and tags.</span></li>
                        </ol>

                        {{-- UTM builder --}}
                        <div class="mt-5 rounded-2xl border border-gray-100 bg-gray-50/70 p-4"
                             x-data="{
                                 channel: 'facebook',
                                 campaign: '',
                                 content: '',
                                 copied: false,
                                 get medium() { return ({ facebook: 'paid_social', instagram: 'paid_social', google: 'cpc', website: 'organic', sms: 'sms', email: 'email' })[this.channel] || 'referral'; },
                                 get base() { const el = document.getElementById('utm-link-select'); return el && el.value ? el.value : ''; },
                                 get params() { const p = { utm_source: this.channel, utm_medium: this.medium }; if (this.campaign.trim()) p.utm_campaign = this.campaign.trim(); if (this.content.trim()) p.utm_content = this.content.trim(); return new URLSearchParams(p).toString(); },
                                 get url() { if (!this.base) return ''; return this.base + (this.base.includes('?') ? '&' : '?') + this.params; },
                             }">
                            <p class="text-xs font-bold uppercase tracking-[0.18em] text-gray-400">UTM link builder</p>
                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="utm-link-select" class="mb-1 block text-xs font-semibold text-gray-600">Tracked link</label>
                                    <select id="utm-link-select" class="input-field text-sm">
                                        <option value="">Choose a link…</option>
                                        @foreach ($links as $link)
                                            <option value="{{ route('whatsapp-click.redirect', $link->slug) }}">{{ $link->name }}{{ $link->campaign_name ? ' · ' . $link->campaign_name : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="utm-channel" class="mb-1 block text-xs font-semibold text-gray-600">Channel (utm_source)</label>
                                    <select id="utm-channel" x-model="channel" class="input-field text-sm">
                                        <option value="facebook">facebook · paid_social</option>
                                        <option value="instagram">instagram · paid_social</option>
                                        <option value="google">google · cpc</option>
                                        <option value="website">website · organic</option>
                                        <option value="sms">sms · sms</option>
                                        <option value="email">email · email</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="utm-campaign" class="mb-1 block text-xs font-semibold text-gray-600">utm_campaign</label>
                                    <input id="utm-campaign" type="text" x-model="campaign" placeholder="diwali_2026" class="input-field text-sm">
                                </div>
                                <div>
                                    <label for="utm-content" class="mb-1 block text-xs font-semibold text-gray-600">utm_content (ad / placement)</label>
                                    <input id="utm-content" type="text" x-model="content" placeholder="video_a" class="input-field text-sm">
                                </div>
                            </div>
                            <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                                <input type="text" readonly :value="url || 'Create and choose a tracked link to build the URL.'" aria-label="Final tracked URL with UTM parameters" class="min-w-0 flex-1 rounded-xl border border-gray-200 bg-white px-3 py-2 font-mono text-xs text-gray-700">
                                <button type="button" :disabled="! url" @click="navigator.clipboard.writeText(url).then(() => { copied = true; setTimeout(() => copied = false, 1600) })"
                                        class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-bold text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50">
                                    <span x-text="copied ? 'Copied!' : 'Copy URL'"></span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        {{-- ============================================================
            TRACKED LINKS
        ============================================================ --}}
        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="flex flex-col gap-2 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h3 class="font-bold text-gray-900">Your tracked links</h3>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ $stats['links'] }} link{{ $stats['links'] === 1 ? '' : 's' }} · {{ $stats['active'] }} active · {{ number_format($stats['clicks']) }} clicks and {{ number_format($stats['captured']) }} matched leads all time.
                        Metrics per link are for {{ $range['label'] }}.
                    </p>
                </div>
                <span class="inline-flex w-fit items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">{{ $links->total() }} total</span>
            </div>

            @forelse ($links as $link)
                @php
                    $shareUrl = route('whatsapp-click.redirect', $link->slug);
                    $row = $periodStats[(int) $link->id] ?? ['clicks' => 0, 'enquiries' => 0, 'won' => 0, 'value' => 0.0, 'last_click_at' => null];
                    $conv = $row['clicks'] > 0 ? round($row['enquiries'] / $row['clicks'] * 100, 1) . '%' : '—';
                    $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&margin=12&data=' . urlencode($shareUrl);
                @endphp
                <article class="border-b border-gray-100 p-5 last:border-0 sm:p-6" x-data="{ qr: false, copied: false }">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h4 class="font-bold text-gray-900">{{ $link->name }}</h4>
                                <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $link->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">{{ $link->is_active ? 'Active' : 'Paused' }}</span>
                                @if ($row['last_click_at'])
                                    <span class="text-[11px] text-gray-400">last click {{ $row['last_click_at']->diffForHumans() }}</span>
                                @endif
                            </div>
                            <p class="mt-1 text-sm text-gray-500">+{{ $link->phone_number }}@if($link->campaign_name)<span class="mx-1 text-gray-300">·</span>{{ $link->campaign_name }}@endif</p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <span class="rounded-md bg-emerald-50 px-2 py-1 text-[11px] font-medium text-emerald-700">whatsapp</span>
                                @foreach ($link->tags ?? [] as $tag)
                                    <span class="rounded-md bg-violet-50 px-2 py-1 text-[11px] font-medium text-violet-700">{{ $tag }}</span>
                                @endforeach
                            </div>
                            <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                                <input type="text" readonly value="{{ $shareUrl }}" x-ref="shareUrl" aria-label="Tracked WhatsApp URL for {{ $link->name }}" class="min-w-0 flex-1 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 font-mono text-xs text-gray-700">
                                <div class="flex gap-2">
                                    <button type="button" @click="navigator.clipboard.writeText($refs.shareUrl.value).then(() => { copied = true; setTimeout(() => copied = false, 1600) })" class="flex-1 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-bold text-gray-700 hover:bg-gray-50 sm:flex-none">
                                        <span x-text="copied ? 'Copied!' : 'Copy link'"></span>
                                    </button>
                                    <button type="button" @click="qr = true" class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-bold text-gray-700 hover:bg-gray-50 sm:flex-none">
                                        <x-icon name="qr" class="h-4 w-4" /> QR
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-end gap-5 lg:justify-end">
                            <div class="text-center">
                                <p class="text-lg font-bold text-gray-900">{{ number_format($row['clicks']) }}</p>
                                <p class="text-[11px] text-gray-400">clicks</p>
                            </div>
                            <div class="text-center">
                                <p class="text-lg font-bold text-emerald-700">{{ number_format($row['enquiries']) }}</p>
                                <p class="text-[11px] text-gray-400">enquiries</p>
                            </div>
                            <div class="text-center">
                                <p class="text-lg font-bold text-violet-700">{{ number_format($row['won']) }}</p>
                                <p class="text-[11px] text-gray-400">won · {{ $inr($row['value']) }}</p>
                            </div>
                            <div class="text-center">
                                <p class="text-lg font-bold text-gray-900">{{ $conv }}</p>
                                <p class="text-[11px] text-gray-400">click → enquiry</p>
                            </div>
                            <div class="flex gap-2">
                                <form method="POST" action="{{ route('whatsapp-click-links.toggle', $link) }}">
                                    @csrf @method('PATCH')
                                    <button class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50">{{ $link->is_active ? 'Pause' : 'Resume' }}</button>
                                </form>
                                <form method="POST" action="{{ route('whatsapp-click-links.destroy', $link) }}" onsubmit="return confirm('Delete this tracked link and its click history?')">
                                    @csrf @method('DELETE')
                                    <button class="rounded-lg border border-red-100 px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50">Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    {{-- QR modal --}}
                    <div x-show="qr" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4" @click.self="qr = false" @keydown.escape.window="qr = false" role="dialog" aria-modal="true" aria-label="QR code for {{ $link->name }}">
                        <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-600">QR code</p>
                                    <h4 class="mt-1 font-bold text-gray-900">{{ $link->name }}</h4>
                                </div>
                                <button type="button" @click="qr = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700" aria-label="Close">
                                    <x-icon name="x" class="h-5 w-5" />
                                </button>
                            </div>
                            <div class="mt-4 flex justify-center rounded-2xl border border-gray-100 bg-gray-50 p-4">
                                <img src="{{ $qrUrl }}" alt="QR code that opens WhatsApp for {{ $link->name }}" width="240" height="240" class="h-56 w-56" loading="lazy">
                            </div>
                            <p class="mt-3 break-all text-center font-mono text-xs text-gray-500">{{ $shareUrl }}</p>
                            <div class="mt-4 flex gap-2">
                                <a href="{{ $qrUrl }}" download="lead365-qr-{{ $link->slug }}.png" class="flex-1 rounded-xl border border-gray-200 px-4 py-2 text-center text-xs font-bold text-gray-700 hover:bg-gray-50">Download PNG</a>
                                <a href="https://wa.me/{{ $link->phone_number }}" target="_blank" rel="noopener" class="flex-1 rounded-xl bg-emerald-600 px-4 py-2 text-center text-xs font-bold text-white hover:bg-emerald-700">Test on WhatsApp</a>
                            </div>
                            <p class="mt-3 text-center text-[11px] text-gray-400">Print it on flyers, packaging or store fronts. Each scan is tracked like a click.</p>
                        </div>
                    </div>
                </article>
            @empty
                <div class="px-6 py-14 text-center">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600"><x-icon name="whatsapp" class="h-7 w-7" /></div>
                    <p class="mt-4 font-bold text-gray-900">No tracked WhatsApp links yet</p>
                    <p class="mt-1 text-sm text-gray-500">Create one above to start matching ad clicks with WhatsApp enquiries.</p>
                </div>
            @endforelse

            @if ($links->hasPages())
                <div class="border-t border-gray-100 px-5 py-4 sm:px-6">{{ $links->links() }}</div>
            @endif
        </section>

        {{-- ============================================================
            NATIVE CLICK-TO-WHATSAPP AD PERFORMANCE
        ============================================================ --}}
        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-5 py-4 sm:px-6">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-gray-400">Native Meta ads</p>
                <h3 class="mt-1 font-bold text-gray-900">Click-to-WhatsApp ad performance</h3>
                <p class="mt-1 text-sm text-gray-500">Built from the ad referral Meta sends with each chat: one row per ad, for {{ $range['label'] }}.</p>
            </div>

            @if (! empty($ads))
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-5 py-3 sm:px-6">Ad</th>
                                <th class="px-3 py-3">Campaign</th>
                                <th class="px-3 py-3 text-right">Enquiries</th>
                                <th class="px-3 py-3 text-right">Won</th>
                                <th class="px-3 py-3 text-right">Value</th>
                                <th class="px-3 py-3 text-right">Win rate</th>
                                <th class="px-5 py-3 text-right sm:px-6">Last chat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($ads as $ad)
                                <tr class="hover:bg-gray-50/60">
                                    <td class="px-5 py-3 sm:px-6">
                                        <p class="font-semibold text-gray-900">{{ $ad['headline'] !== '' ? \Illuminate\Support\Str::limit($ad['headline'], 70) : ($ad['ad_id'] ? 'Ad '.$ad['ad_id'] : 'Click-to-WhatsApp ad') }}</p>
                                        @if ($ad['body'] !== '')
                                            <p class="mt-0.5 text-xs text-gray-500">{{ \Illuminate\Support\Str::limit($ad['body'], 90) }}</p>
                                        @endif
                                        <p class="mt-0.5 font-mono text-[11px] text-gray-400">
                                            @if ($ad['ad_id'])ad {{ $ad['ad_id'] }}@endif
                                            @if ($ad['utm_content'])<span class="{{ $ad['ad_id'] ? 'ml-2' : '' }}">{{ $ad['utm_content'] }}</span>@endif
                                        </p>
                                    </td>
                                    <td class="px-3 py-3 text-gray-600">
                                        {{ $ad['campaign'] !== '' ? $ad['campaign'] : '—' }}
                                        @if ($ad['utm_campaign'] && $ad['utm_campaign'] !== $ad['campaign'])
                                            <p class="text-xs text-gray-400">{{ $ad['utm_campaign'] }}</p>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-right font-semibold text-emerald-700">{{ number_format($ad['enquiries']) }}</td>
                                    <td class="px-3 py-3 text-right font-semibold text-violet-700">{{ number_format($ad['won']) }}</td>
                                    <td class="px-3 py-3 text-right text-gray-900">{{ $inr($ad['value']) }}</td>
                                    <td class="px-3 py-3 text-right text-gray-600">{{ $ad['enquiries'] > 0 ? round($ad['won'] / $ad['enquiries'] * 100, 1) . '%' : '—' }}</td>
                                    <td class="px-5 py-3 text-right text-xs text-gray-400 sm:px-6">{{ $ad['last_at'] ? $ad['last_at']->diffForHumans() : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-gray-100 px-5 py-3 text-xs text-gray-400 sm:px-6">
                    {{ number_format($funnel['ad_enquiries']) }} native-ad enquiries in this period. Open
                    <a href="{{ route('leads.index', ['source' => 'whatsapp']) }}" class="font-semibold text-emerald-700 hover:underline">WhatsApp leads</a> to follow up.
                </div>
            @else
                <div class="px-6 py-12 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-gray-50 text-gray-400"><x-icon name="megaphone" class="h-6 w-6" /></div>
                    <p class="mt-3 font-bold text-gray-900">No native click-to-WhatsApp ad chats yet</p>
                    <p class="mt-1 max-w-xl mx-auto text-sm text-gray-500">When Meta includes the ad referral with an inbound message, each ad appears here with enquiries, won deals and value. Follow the <strong>Native Meta ad</strong> steps above, or use a tracked link for any other channel.</p>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
