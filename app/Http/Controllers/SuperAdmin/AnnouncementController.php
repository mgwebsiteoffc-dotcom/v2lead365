<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        $announcements = Announcement::latest()->paginate(20);
        return view('super-admin.announcements.index', compact('announcements'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string|max:2000',
            'type' => 'required|in:info,warning,success,danger',
            'target' => ['required', \Illuminate\Validation\Rule::in(array_merge(['all'], \App\Models\SubscriptionPlan::pluck('plan_key')->all()))],
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after:starts_at',
            'is_dismissible' => 'boolean',
        ]);

        Announcement::create(array_merge($request->all(), [
            'super_admin_id' => Auth::guard('super_admin')->id(),
            'is_active' => true,
        ]));

        return back()->with('success', 'Announcement created.');
    }

    public function toggleStatus(Announcement $announcement): RedirectResponse
    {
        $announcement->update(['is_active' => !$announcement->is_active]);
        return back()->with('success', 'Announcement ' . ($announcement->is_active ? 'activated' : 'deactivated'));
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();
        return back()->with('success', 'Announcement deleted.');
    }
}