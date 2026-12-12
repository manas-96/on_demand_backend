<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\RegisterProviderRequest;
use App\Models\ServiceCategory;
use App\Services\Auth\EmailOtpService;
use App\Services\EmailNotificationService;
use App\Services\Provider\ProviderRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Provider self-onboarding: register → verify email (OTP) → wait for admin approval → panel.
 */
class ProviderRegistrationController extends Controller
{
    public function __construct(private EmailOtpService $emailOtp) {}

    /**
     * Show public provider registration form.
     */
    public function showRegistrationForm(): View
    {
        $categories = ServiceCategory::where('is_active', true)
            ->whereNull('parent_id')
            ->with(['subcategories' => fn ($query) => $query->where('is_active', true)->orderBy('name')])
            ->orderBy('name')
            ->get();

        return view('auth.register-provider', compact('categories'));
    }

    /**
     * Create the provider account as unverified and unapproved (with its documents), then send the email code.
     */
    public function register(RegisterProviderRequest $request, ProviderRegistration $registration): RedirectResponse
    {
        $user = $registration->register($request->validated(), $request->documents());

        $this->emailOtp->issue($user);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('provider.onboarding.verify-email')
            ->with('success', "We sent a 6-digit code to {$user->email}.");
    }

    public function showVerifyEmail(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('provider.onboarding.pending');
        }

        return view('auth.provider-verify-email', ['email' => $request->user()->email]);
    }

    public function verifyEmail(Request $request, EmailNotificationService $emails): RedirectResponse
    {
        $validated = $request->validate([
            'otp' => ['required', 'string', 'digits:6'],
        ]);

        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('provider.onboarding.pending');
        }

        $result = $this->emailOtp->verify($user, $validated['otp']);

        if ($result !== EmailOtpService::VERIFIED) {
            $message = match ($result) {
                EmailOtpService::EXPIRED => 'This code has expired. Request a new one below.',
                EmailOtpService::TOO_MANY_ATTEMPTS => 'Too many wrong attempts. Request a new code below.',
                default => 'That code is not correct. Please check and try again.',
            };

            return back()->withErrors(['otp' => $message]);
        }

        if ($user->providerProfile) {
            $emails->sendProviderRegisteredToAdmins($user->providerProfile);
        }

        return redirect()
            ->route('provider.onboarding.pending')
            ->with('success', 'Email verified. Your profile is now with our team for review.');
    }

    public function resendVerificationCode(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('provider.onboarding.pending');
        }

        $wait = $this->emailOtp->secondsUntilResend($user);

        if ($wait > 0) {
            return back()->withErrors(['otp' => "Please wait {$wait} seconds before requesting another code."]);
        }

        $this->emailOtp->issue($user);

        return back()->with('success', "A new code was sent to {$user->email}.");
    }

    public function pending(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('provider.onboarding.verify-email');
        }

        if ($user->providerProfile?->is_approved) {
            return redirect()->route('provider.dashboard');
        }

        return view('auth.provider-pending-approval', ['providerProfile' => $user->providerProfile]);
    }
}
