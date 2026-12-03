<?php

namespace App\Http\Controllers\Provider;

use App\Enums\NotificationType;
use App\Exceptions\ProviderActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\AssignTechnicianRequest;
use App\Http\Requests\Provider\UpdateQuoteRequest;
use App\Services\Bidding\BiddingService;
use App\Services\BusinessTime;
use App\Services\Provider\ProviderJobDispatch;
use App\Services\Provider\ProviderRequests;
use App\Services\PushNotificationService;
use App\Services\Quote\QuoteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ProviderRequestController extends Controller
{
    public function __construct(private ProviderRequests $requests) {}

    /**
     * Display incoming job invitations for provider.
     */
    public function incoming(Request $request): View
    {
        $jobRequests = $this->requests->incoming($request->user(), $request->get('search'));
        $tab = 'incoming';

        return view('provider.requests.index', compact('jobRequests', 'tab'));
    }

    /**
     * Display accepted and active jobs for provider.
     */
    public function accepted(Request $request): View
    {
        $jobRequests = $this->requests->accepted($request->user(), $request->get('status'), $request->get('search'));
        $tab = 'accepted';

        return view('provider.requests.index', compact('jobRequests', 'tab'));
    }

    /**
     * Index route rendering incoming or accepted.
     */
    public function index(Request $request): View
    {
        if ($request->get('tab') === 'accepted') {
            return $this->accepted($request);
        }

        return $this->incoming($request);
    }

    /**
     * Display single job request details strictly for the authenticated provider.
     */
    public function show(Request $request, int $id): View
    {
        return view('provider.requests.show', $this->requests->details($request->user(), $id));
    }

    /**
     * Submit a bid for a job request from provider panel.
     */
    public function submitBid(Request $request, int $id, BiddingService $biddingService): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'estimated_duration' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        $jobRequest = $this->requests->findJobRequest($request->user(), $id);

        $biddingService->submitBid($request->user(), $jobRequest->serviceRequest, $validated);

        return back()->with('success', 'Bid submitted successfully.');
    }

    /**
     * Assign technician to awarded request from provider panel.
     */
    public function assignTechnician(AssignTechnicianRequest $request, int $id, ProviderJobDispatch $dispatch): RedirectResponse
    {
        $jobRequest = $this->requests->findJobRequest($request->user(), $id);

        try {
            $dispatch->assignTechnician($request->user(), $jobRequest->serviceRequest, (int) $request->validated('technician_id'));
        } catch (ProviderActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Technician assigned successfully.');
    }

    /**
     * Accept a job request directly from provider panel.
     */
    public function acceptRequest(Request $request, int $id, ProviderJobDispatch $dispatch): RedirectResponse
    {
        $dispatch->accept($request->user(), $this->requests->findJobRequest($request->user(), $id));

        return back()->with('success', 'Job request accepted successfully! You can now assign a technician.');
    }

    /**
     * Approve technician-submitted quotation from provider panel.
     */
    public function approveQuote(Request $request, int $quoteId, QuoteService $quoteService): RedirectResponse
    {
        $quoteService->approveByProvider($request->user(), $this->requests->findQuote($request->user(), $quoteId));

        return back()->with('success', 'Quotation approved successfully! It is now visible to the customer.');
    }

    /**
     * Provider updates technician-submitted quotation details.
     */
    public function updateQuote(UpdateQuoteRequest $request, int $quoteId, QuoteService $quoteService): RedirectResponse
    {
        $validated = $request->validated();
        $shouldApprove = $request->boolean('approve');

        $quoteService->updateQuoteByProvider(
            provider: $request->user(),
            quote: $this->requests->findQuote($request->user(), $quoteId),
            items: $validated['items'],
            taxRate: (float) ($validated['tax_rate'] ?? 0.05),
            discount: (float) ($validated['discount'] ?? 0.00),
            notes: $validated['notes'] ?? null,
            approve: $shouldApprove
        );

        $msg = $shouldApprove
            ? 'Quotation updated and approved successfully! Sent to customer.'
            : 'Quotation updated successfully.';

        return back()->with('success', $msg);
    }

    /**
     * Get live location data of assigned technician for provider map view.
     */
    public function technicianLocation(Request $request, int $id): JsonResponse
    {
        $location = $this->requests->technicianLocation($request->user(), $id);

        if (! $location) {
            return response()->json([
                'success' => false,
                'assigned' => false,
                'message' => 'No technician assigned yet.',
            ]);
        }

        return response()->json([
            'success' => true,
            'assigned' => true,
            ...$location,
        ]);
    }

    /**
     * Download PDF invoice for a completed/assigned service request.
     */
    public function downloadInvoice(Request $request, int $id): Response
    {
        $serviceRequest = $this->requests->findServiceRequest($request->user(), $id);

        $serviceRequest->load([
            'category',
            'subCategory',
            'service',
            'customer',
            'targetProvider',
            'jobAssignments.technician',
            'quotes.items',
            'invoices.items',
        ]);

        $customer = $serviceRequest->customer;
        $provider = $serviceRequest->targetProvider ?? $request->user();
        $technician = $serviceRequest->jobAssignments->first()?->technician;
        $quote = $serviceRequest->quotes()->latest()->first();
        $invoice = $serviceRequest->invoices()->latest()->first();

        $invoiceNumber = $invoice?->invoice_number ?? 'INV-'.str_pad((string) $serviceRequest->id, 6, '0', STR_PAD_LEFT);
        $requestNumber = $serviceRequest->request_number ?? 'SR-'.$serviceRequest->id;

        $items = [];
        $subtotal = 0.0;
        $tax = 0.0;
        $discount = 0.0;
        $total = 0.0;

        if ($invoice && $invoice->items->isNotEmpty()) {
            foreach ($invoice->items as $invItem) {
                $amt = (float) $invItem->amount;
                $items[] = [
                    'description' => $invItem->description,
                    'type' => 'Service',
                    'unit_price' => $amt,
                    'total_price' => $amt,
                ];
            }
            $subtotal = (float) $invoice->subtotal;
            $tax = (float) $invoice->tax;
            $discount = (float) $invoice->discount;
            $total = (float) $invoice->total;
        } elseif ($quote && $quote->items->isNotEmpty()) {
            foreach ($quote->items as $qItem) {
                $items[] = [
                    'description' => $qItem->description,
                    'type' => $qItem->type ?? 'Service',
                    'unit_price' => (float) $qItem->unit_price,
                    'total_price' => (float) $qItem->total_price,
                ];
            }
            $subtotal = (float) $quote->labor_subtotal + (float) $quote->material_subtotal;
            $tax = (float) $quote->tax;
            $discount = (float) $quote->discount;
            $total = (float) $quote->total;
        } else {
            $basePrice = (float) ($serviceRequest->service?->base_price ?? 250.00);
            $items[] = [
                'description' => $serviceRequest->service?->name ?? $serviceRequest->description ?? 'Service Request Standard Package',
                'type' => 'Service',
                'unit_price' => $basePrice,
                'total_price' => $basePrice,
            ];
            $subtotal = $basePrice;
            $tax = round($subtotal * 0.05, 2);
            $total = $subtotal + $tax;
        }

        $tipAmount = (float) ($invoice?->tip_amount ?? 0);
        if ($invoice && (float) $invoice->total > 0) {
            $total = (float) $invoice->total;
        } else {
            $total = round($subtotal + $tax - $discount + $tipAmount, 2);
        }
        $depositPaid = min($serviceRequest->depositPaidAmount(), $total);

        $pdfData = [
            'invoiceNumber' => $invoiceNumber,
            'requestNumber' => $requestNumber,
            'dateIssued' => BusinessTime::now($serviceRequest->localTimezone())->format('M d, Y'),
            'customerName' => $customer?->name ?? 'Valued Customer',
            'customerEmail' => $customer?->email ?? 'customer@example.com',
            'customerPhone' => $customer?->phone ?? 'N/A',
            'serviceAddress' => $serviceRequest->address_line ?? 'Customer Address',
            'providerName' => $provider?->name ?? 'Grab A Hand Provider',
            'technicianName' => $technician?->name ?? 'Assigned Technician',
            'serviceTitle' => $serviceRequest->service?->name ?? $serviceRequest->description ?? 'On-Demand Service',
            'categoryName' => $serviceRequest->category?->name ?? 'General Maintenance',
            'items' => $items,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'discount' => $discount,
            'tipAmount' => $tipAmount,
            'total' => $total,
            'depositPaid' => $depositPaid,
        ];

        $pdf = Pdf::loadView('invoices.pdf', $pdfData);
        $filename = "Invoice-{$requestNumber}.pdf";

        if ($request->boolean('inline') || $request->get('disposition') === 'inline') {
            return $pdf->stream($filename);
        }

        return $pdf->download($filename);
    }

    /**
     * Trigger push notification to customer for chat message sent from provider panel.
     */
    public function notifyChat(Request $request, int $id, PushNotificationService $notificationService): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string'],
        ]);

        $serviceRequest = $this->requests->findJobRequest($request->user(), $id)->serviceRequest;
        $customer = $serviceRequest->customer;

        if ($customer) {
            $notificationService->send(
                userId: (string) $customer->id,
                title: $request->user()->name ?? 'Provider Message',
                body: $validated['message'],
                type: NotificationType::Message->value,
                data: [
                    'type' => NotificationType::Message->value,
                    'booking_id' => $serviceRequest->request_number,
                    'job_id' => $serviceRequest->request_number,
                    'sender_id' => (string) $request->user()->id,
                    'receiver_id' => (string) $customer->id,
                    'screen' => 'chat',
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Chat push notification sent to customer.',
        ]);
    }

    /**
     * Send chat message from provider panel (writes to Firestore via backend & dispatches push notification).
     */
    public function sendChat(Request $request, int $id, PushNotificationService $notificationService): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        // Accepts either the provider's job request id or the service request id.
        $serviceRequest = $this->requests->findServiceRequest($request->user(), $id)->loadMissing('customer');

        $customer = $serviceRequest->customer;
        $customerId = $customer?->id ?? $serviceRequest->customer_id;
        $provider = $request->user();

        if (! $customerId) {
            return response()->json([
                'success' => false,
                'message' => 'Customer for this service request could not be identified.',
            ], 422);
        }

        $firestoreWritten = $notificationService->sendFirestoreMessage(
            jobId: $serviceRequest->request_number,
            senderId: (string) $provider->id,
            receiverId: (string) $customerId,
            message: $validated['message']
        );

        if (! $firestoreWritten) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to persist message to chat server. Please retry.',
            ], 500);
        }

        // Send FCM push notification (non-blocking / error-tolerant)
        try {
            $notificationService->send(
                userId: (string) $customerId,
                title: $provider->name ?? 'Provider Message',
                body: $validated['message'],
                type: NotificationType::Message->value,
                data: [
                    'type' => NotificationType::Message->value,
                    'booking_id' => $serviceRequest->request_number,
                    'job_id' => $serviceRequest->request_number,
                    'sender_id' => (string) $provider->id,
                    'receiver_id' => (string) $customerId,
                    'screen' => 'chat',
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('sendChat: Push notification dispatch notice', ['error' => $e->getMessage()]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Chat message sent successfully.',
        ]);
    }
}
