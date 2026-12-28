<?php

namespace App\Services\Provider;

use App\Enums\ProviderDocumentType;
use App\Enums\ProviderType;
use App\Enums\UserRole;
use App\Models\ProviderDocument;
use App\Models\ProviderProfile;
use App\Models\ProviderService;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Provider registration, shared by the web form, the technician app and the admin panel. A self-registered
 * account starts with an unverified email and an unapproved profile; an admin reviews the uploaded documents
 * before approving. One added by an admin is verified and approved straight away.
 */
class ProviderRegistration
{
    public function __construct(private ProviderTechnicians $technicians) {}

    /**
     * @param  array<string, mixed>  $attributes  validated RegisterProviderRequest fields
     * @param  array<string, UploadedFile>  $documents  keyed by ProviderDocumentType value
     * @param  float|null  $commission  set by an admin; defaults to the platform fee
     */
    public function register(array $attributes, array $documents, ?float $commission = null): User
    {
        $type = ProviderType::from($attributes['provider_type']);
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($attributes, $documents, $commission, $type, &$storedPaths): User {
                $user = User::create([
                    'name' => $attributes['name'],
                    'email' => $attributes['email'],
                    'phone' => $attributes['phone'] ?? null,
                    'password' => Hash::make($attributes['password']),
                    'role' => UserRole::Provider,
                    'is_active' => true,
                ]);

                $profile = ProviderProfile::create([
                    'user_id' => $user->id,
                    'provider_type' => $type,
                    // An independent pro is shown to customers under their own name.
                    'company_name' => $type === ProviderType::Individual ? $attributes['name'] : $attributes['company_name'],
                    'business_registration' => $type === ProviderType::Company ? ($attributes['business_registration'] ?? null) : null,
                    'address' => $attributes['address'],
                    'latitude' => $attributes['latitude'],
                    'longitude' => $attributes['longitude'],
                    'service_radius_km' => $attributes['service_radius_km'],
                    // Same default commission for companies and independent pros.
                    'commission' => $commission ?? SystemSetting::getSettings()->platform_fee,
                    'is_approved' => false,
                    'is_accepting_jobs' => true,
                ]);

                $this->attachServicesForCategories($profile, $attributes['categories']);

                foreach ($type->requiredDocuments() as $documentType) {
                    if (isset($documents[$documentType->value])) {
                        $storedPaths[] = $this->storeDocument($profile, $documentType, $documents[$documentType->value])->file_path;
                    }
                }

                return $user;
            });
        } catch (Throwable $exception) {
            Storage::disk(ProviderDocument::DISK)->delete($storedPaths);

            throw $exception;
        }
    }

    /**
     * A provider added by an admin: the email is trusted (no code) and the profile is approved.
     *
     * @param  array<string, mixed>  $attributes  validated StoreProviderRequest fields
     * @param  array<string, UploadedFile>  $documents  keyed by ProviderDocumentType value
     */
    public function registerApproved(array $attributes, array $documents, ?float $commission = null): ProviderProfile
    {
        return DB::transaction(function () use ($attributes, $documents, $commission): ProviderProfile {
            $user = $this->register($attributes, $documents, $commission);
            $user->markEmailAsVerified();
            $this->approve($user->providerProfile);

            return $user->providerProfile;
        });
    }

    /**
     * Admin approval. An independent pro does the jobs themselves, so their own technician profile is
     * switched on with the approval.
     */
    public function approve(ProviderProfile $profile): void
    {
        $profile->update(['is_approved' => true]);

        if ($profile->isIndividual()) {
            $this->technicians->enableSelf($profile->user);
        }
    }

    /**
     * An independent pro who starts hiring becomes a company: they keep their jobs and earnings, can add
     * technicians, and upload the company documents. Their own technician profile stays on.
     *
     * @param  array<string, UploadedFile>  $documents  keyed by ProviderDocumentType value
     */
    public function upgradeToCompany(ProviderProfile $profile, string $companyName, ?string $businessRegistration, array $documents): void
    {
        DB::transaction(function () use ($profile, $companyName, $businessRegistration, $documents): void {
            $profile->update([
                'provider_type' => ProviderType::Company,
                'company_name' => $companyName,
                'business_registration' => $businessRegistration,
            ]);

            foreach ($documents as $type => $file) {
                $this->storeDocument($profile, ProviderDocumentType::from($type), $file);
            }
        });
    }

    public function storeDocument(ProviderProfile $profile, ProviderDocumentType $type, UploadedFile $file): ProviderDocument
    {
        $path = $file->store('provider-documents/'.$profile->id, ProviderDocument::DISK);

        return $profile->documents()->create([
            'type' => $type,
            'file_path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);
    }

    /**
     * Selecting a main category also offers every service in its sub-categories.
     *
     * @param  array<int, int|string>  $categoryIds
     */
    private function attachServicesForCategories(ProviderProfile $providerProfile, array $categoryIds): void
    {
        $categoryIds = array_map('intval', $categoryIds);
        $withChildren = ServiceCategory::whereIn('parent_id', $categoryIds)->pluck('id')->merge($categoryIds)->unique();

        Service::whereIn('service_category_id', $withChildren)->pluck('id')->each(
            fn (int $serviceId) => ProviderService::create([
                'provider_profile_id' => $providerProfile->id,
                'service_id' => $serviceId,
                'is_offered' => true,
            ])
        );
    }
}
