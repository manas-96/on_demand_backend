<?php

namespace Tests\Feature;

use App\Models\ServiceCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerServicesPageTest extends TestCase
{
    use RefreshDatabase;

    private ServiceCategory $cleaning;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->cleaning = ServiceCategory::create([
            'name' => 'Cleaning & Organization', 'slug' => 'cleaning-organization', 'is_active' => true, 'minimum_booking_charge' => 250,
        ]);
        foreach (['House Cleaning' => ['maid', 'mop'], 'Carpet Cleaning' => ['rug'], 'Pool Cleaning' => ['chlorine'], 'Junk Removal' => ['trash']] as $name => $tags) {
            ServiceCategory::create([
                'parent_id' => $this->cleaning->id, 'name' => $name, 'slug' => str($name)->slug()->toString(), 'tags' => $tags, 'is_active' => true,
            ]);
        }
        ServiceCategory::create([
            'parent_id' => $this->cleaning->id, 'name' => 'Retired Service', 'slug' => 'retired-service', 'is_active' => false,
        ]);
        ServiceCategory::create(['name' => 'Pest Control', 'slug' => 'pest-control', 'is_active' => true, 'minimum_booking_charge' => 399]);
        ServiceCategory::create(['name' => 'Hidden Category', 'slug' => 'hidden-category', 'is_active' => false]);
    }

    public function test_services_page_lists_active_categories_with_their_services(): void
    {
        $this->get('/services')
            ->assertOk()
            ->assertSee('2 categories and 4 services')
            ->assertSee('Cleaning &amp; Organization', false)
            ->assertSee('4 services · deposit $250')
            ->assertSee('House Cleaning')
            ->assertSee('+1 more')
            ->assertSee('0 services · deposit $399')
            ->assertDontSee('Hidden Category')
            ->assertDontSee('Retired Service');
    }

    public function test_services_page_has_a_list_view(): void
    {
        $this->get('/services?view=list')
            ->assertOk()
            ->assertSee('House Cleaning · Carpet Cleaning · Pool Cleaning · +1 more')
            ->assertSee('aria-current="true"', false);
    }

    public function test_services_search_finds_services_by_tag(): void
    {
        $this->get('/services?q=chlorine')
            ->assertOk()
            ->assertSee('Results for “chlorine”', false)
            ->assertSee('Pool Cleaning')
            ->assertSee(route('customer.booking.create', 'pool-cleaning'))
            ->assertDontSee('Junk Removal');
    }

    public function test_category_page_shows_its_services_with_tags_and_deposit(): void
    {
        ServiceCategory::where('slug', 'pool-cleaning')->update(['minimum_booking_charge' => 120]);

        $this->get('/services/cleaning-organization')
            ->assertOk()
            ->assertSee('Choose a service')
            ->assertSee('4 services')
            ->assertSee('Maid, mop')
            ->assertSee('Deposit <strong class="text-ink">$250</strong>', false)
            ->assertSee('Deposit <strong class="text-ink">$120</strong>', false)
            ->assertSee('A deposit from $120 confirms')
            ->assertSee(route('customer.booking.create', 'house-cleaning'))
            ->assertDontSee('Retired Service');
    }

    public function test_category_without_services_says_so(): void
    {
        $this->get('/services/pest-control')->assertOk()->assertSee('No services here yet');
    }

    public function test_service_slug_goes_to_its_booking_form(): void
    {
        $this->get('/services/carpet-cleaning')->assertRedirect(route('customer.booking.create', 'carpet-cleaning'));
    }

    public function test_inactive_or_unknown_categories_are_not_found(): void
    {
        $this->get('/services/hidden-category')->assertNotFound();
        $this->get('/services/retired-service')->assertNotFound();
        $this->get('/services/nope')->assertNotFound();
    }

    public function test_general_service_is_suggested_when_unsure(): void
    {
        ServiceCategory::create([
            'parent_id' => $this->cleaning->id, 'name' => 'General Cleaning', 'slug' => 'general-cleaning', 'is_active' => true,
        ]);

        $this->get('/services/cleaning-organization')->assertSee('Book general cleaning');
    }
}
