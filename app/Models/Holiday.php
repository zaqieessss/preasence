<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    protected $fillable = [
        'date',
        'type',
        'name',
        'description',
        'target_user_ids',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'target_user_ids' => 'array',
        ];
    }

    public function isWorkdayForUser(User|int|null $user): bool
    {
        if ($this->type !== 'workday') {
            return false;
        }

        if (empty($this->target_user_ids)) {
            return true;
        }

        $userId = $user instanceof User ? $user->id : $user;

        return $userId !== null
            && in_array((int) $userId, array_map('intval', $this->target_user_ids), true);
    }
}
