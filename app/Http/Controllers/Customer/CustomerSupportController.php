<?php

namespace App\Http\Controllers\Customer;

use App\Enums\ServiceRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use App\Services\CustomerSupportTickets;
use App\Services\Firebase\FirestoreException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Help & support on the web, like the app: tickets are about one of the customer's bookings and are
 * a conversation with the support team, stored in Firestore so the app and admin console share them.
 * Questions that aren't about a booking go to the public contact form (/support).
 */
class CustomerSupportController extends Controller
{
    private const UNAVAILABLE = 'We couldn’t reach support right now. Please try again in a moment.';

    public function __construct(private CustomerSupportTickets $tickets) {}

    public function index(Request $request): View
    {
        $customer = $request->user();

        try {
            $tickets = $this->tickets->forCustomer($customer);
            $loadError = null;
        } catch (FirestoreException $e) {
            Log::error('Support tickets could not be loaded', ['user_id' => $customer->id, 'error' => $e->getMessage()]);
            $tickets = [];
            $loadError = self::UNAVAILABLE;
        }

        return view('customer.support.index', [
            'tickets' => $tickets,
            'loadError' => $loadError,
            'bookingOptions' => $this->bookingOptions($request),
            'selectedBooking' => (string) old('booking', $request->query('booking', '')),
            'topics' => CustomerSupportTickets::TOPICS,
            'priorities' => CustomerSupportTickets::PRIORITIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = $request->user();

        $validated = $request->validate([
            'booking' => ['required', 'string', Rule::exists('service_requests', 'request_number')->where('customer_id', $customer->id)],
            'subject' => ['required', 'string', 'max:500'],
            'message' => ['required', 'string', 'max:5000'],
            'priority' => ['required', Rule::in(CustomerSupportTickets::PRIORITIES)],
        ], [
            'booking.required' => 'Choose the booking this is about.',
            'booking.exists' => 'Choose one of your bookings.',
            'subject.required' => 'Pick a topic or write a short subject.',
            'message.required' => 'Tell us how we can help.',
        ]);

        $booking = ServiceRequest::with(['category', 'subCategory'])->where('customer_id', $customer->id)->where('request_number', $validated['booking'])->firstOrFail();

        try {
            // One open ticket per booking, as in the app: add to it instead of starting another.
            $existing = $this->tickets->openTicketFor($customer, $booking->request_number);

            if ($existing) {
                $this->tickets->reply($customer, $existing, $validated['message']);

                return to_route('customer.support.show', $existing['id'])
                    ->with('status', 'You already had an open ticket about this booking, so we added your message to it.');
            }

            $ticketId = $this->tickets->create($customer, $booking, $validated['subject'], $validated['message'], $validated['priority']);
        } catch (FirestoreException $e) {
            Log::error('Support ticket could not be created', ['user_id' => $customer->id, 'error' => $e->getMessage()]);

            return back()->withInput()->withErrors(['support' => self::UNAVAILABLE]);
        }

        return to_route('customer.support.show', $ticketId)->with('status', 'Ticket created. Our team will reply here.');
    }

    public function show(Request $request, string $ticket): View
    {
        try {
            $found = $this->tickets->find($request->user(), $ticket);
            abort_unless($found, 404);
            $messages = $this->tickets->messages($found['id']);
        } catch (FirestoreException $e) {
            Log::error('Support ticket could not be loaded', ['ticket' => $ticket, 'error' => $e->getMessage()]);
            abort(503, self::UNAVAILABLE);
        }

        // Opening the conversation reads support's replies, as in the app (best effort).
        try {
            $this->tickets->markSeen($found, $messages);
        } catch (FirestoreException $e) {
            Log::warning('Support messages could not be marked seen', ['ticket' => $ticket, 'error' => $e->getMessage()]);
        }

        $booking = ServiceRequest::where('customer_id', $request->user()->id)->where('request_number', $found['booking_id'])->exists()
            ? $found['booking_id']
            : null;

        return view('customer.support.show', [
            'ticket' => $found,
            'messages' => $messages,
            'booking' => $booking,
        ]);
    }

    public function reply(Request $request, string $ticket): RedirectResponse
    {
        $validated = $request->validate(['message' => ['required', 'string', 'max:5000']], ['message.required' => 'Write a message first.']);

        return $this->withTicket($request, $ticket, function (array $found) use ($request, $validated): RedirectResponse {
            $this->tickets->reply($request->user(), $found, $validated['message']);

            return to_route('customer.support.show', $found['id'])->withFragment('latest');
        });
    }

    public function reopen(Request $request, string $ticket): RedirectResponse
    {
        return $this->withTicket($request, $ticket, function (array $found): RedirectResponse {
            if ($found['is_done']) {
                $this->tickets->reopen($found);
            }

            return to_route('customer.support.show', $found['id'])->with('status', 'Ticket reopened. Our team will pick it up again.');
        });
    }

    /**
     * Run an action on one of the customer's tickets, turning Firestore outages into a friendly error.
     *
     * @param  callable(array<string, mixed>): RedirectResponse  $action
     */
    private function withTicket(Request $request, string $ticketId, callable $action): RedirectResponse
    {
        try {
            $found = $this->tickets->find($request->user(), $ticketId);
            abort_unless($found, 404);

            return $action($found);
        } catch (FirestoreException $e) {
            Log::error('Support ticket action failed', ['ticket' => $ticketId, 'error' => $e->getMessage()]);

            return back()->withInput()->withErrors(['support' => self::UNAVAILABLE]);
        }
    }

    /**
     * The customer's bookings to pick from, newest first (paid bookings; unpaid ones can't need help yet).
     *
     * @return list<array{value: string, label: string}>
     */
    private function bookingOptions(Request $request): array
    {
        return ServiceRequest::where('customer_id', $request->user()->id)
            ->where('status', '!=', ServiceRequestStatus::PendingPayment)
            ->with(['category', 'subCategory'])
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(fn (ServiceRequest $booking): array => [
                'value' => $booking->request_number,
                'label' => '#'.$booking->request_number.' · '.($booking->subCategory?->name ?? $booking->category?->name ?? 'Booking').' · '.$booking->status->label(),
            ])
            ->all();
    }
}
