<?php

namespace App\Http\Controllers\Customer;

use App\Enums\EmailOtpCheck;
use App\Enums\EmailOtpPurpose;
use App\Http\Controllers\Controller;
use App\Services\CustomerLoginFlow;
use App\Services\EmailOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The emailed 6-digit code that finishes every customer login and sign-up.
 */
class CustomerVerificationController extends Controller
{
    public function __construct(
        private CustomerLoginFlow $loginFlow,
        private EmailOtpService $emailOtps,
    ) {}

    public function create(Request $request): View|RedirectResponse
    {
        $customer = $this->loginFlow->pendingCustomer($request);

        if (! $customer) {
            return to_route('customer.login');
        }

        return view('customer.auth.verify', [
            'maskedEmail' => EmailOtpService::maskEmail($customer->email),
            'resendIn' => $this->emailOtps->secondsUntilResend($customer),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'digits:6'],
        ], [
            'code.digits' => 'Enter the 6-digit code from your email.',
        ]);

        $customer = $this->loginFlow->pendingCustomer($request);

        if (! $customer) {
            return to_route('customer.login')->withErrors(['email' => 'Your login timed out. Please log in again.']);
        }

        $check = $this->emailOtps->check($customer, $validated['code']);

        if ($check !== EmailOtpCheck::Valid) {
            return back()->withErrors(['code' => $check->message()]);
        }

        if (! $customer->is_active) {
            $request->session()->forget(CustomerLoginFlow::PENDING_KEY);

            return to_route('customer.login')->withErrors(['email' => 'Your account has been deactivated. Please contact support.']);
        }

        $purpose = $this->loginFlow->complete($request, $customer);
        $firstName = strtok($customer->name, ' ');

        return redirect()->intended(route('customer.home'))->with('status', $purpose === 'register'
            ? "Welcome to Grab A Hand, {$firstName}! Your account is ready."
            : "Welcome back, {$firstName}!");
    }

    public function resend(Request $request): RedirectResponse
    {
        $customer = $this->loginFlow->pendingCustomer($request);

        if (! $customer) {
            return to_route('customer.login');
        }

        $secondsRemaining = $this->emailOtps->secondsUntilResend($customer);

        if ($secondsRemaining > 0) {
            return back()->withErrors(['code' => "Please wait {$secondsRemaining} seconds before requesting another code."]);
        }

        $this->emailOtps->send($customer, EmailOtpPurpose::Verification);

        return back()->with('status', 'We sent you a new code.');
    }
}
