<?php

namespace App\Http\Controllers\Provider;

use App\Exceptions\ProviderActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\UpdatePayoutDetailsRequest;
use App\Services\Provider\ProviderEarningsLedger;
use App\Services\Provider\ProviderPayouts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Balance, money history, payout requests and payout details.
 */
class ProviderPayoutController extends Controller
{
    public function __construct(private ProviderPayouts $payouts) {}

    public function index(Request $request, ProviderEarningsLedger $earnings): View
    {
        $provider = $request->user();
        $earnings->sync($provider);

        return view('provider.payouts.index', [
            'balance' => $this->payouts->balance($provider),
            'entries' => $this->payouts->entries($provider),
            'payoutRequests' => $this->payouts->payouts($provider),
            'payoutDetails' => $this->payouts->maskedDetails($provider),
            'holdDays' => ProviderPayouts::HOLD_DAYS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $payout = $this->payouts->requestPayout($request->user());
        } catch (ProviderActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Payout of $'.number_format((float) $payout->amount, 2).' requested. We will let you know when it is sent.');
    }

    public function updateDetails(UpdatePayoutDetailsRequest $request): RedirectResponse
    {
        $this->payouts->updatePayoutDetails($request->user(), $request->payoutMethod(), $request->validated('details'));

        return back()->with('success', 'Payout details saved.');
    }
}
