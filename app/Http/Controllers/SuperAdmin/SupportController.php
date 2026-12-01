<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function index(Request $request): View
    {
        $query = SupportTicket::with(['organization', 'user', 'assignedAdmin']);

        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->priority) {
            $query->where('priority', $request->priority);
        }
        if ($request->category) {
            $query->where('category', $request->category);
        }

        $tickets = $query->latest()->paginate(25)->withQueryString();

        $stats = [
            'open' => SupportTicket::where('status', 'open')->count(),
            'in_progress' => SupportTicket::where('status', 'in_progress')->count(),
            'total_today' => SupportTicket::whereDate('created_at', today())->count(),
        ];

        return view('super-admin.support.index', compact('tickets', 'stats'));
    }

    public function show(SupportTicket $ticket): View
    {
        $ticket->load([
            'organization',
            'user',
            'assignedAdmin',
            'replies' => fn($q) => $q->with('replier')->oldest(),
        ]);

        $admins = \App\Models\SuperAdmin::where('is_active', true)->get();

        return view('super-admin.support.show', compact('ticket', 'admins'));
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $request->validate([
            'message' => 'required|string|max:5000',
            'is_internal_note' => 'boolean',
        ]);

        $isInternal = $request->boolean('is_internal_note');

        SupportTicketReply::create([
            'support_ticket_id' => $ticket->id,
            'replier_type' => \App\Models\SuperAdmin::class,
            'replier_id' => Auth::guard('super_admin')->id(),
            'message' => $request->message,
            'is_internal_note' => $isInternal,
        ]);

        // Auto-update status
        if ($ticket->status === 'open') {
            $ticket->update(['status' => 'in_progress']);
        }

        // Let the customer know a staff member replied (internal notes stay hidden).
        if (!$isInternal && $ticket->user) {
            $ticket->user->notify(new \App\Notifications\SupportTicketUpdate(
                $ticket,
                "Support replied to {$ticket->ticket_number}: {$ticket->subject}",
                'customer'
            ));
        }

        return back()->with('success', 'Reply sent.');
    }

    public function updateStatus(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $request->validate([
            'status' => 'required|in:open,in_progress,waiting,resolved,closed',
        ]);

        $ticket->update(['status' => $request->status]);

        if (in_array($request->status, ['resolved', 'closed'], true) && $ticket->user) {
            $ticket->user->notify(new \App\Notifications\SupportTicketUpdate(
                $ticket,
                "Ticket {$ticket->ticket_number} was marked " . $request->status . " by support",
                'customer'
            ));
        }

        return back()->with('success', 'Ticket status updated.');
    }

    public function assignAdmin(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $request->validate([
            'assigned_admin_id' => 'nullable|exists:super_admins,id',
        ]);

        $ticket->update(['assigned_admin_id' => $request->assigned_admin_id]);

        return back()->with('success', 'Ticket assigned.');
    }
}