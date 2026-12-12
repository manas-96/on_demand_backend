<?php

namespace App\Http\Controllers\Customer;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CustomerLoginFlow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * The customer portal's login: customer accounts only. Providers sign in at /partners/login and admins at
 * /admin/login, even when they use the same email (one account per role). Every login ends with an
 * emailed code.
 */
class CustomerLoginController extends Controller
{
    public function __construct(private CustomerLoginFlow $loginFlow) {}

    public function create(Request $request): View
    {
        return view('customer.auth.login', [
            'forBooking' => $request->query('intent', old('intent')) === 'booking',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'intent' => ['nullable', 'string', 'in:booking'],
        ]);

        $forBooking = ($credentials['intent'] ?? null) === 'booking';

        $customer = User::findForAuth($credentials['email'], UserRole::Customer->value);

        if (! $customer || ! $customer->isCustomer() || ! Hash::check($credentials['password'], $customer->password)) {
            return $this->failed($this->noAccountMessage($credentials['email'], $credentials['password'], $forBooking));
        }

        if (! $customer->is_active) {
            return $this->failed('Your account has been deactivated. Please contact support.');
        }

        $this->loginFlow->startVerification($request, $customer, 'login', $request->boolean('remember'));

        return to_route('customer.verify');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('customer.home')->with('status', 'You have been logged out.');
    }

    /**
     * Right password for a provider or technician account: say where that account signs in. Never hints
     * that an admin account exists.
     */
    private function noAccountMessage(string $email, string $password, bool $forBooking): string
    {
        $otherRole = User::where('email', $email)
            ->whereIn('role', [UserRole::Provider->value, UserRole::Technician->value])
            ->get()
            ->first(fn (User $account): bool => Hash::check($password, $account->password))
            ?->role;

        return match (true) {
            $otherRole !== null && $forBooking => 'There is no customer account for this email yet. Create one to book a service.',
            $otherRole === UserRole::Provider => 'This login is for customers. Service providers sign in on the provider login page.',
            $otherRole === UserRole::Technician => 'Technicians sign in with the Grab A Hand technician app.',
            default => 'The provided credentials do not match our records.',
        };
    }

    private function failed(string $message): RedirectResponse
    {
        return back()->withErrors(['email' => $message])->onlyInput('email', 'intent');
    }
}
