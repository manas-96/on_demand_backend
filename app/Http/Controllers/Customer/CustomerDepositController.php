<?php

namespace App\Http\Controllers\Customer;

use App\Enums\ServiceRequestStatus;
use App\Exceptions\PaymentFlowException;
use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use App\Services\BookingOptions;
use App\Services\CustomerCatalog;
use App\Services\Payment\BookingPaymentService;
use App\Services\ServiceCategoryIcon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Booking deposit on the web. The amount always comes from BookingPaymentService. With the Stripe
 * gateway the page mounts the Payment Element; with the fake gateway (local/testing) the intent has
 * already succeeded and the page just confirms it.
 */
class CustomerDepositController extends Controller
{
    public function __construct(private BookingPaymentService $payments) {}

    public function show(Request $request, string $booking): View|RedirectResponse
    {
        $serviceRequest = $this->ownBooking($request, $booking);

        if ($serviceRequest->deposit_paid_at) {
            return to_route('customer.booking.confirmed', $serviceRequest->request_number);
        }

        if ($serviceRequest->status !== ServiceRequestStatus::PendingPayment) {
            return to_route('customer.bookings.index')->with('status', 'This booking is no longer waiting for a deposit.');
        }

        try {
            $intent = $this->payments->createDepositIntent($serviceRequest);
            $paymentError = null;
        } catch (PaymentFlowException $e) {
            $intent = null;
            $paymentError = $e->getMessage();
        }

        $booking = $this->summary($serviceRequest);

        return view('customer.booking.checkout', [
            'booking' => $booking,
            'intent' => $intent,
            'paymentError' => $paymentError,
            'payment' => [
                'kind' => 'deposit',
                'heading' => 'Pay your booking deposit',
                'subheading' => 'We\'ll send your request to pros as soon as it\'s confirmed.',
                'amount' => $booking['deposit'],
                'confirm_url' => route('customer.booking.deposit', $serviceRequest->request_number),
                'return_url' => route('customer.booking.deposit.return', $serviceRequest->request_number),
                'retry_url' => route('customer.booking.checkout', $serviceRequest->request_number),
                'lines' => [
                    ['Booking deposit', $booking['deposit']],
                    ['Balance', 'After the job'],
                ],
            ],
        ]);
    }

    /**
     * Confirm a PaymentIntent the page has completed (fake gateway, or Stripe without a redirect).
     */
    public function store(Request $request, string $booking): RedirectResponse
    {
        $validated = $request->validate([
            'payment_intent_id' => ['required', 'string', 'max:255'],
        ]);

        return $this->confirm($this->ownBooking($request, $booking), $validated['payment_intent_id']);
    }

    /**
     * Stripe sends the customer back here after an off-page step such as 3-D Secure.
     */
    public function return(Request $request, string $booking): RedirectResponse
    {
        $serviceRequest = $this->ownBooking($request, $booking);
        $paymentIntentId = (string) $request->query('payment_intent', '');

        if ($paymentIntentId === '') {
            return to_route('customer.booking.checkout', $serviceRequest->request_number);
        }

        return $this->confirm($serviceRequest, $paymentIntentId);
    }

    public function confirmed(Request $request, string $booking): View|RedirectResponse
    {
        $serviceRequest = $this->ownBooking($request, $booking);

        if (! $serviceRequest->deposit_paid_at) {
            return to_route('customer.booking.checkout', $serviceRequest->request_number);
        }

        return view('customer.booking.confirmed', ['booking' => $this->summary($serviceRequest)]);
    }

    private function confirm(ServiceRequest $serviceRequest, string $paymentIntentId): RedirectResponse
    {
        try {
            $this->payments->confirm($serviceRequest, $paymentIntentId);
        } catch (PaymentFlowException $e) {
            return to_route('customer.booking.checkout', $serviceRequest->request_number)
                ->withErrors(['payment' => $e->getMessage()]);
        }

        return to_route('customer.booking.confirmed', $serviceRequest->request_number);
    }

    private function ownBooking(Request $request, string $requestNumber): ServiceRequest
    {
        return ServiceRequest::where('customer_id', $request->user()->id)
            ->where('request_number', $requestNumber)
            ->with(['category', 'subCategory', 'targetProvider.providerProfile'])
            ->firstOrFail();
    }

    /**
     * @return array{reference: string, service: string, category: string, icon: string, when: string, where: string, urgency: string, deposit: string, pro: ?string}
     */
    private function summary(ServiceRequest $serviceRequest): array
    {
        $service = $serviceRequest->subCategory?->name ?? $serviceRequest->category?->name ?? 'Service';

        return [
            'reference' => $serviceRequest->request_number,
            'service' => $service,
            'category' => $serviceRequest->category?->name ?? '',
            'icon' => ServiceCategoryIcon::for($service.' '.$serviceRequest->category?->name),
            'when' => BookingOptions::scheduleLabel($serviceRequest),
            'where' => $serviceRequest->address_line,
            'urgency' => BookingOptions::priorityLabel($serviceRequest->priority),
            'deposit' => CustomerCatalog::money($serviceRequest->deposit_amount),
            // Direct booking: the chosen pro; broadcast: null (any nearby pro).
            'pro' => $serviceRequest->targetProvider
                ? ($serviceRequest->targetProvider->providerProfile?->company_name ?: $serviceRequest->targetProvider->name)
                : null,
        ];
    }
}
