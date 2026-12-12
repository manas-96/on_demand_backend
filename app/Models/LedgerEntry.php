<?php

namespace App\Models;

use App\Enums\LedgerEntryType;
use Database\Factories\LedgerEntryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One movement in a provider's payout balance (signed amount). Unpaid-out entries are pending until
 * `available_at`, then available to request; requested and paid entries belong to a payout.
 */
class LedgerEntry extends Model
{
    /** @use HasFactory<LedgerEntryFactory> */
    use HasFactory;

    protected $fillable = [
        'payee_id',
        'type',
        'amount',
        'description',
        'service_request_id',
        'provider_earning_id',
        'partner_offer_id',
        'available_at',
        'payout_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => LedgerEntryType::class,
            'amount' => 'decimal:2',
            'available_at' => 'datetime',
        ];
    }

    public function payee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payee_id');
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(Payout::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Not part of any payout yet.
     *
     * @param  Builder<self>  $query
     */
    public function scopeUnsettled(Builder $query): void
    {
        $query->whereNull('payout_id');
    }

    /**
     * Not part of a payout and past its holding period.
     *
     * @param  Builder<self>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query->whereNull('payout_id')->where('available_at', '<=', now());
    }

    public function isPending(): bool
    {
        return $this->payout_id === null && $this->available_at->isFuture();
    }
}
