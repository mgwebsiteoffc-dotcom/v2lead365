<?php

namespace App\Http\Controllers\Modules;

use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\StaffProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PayrollController extends ModuleController
{
    public function index(): View
    {
        $runs = PayrollRun::where('organization_id', $this->orgId())->latest('month')->paginate(12);

        return view('modules.payroll.index', [
            'runs' => $runs,
            'staffWithSalary' => StaffProfile::where('organization_id', $this->orgId())->whereNotNull('monthly_salary')->count(),
            'currentMonth' => now()->format('Y-m'),
        ]);
    }

    /** Build (or rebuild) the month's payroll from staff salary + attendance + approved leave. */
    public function generate(Request $request): RedirectResponse
    {
        $data = $request->validate(['month' => ['required', 'string', 'regex:/^\d{4}-\d{2}$/']]);
        $start = Carbon::createFromFormat('Y-m', $data['month'])->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $daysInMonth = $start->daysInMonth;

        $run = PayrollRun::updateOrCreate(
            ['organization_id' => $this->orgId(), 'month' => $data['month']],
            ['status' => 'draft', 'created_by' => $request->user()->id]
        );
        $run->items()->delete();

        $profiles = StaffProfile::where('organization_id', $this->orgId())->whereNotNull('monthly_salary')->with('user')->get();
        $count = 0;

        foreach ($profiles as $profile) {
            $present = Attendance::where('organization_id', $this->orgId())->where('user_id', $profile->user_id)->where('status', 'present')->whereBetween('date', [$start->toDateString(), $end->toDateString()])->count();
            $halfDays = Attendance::where('organization_id', $this->orgId())->where('user_id', $profile->user_id)->where('status', 'half_day')->whereBetween('date', [$start->toDateString(), $end->toDateString()])->count();
            $leaveDays = LeaveRequest::where('organization_id', $this->orgId())->where('user_id', $profile->user_id)->where('status', 'approved')->where(fn ($q) => $q->whereBetween('from_date', [$start->toDateString(), $end->toDateString()])->orWhereBetween('to_date', [$start->toDateString(), $end->toDateString()]))->get()->sum(fn (LeaveRequest $leave) => $this->overlapDays($leave, $start, $end));

            $paidDays = round($present + ($halfDays * 0.5) + $leaveDays, 1);
            $salary = (int) $profile->monthly_salary;
            $net = (int) round($salary * min(1, $paidDays / $daysInMonth));

            PayrollItem::create([
                'payroll_run_id' => $run->id,
                'user_id' => $profile->user_id,
                'designation' => $profile->designation,
                'monthly_salary' => $salary,
                'days_in_month' => $daysInMonth,
                'days_present' => (int) $present + (int) $halfDays,
                'leave_days' => (int) $leaveDays,
                'net_pay' => $net,
            ]);
            $count++;
        }

        return redirect()->route('payroll.show', $run)->with('success', "Payroll for {$start->format('M Y')} generated for {$count} staff member(s).");
    }

    protected function overlapDays(LeaveRequest $leave, Carbon $start, Carbon $end): int
    {
        $from = $leave->from_date->max($start);
        $to = $leave->to_date->min($end);

        return $to->lessThan($from) ? 0 : ($from->diffInDays($to) + 1);
    }

    public function show(PayrollRun $run): View
    {
        $this->guard($run);

        return view('modules.payroll.show', [
            'run' => $run->load('items.user'),
            'total' => (int) $run->items()->sum('net_pay'),
        ]);
    }

    public function markPaid(PayrollRun $run): RedirectResponse
    {
        $this->guard($run);
        $run->update(['status' => 'paid']);

        return back()->with('success', 'Payroll marked as paid.');
    }
}
