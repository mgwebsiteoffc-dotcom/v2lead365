<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Row written by AutomationService when an automation fires for a lead
 * (lead assignment, stage change, WhatsApp sent, …). The service inserts the
 * notification directly, so this class only needs to exist for the stored
 * `type` and to render if Laravel ever resolves it.
 */
class AutomationNotification extends Notification
{
    use Queueable;

    public function __construct(public array $data = []) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return $this->data;
    }
}
