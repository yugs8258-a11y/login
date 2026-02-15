<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoginAttempt extends Model
{
    protected $fillable = [
        'email',
        'ip_address',
        'attempts',
        'first_attempt_at',
        'last_attempt_at',
        'is_blocked',
        'blocked_until',
    ];

    protected $casts = [
        'first_attempt_at' => 'datetime',
        'last_attempt_at' => 'datetime',
        'blocked_until' => 'datetime',
    ];

    /**
     * Check if this login attempt is currently blocked
     */
    public function isBlocked(): bool
    {
        if (!$this->is_blocked) {
            return false;
        }

        if ($this->blocked_until && now()->isBefore($this->blocked_until)) {
            return true;
        }

        // Unblock if the block time has passed
        $this->update(['is_blocked' => false, 'blocked_until' => null]);
        return false;
    }

    /**
     * Get remaining blocked time in seconds
     */
    public function getRemainingBlockTime(): int
    {
        if (!$this->blocked_until) {
            return 0;
        }
        return max(0, now()->diffInSeconds($this->blocked_until, false));
    }
}
