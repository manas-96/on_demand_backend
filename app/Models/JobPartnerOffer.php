<?php

namespace App\Models;

use App\Enums\PartnerOfferStatus;
use Database\Factories\JobPartnerOfferFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A company's offer of one job to an independent pro, for a fixed fee, as a helper.
 * Offers sent together share a `slot`: the first pro to accept fills it.
 */
class JobPartnerOffer extends Model
{
    /** @use HasFactory<JobPartnerOfferFactory> */
    use HasFactory;

    /** Only on offers sent before pros were limited to helping; new offers are always helper. */
    public const ROLE_PRIMARY = 'primary';

    public const ROLE_HELPER = 'helper';

    protected $fillable = [
        'slot',
        'service_request_id',
        'company_id',
        'pro_id',
        'role',
        'fee',
        'callout_fee',
        'message',
        'status',
        'expires_at',
        'responded_at',
        'released_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PartnerOfferStatus::class,
            'fee' => 'decimal:2',
            'callout_fee' => 'decimal:2',
            'expires_at' => 'datetime',
            'responded_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(User::class, 'company_id');
    }

    public function pro(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pro_id');
    }

    /**
     * Sent and not yet expired: the pro can still accept.
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', PartnerOfferStatus::Sent->value)->where('expires_at', '>', now());
    }

    public function isOpen(): bool
    {
        return $this->status === PartnerOfferStatus::Sent && $this->expires_at->isFuture();
    }

    public function isExpired(): bool
    {
        return $this->status === PartnerOfferStatus::Sent && ! $this->expires_at->isFuture();
    }

    /**
     * The status to show, with "expired" for sent offers past their deadline.
     */
    public function displayStatus(): string
    {
        return $this->isExpired() ? 'expired' : $this->status->value;
    }

    public function displayStatusLabel(): string
    {
        return $this->isExpired() ? 'Expired' : $this->status->label();
    }

    public function roleLabel(): string
    {
        return $this->role === self::ROLE_PRIMARY ? 'Lead technician' : 'Helper';
    }
}
