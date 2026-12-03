<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Services\Provider\ProviderDashboard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProviderDashboardController extends Controller
{
    /**
     * Get Provider company dashboard stats.
     */
    public function dashboard(Request $request, ProviderDashboard $dashboard): JsonResponse|View
    {
        $provider = $request->user();

        $dashboard->healOwnership($provider);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $dashboard->summary($provider),
            ]);
        }

        return view('provider.dashboard', [
            'earningsTrend' => $dashboard->earningsTrend($provider),
            'bidStatusDistribution' => $dashboard->bidStatusDistribution($provider),
            'jobStatusDistribution' => $dashboard->jobStatusDistribution($provider),
            'incomingRequests' => $dashboard->incomingRequests($provider),
            'recentAssignments' => $dashboard->recentAssignments($provider),
        ]);
    }
}
