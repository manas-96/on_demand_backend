<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Controller;
use App\Http\Resources\Provider\ProviderBookingResource;
use App\Models\JobAssignment;
use App\Models\ProviderJobRequest;
use App\Services\Provider\ProviderDashboard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProviderDashboardController extends Controller
{
    public function show(Request $request, ProviderDashboard $dashboard): JsonResponse
    {
        $provider = $request->user();

        $dashboard->healOwnership($provider);

        $incoming = $dashboard->incomingRequests($provider)->map(function (ProviderJobRequest $jobRequest) {
            return $jobRequest->serviceRequest->setRelation('providerInvitation', $jobRequest);
        });

        $recent = $dashboard->recentAssignments($provider)->map(function (JobAssignment $assignment) {
            return $assignment->serviceRequest->setRelation('providerAssignment', $assignment);
        });

        return response()->json([
            'success' => true,
            'message' => 'Provider dashboard retrieved.',
            'data' => [
                'summary' => $dashboard->summary($provider),
                'job_status_distribution' => $dashboard->jobStatusDistribution($provider),
                'earnings_trend' => $dashboard->earningsTrend($provider)->map(fn ($row) => [
                    'month' => data_get($row, 'month'),
                    'gross' => round((float) data_get($row, 'gross'), 2),
                    'fee' => round((float) data_get($row, 'fee'), 2),
                    'net' => round((float) data_get($row, 'net'), 2),
                ])->values(),
                'incoming_requests' => ProviderBookingResource::collection($incoming),
                'recent_assignments' => ProviderBookingResource::collection($recent),
            ],
        ]);
    }
}
