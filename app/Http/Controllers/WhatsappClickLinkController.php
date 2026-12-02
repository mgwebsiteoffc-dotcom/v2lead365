<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\WhatsappAccount;
use App\Models\WhatsappClick;
use App\Models\WhatsappClickLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WhatsappClickLinkController extends Controller
{
    /**
     * Click-to-WhatsApp ads workspace: funnel for the selected period, tracked
     * links with per-link performance, native Meta click-to-WhatsApp ad
     * performance (from webhook referrals) and a readiness checklist.
     */
    public function index(Request $request): View
    {
        $organizationId = $this->organizationId();
        $range = $this->resolveRange($request->input('range'));
        $from = $range['days'] > 0 ? now()->subDays($range['days'])->startOfDay() : null;

        $linksQuery = WhatsappClickLink::where('organization_id', $organizationId);

        $links = (clone $linksQuery)
            ->withCount([
                'clicks as captured_leads_count' => fn ($query) => $query->whereNotNull('lead_id'),
            ])
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString();

        // All-time counters (unchanged semantics).
        $stats = [
            'links' => (clone $linksQuery)->count(),
            'active' => (clone $linksQuery)->where('is_active', true)->count(),
            'clicks' => (int) (clone $linksQuery)->sum('clicks_count'),
            'captured' => WhatsappClick::whereHas('link', fn ($query) => $query->where('organization_id', $organizationId))
                ->whereNotNull('lead_id')->count(),
        ];

        // Clicks in the selected period, with the lead they were matched to.
        $clicks = WhatsappClick::query()
            ->whereHas('link', fn ($query) => $query->where('organization_id', $organizationId))
            ->when($from, fn ($query) => $query->where('created_at', '>=', $from))
            ->with(['lead.stage'])
            ->get(['id', 'whatsapp_click_link_id', 'lead_id', 'created_at']);

        $periodStats = [];
        foreach ($clicks as $click) {
            $linkId = (int) $click->whatsapp_click_link_id;

            if (!isset($periodStats[$linkId])) {
                $periodStats[$linkId] = $this->emptyPeriodStats();
            }

            $periodStats[$linkId]['clicks']++;
            if ($click->created_at && ($periodStats[$linkId]['last_click_at'] === null || $click->created_at->gt($periodStats[$linkId]['last_click_at']))) {
                $periodStats[$linkId]['last_click_at'] = $click->created_at;
            }

            if ($click->lead_id && $click->lead) {
                $periodStats[$linkId]['enquiries']++;

                if ($click->lead->stage?->is_won) {
                    $periodStats[$linkId]['won']++;
                    $periodStats[$linkId]['value'] += (float) $click->lead->deal_value;
                }
            }
        }

        // Every WhatsApp-sourced lead created in the period, however it arrived
        // (tracked link, native click-to-WhatsApp ad, website button, QR code).
        $whatsappLeads = Lead::query()
            ->where('organization_id', $organizationId)
            ->where('source', 'whatsapp')
            ->when($from, fn ($query) => $query->where('created_at', '>=', $from))
            ->with('stage')
            ->get(['id', 'pipeline_stage_id', 'deal_value', 'meta_data', 'source_campaign', 'utm_campaign', 'utm_content', 'created_at'])
            ->sortBy('created_at');

        $periodClicks = $clicks->count();
        $enquiries = $whatsappLeads->count();
        $wonLeads = $whatsappLeads->filter(fn (Lead $lead) => (bool) $lead->stage?->is_won);
        $won = $wonLeads->count();
        $value = (float) $wonLeads->sum('deal_value');

        $trackedEnquiries = 0;
        $ads = [];

        foreach ($whatsappLeads as $lead) {
            $whatsappMeta = $this->whatsappMeta($lead);

            if (!empty($whatsappMeta['click_code']) || !empty($whatsappMeta['click_link_id'])) {
                $trackedEnquiries++;
            }

            if (!$this->isAdReferral($whatsappMeta)) {
                continue;
            }

            $adId = $this->string($whatsappMeta['ad_id'] ?? ($whatsappMeta['referral']['source_id'] ?? null));
            $campaign = $this->string($whatsappMeta['campaign_name'] ?? null) ?: $this->string($lead->source_campaign);
            $key = $adId !== '' ? 'ad:'.$adId : 'campaign:'.($campaign !== '' ? $campaign : 'unknown');

            if (!isset($ads[$key])) {
                $ads[$key] = [
                    'ad_id' => $adId !== '' ? $adId : null,
                    'headline' => $this->string($whatsappMeta['referral']['headline'] ?? null),
                    'body' => $this->string($whatsappMeta['referral']['body'] ?? null),
                    'campaign' => $campaign,
                    'utm_campaign' => $this->string($lead->utm_campaign),
                    'utm_content' => $this->string($lead->utm_content),
                    'enquiries' => 0,
                    'won' => 0,
                    'value' => 0.0,
                    'last_at' => null,
                ];
            }

            $ads[$key]['enquiries']++;

            if ($lead->stage?->is_won) {
                $ads[$key]['won']++;
                $ads[$key]['value'] += (float) $lead->deal_value;
            }

            if ($lead->created_at && ($ads[$key]['last_at'] === null || $lead->created_at->gt($ads[$key]['last_at']))) {
                $ads[$key]['last_at'] = $lead->created_at;
            }
        }

        uasort($ads, fn (array $a, array $b) => $b['enquiries'] <=> $a['enquiries']);
        $ads = array_slice($ads, 0, 25, true);

        $funnel = [
            'clicks' => $periodClicks,
            'enquiries' => $enquiries,
            'tracked_enquiries' => $trackedEnquiries,
            'ad_enquiries' => count($whatsappLeads->filter(fn (Lead $lead) => $this->isAdReferral($this->whatsappMeta($lead)))),
            'won' => $won,
            'value' => $value,
            'click_to_enquiry' => $this->rate($enquiries, $periodClicks),
            'enquiry_to_won' => $this->rate($won, $enquiries),
        ];

        $readiness = $this->readiness($organizationId, $stats['active']);

        return view('whatsapp.click-links.index', compact(
            'links',
            'stats',
            'range',
            'periodStats',
            'funnel',
            'ads',
            'readiness'
        ) + [
            'defaultPhone' => $readiness['phone'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $rawPhoneNumber = $request->input('phone_number');
        $request->merge([
            'phone_number' => is_scalar($rawPhoneNumber)
                ? preg_replace('/[\s().-]+/', '', (string) $rawPhoneNumber)
                : '',
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone_number' => ['required', 'string', 'max:20', 'regex:/^\+?[1-9]\d{7,14}$/'],
            'campaign_name' => ['nullable', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:1000'],
            'tags' => ['nullable', 'string', 'max:500'],
        ], [
            'phone_number.regex' => 'Enter a WhatsApp number with country code, for example +919876543210.',
        ]);

        $phoneNumber = preg_replace('/\D+/', '', $validated['phone_number']);
        $tags = collect(explode(',', (string) ($validated['tags'] ?? '')))
            ->map(fn (string $tag) => Str::limit(trim(strip_tags($tag)), 50, ''))
            ->filter()
            ->unique(fn (string $tag) => Str::lower($tag))
            ->take(12)
            ->values()
            ->all();

        do {
            $slug = Str::lower(Str::random(12));
        } while (WhatsappClickLink::where('slug', $slug)->exists());

        WhatsappClickLink::create([
            'organization_id' => $this->organizationId(),
            'created_by' => auth()->id(),
            'name' => $validated['name'],
            'slug' => $slug,
            'phone_number' => $phoneNumber,
            'campaign_name' => $validated['campaign_name'] ?: null,
            'message' => trim($validated['message']),
            'tags' => $tags ?: null,
            'is_active' => true,
        ]);

        return redirect()->route('whatsapp-click-links.index')
            ->with('success', 'Tracked WhatsApp link created. Add UTM parameters to the URL in your ad or landing page to attribute incoming leads.');
    }

    public function toggle(WhatsappClickLink $link): RedirectResponse
    {
        $this->authorizeOrganization($link);
        $link->update(['is_active' => !$link->is_active]);

        return back()->with('success', $link->is_active ? 'WhatsApp link enabled.' : 'WhatsApp link paused.');
    }

    public function destroy(WhatsappClickLink $link): RedirectResponse
    {
        $this->authorizeOrganization($link);
        $link->delete();

        return back()->with('success', 'WhatsApp link and its click attribution history deleted.');
    }

    private function authorizeOrganization(WhatsappClickLink $link): void
    {
        abort_if((int) $link->organization_id !== $this->organizationId(), 404);
    }

    /**
     * @return array{days: int, key: string, label: string}
     */
    private function resolveRange(?string $range): array
    {
        if ($range === 'all') {
            return ['days' => 0, 'key' => 'all', 'label' => 'All time'];
        }

        $days = in_array($range, ['7', '30', '90'], true) ? (int) $range : 30;

        return ['days' => $days, 'key' => (string) $days, 'label' => 'Last '.$days.' days'];
    }

    /**
     * @return array{clicks: int, enquiries: int, won: int, value: float, last_click_at: mixed}
     */
    private function emptyPeriodStats(): array
    {
        return ['clicks' => 0, 'enquiries' => 0, 'won' => 0, 'value' => 0.0, 'last_click_at' => null];
    }

    private function whatsappMeta(Lead $lead): array
    {
        $meta = $lead->meta_data;

        if (is_string($meta)) {
            $meta = json_decode($meta, true);
        }

        $whatsapp = is_array($meta) ? ($meta['whatsapp'] ?? null) : null;

        return is_array($whatsapp) ? $whatsapp : [];
    }

    private function isAdReferral(array $whatsappMeta): bool
    {
        $referral = is_array($whatsappMeta['referral'] ?? null) ? $whatsappMeta['referral'] : [];

        return !empty($whatsappMeta['ad_id'])
            || !empty($whatsappMeta['ctwa_clid'])
            || strtolower((string) ($referral['source_type'] ?? '')) === 'ad'
            || !empty($referral['source_id']);
    }

    private function string(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function rate(int $part, int $total): ?float
    {
        return $total > 0 ? round($part / $total * 100, 1) : null;
    }

    /**
     * What is needed before inbound WhatsApp chats can be matched to clicks
     * and saved as tagged leads.
     *
     * @return array{connected: bool, phone: ?string, webhook: bool, active_links: int}
     */
    private function readiness(int $organizationId, int $activeLinks): array
    {
        $account = WhatsappAccount::query()
            ->whereHas('user', fn ($query) => $query->where('organization_id', $organizationId))
            ->where(fn ($query) => $query->whereIn('status', ['connected', 'active'])->orWhereNotNull('connected_at'))
            ->latest('connected_at')
            ->first();

        $phone = null;

        if ($account) {
            $digits = preg_replace('/\D+/', '', (string) ($account->phone_number ?: $account->display_name));
            $phone = $digits !== '' ? '+'.$digits : null;
        }

        return [
            'connected' => (bool) $account,
            'phone' => $phone,
            'webhook' => (bool) $account && !empty($account->webhook_url),
            'active_links' => $activeLinks,
        ];
    }
}
