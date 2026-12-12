<?php

namespace Tests\Feature;

use App\Enums\JobAssignmentStatus;
use App\Enums\ServiceRequestStatus;
use App\Enums\UserRole;
use App\Models\JobAssignment;
use App\Models\ProviderProfile;
use App\Models\ServiceRequest;
use App\Models\TechnicianProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Provider actions shared by the web panel and the API only reach bookings the provider is involved in.
 */
class ProviderRequestScopingTest extends TestCase
{
    use RefreshDatabase;

    private User $providerA;

    private User $providerB;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->providerA = $this->makeProvider('Provider A');
        $this->providerB = $this->makeProvider('Provider B');
        $this->customer = User::factory()->create(['role' => UserRole::Customer]);
    }

    public function test_api_provider_cannot_assign_technician_to_another_providers_booking(): void
    {
        $serviceRequest = $this->makeRequest($this->providerA);
        $technicianOfB = $this->makeTechnician($this->providerB);

        $this->actingAs($this->providerB, 'sanctum')
            ->postJson("/api/v1/provider/requests/{$serviceRequest->id}/assign-technician", [
                'technician_id' => $technicianOfB->id,
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('job_assignments', ['service_request_id' => $serviceRequest->id]);
    }

    public function test_api_assigning_another_providers_technician_is_a_business_error(): void
    {
        $serviceRequest = $this->makeRequest($this->providerA);
        $technicianOfB = $this->makeTechnician($this->providerB);

        $this->actingAs($this->providerA, 'sanctum')
            ->postJson("/api/v1/provider/requests/{$serviceRequest->id}/assign-technician", [
                'technician_id' => $technicianOfB->id,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->assertDatabaseMissing('job_assignments', ['service_request_id' => $serviceRequest->id]);
    }

    public function test_api_reassigning_replaces_the_providers_assignment(): void
    {
        $serviceRequest = $this->makeRequest($this->providerA);
        $first = $this->makeTechnician($this->providerA);
        $second = $this->makeTechnician($this->providerA);

        foreach ([$first, $second] as $technician) {
            $this->actingAs($this->providerA, 'sanctum')
                ->postJson("/api/v1/provider/requests/{$serviceRequest->id}/assign-technician", [
                    'technician_id' => $technician->id,
                ])
                ->assertOk();
        }

        $this->assertSame(1, JobAssignment::where('service_request_id', $serviceRequest->id)->count());
        $this->assertDatabaseHas('job_assignments', [
            'service_request_id' => $serviceRequest->id,
            'technician_id' => $second->id,
            'status' => JobAssignmentStatus::Assigned->value,
        ]);
        $this->assertSame(ServiceRequestStatus::Assigned, $serviceRequest->fresh()->status);
    }

    public function test_provider_cannot_download_invoice_of_unrelated_booking(): void
    {
        $serviceRequest = $this->makeRequest($this->providerA);

        $this->actingAs($this->providerB)
            ->get("/provider/requests/{$serviceRequest->id}/invoice/download")
            ->assertNotFound();

        $this->actingAs($this->providerB, 'sanctum')
            ->getJson("/api/v1/provider/requests/{$serviceRequest->id}/invoice/download")
            ->assertNotFound();
    }

    public function test_provider_can_download_invoice_of_direct_booking_by_request_id(): void
    {
        $serviceRequest = $this->makeRequest($this->providerA);

        $this->actingAs($this->providerA, 'sanctum')
            ->get("/api/v1/provider/requests/{$serviceRequest->id}/invoice/download")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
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

    private function makeRequest(User $targetProvider): ServiceRequest
    {
        return ServiceRequest::create([
            'request_number' => 'SR-SCOPE-'.fake()->unique()->numberBetween(1000, 9999),
            'customer_id' => $this->customer->id,
            'target_provider_id' => $targetProvider->id,
            'description' => 'Scoping test job',
            'address_line' => '1 Test St',
            'latitude' => 12.9716,
            'longitude' => 77.5946,
            'preferred_date' => today()->toDateString(),
            'request_type' => 'direct',
            'status' => ServiceRequestStatus::Awarded,
        ]);
    }
}
