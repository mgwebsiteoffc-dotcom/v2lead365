<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Per-workspace booking rules: slot length, working window, reminders and token payment. */
class BookingSetting extends Model
{
    use HasFactory;

    public const DEFAULTS = [
        'slot_minutes' => 30,
        'daily_start' => '10:00',
        'daily_end' => '18:00',
        'days_ahead' => 14,
        'weekly_off' => ['Sunday'],
        'buffer_minutes' => 0,
        'reminders' => ['-24h', '-2h'],
        'confirmation_message' => null,
        'reminder_message' => null,
        'reminder_template' => null,
        'paid_stage_id' => null,
        'allow_reschedule' => true,
        'token_amount' => 0,
        'currency' => 'INR',
        'timezone' => 'Asia/Kolkata',
    ];

    protected $fillable = [
        'organization_id', 'slot_minutes', 'daily_start', 'daily_end', 'days_ahead', 'weekly_off',
        'buffer_minutes', 'reminders', 'confirmation_message', 'reminder_message', 'reminder_template', 'paid_stage_id', 'allow_reschedule',
        'token_amount', 'currency', 'timezone',
    ];

    protected $casts = [
        'weekly_off' => 'array',
        'reminders' => 'array',
        'allow_reschedule' => 'boolean',
        'token_amount' => 'decimal:2',
    ];

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    /** reminder offsets in minutes, e.g. ['-24h', '-2h'] → [1440, 120] */
    public function reminderMinutes(): array
    {
        return collect($this->reminders ?? ['-24h', '-2h'])
            ->map(fn ($offset) => self::offsetToMinutes((string) $offset))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    public static function offsetToMinutes(string $offset): int
    {
        if (! preg_match('/^-(\d+)([hm])$/', trim($offset), $m)) {
            return 0;
        }

        return (int) $m[1] * ($m[2] === 'h' ? 60 : 1);
    }
}
