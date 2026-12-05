<?php

namespace App\Http\Controllers\Customer;

use App\Enums\EmailOtpCheck;
use App\Enums\EmailOtpPurpose;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CustomerLoginFlow;
use App\Services\EmailOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Forgot password for customer accounts: email a 6-digit code, then set a new password with it.
 */
class CustomerPasswordResetController extends Controller
{
    public function __construct(
        private CustomerLoginFlow $loginFlow,
        private EmailOtpService $emailOtps,
    ) {}

    public function create(): View
    {
        return view('customer.auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $customer = User::findForAuth($validated['email'], UserRole::Customer->value);

        if (! $customer) {
            return back()->withErrors(['email' => 'No customer account found with this email address.'])->onlyInput('email');
        }

        if (! $customer->is_active) {
            return back()->withErrors(['email' => 'Your account is deactivated. Please contact support.'])->onlyInput('email');
        }

        $secondsRemaining = $this->emailOtps->secondsUntilResend($customer);

        if ($secondsRemaining > 0) {
            return back()->withErrors(['email' => "Please wait {$secondsRemaining} seconds before requesting another code."])->onlyInput('email');
        }

        $this->emailOtps->send($customer, EmailOtpPurpose::PasswordReset);
        $request->session()->put(CustomerLoginFlow::RESET_KEY, $customer->id);

        return to_route('customer.password.reset');
    }

    public function edit(Request $request): View|RedirectResponse
    {
        $customer = $this->resettingCustomer($request);

        if (! $customer) {
            return to_route('customer.password.request');
        }

        return view('customer.auth.reset-password', [
            'maskedEmail' => EmailOtpService::maskEmail($customer->email),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'digits:6'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ], [
            'code.digits' => 'Enter the 6-digit code from your email.',
        ]);

        $customer = $this->resettingCustomer($request);

        if (! $customer) {
            return to_route('customer.password.request')->withErrors(['email' => 'Your reset request timed out. Please request a new code.']);
        }

        $check = $this->emailOtps->check($customer, $validated['code']);

        if ($check !== EmailOtpCheck::Valid) {
            return back()->withErrors(['code' => $check->message()]);
        }

        $customer->password = Hash::make($validated['password']);
        $customer->save();

        // Anyone still signed in with the old password is signed out (web sessions and app tokens).
        $this->loginFlow->signOutEverywhere($customer);
        $request->session()->forget(CustomerLoginFlow::RESET_KEY);

        return to_route('customer.login')->with('status', 'Password updated. Log in with your new password.');
    }

    private function resettingCustomer(Request $request): ?User
    {
        $userId = $request->session()->get(CustomerLoginFlow::RESET_KEY);

        return $userId ? User::where('role', UserRole::Customer)->find($userId) : null;
    }
}
