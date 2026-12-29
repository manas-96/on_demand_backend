<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\JobAssignmentStatus;
use App\Enums\QuoteStatus;
use App\Enums\ServiceRequestStatus;
use App\Enums\UserRole;
use App\Models\Invoice;
use App\Models\JobAssignment;
use App\Models\ProviderProfile;
use App\Models\Quote;
use App\Models\Review;
use App\Models\ServiceCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Payment\StripeGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CustomerBookingsPageTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $provider;

    private User $technician;

    private ServiceCategory $category;

    private ServiceCategory $service;

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Mail::fake();
        Notification::fake();
        config(['app.display_timezone' => 'America/Chicago', 'services.payments.driver' => 'fake', 'services.stripe.secret' => null]);
        $this->app->forgetInstance(StripeGateway::class);
        Carbon::setTestNow(Carbon::parse('2026-12-02 10:00', 'America/Chicago'));

        $this->customer = User::factory()->create();
        $this->provider = User::factory()->create(['role' => UserRole::Provider, 'name' => 'Marcus Reed', 'phone' => '5550001111']);
        ProviderProfile::create(['user_id' => $this->provider->id, 'company_name' => 'FlowRight Plumbing', 'latitude' => 39.78, 'longitude' => -89.65, 'service_radius_km' => 25, 'is_approved' => true, 'is_accepting_jobs' => true]);
        $this->technician = User::factory()->create(['role' => UserRole::Technician, 'name' => 'Aisha Khan']);
        $this->category = ServiceCategory::create(['name' => 'Interior Repairs', 'slug' => 'interior-repairs', 'is_active' => true, 'minimum_booking_charge' => 250]);
        $this->service = ServiceCategory::create(['parent_id' => $this->category->id, 'name' => 'Plumbing', 'slug' => 'plumbing', 'is_active' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function booking(ServiceRequestStatus $status, array $attributes = [], ?User $customer = null): ServiceRequest
    {
        $this->sequence++;

        return ServiceRequest::create($attributes + [
            'request_number' => 'SR-TEST-'.str_pad((string) $this->sequence, 4, '0', STR_PAD_LEFT),
            'customer_id' => ($customer ?? $this->customer)->id,
            'service_category_id' => $this->category->id,
            'sub_category_id' => $this->service->id,
            'request_type' => 'broadcast',
            'description' => 'Kitchen sink leaking.',
            'address_line' => 'Apt 3B, 24 Maple Ave, Springfield',
            'latitude' => 39.78,
            'longitude' => -89.65,
            'preferred_date' => '2026-12-08',
            'preferred_start_time' => '12:00',
            'preferred_end_time' => '16:00',
            'priority' => 'normal',
            'timezone' => 'America/Chicago',
            'status' => $status,
            'deposit_amount' => 250,
            'deposit_paid_at' => $status === ServiceRequestStatus::PendingPayment ? null : now()->subDay(),
        ]);
    }

    private function assign(ServiceRequest $booking, JobAssignmentStatus $status = JobAssignmentStatus::Accepted): JobAssignment
    {
        return JobAssignment::create([
            'service_request_id' => $booking->id, 'provider_id' => $this->provider->id, 'technician_id' => $this->technician->id,
            'status' => $status, 'assigned_at' => now()->subHours(20),
        ]);
    }

    private function quote(ServiceRequest $booking, QuoteStatus $status = QuoteStatus::Pending): Quote
    {
        $quote = Quote::create([
            'service_request_id' => $booking->id, 'provider_id' => $this->provider->id, 'technician_id' => $this->technician->id,
            'labor_subtotal' => 300, 'material_subtotal' => 100, 'tax' => 0, 'discount' => 0, 'total' => 400,
            'notes' => 'The P-trap is cracked.', 'status' => $status, 'is_approved_by_provider' => true, 'provider_approved_at' => now(),
        ]);
        $quote->items()->create(['description' => 'Replace P-trap', 'type' => 'material', 'quantity' => 1, 'unit_price' => 100, 'total_price' => 100]);

        return $quote;
    }

    private function invoice(ServiceRequest $booking, InvoiceStatus $status = InvoiceStatus::Issued): Invoice
    {
        return Invoice::create([
            'invoice_number' => 'INV-'.$booking->id, 'service_request_id' => $booking->id, 'customer_id' => $this->customer->id,
            'provider_id' => $this->provider->id, 'subtotal' => 400, 'tax' => 0, 'discount' => 0, 'tip_amount' => 0, 'total' => 400, 'status' => $status,
        ]);
    }

    // List

    public function test_list_shows_each_booking_with_its_status_and_next_step(): void
    {
        $depositDue = $this->booking(ServiceRequestStatus::PendingPayment);
        $finding = $this->booking(ServiceRequestStatus::Submitted);
        $quoted = $this->booking(ServiceRequestStatus::Assigned);
        $this->assign($quoted);
        $this->quote($quoted);
        $balanceDue = $this->booking(ServiceRequestStatus::Completed);
        $this->assign($balanceDue, JobAssignmentStatus::Completed);
        $this->invoice($balanceDue);
        $paid = $this->booking(ServiceRequestStatus::Completed);
        $this->invoice($paid, InvoiceStatus::Paid);
        $this->booking(ServiceRequestStatus::Cancelled);
        $this->booking(ServiceRequestStatus::Submitted, ['request_number' => 'SR-SOMEONE-ELSE'], User::factory()->create());

        $this->actingAs($this->customer)->get('/bookings')
            ->assertOk()
            ->assertSeeInOrder(['All', '6', 'Pending', '2', 'In progress', '1', 'Completed', '2', 'Cancelled', '1'])
            ->assertSee('Deposit due')->assertSee('Pay deposit')->assertSee(route('customer.booking.checkout', $depositDue->request_number))
            ->assertSee('Finding a pro')
            ->assertSee('Quote to approve')->assertSee('Review quote')->assertSee('Quote $400')
            ->assertSee('Balance due')->assertSee('Balance $150')
            ->assertSee('Paid $400')
            ->assertSee('Cancelled')
            ->assertSee('FlowRight Plumbing')
            ->assertDontSee('SR-SOMEONE-ELSE');

        $this->get('/bookings?tab=completed')->assertSee($balanceDue->request_number)->assertSee($paid->request_number)->assertDontSee($finding->request_number);
        $this->get('/bookings?q='.$quoted->request_number)->assertSee($quoted->request_number)->assertDontSee($finding->request_number);
        $this->get('/bookings?q=nothing-like-this')->assertSee('No bookings match');
    }

    public function test_empty_list(): void
    {
        $this->actingAs($this->customer)->get('/bookings')->assertOk()->assertSee('No bookings yet');
    }

    // Details

    public function test_unpaid_booking_asks_for_the_deposit(): void
    {
        $booking = $this->booking(ServiceRequestStatus::PendingPayment);

        $this->actingAs($this->customer)->get('/bookings/'.$booking->request_number)
            ->assertOk()
            ->assertSee('Pay your $250 deposit to send this request')
            ->assertSee(route('customer.booking.checkout', $booking->request_number));
    }

    public function test_details_show_pro_technician_quote_and_schedule(): void
    {
        $booking = $this->booking(ServiceRequestStatus::Assigned);
        $this->assign($booking);
        $this->quote($booking);

        $this->actingAs($this->customer)->get('/bookings/'.$booking->request_number)
            ->assertOk()
            ->assertSee('FlowRight Plumbing')
            ->assertSee('Aisha Khan')
            ->assertSee('Accepted the job')
            ->assertSee('tel:5550001111', false)
            ->assertSee('The P-trap is cracked.')
            ->assertSee('Replace P-trap')
            ->assertSee('Approve quote · $400')
            ->assertSee('Balance after the job')
            ->assertSee('$150')
            ->assertSee('Tuesday, Dec 8, 2026')
            ->assertSee('12 PM – 4 PM')
            ->assertSee('Sent to all nearby pros');
    }

    public function test_customers_cannot_open_each_others_bookings(): void
    {
        $theirs = $this->booking(ServiceRequestStatus::Submitted, [], User::factory()->create());

        $this->actingAs($this->customer)->get('/bookings/'.$theirs->request_number)->assertNotFound();
        $this->post('/bookings/'.$theirs->request_number.'/cancel')->assertNotFound();
    }

    // Actions

    public function test_approving_the_quote_starts_the_work(): void
    {
        $booking = $this->booking(ServiceRequestStatus::Assigned);
        $this->assign($booking);
        $quote = $this->quote($booking);

        $this->actingAs($this->customer)->post('/bookings/'.$booking->request_number.'/quote/approve')
            ->assertRedirect('/bookings/'.$booking->request_number)
            ->assertSessionHas('status', 'Quote approved. Your pro can start the work.');

        $this->assertSame(QuoteStatus::Approved, $quote->fresh()->status);
        $this->assertSame(ServiceRequestStatus::InProgress, $booking->fresh()->status);

        $this->post('/bookings/'.$booking->request_number.'/quote/approve')
            ->assertSessionHasErrors(['quote' => 'This quotation is no longer awaiting your approval.']);
    }

    public function test_cancelling_until_work_starts(): void
    {
        $booking = $this->booking(ServiceRequestStatus::Assigned);
        $assignment = $this->assign($booking);

        $this->actingAs($this->customer)->post('/bookings/'.$booking->request_number.'/cancel')
            ->assertSessionHas('status', 'Booking cancelled.');

        $this->assertSame(ServiceRequestStatus::Cancelled, $booking->fresh()->status);
        $this->assertSame(JobAssignmentStatus::Declined, $assignment->fresh()->status);
        $this->get('/bookings/'.$booking->request_number)->assertSee('This booking was cancelled.')->assertDontSee('Cancel booking');

        $started = $this->booking(ServiceRequestStatus::InProgress);
        $this->from('/bookings/'.$started->request_number)->post('/bookings/'.$started->request_number.'/cancel')
            ->assertSessionHasErrors(['booking' => 'Cannot cancel a service request that is already in progress. Please contact support.']);
        $this->assertSame(ServiceRequestStatus::InProgress, $started->fresh()->status);
    }

    public function test_rescheduling_to_another_date_and_time(): void
    {
        $booking = $this->booking(ServiceRequestStatus::Submitted);

        $this->actingAs($this->customer)->post('/bookings/'.$booking->request_number.'/reschedule', ['preferred_date' => '2026-12-10', 'preferred_start_time' => '09:15'])
            ->assertRedirect('/bookings/'.$booking->request_number)
            ->assertSessionHas('status', 'Booking rescheduled. Your pro has been told.');

        $booking->refresh();
        $this->assertSame('2026-12-10', $booking->preferred_date->toDateString());
        $this->assertStringStartsWith('09:15', $booking->preferred_start_time);
        $this->assertNull($booking->preferred_end_time);

        // Same slot again is refused with the service's reason.
        $this->from('/bookings/'.$booking->request_number)
            ->post('/bookings/'.$booking->request_number.'/reschedule', ['preferred_date' => '2026-12-10', 'preferred_start_time' => '09:15'])
            ->assertSessionHasErrors(['reschedule' => 'Your booking is already scheduled for that date and time.']);
    }

    public function test_paying_the_balance_with_a_tip(): void
    {
        $booking = $this->booking(ServiceRequestStatus::Completed);
        $this->assign($booking, JobAssignmentStatus::Completed);
        $invoice = $this->invoice($booking);

        $this->actingAs($this->customer)->get('/bookings/'.$booking->request_number)
            ->assertSee('Pay the remaining balance')
            ->assertSee('$150');

        $page = $this->get('/bookings/'.$booking->request_number.'/balance?tip=10')
            ->assertOk()
            ->assertSee('Pay $160 (test)')
            ->assertSee('Tip for your pro');

        preg_match('/name="payment_intent_id" value="([^"]+)"/', $page->getContent(), $match);

        $this->post('/bookings/'.$booking->request_number.'/balance', ['payment_intent_id' => $match[1]])
            ->assertRedirect('/bookings/'.$booking->request_number)
            ->assertSessionHas('status', 'Payment received. Thank you!');

        $this->assertSame(InvoiceStatus::Paid, $invoice->fresh()->status);
        $this->get('/bookings/'.$booking->request_number)->assertSee('Paid in full')->assertDontSee('Pay the remaining balance');
    }

    public function test_balance_cannot_be_paid_before_the_job_is_done(): void
    {
        $booking = $this->booking(ServiceRequestStatus::Assigned);

        $this->actingAs($this->customer)->get('/bookings/'.$booking->request_number.'/balance')
            ->assertRedirect('/bookings/'.$booking->request_number)
            ->assertSessionHasErrors('payment');
    }

    public function test_reviewing_a_completed_booking(): void
    {
        $booking = $this->booking(ServiceRequestStatus::Completed);
        $this->assign($booking, JobAssignmentStatus::Completed);

        $this->actingAs($this->customer)->post('/bookings/'.$booking->request_number.'/review', ['rating' => 4, 'comment' => 'Quick and tidy.'])
            ->assertSessionHas('status', 'Thanks! Your review was saved.');

        $review = Review::sole();
        $this->assertSame(4, $review->rating);
        $this->assertSame($this->provider->id, $review->provider_id);
        $this->assertSame($this->technician->id, $review->technician_id);

        $this->get('/bookings/'.$booking->request_number)->assertSee('Your review')->assertSee('Quick and tidy.');

        $open = $this->booking(ServiceRequestStatus::Submitted);
        $this->post('/bookings/'.$open->request_number.'/review', ['rating' => 5])
            ->assertSessionHasErrors(['rating' => 'Reviews can only be submitted for completed service requests.']);
    }

    public function test_invoice_pdf_once_there_is_an_invoice(): void
    {
        $booking = $this->booking(ServiceRequestStatus::Completed);

        $this->actingAs($this->customer)->get('/bookings/'.$booking->request_number.'/invoice')->assertNotFound();

        $this->invoice($booking);

        $this->get('/bookings/'.$booking->request_number.'/invoice')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    // Pro step wording

    public function test_detail_does_not_say_a_pro_is_assigned_before_one_accepts(): void
    {
        $direct = $this->booking(ServiceRequestStatus::Submitted, ['request_type' => 'direct', 'target_provider_id' => $this->provider->id]);
        $broadcast = $this->booking(ServiceRequestStatus::Submitted);

        $this->actingAs($this->customer)->get('/bookings/'.$direct->request_number)
            ->assertOk()
            ->assertSeeInOrder(['Deposit paid', 'Waiting for your pro', 'Requested pro', 'FlowRight Plumbing'])
            ->assertDontSee('Pro assigned')->assertDontSee('Technician assigned');

        $this->get('/bookings/'.$broadcast->request_number)
            ->assertOk()
            ->assertSeeInOrder(['Deposit paid', 'Finding a pro'])
            ->assertDontSee('Pro assigned')->assertDontSee('Requested pro');
    }

    public function test_detail_says_accepted_until_a_technician_is_assigned(): void
    {
        $booking = $this->booking(ServiceRequestStatus::Awarded, ['request_type' => 'direct', 'target_provider_id' => $this->provider->id]);

        $this->actingAs($this->customer)->get('/bookings/'.$booking->request_number)
            ->assertOk()
            ->assertSeeInOrder(['Deposit paid', 'Pro accepted', 'Your pro', 'FlowRight Plumbing'])
            ->assertDontSee('Pro assigned')->assertDontSee('Technician assigned');

        $this->assign($booking);
        $booking->update(['status' => ServiceRequestStatus::Assigned]);

        $this->get('/bookings/'.$booking->request_number)
            ->assertSeeInOrder(['Deposit paid', 'Technician assigned', 'Your pro', 'Aisha Khan'])
            ->assertDontSee('Pro accepted');
    }
}
