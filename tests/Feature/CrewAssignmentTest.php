<?php

namespace Tests\Feature;

use App\Enums\JobAssignmentStatus;
use App\Enums\ProviderJobRequestStatus;
use App\Enums\ServiceRequestStatus;
use App\Enums\UserRole;
use App\Models\JobAssignment;
use App\Models\ProviderJobRequest;
use App\Models\ProviderProfile;
use App\Models\ServiceRequest;
use App\Models\TechnicianProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * A booking has one primary technician (leads the job) and optional helpers from the same provider.
 */
class CrewAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;

    private User $customer;

    private ServiceRequest $booking;

    private ProviderJobRequest $invitation;

    private User $lead;

    private User $helper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = User::factory()->create(['role' => UserRole::Provider]);
        ProviderProfile::create(['user_id' => $this->provider->id, 'company_name' => 'Acme Repairs', 'is_approved' => true]);
        $this->customer = User::factory()->create(['role' => UserRole::Customer]);
        $this->lead = $this->makeTechnician('Lead Tech');
        $this->helper = $this->makeTechnician('Helper Tech');

        $this->booking = ServiceRequest::create([
            'request_number' => 'SR-CREW-0001',
            'customer_id' => $this->customer->id,
            'description' => 'Move a water heater',
            'address_line' => '1 Test St',
            'latitude' => 12.9716,
            'longitude' => 77.5946,
            'preferred_date' => today()->toDateString(),
            'request_type' => 'broadcast',
            'status' => ServiceRequestStatus::Invited,
        ]);
        $this->invitation = ProviderJobRequest::create([
            'service_request_id' => $this->booking->id,
            'provider_id' => $this->provider->id,
            'provider_profile_id' => $this->provider->providerProfile->id,
            'status' => ProviderJobRequestStatus::Selected,
            'sent_at' => now(),
        ]);
    }

    private function makeTechnician(string $name): User
    {
        $technician = User::factory()->create(['role' => UserRole::Technician, 'name' => $name]);
        TechnicianProfile::create([
            'user_id' => $technician->id,
            'provider_id' => $this->provider->id,
            'provider_profile_id' => $this->provider->providerProfile->id,
            'is_active' => true,
            'is_approved' => true,
        ]);

        return $technician;
    }

    private function assignCrew(): void
    {
        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/provider/requests/{$this->booking->id}/assign-technician", ['technician_id' => $this->lead->id])->assertOk();
        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/provider/requests/{$this->booking->id}/crew", ['technician_id' => $this->helper->id])->assertOk();
    }

    private function helperAssignment(): JobAssignment
    {
        return JobAssignment::where('technician_id', $this->helper->id)->sole();
    }

    public function test_provider_adds_a_helper_after_the_primary(): void
    {
        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/provider/requests/{$this->booking->id}/crew", ['technician_id' => $this->helper->id])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Assign a primary technician first.');

        $this->assignCrew();

        $this->actingAs($this->provider, 'sanctum')->getJson("/api/v1/provider/requests/{$this->booking->id}")
            ->assertOk()
            ->assertJsonPath('data.assignment.technician.name', 'Lead Tech')
            ->assertJsonPath('data.crew.0.name', 'Helper Tech')
            ->assertJsonPath('data.can_manage_crew', true);

        $this->assertFalse($this->helperAssignment()->is_primary);
        $this->assertSame($this->lead->id, $this->booking->fresh()->jobAssignment->technician_id);
    }

    public function test_the_same_technician_cannot_be_added_twice_or_as_helper_and_primary(): void
    {
        $this->assignCrew();

        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/provider/requests/{$this->booking->id}/crew", ['technician_id' => $this->helper->id])
            ->assertUnprocessable()->assertJsonPath('message', 'This technician is already on the crew.');
        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/provider/requests/{$this->booking->id}/crew", ['technician_id' => $this->lead->id])
            ->assertUnprocessable()->assertJsonPath('message', 'This technician is already the primary technician on this job.');
    }

    public function test_promoting_a_helper_to_primary_takes_them_off_the_helper_list(): void
    {
        $this->assignCrew();

        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/provider/requests/{$this->booking->id}/assign-technician", ['technician_id' => $this->helper->id])->assertOk();

        $this->assertSame(1, JobAssignment::count());
        $this->assertTrue(JobAssignment::sole()->is_primary);
        $this->assertSame($this->helper->id, JobAssignment::sole()->technician_id);
    }

    public function test_removed_helpers_lose_the_job(): void
    {
        $this->assignCrew();

        $this->actingAs($this->provider, 'sanctum')->deleteJson("/api/v1/provider/requests/{$this->booking->id}/crew/{$this->helper->id}")
            ->assertOk()
            ->assertJsonCount(0, 'data.crew');

        $this->actingAs($this->helper, 'sanctum')->getJson('/api/v1/technician/jobs/SR-CREW-0001')->assertNotFound();
    }

    public function test_helpers_see_the_crew_but_only_the_primary_leads(): void
    {
        $this->assignCrew();
        $assignment = $this->helperAssignment();

        $this->actingAs($this->helper, 'sanctum')->getJson("/api/v1/technician/jobs/{$assignment->id}")
            ->assertOk()
            ->assertJsonPath('data.is_primary', false)
            ->assertJsonPath('data.crew.0.name', 'Lead Tech')
            ->assertJsonPath('data.crew.0.is_primary', true)
            ->assertJsonPath('data.crew.1.is_me', true);

        $this->actingAs($this->helper, 'sanctum')->getJson('/api/v1/technician/jobs')
            ->assertOk()
            ->assertJsonPath('data.data.0.is_primary', false)
            ->assertJsonPath('data.data.0.crew.0.name', 'Lead Tech');

        $this->actingAs($this->helper, 'sanctum')->postJson("/api/v1/technician/jobs/{$assignment->id}/accept")->assertOk();
        $this->actingAs($this->helper, 'sanctum')->postJson("/api/v1/technician/jobs/{$assignment->id}/arrive")->assertOk();
        $this->actingAs($this->helper, 'sanctum')->postJson("/api/v1/technician/jobs/{$assignment->id}/progress", ['progress_percentage' => 40, 'description' => 'Old heater out'])->assertOk();

        $this->actingAs($this->helper, 'sanctum')->postJson("/api/v1/technician/jobs/{$assignment->id}/complete")
            ->assertForbidden()
            ->assertJsonPath('code', 'crew_helper');
        $this->actingAs($this->helper, 'sanctum')->postJson("/api/v1/technician/jobs/{$assignment->id}/inspection", [
            'technical_notes' => 'x', 'estimated_labor_hours' => 1, 'estimated_material_cost' => 0,
        ])->assertForbidden();

        $this->assertNotSame(ServiceRequestStatus::Completed, $this->booking->fresh()->status);
    }

    public function test_the_crew_finishes_with_the_primary(): void
    {
        $this->assignCrew();
        $lead = JobAssignment::where('technician_id', $this->lead->id)->sole();

        $this->actingAs($this->lead, 'sanctum')->postJson("/api/v1/technician/jobs/{$lead->id}/complete")->assertOk();

        $this->assertSame(JobAssignmentStatus::Completed, $this->helperAssignment()->status);
        $this->assertSame(ServiceRequestStatus::Completed, $this->booking->fresh()->status);

        $this->actingAs($this->provider, 'sanctum')->postJson("/api/v1/provider/requests/{$this->booking->id}/crew", ['technician_id' => $this->makeTechnician('Late Tech')->id])
            ->assertUnprocessable()->assertJsonPath('message', 'The crew cannot change on a closed job.');
    }

    public function test_cancelling_takes_the_whole_crew_off(): void
    {
        $this->assignCrew();

        $this->actingAs($this->customer, 'sanctum')->postJson("/api/v1/customer/requests/{$this->booking->id}/cancel", ['reason' => 'Plans changed'])
            ->assertOk();

        $this->assertSame(0, JobAssignment::where('status', '!=', JobAssignmentStatus::Declined->value)->count());
    }

    public function test_customer_sees_the_primary_and_the_crew(): void
    {
        $this->assignCrew();

        $this->actingAs($this->customer, 'sanctum')->getJson("/api/v1/customer/requests/{$this->booking->id}")
            ->assertOk()
            ->assertJsonPath('data.technician_name', 'Lead Tech')
            ->assertJsonPath('data.crew.0.name', 'Helper Tech');
    }

    public function test_provider_web_panel_manages_the_crew(): void
    {
        $this->actingAs($this->provider)->get(route('provider.requests.show', $this->invitation->id))
            ->assertOk()
            ->assertSee('Assign Crew');

        $this->actingAs($this->provider)->put(route('provider.requests.crew.update', $this->invitation->id), ['helper_ids' => [$this->helper->id]])
            ->assertSessionHasErrors('primary_id');

        // The form also ticks the primary's own checkbox.
        $this->actingAs($this->provider)->put(route('provider.requests.crew.update', $this->invitation->id), [
            'primary_id' => $this->lead->id,
            'helper_ids' => [$this->lead->id, $this->helper->id],
        ])->assertSessionHas('success', 'Crew saved.');

        $this->actingAs($this->provider)->get(route('provider.requests.show', $this->invitation->id))
            ->assertOk()
            ->assertSee('Crew helpers')
            ->assertSee('Helper Tech')
            ->assertSee('Save Crew');

        $this->actingAs($this->provider)->delete(route('provider.requests.crew.destroy', [$this->invitation->id, $this->helper->id]))
            ->assertSessionHas('success', 'Helper removed from the crew.');
        $this->assertSame(JobAssignmentStatus::Declined, $this->helperAssignment()->status);
    }

    /**
     * @param  list<User>  $helpers
     */
    private function setCrew(User $primary, array $helpers): TestResponse
    {
        return $this->actingAs($this->provider, 'sanctum')->putJson("/api/v1/provider/requests/{$this->booking->id}/crew", [
            'primary_id' => $primary->id,
            'helper_ids' => array_map(fn (User $helper) => $helper->id, $helpers),
        ]);
    }

    public function test_the_whole_team_is_assigned_at_once(): void
    {
        $third = $this->makeTechnician('Third Tech');

        $this->setCrew($this->lead, [$this->helper, $third])
            ->assertOk()
            ->assertJsonPath('message', 'Crew saved.')
            ->assertJsonPath('data.assignment.technician.name', 'Lead Tech')
            ->assertJsonPath('data.crew.*.name', ['Helper Tech', 'Third Tech']);

        $this->assertSame(3, JobAssignment::count());
        $this->assertSame(1, JobAssignment::primary()->count());
        $this->assertDatabaseHas('notifications', ['user_id' => $this->lead->id, 'title' => 'New Job Assignment']);
        $this->assertDatabaseHas('notifications', ['user_id' => $third->id, 'title' => 'Added to a crew']);
        $this->assertSame(ServiceRequestStatus::Assigned, $this->booking->fresh()->status);
    }

    public function test_saving_the_crew_again_keeps_check_ins_and_removes_unticked_helpers(): void
    {
        $third = $this->makeTechnician('Third Tech');
        $this->setCrew($this->lead, [$this->helper])->assertOk();
        JobAssignment::query()->update(['status' => JobAssignmentStatus::Arrived, 'arrived_at' => now()]);

        $this->setCrew($this->lead, [$third])->assertOk()->assertJsonPath('data.crew.*.name', ['Third Tech']);

        $this->assertSame(JobAssignmentStatus::Arrived, JobAssignment::primary()->sole()->status);
        $this->assertSame(JobAssignmentStatus::Declined, $this->helperAssignment()->status);
    }

    public function test_swapping_the_primary_keeps_the_old_one_as_a_helper(): void
    {
        $this->setCrew($this->lead, [$this->helper])->assertOk();
        JobAssignment::primary()->update(['status' => JobAssignmentStatus::Arrived, 'arrived_at' => now()]);

        $this->setCrew($this->helper, [$this->lead])
            ->assertOk()
            ->assertJsonPath('data.assignment.technician.name', 'Helper Tech')
            ->assertJsonPath('data.crew.*.name', ['Lead Tech']);

        $this->assertSame(2, JobAssignment::count());
        $oldLead = JobAssignment::where('technician_id', $this->lead->id)->sole();
        $this->assertFalse($oldLead->is_primary);
        $this->assertSame(JobAssignmentStatus::Arrived, $oldLead->status);
        $this->assertNotNull($oldLead->arrived_at);
    }

    public function test_the_crew_only_takes_the_companys_own_active_technicians(): void
    {
        $outsider = User::factory()->create(['role' => UserRole::Technician]);

        $this->setCrew($outsider, [$this->helper])->assertUnprocessable();
        $this->setCrew($this->lead, [$outsider])->assertUnprocessable();
        $this->assertSame(0, JobAssignment::count());

        // A primary deactivated after being assigned can stay, and so does a deactivated helper.
        $this->setCrew($this->lead, [$this->helper])->assertOk();
        TechnicianProfile::whereIn('user_id', [$this->lead->id, $this->helper->id])->update(['is_active' => false]);
        $third = $this->makeTechnician('Third Tech');

        $this->setCrew($this->lead, [$third])->assertOk()->assertJsonPath('data.crew.*.name', ['Helper Tech', 'Third Tech']);
    }

    public function test_the_crew_cannot_be_set_before_the_booking_date_or_on_a_closed_job(): void
    {
        $this->booking->update(['preferred_date' => today()->addDays(5)->toDateString()]);
        $this->setCrew($this->lead, [$this->helper])->assertUnprocessable()->assertJsonStructure(['unlock_date']);

        $this->booking->update(['preferred_date' => today()->toDateString(), 'status' => ServiceRequestStatus::Cancelled]);
        $this->setCrew($this->lead, [])->assertUnprocessable()->assertJsonPath('message', 'The crew cannot change on a closed job.');

        $this->assertSame(0, JobAssignment::count());
    }
}
