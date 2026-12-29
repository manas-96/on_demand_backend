<?php

namespace Tests\Feature;

use App\Enums\ServiceRequestStatus;
use App\Enums\UserRole;
use App\Models\CustomerAddress;
use App\Models\ProviderProfile;
use App\Models\Review;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Payment\StripeGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Fakes\FakeStripeGateway;
use Tests\TestCase;

class CustomerBookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private ServiceCategory $category;

    private ServiceCategory $service;

    private CustomerAddress $address;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Mail::fake();
        Notification::fake();
        config(['app.display_timezone' => 'America/Chicago', 'services.payments.driver' => 'fake', 'services.stripe.secret' => null]);
        $this->app->forgetInstance(StripeGateway::class);
        // Mid-morning Chicago time, so later times today are still open.
        Carbon::setTestNow(Carbon::parse('2026-12-02 10:00', 'America/Chicago'));

        $this->customer = User::factory()->create(['name' => 'Priya Sharma']);
        $this->category = ServiceCategory::create(['name' => 'Interior Repairs', 'slug' => 'interior-repairs', 'is_active' => true, 'minimum_booking_charge' => 250]);
        $this->service = ServiceCategory::create(['parent_id' => $this->category->id, 'name' => 'Plumbing', 'slug' => 'plumbing', 'is_active' => true, 'tags' => ['leak']]);
        $this->address = CustomerAddress::create([
            'user_id' => $this->customer->id, 'label' => 'Home', 'house_no' => 'Apt 3B', 'address_line' => '24 Maple Ave, Springfield',
            'landmark' => 'Opposite the park', 'latitude' => 39.78, 'longitude' => -89.65, 'is_default' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array<string, mixed>
     */
    private function bookingInput(array $overrides = []): array
    {
        return $overrides + [
            'description' => 'Kitchen sink leaking under the cabinet.',
            'priority' => 'high',
            'address_id' => $this->address->id,
            'preferred_date' => '2026-12-03',
            'preferred_start_time' => '14:30',
            'request_type' => 'broadcast',
            'timezone' => 'America/Chicago',
        ];
    }

    private function book(array $overrides = []): ServiceRequest
    {
        $this->actingAs($this->customer)->post('/book/plumbing', $this->bookingInput($overrides))->assertRedirect();

        return ServiceRequest::latest('id')->firstOrFail();
    }

    // Form

    public function test_booking_form_shows_the_service_deposit_and_the_customers_addresses(): void
    {
        CustomerAddress::create([
            'user_id' => User::factory()->create()->id, 'label' => 'Work', 'address_line' => 'Someone else’s office',
            'latitude' => 1, 'longitude' => 1, 'is_default' => true,
        ]);

        $this->actingAs($this->customer)->get('/book/plumbing')
            ->assertOk()
            ->assertSee('Plumbing')
            ->assertSee('Interior Repairs')
            ->assertSee('$250')
            ->assertSee('Apt 3B, 24 Maple Ave, Springfield')
            ->assertSee('Near Opposite the park')
            ->assertDontSee('Someone else’s office')
            ->assertSee('name="preferred_date"', false)
            ->assertSee('name="preferred_start_time"', false)
            ->assertSee('Continue to payment');
    }

    public function test_only_signed_in_customers_can_open_the_form(): void
    {
        $this->get('/book/plumbing')
            ->assertRedirect('/login?intent=booking')
            ->assertSessionHas('url.intended', route('customer.booking.create', 'plumbing'));

        $this->actingAs(User::factory()->create(['role' => UserRole::Provider]))
            ->get('/book/plumbing')->assertRedirect('/login?intent=booking');

        $this->customer->update(['is_active' => false]);
        $this->actingAs($this->customer)->get('/book/plumbing')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_unknown_or_inactive_services_are_not_found(): void
    {
        $this->service->update(['is_active' => false]);

        $this->actingAs($this->customer)->get('/book/plumbing')->assertNotFound();
        $this->get('/book/nope')->assertNotFound();
        // A category is not a bookable service.
        $this->get('/book/interior-repairs')->assertNotFound();
    }

    // Creating the request

    public function test_submitting_creates_a_request_awaiting_its_deposit(): void
    {
        Storage::fake('public');

        $this->actingAs($this->customer)
            ->post('/book/plumbing', $this->bookingInput(['photos' => [UploadedFile::fake()->image('leak.jpg')]]))
            ->assertRedirect();

        $request = ServiceRequest::sole();

        $this->assertSame($this->customer->id, $request->customer_id);
        $this->assertSame($this->category->id, $request->service_category_id);
        $this->assertSame($this->service->id, $request->sub_category_id);
        $this->assertSame('broadcast', $request->request_type->value);
        $this->assertSame(ServiceRequestStatus::PendingPayment, $request->status);
        $this->assertSame('Apt 3B, 24 Maple Ave, Springfield', $request->address_line);
        $this->assertEqualsWithDelta(39.78, (float) $request->latitude, 0.0001);
        $this->assertSame('2026-12-03', $request->preferred_date->toDateString());
        $this->assertStringStartsWith('14:30', $request->preferred_start_time);
        $this->assertNull($request->preferred_end_time);
        $this->assertSame('high', $request->priority);
        $this->assertSame('America/Chicago', $request->timezone);
        $this->assertEquals(250, $request->deposit_amount);
        $this->assertCount(1, $request->photos);
    }

    public function test_submitting_redirects_to_the_deposit_checkout(): void
    {
        $response = $this->actingAs($this->customer)->post('/book/plumbing', $this->bookingInput());

        $response->assertRedirect(route('customer.booking.checkout', ServiceRequest::sole()->request_number));
    }

    public function test_browser_timezone_aliases_are_accepted(): void
    {
        // Chrome in India reports the legacy name "Asia/Calcutta".
        $request = $this->book(['timezone' => 'Asia/Calcutta', 'preferred_date' => '2026-12-03']);

        $this->assertSame('Asia/Calcutta', $request->timezone);
    }

    public function test_an_unknown_browser_timezone_falls_back_instead_of_failing(): void
    {
        $request = $this->book(['timezone' => 'Not/AZone']);

        $this->assertSame('America/Chicago', $request->timezone);
    }

    public function test_every_error_is_listed_at_the_top_of_the_form(): void
    {
        $this->actingAs($this->customer)->from('/book/plumbing')
            ->followingRedirects()
            ->post('/book/plumbing', $this->bookingInput(['description' => '']))
            ->assertSee('Please fix the following.')
            ->assertSee('Tell the pro what needs doing.');
    }

    public function test_another_customers_address_cannot_be_used(): void
    {
        $otherAddress = CustomerAddress::create([
            'user_id' => User::factory()->create()->id, 'label' => 'Home', 'address_line' => 'Elsewhere', 'latitude' => 1, 'longitude' => 1,
        ]);

        $this->actingAs($this->customer)->post('/book/plumbing', $this->bookingInput(['address_id' => $otherAddress->id]))
            ->assertSessionHasErrors(['address_id' => 'Choose one of your saved addresses.']);

        $this->assertDatabaseCount('service_requests', 0);
    }

    public function test_past_dates_and_times_are_rejected(): void
    {
        $this->actingAs($this->customer)->post('/book/plumbing', $this->bookingInput(['preferred_date' => '2026-12-01']))
            ->assertSessionHasErrors('preferred_date');

        // It is 10 AM in Chicago.
        $this->post('/book/plumbing', $this->bookingInput(['preferred_date' => '2026-12-02', 'preferred_start_time' => '09:59']))
            ->assertSessionHasErrors(['preferred_start_time' => 'That time has already passed today. Choose a later time or another day.']);
        $this->post('/book/plumbing', $this->bookingInput(['preferred_start_time' => 'morning']))
            ->assertSessionHasErrors('preferred_start_time');
        $this->assertDatabaseCount('service_requests', 0);

        $this->post('/book/plumbing', $this->bookingInput(['preferred_date' => '2026-12-02', 'preferred_start_time' => '10:15']))
            ->assertSessionHasNoErrors();
    }

    public function test_bookings_can_be_made_up_to_sixty_days_ahead_like_the_app(): void
    {
        $this->actingAs($this->customer)->post('/book/plumbing', $this->bookingInput(['preferred_date' => '2027-01-31']))
            ->assertSessionHasNoErrors();

        $this->post('/book/plumbing', $this->bookingInput(['preferred_date' => '2027-02-01']))
            ->assertSessionHasErrors(['preferred_date' => 'You can book up to 60 days ahead.']);
    }

    public function test_at_most_five_photos(): void
    {
        Storage::fake('public');
        $photos = collect(range(1, 6))->map(fn (int $i) => UploadedFile::fake()->image("p{$i}.jpg"))->all();

        $this->actingAs($this->customer)->post('/book/plumbing', $this->bookingInput(['photos' => $photos]))
            ->assertSessionHasErrors(['photos' => 'You can add up to 5 photos.']);
    }

    /**
     * A provider company offering this test's service category, based at the given point.
     */
    private function provider(string $company, float $latitude = 39.79, float $longitude = -89.64, array $profile = [], array $user = []): User
    {
        $owner = User::factory()->create($user + ['role' => UserRole::Provider]);
        $providerProfile = ProviderProfile::create($profile + [
            'user_id' => $owner->id, 'company_name' => $company, 'latitude' => $latitude, 'longitude' => $longitude,
            'service_radius_km' => 25, 'is_approved' => true, 'is_accepting_jobs' => true,
        ]);
        $offered = Service::firstOrCreate(['slug' => 'plumbing-visit'], ['service_category_id' => $this->service->id, 'name' => 'Plumbing visit', 'is_active' => true]);
        $providerProfile->services()->attach($offered->id);

        return $owner;
    }

    // Nearby pros and direct booking

    public function test_nearby_pros_are_the_ones_covering_the_address_nearest_first(): void
    {
        $far = $this->provider('Far Fixers', 39.95, -89.65);           // ~19 km away
        $near = $this->provider('Near Plumbing', 39.785, -89.65);      // ~0.6 km away
        $this->provider('Out Of Range', 41.0, -89.65);                 // ~135 km away
        $this->provider('Not Approved', 39.78, -89.65, ['is_approved' => false]);
        $this->provider('On Break', 39.78, -89.65, ['is_accepting_jobs' => false]);
        $this->provider('My Own Company', 39.78, -89.65, user: ['email' => $this->customer->email]);
        $otherTrade = User::factory()->create(['role' => UserRole::Provider]);
        ProviderProfile::create(['user_id' => $otherTrade->id, 'company_name' => 'Only Painting', 'latitude' => 39.78, 'longitude' => -89.65, 'service_radius_km' => 25, 'is_approved' => true, 'is_accepting_jobs' => true]);
        Review::create(['service_request_id' => $this->book()->id, 'customer_id' => $this->customer->id, 'provider_id' => $near->id, 'rating' => 5]);

        $this->actingAs($this->customer)->getJson('/book/plumbing/providers?address_id='.$this->address->id)
            ->assertOk()
            ->assertJsonCount(2, 'providers')
            ->assertJsonPath('providers.0.id', $near->id)
            ->assertJsonPath('providers.0.name', 'Near Plumbing')
            ->assertJsonPath('providers.0.distance', 'Under 1 km away')
            ->assertJsonPath('providers.0.rating', '5.0')
            ->assertJsonPath('providers.0.reviews', 1)
            ->assertJsonPath('providers.1.id', $far->id)
            ->assertJsonPath('providers.1.rating', null);
    }

    public function test_nearby_pros_only_for_the_customers_own_addresses(): void
    {
        $theirs = CustomerAddress::create(['user_id' => User::factory()->create()->id, 'label' => 'Home', 'address_line' => 'Elsewhere', 'latitude' => 39.78, 'longitude' => -89.65]);

        $this->actingAs($this->customer)->getJson('/book/plumbing/providers?address_id='.$theirs->id)->assertNotFound();
        $this->post('/account/logout');
        $this->getJson('/book/plumbing/providers?address_id='.$this->address->id)->assertRedirect('/login');
    }

    public function test_booking_a_chosen_pro_sends_a_direct_request(): void
    {
        $pro = $this->provider('Near Plumbing', 39.785, -89.65);

        $request = $this->book(['request_type' => 'direct', 'target_provider_id' => $pro->id]);

        $this->assertSame('direct', $request->request_type->value);
        $this->assertSame($pro->id, $request->target_provider_id);

        $this->get(route('customer.booking.checkout', $request->request_number))->assertSee('Near Plumbing');

        $page = $this->get(route('customer.booking.checkout', $request->request_number));
        preg_match('/name="payment_intent_id" value="([^"]+)"/', $page->getContent(), $match);
        $this->post(route('customer.booking.deposit', $request->request_number), ['payment_intent_id' => $match[1]]);

        $this->get(route('customer.booking.confirmed', $request->request_number))->assertSee('Request sent to Near Plumbing.');
    }

    public function test_broadcast_ignores_a_leftover_pro_choice(): void
    {
        $pro = $this->provider('Near Plumbing', 39.785, -89.65);

        $request = $this->book(['request_type' => 'broadcast', 'target_provider_id' => $pro->id]);

        $this->assertSame('broadcast', $request->request_type->value);
        $this->assertNull($request->target_provider_id);
    }

    public function test_a_direct_request_needs_a_pro_who_covers_the_address(): void
    {
        $outOfRange = $this->provider('Out Of Range', 41.0, -89.65);
        $ownCompany = $this->provider('My Own Company', 39.78, -89.65, user: ['email' => $this->customer->email]);

        $this->actingAs($this->customer)->post('/book/plumbing', $this->bookingInput(['request_type' => 'direct']))
            ->assertSessionHasErrors(['target_provider_id' => 'Choose a pro, or send your request to all nearby pros.']);

        foreach ([$outOfRange, $ownCompany] as $pro) {
            $this->post('/book/plumbing', $this->bookingInput(['request_type' => 'direct', 'target_provider_id' => $pro->id]))
                ->assertSessionHasErrors(['target_provider_id' => 'That pro can’t take this job at this address. Choose another pro or send it to all nearby pros.']);
        }

        $this->assertDatabaseCount('service_requests', 0);
    }

    // Deposit

    public function test_fake_gateway_checkout_confirms_the_deposit(): void
    {
        $request = $this->book();

        $page = $this->get(route('customer.booking.checkout', $request->request_number))
            ->assertOk()
            ->assertSee('Pay your booking deposit')
            ->assertSee('Pay $250 deposit (test)')
            ->assertSee('Thu, Dec 3 · 2:30 PM')
            ->assertSee('Urgent');

        preg_match('/name="payment_intent_id" value="([^"]+)"/', $page->getContent(), $match);

        $this->post(route('customer.booking.deposit', $request->request_number), ['payment_intent_id' => $match[1]])
            ->assertRedirect(route('customer.booking.confirmed', $request->request_number));

        $request->refresh();
        $this->assertNotNull($request->deposit_paid_at);
        $this->assertNotSame(ServiceRequestStatus::PendingPayment, $request->status);

        $this->get(route('customer.booking.confirmed', $request->request_number))
            ->assertOk()
            ->assertSee('Request sent.')
            ->assertSee('Booking #'.$request->request_number)
            ->assertSee('$250 deposit is confirmed');

        // Once paid, the checkout sends the customer on to the confirmation.
        $this->get(route('customer.booking.checkout', $request->request_number))
            ->assertRedirect(route('customer.booking.confirmed', $request->request_number));
    }

    public function test_stripe_checkout_mounts_the_payment_element_and_confirms_on_return(): void
    {
        $stripe = new FakeStripeGateway;
        $this->app->instance(StripeGateway::class, $stripe);
        $request = $this->book();

        $this->get(route('customer.booking.checkout', $request->request_number))
            ->assertOk()
            ->assertSee('https://js.stripe.com/v3/', false)
            ->assertSee('pk_test_fake')
            ->assertSee('stripeCheckout', false)
            ->assertDontSee('(test)');

        $paymentIntentId = $request->payments()->latest('id')->value('transaction_id');

        // Not paid yet: the customer comes back to the checkout with the reason.
        $this->get(route('customer.booking.deposit.return', [$request->request_number, 'payment_intent' => $paymentIntentId]))
            ->assertRedirect(route('customer.booking.checkout', $request->request_number))
            ->assertSessionHasErrors('payment');

        $stripe->succeed($paymentIntentId);

        $this->get(route('customer.booking.deposit.return', [$request->request_number, 'payment_intent' => $paymentIntentId]))
            ->assertRedirect(route('customer.booking.confirmed', $request->request_number));
        $this->assertNotNull($request->fresh()->deposit_paid_at);
    }

    public function test_confirmation_needs_a_paid_deposit(): void
    {
        $request = $this->book();

        $this->get(route('customer.booking.confirmed', $request->request_number))
            ->assertRedirect(route('customer.booking.checkout', $request->request_number));
    }

    public function test_customers_cannot_open_each_others_bookings(): void
    {
        $request = $this->book();

        $this->actingAs(User::factory()->create())
            ->get(route('customer.booking.checkout', $request->request_number))
            ->assertNotFound();
    }
}
