<?php

namespace App\Http\Controllers\Customer;

use App\Exceptions\PaymentFlowException;
use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use App\Services\CustomerBookings;
use App\Services\CustomerCatalog;
use App\Services\Payment\BookingPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Paying what's left after the job (invoice total − deposit) plus an optional tip. The balance is
 * always computed by BookingPaymentService; the tip is the only amount the customer chooses.
 */
class CustomerBalanceController extends Controller
{
    public const MAX_TIP = 500;

    public function __construct(
        private BookingPaymentService $payments,
        private CustomerBookings $bookings,
    ) {}

    public function show(Request $request, string $booking): View|RedirectResponse
    {
        $validated = $request->validate([
            'tip' => ['nullable', 'numeric', 'min:0', 'max:'.self::MAX_TIP],
        ], [
            'tip.max' => 'Tips can be up to $'.self::MAX_TIP.'.',
        ]);

        $serviceRequest = $this->bookings->find($request->user(), $booking);
        $tip = round((float) ($validated['tip'] ?? 0), 2);

        try {
            $intent = $this->payments->createBalanceIntent($serviceRequest, $tip);
        } catch (PaymentFlowException $e) {
            return to_route('customer.bookings.show', $serviceRequest->request_number)->withErrors(['payment' => $e->getMessage()]);
        }

        // The deposit already covered the bill and no tip was added: the invoice is settled.
        if (! ($intent['requires_payment'] ?? true)) {
            return to_route('customer.bookings.show', $serviceRequest->request_number)->with('status', 'Your deposit covered the bill. The booking is paid in full.');
        }

        $breakdown = $intent['breakdown'] ?? [];

        return view('customer.booking.checkout', [
            'booking' => $this->summary($serviceRequest),
            'intent' => $intent,
            'paymentError' => null,
            'payment' => [
                'kind' => 'balance',
                'heading' => 'Pay the remaining balance',
                'subheading' => 'This settles your booking. Your deposit has already been taken off.',
                'amount' => CustomerCatalog::money($intent['amount']),
                'confirm_url' => route('customer.bookings.balance.pay', $serviceRequest->request_number),
                'return_url' => route('customer.bookings.balance.return', $serviceRequest->request_number),
                'retry_url' => route('customer.bookings.balance', [$serviceRequest->request_number, 'tip' => $tip]),
                'lines' => array_values(array_filter([
                    ['Balance after deposit', CustomerCatalog::money($breakdown['balance_due'] ?? $intent['amount'])],
                    ($breakdown['tip_amount'] ?? 0) > 0 ? ['Tip for your pro', CustomerCatalog::money($breakdown['tip_amount'])] : null,
                ])),
            ],
        ]);
    }

    public function store(Request $request, string $booking): RedirectResponse
    {
        $validated = $request->validate(['payment_intent_id' => ['required', 'string', 'max:255']]);

        return $this->confirm($this->bookings->find($request->user(), $booking), $validated['payment_intent_id']);
    }

    /**
     * Stripe sends the customer back here after an off-page step such as 3-D Secure.
     */
    public function return(Request $request, string $booking): RedirectResponse
    {
        $serviceRequest = $this->bookings->find($request->user(), $booking);
        $paymentIntentId = (string) $request->query('payment_intent', '');

        if ($paymentIntentId === '') {
            return to_route('customer.bookings.show', $serviceRequest->request_number);
        }

        return $this->confirm($serviceRequest, $paymentIntentId);
    }

    private function confirm(ServiceRequest $serviceRequest, string $paymentIntentId): RedirectResponse
    {
        try {
            $this->payments->confirm($serviceRequest, $paymentIntentId);
        } catch (PaymentFlowException $e) {
            return to_route('customer.bookings.show', $serviceRequest->request_number)->withErrors(['payment' => $e->getMessage()]);
        }

        return to_route('customer.bookings.show', $serviceRequest->request_number)->with('status', 'Payment received. Thank you!');
    }

    /**
     * @return array<string, string|null>
     */
    private function summary(ServiceRequest $serviceRequest): array
    {
        $detail = $this->bookings->card($serviceRequest);

        return [
            'reference' => $serviceRequest->request_number,
            'service' => $detail['title'],
            'category' => $detail['category'],
            'icon' => $detail['icon'],
            'when' => $detail['when'],
            'where' => $serviceRequest->address_line,
            'urgency' => null,
            'deposit' => CustomerCatalog::money($serviceRequest->deposit_amount),
            'pro' => $detail['pro'],
        ];
    }
}
