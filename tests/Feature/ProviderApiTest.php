<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\ProviderJobRequestStatus;
use App\Enums\ServiceRequestStatus;
use App\Enums\UserRole;
use App\Models\Invoice;
use App\Models\JobAssignment;
use App\Models\ProviderJobRequest;
use App\Models\ProviderProfile;
use App\Models\Quote;
use App\Models\ServiceRequest;
use App\Models\TechnicianProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The mobile provider API (/api/v1/provider) mirrors the provider web panel.
 */
class ProviderApiTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;

    private User $otherProvider;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = $this->makeProvider('Acme Repairs');
        $this->otherProvider = $this->makeProvider('Other Co');
        $this->customer = User::factory()->create(['role' => UserRole::Customer, 'name' => 'Jane Customer']);
    }

    public function test_technician_and_customer_tokens_are_refused(): void
    {
        $technician = $this->makeTechnician($this->provider);

        $this->actingAs($technician, 'sanctum')->getJson('/api/v1/provider/dashboard')
            ->assertForbidden()
            ->assertJson(['code' => 'not_provider']);

        $this->actingAs($this->customer, 'sanctum')->getJson('/api/v1/provider/requests')
            ->assertForbidden();
    }

    public function test_unauthenticated_requests_are_refused(): void
    {
        $this->getJson('/api/v1/provider/dashboard')->assertUnauthorized();
    }

    public function test_unapproved_provider_gets_pending_approval_code(): void
    {
        $this->provider->providerProfile->update(['is_approved' => false]);

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/provider/dashboard')
            ->assertForbidden()
            ->assertJson(['code' => 'provider_pending_approval']);
    }

    public function test_unverified_provider_gets_email_unverified_code(): void
    {
        $this->provider->forceFill(['email_verified_at' => null])->save();

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/provider/dashboard')
            ->assertForbidden()
            ->assertJson(['code' => 'provider_email_unverified']);
    }

    public function test_deactivated_provider_token_is_refused_without_a_session(): void
    {
        $this->provider->update(['is_active' => false]);

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/provider/dashboard')
            ->assertForbidden()
            ->assertJson(['code' => 'account_deactivated']);
    }

    public function test_provider_can_log_in_and_me_reports_provider_status(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'login' => $this->provider->email,
            'password' => 'password',
            'role' => 'provider',
        ])
            ->assertOk()
            ->assertJsonPath('data.user.role', 'provider')
            ->assertJsonPath('data.user.provider.company_name', 'Acme Repairs')
            ->assertJsonPath('data.user.provider.can_use_panel', true);

        $this->actingAs($this->customer, 'sanctum')->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonMissingPath('data.provider');
    }

    public function test_dashboard_returns_summary_and_incoming_requests(): void
    {
        $this->invite($this->makeBooking(), $this->provider);

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/provider/dashboard')
            ->assertOk()
            ->assertJsonStructure(['data' => [
                'summary' => ['total_technicians', 'assigned_jobs', 'completed_jobs', 'total_net_earnings'],
                'job_status_distribution',
                'earnings_trend',
                'incoming_requests' => [['id', 'request_number', 'invitation' => ['id', 'status']]],
                'recent_assignments',
            ]])
            ->assertJsonCount(1, 'data.incoming_requests');
    }

    public function test_requests_list_incoming_and_accepted_tabs_keyed_by_service_request(): void
    {
        $incoming = $this->makeBooking('SR-API-IN');
        $this->invite($incoming, $this->provider);

        $accepted = $this->makeBooking('SR-API-ACC');
        $this->invite($accepted, $this->provider, ProviderJobRequestStatus::Selected);

        $this->invite($this->makeBooking('SR-API-OTHER'), $this->otherProvider);

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/provider/requests')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $incoming->id)
            ->assertJsonPath('data.0.request_number', 'SR-API-IN')
            ->assertJsonPath('data.0.customer.name', 'Jane Customer')
            ->assertJsonPath('meta.total', 1);

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/provider/requests?tab=accepted')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $accepted->id);

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/provider/requests?search=nothing-matches')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_show_by_id_or_request_number_and_scoped_to_provider(): void
    {
        $booking = $this->makeBooking('SR-API-SHOW');
        $this->invite($booking, $this->provider);
        $this->makeTechnician($this->provider);

        $this->actingAs($this->provider, 'sanctum')->getJson("/api/v1/provider/requests/{$booking->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $booking->id)
            ->assertJsonPath('data.can_accept', true)
            ->assertJsonPath('data.is_accepted', false)
            ->assertJsonCount(1, 'data.assignable_technicians')
            ->assertJsonStructure(['data' => ['photos', 'inspections', 'progress_updates', 'payment' => ['deposit_paid', 'is_paid', 'invoice', 'settlement']]]);

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/provider/requests/SR-API-SHOW')
            ->assertOk()
            ->assertJsonPath('data.id', $booking->id);

        $this->actingAs($this->otherProvider, 'sanctum')->getJson("/api/v1/provider/requests/{$booking->id}")
            ->assertNotFound();
    }

    public function test_request_id_is_never_read_as_an_invitation_id(): void
    {
        // The unrelated booking is created first, so its id equals the provider's first invitation id.
        $unrelated = $this->makeBooking('SR-API-UNREL');
        $mine = $this->makeBooking('SR-API-MINE');
        $invitation = $this->invite($mine, $this->provider);

        $this->assertSame($unrelated->id, $invitation->id);

        $this->actingAs($this->provider, 'sanctum')->getJson("/api/v1/provider/requests/{$invitation->id}")
            ->assertNotFound();

        $this->actingAs($this->provider, 'sanctum')->getJson("/api/v1/provider/requests/{$mine->id}")
            ->assertOk()
            ->assertJsonPath('data.request_number', 'SR-API-MINE');
    }

    public function test_accept_awards_the_booking_to_the_provider(): void
    {
        $booking = $this->makeBooking();
        $invitation = $this->invite($booking, $this->provider);

        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/provider/requests/{$booking->id}/accept")
            ->assertOk()
            ->assertJsonPath('data.is_accepted', true)
            ->assertJsonPath('data.can_accept', false);

        $this->assertSame(ProviderJobRequestStatus::Selected, $invitation->fresh()->status);
        $this->assertSame(ServiceRequestStatus::Awarded, $booking->fresh()->status);
    }

    public function test_accept_is_refused_for_cancelled_or_completed_requests(): void
    {
        foreach ([ServiceRequestStatus::Cancelled, ServiceRequestStatus::Completed] as $status) {
            $booking = $this->makeBooking();
            $invitation = $this->invite($booking, $this->provider);
            $booking->update(['status' => $status]);

            $this->actingAs($this->provider, 'sanctum')->getJson("/api/v1/provider/requests/{$booking->id}")
                ->assertJsonPath('data.can_accept', false);

            $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/provider/requests/{$booking->id}/accept")
                ->assertUnprocessable()
                ->assertJson(['success' => false]);

            $this->assertSame(ProviderJobRequestStatus::Sent, $invitation->fresh()->status);
            $this->assertSame($status, $booking->fresh()->status);
        }
    }

    public function test_accept_is_refused_when_another_provider_already_accepted(): void
    {
        $booking = $this->makeBooking();
        $this->invite($booking, $this->otherProvider);
        $mine = $this->invite($booking, $this->provider);

        $this->actingAs($this->otherProvider, 'sanctum')->postJson("/api/v1/provider/requests/{$booking->id}/accept")
            ->assertOk();

        $this->actingAs($this->provider, 'sanctum')->getJson("/api/v1/provider/requests/{$booking->id}")
            ->assertJsonPath('data.can_accept', false);

        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/provider/requests/{$booking->id}/accept")
            ->assertStatus(409)
            ->assertJson(['message' => 'This request has already been accepted by another provider.']);

        $this->assertSame(ProviderJobRequestStatus::Sent, $mine->fresh()->status);
    }

    public function test_accept_is_refused_for_closed_invitation_and_repeat_accept_is_harmless(): void
    {
        $booking = $this->makeBooking();
        $invitation = $this->invite($booking, $this->provider, ProviderJobRequestStatus::Expired);

        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/provider/requests/{$booking->id}/accept")
            ->assertUnprocessable();

        $invitation->update(['status' => ProviderJobRequestStatus::Sent]);

        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/provider/requests/{$booking->id}/accept")->assertOk();
        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/provider/requests/{$booking->id}/accept")->assertOk();

        $this->assertSame(ServiceRequestStatus::Awarded, $booking->fresh()->status);
    }

    public function test_web_accept_of_a_taken_request_flashes_an_error(): void
    {
        $booking = $this->makeBooking();
        $booking->update(['target_provider_id' => $this->otherProvider->id]);
        $mine = $this->invite($booking, $this->provider);

        $this->actingAs($this->provider)->post("/provider/requests/{$mine->id}/accept")
            ->assertRedirect()
            ->assertSessionHas('error', 'This request has already been accepted by another provider.');

        $this->assertSame(ProviderJobRequestStatus::Sent, $mine->fresh()->status);
    }

    public function test_accept_without_invitation_is_refused(): void
    {
        $booking = $this->makeBooking();
        $booking->update(['target_provider_id' => $this->provider->id]);

        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/provider/requests/{$booking->id}/accept")
            ->assertForbidden()
            ->assertJson(['success' => false]);
    }

    public function test_assign_technician_and_read_live_location(): void
    {
        $booking = $this->makeBooking();
        $this->invite($booking, $this->provider, ProviderJobRequestStatus::Selected);
        $technician = $this->makeTechnician($this->provider);

        $this->actingAs($this->provider, 'sanctum')->getJson("/api/v1/provider/requests/{$booking->id}/technician-location")
            ->assertOk()
            ->assertJsonPath('data.assigned', false);

        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/provider/requests/{$booking->id}/assign-technician", [
            'technician_id' => $technician->id,
        ])->assertOk();

        // Not shared yet: no invented position.
        $this->actingAs($this->provider, 'sanctum')->getJson("/api/v1/provider/requests/{$booking->id}/technician-location")
            ->assertOk()
            ->assertJsonPath('data.assigned', true)
            ->assertJsonPath('data.latitude', null)
            ->assertJsonPath('data.longitude', null);

        $technician->technicianProfile->update(['current_latitude' => 12.5, 'current_longitude' => 77.5]);

        $this->actingAs($this->provider, 'sanctum')->getJson("/api/v1/provider/requests/{$booking->id}/technician-location")
            ->assertOk()
            ->assertJsonPath('data.assigned', true)
            ->assertJsonPath('data.technician_id', $technician->id)
            ->assertJsonPath('data.latitude', 12.5);
    }

    public function test_quote_approve_and_update_are_scoped_to_the_owner(): void
    {
        $booking = $this->makeBooking();
        $quote = Quote::create([
            'service_request_id' => $booking->id,
            'provider_id' => $this->provider->id,
            'labor_subtotal' => 100,
            'material_subtotal' => 0,
            'tax' => 5,
            'discount' => 0,
            'total' => 105,
        ]);

        $this->actingAs($this->otherProvider, 'sanctum')->postJson("/api/v1/provider/quotes/{$quote->id}/approve")
            ->assertNotFound();

        $this->actingAs($this->provider, 'sanctum')->putJson("/api/v1/provider/quotes/{$quote->id}", [
            'items' => [['description' => 'Labour', 'type' => 'labor', 'quantity' => 2, 'unit_price' => 60]],
            'tax_rate' => 0.05,
        ])->assertOk()->assertJsonPath('data.labor_subtotal', 120);

        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/provider/quotes/{$quote->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.is_approved_by_provider', true);
    }

    public function test_technicians_list_create_and_toggle(): void
    {
        $this->makeTechnician($this->otherProvider);

        $response = $this->actingAs($this->provider, 'sanctum')->postJson('/api/v1/provider/technicians', [
            'name' => 'Tom Tech',
            'email' => 'tom.tech@example.com',
            'password' => 'secret-pass',
            'qualification' => 'Plumber',
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Tom Tech')
            ->assertJsonPath('data.is_active', true);

        $profileId = $response->json('data.id');

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/provider/technicians')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'tom.tech@example.com');

        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/provider/technicians/{$profileId}/toggle-status")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $otherProfileId = TechnicianProfile::where('provider_id', $this->otherProvider->id)->value('id');
        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/provider/technicians/{$otherProfileId}/toggle-status")
            ->assertNotFound();

        $this->actingAs($this->provider, 'sanctum')->postJson('/api/v1/provider/technicians', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_earnings_statement_syncs_paid_invoices_and_reports_totals(): void
    {
        $booking = $this->makeBooking();
        JobAssignment::create([
            'service_request_id' => $booking->id,
            'provider_id' => $this->provider->id,
            'technician_id' => $this->makeTechnician($this->provider)->id,
            'status' => 'completed',
        ]);
        Invoice::create([
            'invoice_number' => 'INV-API-1',
            'service_request_id' => $booking->id,
            'customer_id' => $this->customer->id,
            'provider_id' => $this->provider->id,
            'subtotal' => 200,
            'tax' => 10,
            'discount' => 0,
            'tip_amount' => 0,
            'total' => 210,
            'status' => InvoiceStatus::Paid,
        ]);

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/provider/earnings?preset=all')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.invoice_number', 'INV-API-1')
            ->assertJsonPath('summary.total_paid_jobs', 1)
            ->assertJsonPath('summary.total_gross', 210);

        $this->actingAs($this->otherProvider, 'sanctum')->getJson('/api/v1/provider/earnings')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/provider/earnings?preset=yesterday')
            ->assertUnprocessable();
    }

    public function test_profile_show_update_and_password(): void
    {
        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/provider/profile')
            ->assertOk()
            ->assertJsonPath('data.company.company_name', 'Acme Repairs')
            ->assertJsonPath('data.company.is_approved', true);

        $this->actingAs($this->provider, 'sanctum')->putJson('/api/v1/provider/profile', [
            'name' => 'Ann Owner',
            'email' => $this->provider->email,
            'company_name' => 'Acme Repairs Ltd',
            'address' => '1 Main St',
            'service_radius_km' => 25,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Ann Owner')
            ->assertJsonPath('data.company.company_name', 'Acme Repairs Ltd');

        $this->actingAs($this->provider, 'sanctum')->putJson('/api/v1/provider/profile/password', [
            'current_password' => 'wrong-password',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertUnprocessable()->assertJsonValidationErrors(['current_password']);

        $this->actingAs($this->provider, 'sanctum')->putJson('/api/v1/provider/profile/password', [
            'current_password' => 'password',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertOk();
    }

    public function test_support_bookings_lists_only_the_providers_bookings(): void
    {
        $mine = $this->makeBooking('SR-API-SUP');
        $mine->update(['target_provider_id' => $this->provider->id]);
        $this->makeBooking('SR-API-NOTMINE');

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/provider/support/bookings')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.request_number', 'SR-API-SUP');
    }

    private function makeProvider(string $company): User
    {
        $provider = User::factory()->create(['role' => UserRole::Provider]);

        ProviderProfile::create([
            'user_id' => $provider->id,
            'company_name' => $company,
            'is_approved' => true,
        ]);

        return $provider;
    }

    private function makeTechnician(User $provider): User
    {
        $technician = User::factory()->create(['role' => UserRole::Technician]);

        TechnicianProfile::create([
            'user_id' => $technician->id,
            'provider_id' => $provider->id,
            'provider_profile_id' => $provider->providerProfile->id,
            'is_active' => true,
            'is_approved' => true,
        ]);

        return $technician;
    }

    private function makeBooking(?string $requestNumber = null): ServiceRequest
    {
        return ServiceRequest::create([
            'request_number' => $requestNumber ?? 'SR-API-'.fake()->unique()->numberBetween(1000, 9999),
            'customer_id' => $this->customer->id,
            'description' => 'Leaking tap',
            'address_line' => '1 Test St',
            'latitude' => 12.9716,
            'longitude' => 77.5946,
            'preferred_date' => today()->toDateString(),
            'request_type' => 'broadcast',
            'status' => ServiceRequestStatus::Invited,
        ]);
    }

    private function invite(ServiceRequest $booking, User $provider, ProviderJobRequestStatus $status = ProviderJobRequestStatus::Sent): ProviderJobRequest
    {
        return ProviderJobRequest::create([
            'service_request_id' => $booking->id,
            'provider_id' => $provider->id,
            'provider_profile_id' => $provider->providerProfile->id,
            'status' => $status,
            'sent_at' => now(),
        ]);
    }
}
