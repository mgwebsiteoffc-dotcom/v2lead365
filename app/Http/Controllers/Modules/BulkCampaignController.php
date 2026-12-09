<?php

namespace App\Http\Controllers\Modules;

use App\Jobs\SendBulkCampaign;
use App\Models\BulkCampaign;
use App\Models\BulkCampaignRecipient;
use App\Models\Lead;
use App\Services\BulkCampaignSender;
use App\Services\WhatsappBusinessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BulkCampaignController extends ModuleController
{
    public function index(): View
    {
        $campaigns = BulkCampaign::where('organization_id', $this->orgId())->withCount('recipients')->latest('id')->paginate(30);

        return view('modules.campaigns.index', [
            'campaigns' => $campaigns,
            'statuses' => BulkCampaign::STATUSES,
            'channels' => BulkCampaign::CHANNELS,
        ]);
    }

    public function create(BulkCampaignSender $sender, WhatsappBusinessService $whatsapp): View
    {
        return view('modules.campaigns.form', [
            'campaign' => new BulkCampaign(['channel' => 'whatsapp', 'whatsapp_mode' => 'links', 'audience' => 'all', 'personalise' => true, 'template_language' => 'en']),
            'channels' => $this->channels($sender),
            'whatsappModes' => BulkCampaign::WHATSAPP_MODES,
            'audiences' => BulkCampaign::AUDIENCES,
            'audienceCounts' => $this->audienceCounts(),
            'whatsappConnected' => (bool) ($whatsapp->primaryAccount($this->orgId())?->isConnected()),
            'smsConfigured' => $sender->smsConfigured(),
            'action' => route('campaigns.store'),
        ]);
    }

    public function store(Request $request, WhatsappBusinessService $whatsapp): RedirectResponse
    {
        $data = $this->validated($request);

        if ($data['channel'] === 'whatsapp' && ($data['whatsapp_mode'] ?? '') === 'api' && !$whatsapp->primaryAccount($this->orgId())?->isConnected()) {
            return back()->withInput()->with('error', 'Connect a WhatsApp Business number under WhatsApp Inbox before sending automatic WhatsApp campaigns.');
        }

        $data['organization_id'] = $this->orgId();
        $data['created_by'] = $request->user()?->id;
        $data['template_language'] = $data['template_language'] ?? null;
        $data['template_name'] = $data['template_name'] ?? null;

        /** @var BulkCampaign $campaign */
        $campaign = BulkCampaign::create($data);

        $count = $this->buildRecipients($campaign);

        return redirect()->route('campaigns.show', $campaign)->with($count > 0 ? 'success' : 'error', $count > 0 ? "Campaign created for {$count} leads." : 'No leads match this audience with a contact for this channel.');
    }

    public function show(Request $request, BulkCampaign $campaign): View
    {
        $this->guard($campaign);

        $recipients = $campaign->recipients()->orderBy('id')->paginate(50)->withQueryString();

        return view('modules.campaigns.show', [
            'campaign' => $campaign,
            'recipients' => $recipients,
            'statuses' => BulkCampaign::STATUSES,
            'channels' => BulkCampaign::CHANNELS,
            'recipientStatuses' => BulkCampaignRecipient::STATUSES,
        ]);
    }

    /** WhatsApp links mode: one wa.me link per recipient, marked sent one by one. */
    public function links(BulkCampaign $campaign, BulkCampaignSender $sender): View
    {
        $this->guard($campaign);
        abort_unless($campaign->channel === 'whatsapp' && $campaign->whatsapp_mode === 'links', 404);

        $recipients = $campaign->recipients()->where('status', '!=', 'failed')->orderBy('id')->get();

        return view('modules.campaigns.links', [
            'campaign' => $campaign,
            'recipients' => $recipients->map(fn (BulkCampaignRecipient $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'contact' => $r->contact,
                'status' => $r->status,
                'url' => $sender->whatsappLink($campaign, $r),
            ]),
        ]);
    }

    public function send(BulkCampaign $campaign): RedirectResponse
    {
        $this->guard($campaign);
        abort_unless($campaign->status === 'draft', 404);

        if ((int) $campaign->total_count === 0) {
            return back()->with('error', 'There are no recipients for this campaign.');
        }

        if ($campaign->channel === 'whatsapp' && $campaign->whatsapp_mode === 'links') {
            $campaign->update(['status' => 'sending', 'started_at' => now()]);

            return redirect()->route('campaigns.links', $campaign)->with('success', 'Open each link, send the message from your WhatsApp, then tick it as sent.');
        }

        $campaign->update(['status' => 'queued']);

        SendBulkCampaign::dispatch($campaign);

        return back()->with('success', 'Campaign queued. It sends in the background — refresh this page to see progress.');
    }

    public function markSent(BulkCampaignRecipient $recipient): RedirectResponse
    {
        $this->guard($recipient);
        $campaign = $recipient->campaign;
        $this->guard($campaign);

        if ($recipient->status !== 'sent') {
            $recipient->update(['status' => 'sent', 'sent_at' => now()]);
            $campaign->refreshCounts();

            if ($campaign->status === 'sending' && $campaign->recipients()->where('status', 'pending')->doesntExist()) {
                $campaign->update(['status' => 'completed', 'completed_at' => now()]);
            }
        }

        return back()->with('success', 'Marked as sent.');
    }

    public function cancel(BulkCampaign $campaign): RedirectResponse
    {
        $this->guard($campaign);

        if (in_array($campaign->status, ['draft', 'queued', 'sending'], true)) {
            $campaign->update(['status' => 'cancelled', 'completed_at' => now()]);
        }

        return back()->with('success', 'Campaign cancelled. Messages already sent are unaffected.');
    }

    public function destroy(BulkCampaign $campaign): RedirectResponse
    {
        $this->guard($campaign);
        abort_if($campaign->status === 'sending', 422, 'Cancel the campaign before deleting it.');

        $campaign->recipients()->delete();
        $campaign->delete();

        return redirect()->route('campaigns.index')->with('success', 'Campaign deleted.');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'channel' => ['required', 'string', 'in:' . implode(',', array_keys(BulkCampaign::CHANNELS))],
            'whatsapp_mode' => ['nullable', 'string', 'in:' . implode(',', array_keys(BulkCampaign::WHATSAPP_MODES))],
            'audience' => ['required', 'string', 'in:' . implode(',', array_keys(BulkCampaign::AUDIENCES))],
            'subject' => ['nullable', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
            'template_name' => ['nullable', 'string', 'max:120'],
            'template_language' => ['nullable', 'string', 'max:10'],
            'personalise' => ['nullable', 'boolean'],
        ]);

        $data['personalise'] = (bool) ($data['personalise'] ?? false);
        $data['whatsapp_mode'] = $data['channel'] === 'whatsapp' ? ($data['whatsapp_mode'] ?? 'links') : null;

        if ($data['channel'] === 'email') {
            $request->validate(['subject' => ['required', 'string', 'max:200']]);
        }

        if ($data['channel'] === 'whatsapp' && $data['whatsapp_mode'] === 'api') {
            $request->validate(['template_name' => ['required', 'string', 'max:120']]);
            $data['template_language'] = $data['template_language'] ?: 'en';
        }

        return $data;
    }

    protected function channels(BulkCampaignSender $sender): array
    {
        $channels = BulkCampaign::CHANNELS;

        if (!$sender->smsConfigured()) {
            unset($channels['sms']);
        }

        return $channels;
    }

    /** Lead counts per audience, per channel (only leads with the needed contact). */
    protected function audienceCounts(): array
    {
        $counts = [];

        foreach (BulkCampaign::AUDIENCES as $audience => $label) {
            $counts[$audience] = [
                'email' => $this->audienceQuery($audience, 'email')->count(),
                'whatsapp' => $this->audienceQuery($audience, 'phone')->count(),
            ];
        }

        return $counts;
    }

    protected function audienceQuery(string $audience, string $contactColumn)
    {
        $query = Lead::query()
            ->where('organization_id', $this->orgId())
            ->where('is_archived', false)
            ->whereNotNull($contactColumn)
            ->where($contactColumn, '!=', '');

        return match ($audience) {
            'won' => $query->whereHas('stage', fn ($q) => $q->where('is_won', true)),
            'open' => $query->where(fn ($q) => $q->whereNull('pipeline_stage_id')->orWhereHas('stage', fn ($s) => $s->where('is_won', false)->where('is_lost', false))),
            'mine' => $query->where('assigned_to', auth()->id()),
            default => $query,
        };
    }

    /** Snapshot the audience into recipients so later lead changes do not alter a campaign. */
    protected function buildRecipients(BulkCampaign $campaign): int
    {
        $contactColumn = $campaign->channel === 'email' ? 'email' : 'phone';
        $count = 0;

        $this->audienceQuery($campaign->audience, $contactColumn)
            ->select(['id', 'name', $contactColumn])
            ->orderBy('id')
            ->chunkById(500, function ($leads) use ($campaign, $contactColumn, &$count): void {
                $rows = $leads->map(fn (Lead $lead) => [
                    'organization_id' => $campaign->organization_id,
                    'campaign_id' => $campaign->id,
                    'lead_id' => $lead->id,
                    'name' => $lead->name,
                    'contact' => $lead->{$contactColumn},
                    'status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->all();

                BulkCampaignRecipient::insert($rows);
                $count += count($rows);
            });

        $campaign->update(['total_count' => $count]);

        return $count;
    }
}
