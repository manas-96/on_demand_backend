<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\EmailOtpCheck;
use App\Enums\EmailOtpPurpose;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\CustomerSignupLimit;
use App\Services\EmailNotificationService;
use App\Services\EmailOtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function __construct(private EmailOtpService $emailOtps) {}

    /**
     * Register a new customer user and send email OTP.
     */
    public function register(Request $request, CustomerSignupLimit $signupLimit): JsonResponse
    {
        // Customers only: providers sign up at POST /api/v1/provider/register (with their documents), and
        // technicians are added by their provider. Either would otherwise get an account with no profile.
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            // The same email/phone may be reused for a different role (separate account).
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->where('role', UserRole::Customer->value)],
            'phone' => ['nullable', 'string', 'max:50', Rule::unique('users', 'phone')->where('role', UserRole::Customer->value)],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            'role' => ['nullable', 'string', Rule::in([UserRole::Customer->value])],
        ], [
            'role.in' => 'Only customers can sign up here. Providers register with POST /api/v1/provider/register; technicians are added by their provider.',
        ]);

        if ($refusal = $signupLimit->refusal($request)) {
            return response()->json(['success' => false, 'message' => $refusal], 429);
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => UserRole::Customer,
            'is_active' => true,
            'email_verified_at' => null,
        ]);

        $signupLimit->recordSignup($request);

        $this->emailOtps->send($user, EmailOtpPurpose::Verification);

        return response()->json([
            'success' => true,
            'message' => 'Registration successful. A verification code has been sent to your email address.',
            'data' => [
                'email' => $user->email,
                'requires_verification' => true,
            ],
        ], 201);
    }

    /**
     * Verify email with 6-digit OTP and issue Sanctum token.
     */
    public function verifyEmailOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'role' => ['nullable', 'string', Rule::enum(UserRole::class)],
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $user = User::findForAuth($validated['email'], $validated['role'] ?? null);

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found with this email address.',
            ], 404);
        }

        if ($failure = $this->otpFailureResponse($user, $validated['otp'])) {
            return $failure;
        }

        $wasUnverified = ! $user->hasVerifiedEmail();
        $user->markEmailAsVerified();

        // A newly registered provider (app sign-up) is now ready for admin review, as on the web.
        if ($wasUnverified && $user->providerProfile && ! $user->providerProfile->is_approved) {
            app(EmailNotificationService::class)->sendProviderRegisteredToAdmins($user->providerProfile);
        }

        $token = $user->createToken('mobile_device_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Email verified successfully.',
            'data' => [
                'token' => $token,
                'user' => new UserResource($user),
            ],
        ]);
    }

    /**
     * Resend a fresh 6-digit email OTP.
     */
    public function resendEmailOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'role' => ['nullable', 'string', Rule::enum(UserRole::class)],
        ]);

        $user = User::findForAuth($validated['email'], $validated['role'] ?? null);

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found with this email address.',
            ], 404);
        }

        if ($cooldown = $this->cooldownResponse($user)) {
            return $cooldown;
        }

        $this->emailOtps->send($user, EmailOtpPurpose::Verification);

        return response()->json([
            'success' => true,
            'message' => 'A new verification code has been sent to your email address.',
        ]);
    }

    /**
     * Authenticate user and issue Sanctum token (or dispatch login OTP for customer accounts).
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $loginInput = $request->input('login') ?? $request->input('email') ?? $request->input('phone');

        if (! $loginInput) {
            return response()->json([
                'success' => false,
                'message' => 'Email or phone number is required.',
            ], 422);
        }

        $role = $request->filled('role') ? (string) $request->input('role') : null;
        $user = User::findForAuth($loginInput, $role);

        // Right credentials, wrong app: say so instead of "invalid credentials".
        if (! $user && $role) {
            $otherAccount = User::findForAuth($loginInput);
            if ($otherAccount && Hash::check($request->password, $otherAccount->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. Account is not registered as a '.$role.'.',
                ], 403);
            }
        }

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials.',
            ], 401);
        }

        if ($request->filled('role') && $user->role->value !== $request->input('role')) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied. Account is not registered as a '.$request->input('role').'.',
            ], 403);
        }

        if (! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Your account is deactivated.',
            ], 403);
        }

        // For Customer accounts, require 6-digit OTP verification on every login
        if ($user->role === UserRole::Customer) {
            $this->emailOtps->send($user, EmailOtpPurpose::Verification);

            return response()->json([
                'success' => true,
                'message' => 'Credentials verified. A verification code has been sent to your email address.',
                'data' => [
                    'requires_otp' => true,
                    'email' => $user->email,
                    'role' => $user->role->value,
                ],
            ]);
        }

        $token = $user->createToken('mobile_device_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login successful.',
            'data' => [
                'token' => $token,
                'user' => new UserResource($user),
            ],
        ]);
    }

    /**
     * Return authenticated user profile.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'User profile retrieved.',
            'data' => new UserResource($request->user()),
        ]);
    }

    /**
     * Revoke current access token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }

    /**
     * Send a 6-digit password reset OTP to user's email.
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'role' => ['nullable', 'string', Rule::enum(UserRole::class)],
        ]);

        $user = User::findForAuth($validated['email'], $validated['role'] ?? null);

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'No account found with this email address.',
            ], 404);
        }

        if (! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Your account is deactivated. Please contact support.',
            ], 403);
        }

        if ($cooldown = $this->cooldownResponse($user)) {
            return $cooldown;
        }

        $this->emailOtps->send($user, EmailOtpPurpose::PasswordReset);

        return response()->json([
            'success' => true,
            'message' => 'A 6-digit password reset code has been sent to your email address.',
            'data' => [
                'email' => $user->email,
            ],
        ]);
    }

    /**
     * Verify password reset OTP and update user's password.
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'role' => ['nullable', 'string', Rule::enum(UserRole::class)],
            'otp' => ['required', 'string', 'size:6'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ]);

        $user = User::findForAuth($validated['email'], $validated['role'] ?? null);

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'No account found with this email address.',
            ], 404);
        }

        if ($failure = $this->otpFailureResponse($user, $validated['otp'])) {
            return $failure;
        }

        $user->password = Hash::make($validated['password']);
        $user->save();

        // Invalidate existing sessions/tokens for security
        $user->tokens()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Password reset successfully. You can now log in with your new password.',
        ]);
    }

    /**
     * Check the submitted code; returns the error response, or null when the code is valid.
     */
    private function otpFailureResponse(User $user, string $code): ?JsonResponse
    {
        $check = $this->emailOtps->check($user, $code);

        if ($check === EmailOtpCheck::Valid) {
            return null;
        }

        return response()->json([
            'success' => false,
            'message' => $check->message(),
        ], $check === EmailOtpCheck::TooManyAttempts ? 429 : 422);
    }

    /**
     * A 429 response while the resend cooldown is running, or null when a new code may be sent.
     */
    private function cooldownResponse(User $user): ?JsonResponse
    {
        $secondsRemaining = $this->emailOtps->secondsUntilResend($user);

        if ($secondsRemaining === 0) {
            return null;
        }

        return response()->json([
            'success' => false,
            'message' => 'Please wait '.$secondsRemaining.' seconds before requesting another code.',
        ], 429);
    }
}
