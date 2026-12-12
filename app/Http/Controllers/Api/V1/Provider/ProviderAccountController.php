<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\UpdateProviderPasswordRequest;
use App\Http\Requests\Provider\UpdateProviderProfileRequest;
use App\Http\Requests\Provider\UpgradeToCompanyRequest;
use App\Http\Resources\Provider\ProviderAccountResource;
use App\Http\Resources\Provider\TechnicianResource;
use App\Models\TechnicianProfile;
use App\Services\Provider\ProviderAccount;
use App\Services\Provider\ProviderRegistration;
use App\Services\Provider\ProviderTechnicians;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProviderAccountController extends Controller
{
    public function __construct(private ProviderAccount $account) {}

    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Provider profile retrieved.',
            'data' => new ProviderAccountResource($request->user()->load('providerProfile')),
        ]);
    }

    public function update(UpdateProviderProfileRequest $request): JsonResponse
    {
        $this->account->update($request->user(), $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Company profile and account details updated successfully.',
            'data' => new ProviderAccountResource($request->user()->fresh('providerProfile')),
        ]);
    }

    public function updatePassword(UpdateProviderPasswordRequest $request): JsonResponse
    {
        $this->account->updatePassword($request->user(), $request->validated('password'));

        return response()->json([
            'success' => true,
            'message' => 'Password updated successfully.',
        ]);
    }

    /**
     * An independent pro starts hiring: switch to a company account (multipart: company_name,
     * business_registration, documents_liability_insurance, documents_business_registration).
     */
    public function upgradeToCompany(UpgradeToCompanyRequest $request, ProviderRegistration $registration): JsonResponse
    {
        $registration->upgradeToCompany(
            $request->user()->providerProfile,
            $request->validated('company_name'),
            $request->validated('business_registration'),
            $request->documents(),
        );

        return response()->json([
            'success' => true,
            'message' => 'Your account is now a company. You can add technicians to your team.',
            'data' => new ProviderAccountResource($request->user()->fresh('providerProfile')),
        ]);
    }

    /**
     * Whether "I also do jobs" is on, with the provider's own technician profile.
     */
    public function selfTechnician(Request $request, ProviderTechnicians $technicians): JsonResponse
    {
        return $this->selfTechnicianResponse($technicians->selfProfile($request->user()), '"I also do jobs" status retrieved.');
    }

    /**
     * Switch "I also do jobs" on or off. Switching off is refused while jobs are still assigned to the provider.
     */
    public function updateSelfTechnician(Request $request, ProviderTechnicians $technicians): JsonResponse
    {
        $validated = $request->validate(['enabled' => ['required', 'boolean']]);
        $provider = $request->user();

        if ($validated['enabled']) {
            return $this->selfTechnicianResponse($technicians->enableSelf($provider), 'You can now be assigned jobs and work them in the app.');
        }

        $technicians->disableSelf($provider);

        return $this->selfTechnicianResponse(null, 'You will no longer be assigned jobs.');
    }

    private function selfTechnicianResponse(?TechnicianProfile $profile, string $message): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => [
                'enabled' => $profile !== null,
                'technician' => $profile ? new TechnicianResource($profile) : null,
            ],
        ]);
    }
}
