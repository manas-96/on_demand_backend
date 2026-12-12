<?php

namespace Tests\Feature;

use App\Enums\JobAssignmentStatus;
use App\Enums\ServiceRequestStatus;
use App\Enums\UserRole;
use App\Models\JobAssignment;
use App\Models\ProviderProfile;
use App\Models\Review;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The app's provider list: real ratings and job counts, the category filter, no own company, and a
 * `user_id` the app sends back as `target_provider_id` to book that provider directly.
 */
class CustomerProviderDirectBookingApiTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private ServiceCategory $category;

    private ServiceCategory $plumbing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->create(['email' => 'priya@example.com']);
        $this->category = ServiceCategory::create(['name' => 'Interior Repairs', 'slug' => 'interior-repairs', 'is_active' => true, 'minimum_booking_charge' => 250]);
        $this->plumbing = ServiceCategory::create(['parent_id' => $this->category->id, 'name' => 'Plumbing', 'slug' => 'plumbing', 'is_active' => true]);
    }

    private function provider(string $company, ?ServiceCategory $offers = null, array $user = []): User
    {
        $owner = User::factory()->create($user + ['role' => UserRole::Provider]);
        $profile = ProviderProfile::create([
            'user_id' => $owner->id, 'company_name' => $company, 'latitude' => 28.6145, 'longitude' => 77.2090,
            'service_radius_km' => 25, 'is_approved' => true, 'is_accepting_jobs' => true,
        ]);

        if ($offers) {
            $service = Service::create(['service_category_id' => $offers->id, 'name' => $company.' visit', 'slug' => str($company)->slug().'-visit', 'is_active' => true]);
            $profile->services()->attach($service->id);
        }

        return $owner;
    }

    private function completedJob(User $provider): ServiceRequest
    {
        $request = ServiceRequest::create([
            'request_number' => 'SR-'.uniqid(), 'customer_id' => $this->customer->id, 'service_category_id' => $this->category->id,
            'request_type' => 'broadcast', 'description' => 'Leak', 'address_line' => '1 Main St', 'latitude' => 28.6139, 'longitude' => 77.2090,
            'preferred_date' => now()->toDateString(), 'status' => ServiceRequestStatus::Completed,
        ]);
        JobAssignment::create(['service_request_id' => $request->id, 'provider_id' => $provider->id, 'technician_id' => User::factory()->create(['role' => UserRole::Technician])->id, 'status' => JobAssignmentStatus::Completed]);

        return $request;
    }

    public function test_providers_have_real_ratings_job_counts_and_a_user_id_to_book(): void
    {
        $rated = $this->provider('Rated Plumbing', $this->plumbing);
        $new = $this->provider('New Plumbing', $this->plumbing);
        $job = $this->completedJob($rated);
        Review::create(['service_request_id' => $job->id, 'customer_id' => $this->customer->id, 'provider_id' => $rated->id, 'rating' => 4]);
        Review::create(['service_request_id' => $this->completedJob($rated)->id, 'customer_id' => $this->customer->id, 'provider_id' => $rated->id, 'rating' => 5]);

        $response = $this->actingAs($this->customer, 'sanctum')
            ->getJson("/api/v1/customer/providers?latitude=28.6139&longitude=77.2090&category_id={$this->category->id}&sub_category_id={$this->plumbing->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $byUser = collect($response->json('data'))->keyBy('user_id');
        $this->assertSame('4.5', $byUser[$rated->id]['rating']);
        $this->assertSame(2, $byUser[$rated->id]['reviews_count']);
        $this->assertSame(2, $byUser[$rated->id]['jobs_count']);
        $this->assertSame('Plumbing', $byUser[$rated->id]['category']);
        $this->assertNull($byUser[$new->id]['rating']);
        $this->assertSame(0, $byUser[$new->id]['jobs_count']);
        $this->assertSame('Under 1 km away', $byUser[$new->id]['distance']);
    }

    public function test_category_filter_and_no_own_company(): void
    {
        $this->provider('Plumbing Pros', $this->plumbing);
        $this->provider('Only Painting', ServiceCategory::create(['name' => 'Painting', 'slug' => 'painting', 'is_active' => true]));
        $this->provider('My Own Company', $this->plumbing, ['email' => 'priya@example.com']);

        $this->actingAs($this->customer, 'sanctum')
            ->getJson("/api/v1/customer/providers?latitude=28.6139&longitude=77.2090&sub_category_id={$this->plumbing->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.company_name', 'Plumbing Pros');
    }

    public function test_app_can_book_a_listed_provider_directly(): void
    {
        $pro = $this->provider('Plumbing Pros', $this->plumbing);

        $userId = $this->actingAs($this->customer, 'sanctum')
            ->getJson("/api/v1/customer/providers?latitude=28.6139&longitude=77.2090&sub_category_id={$this->plumbing->id}")
            ->json('data.0.user_id');

        $this->postJson('/api/v1/customer/requests', [
            'service_category_id' => $this->category->id,
            'sub_category_id' => $this->plumbing->id,
            'request_type' => 'direct',
            'target_provider_id' => $userId,
            'description' => 'Leaking tap',
            'address_line' => '1 Main St',
            'latitude' => 28.6139,
            'longitude' => 77.2090,
            'preferred_date' => now()->toDateString(),
        ])->assertCreated();

        $request = ServiceRequest::sole();
        $this->assertSame('direct', $request->request_type->value);
        $this->assertSame($pro->id, $request->target_provider_id);
    }
}
