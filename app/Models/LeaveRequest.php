<?php

namespace App\Models;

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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
