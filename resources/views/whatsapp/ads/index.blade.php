<x-app-layout>
    <x-slot:title>WhatsApp campaigns</x-slot:title>

    @php
        $money = fn ($amount, string $currency = 'INR') => ($currency === 'INR' ? '₹' : $currency . ' ') . number_format((float) $amount, ((float) $amount) > 0 && fmod((float) $amount, 1.0) !== 0.0 ? 2 : 0);
        $num = fn ($value) => number_format((float) $value);
        $pct = fn ($value) => $value === null ? '—' : $value . '%';
        $currency = $campaigns->first()?->currency ?? 'INR';
        $spend = (float) ($totals->spend ?? 0);
        $conversations = (int) ($totals->conversations ?? 0);
        $clicks = (int) ($totals->clicks ?? 0);
        $impressions = (int) ($totals->impressions ?? 0);
        $cpc = $conversations > 0 ? $spend / $conversations : null;
        $convRate = $clicks > 0 ? round($conversations / $clicks * 100, 1) : null;
        $ctr = $impressions > 0 ? round($clicks / $impressions * 100, 2) : null;

        $checks = [
            ['ok' => $readiness['page'], 'title' => 'Facebook Page connected', 'detail' => $readiness['page'] ? 'Pages from Integrations → Meta are available.' : 'Connect the Page that owns the WhatsApp number.', 'url' => route('meta.index'), 'cta' => 'Connect'],
            ['ok' => $readiness['token'], 'title' => 'Ads permission granted', 'detail' => $readiness['token'] ? 'The Page token can create ads.' : 'Reconnect Facebook and allow ads_management + pages_manage_ads.', 'url' => route('meta.connect'), 'cta' => 'Reconnect'],
            ['ok' => $readiness['ad_account'], 'title' => 'Ad account available', 'detail' => $readiness['ad_account'] ? collect($readiness['accounts'])->where('usable', true)->pluck('name')->implode(', ') : 'No usable ad account found for this Facebook user. Create one in Business Manager or ask for access.', 'url' => route('meta.index'), 'cta' => 'Check'],
            ['ok' => $readiness['whatsapp'], 'title' => 'WhatsApp number linked to the Page', 'detail' => $readiness['whatsapp'] ? ('Chats open on ' . ($readiness['whatsapp_phone'] ?: 'your WhatsApp Business number') . '.') : 'Connect your WhatsApp Business number (Integrations → WhatsApp → Your number) and link it to the Page in Meta Business Manager.', 'url' => route('whatsapp-business.index'), 'cta' => 'Connect number'],
        ];
    @endphp

    <div class="space-y-6">
        {{-- ============================================================
            HEADER
        ============================================================ --}}
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <div class="mb-2 inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                    <x-icon name="megaphone" class="h-3.5 w-3.5" /> Ads · click to WhatsApp + Google lead forms
                </div>
                <h2 class="text-xl font-bold tracking-tight text-gray-900">WhatsApp campaigns</h2>
                <p class="mt-1 max-w-3xl text-sm leading-6 text-gray-500">
                    Create, publish and monitor click-to-WhatsApp ads without leaving Lead365. Each campaign is built on your connected Facebook Page and ad account,
                    sends customers straight into a WhatsApp chat with your business, and reports spend, clicks and conversations next to the leads it produced.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="post" action="{{ $syncAllUrl }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        <x-icon name="sync" class="mr-2 h-4 w-4" /> Refresh from Meta
                    </button>
                </form>
                <a href="{{ $createUrl }}" class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
                    <x-icon name="plus" class="mr-2 h-4 w-4" /> Create campaign
                </a>
            </div>
        </div>

        {{-- ============================================================
            READINESS
        ============================================================ --}}
        @unless ($readiness['ready'])
            <div class="rounded-2xl border border-amber-200 bg-amber-50/70 p-5">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-semibold text-amber-900">Before you can publish, finish these {{ collect($checks)->where('ok', false)->count() }} step{{ collect($checks)->where('ok', false)->count() === 1 ? '' : 's' }}</h3>
                    <span class="text-xs text-amber-700">You can still save a campaign as a draft.</span>
                </div>
                <ol class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                    @foreach ($checks as $index => $check)
                        <li class="rounded-xl border p-3 {{ $check['ok'] ? 'border-emerald-200 bg-white' : 'border-amber-200 bg-white' }}">
                            <div class="flex items-start gap-2">
                                <span class="mt-0.5 flex h-5 w-5 flex-shrink-0 items-center justify-center rounded-full text-[11px] font-bold {{ $check['ok'] ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                    @if ($check['ok'])<x-icon name="check" class="h-3 w-3" />@else{{ $index + 1 }}@endif
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-gray-800">{{ $check['title'] }}</p>
                                    <p class="mt-0.5 text-xs leading-5 text-gray-500">{{ $check['detail'] }}</p>
                                    @if (! $check['ok'])
                                        <a href="{{ $check['url'] }}" class="mt-1.5 inline-block text-xs font-semibold text-blue-700 hover:underline">{{ $check['cta'] }} →</a>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        @endunless

        {{-- ============================================================
            KPI CARDS
        ============================================================ --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-6">
            @php
                $cards = [
                    ['label' => 'Campaigns', 'value' => $num($totals->total ?? 0), 'hint' => ($totals->active ?? 0) . ' active · ' . ($totals->errors ?? 0) . ' need attention', 'icon' => 'megaphone', 'tone' => 'blue'],
                    ['label' => 'Spend', 'value' => $money($spend, $currency), 'hint' => 'As reported by Meta', 'icon' => 'indian-rupee', 'tone' => 'violet'],
                    ['label' => 'Impressions', 'value' => $num($impressions), 'hint' => 'CTR ' . $pct($ctr), 'icon' => 'eye', 'tone' => 'gray'],
                    ['label' => 'Clicks', 'value' => $num($clicks), 'hint' => 'People tapped “Send WhatsApp message”', 'icon' => 'arrow-up-right', 'tone' => 'blue'],
                    ['label' => 'Conversations', 'value' => $num($conversations), 'hint' => 'Chats started · ' . $pct($convRate) . ' of clicks', 'icon' => 'whatsapp', 'tone' => 'emerald'],
                    ['label' => 'Cost / conversation', 'value' => $cpc === null ? '—' : $money($cpc, $currency), 'hint' => 'Spend ÷ conversations', 'icon' => 'target', 'tone' => 'amber'],
                ];
            @endphp
            @foreach ($cards as $card)
                <div class="card p-5">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium text-gray-500">{{ $card['label'] }}</p>
                        <span class="rounded-lg bg-gray-100 p-1.5 text-gray-500"><x-icon :name="$card['icon']" class="h-4 w-4" /></span>
                    </div>
                    <p class="mt-2 text-xl font-bold tracking-tight text-gray-900 sm:text-2xl">{{ $card['value'] }}</p>
                    <p class="mt-1 text-xs text-gray-400">{{ $card['hint'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- ============================================================
            GOOGLE LEAD-FORM ADS (next to WhatsApp campaigns)
        ============================================================ --}}
        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4">
                <div>
                    <h3 class="text-sm font-semibold text-gray-900">Google lead-form ads</h3>
                    <p class="text-xs text-gray-500">Leads from Google Ads lead forms land in the same pipeline as WhatsApp ads — by webhook and by the 15-minute sync.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $googleAds['connected'] ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">
                        {{ $googleAds['connected'] ? 'Connected' . ($googleAds['account'] ? ' · ' . $googleAds['account'] : '') : 'Not connected' }}
                    </span>
                    @if ($googleAds['connected'])
                        @if ($googleAds['sync_url'])
                            <form method="post" action="{{ $googleAds['sync_url'] }}">
                                @csrf
                                <button type="submit" class="inline-flex items-center rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50"><x-icon name="sync" class="mr-1.5 h-3.5 w-3.5" /> Sync leads</button>
                            </form>
                        @endif
                        <a href="{{ $googleAds['setup_url'] }}" class="inline-flex items-center rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50"><x-icon name="search" class="mr-1.5 h-3.5 w-3.5" /> Google Ads settings</a>
                    @else
                        <a href="{{ $googleAds['setup_url'] }}" class="inline-flex items-center rounded-xl bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700"><x-icon name="plug" class="mr-1.5 h-3.5 w-3.5" /> Connect Google Ads</a>
                    @endif
                </div>
            </div>

            @if ($googleAds['connected'])
                <div class="grid gap-4 px-5 py-4 sm:grid-cols-3">
                    <div><p class="text-xs font-medium text-gray-500">Lead forms synced</p><p class="mt-1 text-xl font-bold text-gray-900">{{ count($googleAds['forms']) }}</p><p class="text-xs text-gray-400">{{ collect($googleAds['forms'])->where('selected', true)->count() }} selected for import</p></div>
                    <div><p class="text-xs font-medium text-gray-500">Google leads</p><p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($googleAds['leads_total']) }}</p><p class="text-xs text-gray-400">{{ $googleAds['leads_month'] }} this month · {{ number_format($googleAds['synced']) }} via integration</p></div>
                    <div><p class="text-xs font-medium text-gray-500">Last activity</p><p class="mt-1 text-sm font-semibold text-gray-900">{{ $googleAds['last_sync'] ? 'Sync ' . $googleAds['last_sync'] : 'No sync yet' }}</p><p class="text-xs text-gray-400">{{ $googleAds['last_webhook'] ? 'Webhook ' . $googleAds['last_webhook'] : 'Webhook waiting for the first submission' }}</p></div>
                </div>
                @if (count($googleAds['forms']) > 0)
                    <div class="flex flex-wrap gap-1.5 border-t border-gray-100 px-5 py-3">
                        @foreach ($googleAds['forms'] as $form)
                            <span class="rounded-full px-2.5 py-1 text-xs {{ $form['selected'] ? 'bg-blue-50 text-blue-700' : 'bg-gray-50 text-gray-500' }}">{{ $form['name'] }} · {{ $form['leads'] }} lead{{ $form['leads'] === 1 ? '' : 's' }}</span>
                        @endforeach
                    </div>
                @endif
            @else
                <p class="px-5 py-4 text-sm text-gray-500">Connect Google Ads under Integrations to import lead-form submissions automatically. {{ $googleAds['configured'] ? '' : 'This server has no Google Ads OAuth configured yet — the super admin adds the client id, secret and developer token in Platform Settings.' }}</p>
            @endif
        </div>

        {{-- ============================================================
            CAMPAIGN TABLE
        ============================================================ --}}
        @if ($campaigns->isEmpty())
            <div class="card">
              <x-empty-state icon="megaphone" title="No campaigns yet" message="Build your first click-to-WhatsApp ad in five steps: generate the headline, copy and image with AI, pick your audience and budget, then publish. Meta usually reviews new ads within minutes.">
                <ol class="mx-auto mt-5 grid max-w-3xl gap-3 text-left sm:grid-cols-3">
                    @foreach ([['Setup', 'Page, ad account, WhatsApp number'], ['Ad + AI creative', 'Normal, video or carousel — image, headline, text, welcome message; button always WhatsApp'], ['Audience → budget → publish', 'Countries, age, daily budget, duration']] as [$title, $detail])
                        <li class="rounded-xl border border-gray-200 bg-gray-50/60 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Step {{ $loop->index + 1 }}</p>
                            <p class="mt-1 text-sm font-semibold text-gray-800">{{ $title }}</p>
                            <p class="mt-0.5 text-xs text-gray-500">{{ $detail }}</p>
                        </li>
                    @endforeach
                </ol>
                <div class="mt-6">
                    <a href="{{ $createUrl }}" class="btn-primary btn-sm inline-flex items-center gap-1.5"><x-icon name="plus" class="h-4 w-4" /> Create your first campaign</a>
                </div>
              </x-empty-state>
            </div>
        @else
            <div class="card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-5 py-4">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900">All campaigns</h3>
                        <p class="text-xs text-gray-500">Status, delivery and spend are read from Meta each time you refresh{{ $lastSynced ? ' · last refreshed ' . $lastSynced->diffForHumans() : '' }}.</p>
                    </div>
                    @if ($lastSynced)
                        <span class="text-xs text-gray-400">{{ $lastSynced->format('d M Y, H:i') }}</span>
                    @endif
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-gray-400">
                                <th class="px-5 py-2.5 font-medium">Campaign</th>
                                <th class="px-3 py-2.5 font-medium">Status</th>
                                <th class="px-3 py-2.5 font-medium">Budget</th>
                                <th class="px-3 py-2.5 font-medium">Audience</th>
                                <th class="px-3 py-2.5 text-right font-medium">Impressions</th>
                                <th class="px-3 py-2.5 text-right font-medium">Clicks</th>
                                <th class="px-3 py-2.5 text-right font-medium">Conversations</th>
                                <th class="px-3 py-2.5 text-right font-medium">Spend</th>
                                <th class="px-3 py-2.5 text-right font-medium">Cost / conv.</th>
                                <th class="px-5 py-2.5 text-right font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @foreach ($campaigns as $campaign)
                                @php
                                    $badge = $campaign->statusBadge();
                                    $creative = is_array($campaign->creative) ? $campaign->creative : [];
                                    $format = $creative['format'] ?? 'image';
                                    $formatLabel = ['image' => 'Image', 'video' => 'Video', 'carousel' => 'Carousel'][$format] ?? 'Image';
                                    $thumbPath = $creative['image_path'] ?? ($creative['cards'][0]['image_path'] ?? null);
                                    $thumbUrl = $thumbPath ? null : ($creative['image_url'] ?? ($creative['cards'][0]['image_url'] ?? null));
                                    $creativeLabel = $format === 'carousel'
                                        ? count((array) ($creative['cards'] ?? [])) . ' cards'
                                        : (string) ($creative['headline'] ?? '');
                                    $canPublish = in_array($campaign->status, [App\Models\MetaAdCampaign::STATUS_DRAFT, App\Models\MetaAdCampaign::STATUS_ERROR], true);
                                    $adUrl = $campaign->meta_ad_id ? 'https://adsmanager.facebook.com/adsmanager/manage/campaigns?act=' . preg_replace('/\D+/', '', $campaign->ad_account_id) . '&selected_ad_ids=' . $campaign->meta_ad_id : null;
                                @endphp
                                <tr class="align-top hover:bg-gray-50/60">
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-start gap-3">
                                            <div class="h-10 w-10 flex-shrink-0 overflow-hidden rounded-lg bg-gray-100">
                                                @if ($thumbPath)
                                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($thumbPath) }}" alt="" class="h-full w-full object-cover">
                                                @elseif ($thumbUrl)
                                                    <img src="{{ $thumbUrl }}" alt="" class="h-full w-full object-cover">
                                                @elseif ($format === 'video')
                                                    <div class="flex h-full w-full items-center justify-center bg-gray-900 text-white"><x-icon name="video" class="h-5 w-5" /></div>
                                                @else
                                                    <div class="flex h-full w-full items-center justify-center text-gray-300"><x-icon name="whatsapp" class="h-5 w-5" /></div>
                                                @endif
                                            </div>
                                            <div class="min-w-0">
                                                <p class="truncate font-semibold text-gray-900" title="{{ $campaign->name }}">{{ $campaign->name }}</p>
                                                <p class="mt-0.5 text-xs text-gray-500">{{ $campaign->page_name ?: 'Page' }} · {{ $campaign->ad_account_name ?: $campaign->ad_account_id }}</p>
                                                <p class="mt-0.5 text-xs text-gray-400">{{ str_replace('OUTCOME_', '', $campaign->objective) }} · <span class="rounded bg-gray-100 px-1.5 py-0.5 font-medium text-gray-500">{{ $formatLabel }}</span>{{ $creativeLabel !== '' ? ' · ' . $creativeLabel : '' }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                                        @if ($campaign->last_error)
                                            <p class="mt-1 max-w-xs text-xs leading-5 text-red-600" title="{{ $campaign->last_error }}">{{ \Illuminate\Support\Str::limit($campaign->last_error, 110) }}</p>
                                        @endif
                                        @if ($campaign->published_at)
                                            <p class="mt-1 text-[11px] text-gray-400">Published {{ $campaign->published_at->diffForHumans() }}</p>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3.5 text-gray-700">
                                        <p class="font-medium">{{ $campaign->budgetLabel() }}</p>
                                        <p class="text-xs text-gray-400">
                                            @if ($campaign->start_date || $campaign->end_date)
                                                {{ $campaign->start_date?->format('d M') ?: 'Now' }} → {{ $campaign->end_date?->format('d M Y') ?: 'no end' }}
                                                @if ($campaign->estimatedTotal())
                                                    · est. {{ $money($campaign->estimatedTotal(), $campaign->currency) }}
                                                @endif
                                            @else
                                                Runs until paused
                                            @endif
                                        </p>
                                    </td>
                                    <td class="px-3 py-3.5 text-xs text-gray-600">{{ $campaign->targetingSummary() }}</td>
                                    <td class="px-3 py-3.5 text-right font-medium text-gray-800">{{ $num($campaign->impressions) }}</td>
                                    <td class="px-3 py-3.5 text-right font-medium text-gray-800">{{ $num($campaign->clicks) }}</td>
                                    <td class="px-3 py-3.5 text-right">
                                        <a href="{{ route('leads.index', ['source' => 'whatsapp']) }}" class="font-semibold text-emerald-700 hover:underline" title="WhatsApp leads in the pipeline">{{ $num($campaign->conversations) }}</a>
                                    </td>
                                    <td class="px-3 py-3.5 text-right font-medium text-gray-800">{{ $campaign->spend > 0 ? $money($campaign->spend, $campaign->currency) : '—' }}</td>
                                    <td class="px-3 py-3.5 text-right text-gray-600">{{ $campaign->costPerConversation() === null ? '—' : $money($campaign->costPerConversation(), $campaign->currency) }}</td>
                                    <td class="px-5 py-3.5">
                                        <div class="flex flex-wrap items-center justify-end gap-1">
                                            @if ($campaign->isPublished())
                                                <form method="post" action="{{ route('whatsapp-ads.sync', $campaign) }}">
                                                    @csrf
                                                    <button type="submit" class="rounded-lg p-1.5 text-gray-400 hover:bg-blue-50 hover:text-blue-700" title="Refresh status and metrics from Meta" aria-label="Refresh"><x-icon name="sync" class="h-4 w-4" /></button>
                                                </form>
                                                <form method="post" action="{{ route('whatsapp-ads.status', $campaign) }}">
                                                    @csrf
                                                    <input type="hidden" name="status" value="{{ $campaign->status === App\Models\MetaAdCampaign::STATUS_ACTIVE ? 'PAUSED' : 'ACTIVE' }}">
                                                    <button type="submit" class="rounded-lg border border-gray-200 px-2 py-1 text-xs font-semibold text-gray-600 hover:bg-gray-50" title="{{ $campaign->status === App\Models\MetaAdCampaign::STATUS_ACTIVE ? 'Pause on Meta' : 'Resume on Meta' }}">
                                                        {{ $campaign->status === App\Models\MetaAdCampaign::STATUS_ACTIVE ? 'Pause' : 'Resume' }}
                                                    </button>
                                                </form>
                                                @if ($adUrl)
                                                    <a href="{{ $adUrl }}" target="_blank" rel="noopener" class="rounded-lg p-1.5 text-gray-400 hover:bg-blue-50 hover:text-blue-700" title="Open in Ads Manager" aria-label="Open in Ads Manager"><x-icon name="arrow-up-right" class="h-4 w-4" /></a>
                                                @endif
                                            @else
                                                @if ($canPublish && $readiness['ready'])
                                                    <form method="post" action="{{ route('whatsapp-ads.publish', $campaign) }}">
                                                        @csrf
                                                        <button type="submit" class="rounded-lg bg-blue-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-blue-700" title="Create the campaign, ad set, creative and ad on Meta">{{ $campaign->status === App\Models\MetaAdCampaign::STATUS_ERROR ? 'Retry publish' : 'Publish' }}</button>
                                                    </form>
                                                @else
                                                    <span class="text-xs text-gray-400">{{ $campaign->status === App\Models\MetaAdCampaign::STATUS_PUBLISHING ? 'Publishing…' : 'Draft' }}</span>
                                                @endif
                                            @endif
                                            <form method="post" action="{{ route('whatsapp-ads.destroy', $campaign) }}" onsubmit="return confirm('Remove this campaign from Lead365? Ads already published to Meta stay in Ads Manager.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg p-1.5 text-gray-400 hover:bg-red-50 hover:text-red-600" title="Remove from Lead365" aria-label="Remove"><x-icon name="x" class="h-4 w-4" /></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($campaigns->hasPages())
                    <div class="border-t border-gray-100 px-5 py-3 text-xs text-gray-500">{{ $campaigns->links() }}</div>
                @endif
            </div>
        @endif

        {{-- ============================================================
            HOW IT WORKS
        ============================================================ --}}
        <div class="grid gap-4 lg:grid-cols-3">
            @foreach ([
                ['icon' => 'sparkles', 'title' => 'AI creative in one click', 'body' => 'Describe what you sell and who it is for. Lead365 writes three headline / copy / welcome-message sets and a matching image — you stay in control of the final text.'],
                ['icon' => 'shield-check', 'title' => 'Meta review', 'body' => 'New ads are reviewed by Meta, usually within minutes and occasionally up to 24 hours. Rejections show the reason here and in Ads Manager, where you can request a review.'],
                ['icon' => 'target', 'title' => 'Leads, not just chats', 'body' => 'Every inbound chat from your ads becomes a WhatsApp lead with the campaign attached. Compare cost per conversation with won deals on the click-to-WhatsApp page.'],
            ] as $tip)
                <div class="card flex gap-4 p-5">
                    <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"><x-icon :name="$tip['icon']" class="h-5 w-5" /></span>
                    <div>
                        <h4 class="text-sm font-semibold text-gray-900">{{ $tip['title'] }}</h4>
                        <p class="mt-1 text-xs leading-5 text-gray-500">{{ $tip['body'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>
