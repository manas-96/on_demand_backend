<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Customer portal pages that need a signed-in customer account. Guests, and people signed in with a
 * provider or admin account, are sent to the customer login and brought back afterwards.
 */
class EnsureUserIsCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('customer.login'));
        }

        if (! $user->isCustomer()) {
            return redirect()->guest(route('customer.login'))
                ->with('status', 'Log in with your customer account to continue.');
        }

        // A deactivated account loses access immediately, even mid-session.
        if (! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('customer.login')
                ->withErrors(['email' => 'Your account has been deactivated. Please contact support.']);
        }

        return $next($request);
    }
}
