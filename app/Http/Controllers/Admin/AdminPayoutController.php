<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PayoutStatus;
use App\Exceptions\ProviderActionException;
use App\Http\Controllers\Controller;
use App\Models\Payout;
use App\Models\ProviderProfile;
use App\Services\Provider\ProviderPayouts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Payout queue: admins send the money outside the app, then mark the request paid or reject it.
 */
class AdminPayoutController extends Controller
{
    public function __construct(private ProviderPayouts $payouts) {}

    public function index(Request $request): View
    {
        $status = $request->query('status', PayoutStatus::Requested->value);
        $status = in_array($status, array_column(PayoutStatus::cases(), 'value'), true) ? $status : 'all';

        return view('admin.payouts.index', [
            'payouts' => Payout::with('payee.providerProfile')
                ->when($status !== 'all', fn ($query) => $query->where('status', $status))
                ->latest('id')
                ->paginate(20)
                ->withQueryString(),
            'status' => $status,
            'totals' => [
                'requested' => (float) Payout::where('status', PayoutStatus::Requested)->sum('amount'),
                'paid_this_month' => (float) Payout::where('status', PayoutStatus::Paid)->where('processed_at', '>=', now()->startOfMonth())->sum('amount'),
            ],
        ]);
    }

    public function show(Payout $payout): View
    {
        return view('admin.payouts.show', [
            'payout' => $payout->load(['payee.providerProfile', 'processedBy', 'entries.serviceRequest:id,request_number']),
        ]);
    }

    public function markPaid(Request $request, Payout $payout): RedirectResponse
    {
        $validated = $request->validate([
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['required', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->payouts->markPaid($payout, $request->user(), $validated);
        } catch (ProviderActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Payout #'.$payout->id.' marked as paid. The provider has been notified.');
    }

    public function reject(Request $request, Payout $payout): RedirectResponse
    {
        $validated = $request->validate(['rejection_reason' => ['required', 'string', 'max:500']]);

        try {
            $this->payouts->reject($payout, $request->user(), $validated['rejection_reason']);
        } catch (ProviderActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Payout #'.$payout->id.' rejected. The amount is back in the provider\'s available balance.');
    }

    /**
     * A manual correction to a provider's balance (from the provider page).
     */
    public function storeAdjustment(Request $request, int $id): RedirectResponse
    {
        $profile = ProviderProfile::with('user')->findOrFail($id);

        $validated = $request->validate([
            'direction' => ['required', Rule::in(['credit', 'debit'])],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $amount = (float) $validated['amount'] * ($validated['direction'] === 'debit' ? -1 : 1);
        $this->payouts->addAdjustment($profile->user, $amount, $validated['reason'], $request->user());

        return back()->with('success', 'Adjustment of '.($amount < 0 ? '−' : '+').'$'.number_format(abs($amount), 2).' added.');
    }
}
