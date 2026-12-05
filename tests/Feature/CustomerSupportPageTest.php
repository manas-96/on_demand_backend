<?php

namespace Tests\Feature;

use App\Enums\ServiceRequestStatus;
use App\Models\ServiceCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Firebase\GoogleAccessToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Help & support on the web, talking to Firestore over REST (faked here at the HTTP boundary, so the
 * real client encodes every read and write). Tickets must match what the customer app stores.
 */
class CustomerSupportPageTest extends TestCase
{
    use RefreshDatabase;

    private const DOCS = 'https://firestore.googleapis.com/v1/projects/test-project/databases/(default)/documents';

    private User $customer;

    private ServiceRequest $booking;

    /**
     * Firestore documents served by the fake, keyed by path (e.g. "support_tickets/T1").
     *
     * @var array<string, array<string, mixed>>
     */
    private array $documents = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['services.firebase.project_id' => 'test-project']);
        Cache::forever(GoogleAccessToken::CACHE_KEY, 'test-token');

        $this->customer = User::factory()->create(['name' => 'Priya Sharma', 'phone' => '5551234567']);
        $category = ServiceCategory::create(['name' => 'Interior Repairs', 'slug' => 'interior-repairs', 'is_active' => true]);
        $service = ServiceCategory::create(['parent_id' => $category->id, 'name' => 'Plumbing', 'slug' => 'plumbing', 'is_active' => true]);
        $this->booking = $this->booking('SR-MINE-1', $this->customer, $category, $service);
    }

    private function booking(string $number, User $owner, ServiceCategory $category, ?ServiceCategory $service = null, ServiceRequestStatus $status = ServiceRequestStatus::Submitted): ServiceRequest
    {
        return ServiceRequest::create([
            'request_number' => $number, 'customer_id' => $owner->id, 'service_category_id' => $category->id, 'sub_category_id' => $service?->id,
            'request_type' => 'broadcast', 'description' => 'Leak', 'address_line' => '1 Main St', 'latitude' => 1, 'longitude' => 1,
            'preferred_date' => now()->addDays(3)->toDateString(), 'status' => $status, 'deposit_amount' => 250,
        ]);
    }

    /**
     * A ticket as the app writes it (customer_id stored as text).
     */
    private function ticket(string $id, array $overrides = []): void
    {
        $this->documents['support_tickets/'.$id] = $overrides + [
            'ticket_number' => ['stringValue' => 'TKT-'.$id],
            'booking_id' => ['stringValue' => 'SR-MINE-1'],
            'booking_title' => ['stringValue' => 'Plumbing'],
            'customer_id' => ['stringValue' => (string) $this->customer->id],
            'subject' => ['stringValue' => 'Ticket '.$id],
            'status' => ['stringValue' => 'pending'],
            'priority' => ['stringValue' => 'medium'],
            'last_message' => ['stringValue' => 'Hello'],
            'last_message_by' => ['stringValue' => 'customer'],
            'unread_by_customer' => ['integerValue' => '0'],
            'unread_by_admin' => ['integerValue' => '1'],
            'created_at' => ['timestampValue' => '2026-12-01T10:00:00Z'],
            'updated_at' => ['timestampValue' => '2026-12-01T10:00:00Z'],
        ];
    }

    private function message(string $ticketId, string $id, string $role, string $text, ?string $seenAt = null, string $time = '2026-12-01T10:00:00Z'): void
    {
        $this->documents["support_tickets/{$ticketId}/messages/{$id}"] = [
            'sender_id' => ['stringValue' => $role === 'admin' ? '1' : (string) $this->customer->id],
            'sender_name' => ['stringValue' => $role === 'admin' ? 'Dana' : 'Priya Sharma'],
            'sender_role' => ['stringValue' => $role],
            'message' => ['stringValue' => $text],
            'attachments' => ['arrayValue' => ['values' => []]],
            'created_at' => ['timestampValue' => $time],
            'seen_at' => $seenAt ? ['timestampValue' => $seenAt] : ['nullValue' => null],
        ];
    }

    /**
     * Answer Firestore REST calls from $this->documents: get, list, runQuery (EQUAL) and commit.
     */
    private function fakeFirestore(int $failWith = 0): void
    {
        Http::preventStrayRequests();
        Http::fake(['firestore.googleapis.com/*' => function (Request $request) use ($failWith) {
            if ($failWith) {
                return Http::response(['error' => 'unavailable'], $failWith);
            }

            $url = urldecode($request->url());
            $path = Str::before(Str::after($url, self::DOCS), '?');
            $doc = fn (string $docPath, array $fields): array => ['name' => 'projects/test-project/databases/(default)/documents/'.$docPath, 'fields' => $fields];

            if ($path === ':runQuery') {
                $filter = $request['structuredQuery']['where']['fieldFilter'];
                $field = $filter['field']['fieldPath'];
                $wanted = $filter['value'];

                return Http::response(collect($this->documents)
                    ->filter(fn (array $fields, string $docPath): bool => substr_count($docPath, '/') === 1 && ($fields[$field] ?? null) == $wanted)
                    ->map(fn (array $fields, string $docPath): array => ['document' => $doc($docPath, $fields)])
                    ->values()->all() ?: [['readTime' => '2026-12-02T00:00:00Z']]);
            }

            if ($path === ':commit') {
                return Http::response(['commitTime' => '2026-12-02T00:00:00Z']);
            }

            $path = ltrim($path, '/');

            if (isset($this->documents[$path])) {
                return Http::response($doc($path, $this->documents[$path]));
            }

            // A collection listing, e.g. support_tickets/T1/messages.
            $children = collect($this->documents)->filter(fn ($fields, string $docPath): bool => Str::beforeLast($docPath, '/') === $path);

            return $children->isNotEmpty() || str_ends_with($path, '/messages')
                ? Http::response(['documents' => $children->map(fn (array $fields, string $docPath): array => $doc($docPath, $fields))->values()->all()])
                : Http::response(['error' => ['code' => 404]], 404);
        }]);
    }

    /**
     * The writes of the one commit the request sent.
     *
     * @return list<array<string, mixed>>
     */
    private function committedWrites(): array
    {
        $commits = Http::recorded(fn (Request $request): bool => str_ends_with($request->url(), ':commit'));
        $this->assertCount(1, $commits, 'Expected exactly one Firestore commit.');

        return json_decode($commits->first()[0]->body(), true)['writes'];
    }

    // Listing

    public function test_lists_only_the_customers_tickets_most_recent_first(): void
    {
        $this->ticket('OLD', ['subject' => ['stringValue' => 'Older question'], 'updated_at' => ['timestampValue' => '2026-11-20T10:00:00Z']]);
        $this->ticket('NEW', [
            'subject' => ['stringValue' => 'Quotation / Pricing Issue'], 'status' => ['stringValue' => 'processing'],
            'last_message' => ['stringValue' => 'We are checking'], 'last_message_by' => ['stringValue' => 'admin'],
            'unread_by_customer' => ['integerValue' => '2'], 'updated_at' => ['timestampValue' => '2026-12-01T12:00:00Z'],
        ]);
        $this->ticket('THEIRS', ['customer_id' => ['stringValue' => '999999'], 'subject' => ['stringValue' => 'Someone else']]);
        $this->fakeFirestore();

        $this->actingAs($this->customer)->get('/help')
            ->assertOk()
            ->assertSeeInOrder(['Quotation / Pricing Issue', 'Older question'])
            ->assertSee('In progress')
            ->assertSee('2 new')
            ->assertSee('Support: “We are checking”', false)
            ->assertDontSee('Someone else');
    }

    public function test_shows_a_friendly_message_when_support_is_unreachable(): void
    {
        $this->fakeFirestore(503);

        $this->actingAs($this->customer)->get('/help')
            ->assertOk()
            ->assertSee('We couldn’t reach support right now.');
    }

    public function test_booking_link_preselects_the_booking_and_unpaid_bookings_are_not_offered(): void
    {
        $this->booking('SR-UNPAID', $this->customer, ServiceCategory::first(), null, ServiceRequestStatus::PendingPayment);
        $this->fakeFirestore();

        $this->actingAs($this->customer)->get('/help?booking=SR-MINE-1')
            ->assertSee('<option value="SR-MINE-1" selected>', false)
            ->assertDontSee('SR-UNPAID');
    }

    // Creating

    public function test_creates_a_ticket_and_its_first_message_like_the_app(): void
    {
        $this->fakeFirestore();
        Str::createRandomStringsUsing(fn (): string => 'NEWTICKET');

        $this->actingAs($this->customer)->post('/help', [
            'booking' => 'SR-MINE-1', 'subject' => 'Service Delay / No Show', 'message' => 'Nobody came.', 'priority' => 'high',
        ])->assertRedirect('/help/NEWTICKET')->assertSessionHas('status', 'Ticket created. Our team will reply here.');

        [$ticket, $message] = $this->committedWrites();
        $fields = $ticket['update']['fields'];

        $this->assertStringEndsWith('/documents/support_tickets/NEWTICKET', $ticket['update']['name']);
        $this->assertSame(['exists' => false], $ticket['currentDocument']);
        $this->assertSame(['stringValue' => (string) $this->customer->id], $fields['customer_id']);
        $this->assertSame(['stringValue' => 'SR-MINE-1'], $fields['booking_id']);
        $this->assertSame(['stringValue' => 'Plumbing'], $fields['booking_title']);
        $this->assertSame(['stringValue' => 'Interior Repairs'], $fields['category_name']);
        $this->assertSame(['stringValue' => 'Service Delay / No Show'], $fields['subject']);
        $this->assertSame(['stringValue' => 'pending'], $fields['status']);
        $this->assertSame(['stringValue' => 'high'], $fields['priority']);
        $this->assertSame(['integerValue' => '1'], $fields['unread_by_admin']);
        $this->assertSame(['created_at', 'updated_at'], array_column($ticket['updateTransforms'], 'fieldPath'));
        $this->assertMatchesRegularExpression('/^TKT-\d+$/', $fields['ticket_number']['stringValue']);

        $this->assertStringEndsWith('/documents/support_tickets/NEWTICKET/messages/NEWTICKET', $message['update']['name']);
        $this->assertSame(['stringValue' => 'customer'], $message['update']['fields']['sender_role']);
        $this->assertSame(['stringValue' => 'Nobody came.'], $message['update']['fields']['message']);

        Str::createRandomStringsNormally();
    }

    public function test_an_open_ticket_for_the_booking_gets_the_message_instead_of_a_new_ticket(): void
    {
        $this->ticket('EXISTING');
        $this->fakeFirestore();

        $this->actingAs($this->customer)->post('/help', [
            'booking' => 'SR-MINE-1', 'subject' => 'General Inquiry', 'message' => 'Any update?', 'priority' => 'medium',
        ])->assertRedirect('/help/EXISTING');

        [$message, $ticketUpdate] = $this->committedWrites();
        $this->assertSame(['stringValue' => 'Any update?'], $message['update']['fields']['message']);
        $this->assertSame(['last_message', 'last_message_by'], $ticketUpdate['updateMask']['fieldPaths']);
        $this->assertSame([['fieldPath' => 'updated_at', 'setToServerValue' => 'REQUEST_TIME'], ['fieldPath' => 'unread_by_admin', 'increment' => ['integerValue' => '1']]], $ticketUpdate['updateTransforms']);
    }

    public function test_a_ticket_must_be_about_one_of_the_customers_bookings(): void
    {
        $this->booking('SR-THEIRS', User::factory()->create(), ServiceCategory::first());
        $this->fakeFirestore();

        $this->actingAs($this->customer)->post('/help', ['booking' => 'SR-THEIRS', 'subject' => 'Hi', 'message' => 'Hi', 'priority' => 'low'])
            ->assertSessionHasErrors(['booking' => 'Choose one of your bookings.']);

        $this->post('/help', [])->assertSessionHasErrors([
            'booking' => 'Choose the booking this is about.',
            'subject' => 'Pick a topic or write a short subject.',
            'message' => 'Tell us how we can help.',
        ]);

        Http::assertNothingSent();
    }

    // Conversation

    public function test_shows_the_conversation_and_marks_supports_replies_seen(): void
    {
        $this->ticket('T1', ['unread_by_customer' => ['integerValue' => '1'], 'status' => ['stringValue' => 'processing']]);
        $this->message('T1', 'M1', 'customer', 'My sink still leaks.', null, '2026-12-01T10:00:00Z');
        $this->message('T1', 'M2', 'admin', 'A pro will come tomorrow.', null, '2026-12-01T11:00:00Z');
        $this->fakeFirestore();

        $this->actingAs($this->customer)->get('/help/T1')
            ->assertOk()
            ->assertSeeInOrder(['My sink still leaks.', 'A pro will come tomorrow.'])
            ->assertSee('Dana · Grab A Hand support', false)
            ->assertSee(route('customer.bookings.show', 'SR-MINE-1'));

        [$seen, $reset] = $this->committedWrites();
        $this->assertStringEndsWith('/support_tickets/T1/messages/M2', $seen['update']['name']);
        $this->assertSame([], $seen['updateMask']['fieldPaths']);
        $this->assertSame('seen_at', $seen['updateTransforms'][0]['fieldPath']);
        $this->assertSame(['integerValue' => '0'], $reset['update']['fields']['unread_by_customer']);
    }

    public function test_someone_elses_ticket_is_not_found(): void
    {
        $this->ticket('THEIRS', ['customer_id' => ['stringValue' => '999999']]);
        $this->fakeFirestore();

        $this->actingAs($this->customer)->get('/help/THEIRS')->assertNotFound();
        $this->post('/help/THEIRS/reply', ['message' => 'Hi'])->assertNotFound();

        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/messages') || str_ends_with($request->url(), ':commit'));
    }

    public function test_replying_to_a_resolved_ticket_reopens_it(): void
    {
        $this->ticket('T2', ['status' => ['stringValue' => 'resolved']]);
        $this->fakeFirestore();

        $this->actingAs($this->customer)->post('/help/T2/reply', ['message' => 'It broke again.'])
            ->assertRedirect('/help/T2#latest');

        [$message, $ticketUpdate] = $this->committedWrites();
        $this->assertSame(['stringValue' => 'It broke again.'], $message['update']['fields']['message']);
        $this->assertSame(['stringValue' => 'processing'], $ticketUpdate['update']['fields']['status']);
    }

    public function test_reopening_a_resolved_ticket_adds_a_system_note(): void
    {
        $this->ticket('T3', ['status' => ['stringValue' => 'done']]);
        $this->fakeFirestore();

        $this->actingAs($this->customer)->get('/help/T3')->assertSee('Reopen ticket');
        Http::fake(); // forget the seen-commit from viewing; the next assertions are about reopening.
        $this->fakeFirestore();

        $this->post('/help/T3/reopen')->assertSessionHas('status', 'Ticket reopened. Our team will pick it up again.');

        [$ticketUpdate, $note] = $this->committedWrites();
        $this->assertSame(['stringValue' => 'processing'], $ticketUpdate['update']['fields']['status']);
        $this->assertSame(['stringValue' => 'system'], $note['update']['fields']['sender_role']);
    }

    public function test_help_needs_a_signed_in_customer(): void
    {
        $this->get('/help')->assertRedirect('/login');
    }
}
