<?php

namespace App\Notifications;

use App\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewLeadNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected Lead $lead
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'lead_id' => $this->lead->id,
            'lead_name' => $this->lead->name,
            'lead_phone' => $this->lead->phone,
            'lead_source' => $this->lead->source_label,
            'source_icon' => $this->lead->source_icon,
            'campaign' => $this->lead->source_campaign,
            'message' => "New lead: {$this->lead->name}" .
                ($this->lead->source_campaign ? " from campaign \"{$this->lead->source_campaign}\"" : '') .
                " via {$this->lead->source_label}",
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('🔔 New Lead: ' . $this->lead->name)
            ->greeting('New Lead Captured!')
            ->line("**Name:** {$this->lead->name}")
            ->line("**Phone:** {$this->lead->phone}")
            ->line("**Source:** {$this->lead->source_label}")
            ->line("**Campaign:** " . ($this->lead->source_campaign ?? '—'))
            ->action('View Lead', route('leads.show', $this->lead))
            ->line('Respond quickly for best results!');
    }
}