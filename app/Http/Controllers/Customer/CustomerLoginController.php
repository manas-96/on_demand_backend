<?php

namespace App\Http\Controllers\Customer;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CustomerLoginFlow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The site's main login. One email can have a customer, a provider and an admin account (one per role);
 * when the password opens more than one of them, the person picks which one to use. Logging in to
 * send a booking only ever signs in the customer account.
 */
class CustomerLoginController extends Controller
{
    /**
     * Roles that can sign in on the web, in the order the account picker lists them.
     *
     * @var array<string, array{label: string, hint: string}>
     */
    private const ACCOUNT_OPTIONS = [
        'customer' => ['label' => 'Customer', 'hint' => 'Book services and manage your bookings'],
        'provider' => ['label' => 'Service provider', 'hint' => 'Manage jobs, technicians and earnings'],
        'admin' => ['label' => 'Admin', 'hint' => 'Manage the Grab A Hand platform'],
    ];

    public function __construct(private CustomerLoginFlow $loginFlow) {}

    public function create(Request $request): View
    {
        $choice = $this->loginFlow->accountChoice($request);

        $accountChoices = $choice
            ? User::whereIn('id', $choice['user_ids'])->get()
                ->sortBy(fn (User $account): int|false => array_search($account->role->value, array_keys(self::ACCOUNT_OPTIONS), true))
                ->map(fn (User $account): array => ['role' => $account->role->value] + self::ACCOUNT_OPTIONS[$account->role->value])
                ->values()
                ->all()
            : [];

        return view('customer.auth.login', [
            'forBooking' => $request->query('intent', old('intent')) === 'booking',
            'accountChoices' => $accountChoices,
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
        $remember = $request->boolean('remember');
        $this->loginFlow->forgetAccountChoice($request);

        $roles = $forBooking ? [UserRole::Customer->value] : array_keys(self::ACCOUNT_OPTIONS);
        $accounts = $this->accountsMatching($credentials['email'], $credentials['password'], $roles);

        if ($accounts->isEmpty()) {
            return $this->failed($this->noAccountMessage($credentials['email'], $credentials['password'], $forBooking));
        }

        $activeAccounts = $accounts->where('is_active', true)->values();

        if ($activeAccounts->isEmpty()) {
            return $this->failed('Your account has been deactivated. Please contact support.');
        }

        if ($activeAccounts->count() === 1) {
            return $this->continueAs($request, $activeAccounts->first(), $remember);
        }

        $this->loginFlow->offerAccountChoice($request, $activeAccounts->pluck('id')->all(), $remember);

        return to_route('customer.login')->withInput($request->only('email'));
    }

    /**
     * The person picked one of the accounts their email and password opened.
     */
    public function choose(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in(array_keys(self::ACCOUNT_OPTIONS))],
        ]);

        $choice = $this->loginFlow->accountChoice($request);
        $this->loginFlow->forgetAccountChoice($request);

        $account = $choice
            ? User::whereIn('id', $choice['user_ids'])->where('role', $validated['role'])->first()
            : null;

        if (! $account) {
            return $this->failed('Your login timed out. Please enter your password again.');
        }

        if (! $account->is_active) {
            return $this->failed('Your account has been deactivated. Please contact support.');
        }

        return $this->continueAs($request, $account, $choice['remember']);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('customer.home')->with('status', 'You have been logged out.');
    }

    /**
     * Customers confirm with an emailed code; providers and admins go straight to their panel.
     */
    private function continueAs(Request $request, User $account, bool $remember): RedirectResponse
    {
        if ($account->isCustomer()) {
            $this->loginFlow->startVerification($request, $account, 'login', $remember);

            return to_route('customer.verify');
        }

        Auth::guard('web')->login($account, $remember);
        $request->session()->regenerate();

        // A customer page they tried to open earlier is not where a provider or admin should land.
        $request->session()->forget('url.intended');

        return redirect($account->isAdmin() ? '/admin' : '/provider');
    }

    /**
     * @param  list<string>  $roles
     * @return Collection<int, User>
     */
    private function accountsMatching(string $email, string $password, array $roles): Collection
    {
        return User::where('email', $email)
            ->whereIn('role', $roles)
            ->get()
            ->filter(fn (User $account): bool => Hash::check($password, $account->password))
            ->values();
    }

    /**
     * Right password for an account that can't be used here: say where to go instead.
     */
    private function noAccountMessage(string $email, string $password, bool $forBooking): string
    {
        $otherRoles = $this->accountsMatching($email, $password, array_column(UserRole::cases(), 'value'))
            ->map(fn (User $account): UserRole => $account->role);

        if ($forBooking && $otherRoles->isNotEmpty()) {
            return 'There is no customer account for this email yet. Create one to book a service.';
        }

        if ($otherRoles->contains(UserRole::Technician)) {
            return 'Technicians sign in with the Grab A Hand technician app.';
        }

        return 'The provided credentials do not match our records.';
    }

    private function failed(string $message): RedirectResponse
    {
        return back()->withErrors(['email' => $message])->onlyInput('email', 'intent');
    }
}
