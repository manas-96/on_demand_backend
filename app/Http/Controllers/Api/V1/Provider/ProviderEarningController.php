<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Controller;
use App\Http\Resources\Provider\ProviderEarningResource;
use App\Services\Provider\ProviderEarningsLedger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProviderEarningController extends Controller
{
    /**
     * Earnings statement with totals; `preset` (or `from_date`/`to_date` with preset `all`) and `search` filter it.
     */
    public function index(Request $request, ProviderEarningsLedger $ledger): JsonResponse
    {
        $validated = $request->validate([
            'preset' => ['nullable', Rule::in(['all', 'today', 'this_week', 'this_month', 'last_month'])],
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $statement = $ledger->statement($request->user(), $validated, (int) ($validated['per_page'] ?? 15));
        $earnings = $statement['earnings'];

        return response()->json([
            'success' => true,
            'message' => 'Earnings statement retrieved.',
            'data' => ProviderEarningResource::collection($earnings),
            'summary' => [
                'preset' => $statement['preset'],
                'total_gross' => round($statement['totalGross'], 2),
                'total_platform_fee' => round($statement['totalPlatformFee'], 2),
                'total_net' => round($statement['totalNet'], 2),
                'total_paid_jobs' => $statement['totalPaidJobs'],
                'average_net_per_job' => round($statement['avgEarning'], 2),
            ],
            'meta' => [
                'current_page' => $earnings->currentPage(),
                'last_page' => $earnings->lastPage(),
                'total' => $earnings->total(),
            ],
        ]);
    }
}
