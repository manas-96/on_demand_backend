<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Caps how many customer accounts one network (IP) can create, on the web and in the app. Only accounts
 * actually created count, so typos and validation errors never lock anyone out; the routes keep a loose
 * per-minute throttle against floods.
 */
class CustomerSignupLimit
{
    public const MAX_ACCOUNTS = 5;

    public const DECAY_SECONDS = 3600;

    /**
     * Null when another account may be created; otherwise a message saying when to try again.
     */
    public function refusal(Request $request): ?string
    {
        $key = $this->key($request);

        if (! RateLimiter::tooManyAttempts($key, self::MAX_ACCOUNTS)) {
            return null;
        }

        $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));

        return "Too many accounts were created from this network. Please try again in {$minutes} minute".($minutes === 1 ? '' : 's').'.';
    }

    public function recordSignup(Request $request): void
    {
        RateLimiter::hit($this->key($request), self::DECAY_SECONDS);
    }

    private function key(Request $request): string
    {
        return 'customer-signups:'.$request->ip();
    }
}
