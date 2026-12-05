<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\CustomerHomeFeed;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerHomeController extends Controller
{
    /**
     * Home page for guests and customers; `?q=` searches categories and services in place, like the app.
     */
    public function __invoke(Request $request, CustomerHomeFeed $feed): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $user = $request->user();

        return view('customer.home', $feed->build($user?->isCustomer() ? $user : null, $validated['q'] ?? null));
    }
}
