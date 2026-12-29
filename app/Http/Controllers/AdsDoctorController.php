<?php

namespace App\Http\Controllers;

use App\Jobs\SyncAudiencesJob;
use App\Models\AdsDoctorReport;
use App\Models\Lead;
use App\Models\RetargetingAudience;
use App\Models\User;
use App\Services\AdsDoctorService;
use App\Services\JunkShieldService;
use App\Services\MetaAudienceService;
use App\Services\SyncHealthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** "Ads Doctor & Cost Saver" + "Auto Retargeting Audiences" (prototype V2/V3). */
class AdsDoctorController extends Controller
{
    public function __construct(
        protected JunkShieldService $junk,
        protected SyncHealthService $health,
        protected AdsDoctorService $doctor,
        protected MetaAudienceService $audiences,
    ) {}

    public function index(): View
    {
        $owner = $this->owner();

        $this->audiences->syncDefaults($owner);
        $settings = $this->junk->settings($owner);

        $audiences = RetargetingAudience::where('user_id', $owner->id)->get();
        $warmPool = $audiences->where('enabled', true)->sum('size');

        $recentJunk = Lead::where('organization_id', $owner->organization_id)->where('is_junk', true)->latest()->limit(8)->get();
        $recentDuplicates = Lead::where('organization_id', $owner->organization_id)->whereNotNull('duplicate_of_lead_id')->latest()->limit(4)->get();

        return view('ads-doctor.index', [
            'settings' => $settings,
            'health' => $settings->health ? ['checks' => $settings->health, 'status' => $this->overall($settings->health)] : null,
            'junk' => $this->junk->stats($owner->organization_id),
            'recentJunk' => $recentJunk,
            'recentDuplicates' => $recentDuplicates,
            'audiences' => $audiences,
            'warmPool' => $warmPool,
            'report' => $this->doctor->latest($owner),
            'metaConnected' => \App\Models\MetaIntegration::where('organization_id', $owner->organization_id)->where('is_active', true)->exists(),
        ]);
    }

    public function runCheck(): RedirectResponse
    {
        $result = $this->health->check($this->owner());

        return back()->with($result['status'] === 'fail' ? 'error' : 'success', 'Sync check complete — ' . collect($result['checks'])->where('status', '!=', 'ok')->count() . ' channel(s) need attention.');
    }

    public function rescreen(): RedirectResponse
    {
        $counts = $this->junk->rescreen($this->owner());

        return back()->with('success', "Re-screened your leads: {$counts['junk']} junk, {$counts['duplicate']} duplicates, {$counts['nurture']} nurture-only.");
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $settings = $this->junk->settings($this->owner());

        $validated = $request->validate([
            'service_areas' => 'nullable|string|max:2000',
            'block_test_numbers' => 'sometimes|boolean',
            'anti_waste_enabled' => 'sometimes|boolean',
            'velocity_limit' => 'required|integer|min:2,max:10',
        ]);

        $areas = collect(preg_split('/[\n,]+/', $validated['service_areas'] ?? ''))->map(fn ($a) => trim($a))->filter()->values()->all();

        $settings->fill([
            'service_areas' => $areas,
            'block_test_numbers' => $request->boolean('block_test_numbers'),
            'anti_waste_enabled' => $request->boolean('anti_waste_enabled'),
            'velocity_limit' => (int) $validated['velocity_limit'],
        ])->save();

        return back()->with('success', 'Junk Shield settings saved. Re-screen to apply them to existing leads.');
    }

    public function toggleAudience(RetargetingAudience $audience): RedirectResponse
    {
        abort_if($audience->user_id !== $this->owner()->id, 403);
        $audience->update(['enabled' => ! $audience->enabled]);

        return back()->with('success', $audience->name . ($audience->enabled ? ' enabled.' : ' paused.'));
    }

    public function syncAudiences(): RedirectResponse
    {
        SyncAudiencesJob::dispatch($this->owner()->id)->onQueue('default');

        return back()->with('success', 'Syncing audiences to Meta in the background — phones are hashed before upload. Refresh in a minute.');
    }

    public function generateReport(): RedirectResponse
    {
        $report = $this->doctor->generate($this->owner());

        return back()->with('success', 'Ads Doctor report generated: ' . count($report->insights['findings'] ?? []) . ' findings.');
    }

    public function applyFix(AdsDoctorReport $report, int $index): RedirectResponse
    {
        abort_if($report->user_id !== $this->owner()->id, 403);
        $applied = $report->applied ?? [];
        $applied[$index] = now()->toDateTimeString();
        $report->forceFill(['applied' => $applied])->save();

        return back()->with('success', 'Marked as applied. The next Monday report will re-check it.');
    }

    protected function overall(array $checks): string
    {
        $statuses = array_column($checks, 'status');

        return in_array('fail', $statuses, true) ? 'fail' : (in_array('warn', $statuses, true) ? 'warn' : 'ok');
    }

    protected function owner()
    {
        return auth()->user()->getBusinessOwner() ?? auth()->user();
    }
}
