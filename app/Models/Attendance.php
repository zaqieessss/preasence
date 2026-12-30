<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Attendance extends Model
{
    protected $fillable = [
        'user_id',
        'office_location_id',
        'date',
        'work_mode',
        'check_in_at',
        'check_in_lat',
        'check_in_lng',
        'check_in_photo',
        'check_in_status',
        'late_minutes',
        'used_grace_tolerance',
        'approval_status',
        'approved_by',
        'approved_at',
        'approval_note',
        'check_out_at',
        'check_out_lat',
        'check_out_lng',
        'check_out_photo',
        'checkout_approval_status',
        'checkout_approved_by',
        'checkout_approved_at',
        'checkout_approval_note',
        'work_duration_minutes',
        'logbook_note',
        'is_corrected',
        'times_edited_at',
        'check_in_edited_at',
        'check_out_edited_at',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'check_in_at' => 'datetime',
            'approved_at' => 'datetime',
            'check_out_at' => 'datetime',
            'checkout_approved_at' => 'datetime',
            'check_in_lat' => 'float',
            'check_in_lng' => 'float',
            'check_out_lat' => 'float',
            'check_out_lng' => 'float',
            'late_minutes' => 'integer',
            'work_duration_minutes' => 'integer',
            'used_grace_tolerance' => 'boolean',
            'is_corrected' => 'boolean',
            'times_edited_at' => 'datetime',
            'check_in_edited_at' => 'datetime',
            'check_out_edited_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function officeLocation(): BelongsTo
    {
        return $this->belongsTo(OfficeLocation::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function checkoutApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checkout_approved_by');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class);
    }

    public function overtimeRequest(): HasOne
    {
        return $this->hasOne(OvertimeRequest::class);
    }
}
