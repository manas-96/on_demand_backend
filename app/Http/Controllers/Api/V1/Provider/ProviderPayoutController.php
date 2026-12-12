<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\UpdatePayoutDetailsRequest;
use App\Http\Resources\Provider\LedgerEntryResource;
use App\Http\Resources\Provider\PayoutResource;
use App\Models\User;
use App\Services\Provider\ProviderEarningsLedger;
use App\Services\Provider\ProviderPayouts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Balance, money history, payout requests and payout account (mirrors the web panel's Payouts page).
 * Business refusals throw ProviderActionException (422 JSON).
 */
class ProviderPayoutController extends Controller
{
    public function __construct(private ProviderPayouts $payouts) {}

    /**
     * Balance, payout account and recent payout requests.
     */
    public function index(Request $request, ProviderEarningsLedger $earnings): JsonResponse
    {
        $provider = $request->user();
        $earnings->sync($provider);

        return response()->json([
            'success' => true,
            'message' => 'Payouts retrieved.',
            'data' => $this->summary($provider),
        ]);
    }

    /**
     * Money history, newest first (paginated).
     */
    public function history(Request $request): JsonResponse
    {
        $validated = $request->validate(['per_page' => ['nullable', 'integer', 'min:1', 'max:50']]);
        $entries = $this->payouts->entries($request->user(), (int) ($validated['per_page'] ?? 20));

        return response()->json([
            'success' => true,
            'message' => 'Money history retrieved.',
            'data' => LedgerEntryResource::collection($entries->items()),
            'meta' => ['current_page' => $entries->currentPage(), 'last_page' => $entries->lastPage(), 'total' => $entries->total()],
        ]);
    }

    /**
     * Request the whole available balance.
     */
    public function store(Request $request): JsonResponse
    {
        $payout = $this->payouts->requestPayout($request->user());

        return response()->json([
            'success' => true,
            'message' => 'Payout of $'.number_format((float) $payout->amount, 2).' requested.',
            'data' => $this->summary($request->user()),
        ], 201);
    }

    public function updateAccount(UpdatePayoutDetailsRequest $request): JsonResponse
    {
        $this->payouts->updatePayoutDetails($request->user(), $request->payoutMethod(), $request->validated('details'));

        return response()->json([
            'success' => true,
            'message' => 'Payout details saved.',
            'data' => $this->summary($request->user()->fresh('providerProfile')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(User $provider): array
    {
        $balance = $this->payouts->balance($provider);
        $account = $this->payouts->maskedDetails($provider);

        return [
            'balance' => [
                'pending' => $balance['pending'],
                'available' => $balance['available'],
                'requested' => $balance['requested'],
                'paid' => $balance['paid'],
                'minimum' => $balance['minimum'],
                'hold_days' => ProviderPayouts::HOLD_DAYS,
                'next_release_at' => $balance['next_release_at']?->toIso8601String(),
                'can_request' => $balance['can_request'],
                'blocked_reason' => $balance['blocked_reason'],
            ],
            'payout_account' => $account ? [
                'method' => $account['method'],
                'method_label' => $account['method_label'],
                'details' => collect($account['details'])->map(fn ($value, $label) => ['label' => $label, 'value' => $value])->values(),
                'changed_at' => $account['changed_at']?->toIso8601String(),
            ] : null,
            'payouts' => PayoutResource::collection($this->payouts->payouts($provider)->items()),
        ];
    }
}
