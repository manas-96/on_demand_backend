<?php

namespace App\Models;

use App\Enums\PayoutMethod;
use App\Enums\ProviderType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProviderProfile extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'provider_type',
        'payout_method',
        'payout_details',
        'payout_details_changed_at',
        'company_name',
        'business_registration',
        'address',
        'service_radius_km',
        'commission',
        'latitude',
        'longitude',
        'is_approved',
        'is_accepting_jobs',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'provider_type' => ProviderType::class,
            'payout_method' => PayoutMethod::class,
            // Bank / PayPal / Zelle details: stored encrypted.
            'payout_details' => 'encrypted:array',
            'payout_details_changed_at' => 'datetime',
            'service_radius_km' => 'decimal:2',
            'commission' => 'decimal:2',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_approved' => 'boolean',
            'is_accepting_jobs' => 'boolean',
        ];
    }

    /**
     * Get the user account associated with the provider profile.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Verification documents uploaded at registration (or when upgrading to a company).
     */
    public function documents(): HasMany
    {
        return $this->hasMany(ProviderDocument::class);
    }

    /**
     * One person who is both the provider and its only technician: no team of their own.
     */
    public function isIndividual(): bool
    {
        return $this->provider_type === ProviderType::Individual;
    }

    /**
     * Get technicians belonging to this provider profile.
     */
    public function technicians(): HasMany
    {
        return $this->hasMany(TechnicianProfile::class, 'provider_profile_id');
    }

    /**
     * Get provider service offerings.
     */
    public function providerServices(): HasMany
    {
        return $this->hasMany(ProviderService::class, 'provider_profile_id');
    }

    /**
     * Get services offered by this provider profile.
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'provider_services', 'provider_profile_id', 'service_id')
            ->withPivot(['custom_price', 'is_offered'])
            ->withTimestamps();
    }
}
