<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Booking needs a signed-in customer: anyone else who opens the form is sent to log in and brought back to
 * it. If the session ended while the form was open, the submitted answers are kept in the session and filled
 * back in after login. They then submit again themselves, since submitting leads to payment.
 */
class HoldBookingUntilSignedIn
{
    public const SESSION_KEY = 'customer_auth.pending_booking';

    public function handle(Request $request, Closure $next): Response
    {
        $isCustomer = (bool) $request->user()?->isCustomer();
        $service = (string) $request->route('service');

        if (! $isCustomer) {
            $request->session()->put('url.intended', route('customer.booking.create', $service));
            $login = to_route('customer.login', ['intent' => 'booking']);

            if (! $request->isMethod('POST')) {
                return $login;
            }

            $request->session()->put(self::SESSION_KEY, [
                'service' => $service,
                'input' => $request->except(['_token', 'photos']),
            ]);

            return $login->with('status', 'Log in or create an account to send your request. We saved your details.');
        }

        $pending = $request->session()->get(self::SESSION_KEY);

        if ($request->isMethod('GET') && ($pending['service'] ?? null) === $service) {
            $request->session()->forget(self::SESSION_KEY);
            $request->session()->now('_old_input', $pending['input']);
            $request->session()->now('status', 'Your details are filled back in. Check them and continue to payment.');
        }

        return $next($request);
    }
}
