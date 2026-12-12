<?php

namespace App\Services;

use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Firebase\FirestoreClient;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A customer's support tickets, stored in Firestore exactly as the customer app stores them
 * (support_tickets/{id} with a messages subcollection), so the same tickets show in the app, on the
 * web and in the admin support console. Every ticket is about one of the customer's bookings.
 * Access is checked here on the server: a customer only ever sees and changes their own tickets.
 */
class CustomerSupportTickets
{
    public const COLLECTION = 'support_tickets';

    /**
     * Issue categories offered as the subject, as in the app.
     *
     * @var list<string>
     */
    public const TOPICS = [
        'Service Delay / No Show',
        'Quotation / Pricing Issue',
        'Work Quality & Revision',
        'Provider Professionalism',
        'Payment or Refund Query',
        'General Inquiry',
    ];

    /**
     * @var list<string>
     */
    public const PRIORITIES = ['low', 'medium', 'high'];

    private const DONE_STATUSES = ['done', 'resolved', 'closed'];

    public function __construct(private FirestoreClient $firestore) {}

    /**
     * The customer's tickets, most recently active first.
     *
     * @return list<array<string, mixed>>
     */
    public function forCustomer(User $customer): array
    {
        // The app saves the id as text; accept a number too in case an older build saved one.
        $documents = $this->firestore->where(self::COLLECTION, 'customer_id', [(string) $customer->id, (int) $customer->id]);

        return collect($documents)
            ->map(fn (array $document): array => $this->ticket($document))
            ->sortByDesc(fn (array $ticket): int => $ticket['updated_at']?->getTimestamp() ?? 0)
            ->values()
            ->all();
    }

    /**
     * One of the customer's tickets, or null when it doesn't exist or belongs to someone else.
     *
     * @return array<string, mixed>|null
     */
    public function find(User $customer, string $ticketId): ?array
    {
        if (! preg_match('/^[A-Za-z0-9_-]{1,100}$/', $ticketId)) {
            return null;
        }

        $document = $this->firestore->document(self::COLLECTION.'/'.$ticketId);

        if (! $document || (string) ($document['fields']['customer_id'] ?? '') !== (string) $customer->id) {
            return null;
        }

        return $this->ticket($document);
    }

    /**
     * The open ticket the customer already has about a booking, if any (the app reuses it).
     *
     * @return array<string, mixed>|null
     */
    public function openTicketFor(User $customer, string $bookingNumber): ?array
    {
        return collect($this->forCustomer($customer))
            ->first(fn (array $ticket): bool => $ticket['booking_id'] === $bookingNumber && ! $ticket['is_done']);
    }

    /**
     * Messages in a ticket, oldest first.
     *
     * @return list<array<string, mixed>>
     */
    public function messages(string $ticketId): array
    {
        return collect($this->firestore->all(self::COLLECTION.'/'.$ticketId.'/messages'))
            ->map(fn (array $document): array => [
                'id' => $document['id'],
                'role' => (string) ($document['fields']['sender_role'] ?? 'customer'),
                'sender' => (string) ($document['fields']['sender_name'] ?? ''),
                'message' => (string) ($document['fields']['message'] ?? ''),
                'sent_at' => $document['fields']['created_at'] instanceof Carbon ? $document['fields']['created_at'] : null,
                'seen' => ! empty($document['fields']['seen_at']),
            ])
            ->sortBy(fn (array $message): int => $message['sent_at']?->getTimestamp() ?? PHP_INT_MAX)
            ->values()
            ->all();
    }

    /**
     * Open a ticket about a booking with its first message (both written together).
     *
     * @return string the new ticket's id
     */
    public function create(User $customer, ServiceRequest $booking, string $subject, string $message, string $priority = 'medium'): string
    {
        $ticketId = $this->firestore->newId();
        $ticketPath = self::COLLECTION.'/'.$ticketId;

        $this->firestore->commit([
            $this->firestore->set($ticketPath, [
                // Same format as the app: "TKT-" + the last digits of the time in milliseconds.
                'ticket_number' => 'TKT-'.substr((string) (int) (microtime(true) * 1000), 7),
                'booking_id' => $booking->request_number,
                'booking_title' => $booking->subCategory?->name ?? $booking->category?->name ?? 'Booking #'.$booking->request_number,
                'category_name' => $booking->category?->name ?? '',
                'customer_id' => (string) $customer->id,
                'customer_name' => $customer->name ?: 'Customer',
                'customer_phone' => (string) $customer->phone,
                'customer_email' => (string) $customer->email,
                'subject' => $subject,
                'initial_message' => $message,
                'status' => 'pending',
                'priority' => in_array($priority, self::PRIORITIES, true) ? $priority : 'medium',
                'last_message' => $message,
                'last_message_by' => 'customer',
                'unread_by_customer' => 0,
                'unread_by_admin' => 1,
            ], ['created_at', 'updated_at']),
            $this->messageWrite($ticketPath, $customer, $message),
        ]);

        return $ticketId;
    }

