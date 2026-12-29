<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** A customer appointment — booked in WhatsApp, by a rep, or from a Flow response. */
class Booking extends Model
{
    use HasFactory;

    public const STATUS_TONE = [
        'scheduled' => 'bg-blue-50 text-blue-700',
        'confirmed' => 'bg-emerald-50 text-emerald-700',
        'completed' => 'bg-gray-100 text-gray-700',
        'cancelled' => 'bg-red-50 text-red-700',
        'no_show' => 'bg-amber-50 text-amber-700',
    ];

    protected $fillable = [
        'organization_id', 'lead_id', 'contact_id', 'user_id', 'whatsapp_account_id', 'name', 'phone',
        'source', 'slot_at', 'duration_minutes', 'status', 'rescheduled_to_booking_id', 'notes', 'meta',
        'reminders_sent', 'payment_link_id', 'payment_status', 'payment_amount', 'paid_at',
        'payment_reminders_sent', 'next_payment_reminder_at', 'cancelled_reason',
    ];

    protected $casts = [
        'slot_at' => 'datetime',
        'meta' => 'array',
        'reminders_sent' => 'array',
        'payment_amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'next_payment_reminder_at' => 'datetime',
    ];

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function contact()
    {
        return $this->belongsTo(Contact::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function whatsappAccount()
    {
        return $this->belongsTo(WhatsappAccount::class);
    }

    public function rescheduledTo()
    {
        return $this->belongsTo(self::class, 'rescheduled_to_booking_id');
    }

    public function isUpcoming(): bool
    {
        return in_array($this->status, ['scheduled', 'confirmed'], true) && $this->slot_at?->isFuture();
    }

    public function scopeUpcoming($query)
    {
        return $query->whereIn('status', ['scheduled', 'confirmed'])->where('slot_at', '>=', now());
    }

    public function scopeBetween($query, $from, $to)
    {
        return $query->whereBetween('slot_at', [$from, $to]);
    }
}
