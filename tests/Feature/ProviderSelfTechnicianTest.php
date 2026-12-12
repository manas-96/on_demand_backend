<?php

namespace Tests\Feature;

use App\Enums\JobAssignmentStatus;
use App\Enums\ServiceRequestStatus;
use App\Enums\UserRole;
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
 * A solo provider switches on "I also do jobs" and works their own jobs with their provider login.
 */
class ProviderSelfTechnicianTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = User::factory()->create(['role' => UserRole::Provider, 'name' => 'Sam Solo']);
        ProviderProfile::create([
            'user_id' => $this->provider->id,
            'company_name' => 'Sam Solo Repairs',
            'is_approved' => true,
        ]);
        $this->customer = User::factory()->create(['role' => UserRole::Customer]);
    }

    public function test_provider_cannot_use_technician_api_until_enabled(): void
    {
        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/technician/jobs')
            ->assertForbidden()
            ->assertJson(['code' => 'cannot_work_jobs']);

        $this->actingAs($this->customer, 'sanctum')->getJson('/api/v1/technician/jobs')
            ->assertForbidden()
            ->assertJson(['code' => 'cannot_work_jobs']);

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/auth/me')
            ->assertJsonPath('data.provider.can_do_jobs', false);
    }

    public function test_enabling_adds_the_provider_to_their_own_fleet(): void
    {
        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/provider/self-technician')
            ->assertOk()
            ->assertJsonPath('data.enabled', false);

        $this->actingAs($this->provider, 'sanctum')->putJson('/api/v1/provider/self-technician', ['enabled' => true])
            ->assertOk()
            ->assertJsonPath('data.enabled', true)
            ->assertJsonPath('data.technician.user_id', $this->provider->id)
            ->assertJsonPath('data.technician.is_self', true);

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/provider/technicians')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_self', true);

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/auth/me')
            ->assertJsonPath('data.provider.can_do_jobs', true);

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/provider/profile')
            ->assertJsonPath('data.does_jobs', true);

        // Enabling twice keeps a single profile.
        $this->actingAs($this->provider, 'sanctum')->putJson('/api/v1/provider/self-technician', ['enabled' => true])->assertOk();
        $this->assertSame(1, TechnicianProfile::where('user_id', $this->provider->id)->count());
    }

    public function test_solo_provider_works_a_job_end_to_end_with_one_login(): void
    {
        $this->enableSelf();
        $booking = $this->makeInvitedBooking();

        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/provider/requests/{$booking->id}/accept")->assertOk();

        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/provider/requests/{$booking->id}/assign-technician", [
            'technician_id' => $this->provider->id,
        ])->assertOk();

        $assignment = JobAssignment::where('service_request_id', $booking->id)->firstOrFail();
        $this->assertSame($this->provider->id, $assignment->provider_id);
        $this->assertSame($this->provider->id, $assignment->technician_id);

        // Duty, location and jobs through the technician API with the provider token.
        $this->actingAs($this->provider, 'sanctum')->postJson('/api/v1/technician/duty-status', ['duty_status' => 'online'])
            ->assertOk()
            ->assertJsonPath('data.duty_status', 'online');

        $this->actingAs($this->provider, 'sanctum')->postJson('/api/v1/technician/location', ['latitude' => 12.95, 'longitude' => 77.58])
            ->assertOk();

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/technician/jobs')
            ->assertOk();

        $this->actingAs($this->provider, 'sanctum')->getJson("/api/v1/technician/jobs/{$assignment->id}")
            ->assertOk();

        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/technician/jobs/{$assignment->id}/accept")->assertOk();
        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/technician/jobs/{$assignment->id}/arrive")->assertOk();

        // A quote the provider writes for their own job needs no separate provider approval.
        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/technician/jobs/{$assignment->id}/quote", [
            'items' => [['description' => 'Labour', 'type' => 'labor', 'quantity' => 1, 'unit_price' => 100]],
            'tax_rate' => 0.05,
        ])->assertCreated()
            ->assertJsonPath('message', 'Quotation uploaded successfully. Sent to the customer for approval.');

        $quote = Quote::where('service_request_id', $booking->id)->firstOrFail();
        $this->assertTrue($quote->is_approved_by_provider);

        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/technician/jobs/{$assignment->id}/complete")->assertOk();

        $this->assertSame(JobAssignmentStatus::Completed, $assignment->fresh()->status);
        $this->assertSame(ServiceRequestStatus::Completed, $booking->fresh()->status);

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/provider/technicians')
            ->assertJsonPath('data.0.duty_status', 'online');
    }

    public function test_disabling_is_refused_while_jobs_are_assigned_and_then_locks_the_technician_api(): void
    {
        $this->enableSelf();
        $booking = $this->makeInvitedBooking();
        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/provider/requests/{$booking->id}/assign-technician", [
            'technician_id' => $this->provider->id,
        ])->assertOk();

        $this->actingAs($this->provider, 'sanctum')->putJson('/api/v1/provider/self-technician', ['enabled' => false])
            ->assertUnprocessable()
            ->assertJson(['success' => false]);

        $booking->update(['status' => ServiceRequestStatus::Cancelled]);

        $this->actingAs($this->provider, 'sanctum')->putJson('/api/v1/provider/self-technician', ['enabled' => false])
            ->assertOk()
            ->assertJsonPath('data.enabled', false);

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/technician/jobs')
            ->assertForbidden();

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/provider/technicians')
            ->assertJsonCount(0, 'data');

        // Switching back on restores the same profile.
        $profileId = TechnicianProfile::withTrashed()->where('user_id', $this->provider->id)->value('id');
        $this->actingAs($this->provider, 'sanctum')->putJson('/api/v1/provider/self-technician', ['enabled' => true])
            ->assertJsonPath('data.technician.id', $profileId);
    }

    public function test_unapproved_provider_cannot_work_jobs_even_with_a_self_profile(): void
    {
        $this->enableSelf();
        $this->provider->providerProfile->update(['is_approved' => false]);

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/technician/jobs')
            ->assertForbidden()
            ->assertJson(['code' => 'cannot_work_jobs']);
    }

    public function test_deactivated_technician_is_refused(): void
    {
        $technician = User::factory()->create(['role' => UserRole::Technician, 'is_active' => false]);

        $this->actingAs($technician, 'sanctum')->getJson('/api/v1/technician/jobs')
            ->assertForbidden()
            ->assertJson(['code' => 'account_deactivated']);
    }

    public function test_web_profile_toggle_and_self_marked_in_lists(): void
    {
        $this->actingAs($this->provider)->put('/provider/profile/self-technician', ['enabled' => 1])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($this->provider->fresh()->hasSelfTechnicianProfile());

        $this->actingAs($this->provider)->get('/provider/technicians')
            ->assertOk()
            ->assertSee('You');

        $this->actingAs($this->provider)->get('/provider/profile')
            ->assertOk()
            ->assertSee('Stop Doing Jobs Myself');

        $this->actingAs($this->provider)->put('/provider/profile/self-technician', ['enabled' => 0])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse($this->provider->fresh()->hasSelfTechnicianProfile());
    }

    private function enableSelf(): void
    {
        $this->actingAs($this->provider, 'sanctum')->putJson('/api/v1/provider/self-technician', ['enabled' => true])->assertOk();
    }

    private function makeInvitedBooking(): ServiceRequest
    {
        $booking = ServiceRequest::create([
            'request_number' => 'SR-SOLO-'.fake()->unique()->numberBetween(1000, 9999),
            'customer_id' => $this->customer->id,
            'description' => 'Fix the boiler',
            'address_line' => '1 Solo St',
            'latitude' => 12.9716,
            'longitude' => 77.5946,
            'preferred_date' => today()->toDateString(),
            'request_type' => 'broadcast',
            'status' => ServiceRequestStatus::Invited,
        ]);

        ProviderJobRequest::create([
            'service_request_id' => $booking->id,
            'provider_id' => $this->provider->id,
            'provider_profile_id' => $this->provider->providerProfile->id,
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        return $booking;
    }
}