    /**
     * Send a message; a resolved ticket goes back to "processing", as in the app.
     *
     * @param  array<string, mixed>  $ticket
     */
    public function reply(User $customer, array $ticket, string $message): void
    {
        $ticketPath = self::COLLECTION.'/'.$ticket['id'];

        $this->firestore->commit([
            $this->messageWrite($ticketPath, $customer, $message),
            $this->firestore->update(
                $ticketPath,
                ['last_message' => $message, 'last_message_by' => 'customer'] + ($ticket['is_done'] ? ['status' => 'processing'] : []),
                ['unread_by_admin' => 1],
                ['updated_at'],
            ),
        ]);
    }

    /**
     * Reopen a resolved ticket with a system note, as the app's "Reopen" does.
     *
     * @param  array<string, mixed>  $ticket
     */
    public function reopen(array $ticket): void
    {
        $ticketPath = self::COLLECTION.'/'.$ticket['id'];

        $this->firestore->commit([
            $this->firestore->update($ticketPath, ['status' => 'processing'], [], ['updated_at']),
            $this->firestore->set($ticketPath.'/messages/'.$this->firestore->newId(), [
                'sender_id' => 'system',
                'sender_name' => 'System',
                'sender_role' => 'system',
                'message' => '🔄 Customer reopened this ticket for further assistance.',
                'attachments' => [],
                'seen_at' => null,
            ], ['created_at']),
        ]);
    }

    /**
     * The customer has read the conversation: support's messages are seen and the unread count resets.
     *
     * @param  array<string, mixed>  $ticket
     * @param  list<array<string, mixed>>  $messages
     */
    public function markSeen(array $ticket, array $messages): void
    {
        $ticketPath = self::COLLECTION.'/'.$ticket['id'];
        $writes = collect($messages)
            ->filter(fn (array $message): bool => $message['role'] === 'admin' && ! $message['seen'])
            ->map(fn (array $message): array => $this->firestore->update($ticketPath.'/messages/'.$message['id'], [], [], ['seen_at']))
            ->values()
            ->all();

        if ($ticket['unread_by_customer'] > 0) {
            $writes[] = $this->firestore->update($ticketPath, ['unread_by_customer' => 0]);
        }

        if ($writes !== []) {
            $this->firestore->commit($writes);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function messageWrite(string $ticketPath, User $customer, string $message): array
    {
        return $this->firestore->set($ticketPath.'/messages/'.$this->firestore->newId(), [
            'sender_id' => (string) $customer->id,
            'sender_name' => $customer->name ?: 'Customer',
            'sender_role' => 'customer',
            'message' => $message,
            'attachments' => [],
            'seen_at' => null,
        ], ['created_at']);
    }

    /**
     * @param  array{id: string, path: string, fields: array<string, mixed>}  $document
     * @return array<string, mixed>
     */
    private function ticket(array $document): array
    {
        $fields = $document['fields'];
        $status = Str::lower((string) ($fields['status'] ?? 'pending'));
        $isDone = in_array($status, self::DONE_STATUSES, true);
        $isProcessing = in_array($status, ['processing', 'in_progress'], true);

        return [
            'id' => $document['id'],
            'number' => (string) ($fields['ticket_number'] ?? ''),
            'booking_id' => (string) ($fields['booking_id'] ?? ''),
            'booking_title' => (string) ($fields['booking_title'] ?? ''),
            'subject' => (string) ($fields['subject'] ?? 'Support request'),
            'last_message' => (string) ($fields['last_message'] ?? ''),
            'last_message_by' => (string) ($fields['last_message_by'] ?? 'customer'),
            'priority' => (string) ($fields['priority'] ?? 'medium'),
            'status' => $isDone ? 'Resolved' : ($isProcessing ? 'In progress' : 'Pending'),
            'tone' => $isDone ? 'slate' : ($isProcessing ? 'blue' : 'amber'),
            'is_done' => $isDone,
            'unread_by_customer' => (int) ($fields['unread_by_customer'] ?? 0),
            'created_at' => $fields['created_at'] instanceof Carbon ? $fields['created_at'] : null,
            'updated_at' => $fields['updated_at'] instanceof Carbon ? $fields['updated_at'] : null,
        ];
    }
}
