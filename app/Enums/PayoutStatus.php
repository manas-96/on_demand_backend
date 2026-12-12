<?php

namespace App\Enums;

/**
 * A provider's payout request: an admin sends the money outside the app, then marks it paid (or rejects it).
 */
enum PayoutStatus: string
{
    case Requested = 'requested';
    case Paid = 'paid';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Requested',
            self::Paid => 'Paid',
            self::Rejected => 'Rejected',
        };
    }
}
