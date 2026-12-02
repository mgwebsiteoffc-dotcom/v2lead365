<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\PipelineStage;
use App\Models\WhatsappClick;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class UtmTrackerController extends Controller
{
    /**
     * Report dimension => leads column.
     */
    private const DIMENSIONS = [
        'source' => 'utm_source',
        'medium' => 'utm_medium',
        'campaign' => 'utm_campaign',
        'content' => 'utm_content',
        'term' => 'utm_term',
    ];

    private const LABELS = [
        'source' => 'Source',
        'medium' => 'Medium',
        'campaign' => 'Campaign',
        'content' => 'Content',
        'term' => 'Term',
    ];

    /**
     * UTM attribution report: every lead captured with UTM parameters, broken
     * down by source / medium / campaign / content / term, with won deals and
     * revenue per channel. Filters cross-link to each other and to the leads list.
     */
    public function index(Request $request): View
    {
        $organizationId = $this->organizationId();
        $range = $this->resolveRange($request->input('range'), $request->input('from'), $request->input('to'));

        $activeFilters = [];
        foreach (array_keys(self::DIMENSIONS) as $dimension) {
            $value = trim((string) $request->input($dimension, ''));
            if ($value !== '') {
                $activeFilters[$dimension] = $value;
            }
        }

        $wonStageIds = PipelineStage::query()
            ->where('organization_id', $organizationId)
            ->where('is_won', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $wonCase = $wonStageIds
            ? 'case when pipeline_stage_id in (' . implode(',', $wonStageIds) . ') then 1 else 0 end'
            : '0';
        $valueCase = $wonStageIds
            ? 'case when pipeline_stage_id in (' . implode(',', $wonStageIds) . ') then coalesce(deal_value, 0) else 0 end'
            : '0';

        // Base: tracked (any UTM present), non-archived leads of this organization in the period.
        $base = Lead::query()
            ->where('organization_id', $organizationId)
            ->where('is_archived', false)
            ->where(fn (Builder $query) => $query
                ->whereNotNull('utm_source')
                ->orWhereNotNull('utm_medium')
                ->orWhereNotNull('utm_campaign')
                ->orWhereNotNull('utm_content')
                ->orWhereNotNull('utm_term'))
            ->when($range['from'], fn (Builder $query) => $query->where('created_at', '>=', $range['from']))
            ->when($range['to'], fn (Builder $query) => $query->where('created_at', '<=', $range['to']));

        $applyFilters = function (Builder $query, array $except = []) use ($activeFilters): Builder {
            foreach (self::DIMENSIONS as $dimension => $column) {
                if (in_array($dimension, $except, true) || empty($activeFilters[$dimension])) {
                    continue;
                }
                $query->where($column, $activeFilters[$dimension]);
            }

            return $query;
        };

        // ---- Summary for the current filter combination -------------------------
        $summaryRow = $applyFilters(clone $base)
            ->selectRaw('count(*) as leads')
            ->selectRaw("sum({$wonCase}) as won")
            ->selectRaw("sum({$valueCase}) as value")
            ->first();

        $summary = [
            'leads' => (int) ($summaryRow->leads ?? 0),
            'won' => (int) ($summaryRow->won ?? 0),
            'value' => (float) ($summaryRow->value ?? 0),
            'sources' => $applyFilters(clone $base)->whereNotNull('utm_source')->distinct()->count('utm_source'),
            'campaigns' => $applyFilters(clone $base)->whereNotNull('utm_campaign')->distinct()->count('utm_campaign'),
        ];
        $summary['rate'] = $summary['leads'] > 0 ? round($summary['won'] / $summary['leads'] * 100, 1) : null;
        $summary['avg_value'] = $summary['won'] > 0 ? $summary['value'] / $summary['won'] : null;

        // Coverage: how many leads in the period carry any UTM at all.
        $periodLeads = Lead::query()
            ->where('organization_id', $organizationId)
            ->where('is_archived', false)
            ->when($range['from'], fn (Builder $query) => $query->where('created_at', '>=', $range['from']))
            ->when($range['to'], fn (Builder $query) => $query->where('created_at', '<=', $range['to']));
        $periodTotal = (clone $periodLeads)->count();
        $periodTracked = $applyFilters(clone $base)->count();
        $coverage = $periodTotal > 0 ? round($periodTracked / $periodTotal * 100, 1) : null;

        // ---- Breakdowns (each dimension ignores its own filter so the list stays useful) ----
        $breakdowns = [];
        foreach (self::DIMENSIONS as $dimension => $column) {
            $expression = "coalesce({$column}, '(not set)')";

            $rows = $applyFilters(clone $base, [$dimension])
                ->selectRaw("{$expression} as bucket")
                ->selectRaw('count(*) as leads')
                ->selectRaw("sum({$wonCase}) as won")
                ->selectRaw("sum({$valueCase}) as value")
                ->selectRaw('min(created_at) as first_seen')
                ->selectRaw('max(created_at) as last_seen')
                ->groupByRaw($expression)
                ->orderByDesc('leads')
                ->limit(12)
                ->get();

            $breakdowns[$dimension] = [
                'label' => self::LABELS[$dimension],
                'column' => $column,
                'active' => $activeFilters[$dimension] ?? null,
                'total' => $rows->sum('leads'),
                'rows' => $rows->map(fn ($row) => [
                    'bucket' => (string) $row->bucket,
                    'leads' => (int) $row->leads,
                    'won' => (int) $row->won,
                    'value' => (float) $row->value,
                    'first_seen' => $row->first_seen ? Carbon::parse($row->first_seen) : null,
                    'last_seen' => $row->last_seen ? Carbon::parse($row->last_seen) : null,
                ])->all(),
            ];
        }

        // ---- Trend: tracked leads per day / week / month ------------------------
        // One row per lead; won/value are evaluated in PHP while bucketing.
        $trendRows = $applyFilters(clone $base)
            ->selectRaw('created_at as captured_at')
            ->selectRaw('pipeline_stage_id')
            ->selectRaw('coalesce(deal_value, 0) as deal_value')
            ->orderBy('created_at')
            ->get();

        $trend = $this->buildTrend($trendRows, $range, $wonStageIds);

        // ---- Tracked WhatsApp link clicks by campaign (click-level, before a lead exists) ----
        $clickRows = WhatsappClick::query()
            ->whereHas('link', fn (Builder $query) => $query->where('organization_id', $organizationId))
            ->when($range['from'], fn (Builder $query) => $query->where('created_at', '>=', $range['from']))
            ->when($range['to'], fn (Builder $query) => $query->where('created_at', '<=', $range['to']))
            ->where(fn (Builder $query) => $query->whereNotNull('utm_campaign')->orWhereNotNull('utm_source'))
            ->selectRaw("coalesce(utm_campaign, '(none)') as campaign")
            ->selectRaw("coalesce(utm_source, '(not set)') as source")
            ->selectRaw("coalesce(utm_medium, '(not set)') as medium")
            ->selectRaw('count(*) as clicks')
            ->selectRaw('sum(case when lead_id is not null then 1 else 0 end) as captured')
            ->groupByRaw("coalesce(utm_campaign, '(none)'), coalesce(utm_source, '(not set)'), coalesce(utm_medium, '(not set)')")
            ->orderByDesc('clicks')
            ->limit(10)
            ->get();

        $clickCampaigns = $clickRows->map(fn ($row) => [
            'campaign' => (string) $row->campaign,
            'source' => (string) $row->source,
            'medium' => (string) $row->medium,
            'clicks' => (int) $row->clicks,
            'captured' => (int) $row->captured,
        ])->all();

        $ranges = [
            ['key' => '7', 'label' => '7 days'],
            ['key' => '30', 'label' => '30 days'],
            ['key' => '90', 'label' => '90 days'],
            ['key' => 'all', 'label' => 'All time'],
        ];

        return view('reports.utm', compact('ranges', 'range', 'activeFilters', 'summary', 'coverage', 'periodTotal', 'breakdowns', 'trend', 'clickCampaigns'));
    }

    /**
     * @return array{key: string, label: string, from: ?Carbon, to: ?Carbon, days: int}
     */
    private function resolveRange(?string $range, ?string $from, ?string $to): array
    {
        if ($from || $to) {
            $fromDate = $from ? Carbon::parse($from)->startOfDay() : null;
            $toDate = $to ? Carbon::parse($to)->endOfDay() : null;

            return [
                'key' => 'custom',
                'label' => trim(($from ?: '…') . ' → ' . ($to ?: '…')),
                'from' => $fromDate,
                'to' => $toDate,
                'days' => $fromDate && $toDate ? max(1, $fromDate->diffInDays($toDate) + 1) : 30,
            ];
        }

        if ($range === 'all') {
            return ['key' => 'all', 'label' => 'All time', 'from' => null, 'to' => null, 'days' => 0];
        }

        $days = in_array($range, ['7', '30', '90'], true) ? (int) $range : 30;

        return [
            'key' => (string) $days,
            'label' => 'Last ' . $days . ' days',
            'from' => now()->subDays($days - 1)->startOfDay(),
            'to' => null,
            'days' => $days,
        ];
    }

    /**
     * Bucket the captured leads into day / week / month series depending on the period length.
     *
     * @param  \Illuminate\Support\Collection  $rows
     * @return array{unit: string, points: array<int, array{label: string, leads: int, won: int, value: float}>, max: int}
     */
    private function buildTrend($rows, array $range, array $wonStageIds): array
    {
        $days = $range['days'] > 0 ? $range['days'] : 365;
        $unit = $days <= 31 ? 'day' : ($days <= 120 ? 'week' : 'month');

        $start = $range['from'] ? $range['from']->copy() : ($rows->min('captured_at') ? Carbon::parse($rows->min('captured_at'))->startOfDay() : now()->startOfDay());
        $end = $range['to'] ? $range['to']->copy() : now();

        // Build a complete, empty series so quiet periods show as zero rather than gaps.
        $points = [];
        $cursor = $start->copy();
        if ($unit === 'week') {
            $cursor->startOfWeek();
        } elseif ($unit === 'month') {
            $cursor->startOfMonth();
        }

        $guard = 0;
        while ($cursor->lte($end) && $guard++ < 400) {
            $key = $this->trendKey($cursor, $unit);
            $points[$key] = [
                'label' => $unit === 'month' ? $cursor->format('M y') : $cursor->format('d M'),
                'leads' => 0,
                'won' => 0,
                'value' => 0.0,
            ];

            if ($unit === 'day') {
                $cursor->addDay();
            } elseif ($unit === 'week') {
                $cursor->addWeek();
            } else {
                $cursor->addMonth();
            }
        }

        foreach ($rows as $row) {
            $capturedAt = Carbon::parse($row->captured_at);
            $key = $this->trendKey($capturedAt, $unit);
            if (!isset($points[$key])) {
                $points[$key] = [
                    'label' => $unit === 'month' ? $capturedAt->format('M y') : $capturedAt->format('d M'),
                    'leads' => 0,
                    'won' => 0,
                    'value' => 0.0,
                ];
            }
            $points[$key]['leads']++;
            if (in_array((int) $row->pipeline_stage_id, $wonStageIds, true)) {
                $points[$key]['won']++;
                $points[$key]['value'] += (float) $row->deal_value;
            }
        }

        ksort($points);

        return [
            'unit' => $unit,
            'points' => array_values($points),
            'max' => max(1, max(array_column($points, 'leads') ?: [1])),
        ];
    }

    private function trendKey(Carbon $date, string $unit): string
    {
        return match ($unit) {
            'week' => $date->copy()->startOfWeek()->format('Y-m-d'),
            'month' => $date->format('Y-m'),
            default => $date->format('Y-m-d'),
        };
    }
}
