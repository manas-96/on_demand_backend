<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\EmailOtpPurpose;
use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\RegisterProviderRequest;
use App\Services\EmailOtpService;
use App\Services\Provider\ProviderRegistration;
use Illuminate\Http\JsonResponse;

/**
 * Provider sign-up from the technician app (companies and independent pros). Next steps reuse the shared
 * auth API: POST /auth/verify-email-otp with role=provider issues the token; the provider API then answers
 * `provider_pending_approval` until an admin approves the account.
 */
class ProviderRegistrationController extends Controller
{
    public function __construct(
        private ProviderRegistration $registration,
        private EmailOtpService $emailOtps,
    ) {}

    public function register(RegisterProviderRequest $request): JsonResponse
    {
        $user = $this->registration->register($request->validated(), $request->documents());

        $this->emailOtps->send($user, EmailOtpPurpose::Verification);

        return response()->json([
            'success' => true,
            'message' => 'Registration received. Enter the code we emailed you; our team will then review your documents.',
            'data' => [
                'email' => $user->email,
                'role' => $user->role->value,
                'provider_type' => $request->providerType()->value,
                'requires_verification' => true,
            ],
        ], 201);
    }
}
