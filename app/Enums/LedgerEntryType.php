<?php

namespace App\Enums;

/**
 * A movement in a provider's payout balance.
 */
enum LedgerEntryType: string
{
    /** Net earnings of a paid job (job total − platform commission + tips). */
    case JobEarning = 'job_earning';

    /** A correction an admin made, with a reason (positive or negative). */
    case Adjustment = 'adjustment';

    /** Partner job: the fee the company pays an independent pro (pro +, company −). */
    case PartnerFee = 'partner_fee';

    /** Partner job: the customer's tip, passed to the partner pro who led the job (pro +, company −). */
    case PartnerTip = 'partner_tip';

    /** Partner job cut short after the pro arrived: the call-out fee (pro +, company −). */
    case CalloutFee = 'callout_fee';

    public function label(): string
    {
        return match ($this) {
            self::JobEarning => 'Job payment',
            self::Adjustment => 'Adjustment',
            self::PartnerFee => 'Partner job fee',
            self::PartnerTip => 'Tip',
            self::CalloutFee => 'Call-out fee',
        };
    }
}
