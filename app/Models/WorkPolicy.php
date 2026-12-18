<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkPolicy extends Model
{
    protected $fillable = [
        'name',
        'work_mode',
        'start_time',
        'end_time',
        'earliest_check_in_time',
        'late_tolerance_minutes',
        'weekly_grace_quota',
        'working_days',
        'require_gps_radius',
        'require_logbook',
        'is_flexible_hours',
    ];

    protected function casts(): array
    {
        return [
            'working_days' => 'array',
            'late_tolerance_minutes' => 'integer',
            'weekly_grace_quota' => 'integer',
            'require_gps_radius' => 'boolean',
            'require_logbook' => 'boolean',
            'is_flexible_hours' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
