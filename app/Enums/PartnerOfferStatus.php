<?php

namespace App\Enums;

/**
 * Where a partner offer stands. "Expired" is not stored: a sent offer past expires_at is expired.
 */
enum PartnerOfferStatus: string
{
    case Sent = 'sent';
    case Accepted = 'accepted';
    case Declined = 'declined';

    /** The company took the offer back before anyone accepted. */
    case Withdrawn = 'withdrawn';

    /** Another pro accepted the same slot first. */
    case Superseded = 'superseded';

    /** The pro came off the job after accepting (removed, replaced, or the job was cancelled). */
    case Released = 'released';

    public function label(): string
    {
        return match ($this) {
            self::Sent => 'Waiting',
            self::Accepted => 'Accepted',
            self::Declined => 'Declined',
            self::Withdrawn => 'Withdrawn',
            self::Superseded => 'Taken by another pro',
            self::Released => 'Released',
        };
    }
}
