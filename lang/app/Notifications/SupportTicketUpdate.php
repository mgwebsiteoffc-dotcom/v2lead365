<?php

namespace App\Notifications;

use App\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * In-app notification for support ticket activity — sent to the customer when
 * staff replies, and to staff when a customer opens or replies to a ticket.
 */
class SupportTicketUpdate extends Notification
{
    use Queueable;

    public function __construct(
        protected SupportTicket $ticket,
        protected string $summary,
        protected string $audience = 'customer'
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'ticket_id' => $this->ticket->id,
            'ticket_number' => $this->ticket->ticket_number,
            'subject' => $this->ticket->subject,
            'audience' => $this->audience,
            'source_icon' => 'ticket',
            'message' => $this->summary,
        ];
    }
}
