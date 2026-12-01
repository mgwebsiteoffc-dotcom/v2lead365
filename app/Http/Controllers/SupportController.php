<?php

namespace App\Http\Controllers;

use App\Models\SuperAdmin;
use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use App\Models\SystemLog;
use App\Models\User;
use App\Notifications\SupportTicketUpdate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class SupportController extends Controller
{
    public const CATEGORIES = ['general', 'bug', 'feature_request', 'billing', 'integration'];
    public const PRIORITIES = ['low', 'medium', 'high', 'urgent'];

    /**
     * List the organization's support tickets.
     */
    public function index(Request $request): View
    {
        $query = SupportTicket::forOrganization($this->organizationId())
            ->with(['user', 'assignedAdmin'])
            ->withCount(['publicReplies as replies_count']);

        if (in_array($request->status, ['open', 'in_progress', 'waiting', 'resolved', 'closed'], true)) {
            $query->where('status', $request->status);
        }

        $tickets = $query->latest()->paginate(15)->withQueryString();

        $stats = [
            'open' => SupportTicket::forOrganization($this->organizationId())->whereNotIn('status', ['resolved', 'closed'])->count(),
            'resolved' => SupportTicket::forOrganization($this->organizationId())->whereIn('status', ['resolved', 'closed'])->count(),
        ];

        return view('support.index', compact('tickets', 'stats'));
    }

    /**
     * New ticket form.
     */
    public function create(): View
    {
        return view('support.create', [
            'categories' => self::CATEGORIES,
            'priorities' => self::PRIORITIES,
        ]);
    }

    /**
     * Open a new ticket.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:150',
            'description' => 'required|string|max:5000',
            'category' => 'required|in:' . implode(',', self::CATEGORIES),
            'priority' => 'required|in:' . implode(',', self::PRIORITIES),
        ]);

        $ticket = SupportTicket::create([
            'organization_id' => $this->organizationId(),
            'user_id' => Auth::id(),
            'subject' => $validated['subject'],
            'description' => $validated['description'],
            'category' => $validated['category'],
            'priority' => $validated['priority'],
            'status' => 'open',
        ]);

        $this->notifyStaff($ticket, "New ticket {$ticket->ticket_number}: {$ticket->subject}");

        SystemLog::log(
            'support_ticket_created',
            "New support ticket {$ticket->ticket_number} from {$this->organization()->name}: {$ticket->subject}",
            null,
            ['model_type' => SupportTicket::class, 'model_id' => $ticket->id]
        );

        return redirect()->route('support.show', $ticket)
            ->with('success', "Ticket {$ticket->ticket_number} created. Our team will get back to you soon.");
    }

    /**
     * View a ticket thread.
     */
    public function show(SupportTicket $ticket): View
    {
        $this->authorizeTicket($ticket);

        $ticket->load([
            'user',
            'assignedAdmin',
            'publicReplies' => fn ($q) => $q->with('replier')->oldest(),
        ]);

        return view('support.show', compact('ticket'));
    }

    /**
     * Post a customer reply.
     */
    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $this->authorizeTicket($ticket);

        $validated = $request->validate([
            'message' => 'required|string|max:5000',
        ]);

        if ($ticket->status === 'closed') {
            return back()->with('error', 'This ticket is closed. Please open a new ticket.');
        }

        SupportTicketReply::create([
            'support_ticket_id' => $ticket->id,
            'replier_type' => User::class,
            'replier_id' => Auth::id(),
            'message' => $validated['message'],
            'is_internal_note' => false,
        ]);

        // A customer reply re-opens a resolved ticket and flags waiting ones.
        if (in_array($ticket->status, ['resolved', 'waiting'], true)) {
            $ticket->update(['status' => 'open']);
        }

        $this->notifyStaff($ticket, "{$ticket->ticket_number}: customer replied");

        return back()->with('success', 'Reply sent.');
    }

    /**
     * Let the customer resolve their own ticket.
     */
    public function close(SupportTicket $ticket): RedirectResponse
    {
        $this->authorizeTicket($ticket);

        if (!$ticket->isClosed()) {
            $ticket->update(['status' => 'resolved']);
        }

        return back()->with('success', 'Ticket marked as resolved.');
    }

    /**
     * Reopen a resolved ticket.
     */
    public function reopen(SupportTicket $ticket): RedirectResponse
    {
        $this->authorizeTicket($ticket);

        if ($ticket->status === 'resolved') {
            $ticket->update(['status' => 'open']);
            $this->notifyStaff($ticket, "{$ticket->ticket_number}: customer reopened the ticket");
        }

        return back()->with('success', 'Ticket reopened.');
    }

    protected function authorizeTicket(SupportTicket $ticket): void
    {
        abort_unless($ticket->organization_id === $this->organizationId(), 404);
    }

    protected function notifyStaff(SupportTicket $ticket, string $summary): void
    {
        $recipients = SuperAdmin::where('is_active', true)
            ->when($ticket->assigned_admin_id, fn ($q) => $q->orWhere('id', $ticket->assigned_admin_id))
            ->get();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new SupportTicketUpdate($ticket, $summary, 'staff'));
        }
    }
}
