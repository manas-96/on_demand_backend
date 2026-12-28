<?php

namespace Tests\Feature;

use App\Models\CustomerAddress;
use App\Models\ServiceCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Payment\StripeGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BookingForSomeoneElseTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private ServiceCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Mail::fake();
        Notification::fake();
        config(['app.display_timezone' => 'America/Chicago', 'services.payments.driver' => 'fake', 'services.stripe.secret' => null]);
        $this->app->forgetInstance(StripeGateway::class);
        Carbon::setTestNow(Carbon::parse('2026-12-02 10:00', 'America/Chicago'));

        $this->customer = User::factory()->create(['name' => 'Priya Sharma', 'phone' => '+1 555 010 0001']);
        $this->category = ServiceCategory::create(['name' => 'Interior Repairs', 'slug' => 'interior-repairs', 'is_active' => true, 'minimum_booking_charge' => 250]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function createViaApi(array $overrides = []): TestResponse
    {
        return $this->actingAs($this->customer, 'sanctum')->postJson('/api/v1/customer/requests', $overrides + [
            'service_category_id' => $this->category->id,
            'request_type' => 'broadcast',
            'description' => 'Mom\'s kitchen sink is leaking',
            'address_line' => '9 Elm St, Springfield',
            'latitude' => 39.79,
            'longitude' => -89.64,
            'preferred_date' => '2026-12-03',
        ]);
    }

    public function test_booking_for_someone_else_stores_their_contact_and_keeps_the_booker_as_owner(): void
    {
        $this->createViaApi(['is_for_other' => true, 'contact_name' => 'Anita Sharma', 'contact_phone' => '+1 555 010 0099'])
            ->assertCreated()
            ->assertJsonPath('data.customer_id', $this->customer->id)
            ->assertJsonPath('data.is_for_other', true)
            ->assertJsonPath('data.contact_name', 'Anita Sharma')
            ->assertJsonPath('data.contact_phone', '+1 555 010 0099');

        $request = ServiceRequest::sole();
        $this->assertSame($this->customer->id, $request->customer_id);
        $this->assertTrue($request->is_for_other);
    }

    public function test_booking_for_myself_copies_the_bookers_name_and_phone(): void
    {
        $this->createViaApi()
            ->assertCreated()
            ->assertJsonPath('data.is_for_other', false)
            ->assertJsonPath('data.contact_name', 'Priya Sharma')
            ->assertJsonPath('data.contact_phone', '+1 555 010 0001');
    }

    public function test_contact_fields_sent_without_the_flag_are_ignored(): void
    {
        $this->createViaApi(['contact_name' => 'Someone', 'contact_phone' => '+1 555 010 0077'])->assertCreated();

        $this->assertSame('Priya Sharma', ServiceRequest::sole()->contact_name);
    }

    public function test_someone_else_needs_a_name_and_a_valid_phone(): void
    {
        $this->createViaApi(['is_for_other' => true])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['contact_name', 'contact_phone']);

        $this->createViaApi(['is_for_other' => true, 'contact_name' => 'Anita', 'contact_phone' => 'call me'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['contact_phone']);

        $this->assertDatabaseCount('service_requests', 0);
    }

    public function test_web_portal_booking_for_someone_else_shows_them_on_the_booking_page(): void
    {
        $service = ServiceCategory::create(['parent_id' => $this->category->id, 'name' => 'Plumbing', 'slug' => 'plumbing', 'is_active' => true]);
        $address = CustomerAddress::create([
            'user_id' => $this->customer->id, 'label' => 'Other', 'address_line' => '9 Elm St, Springfield',
            'latitude' => 39.79, 'longitude' => -89.64, 'is_default' => true,
        ]);

        $this->actingAs($this->customer)->post('/book/'.$service->slug, [
            'description' => 'Mom\'s kitchen sink is leaking.',
            'priority' => 'normal',
            'address_id' => $address->id,
            'preferred_date' => '2026-12-03',
            'preferred_start_time' => '14:30',
            'request_type' => 'broadcast',
            'timezone' => 'America/Chicago',
            'is_for_other' => '1',
            'contact_name' => 'Anita Sharma',
            'contact_phone' => '+1 555 010 0099',
        ])->assertRedirect();

        $request = ServiceRequest::sole();
        $this->assertTrue($request->is_for_other);
        $this->assertSame('Anita Sharma', $request->contact_name);

        $this->actingAs($this->customer)->get(route('customer.bookings.show', $request->request_number))
            ->assertOk()
            ->assertSee('Booked for Anita Sharma · +1 555 010 0099');
    }

    public function test_web_portal_requires_their_details_when_booking_for_someone_else(): void
    {
        $service = ServiceCategory::create(['parent_id' => $this->category->id, 'name' => 'Plumbing', 'slug' => 'plumbing', 'is_active' => true]);
        $address = CustomerAddress::create([
            'user_id' => $this->customer->id, 'label' => 'Home', 'address_line' => '24 Maple Ave',
            'latitude' => 39.78, 'longitude' => -89.65, 'is_default' => true,
        ]);

        $this->actingAs($this->customer)->post('/book/'.$service->slug, [
            'description' => 'Leak.',
            'priority' => 'normal',
            'address_id' => $address->id,
            'preferred_date' => '2026-12-03',
            'preferred_start_time' => '14:30',
            'request_type' => 'broadcast',
            'is_for_other' => '1',
        ])->assertSessionHasErrors(['contact_name', 'contact_phone']);
    }
}
