<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\Booking\BookingCancellationService;
use App\Services\Booking\BookingRescheduleService;
use App\Services\Booking\BookingReviewService;
use App\Services\Booking\InvoicePdfService;
use App\Services\BookingOptions;
use App\Services\BusinessTime;
use App\Services\CustomerBookings;
use App\Services\Quote\QuoteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * My bookings on the web, like the app's Bookings tab and booking details: list with status tabs,
 * details, cancel, reschedule, approve the quote, review, and the invoice. Paying is done in
 * CustomerDepositController / CustomerBalanceController.
 */
class CustomerBookingsController extends Controller
{
    public function __construct(private CustomerBookings $bookings) {}

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'tab' => ['nullable', Rule::in(array_keys(CustomerBookings::TABS))],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $tab = $validated['tab'] ?? 'all';
        $search = trim($validated['q'] ?? '');

        return view('customer.bookings.index', [
            'tab' => $tab,
            'tabs' => $this->bookings->tabs($request->user()),
            'search' => $search,
            'bookings' => $this->bookings->list($request->user(), $tab, $search),
        ]);
    }

    public function show(Request $request, string $booking): View
    {
        $timezone = BusinessTime::timezone();

        return view('customer.bookings.show', [
            'booking' => $this->bookings->detail($this->bookings->find($request->user(), $booking)),
            'days' => BookingOptions::days($timezone),
            'windows' => BookingOptions::windows(),
        ]);
    }

    public function cancel(Request $request, string $booking, BookingCancellationService $cancellation): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $serviceRequest = $this->bookings->find($request->user(), $booking);

        $cancellation->cancel($serviceRequest, $request->user(), $validated['reason'] ?? null);

        return to_route('customer.bookings.show', $serviceRequest->request_number)->with('status', 'Booking cancelled.');
    }

    /**
     * Move the booking to another day and arrival window (same rules as the app: until 24 hours before).
     */
    public function reschedule(Request $request, string $booking, BookingRescheduleService $rescheduler): RedirectResponse
    {
        $validated = $request->validate([
            'preferred_date' => ['required', 'date_format:Y-m-d'],
            'time_window' => ['required', Rule::in(array_keys(BookingOptions::TIME_WINDOWS))],
        ]);

        $serviceRequest = $this->bookings->find($request->user(), $booking);
        $window = BookingOptions::TIME_WINDOWS[$validated['time_window']];

        try {
            $rescheduler->reschedule($serviceRequest, [
                'preferred_date' => $validated['preferred_date'],
                'preferred_start_time' => $window['start'],
                'preferred_end_time' => $window['end'],
            ]);
        } catch (ValidationException $e) {
            return back()->withErrors(['reschedule' => collect($e->errors())->flatten()->first()])->withInput();
        }

        return to_route('customer.bookings.show', $serviceRequest->request_number)->with('status', 'Booking rescheduled. Your pro has been told.');
    }

    public function approveQuote(Request $request, string $booking, QuoteService $quotes): RedirectResponse
    {
        $serviceRequest = $this->bookings->find($request->user(), $booking);
        $quote = $this->bookings->visibleQuote($serviceRequest);

        if (! $quote) {
            return back()->withErrors(['quote' => 'There is no quote to approve yet.']);
        }

        try {
            $quotes->approveQuote($request->user(), $quote);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['quote' => $e->getMessage()]);
        }

        return to_route('customer.bookings.show', $serviceRequest->request_number)->with('status', 'Quote approved. Your pro can start the work.');
    }

    public function review(Request $request, string $booking, BookingReviewService $reviews): RedirectResponse
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $serviceRequest = $this->bookings->find($request->user(), $booking);
        $reviews->submit($serviceRequest, $request->user(), (int) $validated['rating'], $validated['comment'] ?? null);

        return to_route('customer.bookings.show', $serviceRequest->request_number)->with('status', 'Thanks! Your review was saved.');
    }

    /**
     * The same invoice PDF the app downloads, opened in the browser.
     */
    public function invoice(Request $request, string $booking, InvoicePdfService $invoices): Response
    {
        $serviceRequest = $this->bookings->find($request->user(), $booking);

        abort_unless($serviceRequest->invoices->isNotEmpty(), 404);

        return $invoices->render($serviceRequest)->stream("Invoice-{$serviceRequest->request_number}.pdf");
    }
}
