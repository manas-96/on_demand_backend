<?php

namespace App\Http\Controllers\Customer;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CustomerLoginFlow;
use App\Services\CustomerSignupLimit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class CustomerRegistrationController extends Controller
{
    public function __construct(private CustomerLoginFlow $loginFlow) {}

    public function create(): View
    {
        return view('customer.auth.register');
    }

    /**
     * Create the customer account and email a code to verify it (as the app does).
     */
    public function store(Request $request, CustomerSignupLimit $signupLimit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            // The same email/phone may already belong to this person's provider account (separate account).
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->where('role', UserRole::Customer->value)],
            'phone' => ['required', 'string', 'max:50', Rule::unique('users', 'phone')->where('role', UserRole::Customer->value)],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            'terms' => ['accepted'],
        ], [
            'email.unique' => 'There is already a customer account with this email. Log in instead.',
            'phone.unique' => 'There is already a customer account with this phone number.',
            'terms.accepted' => 'Please accept the terms to create an account.',
        ]);

        if ($refusal = $signupLimit->refusal($request)) {
            return back()->withErrors(['email' => $refusal])->withInput($request->except('password', 'password_confirmation'));
        }

        $customer = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'role' => UserRole::Customer,
            'is_active' => true,
            'email_verified_at' => null,
        ]);

        $signupLimit->recordSignup($request);

        $this->loginFlow->startVerification($request, $customer, 'register', false);

        return to_route('customer.verify');
    }
}
