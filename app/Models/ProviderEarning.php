<?php

namespace App\Models;

use App\Services\Provider\PartnerOffers;
use App\Services\Provider\ProviderPayouts;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProviderEarning extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider_id',
        'service_request_id',
        'invoice_id',
        'gross_amount',
        'platform_fee',
        'net_amount',
    ];

    /**
     * Every recorded job earning feeds the provider's payout balance.
     */
    protected static function booted(): void
    {
        static::saved(function (ProviderEarning $earning): void {
            app(ProviderPayouts::class)->recordEarning($earning);
            app(PartnerOffers::class)->settleJob($earning);
        });
    }

    protected function casts(): array
    {
        return [
            'gross_amount' => 'decimal:2',
            'platform_fee' => 'decimal:2',
            'net_amount' => 'decimal:2',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
