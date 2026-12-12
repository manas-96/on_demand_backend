<?php

namespace App\Models;

use App\Enums\ProviderDocumentType;
use Database\Factories\ProviderDocumentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A verification document a provider uploaded (ID, photo, insurance, business registration).
 * Files live on the private `local` disk and are only served to admins.
 */
class ProviderDocument extends Model
{
    /** @use HasFactory<ProviderDocumentFactory> */
    use HasFactory;

    public const DISK = 'local';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'provider_profile_id',
        'type',
        'file_path',
        'original_name',
        'mime_type',
        'size',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ProviderDocumentType::class,
            'size' => 'integer',
        ];
    }

    public function providerProfile(): BelongsTo
    {
        return $this->belongsTo(ProviderProfile::class);
    }
}
