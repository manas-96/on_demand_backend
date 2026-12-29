<?php

namespace Tests\Feature;

use App\Enums\ServiceRequestStatus;
use App\Models\Banner;
use App\Models\CustomerAddress;
use App\Models\PromotionalVideo;
use App\Models\ServiceCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\CustomerCatalog;
use App\Services\ServiceCategoryIcon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerHomePageTest extends TestCase
{
    use RefreshDatabase;

    private ServiceCategory $cleaning;

    private ServiceCategory $deepCleaning;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->cleaning = ServiceCategory::create([
            'name' => 'Cleaning & Organization', 'slug' => 'cleaning-organization', 'is_active' => true,
            'minimum_booking_charge' => 250, 'tags' => ['cleaning', 'tidy'],
        ]);
        $this->deepCleaning = ServiceCategory::create([
            'parent_id' => $this->cleaning->id, 'name' => 'Deep Cleaning', 'slug' => 'deep-cleaning', 'is_active' => true,
            'tags' => ['spring clean'],
        ]);
        ServiceCategory::create([
            'name' => 'Pest Control', 'slug' => 'pest-control', 'is_active' => true, 'minimum_booking_charge' => 399.5,
        ]);
        ServiceCategory::create([
            'name' => 'Hidden Category', 'slug' => 'hidden', 'is_active' => false,
        ]);
    }

    private function booking(User $customer, string $number, ServiceRequestStatus $status): ServiceRequest
    {
        return ServiceRequest::create([
            'request_number' => $number,
            'customer_id' => $customer->id,
            'service_category_id' => $this->cleaning->id,
            'sub_category_id' => $this->deepCleaning->id,
            'request_type' => 'broadcast',
            'description' => 'Whole flat',
            'address_line' => '24 Maple Ave',
            'latitude' => 39.78,
            'longitude' => -89.65,
            'preferred_date' => '2026-12-03',
            'status' => $status,
        ]);
    }

    public function test_guest_home_shows_active_categories_banners_and_videos(): void
    {
        Banner::create([
            'title' => 'Spring cleaning week', 'subtitle' => 'A fresh home for less', 'highlight_text' => 'Most popular',
            'button_text' => 'Book now', 'sub_category_id' => $this->deepCleaning->id, 'is_active' => true, 'sort_order' => 1,
        ]);
        Banner::create(['title' => 'Old promo', 'is_active' => false, 'sort_order' => 2]);
        PromotionalVideo::create([
            'title' => 'How a deep clean works', 'video' => 'https://www.youtube.com/watch?v=DGwr0E2KZPk',
            'service_category_id' => $this->cleaning->id, 'is_active' => true, 'sort_order' => 1,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Great help for your home.')
            ->assertSee('Cleaning &amp; Organization', false)
            ->assertSee('Deep Cleaning')
            ->assertSee('Book with a $250 deposit, credited to your final bill.')
            ->assertSee('Pest Control')
            ->assertDontSee('Hidden Category')
            ->assertSee('Spring cleaning week')
            ->assertSee('Most popular')
            ->assertSee(route('customer.booking.create', 'deep-cleaning'))
            ->assertDontSee('Old promo')
            ->assertSee('How a deep clean works')
            ->assertSee('DGwr0E2KZPk')
            ->assertSee('Booking should feel this simple')
            ->assertSee('How does the booking deposit work?')
            ->assertSee('For professionals');
    }

    public function test_signed_in_home_greets_the_customer_and_leads_with_ongoing_bookings(): void
    {
        $customer = User::factory()->create(['name' => 'Priya Sharma']);
        CustomerAddress::create([
            'user_id' => $customer->id, 'label' => 'Home', 'address_line' => '24 Maple Ave', 'city' => 'Springfield',
            'latitude' => 39.78, 'longitude' => -89.65, 'is_default' => true,
        ]);
        $this->booking($customer, 'SR-ONGOING-1', ServiceRequestStatus::Assigned);
        $this->booking($customer, 'SR-DONE-1', ServiceRequestStatus::Completed);
        $this->booking(User::factory()->create(), 'SR-SOMEONE-ELSE', ServiceRequestStatus::Assigned);
        Banner::create(['title' => 'Spring cleaning week', 'is_active' => true, 'sort_order' => 1]);

        $html = $this->actingAs($customer)->get('/')
            ->assertOk()
            ->assertSee('Hello, Priya 👋')
            ->assertSee('Home · Springfield')
            ->assertSee('Active booking')
            ->assertSee('Technician Assigned · Thu, Dec 3')
            ->assertSee(route('customer.bookings.show', 'SR-ONGOING-1'))
            ->assertDontSee('SR-DONE-1')
            ->assertDontSee('SR-SOMEONE-ELSE')
            ->assertSee('My bookings')
            ->assertDontSee('Booking should feel this simple')
            ->assertDontSee('How does the booking deposit work?')
            ->getContent();

        // The customer's booking comes before the promotion, as in the app.
        $this->assertLessThan(strpos($html, 'Spring cleaning week'), strpos($html, 'SR-ONGOING-1'));
    }

    public function test_categories_after_the_first_six_are_offered_as_chips(): void
    {
        foreach (range(1, 6) as $n) {
            ServiceCategory::create(['name' => "Extra Category {$n}", 'slug' => "extra-{$n}", 'is_active' => true]);
        }

        $html = $this->get('/')->assertOk()->getContent();

        // Categories are ordered by the catalog; the eighth active one lands after the chip prompt.
        $this->assertStringContainsString('Looking for something else?', $html);
        $this->assertGreaterThan(strpos($html, 'Looking for something else?'), strrpos($html, route('customer.services.show', 'extra-6')));
    }

    public function test_signed_in_customer_without_an_address_is_offered_to_add_one(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertSee('Add your address');
    }

    public function test_search_matches_categories_and_services_by_name_parent_and_tags(): void
    {
        $this->get('/?q=spring')
            ->assertOk()
            ->assertSee('Results for “spring”', false)
            ->assertSee('Deep Cleaning')
            ->assertSee('Categories <span class="font-semibold text-muted">(1)</span>', false)
            ->assertSee('Services <span class="font-semibold text-muted">(1)</span>', false)
            ->assertDontSee('Pest Control');

        // A service also matches on its category's name.
        $this->get('/?q=organization')->assertSee('Deep Cleaning');
    }

    public function test_search_with_no_results_says_so(): void
    {
        $this->get('/?q=helicopter')
            ->assertOk()
            ->assertSee('No services or categories found')
            ->assertDontSee('See all services');
    }

    public function test_live_search_suggests_active_categories_and_services_to_guests(): void
    {
        $this->getJson(route('customer.search.suggestions', ['q' => 'CLEAN']))
            ->assertOk()
            ->assertExactJson(['suggestions' => [
                ['name' => 'Cleaning & Organization', 'detail' => 'Category', 'href' => route('customer.services.show', 'cleaning-organization')],
                ['name' => 'Deep Cleaning', 'detail' => 'Cleaning & Organization', 'href' => route('customer.booking.create', 'deep-cleaning')],
            ]]);

        $this->getJson(route('customer.search.suggestions', ['q' => 'hidden']))->assertExactJson(['suggestions' => []]);
        $this->getJson(route('customer.search.suggestions', ['q' => ' ']))->assertExactJson(['suggestions' => []]);
        $this->getJson(route('customer.search.suggestions', ['q' => str_repeat('a', 101)]))->assertUnprocessable();
    }

    public function test_live_search_puts_name_matches_ahead_of_tag_and_category_matches(): void
    {
        foreach (range(1, 6) as $number) {
            ServiceCategory::create([
                'parent_id' => $this->cleaning->id, 'name' => "Tidy-up {$number}", 'slug' => "tidy-up-{$number}", 'is_active' => true,
            ]);
        }
        ServiceCategory::create([
            'parent_id' => $this->cleaning->id, 'name' => 'Carpet Cleaning', 'slug' => 'carpet-cleaning', 'is_active' => true,
        ]);

        $services = collect($this->getJson(route('customer.search.suggestions', ['q' => 'cleaning']))->json('suggestions'))
            ->where('detail', '!=', 'Category')->pluck('name');

        $this->assertCount(6, $services);
        $this->assertSame(['Deep Cleaning', 'Carpet Cleaning'], $services->take(2)->all());
    }

    public function test_category_icons_follow_keywords(): void
    {
        $this->assertSame('cleaning', ServiceCategoryIcon::for('Cleaning & Organization'));
        $this->assertSame('appliance', ServiceCategoryIcon::for('Appliance Repairs'));
        $this->assertSame('house', ServiceCategoryIcon::for('Interior Residential / Commercial Repairs & Maintenance'));
        $this->assertSame('bug', ServiceCategoryIcon::for('Pest Control'));
        $this->assertSame('handyman', ServiceCategoryIcon::for('Something new'));
    }

    public function test_money_drops_cents_only_for_whole_amounts(): void
    {
        $this->assertSame('$250', CustomerCatalog::money(250));
        $this->assertSame('$399.50', CustomerCatalog::money('399.50'));
    }
}
