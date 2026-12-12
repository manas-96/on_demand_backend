<?php

namespace App\Models;

use App\Enums\PayoutMethod;
use App\Enums\PayoutStatus;
use Database\Factories\PayoutFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A provider's request to be paid their available balance. An admin sends the money outside the app, then
 * marks it paid (with a reference) or rejects it (the entries return to the available balance).
 */
class Payout extends Model
{
    /** @use HasFactory<PayoutFactory> */
    use HasFactory;

    protected $fillable = [
        'payee_id',
        'amount',
        'status',
        'method',
        'destination',
        'requested_at',
        'processed_by',
        'processed_at',
        'paid_on',
        'reference',
        'note',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => PayoutStatus::class,
            'method' => PayoutMethod::class,
            // Bank details: stored encrypted.
            'destination' => 'encrypted:array',
            'requested_at' => 'datetime',
            'processed_at' => 'datetime',
            'paid_on' => 'date',
        ];
    }

    public function payee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payee_id');
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function isOpen(): bool
    {
        return $this->status === PayoutStatus::Requested;
    }
}
