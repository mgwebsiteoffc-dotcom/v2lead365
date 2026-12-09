<?php

namespace App\Notifications;

use App\Models\FollowUp;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class FollowUpReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected FollowUp $followUp
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'lead_id' => $this->followUp->lead_id,
            'lead_name' => $this->followUp->lead?->name,
            'follow_up_type' => $this->followUp->type,
            'scheduled_at' => $this->followUp->scheduled_at->format('h:i A'),
            'source_icon' => 'clock',
            'message' => "Reminder: " . ucfirst($this->followUp->type) . " follow-up with {$this->followUp->lead?->name} at {$this->followUp->scheduled_at->format('h:i A')}",
        ];
    }
}