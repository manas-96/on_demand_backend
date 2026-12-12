<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\ProviderProfile;
use App\Services\Provider\ProviderRequests;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProviderSupportController extends Controller
{
    /**
     * Display real-time Provider Support & Helpdesk center from Firestore.
     */
    public function index(Request $request, ProviderRequests $requests): View
    {
        $provider = $request->user();
        $profile = ProviderProfile::where('user_id', $provider->id)->first();
        $firebaseConfig = config('services.firebase');

        $recentBookings = $requests->recentBookings($provider);

        return view('provider.support.index', compact('provider', 'profile', 'firebaseConfig', 'recentBookings'));
    }

    /**
     * Display real-time 2-way live chat console for a specific Firestore ticket.
     */
    public function show(Request $request, string $id): View
    {
        $provider = $request->user();
        $profile = ProviderProfile::where('user_id', $provider->id)->first();
        $firebaseConfig = config('services.firebase');

        return view('provider.support.chat', [
            'ticketId' => $id,
            'provider' => $provider,
            'profile' => $profile,
            'firebaseConfig' => $firebaseConfig,
        ]);
    }
}
