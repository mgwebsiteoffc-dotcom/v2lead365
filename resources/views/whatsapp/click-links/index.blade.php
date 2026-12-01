@extends('layouts.app')
@section('title', 'WhatsApp click-to-ads')
@section('page-title', 'WhatsApp click-to-ads')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <div class="mb-2 inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span> WhatsApp lead attribution
            </div>
            <h2 class="text-2xl font-bold tracking-tight text-gray-900">Turn WhatsApp clicks into trackable leads</h2>
            <p class="mt-1 max-w-3xl text-sm text-gray-500">Create click-to-chat links for ads and landing pages. Incoming enquiries are saved to your lead pipeline with WhatsApp tags, campaign details and UTMs.</p>
        </div>
        <a href="{{ route('leads.index', ['source' => 'whatsapp']) }}" class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50">
            View WhatsApp leads <span class="ml-2">→</span>
        </a>
    </div>

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        @foreach([
            ['label' => 'Tracked links', 'value' => $stats['links'], 'tone' => 'text-gray-900', 'icon' => '↗'],
            ['label' => 'Active', 'value' => $stats['active'], 'tone' => 'text-emerald-700', 'icon' => '●'],
            ['label' => 'WhatsApp clicks', 'value' => number_format($stats['clicks']), 'tone' => 'text-blue-700', 'icon' => '⇢'],
            ['label' => 'Matched to leads', 'value' => number_format($stats['captured']), 'tone' => 'text-violet-700', 'icon' => '✓'],
        ] as $stat)
            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-400">{{ $stat['label'] }}</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-gray-50 text-sm font-bold {{ $stat['tone'] }}">{{ $stat['icon'] }}</span>
                </div>
                <p class="mt-3 text-2xl font-bold {{ $stat['tone'] }}">{{ $stat['value'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)]">
        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-5 py-4 sm:px-6">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-600">New tracker</p>
                <h3 class="mt-1 text-lg font-bold text-gray-900">Create a WhatsApp link</h3>
                <p class="mt-1 text-sm text-gray-500">One link per ad, campaign, landing page or channel.</p>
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
                        <input id="phone_number" name="phone_number" value="{{ old('phone_number') }}" required inputmode="tel" placeholder="+91 98765 43210" class="input-field">
                        <p class="mt-1 text-xs text-gray-400">Include country code, e.g. +91.</p>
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
                    <p class="mt-1 text-xs text-gray-400">A small matching reference is appended to the message and hidden from the saved conversation.</p>
                </div>
                <div>
                    <label for="tags" class="mb-1.5 block text-sm font-semibold text-gray-700">Lead tags</label>
                    <input id="tags" name="tags" value="{{ old('tags') }}" maxlength="500" placeholder="real-estate, diwali-offer, priority" class="input-field">
                    <p class="mt-1 text-xs text-gray-400">Comma-separated. The lead is also tagged <strong>whatsapp</strong> automatically.</p>
                </div>
                <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-emerald-600/15 transition hover:-translate-y-0.5 hover:bg-emerald-700">
                    Create tracked link <span aria-hidden="true">→</span>
                </button>
            </form>
        </section>

        <section class="space-y-4">
            <div class="rounded-2xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-5 sm:p-6">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-emerald-600 text-xl text-white">✳</span>
                    <div>
                        <h3 class="font-bold text-gray-900">How attribution works</h3>
                        <ol class="mt-3 space-y-2.5 text-sm leading-6 text-gray-600">
                            <li><span class="mr-2 font-bold text-emerald-700">01</span>Use this link on your website, ad destination or campaign button.</li>
                            <li><span class="mr-2 font-bold text-emerald-700">02</span>Add standard query parameters such as <code class="rounded bg-white px-1.5 py-0.5 text-xs text-gray-700">utm_source</code> and <code class="rounded bg-white px-1.5 py-0.5 text-xs text-gray-700">utm_campaign</code>.</li>
                            <li><span class="mr-2 font-bold text-emerald-700">03</span>When the visitor sends a WhatsApp message, Lead365 matches the click and creates or updates the lead.</li>
                        </ol>
                    </div>
                </div>
                <div class="mt-4 rounded-xl border border-emerald-100 bg-white/80 p-3 text-xs leading-5 text-gray-500">
                    Native Meta click-to-WhatsApp Ads are also supported: when Meta includes an ad referral in the inbound webhook, Lead365 stores the ad ID and referral metadata on the lead.
                </div>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-gray-400">Example UTM URL</p>
                <p class="mt-2 break-all font-mono text-xs leading-5 text-gray-600">?utm_source=facebook&amp;utm_medium=paid_social&amp;utm_campaign=diwali_2026&amp;utm_content=video_a</p>
                <p class="mt-2 text-xs text-gray-400">UTM values are carried onto the lead along with the link's campaign name and tags.</p>
            </div>
        </section>
    </div>

    <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        <div class="flex flex-col gap-2 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h3 class="font-bold text-gray-900">Your tracked links</h3>
                <p class="mt-1 text-sm text-gray-500">Copy a link into your campaign. Paused links stop redirecting to WhatsApp.</p>
            </div>
            <span class="inline-flex w-fit items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">{{ $links->total() }} total</span>
        </div>

        @forelse($links as $link)
            @php $shareUrl = route('whatsapp-click.redirect', $link->slug); @endphp
            <article class="border-b border-gray-100 p-5 last:border-0 sm:p-6">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h4 class="font-bold text-gray-900">{{ $link->name }}</h4>
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $link->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">{{ $link->is_active ? 'Active' : 'Paused' }}</span>
                        </div>
                        <p class="mt-1 text-sm text-gray-500">+{{ $link->phone_number }} @if($link->campaign_name)<span class="mx-1 text-gray-300">·</span>{{ $link->campaign_name }}@endif</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach($link->tags ?? [] as $tag)
                                <span class="rounded-md bg-violet-50 px-2 py-1 text-[11px] font-medium text-violet-700">{{ $tag }}</span>
                            @endforeach
                        </div>
                        <div class="mt-4 flex flex-col gap-2 sm:flex-row" x-data="{ copied: false }">
                            <input type="text" readonly value="{{ $shareUrl }}" x-ref="shareUrl" aria-label="Tracked WhatsApp URL for {{ $link->name }}" class="min-w-0 flex-1 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 font-mono text-xs text-gray-600 focus:border-emerald-400 focus:outline-none">
                            <button type="button" @click="navigator.clipboard.writeText($refs.shareUrl.value).then(() => { copied = true; setTimeout(() => copied = false, 1600) })" class="rounded-xl bg-gray-900 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-gray-700">
                                <span x-text="copied ? 'Copied!' : 'Copy link'"></span>
                            </button>
                        </div>
                    </div>
                    <div class="flex items-center gap-4 lg:justify-end">
                        <div class="text-center">
                            <p class="text-lg font-bold text-gray-900">{{ number_format($link->clicks_count) }}</p>
                            <p class="text-[11px] text-gray-400">clicks</p>
                        </div>
                        <div class="text-center">
                            <p class="text-lg font-bold text-emerald-700">{{ number_format($link->captured_leads_count) }}</p>
                            <p class="text-[11px] text-gray-400">lead matches</p>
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
            </article>
        @empty
            <div class="px-6 py-14 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-2xl">↗</div>
                <p class="mt-4 font-bold text-gray-900">No tracked WhatsApp links yet</p>
                <p class="mt-1 text-sm text-gray-500">Create one above to start matching ad clicks with WhatsApp enquiries.</p>
            </div>
        @endforelse

        @if($links->hasPages())
            <div class="border-t border-gray-100 px-5 py-4 sm:px-6">{{ $links->links() }}</div>
        @endif
    </section>
</div>
@endsection
