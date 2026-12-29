<?php

namespace App\Services;

use App\Models\AdsDoctorReport;
use App\Models\AdsDoctorSetting;
use App\Models\Lead;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * The weekly "Ads Doctor" diagnosis (prototype): reads the last 30 days of
 * leads per campaign and turns junk rate, hot rate and volume into three or
 * four plain-language findings with a suggested fix. Generated on Mondays and
 * stored per owner; also sent to the owner as a platform notification.
 */
class AdsDoctorService
{
    public function __construct(protected JunkShieldService $junk, protected NotificationService $notifications) {}

    public function latest(User $owner): ?AdsDoctorReport
    {
        return AdsDoctorReport::where('user_id', $owner->id)->orderByDesc('week_of')->first();
    }

    public function generate(User $owner, bool $notify = true): AdsDoctorReport
    {
        $org = $owner->organization_id;
        $since = now()->subDays(30);

        $campaigns = Lead::where('organization_id', $org)->where('created_at', '>=', $since)
            ->get()
            ->groupBy(fn (Lead $l) => $l->source_campaign ?: $l->utm_campaign ?: 'Unattributed')
            ->map(fn (Collection $leads) => [
                'name' => $leads->first()->source_campaign ?: $leads->first()->utm_campaign ?: 'Unattributed',
                'leads' => $leads->count(),
                'junk' => $leads->where('is_junk', true)->count(),
                'junk_pct' => $leads->count() ? (int) round(100 * $leads->where('is_junk', true)->count() / $leads->count()) : 0,
                'hot' => $leads->filter(fn (Lead $l) => (int) ($l->lead_score ?? 0) >= 70)->count(),
                'hot_pct' => $leads->count() ? (int) round(100 * $leads->filter(fn (Lead $l) => (int) ($l->lead_score ?? 0) >= 70)->count() / $leads->count()) : 0,
                'won' => $leads->filter(fn (Lead $l) => $l->stage?->is_won)->count(),
            ])->sortByDesc('leads')->values();

        $insights = [];
        $totalLeads = $campaigns->sum('leads');

        // Finding 1 — the campaign with the worst junk rate (≥ 25%, enough volume)
        $worst = $campaigns->first(fn ($c) => $c['leads'] >= 20 && $c['junk_pct'] >= 25);
        if ($worst) {
            $insights[] = [
                'type' => 'warn', 'title' => $worst['name'] . ': ' . $worst['junk_pct'] . '% junk',
                'body' => 'Broad targeting or a "lowest price" promise is attracting submissions you can never serve.',
                'fix' => 'Add a budget / city question to the lead form and exclude the cities outside your service area.',
                'saving' => (int) round($worst['junk'] * 150),
            ];
        }

        // Finding 2 — the winner campaign → lookalike
        $winner = $campaigns->sortByDesc('hot_pct')->first(fn ($c) => $c['leads'] >= 15);
        if ($winner) {
            $insights[] = [
                'type' => 'good', 'title' => $winner['name'] . ' is your winner: ' . $winner['hot_pct'] . '% hot',
                'body' => 'Its leads qualify best. A lookalike of its won customers (hashed, via the Anti-Waste sync) usually cuts prospecting cost per lead.',
                'fix' => 'Create a lookalike from the "Hot leads still open" audience in Meta Ads Manager.',
                'saving' => null,
            ];
        }

        // Finding 3 — out-of-area nurture
        $outOfArea = Lead::where('organization_id', $org)->where('created_at', '>=', $since)->where('junk_reason', 'out_of_area')->count();
        if ($outOfArea >= 5) {
            $insights[] = [
                'type' => 'info', 'title' => $outOfArea . ' leads came from outside your service area',
                'body' => 'They are kept for nurture only. With the Meta form city question they would not have been paid for.',
                'fix' => 'Add "Preferred location" as a required custom question on the Meta lead form.',
                'saving' => (int) round($outOfArea * 150),
            ];
        }

        // Finding 4 — no junk / no data
        if ($insights === []) {
            $insights[] = [
                'type' => 'good', 'title' => $totalLeads . ' leads this month, nothing alarming',
                'body' => 'Junk and out-of-area rates are within the healthy range. Keep the pre-qualified form and weekly checks running.',
                'fix' => 'No action needed this week.',
                'saving' => null,
            ];
        }

        $report = AdsDoctorReport::updateOrCreate(
            ['user_id' => $owner->id, 'week_of' => now()->startOfWeek()->toDateString()],
            ['insights' => ['campaigns' => $campaigns->all(), 'findings' => $insights, 'generated_at' => now()->toDateTimeString()]]
        );

        if ($notify && ! $report->sent) {
            $first = $insights[0];
            $this->notifications->send($owner, '🩹 Your Ads Doctor report is ready', $first['title'] . '. ' . ($first['saving'] ? 'Est. saving ₹' . number_format($first['saving']) . '/mo.' : ''), 'ads_doctor', route('ads-doctor.index'));
            $report->forceFill(['sent' => true])->save();
        }

        return $report;
    }
}
