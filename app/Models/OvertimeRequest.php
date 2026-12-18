<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OvertimeRequest extends Model
{
    protected $fillable = [
        'user_id',
        'attendance_id',
        'date',
        'start_time',
        'end_time',
        'overtime_minutes',
        'reason',
        'supervisor_name',
        'check_out_at',
        'check_out_lat',
        'check_out_lng',
        'check_out_photo',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'overtime_minutes' => 'integer',
            'check_out_at' => 'datetime',
            'check_out_lat' => 'float',
            'check_out_lng' => 'float',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
