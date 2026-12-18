<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use App\Notifications\PreasenceResetPasswordNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name',
    'email',
    'phone',
    'password',
    'role',
    'institution_or_division',
    'work_policy_id',
    'office_location_id',
    'supervisor_id',
    'supervisor_name',
    'avatar_path',
    'fcm_token',
    'fcm_updated_at',
    'is_active',
])]
#[Hidden(['password', 'remember_token', 'fcm_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function workPolicy(): BelongsTo
    {
        return $this->belongsTo(WorkPolicy::class);
    }

    public function officeLocation(): BelongsTo
    {
        return $this->belongsTo(OfficeLocation::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(User::class, 'supervisor_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function attendanceCorrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class);
    }

    public function overtimeRequests(): HasMany
    {
        return $this->hasMany(OvertimeRequest::class);
    }

    public function isAdminOrSupervisor(): bool
    {
        return in_array($this->role, ['admin', 'supervisor'], true);
    }

    public function isWorker(): bool
    {
        return in_array($this->role, ['pkl', 'magang', 'freelancer'], true);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new PreasenceResetPasswordNotification($token));
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'pkl' => 'Siswa PKL',
            'magang' => 'Magang Hub',
            'freelancer' => 'Freelancer',
            'supervisor' => 'Pembimbing',
            'admin' => 'Admin',
            default => strtoupper($this->role),
        };
    }
}
