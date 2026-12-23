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
        'check_in_at',
        'check_in_lat',
        'check_in_lng',
        'check_in_photo',
        'check_out_at',
        'check_out_lat',
        'check_out_lng',
        'check_out_photo',
        'proof_attachment',
        'proof_deadline_at',
        'start_time_edited_at',
        'end_time_edited_at',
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
            'check_in_at' => 'datetime',
            'check_in_lat' => 'float',
            'check_in_lng' => 'float',
            'check_out_at' => 'datetime',
            'check_out_lat' => 'float',
            'check_out_lng' => 'float',
            'proof_deadline_at' => 'datetime',
            'start_time_edited_at' => 'datetime',
            'end_time_edited_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function isProofExpired(): bool
    {
        return ! $this->proof_attachment
            && $this->proof_deadline_at !== null
            && now()->gt($this->proof_deadline_at);
    }

    public function proofDaysRemaining(): ?int
    {
        if ($this->proof_attachment || ! $this->proof_deadline_at) {
            return null;
        }

        if (now()->gt($this->proof_deadline_at)) {
            return 0;
        }

        return (int) min(3, max(1, ceil(now()->diffInHours($this->proof_deadline_at) / 24)));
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
