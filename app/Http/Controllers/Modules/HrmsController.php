<?php

namespace App\Http\Controllers\Modules;

use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\StaffProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HrmsController extends ModuleController
{
    public function index(): View
    {
        $orgId = $this->orgId();
        $members = User::where('organization_id', $orgId)->where('is_active', true)->orderBy('name')->get();
        $profiles = StaffProfile::where('organization_id', $orgId)->get()->keyBy('user_id');
        $month = now()->format('Y-m');
        $start = now()->startOfMonth();
        $end = now()->endOfMonth();

        $present = Attendance::where('organization_id', $orgId)->whereIn('status', ['present', 'half_day'])->whereBetween('date', [$start->toDateString(), $end->toDateString()])->count();

        return view('modules.hrms.index', [
            'members' => $members,
            'profiles' => $profiles,
            'month' => $month,
            'presentThisMonth' => $present,
            'pendingLeaves' => LeaveRequest::where('organization_id', $orgId)->where('status', 'pending')->count(),
        ]);
    }

    public function storeProfile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer'],
            'designation' => ['nullable', 'string', 'max:120'],
            'department' => ['nullable', 'string', 'max:120'],
            'joining_date' => ['nullable', 'date'],
            'monthly_salary' => ['nullable', 'integer', 'min:0'],
            'location' => ['nullable', 'string', 'max:160'],
            'monthly_leave_days' => ['nullable', 'integer', 'between:0,10'],
        ]);
        $user = User::where('organization_id', $this->orgId())->whereKey($data['user_id'])->firstOrFail();
        $data['organization_id'] = $this->orgId();

        StaffProfile::updateOrCreate(['organization_id' => $this->orgId(), 'user_id' => $user->id], $data);

        return back()->with('success', 'Staff profile saved for ' . $user->name . '.');
    }

    public function updateProfile(Request $request, StaffProfile $profile): RedirectResponse
    {
        $this->guard($profile);
        $data = $request->validate([
            'designation' => ['nullable', 'string', 'max:120'],
            'department' => ['nullable', 'string', 'max:120'],
            'joining_date' => ['nullable', 'date'],
            'monthly_salary' => ['nullable', 'integer', 'min:0'],
            'location' => ['nullable', 'string', 'max:160'],
            'monthly_leave_days' => ['nullable', 'integer', 'between:0,10'],
        ]);
        $profile->update($data);

        return back()->with('success', 'Staff profile updated.');
    }

    /** Month grid for one member: one status select per day, saved in a single POST. */
    public function attendance(Request $request): View
    {
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->get('month')) ? $request->get('month') : now()->format('Y-m');
        $userId = (int) $request->get('user', $request->user()->id);
        $user = User::where('organization_id', $this->orgId())->whereKey($userId)->firstOrFail();

        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $days = [];
        for ($date = $start->copy(); $date->month === $start->month; $date->addDay()) {
            $days[] = $date->copy();
        }

        $marked = Attendance::where('organization_id', $this->orgId())->where('user_id', $user->id)->whereBetween('date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])->get()->keyBy(fn (Attendance $row) => $row->date->toDateString());

        return view('modules.hrms.attendance', [
            'member' => $user,
            'members' => $this->members(),
            'month' => $month,
            'days' => $days,
            'marked' => $marked,
            'statuses' => Attendance::STATUSES,
            'prev' => $start->copy()->subMonth()->format('Y-m'),
            'next' => $start->copy()->addMonth()->format('Y-m'),
        ]);
    }

    public function markAttendance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer'],
            'month' => ['required', 'string', 'regex:/^\d{4}-\d{2}$/'],
            'statuses' => ['nullable', 'array'],
            'statuses.*' => ['nullable', 'in:present,absent,leave,half_day'],
            'notes' => ['nullable', 'array'],
            'notes.*' => ['nullable', 'string', 'max:160'],
        ]);

        $user = User::where('organization_id', $this->orgId())->whereKey($data['user_id'])->firstOrFail();
        $monthStart = Carbon::createFromFormat('Y-m', $data['month'])->startOfMonth();
        $count = 0;

        foreach (($data['statuses'] ?? []) as $date => $status) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date) || Carbon::parse($date)->month !== $monthStart->month) {
                continue;
            }

            Attendance::updateOrCreate(
                ['organization_id' => $this->orgId(), 'user_id' => $user->id, 'date' => $date],
                ['status' => $status, 'note' => trim((string) ($data['notes'][$date] ?? '')) ?: null]
            );
            $count++;
        }

        return back()->with('success', "Attendance saved for {$count} day(s) of " . $monthStart->format('M Y') . '.');
    }

    public function leaves(Request $request): View
    {
        $query = LeaveRequest::where('organization_id', $this->orgId())->with('user')->latest('id');
        if (!$request->user()->isManager()) {
            $query->where('user_id', $request->user()->id);
        }

        return view('modules.hrms.leaves', ['leaves' => $query->paginate(30)]);
    }

    public function storeLeave(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        LeaveRequest::create($data + ['organization_id' => $this->orgId(), 'user_id' => $request->user()->id, 'status' => 'pending']);

        return back()->with('success', 'Leave request sent for approval.');
    }

    public function leaveStatus(Request $request, LeaveRequest $leave): RedirectResponse
    {
        $this->guard($leave);
        abort_unless($request->user()->isManager(), 403);

        $status = (string) $request->input('status');
        abort_unless(in_array($status, ['approved', 'rejected'], true), 422);
        $leave->update(['status' => $status, 'approved_by' => $request->user()->id]);

        if ($status === 'approved') {
            for ($date = $leave->from_date->copy(); $date <= $leave->to_date; $date->addDay()) {
                Attendance::updateOrCreate(['organization_id' => $this->orgId(), 'user_id' => $leave->user_id, 'date' => $date->toDateString()], ['status' => 'leave', 'note' => 'Approved leave']);
            }
        }

        return back()->with('success', 'Leave ' . $status . '.');
    }
}
