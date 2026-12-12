<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class WebAuthController extends Controller
{
    /**
     * Provider sign-in page (the partners landing). Admins have their own page: admin.login.
     */
    public function landing(): View|RedirectResponse
    {
        $user = Auth::user();

        if ($user?->isProvider()) {
            return redirect()->route('provider.dashboard');
        }

        if ($user?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('landing');
    }

    /**
     * Admin sign-in page.
     */
    public function showAdminLogin(): View|RedirectResponse
    {
        if (Auth::user()?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.admin-login');
    }

    /**
     * Provider sign-in: only provider accounts.
     */
    public function login(Request $request): RedirectResponse
    {
        return $this->signIn($request, UserRole::Provider);
    }

    /**
     * Admin sign-in: only admin accounts.
     */
    public function adminLogin(Request $request): RedirectResponse
    {
        return $this->signIn($request, UserRole::Admin);
    }

    /**
     * Sign in the account of exactly this role (one email can hold one account per role). The provider and
     * admin panels each have their own page, so neither page opens the other's account.
     */
    private function signIn(Request $request, UserRole $role): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $attempt = [
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'role' => $role->value,
        ];

        if (! Auth::attempt($attempt, $request->boolean('remember'))) {
            return back()->withErrors(['email' => $this->wrongPageMessage($credentials['email'], $credentials['password'], $role)])
                ->onlyInput('email');
        }

        $user = Auth::user();

        if (! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => 'Your account has been deactivated. Please contact support.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        if ($user->isAdmin()) {
            return redirect()->intended('/admin');
        }

        // Unverified / unapproved providers are routed to onboarding by EnsureProviderIsOnboarded.
        return redirect()->intended('/provider');
    }

    /**
     * Right password for another kind of account: say where that account signs in. The provider page never
     * hints that an admin account exists.
     */
    private function wrongPageMessage(string $email, string $password, UserRole $page): string
    {
        $otherRole = User::where('email', $email)
            ->where('role', '!=', $page->value)
            ->get()
            ->first(fn (User $account) => Hash::check($password, $account->password))
            ?->role;

        return match (true) {
            $otherRole === UserRole::Customer => 'This sign-in is for service providers. Customers log in on the customer login page.',
            $otherRole === UserRole::Technician => 'Technicians sign in with the Grab A Hand technician app.',
            $otherRole === UserRole::Provider && $page === UserRole::Admin => 'This sign-in is for administrators. Providers sign in on the provider login page.',
            default => 'The provided credentials do not match our records.',
        };
    }

    /**
     * Log out web user.
     */
    public function logout(Request $request): RedirectResponse
    {
        $wasAdmin = (bool) $request->user()?->isAdmin();

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($wasAdmin ? 'admin.login' : 'landing');
    }
}
