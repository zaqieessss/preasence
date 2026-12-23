<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'is_half_day',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
        'reason',
        'attachment_path',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    protected function casts(): array
    {
        return [
            'is_half_day' => 'boolean',
            'start_date' => 'date',
            'end_date' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function formattedTimeRange(): ?string
    {
        if (! $this->is_half_day || ! $this->start_time || ! $this->end_time) {
            return null;
        }

        return substr((string) $this->start_time, 0, 5).' – '.substr((string) $this->end_time, 0, 5).' WIB';
    }

    /**
     * Resolve effective check-in start time for a user on a given date,
     * adjusting for an approved morning half-day leave (e.g. 08:00–12:00 => 12:00).
     */
    public static function effectiveCheckInStartTime(int $userId, Carbon $date, string $policyStartTime = '08:00:00'): Carbon
    {
        $baseStart = $date->copy()->setTimeFromTimeString($policyStartTime);

        $halfDayLeave = static::where('user_id', $userId)
            ->where('status', 'approved')
            ->where('is_half_day', true)
            ->whereDate('start_date', '<=', $date->toDateString())
            ->whereDate('end_date', '>=', $date->toDateString())
            ->first();

        if ($halfDayLeave && $halfDayLeave->start_time && $halfDayLeave->end_time) {
            $leaveStart = $date->copy()->setTimeFromTimeString($halfDayLeave->start_time);
            $leaveEnd = $date->copy()->setTimeFromTimeString($halfDayLeave->end_time);

            if ($leaveStart->lte($baseStart) && $leaveEnd->gt($baseStart)) {
                return $leaveEnd;
            }
        }

        return $baseStart;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
