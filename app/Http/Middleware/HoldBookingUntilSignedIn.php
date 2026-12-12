<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guests may fill in the booking form; sending it needs a customer account. When a guest submits, their
 * answers are kept in the session, they log in (customer account only) and return to the form with
 * the answers filled back in. They then submit again themselves, since submitting leads to payment.
 */
class HoldBookingUntilSignedIn
{
    public const SESSION_KEY = 'customer_auth.pending_booking';

    public function handle(Request $request, Closure $next): Response
    {
        $isCustomer = (bool) $request->user()?->isCustomer();
        $service = (string) $request->route('service');

        if ($request->isMethod('POST') && ! $isCustomer) {
            $request->session()->put(self::SESSION_KEY, [
                'service' => $service,
                'input' => $request->except(['_token', 'photos']),
            ]);
            $request->session()->put('url.intended', route('customer.booking.create', $service));

            return to_route('customer.login', ['intent' => 'booking'])
                ->with('status', 'Log in or create an account to send your request. We saved your details.');
        }

        $pending = $request->session()->get(self::SESSION_KEY);

        if ($request->isMethod('GET') && $isCustomer && ($pending['service'] ?? null) === $service) {
            $request->session()->forget(self::SESSION_KEY);
            $request->session()->now('_old_input', $pending['input']);
            $request->session()->now('status', 'Your details are filled back in. Check them and continue to payment.');
        }

        return $next($request);
    }
}
