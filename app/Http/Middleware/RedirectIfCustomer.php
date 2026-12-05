<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Customer sign-in pages: a customer who is already signed in goes back to the portal. People signed in
 * with a provider or admin account may still open them to switch to their customer account.
 */
class RedirectIfCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isCustomer()) {
            return to_route('customer.home');
        }

        return $next($request);
    }
}
