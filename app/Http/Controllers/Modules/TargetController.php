<?php

namespace App\Http\Controllers\Modules;

use App\Models\Call;
use App\Models\Lead;
use App\Models\Target;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TargetController extends ModuleController
{
    public function index(Request $request): View
    {
        $period = preg_match('/^\d{4}-\d{2}$/', (string) $request->get('period')) ? $request->get('period') : now()->format('Y-m');
        $targets = Target::where('organization_id', $this->orgId())->where('period', $period)->with('user')->get();

        $start = Carbon::createFromFormat('Y-m', $period)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $progress = [];
        foreach ($targets as $target) {
            $progress[$target->id] = $this->progress($target, $start, $end);
        }

        return view('modules.targets.index', [
            'targets' => $targets,
            'progress' => $progress,
            'period' => $period,
            'metrics' => Target::METRICS,
            'members' => $this->members(),
        ]);
    }

    /** Won deals, revenue or calls for the target owner (or the whole team) in the period. */
    protected function progress(Target $target, Carbon $start, Carbon $end): float
    {
        if ($target->metric === 'calls') {
            return (float) Call::where('organization_id', $this->orgId())
                ->when($target->user_id, fn ($q) => $q->where('user_id', $target->user_id))
                ->whereBetween('started_at', [$start, $end])
                ->count();
        }

        $won = Lead::query()
            ->where('leads.organization_id', $this->orgId())
            ->whereHas('stage', fn ($q) => $q->where('is_won', true))
            ->when($target->user_id, fn ($q) => $q->where('assigned_to', $target->user_id))
            ->whereBetween('leads.updated_at', [$start, $end]);

        return $target->metric === 'revenue' ? (float) (clone $won)->sum('deal_value') : (float) (clone $won)->count();
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'period' => ['required', 'string', 'regex:/^\d{4}-\d{2}$/'],
            'metric' => ['required', 'in:' . implode(',', array_keys(Target::METRICS))],
            'target' => ['required', 'numeric', 'min:1', 'max:999999999'],
            'user_id' => ['nullable', 'integer'],
        ]);

        Target::updateOrCreate(
            ['organization_id' => $this->orgId(), 'period' => $data['period'], 'metric' => $data['metric'], 'user_id' => $data['user_id'] ?? null],
            ['target' => $data['target'], 'created_by' => $request->user()?->id]
        );

        return back()->with('success', 'Target saved.');
    }

    public function destroy(Target $target): RedirectResponse
    {
        $this->guard($target);
        $target->delete();

        return back()->with('success', 'Target removed.');
    }
}
